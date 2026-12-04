@extends('layouts.dms')
@section('title', 'Purchase Material Comparison')
@section('content')
<div>
    <x-ui.page-header title="Purchase Material Comparison Sheets">
        <x-slot name="actions">
            <x-ui.export-menu />
            <x-ui.button variant="primary" :href="route('purchasing.comparisons.create')">+ New Comparison</x-ui.button>
        </x-slot>
    </x-ui.page-header>
    <p class="mb-4 text-sm text-slate-600">Supplier quotation comparison for purchasing decisions by effective landed cost, not just basic rate.</p>

    <x-ui.card>
        @php
            $comparisonFiltersActive = filled($search) || request()->filled('status');
            $comparisonFilterControlClass = 'box-border h-9 w-full rounded-lg border border-slate-300 bg-white px-2.5 text-xs text-slate-700 shadow-xs focus:border-indigo-500 focus:outline-none focus:ring-1 focus:ring-indigo-500';
        @endphp
        <form
            method="GET"
            action="{{ route('purchasing.comparisons.index') }}"
            class="mb-4 rounded-xl border border-slate-200/70 bg-slate-50/50 p-3.5"
            x-data="{ filtersExpanded: {{ $comparisonFiltersActive ? 'true' : 'false' }} }"
        >
            <div class="flex flex-col gap-3 lg:flex-row lg:items-center">
                <div class="relative flex-1">
                    <div class="pointer-events-none absolute inset-y-0 left-0 flex items-center pl-3 text-slate-400">
                        <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z" /></svg>
                    </div>
                    <input
                        type="search"
                        name="search"
                        value="{{ $search }}"
                        placeholder="Search number, indent, customer or project"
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
                    @if($comparisonFiltersActive)
                        <a href="{{ route('purchasing.comparisons.index') }}" class="inline-flex min-h-[38px] items-center justify-center gap-1.5 rounded-xl border border-slate-300 bg-white px-3.5 py-2 text-xs font-semibold text-slate-900 shadow-xs transition hover:bg-slate-50 hover:border-slate-400 whitespace-nowrap" title="Reset all filters">
                            <svg class="h-3.5 w-3.5 shrink-0 text-slate-700" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12" /></svg>
                            <span>Reset</span>
                        </a>
                    @endif
                </div>
            </div>
            <div x-show="filtersExpanded" x-cloak class="mt-3 grid grid-cols-2 gap-2.5 border-t border-slate-200/60 pt-3 sm:grid-cols-3 lg:grid-cols-4">
                <div class="min-w-0">
                    <label class="mb-1 block text-[11px] font-semibold text-slate-600">Status</label>
                    <select name="status" class="{{ $comparisonFilterControlClass }}">
                        <option value="">All Statuses</option>
                        @foreach(['draft' => 'Draft', 'pending_approval' => 'Pending approval', 'approved' => 'Approved', 'rejected' => 'Rejected'] as $value => $label)
                            <option value="{{ $value }}" @selected(request('status') === $value)>{{ $label }}</option>
                        @endforeach
                    </select>
                </div>
            </div>
        </form>

        <div class="overflow-x-auto">
            <table class="min-w-full text-sm">
                <thead class="text-left text-xs uppercase tracking-wide text-slate-500">
                    <tr>
                        <th class="px-3 py-2">Number</th>
                        <th class="px-3 py-2">Date</th>
                        <th class="px-3 py-2">Indent</th>
                        <th class="px-3 py-2">Customer / project</th>
                        <th class="px-3 py-2">Vendors</th>
                        <th class="px-3 py-2">Items</th>
                        <th class="px-3 py-2">Prepared by</th>
                        <th class="px-3 py-2">Status</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($sheets as $sheet)
                        <tr class="border-t border-slate-100">
                            <td class="px-3 py-2 font-medium">
                                <a href="{{ route('purchasing.comparisons.show', $sheet) }}" class="text-indigo-700 hover:underline">{{ $sheet->number }}</a>
                            </td>
                            <td class="px-3 py-2">{{ $sheet->comparison_date?->format('d M Y') }}</td>
                            <td class="px-3 py-2">{{ $sheet->indent_no ?: '—' }}</td>
                            <td class="px-3 py-2">{{ $sheet->customer_project ?: '—' }}</td>
                            <td class="px-3 py-2">{{ $sheet->vendors->count() }}</td>
                            <td class="px-3 py-2">{{ $sheet->items_count }}</td>
                            <td class="px-3 py-2">{{ $sheet->preparer?->name ?: '—' }}</td>
                            <td class="px-3 py-2">{{ str_replace('_', ' ', ucfirst($sheet->status)) }}</td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="8" class="px-3 py-8 text-center text-slate-500">No comparison sheets yet.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        <div class="mt-4">{{ $sheets->links() }}</div>
    </x-ui.card>
</div>
@endsection
