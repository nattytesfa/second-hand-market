<?php

namespace App\Policies;

use App\Enums\ItemStatus;
use App\Models\Item;
use App\Models\User;

class ItemPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->isActive() && $user->isPhoneVerified();
    }

    public function view(User $user, Item $item): bool
    {
        return $user->isActive()
            && $user->isPhoneVerified()
            && $item->isOwnedBy($user);
    }

    public function create(User $user): bool
    {
        return $user->isActive() && $user->isPhoneVerified();
    }

    public function update(User $user, Item $item): bool
    {
        return $user->isActive()
            && $user->isPhoneVerified()
            && $item->isOwnedBy($user)
            && $item->status !== ItemStatus::Sold;
    }

    public function delete(User $user, Item $item): bool
    {
        return $user->isActive()
            && $user->isPhoneVerified()
            && $item->isOwnedBy($user);
    }

    public function markSold(User $user, Item $item): bool
    {
        return $user->isActive()
            && $user->isPhoneVerified()
            && $item->isOwnedBy($user)
            && in_array($item->status, [ItemStatus::Pending, ItemStatus::Active], true);
    }

    public function manageImages(User $user, Item $item): bool
    {
        return $this->update($user, $item);
    }

    /**
     * Access the moderation queue. Superadmins inherit admin access.
     */
    public function moderateAny(User $user): bool
    {
        return $user->isActive() && $user->hasAdminAccess();
    }

    /**
     * Reviewing a listing is a read-only moderation action. Reviewers may open
     * their own listing, but the approve/reject abilities below deny self-review.
     */
    public function review(User $user, Item $item): bool
    {
        return $this->moderateAny($user);
    }

    public function approve(User $user, Item $item): bool
    {
        return $this->moderateAny($user)
            && ! $item->isOwnedBy($user)
            && $item->status === ItemStatus::Pending;
    }

    public function reject(User $user, Item $item): bool
    {
        return $this->moderateAny($user)
            && ! $item->isOwnedBy($user)
            && $item->status === ItemStatus::Pending;
    }

    /**
     * Administrators may remove any listing from the marketplace, including
     * reported and already-approved listings. Self-removal is denied to keep
     * the same separation of duties as approve/reject actions.
     */
    public function remove(User $user, Item $item): bool
    {
        return $this->moderateAny($user) && ! $item->isOwnedBy($user);
    }
}
