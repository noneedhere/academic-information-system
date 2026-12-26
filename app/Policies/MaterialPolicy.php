<?php

namespace App\Policies;

use App\Models\Material;
use App\Models\User;

class MaterialPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->isAdmin() || $user->isTeacher() || $user->isStudent();
    }

    public function create(User $user): bool
    {
        return $user->isTeacher() || $user->isAdmin();
    }

    public function delete(User $user, Material $material): bool
    {
        if ($user->isAdmin()) {
            return true;
        }

        return $user->isTeacher() && $material->teacher_id === $user->id;
    }
}
