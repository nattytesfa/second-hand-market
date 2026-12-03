<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\IndexUsersRequest;
use App\Http\Requests\Admin\UpdateUserRoleRequest;
use App\Http\Requests\Admin\UpdateUserStatusRequest;
use App\Models\Report;
use App\Models\User;
use App\Support\LikePattern;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\View\View;

class UserManagementController extends Controller
{
    public function index(IndexUsersRequest $request): View
    {
        $filters = $request->validated();

        $users = User::query()
            ->when($filters['q'] ?? null, function (Builder $query, string $term): void {
                $like = LikePattern::contains($term);

                $query->where(function (Builder $query) use ($like): void {
                    $query->whereRaw("users.name LIKE ? ESCAPE '!'", [$like])
                        ->orWhereRaw("users.phone LIKE ? ESCAPE '!'", [$like]);
                });
            })
            ->when($filters['role'] ?? null, fn (Builder $query, string $role): Builder => $query->where('role', $role))
            ->when($filters['status'] ?? null, fn (Builder $query, string $status): Builder => $query->where('status', $status))
            ->latest('id')
            ->paginate(20)
            ->withQueryString();

        return view('admin.users.index', [
            'users' => $users,
            'filters' => [
                'q' => $filters['q'] ?? null,
                'role' => $filters['role'] ?? null,
                'status' => $filters['status'] ?? null,
            ],
        ]);
    }

    public function show(User $user): View
    {
        $this->authorize('view', $user);

        $user->loadCount([
            'items',
            'favorites',
            'buyerConversations',
            'sellerConversations',
            'reports',
        ]);

        $reportsAgainst = Report::query()
            ->where('reported_user_id', $user->getKey())
            ->count();

        $recentListings = $user->items()
            ->with(['category', 'area', 'primaryImage'])
            ->latest('id')
            ->limit(5)
            ->get();

        $recentReports = Report::query()
            ->where('reported_user_id', $user->getKey())
            ->with(['reporter', 'item'])
            ->latest('id')
            ->limit(5)
            ->get();

        return view('admin.users.show', [
            'user' => $user,
            'reportsAgainst' => $reportsAgainst,
            'recentListings' => $recentListings,
            'recentReports' => $recentReports,
        ]);
    }

    public function updateStatus(UpdateUserStatusRequest $request, User $user): RedirectResponse
    {
        $status = $request->validated('status');

        $user->forceFill(['status' => $status])->save();

        return back()->with('status', __('admin.users.status_updated', [
            'status' => __('admin.users.statuses.'.$status),
        ]));
    }

    public function updateRole(UpdateUserRoleRequest $request, User $user): RedirectResponse
    {
        $role = $request->validated('role');

        $user->forceFill(['role' => $role])->save();

        return back()->with('status', __('admin.users.role_updated', [
            'role' => __('admin.users.roles.'.$role),
        ]));
    }
}
