@extends('layouts.dms')
@section('title', 'Bulk Attendance (Date Range)')
@section('content')
@php
    $dateFrom = $dateFrom ?? now()->toDateString();
    $dateTo = $dateTo ?? $dateFrom;
    $rangeDays = \Carbon\Carbon::parse($dateFrom)->diffInDays(\Carbon\Carbon::parse($dateTo)) + 1;
@endphp

<x-ui.page-header title="Bulk Attendance (Date Range)" description="Mark present for a full date range. Enter absent days so those are skipped as absent and the rest stay present.">
<x-slot name="actions">
    <x-ui.button variant="secondary" :href="route('hrms.attendances.index')">Back to Attendance</x-ui.button>
</x-slot>
</x-ui.page-header>

@if($errors->any())
    <div class="mb-4 rounded-xl border border-rose-200 bg-rose-50 p-4 text-xs text-rose-700">
        <ul class="list-disc list-inside space-y-0.5">
            @foreach($errors->all() as $err)
                <li>{{ $err }}</li>
            @endforeach
        </ul>
    </div>
@endif

<x-ui.card class="mb-6">
    <form method="GET" action="{{ route('hrms.attendances.bulk') }}" class="flex flex-wrap items-end gap-4">
        <div>
            <label class="block text-xs font-semibold text-slate-500 mb-1">From Date</label>
            <input type="date" name="date_from" value="{{ $dateFrom }}" required class="rounded-lg border-gray-300 text-sm">
        </div>
        <div>
            <label class="block text-xs font-semibold text-slate-500 mb-1">To Date</label>
            <input type="date" name="date_to" value="{{ $dateTo }}" required class="rounded-lg border-gray-300 text-sm">
        </div>
        <div>
            <label class="block text-xs font-semibold text-slate-500 mb-1">Department</label>
            <select name="department_id" class="rounded-lg border-gray-300 text-sm">
                <option value="">All Departments</option>
                @foreach($departments as $d)
                    <option value="{{ $d->id }}" @selected($departmentId == $d->id)>{{ $d->name }}</option>
                @endforeach
            </select>
        </div>
        <x-ui.button type="submit" variant="secondary">Load Employees</x-ui.button>
    </form>
    <p class="mt-3 text-xs text-slate-500">
        Selected range: <span class="font-semibold text-slate-700">{{ \Carbon\Carbon::parse($dateFrom)->format('d M Y') }}</span>
        →
        <span class="font-semibold text-slate-700">{{ \Carbon\Carbon::parse($dateTo)->format('d M Y') }}</span>
        <span class="text-slate-400">({{ $rangeDays }} day{{ $rangeDays === 1 ? '' : 's' }})</span>
    </p>
</x-ui.card>

