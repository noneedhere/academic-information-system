<?php

namespace Database\Seeders;

use App\Enums\AttendanceStatus;
use App\Models\Attendance;
use App\Models\Role;
use App\Models\User;
use Illuminate\Database\Seeder;

class AttendanceSeeder extends Seeder
{
    /**
     * Seed realistic weekday attendance records across enrolled students.
     */
    public function run(): void
    {
        $fallbackTeacher = User::where('email', 'teacher@siakad.test')->first();

        if (! $fallbackTeacher) {
            $this->command->warn('Skipping AttendanceSeeder: demo teacher not found.');

            return;
        }

        $students = User::whereHas('role', fn ($q) => $q->where('slug', Role::STUDENT))
            ->whereNotNull('classroom_id')
            ->with('classroom')
            ->get();

        if ($students->isEmpty()) {
            $this->command->warn('Skipping AttendanceSeeder: no enrolled students found.');

            return;
        }

        // Weighted status pool: 75% Present, 10% Sick, 10% Permission, 5% Absent
        $statusPool = array_merge(
            array_fill(0, 15, AttendanceStatus::Present),
            array_fill(0, 2, AttendanceStatus::Sick),
            array_fill(0, 2, AttendanceStatus::Permission),
            [AttendanceStatus::Absent],
        );

        $notesPool = [
            AttendanceStatus::Present->value => [null, null, null, 'On time', 'Arrived early'],
            AttendanceStatus::Sick->value => ['Flu symptoms', 'Fever', 'Doctor appointment'],
            AttendanceStatus::Permission->value => ['Family event', 'School competition', 'Official leave'],
            AttendanceStatus::Absent->value => ['No notification', null, 'Unexcused absence'],
        ];

        $count = 0;

        foreach ($students as $student) {
            $teacherId = $student->classroom?->homeroom_teacher_id ?? $fallbackTeacher->id;
            // Give the primary demo student 30 days of history, and other students 14 days
            $daysBack = $student->email === 'student@siakad.test' ? 30 : 14;
            $startDate = now()->subDays($daysBack);

            for ($i = 0; $i < $daysBack; $i++) {
                $date = $startDate->copy()->addDays($i);

                if ($date->isWeekend()) {
                    continue;
                }

                $status = $statusPool[array_rand($statusPool)];
                $notes = $notesPool[$status->value];

                Attendance::updateOrCreate(
                    [
                        'student_id' => $student->id,
                        'date' => $date->format('Y-m-d'),
                    ],
                    [
                        'teacher_id' => $teacherId,
                        'time' => sprintf('%02d:%02d:00', rand(7, 8), rand(0, 59)),
                        'status' => $status->value,
                        'notes' => $notes[array_rand($notes)],
                    ]
                );

                $count++;
            }
        }

        $this->command->info("Seeded {$count} attendance records across {$students->count()} students.");
    }
}
