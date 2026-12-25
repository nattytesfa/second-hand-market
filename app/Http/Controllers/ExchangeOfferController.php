<?php

namespace App\Http\Controllers;

use App\Enums\ItemStatus;
use App\Http\Requests\StoreExchangeOfferRequest;
use App\Models\ExchangeOffer;
use App\Models\Item;
use App\Notifications\ExchangeOfferAccepted;
use App\Notifications\ExchangeOfferReceived;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;
use App\Support\AdminExchangeNotifier;
use App\Support\ConversationService;

class ExchangeOfferController extends Controller
{
    public function index(Request $request): View
    {
        $this->authorize('viewAny', ExchangeOffer::class);

        $user = $request->user();
        $direction = $request->query('direction') === 'sent' ? 'sent' : 'received';
        $status = $request->query('status');
        $status = in_array($status, ExchangeOffer::STATUSES, true) ? $status : null;

        $offers = ExchangeOffer::query()
            ->when($direction === 'sent', fn ($query) => $query->where('requester_id', $user->id))
            ->when($direction === 'received', fn ($query) => $query->where('receiver_id', $user->id))
            ->when($status !== null, fn ($query) => $query->where('status', $status))
            ->with([
                'requestedItem.primaryImage',
                'offeredItem.primaryImage',
                'requester',
                'receiver',
            ])
            ->latest('id')
            ->paginate(15)
            ->withQueryString();

        return view('exchanges.index', [
            'offers' => $offers,
            'direction' => $direction,
            'status' => $status,
            'statuses' => ExchangeOffer::STATUSES,
        ]);
    }

    public function store(StoreExchangeOfferRequest $request, Item $item): RedirectResponse
    {
        $user = $request->user();
        $this->authorize('create', ExchangeOffer::class);

        if ($item->status !== ItemStatus::Active) {
            return back()->with('error', __('exchanges.messages.item_not_available'));
        }

        if ($item->isOwnedBy($user)) {
            return back()->with('error', __('exchanges.messages.own_item'));
        }

        $offeredItem = Item::query()
            ->whereKey($request->validated('offered_item_id'))
            ->where('user_id', $user->id)
            ->first();

        if (! $offeredItem) {
            return back()->with('error', __('exchanges.messages.offered_item_invalid'));
        }

        if ($offeredItem->status !== ItemStatus::Active) {
            return back()->with('error', __('exchanges.messages.offered_item_not_available'));
        }

        $alreadyPending = ExchangeOffer::query()
            ->where('requested_item_id', $item->id)
            ->where('offered_item_id', $offeredItem->id)
            ->where('requester_id', $user->id)
            ->where('status', ExchangeOffer::STATUS_PENDING)
            ->exists();

        if ($alreadyPending) {
            return back()->with('status', __('exchanges.messages.already_pending'));
        }

        $offer = ExchangeOffer::create([
            'requested_item_id' => $item->id,
            'offered_item_id' => $offeredItem->id,
            'requester_id' => $user->id,
            'receiver_id' => $item->user_id,
            'status' => ExchangeOffer::STATUS_PENDING,
            'message' => $request->validated('message'),
        ]);

        $offer->load(['requestedItem', 'offeredItem', 'requester', 'receiver']);
        $item->user?->notify(new ExchangeOfferReceived($offer));

        // Also deliver to inbox as a chat message in the item conversation.
        $body = __('exchanges.inbox.sent', [
            'name' => $user->name,
            'offered' => $offeredItem->title,
            'requested' => $item->title,
        ]);
        if ($offer->message) {
            $body .= "\n\n" . $offer->message;
        }
        app(ConversationService::class)->sendItemMessage($item, $user, $user, $body);
        app(AdminExchangeNotifier::class)->send($offer, 'created');

        return back()->with('status', __('exchanges.messages.sent'));
    }

    public function accept(Request $request, ExchangeOffer $exchangeOffer): RedirectResponse
    {
        $this->authorize('accept', $exchangeOffer);

        try {
            DB::transaction(function () use ($exchangeOffer): void {
                $offer = ExchangeOffer::query()->whereKey($exchangeOffer->id)->lockForUpdate()->firstOrFail();
                if (! $offer->isPending()) {
                    throw new \RuntimeException(__('exchanges.messages.not_pending'));
                }

                $requestedItem = Item::query()->whereKey($offer->requested_item_id)->lockForUpdate()->firstOrFail();
                $offeredItem = Item::query()->whereKey($offer->offered_item_id)->lockForUpdate()->firstOrFail();

                if ($requestedItem->status !== ItemStatus::Active || $offeredItem->status !== ItemStatus::Active) {
                    throw new \RuntimeException(__('exchanges.messages.items_no_longer_available'));
                }

                $offer->forceFill([
                    'status' => ExchangeOffer::STATUS_ACCEPTED,
                    'responded_at' => now(),
                ])->save();

                $requestedItem->forceFill(['status' => ItemStatus::Sold])->save();
                $offeredItem->forceFill(['status' => ItemStatus::Sold])->save();

                // Decline other pending offers involving either item.
                ExchangeOffer::query()
                    ->where('id', '!=', $offer->id)
                    ->where('status', ExchangeOffer::STATUS_PENDING)
                    ->where(function ($query) use ($requestedItem, $offeredItem): void {
                        $query->where('requested_item_id', $requestedItem->id)
                            ->orWhere('requested_item_id', $offeredItem->id)
                            ->orWhere('offered_item_id', $requestedItem->id)
                            ->orWhere('offered_item_id', $offeredItem->id);
                    })
                    ->update([
                        'status' => ExchangeOffer::STATUS_DECLINED,
                        'responded_at' => now(),
                        'updated_at' => now(),
                    ]);

                $offer->load(['requestedItem', 'offeredItem', 'requester', 'receiver']);
                $offer->requester?->notify(new ExchangeOfferAccepted($offer));
                $offer->receiver?->notify(new ExchangeOfferAccepted($offer));

                // Inbox message to requester.
                $body = __('exchanges.inbox.accepted', [
                    'requested' => $offer->requestedItem?->title ?? '',
                    'offered' => $offer->offeredItem?->title ?? '',
                ]);
                if ($offer->requestedItem && $offer->requester) {
                    app(ConversationService::class)->sendItemMessage($offer->requestedItem, $offer->requester, $offer->receiver ?? $offer->requester, $body);
                }
                app(AdminExchangeNotifier::class)->send($offer, 'accepted');
            });
        } catch (\RuntimeException $e) {
            return back()->with('error', $e->getMessage());
        }

        return back()->with('status', __('exchanges.messages.accepted'));
    }

    public function decline(Request $request, ExchangeOffer $exchangeOffer): RedirectResponse
    {
        $this->authorize('decline', $exchangeOffer);

        $exchangeOffer->forceFill([
            'status' => ExchangeOffer::STATUS_DECLINED,
            'responded_at' => now(),
        ])->save();

        return back()->with('status', __('exchanges.messages.declined'));
    }

    public function cancel(Request $request, ExchangeOffer $exchangeOffer): RedirectResponse
    {
        $this->authorize('cancel', $exchangeOffer);

        $exchangeOffer->forceFill([
            'status' => ExchangeOffer::STATUS_CANCELLED,
            'responded_at' => now(),
        ])->save();

        return back()->with('status', __('exchanges.messages.cancelled'));
    }
}
