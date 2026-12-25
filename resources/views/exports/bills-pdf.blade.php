<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>{{ $title }}</title>
    <style>
        body {
            font-family: DejaVu Sans, sans-serif;
            font-size: 10px;
            color: #1f2937;
            margin: 0;
            padding: 16px;
        }
        .header {
            border-bottom: 2px solid #4f46e5;
            padding-bottom: 10px;
            margin-bottom: 14px;
        }
        .header-table {
            width: 100%;
            border-collapse: collapse;
        }
        .brand {
            font-size: 16px;
            font-weight: bold;
            color: #312e81;
            margin: 0;
        }
        .report-title {
            font-size: 13px;
            font-weight: bold;
            color: #111827;
            margin: 3px 0 0 0;
        }
        .meta {
            text-align: right;
            font-size: 9px;
            color: #6b7280;
        }
        .filters {
            background: #f9fafb;
            border: 1px solid #e5e7eb;
            border-radius: 4px;
            padding: 6px 10px;
            margin-bottom: 12px;
            font-size: 9px;
            color: #4b5563;
        }
        .stats-table {
            width: 100%;
            border-collapse: separate;
            border-spacing: 6px 0;
            margin: 0 -6px 14px -6px;
        }
        .stat-box {
            background: #f8fafc;
            border: 1px solid #e2e8f0;
            border-radius: 4px;
            padding: 7px 10px;
            text-align: center;
        }
        .stat-label {
            font-size: 8px;
            text-transform: uppercase;
            color: #64748b;
            margin-bottom: 2px;
        }
        .stat-value {
            font-size: 12px;
            font-weight: bold;
            color: #0f172a;
        }
        .data-table {
            width: 100%;
            border-collapse: collapse;
        }
        .data-table th {
            background: #eef2ff;
            color: #312e81;
            font-size: 8.5px;
            text-transform: uppercase;
            text-align: left;
            padding: 6px 7px;
            border-bottom: 1px solid #c7d2fe;
        }
        .data-table td {
            padding: 5.5px 7px;
            border-bottom: 1px solid #f1f5f9;
            vertical-align: top;
        }
        .data-table tr:nth-child(even) td {
            background: #fafafa;
        }
        .text-right {
            text-align: right;
        }
        .badge {
            display: inline-block;
            padding: 2px 6px;
            border-radius: 999px;
            font-size: 8px;
            font-weight: bold;
        }
        .badge-emerald { background: #dcfce7; color: #166534; }
        .badge-amber { background: #fef3c7; color: #92400e; }
        .overdue {
            color: #dc2626;
            font-size: 8px;
            font-weight: bold;
        }
        .empty {
            text-align: center;
            padding: 24px;
            color: #9ca3af;
        }
        .footer {
            margin-top: 14px;
            font-size: 8.5px;
            color: #9ca3af;
            text-align: right;
        }
    </style>
</head>
<body>
    <div class="header">
        <table class="header-table">
            <tr>
                <td>
                    <p class="brand">SIAKAD — Academic Information System</p>
                    <p class="report-title">{{ $title }}</p>
                </td>
                <td class="meta">
                    Generated: {{ $generatedAt }}<br>
                    Total Bills: {{ $stats['total_count'] }}
                </td>
            </tr>
        </table>
    </div>

    @if (!empty($filterSummary))
        <div class="filters">
            <strong>Applied Filters:</strong>
            @foreach ($filterSummary as $label => $value)
                {{ $label }}: <strong>{{ $value }}</strong>@if (!$loop->last) &nbsp;|&nbsp; @endif
            @endforeach
        </div>
    @endif

    <table class="stats-table">
        <tr>
            <td class="stat-box">
                <div class="stat-label">Total Billed ({{ $stats['total_count'] }})</div>
                <div class="stat-value">Rp {{ number_format($stats['total_amount'], 0, ',', '.') }}</div>
            </td>
            <td class="stat-box">
                <div class="stat-label">Paid ({{ $stats['paid_count'] }})</div>
                <div class="stat-value" style="color: #15803d;">Rp {{ number_format($stats['paid_amount'], 0, ',', '.') }}</div>
            </td>
            <td class="stat-box">
                <div class="stat-label">Unpaid ({{ $stats['unpaid_count'] }})</div>
                <div class="stat-value" style="color: #b45309;">Rp {{ number_format($stats['unpaid_amount'], 0, ',', '.') }}</div>
            </td>
            <td class="stat-box">
                <div class="stat-label">Overdue Bills</div>
                <div class="stat-value" style="color: #b91c1c;">{{ $stats['overdue_count'] }}</div>
            </td>
        </tr>
    </table>

    <table class="data-table">
        <thead>
            <tr>
                <th style="width: 4%;">#</th>
                <th style="width: 24%;">Bill Title</th>
                <th style="width: 19%;">Student</th>
                <th style="width: 11%;">Classroom</th>
                <th style="width: 14%;" class="text-right">Amount</th>
                <th style="width: 12%;">Due Date</th>
                <th style="width: 16%;">Status</th>
            </tr>
        </thead>
        <tbody>
            @forelse ($bills as $index => $bill)
                <tr>
                    <td>{{ $index + 1 }}</td>
                    <td>
                        <strong>{{ $bill->title }}</strong>
                        @if ($bill->description)
                            <br><span style="color: #6b7280; font-size: 8.5px;">{{ $bill->description }}</span>
                        @endif
                    </td>
                    <td>
                        <strong>{{ $bill->student?->name ?? '—' }}</strong><br>
                        <span style="color: #6b7280; font-size: 8.5px;">{{ '@' . ($bill->student?->username ?? '—') }}</span>
                    </td>
                    <td>{{ $bill->student?->classroom?->name ?? 'Unassigned' }}</td>
                    <td class="text-right" style="font-weight: bold;">{{ $bill->formattedAmount() }}</td>
                    <td>{{ $bill->due_date->format('d M Y') }}</td>
                    <td>
                        <span class="badge badge-{{ $bill->status->color() }}">
                            {{ $bill->status->label() }}
                        </span>
                        @if ($bill->is_overdue)
                            <span class="overdue">&nbsp;OVERDUE</span>
                        @endif
                    </td>
                </tr>
            @empty
                <tr>
                    <td colspan="7" class="empty">No bills match the selected filters.</td>
                </tr>
            @endforelse
        </tbody>
    </table>

    <div class="footer">
        SIAKAD Financial Report · Printed on {{ $generatedAt }}
    </div>
</body>
</html>
