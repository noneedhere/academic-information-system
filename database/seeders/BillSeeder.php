<?php

namespace Database\Seeders;

use App\Enums\BillStatus;
use App\Models\Bill;
use App\Models\Role;
use App\Models\User;
use Illuminate\Database\Seeder;

class BillSeeder extends Seeder
{
    /**
     * Seed realistic bills (paid, unpaid, and overdue) across students.
     */
    public function run(): void
    {
        $students = User::whereHas('role', fn ($q) => $q->where('slug', Role::STUDENT))
            ->with('classroom')
            ->get();

        if ($students->isEmpty()) {
            $this->command->warn('Skipping BillSeeder: no students found.');

            return;
        }

        $count = 0;

        foreach ($students as $index => $student) {
            $isDemoStudent = $student->email === 'student@siakad.test';

            $bills = [
                [
                    'title' => 'SPP November 2026',
                    'description' => 'Monthly tuition fee for November 2026 (AY 2026/2027).',
                    'amount' => 750000,
                    'due_date' => now()->subMonth()->format('Y-m-d'),
                    // Mix of paid and overdue bills across students
                    'status' => ($isDemoStudent || $index % 3 !== 0) ? BillStatus::Paid->value : BillStatus::Unpaid->value,
                ],
                [
                    'title' => 'SPP Desember 2026',
                    'description' => 'Monthly tuition fee for December 2026 (AY 2026/2027).',
                    'amount' => 750000,
                    'due_date' => now()->subDays(5)->format('Y-m-d'),
                    'status' => ($index % 2 === 0 && ! $isDemoStudent) ? BillStatus::Paid->value : BillStatus::Unpaid->value,
                ],
                [
                    'title' => 'SPP Januari 2027',
                    'description' => 'Monthly tuition fee for January 2027 (AY 2026/2027).',
                    'amount' => 750000,
                    'due_date' => now()->addWeeks(3)->format('Y-m-d'),
                    'status' => BillStatus::Unpaid->value,
                ],
            ];

            // Add extra fee items for the demo student and Grade 10/12 students
            if ($isDemoStudent || $student->classroom?->grade_level === '10') {
                $bills[] = [
                    'title' => 'Laboratory Fee — Semester 1',
                    'description' => 'Science and computer laboratory usage fee.',
                    'amount' => 450000,
                    'due_date' => now()->subWeeks(3)->format('Y-m-d'),
                    'status' => BillStatus::Paid->value,
                ];
            }

            if ($isDemoStudent || $student->classroom?->grade_level === '12') {
                $bills[] = [
                    'title' => 'Final Exam Registration Fee',
                    'description' => 'National & school final examination registration.',
                    'amount' => 350000,
                    'due_date' => now()->addMonth()->format('Y-m-d'),
                    'status' => BillStatus::Unpaid->value,
                ];
            }

            foreach ($bills as $bill) {
                Bill::updateOrCreate(
                    [
                        'student_id' => $student->id,
                        'title' => $bill['title'],
                    ],
                    $bill
                );

                $count++;
            }
        }

        $this->command->info("Seeded {$count} bills across {$students->count()} students.");
    }
}
