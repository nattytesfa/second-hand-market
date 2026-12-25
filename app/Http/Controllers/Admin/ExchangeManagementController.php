<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\IndexExchangeOffersRequest;
use App\Models\ExchangeOffer;
use App\Notifications\AdminExchangeNotice;
use App\Support\AdminExchangeNotifier;
use App\Support\ConversationService;
use App\Support\LikePattern;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class ExchangeManagementController extends Controller
{
    public function index(IndexExchangeOffersRequest $request): View
    {
        $user = $request->user();
        $notices = $user->notifications()
            ->where('type', AdminExchangeNotice::class)
            ->whereNull('read_at')
            ->latest()
            ->limit(5)
            ->get();
        $this->markNoticesRead($user);

        $filters = $request->validated();

        $offers = ExchangeOffer::query()
            ->with([
                'requestedItem.primaryImage',
                'offeredItem.primaryImage',
                'requester',
                'receiver',
            ])
            ->when($filters['q'] ?? null, function (Builder $query, string $term): void {
                $like = LikePattern::contains($term);

                $query->where(function (Builder $query) use ($like): void {
                    $query->whereHas('requestedItem', fn (Builder $item) => $item->whereRaw("items.title LIKE ? ESCAPE '!'", [$like]))
                        ->orWhereHas('offeredItem', fn (Builder $item) => $item->whereRaw("items.title LIKE ? ESCAPE '!'", [$like]))
                        ->orWhereHas('requester', fn (Builder $user) => $user
                            ->whereRaw("users.name LIKE ? ESCAPE '!'", [$like])
                            ->orWhereRaw("users.phone LIKE ? ESCAPE '!'", [$like]))
                        ->orWhereHas('receiver', fn (Builder $user) => $user
                            ->whereRaw("users.name LIKE ? ESCAPE '!'", [$like])
                            ->orWhereRaw("users.phone LIKE ? ESCAPE '!'", [$like]))
                        ->orWhereRaw("exchange_offers.message LIKE ? ESCAPE '!'", [$like]);
                });
            })
            ->when($filters['status'] ?? null, fn (Builder $query, string $status): Builder => $query->where('status', $status))
            ->latest('id')
            ->paginate(20)
            ->withQueryString();

        $stats = [
            'pending' => ExchangeOffer::query()->where('status', ExchangeOffer::STATUS_PENDING)->count(),
            'accepted' => ExchangeOffer::query()->where('status', ExchangeOffer::STATUS_ACCEPTED)->count(),
            'declined' => ExchangeOffer::query()->where('status', ExchangeOffer::STATUS_DECLINED)->count(),
            'cancelled' => ExchangeOffer::query()->where('status', ExchangeOffer::STATUS_CANCELLED)->count(),
        ];

        return view('admin.exchanges.index', [
            'offers' => $offers,
            'q' => $filters['q'] ?? null,
            'status' => $filters['status'] ?? null,
            'statuses' => ExchangeOffer::STATUSES,
            'stats' => $stats,
            'notices' => $notices,
        ]);
    }

    public function show(Request $request, ExchangeOffer $exchangeOffer): View
    {
        $this->markNoticesRead($request->user());

        $exchangeOffer->load([
            'requestedItem.primaryImage',
            'offeredItem.primaryImage',
            'requester',
            'receiver',
        ]);

        return view('admin.exchanges.show', [
            'offer' => $exchangeOffer,
        ]);
    }

    public function cancel(ExchangeOffer $exchangeOffer): RedirectResponse
    {
        if (! $exchangeOffer->isPending()) {
            return back()->with('error', __('admin.exchanges.messages.not_pending'));
        }

        $exchangeOffer->forceFill([
            'status' => ExchangeOffer::STATUS_CANCELLED,
            'responded_at' => now(),
        ])->save();

        app(AdminExchangeNotifier::class)->send($exchangeOffer, 'cancelled');

        // Inform both participants in their inbox.
        $exchangeOffer->loadMissing(['requestedItem', 'offeredItem', 'requester', 'receiver']);
        $conversations = app(ConversationService::class);
        $body = __('exchanges.inbox.admin_cancelled', [
            'requested' => $exchangeOffer->requestedItem?->title ?? '',
            'offered' => $exchangeOffer->offeredItem?->title ?? '',
        ]);
        $admin = request()->user();
        if ($exchangeOffer->requestedItem && $exchangeOffer->requester) {
            $conversations->sendItemMessage($exchangeOffer->requestedItem, $exchangeOffer->requester, $admin, $body);
        }
        if ($exchangeOffer->offeredItem && $exchangeOffer->receiver) {
            $conversations->sendItemMessage($exchangeOffer->offeredItem, $exchangeOffer->receiver, $admin, $body);
        }

        return back()->with('status', __('admin.exchanges.messages.cancelled'));
    }

    private function markNoticesRead($user): void
    {
        $user->notifications()
            ->where('type', AdminExchangeNotice::class)
            ->whereNull('read_at')
            ->update(['read_at' => now()]);
    }
}
