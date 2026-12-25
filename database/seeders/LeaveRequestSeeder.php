<?php

namespace Database\Seeders;

use App\Enums\LeaveRequestStatus;
use App\Enums\LeaveRequestType;
use App\Models\LeaveRequest;
use App\Models\User;
use Illuminate\Database\Seeder;

class LeaveRequestSeeder extends Seeder
{
    /**
     * Seed sample digital leave requests so teachers, admins, and students see live data.
     */
    public function run(): void
    {
        $demoStudent = User::where('email', 'student@siakad.test')->first();
        $secondStudent = User::where('email', 'ahmad.fauzan@siakad.test')->first();
        $thirdStudent = User::where('email', 'eka.wulandari@siakad.test')->first();
        $demoTeacher = User::where('email', 'teacher@siakad.test')->first();

        if (! $demoStudent) {
            return;
        }

        $requests = [
            [
                'student_id' => $demoStudent->id,
                'date' => today()->addDay()->toDateString(),
                'type' => LeaveRequestType::Permission->value,
                'reason' => 'Attending regional robotics competition representing the school.',
                'status' => LeaveRequestStatus::Pending->value,
                'reviewed_by' => null,
                'review_notes' => null,
                'reviewed_at' => null,
            ],
            [
                'student_id' => $demoStudent->id,
                'date' => today()->subDays(6)->toDateString(),
                'type' => LeaveRequestType::Sick->value,
                'reason' => 'Recovering from seasonal flu as advised by clinic doctor.',
                'status' => LeaveRequestStatus::Approved->value,
                'reviewed_by' => $demoTeacher?->id,
                'review_notes' => 'Approved. Take good rest.',
                'reviewed_at' => now()->subDays(6),
            ],
        ];

        if ($secondStudent) {
            $requests[] = [
                'student_id' => $secondStudent->id,
                'date' => today()->toDateString(),
                'type' => LeaveRequestType::Sick->value,
                'reason' => 'Fever since last night, resting at home.',
                'status' => LeaveRequestStatus::Pending->value,
                'reviewed_by' => null,
                'review_notes' => null,
                'reviewed_at' => null,
            ];
        }

        if ($thirdStudent) {
            $requests[] = [
                'student_id' => $thirdStudent->id,
                'date' => today()->addDays(2)->toDateString(),
                'type' => LeaveRequestType::Permission->value,
                'reason' => 'Family event out of town.',
                'status' => LeaveRequestStatus::Pending->value,
                'reviewed_by' => null,
                'review_notes' => null,
                'reviewed_at' => null,
            ];
        }

        foreach ($requests as $item) {
            LeaveRequest::updateOrCreate(
                [
                    'student_id' => $item['student_id'],
                    'date' => $item['date'],
                ],
                $item
            );
        }

        $this->command->info('Seeded '.count($requests).' sample leave requests.');
    }
}
