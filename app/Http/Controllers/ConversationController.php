<?php

namespace App\Http\Controllers;

use App\Models\Conversation;
use App\Models\Item;
use App\Models\Report;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class ConversationController extends Controller
{
    /**
     * Inbox for the authenticated user. Both buyer and seller conversations
     * are included, sorted by the most recent activity. Unread counts are
     * computed per conversation only from messages the viewer received.
     */
    public function index(Request $request): View
    {
        $user = $request->user();

        $conversations = Conversation::query()
            ->forParticipant($user)
            ->with([
                'item.primaryImage',
                'buyer',
                'seller',
                'latestMessage',
            ])
            ->withCount([
                'messages as unread_count' => fn ($query) => $query
                    ->where('sender_id', '!=', $user->getKey())
                    ->whereNull('read_at'),
            ])
            ->orderByRaw('COALESCE(conversations.last_message_at, conversations.created_at) DESC')
            ->orderByDesc('conversations.id')
            ->paginate((int) config('chat.inbox_per_page', 20))
            ->withQueryString();

        $unreadMessageCount = \App\Models\Message::query()
            ->unreadFor($user)
            ->whereHas('conversation', fn ($query) => $query->forParticipant($user))
            ->count();

        return view('conversations.index', [
            'conversations' => $conversations,
            'unreadMessageCount' => $unreadMessageCount,
        ]);
    }

    /**
     * Start or reuse the single conversation for this item/buyer pair.
     */
    public function start(Request $request, Item $item): RedirectResponse
    {
        $item->loadMissing('user');

        abort_unless($item->isPubliclyVisible(), 404);

        $buyer = $request->user();

        abort_if($item->isOwnedBy($buyer), 403, __('chat.errors.self'));

        try {
            $conversation = Conversation::query()->firstOrCreate(
                [
                    'item_id' => $item->getKey(),
                    'buyer_id' => $buyer->getKey(),
                ],
                [
                    'seller_id' => $item->user_id,
                ]
            );
        } catch (UniqueConstraintViolationException) {
            // A simultaneous request won the race. The unique constraint kept
            // the data correct, so reuse the conversation it created.
            $conversation = Conversation::query()
                ->where('item_id', $item->getKey())
                ->where('buyer_id', $buyer->getKey())
                ->firstOrFail();
        }

        return redirect()
            ->route('conversations.show', $conversation)
            ->with(
                'status',
                $conversation->wasRecentlyCreated ? __('chat.messages.started') : null
            );
    }

    /**
     * Render the conversation and mark only received messages as read.
     */
    public function show(Request $request, Conversation $conversation): View
    {
        $this->authorize('view', $conversation);

        $user = $request->user();

        $conversation->markReadFor($user);

        $conversation->load([
            'item.primaryImage',
            'item.category.parent',
            'buyer',
            'seller',
        ]);

        $messages = $conversation->messages()
            ->with('sender')
            ->latest('id')
            ->limit((int) config('chat.history_limit', 100))
            ->get()
            ->sortBy('id')
            ->values();

        return view('conversations.show', [
            'conversation' => $conversation,
            'messages' => $messages,
            'lastMessageId' => (int) ($messages->last()?->getKey() ?? 0),
            'conversationReportReasons' => Report::reasonsFor(Report::TARGET_CONVERSATION),
        ]);
    }

    /**
     * Return only messages newer than the last one displayed. The route is
     * authenticated and the policy check runs on every polling request.
     */
    public function poll(Request $request, Conversation $conversation): JsonResponse
    {
        $this->authorize('view', $conversation);

        $user = $request->user();
        $after = max(0, $request->integer('after', 0));

        // The recipient reading the conversation through polling also marks
        // the newly received messages read. Senders are excluded by the query.
        $conversation->messages()
            ->where('id', '>', $after)
            ->where('sender_id', '!=', $user->getKey())
            ->whereNull('read_at')
            ->update(['read_at' => now()]);

        $messages = $conversation->messages()
            ->with('sender')
            ->where('id', '>', $after)
            ->orderBy('id')
            ->get();

        return response()->json([
            'messages' => $messages->map(fn ($message): array => [
                'id' => (int) $message->getKey(),
                'html' => view('conversations.partials.message', [
                    'message' => $message,
                    'isMine' => (int) $message->sender_id === (int) $user->getKey(),
                ])->render(),
            ])->values()->all(),
            'last_id' => (int) ($messages->last()?->getKey() ?? $after),
        ]);
    }
}
