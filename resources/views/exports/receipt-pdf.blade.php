<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Official Receipt {{ $receiptNumber }}</title>
    <style>
        body { font-family: DejaVu Sans, sans-serif; font-size: 11px; color: #1f2937; padding: 24px; }
        .header { border-bottom: 2px solid #4f46e5; padding-bottom: 12px; margin-bottom: 18px; }
        .header-table { width: 100%; border-collapse: collapse; }
        .brand { font-size: 18px; font-weight: bold; color: #312e81; margin: 0; }
        .subtitle { font-size: 10px; color: #6b7280; margin: 2px 0 0 0; }
        .receipt-badge { display: inline-block; background: #dcfce7; color: #166534; padding: 4px 10px; border-radius: 999px; font-weight: bold; font-size: 10px; }
        .info-table { width: 100%; border-collapse: collapse; margin-bottom: 18px; }
        .info-table td { padding: 5px 0; vertical-align: top; }
        .label { color: #6b7280; width: 28%; }
        .items-table { width: 100%; border-collapse: collapse; margin-bottom: 18px; }
        .items-table th { background: #eef2ff; color: #312e81; text-align: left; padding: 8px 10px; border-bottom: 1px solid #c7d2fe; font-size: 10px; text-transform: uppercase; }
        .items-table td { padding: 10px; border-bottom: 1px solid #e5e7eb; }
        .total-box { background: #f8fafc; border: 1px solid #e2e8f0; border-radius: 6px; padding: 12px 16px; text-align: right; }
        .total-amount { font-size: 18px; font-weight: bold; color: #15803d; margin-top: 4px; }
        .footer { margin-top: 28px; font-size: 9px; color: #9ca3af; text-align: center; border-top: 1px solid #e5e7eb; padding-top: 10px; }
    </style>
</head>
<body>
    <div class="header">
        <table class="header-table">
            <tr>
                <td>
                    <p class="brand">SIAKAD — OFFICIAL PAYMENT RECEIPT</p>
                    <p class="subtitle">Academic Information System · Tuition & Fee Administration</p>
                </td>
                <td style="text-align: right;">
                    <span class="receipt-badge">PAID / LUNAS</span>
                    <p style="font-family: monospace; font-size: 11px; margin: 6px 0 0 0;"><strong>{{ $receiptNumber }}</strong></p>
                </td>
            </tr>
        </table>
    </div>

    <table class="info-table">
        <tr>
            <td class="label">Student Name</td>
            <td><strong>{{ $bill->student?->name ?? '—' }}</strong> ({{ '@' . ($bill->student?->username ?? '—') }})</td>
        </tr>
        <tr>
            <td class="label">Classroom / Academic Year</td>
            <td>{{ $bill->student?->classroom?->name ?? 'Unassigned' }} {{ $bill->student?->classroom?->academicYear ? '· ' . $bill->student->classroom->academicYear->name : '' }}</td>
        </tr>
        <tr>
            <td class="label">Payment Date</td>
            <td>{{ ($bill->paid_at ?? $bill->updated_at)->format('d M Y, H:i') }}</td>
        </tr>
        @if ($payment)
            <tr>
                <td class="label">Payment Method & Ref</td>
                <td>{{ $payment->methodLabel() }} · <span style="font-family: monospace;">{{ $payment->reference_code }}</span></td>
            </tr>
        @endif
    </table>

    <table class="items-table">
        <thead>
            <tr>
                <th>Description</th>
                <th style="width: 22%;">Due Date</th>
                <th style="width: 24%; text-align: right;">Amount</th>
            </tr>
        </thead>
        <tbody>
            <tr>
                <td>
                    <strong>{{ $bill->title }}</strong>
                    @if ($bill->description)
                        <br><span style="color: #6b7280; font-size: 9.5px;">{{ $bill->description }}</span>
                    @endif
                </td>
                <td>{{ $bill->due_date->format('d M Y') }}</td>
                <td style="text-align: right; font-weight: bold;">{{ $bill->formattedAmount() }}</td>
            </tr>
        </tbody>
    </table>

    <div class="total-box">
        <div style="font-size: 9.5px; color: #64748b; text-transform: uppercase;">Total Paid</div>
        <div class="total-amount">{{ $bill->formattedAmount() }}</div>
    </div>

    <div class="footer">
        This is a computer-generated official receipt from SIAKAD ({{ $receiptNumber }}). Printed on {{ $printedAt }}.
    </div>
</body>
</html>
