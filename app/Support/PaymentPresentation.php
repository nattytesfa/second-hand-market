<?php

namespace App\Support;

use App\Models\Order;
use App\Models\OrderEscrow;
use App\Models\WalletTransaction;

/**
 * Shared badge styling for payment statuses across buyer and admin views.
 */
class PaymentPresentation
{
    public static function orderStatusClass(string $status): string
    {
        return match ($status) {
            Order::STATUS_PAID_HELD => 'bg-blue-50 text-blue-700 ring-1 ring-inset ring-blue-600/10',
            Order::STATUS_COMPLETED => 'bg-emerald-50 text-emerald-700 ring-1 ring-inset ring-emerald-600/10',
            Order::STATUS_DISPUTED => 'bg-amber-50 text-amber-700 ring-1 ring-inset ring-amber-600/10',
            Order::STATUS_REFUNDED => 'bg-purple-50 text-purple-700 ring-1 ring-inset ring-purple-600/10',
            Order::STATUS_CANCELLED => 'bg-slate-100 text-slate-600 ring-1 ring-inset ring-slate-500/10',
            default => 'bg-slate-100 text-slate-700 ring-1 ring-inset ring-slate-500/10',
        };
    }

    public static function escrowStatusClass(string $status): string
    {
        return match ($status) {
            OrderEscrow::STATUS_HELD => 'bg-blue-50 text-blue-700',
            OrderEscrow::STATUS_RELEASED => 'bg-emerald-50 text-emerald-700',
            OrderEscrow::STATUS_REFUNDED => 'bg-purple-50 text-purple-700',
            default => 'bg-slate-100 text-slate-600',
        };
    }

    public static function transactionTypeClass(string $type): string
    {
        return match ($type) {
            WalletTransaction::TYPE_HOLD => 'bg-blue-50 text-blue-700',
            WalletTransaction::TYPE_RELEASE => 'bg-emerald-50 text-emerald-700',
            WalletTransaction::TYPE_REFUND => 'bg-purple-50 text-purple-700',
            WalletTransaction::TYPE_CREDIT => 'bg-emerald-50 text-emerald-700',
            WalletTransaction::TYPE_DEBIT => 'bg-rose-50 text-rose-700',
            default => 'bg-slate-100 text-slate-600',
        };
    }
}