<x-ui.card>
    <form
        method="POST"
        action="{{ route('hrms.attendances.bulk.store') }}"
        x-data="{
            rangeDays: {{ (int) $rangeDays }},
            applyAbsentToAll: '',
            applyAbsent() {
                const n = Math.max(0, parseInt(this.applyAbsentToAll, 10) || 0);
                document.querySelectorAll('[data-absent-days]').forEach(el => { el.value = Math.min(n, this.rangeDays); });
            }
        }"
    >
        @csrf
        <input type="hidden" name="date_from" value="{{ $dateFrom }}">
        <input type="hidden" name="date_to" value="{{ $dateTo }}">

        <div class="mb-4 rounded-xl border border-indigo-100 bg-indigo-50/60 px-4 py-3 text-xs text-indigo-900 space-y-1">
            <p class="font-semibold">How it works</p>
            <ul class="list-disc list-inside space-y-0.5 text-indigo-800">
                <li>Every day in the range is marked <strong>Present</strong> by default (with the check-in / check-out times below).</li>
                <li>Enter <strong>Absent Days</strong> for an employee (e.g. 10). Those first N days of the range become Absent; the rest stay Present.</li>
                <li>Optional: enter specific absent dates (YYYY-MM-DD, comma-separated). If provided, those dates are used instead of “first N days”.</li>
            </ul>
        </div>

        @if($employees->isNotEmpty())
            <div class="mb-4 flex flex-wrap items-end gap-3 rounded-lg border border-slate-200 bg-slate-50 px-3 py-2.5">
                <div>
                    <label class="block text-[11px] font-semibold text-slate-500 mb-1">Set Absent Days for all loaded employees</label>
                    <input type="number" min="0" :max="rangeDays" x-model="applyAbsentToAll" placeholder="e.g. 10" class="w-28 rounded-md border-gray-300 text-xs">
                </div>
                <button type="button" @click="applyAbsent()" class="rounded-md bg-white border border-slate-300 px-3 py-1.5 text-xs font-semibold text-slate-700 hover:bg-slate-100">
                    Apply to all
                </button>
                <span class="text-[11px] text-slate-500">Max {{ $rangeDays }} (range length)</span>
            </div>
        @endif

        <div class="overflow-x-auto">
            <table class="min-w-full divide-y divide-slate-200 text-sm">
                <thead class="bg-slate-50">
                    <tr>
                        <th class="px-3 py-2 text-left text-xs font-semibold text-slate-500">Employee</th>
                        <th class="px-3 py-2 text-left text-xs font-semibold text-slate-500">Department</th>
                        <th class="px-3 py-2 text-left text-xs font-semibold text-slate-500 w-28">Absent Days</th>
                        <th class="px-3 py-2 text-left text-xs font-semibold text-slate-500 min-w-[180px]">Absent Dates (optional)</th>
                        <th class="px-3 py-2 text-left text-xs font-semibold text-slate-500">Check In</th>
                        <th class="px-3 py-2 text-left text-xs font-semibold text-slate-500">Check Out</th>
                        <th class="px-3 py-2 text-left text-xs font-semibold text-slate-500">Notes</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @forelse($employees as $index => $emp)
                        <tr>
                            <td class="px-3 py-2">
                                <input type="hidden" name="records[{{ $index }}][employee_id]" value="{{ $emp->id }}">
                                <div class="font-medium text-slate-800">{{ $emp->name }}</div>
                                <div class="text-xs text-slate-400 font-mono">{{ $emp->employee_code }}</div>
                            </td>
                            <td class="px-3 py-2 text-slate-600 text-xs">{{ $emp->department?->name ?? '—' }}</td>
                            <td class="px-3 py-2">
                                <input
                                    type="number"
                                    name="records[{{ $index }}][absent_days]"
                                    data-absent-days
                                    value="{{ old('records.'.$index.'.absent_days', 0) }}"
                                    min="0"
                                    max="{{ $rangeDays }}"
                                    class="w-24 rounded-md border-gray-300 text-xs py-1"
                                >
                            </td>
                            <td class="px-3 py-2">
                                <input
                                    type="text"
                                    name="records[{{ $index }}][absent_dates]"
                                    value="{{ old('records.'.$index.'.absent_dates', '') }}"
                                    placeholder="2025-04-05, 2025-04-12"
                                    class="rounded-md border-gray-300 text-xs py-1 w-full min-w-[160px]"
                                >
                            </td>
                            <td class="px-3 py-2">
                                <x-ui.time12 :name="'records['.$index.'][check_in]'" value="09:30" compact />
                            </td>
                            <td class="px-3 py-2">
                                <x-ui.time12 :name="'records['.$index.'][check_out]'" value="18:30" compact />
                            </td>
                            <td class="px-3 py-2">
                                <input type="text" name="records[{{ $index }}][notes]" value="{{ old('records.'.$index.'.notes', '') }}" placeholder="Optional notes" class="rounded-md border-gray-300 text-xs py-1 w-full max-w-xs">
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="7" class="px-3 py-6 text-center text-slate-500">No active employees found matching the filter. Choose a range and click Load Employees.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        @if($employees->isNotEmpty())
            <div class="mt-4 pt-4 border-t border-slate-100 flex flex-wrap items-center justify-between gap-3">
                <span class="text-xs text-slate-500">
                    {{ $employees->count() }} employee(s) × {{ $rangeDays }} day(s)
                    ≈ up to {{ number_format($employees->count() * $rangeDays) }} attendance rows
                </span>
                <x-ui.button type="submit" variant="primary">Submit Range Attendance</x-ui.button>
            </div>
        @endif
    </form>
</x-ui.card>
@endsection
