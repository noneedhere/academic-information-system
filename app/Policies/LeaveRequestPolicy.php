<?php

namespace App\Policies;

use App\Models\LeaveRequest;
use App\Models\User;

class LeaveRequestPolicy
{
    /**
     * Determine whether the user can view leave requests.
     */
    public function viewAny(User $user): bool
    {
        return $user->isAdmin() || $user->isTeacher() || $user->isStudent();
    }

    /**
     * Determine whether the user can view a specific leave request.
     */
    public function view(User $user, LeaveRequest $leaveRequest): bool
    {
        if ($user->isAdmin() || $user->isTeacher()) {
            return true;
        }

        return $user->isStudent() && $leaveRequest->student_id === $user->id;
    }

    /**
     * Determine whether the user can submit a leave request.
     * Students only.
     */
    public function create(User $user): bool
    {
        return $user->isStudent();
    }

    /**
     * Determine whether the user can approve or reject a leave request.
     * Teachers and Head Admins only.
     */
    public function review(User $user, LeaveRequest $leaveRequest): bool
    {
        return $user->isAdmin() || $user->isTeacher();
    }

    /**
     * Determine whether the user can cancel/delete a leave request.
     * Students can cancel their own pending requests; Head Admins can delete any.
     */
    public function delete(User $user, LeaveRequest $leaveRequest): bool
    {
        if ($user->isAdmin()) {
            return true;
        }

        return $user->isStudent()
            && $leaveRequest->student_id === $user->id
            && $leaveRequest->isPending();
    }
}
