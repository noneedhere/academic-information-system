<?php

namespace Database\Seeders;

use App\Models\AcademicYear;
use App\Models\Classroom;
use App\Models\User;
use Illuminate\Database\Seeder;

class ClassroomSeeder extends Seeder
{
    /**
     * Seed sample classrooms across academic years and distribute dummy students.
     */
    public function run(): void
    {
        $activeYear = AcademicYear::current();
        $previousYear = AcademicYear::where('name', '2025/2026')->first();

        if (! $activeYear) {
            return;
        }

        $teachers = User::whereIn('email', [
            'teacher@siakad.test',
            'budi.santoso@siakad.test',
            'siti.rahmawati@siakad.test',
            'hendra.wijaya@siakad.test',
        ])->get()->keyBy('email');

        // Previous academic year classroom for historical reference
        if ($previousYear) {
            Classroom::updateOrCreate(
                [
                    'academic_year_id' => $previousYear->id,
                    'name' => 'X IPA 1',
                ],
                [
                    'homeroom_teacher_id' => $teachers['teacher@siakad.test']->id ?? null,
                    'grade_level' => '10',
                    'description' => 'Archived Science Track — Grade 10 Class 1 (2025/2026)',
                ]
            );
        }

        // Active academic year classrooms
        $classroomsData = [
            'X IPA 1' => [
                'homeroom_teacher_id' => $teachers['teacher@siakad.test']->id ?? null,
                'grade_level' => '10',
                'description' => 'Science Track — Grade 10 Class 1',
                'students' => [
                    'student@siakad.test',
                    'ahmad.fauzan@siakad.test',
                    'aisyah.putri@siakad.test',
                    'bagas.pratama@siakad.test',
                    'citra.lestari@siakad.test',
                    'dimas.saputra@siakad.test',
                ],
            ],
            'X IPA 2' => [
                'homeroom_teacher_id' => $teachers['budi.santoso@siakad.test']->id ?? null,
                'grade_level' => '10',
                'description' => 'Science Track — Grade 10 Class 2',
                'students' => [
                    'eka.wulandari@siakad.test',
                    'fajar.nugroho@siakad.test',
                    'gita.permata@siakad.test',
                    'hafiz.ramadhan@siakad.test',
                    'indah.sari@siakad.test',
                    'joko.susilo@siakad.test',
                ],
            ],
            'XI IPA 1' => [
                'homeroom_teacher_id' => $teachers['siti.rahmawati@siakad.test']->id ?? null,
                'grade_level' => '11',
                'description' => 'Science Track — Grade 11 Class 1',
                'students' => [
                    'kartika.dewi@siakad.test',
                    'lutfi.hakim@siakad.test',
                    'maya.anggraini@siakad.test',
                    'nanda.kurniawan@siakad.test',
                    'olivia.maharani@siakad.test',
                ],
            ],
            'XII IPA 1' => [
                'homeroom_teacher_id' => $teachers['hendra.wijaya@siakad.test']->id ?? null,
                'grade_level' => '12',
                'description' => 'Science Track — Grade 12 Class 1',
                'students' => [
                    'putra.mahendra@siakad.test',
                    'qori.amalia@siakad.test',
                    'rizky.hidayat@siakad.test',
                    'salsa.nabila@siakad.test',
                ],
            ],
            'XII IPS 1' => [
                'homeroom_teacher_id' => null,
                'grade_level' => '12',
                'description' => 'Social Track — Grade 12 Class 1 (open for enrollment)',
                'students' => [],
            ],
        ];

        foreach ($classroomsData as $name => $config) {
            $classroom = Classroom::updateOrCreate(
                [
                    'academic_year_id' => $activeYear->id,
                    'name' => $name,
                ],
                [
                    'homeroom_teacher_id' => $config['homeroom_teacher_id'],
                    'grade_level' => $config['grade_level'],
                    'description' => $config['description'],
                ]
            );

            if (! empty($config['students'])) {
                User::whereIn('email', $config['students'])
                    ->update(['classroom_id' => $classroom->id]);
            }
        }

        // Explicitly keep 3 students unassigned for roster management testing
        User::whereIn('email', [
            'taufik.ismail@siakad.test',
            'utami.rahayu@siakad.test',
            'vino.alamsyah@siakad.test',
        ])->update(['classroom_id' => null]);

        $this->command->info('Seeded classrooms and assigned students across grades 10–12.');
    }
}
