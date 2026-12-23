<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasOne;

class Order extends Model
{
    public const STATUS_PENDING_PAYMENT = 'pending_payment';
    public const STATUS_PAID_HELD = 'paid_held';
    public const STATUS_COMPLETED = 'completed';
    public const STATUS_CANCELLED = 'cancelled';
    public const STATUS_REFUNDED = 'refunded';
    public const STATUS_DISPUTED = 'disputed';

    public const PROVIDER_CHAPA = 'chapa';

    protected $fillable = [
        'item_id',
        'buyer_id',
        'seller_id',
        'amount',
        'currency',
        'status',
        'payment_provider',
        'payment_reference',
        'provider_checkout_url',
        'provider_transaction_id',
        'payment_expires_at',
        'paid_at',
        'buyer_confirmed_at',
        'released_at',
        'cancelled_at',
        'refunded_at',
        'resolved_by_admin_id',
        'resolution_note',
        'meta',
    ];

    protected function casts(): array
    {
        return [
            'amount' => 'decimal:2',
            'payment_expires_at' => 'datetime',
            'paid_at' => 'datetime',
            'buyer_confirmed_at' => 'datetime',
            'released_at' => 'datetime',
            'cancelled_at' => 'datetime',
            'refunded_at' => 'datetime',
            'meta' => 'array',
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

    public function escrow(): HasOne
    {
        return $this->hasOne(OrderEscrow::class);
    }

    public function resolvedByAdmin(): BelongsTo
    {
        return $this->belongsTo(User::class, 'resolved_by_admin_id');
    }

    public function isPaidHeld(): bool
    {
        return $this->status === self::STATUS_PAID_HELD;
    }
}
