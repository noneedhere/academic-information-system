<?php

namespace App\Policies;

use App\Models\AcademicYear;
use App\Models\User;

class AcademicYearPolicy
{
    /**
     * Determine whether the user can view any academic years.
     * Head Admin only.
     */
    public function viewAny(User $user): bool
    {
        return $user->isAdmin();
    }

    /**
     * Determine whether the user can view the academic year.
     * Head Admin only.
     */
    public function view(User $user, AcademicYear $academicYear): bool
    {
        return $user->isAdmin();
    }

    /**
     * Determine whether the user can create academic years.
     * Head Admin only.
     */
    public function create(User $user): bool
    {
        return $user->isAdmin();
    }

    /**
     * Determine whether the user can update the academic year.
     * Head Admin only.
     */
    public function update(User $user, AcademicYear $academicYear): bool
    {
        return $user->isAdmin();
    }

    /**
     * Determine whether the user can delete the academic year.
     * Head Admin only.
     */
    public function delete(User $user, AcademicYear $academicYear): bool
    {
        return $user->isAdmin();
    }

    /**
     * Determine whether the user can activate the academic year.
     * Head Admin only.
     */
    public function activate(User $user, AcademicYear $academicYear): bool
    {
        return $user->isAdmin();
    }
}
