@extends('layouts.dms')
@section('title', 'Attendance Management')
@section('content')
<x-ui.page-header title="Attendance Management">
<x-slot name="actions">
    <div class="flex items-center gap-2">
        @if($myEmployee)
            <form method="POST" action="{{ route('hrms.attendances.punch') }}" class="inline">
                @csrf
                @if(!$todayAttendance)
                    <x-ui.button type="submit" variant="primary" class="bg-emerald-600 hover:bg-emerald-700">Punch In</x-ui.button>
                @elseif(!$todayAttendance->check_out)
                    <x-ui.button type="submit" variant="primary" class="bg-amber-600 hover:bg-amber-700">Punch Out ({{ \App\Domains\Hrms\Models\Attendance::formatTime12($todayAttendance->check_in) }})</x-ui.button>
                @else
                    <span class="inline-flex items-center px-2.5 py-1.5 rounded-md text-xs font-medium bg-emerald-100 text-emerald-800">
                        Punched: {{ \App\Domains\Hrms\Models\Attendance::formatTime12($todayAttendance->check_in) }} - {{ \App\Domains\Hrms\Models\Attendance::formatTime12($todayAttendance->check_out) }}
                    </span>
                @endif
            </form>
        @endif
        <x-ui.button variant="secondary" :href="route('hrms.regularisations.index')">Regularisations</x-ui.button>
        <x-ui.button variant="secondary" :href="route('hrms.punch-conflicts.index')">Conflicts</x-ui.button>
        <x-ui.button variant="secondary" :href="route('hrms.essl.index')">eSSL</x-ui.button>
        <x-ui.button variant="secondary" :href="route('hrms.attendances.bulk')">Bulk Daily Sheet</x-ui.button>
        <x-ui.button variant="primary" :href="route('hrms.attendances.create')">+ Record Attendance</x-ui.button>
    </div>
</x-slot>
</x-ui.page-header>

<div id="listing-container" data-dynamic-container>
@php
    $activeKpiType = $activeKpiType ?? request('kpi_type');
    $kpiBaseQuery = collect(request()->except(['page', 'status', 'kpi_type', 'export']))->filter(fn ($v) => $v !== null && $v !== '');
    $kpiHref = function (?string $type) use ($kpiBaseQuery) {
        $params = $kpiBaseQuery->all();
        if ($type) {
            $params['kpi_type'] = $type;
        }

        return route('hrms.attendances.index', $params);
    };
    $attendanceFiltersActive = request()->anyFilled(['search', 'date', 'department_id', 'employee_id', 'kpi_type'])
        || (request('month') && request('month') !== now()->format('Y-m'));
    $attendanceFilterControlClass = 'box-border h-9 w-full rounded-lg border border-slate-300 bg-white px-2.5 text-xs text-slate-700 shadow-xs focus:border-indigo-500 focus:outline-none focus:ring-1 focus:ring-indigo-500';
    $filteredEmployee = request()->filled('employee_id')
        ? ($employees ?? collect())->firstWhere('id', (int) request('employee_id'))
        : null;
@endphp

@if($filteredEmployee)
    <div class="mb-4 flex flex-wrap items-center justify-between gap-3 rounded-xl border border-indigo-100 bg-indigo-50/70 px-4 py-3">
        <div class="text-sm text-indigo-900">
            Viewing attendance for
            <a href="{{ route('hrms.employees.show', $filteredEmployee) }}" class="font-semibold text-indigo-700 hover:underline">{{ $filteredEmployee->name }}</a>
            <span class="text-xs font-mono text-indigo-500">({{ $filteredEmployee->employee_code }})</span>
        </div>
        <a
            href="{{ route('hrms.attendances.index', request()->except(['employee_id', 'page'])) }}"
            data-reset-employee
            class="inline-flex items-center rounded-lg border border-slate-300 bg-white px-3 py-1.5 text-xs font-semibold text-slate-800 shadow-xs hover:bg-slate-50"
        >Back to Attendance</a>
    </div>
@endif

