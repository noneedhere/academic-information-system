<?php

namespace App\Services;

use App\Enums\AttendanceStatus;
use App\Enums\BillStatus;
use App\Models\Attendance;
use App\Models\Bill;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\Response;
use Illuminate\Support\Collection;
use Symfony\Component\HttpFoundation\StreamedResponse;

class ReportExportService
{
    /**
     * Export attendance records as an Excel-compatible UTF-8 CSV download.
     *
     * @param  Collection<int, Attendance>  $attendances
     */
    public function exportAttendanceCsv(Collection $attendances, string $filename): StreamedResponse
    {
        $headers = [
            'Date',
            'Time',
            'Student Name',
            'Username',
            'Classroom',
            'Teacher',
            'Status',
            'Notes',
        ];

        $rows = $attendances->map(fn (Attendance $attendance): array => [
            $attendance->date->format('Y-m-d'),
            $attendance->time,
            $attendance->student?->name ?? '—',
            $attendance->student?->username ?? '—',
            $attendance->student?->classroom?->name ?? 'Unassigned',
            $attendance->teacher?->name ?? '—',
            $attendance->status->label(),
            $attendance->notes ?? '',
        ]);

        return $this->streamCsv($filename, $headers, $rows);
    }

    /**
     * Export attendance records as a formatted PDF report.
     *
     * @param  Collection<int, Attendance>  $attendances
     * @param  array<string, string>  $filterSummary
     */
    public function exportAttendancePdf(
        Collection $attendances,
        array $filterSummary,
        string $title,
        string $filename,
    ): Response {
        $total = $attendances->count();
        $presentCount = $attendances->where('status', AttendanceStatus::Present)->count();
        $sickCount = $attendances->where('status', AttendanceStatus::Sick)->count();
        $permissionCount = $attendances->where('status', AttendanceStatus::Permission)->count();
        $absentCount = $attendances->where('status', AttendanceStatus::Absent)->count();
        $attendanceRate = $total > 0 ? round(($presentCount / $total) * 100, 1) : 0;

        $pdf = Pdf::loadView('exports.attendance-pdf', [
            'title' => $title,
            'attendances' => $attendances,
            'filterSummary' => $filterSummary,
            'generatedAt' => now()->format('d M Y, H:i'),
            'stats' => [
                'total' => $total,
                'present' => $presentCount,
                'sick' => $sickCount,
                'permission' => $permissionCount,
                'absent' => $absentCount,
                'rate' => $attendanceRate,
            ],
        ])->setPaper('a4', 'landscape');

        return $pdf->download($filename);
    }

    /**
     * Export bill records as an Excel-compatible UTF-8 CSV download.
     *
     * @param  Collection<int, Bill>  $bills
     */
    public function exportBillsCsv(Collection $bills, string $filename): StreamedResponse
    {
        $headers = [
            'Title',
            'Student Name',
            'Username',
            'Classroom',
            'Amount (IDR)',
            'Due Date',
            'Status',
            'Overdue',
            'Description',
        ];

        $rows = $bills->map(fn (Bill $bill): array => [
            $bill->title,
            $bill->student?->name ?? '—',
            $bill->student?->username ?? '—',
            $bill->student?->classroom?->name ?? 'Unassigned',
            number_format((float) $bill->amount, 2, '.', ''),
            $bill->due_date->format('Y-m-d'),
            $bill->status->label(),
            $bill->is_overdue ? 'Yes' : 'No',
            $bill->description ?? '',
        ]);

        return $this->streamCsv($filename, $headers, $rows);
    }

    /**
     * Export bill records as a formatted PDF financial report.
     *
     * @param  Collection<int, Bill>  $bills
     * @param  array<string, string>  $filterSummary
     */
    public function exportBillsPdf(
        Collection $bills,
        array $filterSummary,
        string $filename,
    ): Response {
        $totalCount = $bills->count();
        $paidBills = $bills->where('status', BillStatus::Paid);
        $unpaidBills = $bills->where('status', BillStatus::Unpaid);

        $totalAmount = (float) $bills->sum('amount');
        $paidAmount = (float) $paidBills->sum('amount');
        $unpaidAmount = (float) $unpaidBills->sum('amount');
        $overdueCount = $bills->filter(fn (Bill $bill) => $bill->is_overdue)->count();

        $pdf = Pdf::loadView('exports.bills-pdf', [
            'title' => 'Billing & Tuition Financial Report',
            'bills' => $bills,
            'filterSummary' => $filterSummary,
            'generatedAt' => now()->format('d M Y, H:i'),
            'stats' => [
                'total_count' => $totalCount,
                'paid_count' => $paidBills->count(),
                'unpaid_count' => $unpaidBills->count(),
                'overdue_count' => $overdueCount,
                'total_amount' => $totalAmount,
                'paid_amount' => $paidAmount,
                'unpaid_amount' => $unpaidAmount,
            ],
        ])->setPaper('a4', 'landscape');

        return $pdf->download($filename);
    }

    /**
     * Stream a UTF-8 CSV download with BOM and spreadsheet formula-injection sanitization.
     *
     * @param  array<int, string>  $headers
     * @param  iterable<int, array<int, scalar|null>>  $rows
     */
    private function streamCsv(string $filename, array $headers, iterable $rows): StreamedResponse
    {
        return response()->streamDownload(function () use ($headers, $rows): void {
            $handle = fopen('php://output', 'w');

            // UTF-8 BOM ensures Microsoft Excel renders UTF-8 characters properly
            fwrite($handle, "\xEF\xBB\xBF");

            fputcsv($handle, $headers);

            foreach ($rows as $row) {
                fputcsv($handle, array_map([$this, 'sanitizeCsvCell'], $row));
            }

            fclose($handle);
        }, $filename, [
            'Content-Type' => 'text/csv; charset=UTF-8',
        ]);
    }

    /**
     * Neutralize leading formula characters to prevent CSV injection in spreadsheets.
     */
    private function sanitizeCsvCell(mixed $value): string
    {
        $str = (string) ($value ?? '');

        if ($str !== '' && in_array($str[0], ['=', '+', '-', '@', "\t", "\r"], true)) {
            // Preserve negative numbers while neutralizing formula strings
            if (! is_numeric($str)) {
                return "'".$str;
            }
        }

        return $str;
    }
}
