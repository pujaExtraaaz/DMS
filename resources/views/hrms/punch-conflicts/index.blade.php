@extends('layouts.dms')
@section('title', 'Punch Conflicts')
@section('content')
<div class="mb-4 flex flex-wrap items-center justify-between gap-3">
    <div>
        <h1 class="text-xl font-bold">Punch Conflicts</h1>
        <p class="text-sm text-slate-500">Days where both eSSL device and web/manual punches exist. Prefer one source to rebuild attendance.</p>
    </div>
    <a href="{{ route('hrms.attendances.index') }}" class="text-sm text-indigo-600">← Attendance</a>
</div>

@php
    $conflictFiltersActive = request()->anyFilled(['from', 'to']);
    $conflictFilterControlClass = 'box-border h-9 w-full rounded-lg border border-slate-300 bg-white px-2.5 text-xs text-slate-700 shadow-xs focus:border-indigo-500 focus:outline-none focus:ring-1 focus:ring-indigo-500';
@endphp

<form method="GET" class="mb-4 rounded-xl border border-slate-200/70 bg-slate-50/50 p-3.5" x-data="{ filtersExpanded: {{ $conflictFiltersActive ? 'true' : 'false' }} }">
    <div class="flex flex-col gap-3 lg:flex-row lg:items-center">
        <div class="flex min-h-[38px] flex-1 min-w-0 items-center text-xs text-slate-500">
            Use Filter Options to set the date range.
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
            <button type="submit" class="inline-flex min-h-[38px] items-center justify-center gap-1.5 rounded-xl bg-indigo-600 px-4 py-2 text-xs font-semibold text-white shadow-sm transition hover:bg-indigo-700 focus:outline-none focus:ring-2 focus:ring-indigo-500 focus:ring-offset-2 whitespace-nowrap">
                <svg class="h-3.5 w-3.5 shrink-0 text-white" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" d="M4.5 12.75l6 6 9-13.5" /></svg>
                <span>Apply</span>
            </button>
            @if($conflictFiltersActive)
                <a href="{{ route('hrms.punch-conflicts.index') }}"
                   class="inline-flex min-h-[38px] items-center justify-center gap-1.5 rounded-xl border border-slate-300 bg-white px-3.5 py-2 text-xs font-semibold text-slate-900 shadow-xs transition hover:bg-slate-50 hover:border-slate-400 whitespace-nowrap"
                   title="Reset all filters">
                    <svg class="h-3.5 w-3.5 shrink-0 text-slate-700" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12" /></svg>
                    <span>Reset</span>
                </a>
            @endif
        </div>
    </div>
    <div x-show="filtersExpanded" x-cloak class="mt-3 grid grid-cols-2 gap-2.5 border-t border-slate-200/60 pt-3 sm:grid-cols-3 lg:grid-cols-4">
        <div class="min-w-0">
            <label class="mb-1 block text-[11px] font-semibold text-slate-600">From</label>
            <input type="date" name="from" value="{{ $from }}" class="{{ $conflictFilterControlClass }}">
        </div>
        <div class="min-w-0">
            <label class="mb-1 block text-[11px] font-semibold text-slate-600">To</label>
            <input type="date" name="to" value="{{ $to }}" class="{{ $conflictFilterControlClass }}">
        </div>
    </div>
</form>

<div class="space-y-4">
@forelse($conflicts as $c)
    <div class="rounded-2xl border bg-white p-4 shadow-sm">
        <div class="mb-3 flex flex-wrap items-start justify-between gap-2">
            <div>
                <div class="font-semibold text-slate-900">{{ $c['employee']?->name ?? 'Employee #'.$c['employee']?->id }}</div>
                <div class="text-xs text-slate-500">{{ $c['employee']?->employee_code }} · {{ \Carbon\Carbon::parse($c['date'])->format('d M Y') }}</div>
                @if($c['attendance'])
                    <div class="mt-1 text-xs text-slate-500">Current attendance: {{ $c['attendance']->status }} · {{ $c['attendance']->check_in }}–{{ $c['attendance']->check_out }}</div>
                @endif
            </div>
            <form method="POST" action="{{ route('hrms.punch-conflicts.resolve') }}" class="flex flex-wrap gap-2">
                @csrf
                <input type="hidden" name="employee_id" value="{{ $c['employee']->id }}">
                <input type="hidden" name="date" value="{{ $c['date'] }}">
                <button name="prefer" value="essl" class="rounded-lg border border-emerald-600 px-3 py-1.5 text-xs font-semibold text-emerald-700 hover:bg-emerald-50">Prefer eSSL</button>
                <button name="prefer" value="web" class="rounded-lg border border-indigo-600 px-3 py-1.5 text-xs font-semibold text-indigo-700 hover:bg-indigo-50">Prefer Web/Manual</button>
            </form>
        </div>
        <div class="grid gap-3 sm:grid-cols-2 text-sm">
            <div class="rounded-xl bg-slate-50 p-3">
                <div class="mb-1 text-xs font-semibold uppercase text-slate-500">eSSL</div>
                <ul class="space-y-0.5">@foreach($c['essl'] as $p)<li>{{ $p->punched_at->format('H:i:s') }} <span class="text-slate-400">{{ $p->direction }}</span></li>@endforeach</ul>
            </div>
            <div class="rounded-xl bg-slate-50 p-3">
                <div class="mb-1 text-xs font-semibold uppercase text-slate-500">Web / Manual</div>
                <ul class="space-y-0.5">@foreach($c['other'] as $p)<li>{{ $p->punched_at->format('H:i:s') }} <span class="text-slate-400">{{ $p->source }} / {{ $p->direction }}</span></li>@endforeach</ul>
            </div>
        </div>
    </div>
@empty
    <div class="rounded-2xl border bg-white px-4 py-10 text-center text-slate-500">No punch conflicts in this range.</div>
@endforelse
</div>
@endsection