<!-- Monthly Metrics Bar (click a KPI type to filter; Total Records clears KPI filter) -->
<div class="grid grid-cols-2 md:grid-cols-5 gap-3 mb-6">
    <a href="{{ $kpiHref(null) }}" data-kpi-filter="all" class="block p-3 bg-white rounded-lg border transition {{ ! $activeKpiType ? 'border-indigo-400 ring-1 ring-indigo-200' : 'border-slate-200 hover:border-slate-300' }}">
        <div class="text-xs font-semibold text-slate-500 uppercase">Total Records</div>
        <div class="text-xl font-bold text-slate-800 mt-1">{{ number_format($stats['total']) }}</div>
    </a>
    <a href="{{ $kpiHref('present') }}" data-kpi-filter="present" class="block p-3 bg-white rounded-lg border transition {{ $activeKpiType === 'present' ? 'border-emerald-400 ring-1 ring-emerald-200' : 'border-slate-200 hover:border-slate-300' }}">
        <div class="text-xs font-semibold text-emerald-600 uppercase">Present</div>
        <div class="text-xl font-bold text-emerald-700 mt-1">{{ number_format($stats['present']) }}</div>
    </a>
    <a href="{{ $kpiHref('absent') }}" data-kpi-filter="absent" class="block p-3 bg-white rounded-lg border transition {{ $activeKpiType === 'absent' ? 'border-red-400 ring-1 ring-red-200' : 'border-slate-200 hover:border-slate-300' }}">
        <div class="text-xs font-semibold text-red-600 uppercase">Absent</div>
        <div class="text-xl font-bold text-red-700 mt-1">{{ number_format($stats['absent']) }}</div>
    </a>
    <a href="{{ $kpiHref('half_day') }}" data-kpi-filter="half_day" class="block p-3 bg-white rounded-lg border transition {{ $activeKpiType === 'half_day' ? 'border-amber-400 ring-1 ring-amber-200' : 'border-slate-200 hover:border-slate-300' }}">
        <div class="text-xs font-semibold text-amber-600 uppercase">Half Day</div>
        <div class="text-xl font-bold text-amber-700 mt-1">{{ number_format($stats['half_day']) }}</div>
    </a>
    <a href="{{ $kpiHref('late') }}" data-kpi-filter="late" class="block p-3 bg-white rounded-lg border transition {{ $activeKpiType === 'late' ? 'border-orange-400 ring-1 ring-orange-200' : 'border-slate-200 hover:border-slate-300' }}">
        <div class="text-xs font-semibold text-orange-600 uppercase">Late</div>
        <div class="text-xl font-bold text-orange-700 mt-1">{{ number_format($stats['late']) }}</div>
    </a>
</div>

