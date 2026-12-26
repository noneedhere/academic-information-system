<?php

namespace App\Services;

use App\Enums\BillStatus;
use App\Models\Bill;
use App\Models\Role;
use App\Models\User;
use App\Notifications\BillReminderNotification;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class BillService
{
    public function __construct(
        private AuditLogService $auditLogService,
    ) {}

    /**
     * Toggle a bill's payment status between paid and unpaid.
     */
    public function toggleStatus(Bill $bill): void
    {
        $oldStatus = $bill->status;
        $newStatus = $oldStatus === BillStatus::Paid
            ? BillStatus::Unpaid
            : BillStatus::Paid;

        $bill->status = $newStatus;
        if ($newStatus === BillStatus::Paid) {
            $bill->paid_amount = $bill->amount;
            $bill->paid_at ??= now();
            $bill->save();
            $bill->ensureReceiptNumber();
        } else {
            $bill->paid_amount = 0;
            $bill->save();
        }

        $bill->loadMissing('student');

        $this->auditLogService->record(
            'bill.status_toggled',
            $bill,
            "Changed bill '{$bill->title}' for {$bill->student?->name} from {$oldStatus->label()} to {$newStatus->label()}.",
            [
                'from' => $oldStatus->value,
                'to' => $newStatus->value,
                'amount' => (string) $bill->amount,
            ],
        );
    }

    /**
     * Generate bills in bulk for students matching the given target criteria.
     *
     * @param  array{
     *     target_type: string,
     *     classroom_id?: int|string|null,
     *     grade_level?: string|null,
     *     academic_year_id?: int|string|null,
     *     title: string,
     *     description?: string|null,
     *     amount: numeric-string|int|float,
     *     due_date: string,
     *     status?: string|null,
     *     skip_duplicates?: bool|int|string|null
     * }  $data
     * @return array{created: int, skipped: int, total_targeted: int}
     *
     * @throws ValidationException
     */
    public function generateBulkBills(array $data): array
    {
        $studentIds = $this->resolveTargetStudentIds($data);

        if (empty($studentIds)) {
            throw ValidationException::withMessages([
                'target_type' => 'No students match the selected target criteria.',
            ]);
        }

        $title = trim($data['title']);
        $description = isset($data['description']) && trim((string) $data['description']) !== ''
            ? trim((string) $data['description'])
            : null;
        $status = $data['status'] ?? BillStatus::Unpaid->value;
        $skipDuplicates = (bool) ($data['skip_duplicates'] ?? false);

        $existingStudentIds = [];

        if ($skipDuplicates) {
            $existingStudentIds = Bill::whereIn('student_id', $studentIds)
                ->where('title', $title)
                ->pluck('student_id')
                ->all();
        }

        $targetIds = array_values(array_diff($studentIds, $existingStudentIds));
        $skippedCount = count($studentIds) - count($targetIds);

        if (! empty($targetIds)) {
            $createdBills = [];

            DB::transaction(function () use ($targetIds, $title, $description, $data, $status, &$createdBills): void {
                foreach ($targetIds as $studentId) {
                    $createdBills[] = Bill::create([
                        'student_id' => $studentId,
                        'title' => $title,
                        'description' => $description,
                        'amount' => $data['amount'],
                        'due_date' => $data['due_date'],
                        'status' => $status,
                    ]);
                }
            });

            // Notify each billed student and linked parents (queued)
            $studentsMap = User::with('parents')->whereIn('id', $targetIds)->get()->keyBy('id');
            foreach ($createdBills as $bill) {
                $student = $studentsMap->get($bill->student_id);
                if ($student) {
                    $notification = new BillReminderNotification($bill, 'created');
                    $student->notify($notification);

                    foreach ($student->parents as $parent) {
                        $parent->notify($notification);
                    }
                }
            }

            $this->auditLogService->record(
                'bill.bulk_generated',
                null,
                'Bulk generated '.count($createdBills)." bill(s) titled '{$title}' (target: {$data['target_type']}).",
                [
                    'title' => $title,
                    'target_type' => $data['target_type'],
                    'amount' => (string) $data['amount'],
                    'created' => count($createdBills),
                    'skipped' => $skippedCount,
                ],
            );
        }

        return [
            'created' => count($targetIds),
            'skipped' => $skippedCount,
            'total_targeted' => count($studentIds),
        ];
    }

    /**
     * Resolve student IDs matching the requested bulk billing target.
     *
     * @param  array<string, mixed>  $data
     * @return array<int, int>
     */
    private function resolveTargetStudentIds(array $data): array
    {
        $query = User::whereHas('role', fn ($q) => $q->where('slug', Role::STUDENT));

        match ($data['target_type']) {
            'classroom' => $query->where('classroom_id', $data['classroom_id']),
            'grade_level' => $query->whereHas('classroom', function ($q) use ($data): void {
                $q->where('grade_level', $data['grade_level']);

                if (! empty($data['academic_year_id'])) {
                    $q->where('academic_year_id', $data['academic_year_id']);
                }
            }),
            'academic_year' => $query->whereHas('classroom', function ($q) use ($data): void {
                $q->where('academic_year_id', $data['academic_year_id']);
            }),
            'all_students' => null,
        };

        return $query->pluck('id')->map(fn ($id) => (int) $id)->all();
    }
}
