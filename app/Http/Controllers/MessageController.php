<?php

namespace App\Http\Controllers;

use App\Http\Requests\Chat\StoreMessageRequest;
use App\Models\Conversation;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\DB;

class MessageController extends Controller
{
    /**
     * Store a message. The sender always comes from the authenticated session,
     * never from the request body. Conversation participation is enforced by
     * the form request policy before this method runs.
     */
    public function store(StoreMessageRequest $request, Conversation $conversation): RedirectResponse
    {
        $this->authorize('sendMessage', $conversation);

        DB::transaction(function () use ($request, $conversation): void {
            $message = $conversation->messages()->create([
                'sender_id' => $request->user()->getKey(),
                'body' => $request->validated('body'),
            ]);

            $conversation->forceFill([
                'last_message_at' => $message->created_at ?? now(),
            ])->save();
        });

        return redirect()
            ->route('conversations.show', $conversation)
            ->with('status', __('chat.messages.sent'));
    }
}
