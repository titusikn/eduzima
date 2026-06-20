<?php

namespace App\Policies;

use App\Models\User;

class FinancePolicy
{
    public function viewAny(User $user): bool
    {
        return $user->can('fees.view');
    }

    public function manage(User $user): bool
    {
        return $user->can('fees.manage');
    }

    public function viewReports(User $user): bool
    {
        return $user->can('reports.view');
    }
}
