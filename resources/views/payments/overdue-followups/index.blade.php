@extends('layouts.dms')
@section('title', 'Overdue Follow-ups')
@section('content')
<x-ui.page-header title="Overdue Follow-ups" description="Payment overdue invoices with escalation and salesperson follow-up tasks." />

@php
    $overdueFiltersActive = request()->anyFilled([
        'search', 'customer_id', 'invoice_no', 'salesperson_id', 'overdue_days_min', 'overdue_days_max',
        'escalation_level', 'status', 'date_from', 'date_to',
    ]);
    $overdueFilterControlClass = 'box-border h-9 w-full rounded-lg border border-slate-300 bg-white px-2.5 text-xs text-slate-700 shadow-xs focus:border-indigo-500 focus:outline-none focus:ring-1 focus:ring-indigo-500';
@endphp
<form
    method="GET"
    action="{{ route('overdue-followups.index') }}"
    class="mb-4 rounded-xl border border-slate-200/70 bg-slate-50/50 p-3.5"
    x-data="{ filtersExpanded: {{ $overdueFiltersActive ? 'true' : 'false' }} }"
>
    <div class="flex flex-col gap-3 lg:flex-row lg:items-center">
        <div class="relative flex-1">
            <div class="pointer-events-none absolute inset-y-0 left-0 flex items-center pl-3 text-slate-400">
                <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z" /></svg>
            </div>
            <input
                type="search"
                name="search"
                value="{{ request('search') }}"
                placeholder="Search..."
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
            @if($overdueFiltersActive)
                <a href="{{ route('overdue-followups.index') }}" class="inline-flex min-h-[38px] items-center justify-center gap-1.5 rounded-xl border border-slate-300 bg-white px-3.5 py-2 text-xs font-semibold text-slate-900 shadow-xs transition hover:bg-slate-50 hover:border-slate-400 whitespace-nowrap" title="Reset all filters">
                    <svg class="h-3.5 w-3.5 shrink-0 text-slate-700" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12" /></svg>
                    <span>Reset</span>
                </a>
            @endif
        </div>
    </div>
    <div x-show="filtersExpanded" x-cloak class="mt-3 grid grid-cols-2 gap-2.5 border-t border-slate-200/60 pt-3 sm:grid-cols-3 lg:grid-cols-4 xl:grid-cols-5">
        <div class="min-w-0">
            <label class="mb-1 block text-[11px] font-semibold text-slate-600">Customer</label>
            <select name="customer_id" class="{{ $overdueFilterControlClass }}">
                <option value="">All Customers</option>
                @foreach($customers as $customer)
                    <option value="{{ $customer->id }}" @selected((string) request('customer_id') === (string) $customer->id)>{{ $customer->name }}</option>
                @endforeach
            </select>
        </div>
        <div class="min-w-0">
            <label class="mb-1 block text-[11px] font-semibold text-slate-600">Invoice No</label>
            <input type="text" name="invoice_no" value="{{ request('invoice_no') }}" placeholder="Invoice No" class="{{ $overdueFilterControlClass }}">
        </div>
        <div class="min-w-0">
            <label class="mb-1 block text-[11px] font-semibold text-slate-600">Salesperson</label>
            <select name="salesperson_id" class="{{ $overdueFilterControlClass }}">
                <option value="">All Salespersons</option>
                @foreach($salespeople as $sp)
                    <option value="{{ $sp->id }}" @selected((string) request('salesperson_id') === (string) $sp->id)>{{ $sp->name }}</option>
                @endforeach
            </select>
        </div>
        <div class="min-w-0">
            <label class="mb-1 block text-[11px] font-semibold text-slate-600">Min Overdue Days</label>
            <input type="number" name="overdue_days_min" value="{{ request('overdue_days_min') }}" placeholder="Min days" class="{{ $overdueFilterControlClass }}">
        </div>
        <div class="min-w-0">
            <label class="mb-1 block text-[11px] font-semibold text-slate-600">Max Overdue Days</label>
            <input type="number" name="overdue_days_max" value="{{ request('overdue_days_max') }}" placeholder="Max days" class="{{ $overdueFilterControlClass }}">
        </div>
        <div class="min-w-0">
            <label class="mb-1 block text-[11px] font-semibold text-slate-600">Escalation</label>
            <select name="escalation_level" class="{{ $overdueFilterControlClass }}">
                <option value="">All Escalations</option>
                @foreach($escalationLevels as $key => $label)
                    <option value="{{ $key }}" @selected(request('escalation_level') === $key)>{{ $label }}</option>
                @endforeach
            </select>
        </div>
        <div class="min-w-0">
            <label class="mb-1 block text-[11px] font-semibold text-slate-600">Status</label>
            <select name="status" class="{{ $overdueFilterControlClass }}">
                <option value="">All Statuses</option>
                @foreach($statuses as $key => $label)
                    @if($key !== 'closed')
                        <option value="{{ $key }}" @selected(request('status') === $key)>{{ $label }}</option>
                    @endif
                @endforeach
            </select>
        </div>
        <div class="min-w-0">
            <label class="mb-1 block text-[11px] font-semibold text-slate-600">Due From</label>
            <input type="date" name="date_from" value="{{ request('date_from') }}" class="{{ $overdueFilterControlClass }}" title="Due from">
        </div>
        <div class="min-w-0">
            <label class="mb-1 block text-[11px] font-semibold text-slate-600">Due To</label>
            <input type="date" name="date_to" value="{{ request('date_to') }}" class="{{ $overdueFilterControlClass }}" title="Due to">
        </div>
    </div>
