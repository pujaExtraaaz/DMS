@extends('layouts.dms')
@section('title', 'Warranty Status')
@section('content')
<x-ui.page-header title="Warranty Status" description="Look up warranty details by tax invoice number" />

<form method="GET" action="{{ route('sales.warranty-status.index') }}" class="mb-5 flex flex-wrap items-end gap-2">
    <div class="min-w-[16rem]">
        <label class="block text-xs font-semibold text-slate-600 mb-1">Invoice Number</label>
        <input type="text" name="invoice_no" value="{{ $invoiceNo }}" placeholder="e.g. AVIT26-270001" class="w-full rounded-lg border-slate-300 text-sm" autofocus>
    </div>
    <button type="submit" class="rounded-lg bg-indigo-600 px-4 py-2 text-xs font-semibold text-white hover:bg-indigo-700">Search for Warranty</button>
    <a href="{{ route('sales.warranty-status.index') }}" class="rounded-lg border border-slate-300 bg-white px-4 py-2 text-xs font-semibold text-slate-700">Clear</a>
</form>

@if($notFound)
    <x-ui.card>
        <p class="text-sm text-rose-700">No invoice found for this invoice number.</p>
    </x-ui.card>
@elseif($invoice)
    <x-ui.card class="mb-5" title="Invoice Details">
        <dl class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4 text-sm">
            <div><dt class="text-xs text-slate-500">Invoice Number</dt><dd class="font-semibold">{{ $invoice->invoice_no }}</dd></div>
            <div><dt class="text-xs text-slate-500">Invoice Date</dt><dd>{{ $invoice->invoice_date?->format('d M Y') }}</dd></div>
            <div><dt class="text-xs text-slate-500">Customer Name</dt><dd>{{ $invoice->customer?->name }}</dd></div>
            <div><dt class="text-xs text-slate-500">Customer Contact</dt><dd>{{ $invoice->customer?->mobile_number ?: ($invoice->customer?->phone ?: '—') }}</dd></div>
        </dl>
    </x-ui.card>

    <div class="space-y-4">
        @forelse($rows as $row)
            <x-ui.card>
                <h3 class="text-sm font-bold text-slate-900 mb-3">{{ $row['product_name'] }}</h3>
                <p class="text-xs text-slate-500 mb-4">
                    Brand: {{ $row['brand'] ?: '—' }} ·
                    Category: {{ $row['category'] ?: '—' }} ·
                    Subcategory: {{ $row['sub_category'] ?: '—' }}
                </p>
                @foreach($row['details'] as $detail)
                    <div class="rounded-lg border border-slate-100 bg-slate-50/60 p-3 mb-2 text-sm">
                        @if($detail['serial_number'])
                            <p class="text-xs text-slate-500 mb-1">Serial: <span class="font-mono font-semibold text-slate-800">{{ $detail['serial_number'] }}</span></p>
                        @endif
                        <p class="font-semibold text-slate-900">{{ $detail['status_text'] }}</p>
                        <div class="mt-2 grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-2 text-xs text-slate-600">
                            <div>Start: {{ $detail['warranty_start']?->format('d M Y') ?: '—' }}</div>
                            <div>Expiry: {{ $detail['warranty_expiry']?->format('d M Y') ?: '—' }}</div>
                            <div>Duration: {{ $detail['duration_label'] ?: '—' }}</div>
                            <div>Months: {{ $detail['duration_months'] !== null ? $detail['duration_months'] : '—' }}</div>
                        </div>
                    </div>
                @endforeach
            </x-ui.card>
        @empty
            <x-ui.card><p class="text-sm text-slate-500">This invoice has no line items.</p></x-ui.card>
        @endforelse
    </div>
@endif
@endsection
