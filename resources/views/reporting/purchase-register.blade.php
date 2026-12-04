@extends('layouts.dms')
@section('title', 'Purchase Register')
@section('content')
<x-ui.page-header title="Purchase Register" description="Purchase invoices and purchase orders">
    <x-slot name="actions">
        <a href="{{ request()->fullUrlWithQuery(['export' => 'csv']) }}" class="rounded-lg border border-slate-300 bg-white px-3 py-1.5 text-xs font-semibold text-slate-700 hover:bg-slate-50">⬇ CSV</a>
        <a href="{{ request()->fullUrlWithQuery(['export' => 'pdf']) }}" class="rounded-lg bg-indigo-600 px-3 py-1.5 text-xs font-semibold text-white hover:bg-indigo-700">⬇ PDF</a>
        <button type="button" onclick="window.print()" class="rounded-lg border border-slate-300 bg-white px-3 py-1.5 text-xs font-semibold text-slate-700 hover:bg-slate-50">🖨 Print</button>
    </x-slot>
</x-ui.page-header>

<x-ui.report-filters
    :date-from="$dateFrom"
    :date-to="$dateTo"
    search-placeholder="Search doc no, supplier, status..."
    :reset-url="route('reports.purchase-register')"
    submit-label="Filter"
    :show-supplier="true"
    :show-warehouse="true"
    :show-brand="true"
    :show-category="true"
    :show-product="true"
    :show-status="true"
    :statuses="['draft', 'submitted', 'approved', 'partial', 'received', 'posted', 'paid', 'cancelled']"
    :suppliers="$suppliers"
    :warehouses="$warehouses"
    :brands="$brands"
    :categories="$categories"
    :products="$products"
>
    <div class="min-w-0">
        <label class="mb-1 block text-[11px] font-semibold text-slate-600">Type</label>
        <select
            name="doc_type"
            data-no-search
            class="box-border h-9 w-full rounded-lg border border-slate-300 bg-white px-2.5 text-xs text-slate-700 shadow-xs focus:border-indigo-500 focus:outline-none focus:ring-1 focus:ring-indigo-500"
        >
            <option value="">All Types</option>
            <option value="purchase_invoice" @selected(($docType ?? request('doc_type', 'all')) === 'purchase_invoice')>Purchase Invoice</option>
            <option value="purchase_order" @selected(($docType ?? request('doc_type', 'all')) === 'purchase_order')>Purchase Order</option>
        </select>
    </div>
</x-ui.report-filters>

<x-ui.card>
    <div class="overflow-x-auto">
        <table class="min-w-full divide-y divide-slate-200 text-sm" data-report-table>
            <thead class="bg-slate-50">
                <tr>
                    <x-ui.sortable-th column="doc_type" :current-sort="$sort ?? 'invoice_date'" :current-direction="$direction ?? 'desc'">Type</x-ui.sortable-th>
                    <x-ui.sortable-th column="invoice_no" :current-sort="$sort ?? 'invoice_date'" :current-direction="$direction ?? 'desc'">Doc No</x-ui.sortable-th>
                    <x-ui.sortable-th column="invoice_date" :current-sort="$sort ?? 'invoice_date'" :current-direction="$direction ?? 'desc'" default-direction="desc">Date</x-ui.sortable-th>
                    <x-ui.sortable-th column="supplier" :current-sort="$sort ?? 'invoice_date'" :current-direction="$direction ?? 'desc'">Supplier</x-ui.sortable-th>
                    <x-ui.sortable-th column="grand_total" :current-sort="$sort ?? 'invoice_date'" :current-direction="$direction ?? 'desc'" default-direction="asc" align="right">Total</x-ui.sortable-th>
                    <x-ui.sortable-th column="status" :current-sort="$sort ?? 'invoice_date'" :current-direction="$direction ?? 'desc'">Status</x-ui.sortable-th>
                </tr>
            </thead>
            <tbody class="divide-y divide-slate-100">
                @forelse($purchases as $p)
                    <tr class="hover:bg-slate-50" data-search="{{ trim(($p->doc_type_label ?? '').' '.($p->invoice_no ?? '').' '.($p->supplier?->name ?? '').' '.($p->status ?? '').' '.($p->warehouse ?? '')) }}">
                        <td class="px-3 py-2">
                            <span class="inline-flex rounded-full px-2 py-0.5 text-[11px] font-semibold {{ ($p->doc_type ?? '') === 'purchase_order' ? 'bg-sky-50 text-sky-700' : 'bg-violet-50 text-violet-700' }}">
                                {{ $p->doc_type_label ?? 'Purchase' }}
                            </span>
                        </td>
                        <td class="px-3 py-2 font-medium text-slate-900">
                            @if(!empty($p->url))
                                <a href="{{ $p->url }}" class="text-indigo-600 hover:underline">{{ $p->invoice_no }}</a>
                            @else
                                {{ $p->invoice_no }}
                            @endif
                        </td>
                        <td class="px-3 py-2 text-slate-600">{{ $p->invoice_date?->format('d M Y') }}</td>
                        <td class="px-3 py-2 text-slate-700">
                            @if(!empty($p->supplier?->id))
                                <a href="{{ route('masters.customers.show', $p->supplier->id) }}" class="text-indigo-600 hover:underline">{{ $p->supplier->name }}</a>
                            @else
                                {{ $p->supplier?->name ?? '—' }}
                            @endif
                        </td>
                        <td class="px-3 py-2 text-right font-medium text-slate-900">₹{{ dms_format_total($p->grand_total) }}</td>
                        <td class="px-3 py-2">
                            <x-ui.badge :variant="in_array($p->status, ['posted', 'paid', 'received', 'approved']) ? 'emerald' : ($p->status === 'cancelled' ? 'rose' : 'amber')">
                                {{ ucfirst((string) $p->status) }}
                            </x-ui.badge>
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="6" class="px-3 py-8 text-center text-slate-500" data-report-empty>
                            <x-ui.empty-state title="No purchases found" description="Try adjusting your search or date filters." />
                        </td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>

    <div class="mt-4">{{ $purchases->links() }}</div>
</x-ui.card>
@endsection
