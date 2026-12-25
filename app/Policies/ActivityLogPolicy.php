<?php

namespace App\Policies;

use App\Models\User;

class ActivityLogPolicy
{
    /**
     * Determine whether the user can view audit activity logs.
     * Head Admin only.
     */
    public function viewAny(User $user): bool
    {
        return $user->isAdmin();
    }
}
