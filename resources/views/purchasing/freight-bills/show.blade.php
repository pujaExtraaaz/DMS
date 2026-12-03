@extends('layouts.dms')
@section('title', $freightBill->freight_no)
@section('content')
<x-ui.page-header :title="$freightBill->freight_no">
    <x-slot name="actions">
        <x-ui.button variant="secondary" :href="route('purchasing.freight-bills.index')">Back</x-ui.button>
        @if($freightBill->status !== 'allocated')
            <x-ui.button variant="primary" :href="route('purchasing.freight-bills.edit', $freightBill)">Edit</x-ui.button>
        @endif
    </x-slot>
</x-ui.page-header>

<div class="grid grid-cols-1 md:grid-cols-4 gap-4 mb-4">
    <x-ui.card>
        <p class="text-xs text-slate-500">Party Name</p>
        <p class="font-medium text-slate-900">{{ $freightBill->party?->name ?? '—' }}</p>
    </x-ui.card>
    <x-ui.card>
        <p class="text-xs text-slate-500">Purchase Date</p>
        <p class="font-medium text-slate-900">{{ $freightBill->purchase_date?->format('d M Y') ?? '—' }}</p>
    </x-ui.card>
    <x-ui.card>
        <p class="text-xs text-slate-500">Bill Date</p>
        <p class="font-medium text-slate-900">{{ $freightBill->bill_date?->format('d M Y') ?? '—' }}</p>
    </x-ui.card>
    <x-ui.card>
        <p class="text-xs text-slate-500">Status</p>
        <p class="font-medium text-slate-900">{{ ucfirst($freightBill->status) }}</p>
    </x-ui.card>
</div>

<div class="grid grid-cols-1 md:grid-cols-4 gap-4 mb-4">
    <x-ui.card>
        <p class="text-xs text-slate-500">Transporter</p>
        <p class="font-medium text-slate-900">{{ $freightBill->transporter_name ?? '—' }}</p>
    </x-ui.card>
    <x-ui.card>
        <p class="text-xs text-slate-500">Vehicle / LR</p>
        <p class="font-medium text-slate-900">{{ $freightBill->vehicle_no ?? '—' }} / {{ $freightBill->lr_no ?? '—' }}</p>
    </x-ui.card>
    <x-ui.card>
        <p class="text-xs text-slate-500">Amount / Tax</p>
        <p class="font-medium text-slate-900">₹{{ number_format($freightBill->amount, 2) }} / ₹{{ number_format($freightBill->tax_amount, 2) }}</p>
    </x-ui.card>
    <x-ui.card>
        <p class="text-xs text-slate-500">Total</p>
        <p class="font-medium text-slate-900">₹{{ number_format($freightBill->total_amount, 2) }}</p>
    </x-ui.card>
</div>

@if($freightBill->allocations->isNotEmpty() || $freightBill->notes)
    <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
        @if($freightBill->allocations->isNotEmpty())
            <x-ui.card>
                <p class="text-xs text-slate-500 mb-1">Linked Purchase Invoice(s)</p>
                <ul class="space-y-1 text-sm">
                    @foreach($freightBill->allocations as $alloc)
                        <li class="font-medium text-slate-900">
                            {{ $alloc->allocatable?->invoice_no ?? $alloc->allocatable?->invoice_number ?? ('#' . $alloc->allocatable_id) }}
                            — ₹{{ number_format($alloc->amount, 2) }}
                        </li>
                    @endforeach
                </ul>
            </x-ui.card>
        @endif
        @if($freightBill->notes)
            <x-ui.card>
                <p class="text-xs text-slate-500 mb-1">Notes</p>
                <p class="text-sm text-slate-700">{{ $freightBill->notes }}</p>
            </x-ui.card>
        @endif
    </div>
@endif
@endsection