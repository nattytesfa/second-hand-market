<?php

namespace App\Support;

use App\Models\ExchangeOffer;
use App\Models\User;
use App\Notifications\AdminExchangeNotice;

class AdminExchangeNotifier
{
    public function send(ExchangeOffer $offer, string $event): void
    {
        $admins = User::query()
            ->whereIn('role', [User::ROLE_ADMIN, User::ROLE_SUPERADMIN])
            ->where('status', User::STATUS_ACTIVE)
            ->get();

        $notification = new AdminExchangeNotice($offer, $event);

        foreach ($admins as $admin) {
            $admin->notify($notification);
        }
    }
}