<!-- Filters Card -->
<x-ui.card class="mb-6">
    <form method="GET" action="{{ route('hrms.attendances.index') }}"
          class="rounded-xl border border-slate-200/70 bg-slate-50/50 p-3.5"
          x-data="{ filtersExpanded: {{ $attendanceFiltersActive ? 'true' : 'false' }} }">

        <div class="flex flex-col gap-3 lg:flex-row lg:items-center">
            <div class="relative flex-1 min-w-0">
                <div class="pointer-events-none absolute inset-y-0 left-0 flex items-center pl-3 text-slate-400">
                    <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z" /></svg>
                </div>
                <input
                    type="text"
                    name="search"
                    value="{{ request('search') }}"
                    data-dynamic-search
                    placeholder="Search Attendances By Employee, Notes..."
                    class="w-full rounded-xl border border-slate-300 bg-white py-2 pl-9 pr-3 text-xs text-slate-800 placeholder-slate-400 shadow-xs focus:border-indigo-500 focus:ring-2 focus:ring-indigo-500/20"
                >
            </div>

            <div class="flex flex-wrap items-center gap-2">
                <button
                    type="button"
                    @click="filtersExpanded = !filtersExpanded"
                    class="inline-flex min-h-[38px] items-center justify-center gap-1.5 rounded-xl border px-3.5 py-2 text-xs font-semibold shadow-xs transition whitespace-nowrap focus:outline-none focus:ring-2 focus:ring-indigo-500/20"
                    :class="filtersExpanded ? 'border-indigo-400 bg-indigo-50 text-indigo-950 font-bold' : 'border-slate-300 bg-white text-slate-900 hover:bg-slate-50 hover:border-slate-400'"
                >
                    <svg class="h-4 w-4 shrink-0" :class="filtersExpanded ? 'text-indigo-700' : 'text-slate-800'" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M3 4a1 1 0 011-1h16a1 1 0 011 1v2.586a1 1 0 01-.293.707l-6.414 6.414a1 1 0 00-.293.707V17l-4 4v-6.586a1 1 0 00-.293-.707L3.293 7.293A1 1 0 013 6.586V4z" />
                    </svg>
                    <span>Filter Options</span>
                    <svg class="h-3 w-3 shrink-0 transition-transform" :class="[filtersExpanded ? 'rotate-180 text-indigo-700' : 'text-slate-700']" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.5">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M19 9l-7 7-7-7" />
                    </svg>
                </button>
                <button type="button" data-apply-filters class="inline-flex min-h-[38px] items-center justify-center gap-1.5 rounded-xl bg-indigo-600 px-4 py-2 text-xs font-semibold text-white shadow-sm transition hover:bg-indigo-700 focus:outline-none focus:ring-2 focus:ring-indigo-500 focus:ring-offset-2 whitespace-nowrap">
                    <svg class="h-3.5 w-3.5 shrink-0 text-white" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" d="M4.5 12.75l6 6 9-13.5" /></svg>
                    <span>Apply</span>
                </button>
                @if($attendanceFiltersActive)
                    <a href="{{ route('hrms.attendances.index') }}" data-reset-filters
                       class="inline-flex min-h-[38px] items-center justify-center gap-1.5 rounded-xl border border-slate-300 bg-white px-3.5 py-2 text-xs font-semibold text-slate-900 shadow-xs transition hover:bg-slate-50 hover:border-slate-400 whitespace-nowrap"
                       title="Reset all filters">
                        <svg class="h-3.5 w-3.5 shrink-0 text-slate-700" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12" /></svg>
                        <span>Reset</span>
                    </a>
                @endif
                <a href="{{ request()->fullUrlWithQuery(['export' => 'csv']) }}"
                   class="inline-flex min-h-[38px] items-center justify-center gap-1.5 rounded-xl border border-slate-300 bg-white px-3.5 py-2 text-xs font-semibold text-slate-900 shadow-xs transition hover:bg-slate-50 hover:border-slate-400 whitespace-nowrap">
                    Export
                </a>
            </div>
        </div>

        <div x-show="filtersExpanded" x-cloak class="mt-3 grid grid-cols-2 gap-2.5 border-t border-slate-200/60 pt-3 sm:grid-cols-3 lg:grid-cols-5">
            <div class="min-w-0">
                <label class="mb-1 block text-[11px] font-semibold text-slate-600">Month</label>
                <input type="month" name="month" value="{{ request('month', now()->format('Y-m')) }}" data-dynamic-filter class="{{ $attendanceFilterControlClass }}">
            </div>
            <div class="min-w-0">
                <label class="mb-1 block text-[11px] font-semibold text-slate-600">Specific Date</label>
                <input type="date" name="date" value="{{ request('date') }}" data-dynamic-filter class="{{ $attendanceFilterControlClass }}">
            </div>
            <div class="min-w-0">
                <label class="mb-1 block text-[11px] font-semibold text-slate-600">Department</label>
                <select name="department_id" data-dynamic-filter class="{{ $attendanceFilterControlClass }}">
                    <option value="">All Departments</option>
                    @foreach($departments as $d)
                        <option value="{{ $d->id }}" @selected(request('department_id') == $d->id)>{{ $d->name }}</option>
                    @endforeach
                </select>
            </div>
            <div class="min-w-0">
                <label class="mb-1 block text-[11px] font-semibold text-slate-600">Employee</label>
                <select name="employee_id" data-dynamic-filter class="{{ $attendanceFilterControlClass }}">
                    <option value="">All Employees</option>
                    @foreach($employees as $e)
                        <option value="{{ $e->id }}" @selected(request('employee_id') == $e->id)>{{ $e->name }}</option>
                    @endforeach
                </select>
            </div>
            <div class="min-w-0">
                <label class="mb-1 block text-[11px] font-semibold text-slate-600">KPI Type</label>
                <select name="kpi_type" data-dynamic-filter class="{{ $attendanceFilterControlClass }}">
                    <option value="">All KPI Types</option>
                    @foreach(['present' => 'Present', 'absent' => 'Absent', 'half_day' => 'Half Day', 'late' => 'Late', 'on_leave' => 'On Leave'] as $value => $label)
                        <option value="{{ $value }}" @selected($activeKpiType === $value)>{{ $label }}</option>
                    @endforeach
                </select>
            </div>
        </div>
    </form>
