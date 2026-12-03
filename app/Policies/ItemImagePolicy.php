<?php

namespace App\Policies;

use App\Models\ItemImage;
use App\Models\User;

class ItemImagePolicy
{
    public function delete(User $user, ItemImage $image): bool
    {
        $image->loadMissing('item');

        return $image->item !== null
            && $user->can('manageImages', $image->item);
    }

    public function setPrimary(User $user, ItemImage $image): bool
    {
        return $this->delete($user, $image);
    }
}
