@extends('layouts.dms')
@section('title', 'Overdue Follow-up')
@section('content')
<x-ui.page-header :title="'Follow-up · '.($followup->invoice?->invoice_no ?? 'Invoice')">
    <x-slot name="actions">
        <x-ui.button variant="secondary" :href="route('overdue-followups.index')">Back</x-ui.button>
        @if($followup->invoice)
            <x-ui.button variant="secondary" :href="route('invoices.show', $followup->invoice)">Open Invoice</x-ui.button>
        @endif
    </x-slot>
</x-ui.page-header>

<div class="rounded-xl border {{ $followup->escalationColourClasses() }} p-4 mb-4">
    <p class="text-[11px] font-bold uppercase tracking-wide opacity-80">{{ $followup->overdueRangeLabel() }}</p>
    <p class="text-2xl font-bold">{{ $followup->overdue_days }} DAYS OVERDUE</p>
    <p class="mt-1 font-semibold">{{ $followup->escalationLabel() }}</p>
    <p class="text-sm">{{ $followup->action_required }}</p>
</div>

<div class="grid grid-cols-1 md:grid-cols-4 gap-3 mb-4">
    <x-ui.card><p class="text-xs text-slate-500">Customer</p><p class="font-medium">{{ $followup->customer?->name }}</p></x-ui.card>
    <x-ui.card><p class="text-xs text-slate-500">Outstanding</p><p class="font-medium text-rose-700">₹{{ number_format($followup->outstanding_amount, 2) }}</p></x-ui.card>
    <x-ui.card><p class="text-xs text-slate-500">Due Date</p><p class="font-medium">{{ $followup->due_date?->format('d M Y') }}</p></x-ui.card>
    <x-ui.card><p class="text-xs text-slate-500">Status</p><p class="font-medium">{{ $followup->statusLabel() }}@if($followup->missed_commitment) <span class="text-rose-700">(Missed)</span>@endif</p></x-ui.card>
</div>

@if($followup->promised_payment_date)
    <div class="mb-4 rounded-lg border border-indigo-200 bg-indigo-50 px-4 py-3 text-sm text-indigo-900">
        Customer committed payment date: <strong>{{ $followup->promised_payment_date->format('d M Y') }}</strong>
        — invoice remains unpaid until payment is received.
    </div>
@endif

<div class="grid grid-cols-1 lg:grid-cols-2 gap-4">
    <x-ui.card title="Record Follow-up">
        @if($followup->status === 'closed')
            <p class="text-sm text-slate-500">This follow-up cycle is closed.</p>
        @else
            <form method="POST" action="{{ route('overdue-followups.entries.store', $followup) }}" class="space-y-3">
                @csrf
                <div>
                    <label class="text-xs font-semibold text-slate-600">Person Spoken To *</label>
                    <input type="text" name="person_spoken_to" value="{{ old('person_spoken_to') }}" required class="mt-1 block w-full rounded-lg border-slate-300 text-sm">
                    @error('person_spoken_to')<p class="text-xs text-rose-600 mt-1">{{ $message }}</p>@enderror
                </div>
                <div>
                    <label class="text-xs font-semibold text-slate-600">Mobile Number *</label>
                    <input type="text" name="mobile_number" value="{{ old('mobile_number', $followup->customer?->phone) }}" required class="mt-1 block w-full rounded-lg border-slate-300 text-sm">
                    @error('mobile_number')<p class="text-xs text-rose-600 mt-1">{{ $message }}</p>@enderror
                </div>
                <div>
                    <label class="text-xs font-semibold text-slate-600">Discussion / Customer Response *</label>
                    <textarea name="discussion" rows="3" required class="mt-1 block w-full rounded-lg border-slate-300 text-sm">{{ old('discussion') }}</textarea>
                    @error('discussion')<p class="text-xs text-rose-600 mt-1">{{ $message }}</p>@enderror
                </div>
                <div class="grid grid-cols-1 md:grid-cols-2 gap-3">
                    <div>
                        <label class="text-xs font-semibold text-slate-600">Committed Payment Date</label>
                        <input type="date" name="promised_payment_date" value="{{ old('promised_payment_date') }}" class="mt-1 block w-full rounded-lg border-slate-300 text-sm">
                        @error('promised_payment_date')<p class="text-xs text-rose-600 mt-1">{{ $message }}</p>@enderror
                    </div>
                    <div>
                        <label class="text-xs font-semibold text-slate-600">Next Follow-up Date</label>
                        <input type="datetime-local" name="next_follow_up_at" value="{{ old('next_follow_up_at') }}" class="mt-1 block w-full rounded-lg border-slate-300 text-sm">
                        @error('next_follow_up_at')<p class="text-xs text-rose-600 mt-1">{{ $message }}</p>@enderror
                    </div>
                </div>
                <div>
                    <label class="text-xs font-semibold text-slate-600">Follow-up Mode *</label>
                    <select name="follow_up_mode" class="mt-1 block w-full rounded-lg border-slate-300 text-sm" required>
                        @foreach($modes as $key => $label)
                            <option value="{{ $key }}" @selected(old('follow_up_mode', 'call') === $key)>{{ $label }}</option>
                        @endforeach
                    </select>
                </div>
                <div>
                    <label class="text-xs font-semibold text-slate-600">Remarks</label>
                    <textarea name="remarks" rows="2" class="mt-1 block w-full rounded-lg border-slate-300 text-sm">{{ old('remarks') }}</textarea>
                </div>
                <p class="text-[11px] text-slate-500">Follow-up date/time and Recorded By are captured automatically for {{ auth()->user()?->name }}.</p>
                <x-ui.button type="submit" variant="primary">Save Follow-up</x-ui.button>
            </form>
        @endif
    </x-ui.card>

    <x-ui.card title="Follow-up History (immutable)">
        <div class="space-y-4">
            @forelse($followup->entries as $entry)
                <div class="relative pl-4 border-l-2 border-indigo-200">
                    <div class="absolute -left-1.5 top-1 h-3 w-3 rounded-full bg-indigo-500"></div>
                    <p class="text-xs text-slate-500">{{ $entry->followed_up_at?->format('d M Y H:i') }} · {{ $entry->modeLabel() }} · {{ $entry->recorder?->name }}</p>
                    <p class="text-sm font-semibold text-slate-900">{{ $entry->person_spoken_to }} · {{ $entry->mobile_number }}</p>
                    <p class="text-sm text-slate-700 mt-1">{{ $entry->discussion }}</p>
                    @if($entry->promised_payment_date)
                        <p class="text-xs text-indigo-700 mt-1">Promised: {{ $entry->promised_payment_date->format('d M Y') }}</p>
                    @endif
                    @if($entry->remarks)
                        <p class="text-xs text-slate-500 mt-1">Remarks: {{ $entry->remarks }}</p>
                    @endif
                    <p class="text-[11px] text-slate-400 mt-1">Escalation at entry: {{ \App\Domains\Payment\Models\InvoiceOverdueFollowup::LEVELS[$entry->escalation_level] ?? $entry->escalation_level }}</p>
                </div>
            @empty
                <p class="text-sm text-slate-500">No follow-up history yet.</p>
            @endforelse
        </div>
    </x-ui.card>
</div>
@endsection
