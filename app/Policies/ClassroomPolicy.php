<?php

namespace App\Policies;

use App\Models\Classroom;
use App\Models\User;

class ClassroomPolicy
{
    /**
     * Determine whether the user can view any classrooms.
     * Head Admin only.
     */
    public function viewAny(User $user): bool
    {
        return $user->isAdmin();
    }

    /**
     * Determine whether the user can view the classroom.
     * Head Admin only.
     */
    public function view(User $user, Classroom $classroom): bool
    {
        return $user->isAdmin();
    }

    /**
     * Determine whether the user can create classrooms.
     * Head Admin only.
     */
    public function create(User $user): bool
    {
        return $user->isAdmin();
    }

    /**
     * Determine whether the user can update the classroom.
     * Head Admin only.
     */
    public function update(User $user, Classroom $classroom): bool
    {
        return $user->isAdmin();
    }

    /**
     * Determine whether the user can delete the classroom.
     * Head Admin only.
     */
    public function delete(User $user, Classroom $classroom): bool
    {
        return $user->isAdmin();
    }

    /**
     * Determine whether the user can manage classroom students.
     * Head Admin only.
     */
    public function manageStudents(User $user, Classroom $classroom): bool
    {
        return $user->isAdmin();
    }
}
