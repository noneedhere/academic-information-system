<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Report Card — {{ $student->name }}</title>
    <style>
        body { font-family: DejaVu Sans, sans-serif; font-size: 10.5px; color: #1f2937; padding: 20px; }
        .header { border-bottom: 2px solid #4f46e5; padding-bottom: 10px; margin-bottom: 16px; }
        .brand { font-size: 16px; font-weight: bold; color: #312e81; margin: 0; }
        .title { font-size: 12px; font-weight: bold; margin: 3px 0 0 0; }
        .meta-table { width: 100%; border-collapse: collapse; margin-bottom: 14px; }
        .meta-table td { padding: 3px 0; }
        .data-table { width: 100%; border-collapse: collapse; margin-bottom: 16px; }
        .data-table th { background: #eef2ff; color: #312e81; padding: 7px 8px; text-align: left; border-bottom: 1px solid #c7d2fe; font-size: 9.5px; text-transform: uppercase; }
        .data-table td { padding: 7px 8px; border-bottom: 1px solid #e5e7eb; }
        .center { text-align: center; }
        .summary-box { background: #f8fafc; border: 1px solid #e2e8f0; border-radius: 5px; padding: 10px 14px; margin-bottom: 16px; }
        .footer { margin-top: 24px; font-size: 9px; color: #9ca3af; text-align: right; }
    </style>
</head>
<body>
    <div class="header">
        <p class="brand">SIAKAD — ACADEMIC REPORT CARD (E-REPORT)</p>
        <p class="title">Semester {{ $semester }} · Academic Year {{ $academicYear?->name ?? '—' }}</p>
    </div>

    <table class="meta-table">
        <tr>
            <td style="width: 22%; color: #6b7280;">Student Name</td>
            <td style="width: 34%;"><strong>{{ $student->name }}</strong></td>
            <td style="width: 20%; color: #6b7280;">Classroom</td>
            <td><strong>{{ $student->classroom?->name ?? 'Unassigned' }}</strong></td>
        </tr>
        <tr>
            <td style="color: #6b7280;">Username / ID</td>
            <td>{{ $student->username }}</td>
            <td style="color: #6b7280;">Homeroom Teacher</td>
            <td>{{ $student->classroom?->homeroomTeacher?->name ?? '—' }}</td>
        </tr>
    </table>

    <table class="data-table">
        <thead>
            <tr>
                <th style="width: 11%;">Code</th>
                <th style="width: 29%;">Subject</th>
                <th class="center" style="width: 12%;">Assign.</th>
                <th class="center" style="width: 12%;">Midterm</th>
                <th class="center" style="width: 12%;">Final</th>
                <th class="center" style="width: 12%;">Score</th>
                <th class="center" style="width: 12%;">Grade</th>
            </tr>
        </thead>
        <tbody>
            @forelse ($grades as $grade)
                <tr>
                    <td style="font-family: monospace;">{{ $grade->subject?->code }}</td>
                    <td><strong>{{ $grade->subject?->name }}</strong></td>
                    <td class="center">{{ number_format((float) $grade->assignment_score, 1) }}</td>
                    <td class="center">{{ number_format((float) $grade->midterm_score, 1) }}</td>
                    <td class="center">{{ number_format((float) $grade->final_score, 1) }}</td>
                    <td class="center"><strong>{{ number_format((float) $grade->final_grade, 1) }}</strong></td>
                    <td class="center"><strong>{{ $grade->letter_grade }}</strong></td>
                </tr>
            @empty
                <tr>
                    <td colspan="7" class="center" style="padding: 18px; color: #9ca3af;">No grades recorded for this semester.</td>
                </tr>
            @endforelse
        </tbody>
    </table>

    <div class="summary-box">
        <strong>Semester Average:</strong> {{ number_format($averageScore, 2) }} ({{ $averageLetter }})
        &nbsp;&nbsp;|&nbsp;&nbsp;
        <strong>Attendance Summary:</strong>
        Present: {{ $attendanceSummary['present'] }},
        Late: {{ $attendanceSummary['late'] }},
        Sick: {{ $attendanceSummary['sick'] }},
        Permission: {{ $attendanceSummary['permission'] }},
        Absent: {{ $attendanceSummary['absent'] }}
    </div>

    <div class="footer">
        Generated electronically by SIAKAD on {{ $printedAt }}.
    </div>
</body>
</html>
