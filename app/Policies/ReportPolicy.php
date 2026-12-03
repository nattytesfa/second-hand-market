<?php

namespace App\Policies;

use App\Models\Report;
use App\Models\User;

class ReportPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->isActive() && $user->hasAdminAccess();
    }

    public function view(User $user, Report $report): bool
    {
        return $user->isActive() && $user->hasAdminAccess();
    }

    /**
     * Reviewers can move a report to reviewed, resolved or dismissed. The
     * pending state is reserved for newly submitted reports.
     */
    public function updateStatus(User $user, Report $report): bool
    {
        return $this->view($user, $report);
    }
}
