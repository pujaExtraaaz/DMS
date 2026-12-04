@extends('layouts.dms')
@section('title', 'Visitor Register')
@section('content')
<x-ui.page-header title="Visitor Register" description="Office visitor entry and exit register">
    <x-slot name="actions">
        @if($canCreate)
            <a href="{{ route('hrms.visitor-register.create', $filters) }}" class="rounded-lg bg-indigo-600 px-3 py-1.5 text-xs font-semibold text-white hover:bg-indigo-700">+ Add Visitor</a>
        @endif
    </x-slot>
</x-ui.page-header>

@if(session('success'))
    <div class="mb-4 rounded-lg border border-emerald-200 bg-emerald-50 px-4 py-3 text-sm text-emerald-800">{{ session('success') }}</div>
@endif

@php
    $visitorFiltersActive = filled($filters['search'] ?? '')
        || filled($filters['date_from'] ?? '')
        || filled($filters['date_to'] ?? '')
        || filled($filters['time_in'] ?? '')
        || filled($filters['time_out'] ?? '');
    $visitorFilterControlClass = 'box-border h-9 w-full rounded-lg border border-slate-300 bg-white px-2.5 text-xs text-slate-700 shadow-xs focus:border-indigo-500 focus:outline-none focus:ring-1 focus:ring-indigo-500';
@endphp
<form
    method="GET"
    action="{{ route('hrms.visitor-register.index') }}"
    class="mb-5 rounded-xl border border-slate-200/70 bg-slate-50/50 p-3.5"
    x-data="{ filtersExpanded: {{ $visitorFiltersActive ? 'true' : 'false' }} }"
>
    <div class="flex flex-col gap-3 lg:flex-row lg:items-center">
        <div class="relative flex-1">
            <div class="pointer-events-none absolute inset-y-0 left-0 flex items-center pl-3 text-slate-400">
                <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z" /></svg>
            </div>
            <input
                type="search"
                name="search"
                value="{{ $filters['search'] ?? '' }}"
                placeholder="Search visitor no, name, mobile..."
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
            <button type="submit" class="inline-flex min-h-[38px] items-center justify-center gap-1.5 rounded-xl bg-indigo-600 px-4 py-2 text-xs font-semibold text-white shadow-sm transition hover:bg-indigo-700 focus:outline-none focus:ring-2 focus:ring-indigo-500 focus:ring-offset-2 whitespace-nowrap">
                <svg class="h-3.5 w-3.5 shrink-0 text-white" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" d="M4.5 12.75l6 6 9-13.5" /></svg>
                <span>Apply</span>
            </button>
            @if($visitorFiltersActive)
                <a href="{{ route('hrms.visitor-register.index') }}" class="inline-flex min-h-[38px] items-center justify-center gap-1.5 rounded-xl border border-slate-300 bg-white px-3.5 py-2 text-xs font-semibold text-slate-900 shadow-xs transition hover:bg-slate-50 hover:border-slate-400 whitespace-nowrap" title="Reset all filters">
                    <svg class="h-3.5 w-3.5 shrink-0 text-slate-700" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12" /></svg>
                    <span>Reset</span>
                </a>
            @endif
        </div>
    </div>
    <div x-show="filtersExpanded" x-cloak class="mt-3 grid grid-cols-2 gap-2.5 border-t border-slate-200/60 pt-3 sm:grid-cols-3 lg:grid-cols-4">
        <div class="min-w-0">
            <label class="mb-1 block text-[11px] font-semibold text-slate-600">From Date</label>
            <input type="date" name="date_from" value="{{ $filters['date_from'] ?? '' }}" class="{{ $visitorFilterControlClass }}" title="From Date">
        </div>
        <div class="min-w-0">
            <label class="mb-1 block text-[11px] font-semibold text-slate-600">To Date</label>
            <input type="date" name="date_to" value="{{ $filters['date_to'] ?? '' }}" class="{{ $visitorFilterControlClass }}" title="To Date">
        </div>
        <div class="min-w-0">
            <label class="mb-1 block text-[11px] font-semibold text-slate-600">Time In (from)</label>
            <input type="time" name="time_in" value="{{ $filters['time_in'] ?? '' }}" class="{{ $visitorFilterControlClass }}" title="Time In from">
        </div>
        <div class="min-w-0">
            <label class="mb-1 block text-[11px] font-semibold text-slate-600">Time Out (to)</label>
            <input type="time" name="time_out" value="{{ $filters['time_out'] ?? '' }}" class="{{ $visitorFilterControlClass }}" title="Time Out to">
        </div>
    </div>
</form>

<x-ui.card>
    <div class="overflow-x-auto">
        <table class="min-w-full divide-y divide-slate-200 text-sm">
            <thead class="bg-slate-50">
                <tr>
                    <th class="px-3 py-2 text-left text-xs font-semibold text-slate-500">S.No.</th>
                    <th class="px-3 py-2 text-left text-xs font-semibold text-slate-500">Visitor No.</th>
                    <th class="px-3 py-2 text-left text-xs font-semibold text-slate-500">Visitor Name</th>
                    <th class="px-3 py-2 text-left text-xs font-semibold text-slate-500">Mobile</th>
                    <th class="px-3 py-2 text-left text-xs font-semibold text-slate-500">Date</th>
                    <th class="px-3 py-2 text-left text-xs font-semibold text-slate-500">Time In</th>
                    <th class="px-3 py-2 text-left text-xs font-semibold text-slate-500">Time Out</th>
                    <th class="px-3 py-2 text-left text-xs font-semibold text-slate-500">Reason</th>
                    <th class="px-3 py-2 text-left text-xs font-semibold text-slate-500">Person to Meet</th>
                    <th class="px-3 py-2 text-right text-xs font-semibold text-slate-500">Actions</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-slate-100">
                @forelse($visitors as $i => $v)
                    <tr>
                        <td class="px-3 py-2">{{ $visitors->firstItem() + $i }}</td>
                        <td class="px-3 py-2 font-mono text-xs">{{ $v->visitor_number }}</td>
                        <td class="px-3 py-2 font-medium">{{ $v->visitor_name }}</td>
                        <td class="px-3 py-2">{{ $v->mobile }}</td>
                        <td class="px-3 py-2">{{ $v->visit_date?->format('d M Y') }}</td>
                        <td class="px-3 py-2">{{ substr((string) $v->time_in, 0, 5) }}</td>
                        <td class="px-3 py-2">{{ $v->time_out ? substr((string) $v->time_out, 0, 5) : '—' }}</td>
                        <td class="px-3 py-2">{{ $v->reason }}</td>
                        <td class="px-3 py-2">{{ $v->person_to_meet ?: '—' }}</td>
                        <td class="px-3 py-2 text-right space-x-2">
                            <a href="{{ route('hrms.visitor-register.show', array_merge(['visitor_register' => $v], $filters)) }}" class="text-indigo-600 text-xs font-semibold hover:underline">View</a>
                            @if($canEdit)
                                <a href="{{ route('hrms.visitor-register.edit', array_merge(['visitor_register' => $v], $filters)) }}" class="text-slate-600 text-xs font-semibold hover:underline">Edit</a>
                            @endif
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="10" class="px-3 py-8 text-center text-slate-500">No visitors found.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
    <div class="mt-4">{{ $visitors->links() }}</div>
</x-ui.card>
@endsection