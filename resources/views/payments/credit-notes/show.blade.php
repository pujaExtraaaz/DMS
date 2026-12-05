@extends('layouts.dms')
@section('title', 'Credit Note '.$item->credit_note_no)
@section('content')
<x-ui.page-header :title="'Credit Note '.$item->credit_note_no" :description="$item->customer?->name">
    <x-slot name="actions">
        <x-ui.button variant="secondary" :href="$backUrl ?? route('credit-notes.index')">{{ $backLabel ?? 'Back' }}</x-ui.button>
        <x-ui.button variant="secondary" :href="route('credit-notes.preview', $item)">Print Preview</x-ui.button>
        <x-ui.button variant="secondary" :href="route('credit-notes.preview', ['credit_note' => $item, 'auto_print' => 1])" target="_blank">Print Credit Note</x-ui.button>
        <x-ui.button variant="secondary" :href="route('credit-notes.pdf', $item)">Download PDF</x-ui.button>
        @if(in_array($item->status, ['draft', 'pending'], true))
            <x-ui.button variant="secondary" :href="route('credit-notes.edit', $item)">Edit</x-ui.button>
            <form method="POST" action="{{ route('credit-notes.destroy', $item) }}" onsubmit="return confirm('Delete this credit note?');">
                @csrf
                @method('DELETE')
                <x-ui.button type="submit" variant="danger">Delete</x-ui.button>
            </form>
            <form method="POST" action="{{ route('credit-notes.approve', $item) }}">@csrf<x-ui.button type="submit" variant="secondary">Approve</x-ui.button></form>
            <form method="POST" action="{{ route('credit-notes.post', $item) }}">@csrf<x-ui.button type="submit" variant="primary">Post</x-ui.button></form>
        @elseif($item->status === 'approved')
            <form method="POST" action="{{ route('credit-notes.post', $item) }}">@csrf<x-ui.button type="submit" variant="primary">Post</x-ui.button></form>
        @endif
    </x-slot>
</x-ui.page-header>
<div class="grid grid-cols-1 lg:grid-cols-3 gap-4">
    <x-ui.card class="lg:col-span-2">
        <x-ui.table>
            <x-slot name="head">
                <tr>
                    <th class="px-6 py-3 text-left text-xs font-semibold text-gray-500">Product</th>
                    <th class="px-6 py-3 text-right text-xs font-semibold text-gray-500">Qty</th>
                    <th class="px-6 py-3 text-right text-xs font-semibold text-gray-500">Price</th>
                    <th class="px-6 py-3 text-right text-xs font-semibold text-gray-500">GST %</th>
                    <th class="px-6 py-3 text-right text-xs font-semibold text-gray-500">Tax</th>
                    <th class="px-6 py-3 text-right text-xs font-semibold text-gray-500">Total</th>
                </tr>
            </x-slot>
            @foreach($item->items as $line)
                <tr>
                    <td class="px-6 py-4 text-sm">{{ $line->product?->name ?? $line->description ?? '—' }}</td>
                    <td class="px-6 py-4 text-sm text-right">{{ $line->quantity }} {{ $line->uom?->code }}</td>
                    <td class="px-6 py-4 text-sm text-right">₹{{ number_format($line->unit_price, 2) }}</td>
                    <td class="px-6 py-4 text-sm text-right">{{ number_format((float) $line->tax_rate, 2) }}%</td>
                    <td class="px-6 py-4 text-sm text-right">₹{{ number_format($line->tax_amount, 2) }}</td>
                    <td class="px-6 py-4 text-sm text-right">₹{{ number_format($line->line_total, 2) }}</td>
                </tr>
            @endforeach
        </x-ui.table>
    </x-ui.card>
    <x-ui.card title="Summary">
        <dl class="space-y-3 text-sm">
            <div class="flex justify-between"><dt class="text-gray-500">Status</dt><dd>{{ ucfirst($item->status) }}</dd></div>
            <div class="flex justify-between"><dt class="text-gray-500">Reason</dt><dd>{{ str_replace('_',' ', $item->reason) }}</dd></div>
            <div class="flex justify-between"><dt class="text-gray-500">Invoice</dt><dd>{{ $item->invoice?->invoice_no ?? '—' }}</dd></div>
            <div class="flex justify-between"><dt class="text-gray-500">Tax Type</dt><dd>{{ ($item->tax_type ?? 'intra') === 'inter' ? 'Inter-State (IGST)' : 'Intra-State (CGST + SGST)' }}</dd></div>
            <div class="flex justify-between"><dt class="text-gray-500">Taxable Subtotal</dt><dd>₹{{ number_format($item->subtotal, 2) }}</dd></div>
            @if(($item->tax_type ?? 'intra') === 'inter')
                <div class="flex justify-between"><dt class="text-gray-500">IGST</dt><dd>₹{{ number_format($item->igst_amount, 2) }}</dd></div>
            @else
                <div class="flex justify-between"><dt class="text-gray-500">CGST</dt><dd>₹{{ number_format($item->cgst_amount, 2) }}</dd></div>
                <div class="flex justify-between"><dt class="text-gray-500">SGST</dt><dd>₹{{ number_format($item->sgst_amount, 2) }}</dd></div>
            @endif
            <div class="flex justify-between"><dt class="text-gray-500">Total Tax</dt><dd>₹{{ number_format($item->tax_amount, 2) }}</dd></div>
            <div class="flex justify-between font-semibold border-t pt-2"><dt>Grand Total</dt><dd>₹{{ number_format($item->grand_total, 2) }}</dd></div>
        </dl>
    </x-ui.card>
</div>
@endsection
