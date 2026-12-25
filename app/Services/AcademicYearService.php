<?php

namespace App\Services;

use App\Models\AcademicYear;
use Illuminate\Support\Facades\DB;

class AcademicYearService
{
    public function __construct(
        private AuditLogService $auditLogService,
    ) {}

    /**
     * Create a new academic year.
     * If marked active, deactivates all other academic years first.
     *
     * @param  array{name: string, start_date: string, end_date: string, is_active?: bool}  $data
     */
    public function create(array $data): AcademicYear
    {
        return DB::transaction(function () use ($data) {
            $isActive = (bool) ($data['is_active'] ?? false);

            if ($isActive) {
                AcademicYear::where('is_active', true)->update(['is_active' => false]);
            }

            return AcademicYear::create([
                'name' => $data['name'],
                'start_date' => $data['start_date'],
                'end_date' => $data['end_date'],
                'is_active' => $isActive,
            ]);
        });
    }

    /**
     * Update an existing academic year.
     * If marked active, deactivates all other academic years first.
     *
     * @param  array{name: string, start_date: string, end_date: string, is_active?: bool}  $data
     */
    public function update(AcademicYear $academicYear, array $data): AcademicYear
    {
        return DB::transaction(function () use ($academicYear, $data) {
            $isActive = (bool) ($data['is_active'] ?? false);

            if ($isActive) {
                AcademicYear::where('id', '!=', $academicYear->id)
                    ->where('is_active', true)
                    ->update(['is_active' => false]);
            }

            $academicYear->update([
                'name' => $data['name'],
                'start_date' => $data['start_date'],
                'end_date' => $data['end_date'],
                'is_active' => $isActive,
            ]);

            return $academicYear;
        });
    }

    /**
     * Set the given academic year as the sole active academic year.
     */
    public function activate(AcademicYear $academicYear): void
    {
        DB::transaction(function () use ($academicYear) {
            AcademicYear::where('id', '!=', $academicYear->id)
                ->where('is_active', true)
                ->update(['is_active' => false]);

            $academicYear->update(['is_active' => true]);
        });

        $this->auditLogService->record(
            'academic_year.activated',
            $academicYear,
            "Activated academic year {$academicYear->name}.",
            ['name' => $academicYear->name],
        );
    }
}