</form>

<div class="space-y-3">
    @forelse($rows as $row)
        <a href="{{ route('overdue-followups.show', $row) }}" class="block rounded-xl border {{ $row->escalationColourClasses() }} p-4 shadow-sm hover:shadow-md transition">
            <div class="flex flex-wrap items-start justify-between gap-3">
                <div>
                    <p class="text-[11px] font-bold uppercase tracking-wide opacity-80">{{ $row->overdueRangeLabel() }}</p>
                    <p class="text-lg font-bold">{{ $row->overdue_days }} DAYS OVERDUE</p>
                    <p class="mt-1 text-sm font-semibold">{{ $row->customer?->name }} · {{ $row->invoice?->invoice_no }}</p>
                    <p class="text-xs mt-1">{{ $row->escalationLabel() }} — {{ $row->action_required }}</p>
                </div>
                <div class="text-right text-sm">
                    <p>Outstanding: <span class="font-bold">₹{{ number_format($row->outstanding_amount, 2) }}</span></p>
                    <p class="text-xs">Due {{ $row->due_date?->format('d M Y') }}</p>
                    <p class="text-xs mt-1">{{ $row->statusLabel() }}@if($row->missed_commitment) · Missed promise @endif</p>
                    <p class="text-xs">Salesperson: {{ $row->salesperson?->name ?: '—' }}</p>
                </div>
            </div>
            <div class="mt-3 grid grid-cols-2 md:grid-cols-4 gap-2 text-xs">
                <div>Invoice Amt: ₹{{ number_format($row->invoice_amount, 2) }}</div>
                <div>Received: ₹{{ number_format($row->amount_received, 2) }}</div>
                <div>Last FU: {{ $row->last_follow_up_at?->format('d M Y H:i') ?: '—' }}</div>
                <div>Next FU: {{ $row->next_follow_up_at?->format('d M Y H:i') ?: '—' }}</div>
            </div>
            @if($row->promised_payment_date)
                <p class="mt-2 text-xs font-semibold">Committed payment: {{ $row->promised_payment_date->format('d M Y') }}</p>
            @endif
        </a>
    @empty
        <x-ui.card>
            <p class="text-sm text-slate-500 text-center py-8">No overdue follow-ups found.</p>
        </x-ui.card>
    @endforelse
</div>

<div class="mt-4">{{ $rows->links() }}</div>
@endsection
