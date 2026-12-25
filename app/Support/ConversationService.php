<?php

namespace App\Support;

use App\Models\Conversation;
use App\Models\Item;
use App\Models\Message;
use App\Models\User;
use Illuminate\Database\UniqueConstraintViolationException;

class ConversationService
{
    /**
     * Find or create the conversation for an item and buyer, then post a message.
     */
    public function sendItemMessage(Item $item, User $buyer, User $sender, string $body): Conversation
    {
        $item->loadMissing('user');

        try {
            $conversation = Conversation::query()->firstOrCreate(
                [
                    'item_id' => $item->getKey(),
                    'buyer_id' => $buyer->getKey(),
                ],
                [
                    'seller_id' => $item->user_id,
                ]
            );
        } catch (UniqueConstraintViolationException) {
            $conversation = Conversation::query()
                ->where('item_id', $item->getKey())
                ->where('buyer_id', $buyer->getKey())
                ->firstOrFail();
        }

        $message = $conversation->messages()->create([
            'sender_id' => $sender->getKey(),
            'body' => $body,
        ]);

        $conversation->forceFill([
            'last_message_at' => $message->created_at ?? now(),
        ])->save();

        return $conversation;
    }
}
