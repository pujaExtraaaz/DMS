@extends('layouts.dms')
@section('title', 'Holiday Calendars')
@section('content')
<div class="mb-4 flex items-center justify-between gap-3">
    <h1 class="text-xl font-bold text-slate-900">Holiday Calendars</h1>
    <a href="{{ route('hrms.holidays.create') }}" class="rounded-full bg-indigo-600 px-4 py-2 text-sm font-semibold text-white hover:bg-indigo-500">+ New Calendar</a>
</div>

@php
    $holidayFiltersActive = request()->filled('year') || filled($filters['year'] ?? null);
@endphp

<form method="GET" class="mb-4 rounded-xl border border-slate-200/70 bg-slate-50/50 p-3.5">
    <div class="flex flex-col gap-3 lg:flex-row lg:items-center">
        <div class="relative flex-1 min-w-0">
            <div class="pointer-events-none absolute inset-y-0 left-0 flex items-center pl-3 text-slate-400">
                <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z" /></svg>
            </div>
            <input
                type="number"
                name="year"
                value="{{ $filters['year'] ?? '' }}"
                placeholder="Filter by year..."
                class="w-full rounded-xl border border-slate-300 bg-white py-2 pl-9 pr-3 text-xs text-slate-800 placeholder-slate-400 shadow-xs focus:border-indigo-500 focus:ring-2 focus:ring-indigo-500/20"
            >
        </div>
        <div class="flex flex-wrap items-center gap-2">
            <button type="submit" class="inline-flex min-h-[38px] items-center justify-center gap-1.5 rounded-xl bg-indigo-600 px-4 py-2 text-xs font-semibold text-white shadow-sm transition hover:bg-indigo-700 focus:outline-none focus:ring-2 focus:ring-indigo-500 focus:ring-offset-2 whitespace-nowrap">
                <svg class="h-3.5 w-3.5 shrink-0 text-white" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" d="M4.5 12.75l6 6 9-13.5" /></svg>
                <span>Apply</span>
            </button>
            @if($holidayFiltersActive)
                <a href="{{ route('hrms.holidays.index') }}"
                   class="inline-flex min-h-[38px] items-center justify-center gap-1.5 rounded-xl border border-slate-300 bg-white px-3.5 py-2 text-xs font-semibold text-slate-900 shadow-xs transition hover:bg-slate-50 hover:border-slate-400 whitespace-nowrap"
                   title="Reset all filters">
                    <svg class="h-3.5 w-3.5 shrink-0 text-slate-700" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12" /></svg>
                    <span>Reset</span>
                </a>
            @endif
        </div>
    </div>
</form>

<div class="overflow-hidden rounded-2xl border border-slate-200 bg-white">
    <table class="min-w-full text-sm">
        <thead class="bg-slate-50 text-left text-xs uppercase text-slate-500">
            <tr><th class="px-4 py-3">Year</th><th class="px-4 py-3">Name</th><th class="px-4 py-3">Branch</th><th class="px-4 py-3">Holidays</th><th class="px-4 py-3">Status</th><th class="px-4 py-3"></th></tr>
        </thead>
        <tbody class="divide-y divide-slate-100">
            @forelse($items as $item)
                <tr>
                    <td class="px-4 py-3">{{ $item->year }}</td>
                    <td class="px-4 py-3 font-medium">{{ $item->name }}</td>
                    <td class="px-4 py-3">{{ $item->branch?->name ?? 'All branches' }}</td>
                    <td class="px-4 py-3">{{ $item->holidays_count }}</td>
                    <td class="px-4 py-3">{{ $item->is_published ? 'Published' : 'Draft' }}</td>
                    <td class="px-4 py-3 text-right"><a href="{{ route('hrms.holidays.show', $item) }}" class="text-indigo-600 hover:underline">Open</a></td>
                </tr>
            @empty
                <tr><td colspan="6" class="px-4 py-8 text-center text-slate-500">No holiday calendars yet.</td></tr>
            @endforelse
        </tbody>
    </table>
</div>
<div class="mt-4">{{ $items->links() }}</div>
@endsection