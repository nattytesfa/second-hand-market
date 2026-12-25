<?php

namespace App\Notifications;

use App\Models\ExchangeOffer;
use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Notification;

class ExchangeOfferAccepted extends Notification
{
    use Queueable;

    public function __construct(public ExchangeOffer $offer)
    {
    }

    public function via(object $notifiable): array
    {
        return ['database'];
    }

    public function toDatabase(object $notifiable): array
    {
        return [
            'type' => 'exchange_offer_accepted',
            'exchange_offer_id' => $this->offer->id,
            'requested_item_id' => $this->offer->requested_item_id,
            'requested_item_title' => $this->offer->requestedItem?->title,
            'offered_item_id' => $this->offer->offered_item_id,
            'offered_item_title' => $this->offer->offeredItem?->title,
            'requester_id' => $this->offer->requester_id,
            'receiver_id' => $this->offer->receiver_id,
        ];
    }
}
