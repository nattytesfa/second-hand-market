<?php

namespace App\Models;

use Database\Factories\ConversationFactory;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

class Conversation extends Model
{
    /** @use HasFactory<ConversationFactory> */
    use HasFactory;

    /**
     * @var list<string>
     */
    protected $fillable = [
        'item_id',
        'buyer_id',
        'seller_id',
        'last_message_at',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'last_message_at' => 'datetime',
        ];
    }

    public function item(): BelongsTo
    {
        return $this->belongsTo(Item::class);
    }

    public function buyer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'buyer_id');
    }

    public function seller(): BelongsTo
    {
        return $this->belongsTo(User::class, 'seller_id');
    }

    public function messages(): HasMany
    {
        return $this->hasMany(Message::class);
    }

    /**
     * The newest message powers inbox previews without loading full history.
     */
    public function latestMessage(): HasOne
    {
        return $this->hasOne(Message::class)->latestOfMany();
    }

    /**
     * @param  Builder<Conversation>  $query
     * @return Builder<Conversation>
     */
    public function scopeForParticipant(Builder $query, User $user): Builder
    {
        return $query->where(function (Builder $query) use ($user): void {
            $query->where('buyer_id', $user->getKey())
                ->orWhere('seller_id', $user->getKey());
        });
    }

    public function isParticipant(User $user): bool
    {
        return (int) $this->buyer_id === (int) $user->getKey()
            || (int) $this->seller_id === (int) $user->getKey();
    }

    public function otherParticipant(User $user): ?User
    {
        if ((int) $this->buyer_id === (int) $user->getKey()) {
            return $this->seller;
        }

        if ((int) $this->seller_id === (int) $user->getKey()) {
            return $this->buyer;
        }

        return null;
    }

    /**
     * Unread messages are received messages only. A sender's own messages are
     * never counted against them, regardless of read_at.
     */
    public function unreadCountFor(User $user): int
    {
        if (! $this->isParticipant($user)) {
            return 0;
        }

        return $this->messages()
            ->where('sender_id', '!=', $user->getKey())
            ->whereNull('read_at')
            ->count();
    }

    /**
     * Mark only messages that the given user received as read. This method is
     * always scoped by conversation and sender, so a participant can never
     * mark their own sent messages or another conversation's messages.
     */
    public function markReadFor(User $user): int
    {
        if (! $this->isParticipant($user)) {
            return 0;
        }

        return $this->messages()
            ->where('sender_id', '!=', $user->getKey())
            ->whereNull('read_at')
            ->update(['read_at' => now()]);
    }
}
