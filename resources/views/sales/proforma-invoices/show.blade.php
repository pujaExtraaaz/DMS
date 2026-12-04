@extends('layouts.dms')
@section('title', 'Proforma Invoice ' . $proforma->proforma_no)
@section('content')
<x-ui.page-header :title="'Proforma Invoice: ' . $proforma->proforma_no" :description="$proforma->customer?->name">
    <x-slot name="actions">
        <x-ui.button variant="secondary" :href="route('proforma-invoices.index')">Back</x-ui.button>
        <x-ui.button variant="secondary" :href="route('proforma-invoices.preview', $proforma)" target="_blank">View / Preview</x-ui.button>
        <x-ui.button variant="secondary" :href="route('proforma-invoices.preview', ['proformaInvoice' => $proforma, 'auto_print' => 1])" target="_blank">Print Proforma Invoice</x-ui.button>
        <x-ui.button variant="secondary" :href="route('proforma-invoices.pdf', $proforma)">Download PDF</x-ui.button>

        @if($proforma->canEdit())
            <x-ui.button variant="secondary" :href="route('proforma-invoices.edit', $proforma)">Edit</x-ui.button>
        @endif

        @if($proforma->status === 'draft')
            <form method="POST" action="{{ route('proforma-invoices.issue', $proforma) }}" class="inline">
                @csrf
                <x-ui.button type="submit" variant="primary">Mark as Issued</x-ui.button>
            </form>
        @endif

        @if($proforma->canConvert())
            <form method="POST" action="{{ route('proforma-invoices.convert', $proforma) }}" class="inline" onsubmit="return confirm('Convert this Proforma Invoice into a Draft Tax Invoice?');">
                @csrf
                <x-ui.button type="submit" variant="primary">Convert to Tax Invoice</x-ui.button>
            </form>
        @elseif($proforma->convertedInvoice)
            <x-ui.button variant="primary" :href="route('invoices.show', $proforma->convertedInvoice)">
                View Tax Invoice ({{ $proforma->convertedInvoice->invoice_no }})
            </x-ui.button>
        @endif

        @if($proforma->canCancel())
            <form method="POST" action="{{ route('proforma-invoices.cancel', $proforma) }}" class="inline" onsubmit="return confirm('Cancel this Proforma Invoice?');">
                @csrf
                <button type="submit" class="inline-flex items-center px-3.5 py-2 border border-rose-300 shadow-sm text-sm font-semibold rounded-lg text-rose-700 bg-white hover:bg-rose-50 transition">
                    Cancel
                </button>
            </form>
        @endif

        @if($proforma->status !== 'converted')
            <form method="POST" action="{{ route('proforma-invoices.destroy', $proforma) }}" class="inline" onsubmit="return confirm('Permanently delete this Proforma Invoice?');">
                @csrf
                @method('DELETE')
                <button type="submit" class="inline-flex items-center px-3.5 py-2 border border-red-300 shadow-sm text-sm font-semibold rounded-lg text-red-700 bg-white hover:bg-red-50 transition">
                    Delete
                </button>
            </form>
        @endif
    </x-slot>
</x-ui.page-header>

<div class="rounded-lg border border-amber-200 bg-amber-50 px-4 py-2.5 text-xs text-amber-800 mb-4">
    <strong>Proforma Invoice Notice:</strong> This is a non-accounting, non-inventory Proforma Invoice. It does not affect stock, customer receivables, GST reports, or Profit &amp; Loss until converted to a Tax Invoice.
</div>