</x-ui.card>

<!-- Attendance Table -->
<x-ui.card>
    <div class="overflow-x-auto">
        <table class="min-w-full divide-y divide-slate-200 text-sm">
            <thead class="bg-slate-50">
                <tr>
                    <x-ui.sortable-th column="attendance_date" label="Date" :currentSort="$sort" :currentDirection="$direction" />
                    <x-ui.sortable-th column="employee" label="Employee" :currentSort="$sort" :currentDirection="$direction" />
                    <th class="px-3 py-2 text-left text-xs font-semibold text-slate-500">Department</th>
                    <th class="px-3 py-2 text-center text-xs font-semibold text-slate-500">In</th>
                    <th class="px-3 py-2 text-center text-xs font-semibold text-slate-500">Out</th>
                    <x-ui.sortable-th column="status" label="Status" align="center" :currentSort="$sort" :currentDirection="$direction" />
                    <x-ui.sortable-th column="hours_worked" label="Hours" align="right" :currentSort="$sort" :currentDirection="$direction" />
                    <th class="px-3 py-2 text-right text-xs font-semibold text-slate-500">Action</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-slate-100">
                @forelse($items as $item)
                    <tr>
                        <td class="px-3 py-2 font-medium text-slate-700">{{ $item->attendance_date->format('d M Y') }}</td>
                        <td class="px-3 py-2">
                            <a href="{{ route('hrms.employees.show', $item->employee_id) }}" class="font-medium text-indigo-600 hover:underline">{{ $item->employee?->name }}</a>
                            <div class="text-xs text-slate-400 font-mono">{{ $item->employee?->employee_code }}</div>
                        </td>
                        <td class="px-3 py-2 text-slate-600 text-xs">{{ $item->employee?->department?->name ?? '—' }}</td>
                        <td class="px-3 py-2 text-center font-mono">{{ \App\Domains\Hrms\Models\Attendance::formatTime12($item->check_in) }}</td>
                        <td class="px-3 py-2 text-center font-mono">{{ \App\Domains\Hrms\Models\Attendance::formatTime12($item->check_out) }}</td>
                        <td class="px-3 py-2 text-center">
                            <span class="inline-flex px-2 py-0.5 text-xs font-semibold rounded-full {{ $item->status === 'present' ? 'bg-emerald-100 text-emerald-800' : ($item->status === 'absent' ? 'bg-red-100 text-red-800' : 'bg-amber-100 text-amber-800') }}">
                                {{ ucfirst(str_replace('_',' ',$item->status)) }}
                            </span>
                        </td>
                        <td class="px-3 py-2 text-right font-mono">{{ $item->hours_worked ? number_format($item->hours_worked, 2) : '—' }}</td>
                        <td class="px-3 py-2 text-right">
                            <div class="inline-flex flex-wrap items-center justify-end gap-1.5">
                                <x-ui.button size="sm" variant="secondary" :href="route('hrms.attendances.show', $item)">View</x-ui.button>
                                <x-ui.button size="sm" variant="secondary" :href="route('hrms.attendances.edit', $item)">Edit</x-ui.button>
                                <form method="POST" action="{{ route('hrms.attendances.destroy', $item) }}" class="inline" onsubmit="return confirm('Delete attendance for {{ addslashes($item->employee?->name ?? 'employee') }} on {{ $item->attendance_date->format('d M Y') }}?');">
                                    @csrf
                                    @method('DELETE')
                                    <x-ui.button type="submit" variant="danger" size="sm">Delete</x-ui.button>
                                </form>
                            </div>
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="8" class="px-3 py-6 text-center text-slate-500">No attendance records found matching criteria.</td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>
    <div class="mt-4">{{ $items->links() }}</div>
</x-ui.card>
</div>
@endsection
