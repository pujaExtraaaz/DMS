@extends('layouts.dms')
@section('title', 'Attendance Details')
@section('content')
<x-ui.page-header title="Attendance Details" :description="$item->employee?->name.' · '.$item->attendance_date->format('d M Y')">
<x-slot name="actions">
    <div class="flex items-center gap-2">
        <x-ui.button variant="secondary" :href="route('hrms.attendances.index', request()->only(['month', 'date', 'department_id', 'employee_id', 'kpi_type', 'search']))">Back to Attendance</x-ui.button>
        <x-ui.button variant="secondary" :href="route('hrms.attendances.edit', $item)">Edit</x-ui.button>
        <form method="POST" action="{{ route('hrms.attendances.destroy', $item) }}" class="inline" onsubmit="return confirm('Delete this attendance record?');">
            @csrf
            @method('DELETE')
            <x-ui.button type="submit" variant="danger">Delete</x-ui.button>
        </form>
    </div>
</x-slot>
</x-ui.page-header>

<div class="grid grid-cols-1 gap-6 lg:grid-cols-3">
    <x-ui.card class="lg:col-span-2">
        <dl class="grid grid-cols-1 gap-4 sm:grid-cols-2 text-sm">
            <div>
                <dt class="text-xs font-semibold uppercase tracking-wide text-slate-500">Employee</dt>
                <dd class="mt-1 font-medium text-slate-900">
                    <a href="{{ route('hrms.employees.show', $item->employee_id) }}" class="text-indigo-600 hover:underline">{{ $item->employee?->name }}</a>
                    <div class="text-xs font-mono text-slate-400">{{ $item->employee?->employee_code }}</div>
                </dd>
            </div>
            <div>
                <dt class="text-xs font-semibold uppercase tracking-wide text-slate-500">Date</dt>
                <dd class="mt-1 font-medium text-slate-900">{{ $item->attendance_date->format('d M Y') }}</dd>
            </div>
            <div>
                <dt class="text-xs font-semibold uppercase tracking-wide text-slate-500">Department</dt>
                <dd class="mt-1 text-slate-800">{{ $item->employee?->department?->name ?? '—' }}</dd>
            </div>
            <div>
                <dt class="text-xs font-semibold uppercase tracking-wide text-slate-500">Designation</dt>
                <dd class="mt-1 text-slate-800">{{ $item->employee?->designation?->name ?? '—' }}</dd>
            </div>
            <div>
                <dt class="text-xs font-semibold uppercase tracking-wide text-slate-500">KPI / Status</dt>
                <dd class="mt-1">
                    <span class="inline-flex px-2 py-0.5 text-xs font-semibold rounded-full {{ $item->status === 'present' ? 'bg-emerald-100 text-emerald-800' : ($item->status === 'absent' ? 'bg-red-100 text-red-800' : 'bg-amber-100 text-amber-800') }}">
                        {{ ucfirst(str_replace('_', ' ', $item->status)) }}
                    </span>
                </dd>
            </div>
            <div>
                <dt class="text-xs font-semibold uppercase tracking-wide text-slate-500">Shift</dt>
                <dd class="mt-1 text-slate-800">{{ $item->shift?->name ?? '—' }}</dd>
            </div>
            <div>
                <dt class="text-xs font-semibold uppercase tracking-wide text-slate-500">Check In</dt>
                <dd class="mt-1 font-mono text-slate-900">{{ \App\Domains\Hrms\Models\Attendance::formatTime12($item->check_in) }}</dd>
            </div>
            <div>
                <dt class="text-xs font-semibold uppercase tracking-wide text-slate-500">Check Out</dt>
                <dd class="mt-1 font-mono text-slate-900">{{ \App\Domains\Hrms\Models\Attendance::formatTime12($item->check_out) }}</dd>
            </div>
            <div>
                <dt class="text-xs font-semibold uppercase tracking-wide text-slate-500">Hours Worked</dt>
                <dd class="mt-1 font-mono text-slate-900">{{ $item->hours_worked !== null ? number_format((float) $item->hours_worked, 2) : '—' }}</dd>
            </div>
            <div>
                <dt class="text-xs font-semibold uppercase tracking-wide text-slate-500">Source</dt>
                <dd class="mt-1 text-slate-800">{{ $item->source ? ucfirst($item->source) : '—' }}</dd>
            </div>
            <div>
                <dt class="text-xs font-semibold uppercase tracking-wide text-slate-500">Late (min)</dt>
                <dd class="mt-1 font-mono text-slate-900">{{ $item->late_minutes ?? 0 }}</dd>
            </div>
            <div>
                <dt class="text-xs font-semibold uppercase tracking-wide text-slate-500">OT (min)</dt>
                <dd class="mt-1 font-mono text-slate-900">{{ $item->ot_minutes ?? 0 }}</dd>
            </div>
            <div class="sm:col-span-2">
                <dt class="text-xs font-semibold uppercase tracking-wide text-slate-500">Notes</dt>
                <dd class="mt-1 text-slate-800 whitespace-pre-wrap">{{ $item->notes ?: '—' }}</dd>
            </div>
        </dl>
    </x-ui.card>

    <x-ui.card>
        <h3 class="text-sm font-semibold text-slate-800 mb-3">Record Meta</h3>
        <dl class="space-y-3 text-sm">
            <div>
                <dt class="text-xs font-semibold uppercase tracking-wide text-slate-500">Recorded By</dt>
                <dd class="mt-1 text-slate-800">{{ $item->recorder?->name ?? '—' }}</dd>
            </div>
            <div>
                <dt class="text-xs font-semibold uppercase tracking-wide text-slate-500">Regularised</dt>
                <dd class="mt-1 text-slate-800">{{ $item->is_regularised ? 'Yes' : 'No' }}</dd>
            </div>
            <div>
                <dt class="text-xs font-semibold uppercase tracking-wide text-slate-500">Created</dt>
                <dd class="mt-1 text-slate-800">{{ optional($item->created_at)->format('d M Y h:i A') ?? '—' }}</dd>
            </div>
            <div>
                <dt class="text-xs font-semibold uppercase tracking-wide text-slate-500">Updated</dt>
                <dd class="mt-1 text-slate-800">{{ optional($item->updated_at)->format('d M Y h:i A') ?? '—' }}</dd>
            </div>
        </dl>
    </x-ui.card>
</div>
@endsection