<div class="grid grid-cols-1 md:grid-cols-4 gap-4 mb-4">
    <x-ui.card>
        <p class="text-xs text-slate-500">Customer</p>
        <p class="font-semibold text-slate-900">{{ $proforma->customer?->name ?? '—' }}</p>
        @if($proforma->customer_gstin)
            <p class="text-xs text-slate-500 mt-0.5">GSTIN: {{ $proforma->customer_gstin }}</p>
        @endif
        @if($proforma->customer_pan)
            <p class="text-xs text-slate-500">PAN: {{ $proforma->customer_pan }}</p>
        @endif
    </x-ui.card>
    <x-ui.card>
        <p class="text-xs text-slate-500">Invoice Date / Valid Until</p>
        <p class="font-semibold text-slate-900">{{ $proforma->invoice_date?->format('d M Y') }}</p>
        @if($proforma->valid_until)
            <p class="text-xs text-slate-500 mt-0.5">Valid Until: {{ $proforma->valid_until->format('d M Y') }}</p>
        @endif
    </x-ui.card>
    <x-ui.card>
        <p class="text-xs text-slate-500">Status / Tax Type</p>
        <p class="font-semibold text-slate-900">{{ ucfirst($proforma->status) }}</p>
        <p class="text-xs text-slate-500 mt-0.5">{{ $proforma->tax_type === 'inter' ? 'Inter-State (IGST)' : 'Intra-State (CGST + SGST)' }}</p>
    </x-ui.card>
    <x-ui.card>
        <p class="text-xs text-slate-500">Grand Total</p>
        <p class="text-lg font-bold text-slate-900">₹{{ number_format((float) $proforma->grand_total, 2) }}</p>
        <p class="text-[11px] text-slate-500 mt-0.5">{{ $proforma->amountInWords() }}</p>
    </x-ui.card>
</div>

<div class="grid grid-cols-1 md:grid-cols-2 gap-4 mb-4">
    <x-ui.card>
        <p class="text-xs font-semibold text-slate-500 uppercase mb-1">Billing Address</p>
        <p class="text-sm text-slate-700 whitespace-pre-line">{{ $proforma->billing_address ?: ($proforma->customer?->address ?? '—') }}</p>
    </x-ui.card>
    <x-ui.card>
        <p class="text-xs font-semibold text-slate-500 uppercase mb-1">Shipping / Delivery Address</p>
        <p class="text-sm text-slate-700 whitespace-pre-line">{{ $proforma->shipping_address ?: ($proforma->billing_address ?? '—') }}</p>
        @if($proforma->place_of_supply_state)
            <p class="text-xs text-slate-500 mt-1">Place of Supply: {{ $proforma->place_of_supply_state }}</p>
        @endif
    </x-ui.card>
</div>

<x-ui.card class="mb-4">
    <h3 class="text-sm font-semibold text-slate-900 mb-3">Line Items</h3>
    <div class="overflow-x-auto">
        <table class="min-w-full text-xs divide-y divide-slate-200">
            <thead class="bg-slate-50">
                <tr>
                    <th class="px-2 py-2 text-left font-semibold text-slate-600">#</th>
                    <th class="px-2 py-2 text-left font-semibold text-slate-600">Description</th>
                    <th class="px-2 py-2 text-left font-semibold text-slate-600">HSN/SAC</th>
                    <th class="px-2 py-2 text-left font-semibold text-slate-600">Batch</th>
                    <th class="px-2 py-2 text-right font-semibold text-slate-600">Qty</th>
                    <th class="px-2 py-2 text-left font-semibold text-slate-600">UOM</th>
                    <th class="px-2 py-2 text-right font-semibold text-slate-600">Rate</th>
                    <th class="px-2 py-2 text-right font-semibold text-slate-600">Discount</th>
                    <th class="px-2 py-2 text-right font-semibold text-slate-600">Taxable</th>
                    <th class="px-2 py-2 text-right font-semibold text-slate-600">GST %</th>
                    <th class="px-2 py-2 text-right font-semibold text-slate-600">GST Amt</th>
                    <th class="px-2 py-2 text-right font-semibold text-slate-600">Line Total</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-slate-100">
                @foreach($proforma->items as $idx => $item)
                    <tr>
                        <td class="px-2 py-2 text-slate-500">{{ $idx + 1 }}</td>
                        <td class="px-2 py-2 font-medium text-slate-900">
                            <div class="flex items-center gap-2">
                                <x-ui.product-thumbnail :src="$item->product?->image_url" :alt="$item->item_name ?? $item->description" size="sm" />
                                <span>{{ $item->item_name ?? $item->description ?? '—' }}</span>
                            </div>
                        </td>
                        <td class="px-2 py-2 font-mono text-slate-600">{{ $item->hsn_code ?? '—' }}</td>
                        <td class="px-2 py-2 font-mono text-slate-600">{{ $item->batch_no ?? '—' }}</td>
                        <td class="px-2 py-2 text-right">{{ number_format((float) $item->quantity, 2) }}</td>
                        <td class="px-2 py-2">{{ $item->uom?->code ?? $item->uom?->name ?? '—' }}</td>
                        <td class="px-2 py-2 text-right">₹{{ number_format((float) $item->unit_price, 2) }}</td>
                        <td class="px-2 py-2 text-right">₹{{ number_format((float) $item->discount_amount, 2) }}</td>
                        <td class="px-2 py-2 text-right">₹{{ number_format((float) $item->taxable_amount, 2) }}</td>
                        <td class="px-2 py-2 text-right">{{ number_format((float) $item->tax_rate, 2) }}%</td>
                        <td class="px-2 py-2 text-right">₹{{ number_format((float) $item->tax_amount, 2) }}</td>
                        <td class="px-2 py-2 text-right font-semibold">₹{{ number_format((float) $item->line_total, 2) }}</td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    </div>
