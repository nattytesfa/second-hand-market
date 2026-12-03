<?php

namespace App\Services;

use App\Enums\ItemStatus;
use App\Models\Item;

class ItemViewCounter
{
    /**
     * Increment the listing view counter at most once per session window.
     *
     * The update is an atomic SQL increment and only applies to listings that
     * are still active, so hidden/rejected/sold listings can never be counted.
     */
    public function increment(Item $item): bool
    {
        if ($item->status !== ItemStatus::Active) {
            return false;
        }

        $sessionKey = 'item-viewed.'.$item->getKey();
        $window = max(1, (int) config('marketplace.views.dedupe_minutes', 30)) * 60;
        $lastViewedAt = session($sessionKey);

        if (is_numeric($lastViewedAt) && (now()->getTimestamp() - (int) $lastViewedAt) < $window) {
            return false;
        }

        $updated = Item::query()
            ->whereKey($item->getKey())
            ->where('status', ItemStatus::Active->value)
            ->increment('views');

        if ($updated < 1) {
            return false;
        }

        session([$sessionKey => now()->getTimestamp()]);

        $item->views = (int) $item->views + 1;

        return true;
    }
}
