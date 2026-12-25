{{-- Admin Dashboard Partial --}}
<div class="space-y-6">
    {{-- Stats Row --}}
    <div class="grid grid-cols-1 sm:grid-cols-2 xl:grid-cols-4 gap-4">
        {{-- Users --}}
        <div class="stat-card">
            <div class="stat-icon bg-primary-50 text-primary-600">
                <svg class="w-6 h-6" fill="none" viewBox="0 0 24 24" stroke-width="1.5" stroke="currentColor">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M15 19.128a9.38 9.38 0 0 0 2.625.372 9.337 9.337 0 0 0 4.121-.952 4.125 4.125 0 0 0-7.533-2.493M15 19.128v-.003c0-1.113-.285-2.16-.786-3.07M15 19.128v.106A12.318 12.318 0 0 1 8.624 21c-2.331 0-4.512-.645-6.374-1.766l-.001-.109a6.375 6.375 0 0 1 11.964-3.07M12 6.375a3.375 3.375 0 1 1-6.75 0 3.375 3.375 0 0 1 6.75 0Zm8.25 2.25a2.625 2.625 0 1 1-5.25 0 2.625 2.625 0 0 1 5.25 0Z" />
                </svg>
            </div>
            <div class="min-w-0 flex-1">
                <p class="text-sm text-gray-500">Total Users</p>
                <p class="text-2xl font-bold text-gray-900">{{ $adminCount + $teacherCount + $studentCount }}</p>
                <div class="flex flex-wrap items-center gap-x-1.5 gap-y-0.5 mt-1 text-xs text-gray-400">
                    <span>{{ $adminCount }} admin</span>
                    <span>·</span>
                    <span>{{ $teacherCount }} teachers</span>
                    <span>·</span>
                    <span>{{ $studentCount }} students</span>
                </div>
            </div>
        </div>

        {{-- Today's Attendance --}}
        <div class="stat-card">
            <div class="stat-icon bg-emerald-50 text-emerald-600">
                <svg class="w-6 h-6" fill="none" viewBox="0 0 24 24" stroke-width="1.5" stroke="currentColor">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M9 12.75 11.25 15 15 9.75M21 12a9 9 0 1 1-18 0 9 9 0 0 1 18 0Z" />
                </svg>
            </div>
            <div class="min-w-0 flex-1">
                <p class="text-sm text-gray-500">Today's Attendance</p>
                <p class="text-2xl font-bold text-gray-900">{{ $todayAttendanceCount }}</p>
                <p class="text-xs text-gray-400 mt-1">records submitted today</p>
            </div>
        </div>

        {{-- Bills Overview --}}
        <div class="stat-card">
            <div class="stat-icon bg-amber-50 text-amber-600">
                <svg class="w-6 h-6" fill="none" viewBox="0 0 24 24" stroke-width="1.5" stroke="currentColor">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M12 6v12m-3-2.818.879.659c1.171.879 3.07.879 4.242 0 1.172-.879 1.172-2.303 0-3.182C13.536 12.219 12.768 12 12 12c-.725 0-1.45-.22-2.003-.659-1.106-.879-1.106-2.303 0-3.182s2.9-.879 4.006 0l.415.33M21 12a9 9 0 1 1-18 0 9 9 0 0 1 18 0Z" />
                </svg>
            </div>
            <div class="min-w-0 flex-1">
                <p class="text-sm text-gray-500">Bills</p>
                <p class="text-2xl font-bold text-gray-900">{{ $paidBills + $unpaidBills }}</p>
                <div class="flex flex-wrap items-center gap-x-1.5 gap-y-0.5 mt-1 text-xs text-gray-400">
                    <span class="text-emerald-600">{{ $paidBills }} paid</span>
                    <span>·</span>
                    <span class="text-amber-600">{{ $unpaidBills }} unpaid</span>
                </div>
            </div>
        </div>

        {{-- Classrooms & Active Academic Year --}}
        <div class="stat-card">
            <div class="stat-icon bg-sky-50 text-sky-600">
                <svg class="w-6 h-6" fill="none" viewBox="0 0 24 24" stroke-width="1.5" stroke="currentColor">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M3.75 21h16.5M4.5 3h15M5.25 3v18m13.5-18v18M9 6.75h1.5m-1.5 3h1.5m-1.5 3h1.5m3-6H15m-1.5 3H15m-1.5 3H15M9 21v-3.375c0-.621.504-1.125 1.125-1.125h3.75c.621 0 1.125.504 1.125 1.125V21" />
                </svg>
            </div>
            <div class="min-w-0 flex-1">
                <p class="text-sm text-gray-500">Classrooms</p>
                <p class="text-2xl font-bold text-gray-900">{{ $classroomCount }}</p>
                <p class="text-xs text-gray-400 mt-1">
                    @if ($activeAcademicYear)
                        AY {{ $activeAcademicYear->name }}
                    @else
                        No active academic year
                    @endif
                </p>
            </div>
        </div>
    </div>

    {{-- Quick Actions --}}
    <x-card title="Quick Actions" subtitle="Frequently used actions">
        <div class="grid grid-cols-1 sm:grid-cols-2 xl:grid-cols-4 gap-3">
            <a href="{{ route('admin.users.create') }}"
               class="flex items-center gap-3 p-4 rounded-xl border border-gray-200 hover:border-primary-300 hover:bg-primary-50/50 transition-all group">
                <div class="w-10 h-10 rounded-lg bg-primary-100 text-primary-600 flex items-center justify-center group-hover:bg-primary-200 transition-colors">
                    <svg class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke-width="1.5" stroke="currentColor">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M18 7.5v3m0 0v3m0-3h3m-3 0h-3m-2.25-4.125a3.375 3.375 0 1 1-6.75 0 3.375 3.375 0 0 1 6.75 0ZM3 19.235v-.11a6.375 6.375 0 0 1 12.75 0v.109A12.318 12.318 0 0 1 9.374 21c-2.331 0-4.512-.645-6.374-1.766Z" />
                    </svg>
                </div>
                <div>
                    <p class="text-sm font-semibold text-gray-900">Add User</p>
                    <p class="text-xs text-gray-500">Create new account</p>
                </div>
            </a>

            <a href="{{ route('admin.bills.create') }}"
               class="flex items-center gap-3 p-4 rounded-xl border border-gray-200 hover:border-emerald-300 hover:bg-emerald-50/50 transition-all group">
                <div class="w-10 h-10 rounded-lg bg-emerald-100 text-emerald-600 flex items-center justify-center group-hover:bg-emerald-200 transition-colors">
                    <svg class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke-width="1.5" stroke="currentColor">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M12 4.5v15m7.5-7.5h-15" />
                    </svg>
                </div>
                <div>
                    <p class="text-sm font-semibold text-gray-900">Create Bill</p>
                    <p class="text-xs text-gray-500">New student billing</p>
                </div>
            </a>

            <a href="{{ route('admin.attendance.index') }}"
               class="flex items-center gap-3 p-4 rounded-xl border border-gray-200 hover:border-amber-300 hover:bg-amber-50/50 transition-all group">
                <div class="w-10 h-10 rounded-lg bg-amber-100 text-amber-600 flex items-center justify-center group-hover:bg-amber-200 transition-colors">
                    <svg class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke-width="1.5" stroke="currentColor">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M10.125 2.25h-4.5c-.621 0-1.125.504-1.125 1.125v17.25c0 .621.504 1.125 1.125 1.125h12.75c.621 0 1.125-.504 1.125-1.125v-9M10.125 2.25h.375a9 9 0 0 1 9 9v.375M10.125 2.25A3.375 3.375 0 0 1 13.5 5.625v1.5c0 .621.504 1.125 1.125 1.125h1.5a3.375 3.375 0 0 1 3.375 3.375M9 15l2.25 2.25L15 12" />
                    </svg>
                </div>
                <div>
                    <p class="text-sm font-semibold text-gray-900">View Attendance</p>
                    <p class="text-xs text-gray-500">All records</p>
                </div>
            </a>

            <a href="{{ route('admin.classrooms.index') }}"
               class="flex items-center gap-3 p-4 rounded-xl border border-gray-200 hover:border-sky-300 hover:bg-sky-50/50 transition-all group">
                <div class="w-10 h-10 rounded-lg bg-sky-100 text-sky-600 flex items-center justify-center group-hover:bg-sky-200 transition-colors">
                    <svg class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke-width="1.5" stroke="currentColor">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M3.75 21h16.5M4.5 3h15M5.25 3v18m13.5-18v18M9 6.75h1.5m-1.5 3h1.5m-1.5 3h1.5m3-6H15m-1.5 3H15m-1.5 3H15M9 21v-3.375c0-.621.504-1.125 1.125-1.125h3.75c.621 0 1.125.504 1.125 1.125V21" />
                    </svg>
                </div>
                <div>
                    <p class="text-sm font-semibold text-gray-900">Manage Classrooms</p>
                    <p class="text-xs text-gray-500">Classes & rosters</p>
                </div>
            </a>
        </div>
    </x-card>

    {{-- Early Warning System (EWS) --}}
    <div class="grid grid-cols-1 lg:grid-cols-2 gap-6">
        {{-- Attendance Risk Alerts --}}
        <x-card title="Early Warning: Attendance Risk"
                subtitle="{{ $attendanceRisk['total_at_risk'] }} student(s) below 75% attendance or with ≥ 2 recent absences"
                :padding="false">
            <x-slot:headerActions>
                @if ($pendingLeaveRequests > 0)
                    <a href="{{ route('leave-requests.index', ['status' => 'pending']) }}" class="badge-amber hover:opacity-80">
                        {{ $pendingLeaveRequests }} Pending Leave
                    </a>
                @endif
            </x-slot:headerActions>

            @if ($attendanceRisk['students']->isNotEmpty())
                <div class="overflow-x-auto">
                    <table class="data-table">
                        <thead>
                            <tr>
                                <th>Student</th>
                                <th class="text-center">Rate</th>
                                <th>Risk Indicator</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach ($attendanceRisk['students'] as $item)
                                <tr>
                                    <td>
                                        <p class="font-medium text-gray-900 text-sm">{{ $item['student']->name }}</p>
                                        <p class="text-xs text-gray-400">{{ $item['student']->classroom?->name ?? 'Unassigned' }}</p>
                                    </td>
                                    <td class="text-center">
                                        <span class="badge-{{ $item['attendance_rate'] < 75 ? 'red' : 'amber' }}">
                                            {{ $item['attendance_rate'] }}%
                                        </span>
                                    </td>
                                    <td>
                                        <div class="flex flex-wrap gap-1">
                                            @foreach ($item['reasons'] as $reason)
                                                <span class="badge-red">{{ $reason }}</span>
                                            @endforeach
                                        </div>
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            @else
                <div class="text-center py-8 px-5 text-gray-400">
                    <p class="text-sm font-medium text-emerald-600">All students are within healthy attendance thresholds.</p>
                </div>
            @endif
        </x-card>

        {{-- Overdue Billing Alerts --}}
        <x-card title="Early Warning: Overdue Bills"
                subtitle="{{ $overdueBilling['overdue_count'] }} overdue bill(s) totaling Rp {{ number_format($overdueBilling['overdue_amount'], 0, ',', '.') }}"
                :padding="false">
            <x-slot:headerActions>
                <a href="{{ route('admin.bills.index', ['status' => 'unpaid']) }}" class="btn-ghost btn-sm">View Unpaid →</a>
            </x-slot:headerActions>

            @if ($overdueBilling['bills']->isNotEmpty())
                <div class="overflow-x-auto">
                    <table class="data-table">
                        <thead>
                            <tr>
                                <th>Student & Bill</th>
                                <th class="text-right">Amount</th>
                                <th class="text-right">Overdue</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach ($overdueBilling['bills'] as $item)
                                <tr>
                                    <td>
                                        <p class="font-medium text-gray-900 text-sm">{{ $item['bill']->student?->name ?? '—' }}</p>
                                        <p class="text-xs text-gray-400">{{ $item['bill']->title }}</p>
                                    </td>
                                    <td class="text-right font-semibold text-gray-900 text-sm whitespace-nowrap">
                                        {{ $item['bill']->formattedAmount() }}
                                    </td>
                                    <td class="text-right whitespace-nowrap">
                                        <span class="badge-red">{{ $item['days_overdue'] }}d late</span>
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            @else
                <div class="text-center py-8 px-5 text-gray-400">
                    <p class="text-sm font-medium text-emerald-600">No overdue bills detected.</p>
                </div>
            @endif
        </x-card>
    </div>
</div>