</x-ui.card>

<div class="grid grid-cols-1 md:grid-cols-2 gap-4">
    <x-ui.card>
        @if($proforma->notes)
            <p class="text-xs font-semibold text-slate-500 uppercase mb-1">Notes / Remarks</p>
            <p class="text-sm text-slate-700 whitespace-pre-line mb-3">{{ $proforma->notes }}</p>
        @endif
        @if($proforma->terms_and_conditions)
            <p class="text-xs font-semibold text-slate-500 uppercase mb-1">Terms &amp; Conditions</p>
            <p class="text-xs text-slate-600 whitespace-pre-line">{{ $proforma->terms_and_conditions }}</p>
        @endif
    </x-ui.card>
    <x-ui.card>
        <div class="space-y-1.5 text-sm">
            <div class="flex justify-between"><span class="text-slate-600">Subtotal:</span><span class="font-mono">₹{{ number_format((float) $proforma->subtotal, 2) }}</span></div>
            <div class="flex justify-between"><span class="text-slate-600">Total Discount:</span><span class="font-mono">-₹{{ number_format((float) $proforma->discount_amount, 2) }}</span></div>
            <div class="flex justify-between"><span class="text-slate-600">Taxable Amount:</span><span class="font-mono">₹{{ number_format((float) $proforma->taxable_amount, 2) }}</span></div>
            @if($proforma->tax_type === 'intra')
                <div class="flex justify-between"><span class="text-slate-600">CGST:</span><span class="font-mono">₹{{ number_format((float) $proforma->cgst_amount, 2) }}</span></div>
                <div class="flex justify-between"><span class="text-slate-600">SGST:</span><span class="font-mono">₹{{ number_format((float) $proforma->sgst_amount, 2) }}</span></div>
            @else
                <div class="flex justify-between"><span class="text-slate-600">IGST:</span><span class="font-mono">₹{{ number_format((float) $proforma->igst_amount, 2) }}</span></div>
            @endif
            <div class="flex justify-between"><span class="text-slate-600">Round Off:</span><span class="font-mono">₹{{ number_format((float) $proforma->round_off, 2) }}</span></div>
            <div class="flex justify-between pt-2 border-t border-slate-200 font-bold text-base">
                <span>Grand Total:</span>
                <span class="font-mono">₹{{ number_format((float) $proforma->grand_total, 2) }}</span>
            </div>
        </div>
    </x-ui.card>
</div>
@endsection
