<?php

namespace App\Console\Commands;

use App\Services\Payments\WalletService;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;

class ExpirePendingOrders extends Command
{
    protected $signature = 'payments:expire-pending-orders {--prune-webhooks : Also prune old webhook delivery hashes}';

    protected $description = 'Cancel expired unpaid Chapa orders and optionally prune old webhook delivery hashes';

    public function handle(WalletService $wallet): int
    {
        $expired = $wallet->expirePendingOrders();
        $this->info("Expired {$expired} pending order(s).");

        if ($this->option('prune-webhooks')) {
            $days = max(1, (int) config('chapa.webhook_delivery_retention_days', 7));
            $deleted = DB::table('webhook_deliveries')
                ->where('created_at', '<=', now()->subDays($days))
                ->delete();
            $this->info("Pruned {$deleted} old webhook delivery record(s).");
        }

        return self::SUCCESS;
    }
}
