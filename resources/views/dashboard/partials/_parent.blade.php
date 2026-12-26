{{-- Parent / Guardian Dashboard Partial --}}
<div class="space-y-6">
    @if ($childrenSummaries->isEmpty())
        <x-card title="No Linked Students Yet" subtitle="Contact your school administrator to link your children to this parent account">
            <p class="text-sm text-gray-500">Once linked, you can monitor daily attendance, tuition bills, schedules, and semester report cards here.</p>
        </x-card>
    @else
        <div class="grid grid-cols-1 lg:grid-cols-2 gap-6">
            @foreach ($childrenSummaries as $item)
                @php
                    $child = $item['student'];
                @endphp
                <x-card>
                    <div class="flex items-start justify-between gap-4 pb-4 border-b border-gray-100">
                        <div class="flex items-center gap-3">
                            <img src="{{ $child->profile_photo_url }}" alt="{{ $child->name }}"
                                 class="w-12 h-12 rounded-full object-cover ring-2 ring-primary-100">
                            <div>
                                <h3 class="text-base font-bold text-gray-900">{{ $child->name }}</h3>
                                <div class="flex flex-wrap items-center gap-1.5 mt-0.5">
                                    <span class="badge-sky">{{ $child->classroom?->name ?? 'Unassigned' }}</span>
                                    @if ($child->classroom?->academicYear)
                                        <span class="text-xs text-gray-400">AY {{ $child->classroom->academicYear->name }}</span>
                                    @endif
                                </div>
                            </div>
                        </div>
                        @if ($item['todayAttendance'])
                            <span class="badge-{{ $item['todayAttendance']->status->color() }}">
                                Today: {{ $item['todayAttendance']->status->label() }}
                            </span>
                        @else
                            <span class="badge bg-gray-100 text-gray-500">Today: Not recorded</span>
                        @endif
                    </div>

                    <div class="grid grid-cols-3 gap-3 py-4 text-center">
                        <div class="p-3 rounded-lg bg-surface-50">
                            <p class="text-xs text-gray-500">Attendance</p>
                            <p class="text-lg font-bold {{ $item['attendanceRate'] >= 75 ? 'text-emerald-600' : 'text-red-600' }}">
                                {{ $item['attendanceRate'] }}%
                            </p>
                        </div>
                        <div class="p-3 rounded-lg bg-surface-50">
                            <p class="text-xs text-gray-500">Unpaid Bills</p>
                            <p class="text-sm font-bold {{ $item['unpaidCount'] > 0 ? 'text-amber-600' : 'text-emerald-600' }} mt-0.5">
                                Rp {{ number_format($item['unpaidAmount'], 0, ',', '.') }}
                            </p>
                        </div>
                        <div class="p-3 rounded-lg bg-surface-50">
                            <p class="text-xs text-gray-500">Avg. Grade</p>
                            <p class="text-lg font-bold text-primary-600">
                                {{ $item['averageGrade'] !== null ? number_format($item['averageGrade'], 1) : '—' }}
                            </p>
                        </div>
                    </div>

                    <div class="flex flex-wrap items-center gap-2 pt-3 border-t border-gray-100">
                        <a href="{{ route('parent.children.attendance', $child) }}" class="btn-secondary btn-sm flex-1">Attendance</a>
                        <a href="{{ route('parent.children.bills', $child) }}" class="btn-secondary btn-sm flex-1">Bills & Pay</a>
                        <a href="{{ route('parent.children.grades', $child) }}" class="btn-primary btn-sm flex-1">Grades & Schedule</a>
                    </div>
                </x-card>
            @endforeach
        </div>
    @endif
</div>
