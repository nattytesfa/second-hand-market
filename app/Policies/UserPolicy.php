<?php

namespace App\Policies;

use App\Models\User;

class UserPolicy
{
    /**
     * Administrators and superadmins may browse the account directory. The
     * stricter status-management ability below controls destructive actions.
     */
    public function viewAny(User $user): bool
    {
        return $user->isActive() && $user->hasAdminAccess();
    }

    public function view(User $user, User $target): bool
    {
        return $user->isActive() && $user->hasAdminAccess();
    }

    /**
     * Admins manage ordinary users; superadmins may additionally manage
     * admins. Nobody may suspend, reactivate or ban themselves, and no role
     * may change another superadmin. This keeps the privileged hierarchy
     * one-directional while allowing an admin to moderate normal accounts.
     */
    public function manageStatus(User $user, User $target): bool
    {
        if (! $user->isActive() || ! $user->hasAdminAccess() || $user->is($target)) {
            return false;
        }

        if ($target->isSuperAdmin()) {
            return false;
        }

        return $user->isSuperAdmin() || $target->isUser();
    }

    /**
     * Marketplace settings are editable by any active administrator.
     */
    public function manageSettings(User $user): bool
    {
        return $user->isActive() && $user->hasAdminAccess();
    }

    public function viewAdminDashboard(User $user): bool
    {
        return $user->isActive() && $user->hasAdminAccess();
    }

    /**
     * Role assignment is a superadmin-only account-management operation.
     * Self-changes and assignment of the seeder-managed superadmin role are
     * always denied, even to a superadmin.
     */
    public function updateRole(User $user, User $target, string $role): bool
    {
        return $user->isSuperAdmin()
            && ! $user->is($target)
            && ! $target->isSuperAdmin()
            && in_array($role, User::MANAGEABLE_ROLES, true);
    }

    /**
     * Placeholder for the future admin account-management screens. No UI for
     * this operation exists in Phase 1.
     */
    public function manageAccount(User $user, User $target): bool
    {
        return $user->isSuperAdmin() && ! $user->is($target);
    }
}
