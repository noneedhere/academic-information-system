<?php

namespace App\Services;

use App\Models\Classroom;
use App\Models\Role;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class ClassroomService
{
    /**
     * Synchronize the list of students assigned to a classroom.
     * Students previously in this classroom but omitted from $studentIds are unassigned.
     *
     * @param  array<int, int|string>  $studentIds
     *
     * @throws ValidationException
     */
    public function syncStudents(Classroom $classroom, array $studentIds): void
    {
        $ids = array_values(array_unique(array_map('intval', $studentIds)));

        if (! empty($ids)) {
            $validCount = User::whereIn('id', $ids)
                ->whereHas('role', fn ($q) => $q->where('slug', Role::STUDENT))
                ->count();

            if ($validCount !== count($ids)) {
                throw ValidationException::withMessages([
                    'student_ids' => 'One or more selected users are not valid students.',
                ]);
            }
        }

        DB::transaction(function () use ($classroom, $ids) {
            // Unassign students currently in this classroom who are no longer selected
            User::where('classroom_id', $classroom->id)
                ->when(! empty($ids), fn ($q) => $q->whereNotIn('id', $ids))
                ->update(['classroom_id' => null]);

            // Assign selected students to this classroom
            if (! empty($ids)) {
                User::whereIn('id', $ids)
                    ->update(['classroom_id' => $classroom->id]);
            }
        });
    }
}
