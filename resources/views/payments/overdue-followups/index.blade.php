@extends('layouts.dms')
@section('title', 'Overdue Follow-ups')
@section('content')
<x-ui.page-header title="Overdue Follow-ups" description="Payment overdue invoices with escalation and salesperson follow-up tasks." />

<form method="GET" class="mb-4 flex flex-wrap items-center gap-2">
    <select name="customer_id" class="rounded-full border-slate-300 text-sm" onchange="this.form.requestSubmit()">
        <option value="">All Customers</option>
        @foreach($customers as $customer)
            <option value="{{ $customer->id }}" @selected((string) request('customer_id') === (string) $customer->id)>{{ $customer->name }}</option>
        @endforeach
    </select>
    <input type="text" name="invoice_no" value="{{ request('invoice_no') }}" placeholder="Invoice No" class="rounded-full border-slate-300 text-sm w-36">
    <select name="salesperson_id" class="rounded-full border-slate-300 text-sm" onchange="this.form.requestSubmit()">
        <option value="">All Salespersons</option>
        @foreach($salespeople as $sp)
            <option value="{{ $sp->id }}" @selected((string) request('salesperson_id') === (string) $sp->id)>{{ $sp->name }}</option>
        @endforeach
    </select>
    <input type="number" name="overdue_days_min" value="{{ request('overdue_days_min') }}" placeholder="Min days" class="rounded-full border-slate-300 text-sm w-24">
    <input type="number" name="overdue_days_max" value="{{ request('overdue_days_max') }}" placeholder="Max days" class="rounded-full border-slate-300 text-sm w-24">
    <select name="escalation_level" class="rounded-full border-slate-300 text-sm" onchange="this.form.requestSubmit()">
        <option value="">All Escalations</option>
        @foreach($escalationLevels as $key => $label)
            <option value="{{ $key }}" @selected(request('escalation_level') === $key)>{{ $label }}</option>
        @endforeach
    </select>
    <select name="status" class="rounded-full border-slate-300 text-sm" onchange="this.form.requestSubmit()">
        <option value="">All Statuses</option>
        @foreach($statuses as $key => $label)
            @if($key !== 'closed')
                <option value="{{ $key }}" @selected(request('status') === $key)>{{ $label }}</option>
            @endif
        @endforeach
    </select>
    <input type="date" name="date_from" value="{{ request('date_from') }}" class="rounded-full border-slate-300 text-sm" title="Due from">
    <input type="date" name="date_to" value="{{ request('date_to') }}" class="rounded-full border-slate-300 text-sm" title="Due to">
    <input type="search" name="search" value="{{ request('search') }}" placeholder="Search..." class="rounded-full border-slate-300 text-sm w-48">
    <button type="submit" class="rounded-full bg-indigo-600 px-3 py-1.5 text-xs font-semibold text-white">Apply</button>
    <a href="{{ route('overdue-followups.index') }}" class="rounded-full border border-slate-200 px-3 py-1.5 text-xs text-slate-600">Reset</a>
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
