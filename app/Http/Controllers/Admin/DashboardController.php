<?php

namespace App\Http\Controllers\Admin;

use App\Enums\ItemStatus;
use App\Http\Controllers\Controller;
use App\Models\ExchangeOffer;
use App\Models\Item;
use App\Models\Order;
use App\Models\Report;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class DashboardController extends Controller
{
    public function __invoke(): View
    {
        $this->authorize('viewAdminDashboard', User::class);

        $userStats = DB::table('users')
            ->selectRaw(
                'COUNT(*) AS total,
                COALESCE(SUM(CASE WHEN status = ? THEN 1 ELSE 0 END), 0) AS active,
                COALESCE(SUM(CASE WHEN status = ? THEN 1 ELSE 0 END), 0) AS suspended,
                COALESCE(SUM(CASE WHEN status = ? THEN 1 ELSE 0 END), 0) AS banned',
                [User::STATUS_ACTIVE, User::STATUS_SUSPENDED, User::STATUS_BANNED]
            )
            ->first();

        $itemStats = DB::table('items')
            ->selectRaw(
                'COUNT(*) AS total,
                COALESCE(SUM(CASE WHEN status = ? THEN 1 ELSE 0 END), 0) AS pending,
                COALESCE(SUM(CASE WHEN status = ? THEN 1 ELSE 0 END), 0) AS active,
                COALESCE(SUM(CASE WHEN status = ? THEN 1 ELSE 0 END), 0) AS sold',
                [ItemStatus::Pending->value, ItemStatus::Active->value, ItemStatus::Sold->value]
            )
            ->first();

        $pendingReports = Report::query()
            ->where('status', Report::STATUS_PENDING)
            ->count();

        $pendingExchanges = ExchangeOffer::query()
            ->where('status', ExchangeOffer::STATUS_PENDING)
            ->count();

        $orderStats = DB::table('orders')
            ->selectRaw(
                'COALESCE(SUM(CASE WHEN status = ? THEN 1 ELSE 0 END), 0) AS held,
                 COALESCE(SUM(CASE WHEN status = ? THEN 1 ELSE 0 END), 0) AS disputed,
                 COALESCE(SUM(CASE WHEN status = ? THEN 1 ELSE 0 END), 0) AS completed,
                 COALESCE(SUM(CASE WHEN status = ? THEN 1 ELSE 0 END), 0) AS refunded',
                [
                    Order::STATUS_PAID_HELD,
                    Order::STATUS_DISPUTED,
                    Order::STATUS_COMPLETED,
                    Order::STATUS_REFUNDED,
                ]
            )
            ->first();

        $recentUsers = User::query()
            ->latest('id')
            ->limit(5)
            ->get();

        $recentListings = Item::query()
            ->with(['user', 'category', 'area', 'primaryImage'])
            ->latest('id')
            ->limit(5)
            ->get();

        $recentReports = Report::query()
            ->with(['reporter', 'item', 'reportedUser'])
            ->latest('id')
            ->limit(5)
            ->get();

        return view('admin.dashboard', [
            'userStats' => $userStats,
            'itemStats' => $itemStats,
            'pendingReports' => $pendingReports,
            'pendingExchanges' => $pendingExchanges,
            'orderStats' => $orderStats,
            'recentUsers' => $recentUsers,
            'recentListings' => $recentListings,
            'recentReports' => $recentReports,
        ]);
    }
}
