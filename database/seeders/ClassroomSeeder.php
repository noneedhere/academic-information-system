<?php

namespace Database\Seeders;

use App\Models\AcademicYear;
use App\Models\Classroom;
use App\Models\Role;
use App\Models\User;
use Illuminate\Database\Seeder;

class ClassroomSeeder extends Seeder
{
    /**
     * Seed sample classrooms for the active academic year and assign demo users.
     */
    public function run(): void
    {
        $activeYear = AcademicYear::current();

        if (! $activeYear) {
            return;
        }

        $demoTeacher = User::whereHas('role', fn ($q) => $q->where('slug', Role::TEACHER))->first();

        $classrooms = [
            [
                'academic_year_id' => $activeYear->id,
                'homeroom_teacher_id' => $demoTeacher?->id,
                'name' => 'X IPA 1',
                'grade_level' => '10',
                'description' => 'Science Track — Grade 10 Class 1',
            ],
            [
                'academic_year_id' => $activeYear->id,
                'homeroom_teacher_id' => null,
                'name' => 'X IPA 2',
                'grade_level' => '10',
                'description' => 'Science Track — Grade 10 Class 2',
            ],
            [
                'academic_year_id' => $activeYear->id,
                'homeroom_teacher_id' => null,
                'name' => 'XI IPA 1',
                'grade_level' => '11',
                'description' => 'Science Track — Grade 11 Class 1',
            ],
        ];

        $firstClassroom = null;

        foreach ($classrooms as $data) {
            $classroom = Classroom::updateOrCreate(
                [
                    'academic_year_id' => $data['academic_year_id'],
                    'name' => $data['name'],
                ],
                $data
            );

            $firstClassroom ??= $classroom;
        }

        // Assign unassigned students to the first classroom for demo purposes
        if ($firstClassroom) {
            User::whereHas('role', fn ($q) => $q->where('slug', Role::STUDENT))
                ->whereNull('classroom_id')
                ->update(['classroom_id' => $firstClassroom->id]);
        }
    }
}
