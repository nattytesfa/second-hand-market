<?php

namespace App\Policies;

use App\Models\ExchangeOffer;
use App\Models\User;

class ExchangeOfferPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->isActive();
    }

    public function view(User $user, ExchangeOffer $exchangeOffer): bool
    {
        return $user->isActive()
            && ($exchangeOffer->requester_id === $user->id || $exchangeOffer->receiver_id === $user->id);
    }

    public function create(User $user): bool
    {
        return $user->isActive() && $user->isPhoneVerified() && ! $user->hasAdminAccess();
    }

    public function accept(User $user, ExchangeOffer $exchangeOffer): bool
    {
        return $user->isActive()
            && $exchangeOffer->receiver_id === $user->id
            && $exchangeOffer->isPending();
    }

    public function decline(User $user, ExchangeOffer $exchangeOffer): bool
    {
        return $user->isActive()
            && $exchangeOffer->receiver_id === $user->id
            && $exchangeOffer->isPending();
    }

    public function cancel(User $user, ExchangeOffer $exchangeOffer): bool
    {
        return $user->isActive()
            && $exchangeOffer->requester_id === $user->id
            && $exchangeOffer->isPending();
    }
}
