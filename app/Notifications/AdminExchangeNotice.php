<?php

namespace App\Notifications;

use App\Models\ExchangeOffer;
use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Notification;

class AdminExchangeNotice extends Notification
{
    use Queueable;

    public function __construct(
        public ExchangeOffer $offer,
        public string $event,
    ) {}

    /**
     * @return array<int, string>
     */
    public function via(object $notifiable): array
    {
        return ['database'];
    }

    /**
     * @return array<string, mixed>
     */
    public function toDatabase(object $notifiable): array
    {
        $this->offer->loadMissing(['requestedItem', 'offeredItem', 'requester', 'receiver']);

        return [
            'event' => $this->event,
            'exchange_offer_id' => $this->offer->getKey(),
            'requester_name' => $this->offer->requester?->name,
            'receiver_name' => $this->offer->receiver?->name,
            'requested_item_title' => $this->offer->requestedItem?->title,
            'offered_item_title' => $this->offer->offeredItem?->title,
        ];
    }
}
