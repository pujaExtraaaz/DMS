@extends('layouts.dms')
@section('title', 'Proforma Invoices')
@section('content')
<x-ui.page-header title="Proforma Invoices">
    <x-slot name="actions">
        <x-ui.button variant="primary" :href="route('proforma-invoices.create')">+ New Proforma Invoice</x-ui.button>
    </x-slot>
</x-ui.page-header>

<x-ui.card>
    <x-ui.table-toolbar
        :search="$search ?? request('search')"
        search-placeholder="Search Proforma No, Customer, Reference..."
        :reset-url="route('proforma-invoices.index')"
    >
        <x-slot name="filters">
            <div class="min-w-0">
                <label class="mb-1 block text-[11px] font-semibold text-slate-600">Status</label>
                <select
                    name="status"
                    data-dynamic-filter
                    data-no-search
                    class="box-border h-9 w-full rounded-lg border border-slate-300 bg-white px-2.5 text-xs text-slate-700 shadow-xs focus:border-indigo-500 focus:outline-none focus:ring-1 focus:ring-indigo-500"
                >
                    <option value="">All Statuses</option>
                    <option value="draft" @selected(request('status') === 'draft')>Draft</option>
                    <option value="issued" @selected(request('status') === 'issued')>Issued</option>
                    <option value="converted" @selected(request('status') === 'converted')>Converted</option>
                    <option value="cancelled" @selected(request('status') === 'cancelled')>Cancelled</option>
                </select>
            </div>

            <div class="min-w-0">
                <label class="mb-1 block text-[11px] font-semibold text-slate-600">From</label>
                <input
                    type="date"
                    name="date_from"
                    value="{{ request('date_from') }}"
                    data-dynamic-filter
                    title="From Date"
                    class="box-border h-9 w-full rounded-lg border border-slate-300 bg-white px-2.5 text-xs text-slate-700 shadow-xs focus:border-indigo-500 focus:outline-none focus:ring-1 focus:ring-indigo-500"
                />
            </div>
            <div class="min-w-0">
                <label class="mb-1 block text-[11px] font-semibold text-slate-600">To</label>
                <input
                    type="date"
                    name="date_to"
                    value="{{ request('date_to') }}"
                    data-dynamic-filter
                    title="To Date"
                    class="box-border h-9 w-full rounded-lg border border-slate-300 bg-white px-2.5 text-xs text-slate-700 shadow-xs focus:border-indigo-500 focus:outline-none focus:ring-1 focus:ring-indigo-500"
                />
            </div>
        </x-slot>
    </x-ui.table-toolbar>

    <div class="overflow-x-auto">
        <table class="min-w-full text-sm divide-y divide-slate-200">
            <thead class="bg-slate-50">
                <tr>
                    <x-ui.sortable-th column="proforma_no" :current-sort="$sort ?? request('sort', 'invoice_date')" :current-direction="$direction ?? request('direction', 'desc')">
                        Proforma No
                    </x-ui.sortable-th>
                    <x-ui.sortable-th column="invoice_date" :current-sort="$sort ?? request('sort', 'invoice_date')" :current-direction="$direction ?? request('direction', 'desc')" default-direction="desc">
                        Date
                    </x-ui.sortable-th>
                    <th class="px-3 py-2 text-left text-xs font-semibold text-slate-500">Customer</th>
                    <th class="px-3 py-2 text-left text-xs font-semibold text-slate-500">Tax Type</th>
                    <x-ui.sortable-th column="status" :current-sort="$sort ?? request('sort', 'invoice_date')" :current-direction="$direction ?? request('direction', 'desc')">
                        Status
                    </x-ui.sortable-th>
                    <x-ui.sortable-th column="grand_total" :current-sort="$sort ?? request('sort', 'invoice_date')" :current-direction="$direction ?? request('direction', 'desc')" default-direction="desc" align="right">
                        Grand Total
                    </x-ui.sortable-th>
                    <th class="px-3 py-2 text-right text-xs font-semibold text-slate-500">Actions</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-slate-100 bg-white">
                @forelse($items as $item)
                    <tr class="hover:bg-slate-50/75 transition-colors">
                        <td class="px-3 py-2 font-mono text-xs font-semibold text-slate-900">
                            <a href="{{ route('proforma-invoices.show', $item) }}" class="text-indigo-600 hover:underline">{{ $item->proforma_no }}</a>
                        </td>
                        <td class="px-3 py-2 text-slate-600 whitespace-nowrap">{{ $item->invoice_date?->format('d M Y') }}</td>
                        <td class="px-3 py-2 text-slate-900">{{ $item->customer?->name ?? '—' }}</td>
                        <td class="px-3 py-2 text-xs text-slate-600">{{ $item->tax_type === 'inter' ? 'Inter-State (IGST)' : 'Intra-State (CGST+SGST)' }}</td>
                        <td class="px-3 py-2">
                            @php
                                $badgeClass = match($item->status) {
                                    'issued' => 'bg-indigo-100 text-indigo-800',
                                    'converted' => 'bg-emerald-100 text-emerald-800',
                                    'cancelled' => 'bg-rose-100 text-rose-800',
                                    default => 'bg-slate-100 text-slate-800',
                                };
                            @endphp
                            <span class="inline-flex items-center rounded-full px-2.5 py-0.5 text-xs font-medium {{ $badgeClass }}">
                                {{ ucfirst($item->status) }}
                            </span>
                        </td>
                        <td class="px-3 py-2 text-right font-medium text-slate-900 whitespace-nowrap">₹{{ number_format((float) $item->grand_total, 2) }}</td>
                        <td class="px-3 py-2 text-right whitespace-nowrap">
                            <div class="flex items-center justify-end gap-1.5">
                                <x-ui.button size="sm" variant="secondary" :href="route('proforma-invoices.show', $item)">View</x-ui.button>
                                <x-ui.button size="sm" variant="ghost" :href="route('proforma-invoices.preview', $item)" target="_blank">Print</x-ui.button>
                                @if($item->canEdit())
                                    <x-ui.button size="sm" variant="ghost" :href="route('proforma-invoices.edit', $item)">Edit</x-ui.button>
                                @endif
                            </div>
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="7" class="p-0">
                            <x-ui.empty-state
                                title="No proforma invoices found"
                                description="Create a new Proforma Invoice to get started."
                                class="border-0 rounded-none py-10"
                            >
                                <x-slot name="action">
                                    <x-ui.button variant="primary" :href="route('proforma-invoices.create')">+ New Proforma Invoice</x-ui.button>
                                </x-slot>
                            </x-ui.empty-state>
                        </td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>

    @if($items->hasPages())
        <div class="mt-4">{{ $items->links() }}</div>
    @endif
</x-ui.card>
@endsection
