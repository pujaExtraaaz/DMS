@extends('layouts.dms')
@section('title', 'Delivery Challan '.$item->challan_no)
@section('content')
<x-ui.page-header :title="'Delivery Challan '.$item->challan_no" :description="($item->customer?->name ?: $item->supplier?->name).' · '.($item->status_label ?? ucfirst($item->status))">
    <x-slot name="actions">
        <x-ui.button variant="secondary" :href="route('delivery-challans.index')">Back</x-ui.button>
        @if(in_array($item->status, ['dispatched', 'delivered', 'partially_returned'], true))
            <x-ui.button variant="secondary" :href="route('purchasing.receipt-notes.create', ['receipt_type' => 'customer_return', 'reference_delivery_challan_id' => $item->id])">
                Record Customer Return
            </x-ui.button>
        @endif
        @if($item->status === 'draft')
            <form method="POST" action="{{ route('delivery-challans.dispatch', $item) }}">@csrf<x-ui.button type="submit" variant="secondary">Issue / Dispatch</x-ui.button></form>
            <form method="POST" action="{{ route('delivery-challans.deliver', $item) }}">@csrf<x-ui.button type="submit" variant="primary">Mark Delivered</x-ui.button></form>
            <form method="POST" action="{{ route('delivery-challans.cancel', $item) }}" onsubmit="return confirm('Cancel this challan?');">@csrf<x-ui.button type="submit" variant="secondary">Cancel</x-ui.button></form>
        @elseif($item->status === 'dispatched')
            <form method="POST" action="{{ route('delivery-challans.deliver', $item) }}">@csrf<x-ui.button type="submit" variant="primary">Mark Delivered</x-ui.button></form>
            <form method="POST" action="{{ route('delivery-challans.cancel', $item) }}" onsubmit="return confirm('Cancel this challan and reverse stock?');">@csrf<x-ui.button type="submit" variant="secondary">Cancel</x-ui.button></form>
        @endif
    </x-slot>
</x-ui.page-header>
<div class="grid grid-cols-1 lg:grid-cols-3 gap-4">
    <x-ui.card class="lg:col-span-2">
        <x-ui.table>
            <x-slot name="head">
                <tr>
                    <th class="px-6 py-3 text-left text-xs font-semibold text-gray-500">Product</th>
                    <th class="px-6 py-3 text-right text-xs font-semibold text-gray-500">Issued</th>
                    <th class="px-6 py-3 text-right text-xs font-semibold text-gray-500">Returned</th>
                    <th class="px-6 py-3 text-right text-xs font-semibold text-gray-500">Outstanding</th>
                    <th class="px-6 py-3 text-left text-xs font-semibold text-gray-500">Condition</th>
                    <th class="px-6 py-3 text-left text-xs font-semibold text-gray-500">Serials</th>
                </tr>
            </x-slot>
            @foreach($item->items as $line)
                <tr>
                    <td class="px-6 py-4 text-sm">
                        <div class="flex items-center gap-2">
                            <x-ui.product-thumbnail :src="$line->product?->image_url" :alt="$line->product?->name" size="sm" />
                            <span>{{ $line->product?->name ?? '—' }}</span>
                        </div>
                    </td>
                    <td class="px-6 py-4 text-sm text-right">{{ $line->quantity }} {{ $line->uom?->code }}</td>
                    <td class="px-6 py-4 text-sm text-right">{{ $line->qty_returned }}</td>
                    <td class="px-6 py-4 text-sm text-right font-semibold">{{ max(0, (float)$line->quantity - (float)$line->qty_returned) }}</td>
                    <td class="px-6 py-4 text-sm">{{ ucfirst($line->condition ?? 'good') }}</td>
                    <td class="px-6 py-4 text-xs font-mono">{{ is_array($line->serial_numbers) ? implode(', ', $line->serial_numbers) : '—' }}</td>
                </tr>
            @endforeach
        </x-ui.table>
    </x-ui.card>
    <div class="space-y-4">
        <x-ui.card title="Summary">
            <dl class="space-y-3 text-sm">
                <div class="flex justify-between"><dt class="text-gray-500">Status</dt><dd>{{ $item->status_label ?? ucfirst($item->status) }}</dd></div>
                <div class="flex justify-between"><dt class="text-gray-500">Type</dt><dd>{{ str_replace('_', ' ', ucfirst($item->challan_type ?? 'other')) }}</dd></div>
                <div class="flex justify-between"><dt class="text-gray-500">Party</dt><dd>{{ $item->customer?->name ?: ($item->supplier?->name ?: '—') }}</dd></div>
                <div class="flex justify-between"><dt class="text-gray-500">Warehouse</dt><dd>{{ $item->warehouse?->name ?? '—' }}</dd></div>
                <div class="flex justify-between"><dt class="text-gray-500">Purpose</dt><dd>{{ $item->purpose ?: '—' }}</dd></div>
                <div class="flex justify-between"><dt class="text-gray-500">Expected Return</dt><dd>{{ $item->expected_return_date?->format('d M Y') ?? '—' }}</dd></div>
                <div class="flex justify-between"><dt class="text-gray-500">Issued Qty</dt><dd>{{ $item->total_issued_qty }}</dd></div>
                <div class="flex justify-between"><dt class="text-gray-500">Returned Qty</dt><dd>{{ $item->total_returned_qty }}</dd></div>
                <div class="flex justify-between"><dt class="text-gray-500">Outstanding</dt><dd class="font-semibold">{{ $item->outstanding_qty }}</dd></div>
                <div class="flex justify-between"><dt class="text-gray-500">Order</dt><dd>{{ $item->order?->order_no ?? '—' }}</dd></div>
                <div class="flex justify-between"><dt class="text-gray-500">Invoice</dt><dd>{{ $item->invoice?->invoice_no ?? '—' }}</dd></div>
            </dl>
        </x-ui.card>
        <x-ui.card title="Linked Documents">
            <ul class="space-y-2 text-sm">
                <li>
                    Receipt Note:
                    @if($item->referenceReceiptNote)
                        <a class="text-indigo-600 font-semibold" href="{{ route('purchasing.receipt-notes.show', $item->referenceReceiptNote) }}">{{ $item->referenceReceiptNote->receipt_note_no }}</a>
                    @else
                        —
                    @endif
                </li>
                @forelse($item->customerReturnReceipts as $rn)
                    <li>
                        Customer Return RN:
                        <a class="text-indigo-600 font-semibold" href="{{ route('purchasing.receipt-notes.show', $rn) }}">{{ $rn->receipt_note_no }}</a>
                        <span class="text-slate-500">({{ $rn->status_label }})</span>
                    </li>
                @empty
                    <li class="text-slate-500">No customer return receipts yet.</li>
                @endforelse
            </ul>
        </x-ui.card>
        @if($item->inventoryMovements->isNotEmpty())
            <x-ui.card title="Stock Movements">
                <ul class="space-y-1 text-xs font-mono text-slate-700">
                    @foreach($item->inventoryMovements as $mv)
                        <li>{{ $mv->created_at?->format('d M Y H:i') }} · {{ $mv->type }} · qty {{ $mv->quantity }}</li>
                    @endforeach
                </ul>
            </x-ui.card>
        @endif
    </div>
</div>
@endsection
