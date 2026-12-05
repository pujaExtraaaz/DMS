@extends('layouts.dms')
@section('title', 'Stock Register')

@section('content')
<div id="listing-container" data-dynamic-container class="space-y-2" x-data="stockRegisterPage()">
    <x-ui.page-header title="Stock Register">
        <x-slot name="actions">
            <x-ui.export-menu />
            <x-ui.button variant="secondary" :href="route('inventory.stock.index')">View Current Stock</x-ui.button>
            <x-ui.button variant="secondary" :href="route('reports.stock-ledger')">View Stock Ledger</x-ui.button>
        </x-slot>
    </x-ui.page-header>

    <x-ui.card class="!p-3">
        @php
            $registerFiltersActive = request()->anyFilled(['search', 'product_id', 'warehouse_id', 'stock_status', 'expected_delivery_date']);
            $registerFilterControlClass = 'box-border h-9 w-full rounded-lg border border-slate-300 bg-white px-2.5 text-xs text-slate-700 shadow-xs focus:border-indigo-500 focus:outline-none focus:ring-1 focus:ring-indigo-500';
        @endphp
        <form method="GET" action="{{ route('inventory.stock-register.index') }}"
              class="rounded-xl border border-slate-200/70 bg-slate-50/50 p-3.5"
              x-data="{ filtersExpanded: {{ $registerFiltersActive ? 'true' : 'false' }} }">

            <div class="flex flex-col gap-3 lg:flex-row lg:items-center">
                <div class="relative min-w-0 flex-1"
                     x-data="searchableProductSelect(@js($products), '{{ $filters['product_id'] ?? '' }}', @js($productSearchUrl ?? route('inventory.transfers.search-products')))"
                     @click.outside="closeDropdown()">
                    <input type="hidden" name="product_id" :value="selectedId" data-dynamic-filter>
                    <div class="pointer-events-none absolute inset-y-0 left-0 z-10 flex items-center pl-3 text-slate-400">
                        <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z" /></svg>
                    </div>
                    <div class="relative">
                        <input type="text"
                               x-model="searchQuery"
                               data-dynamic-search
                               name="search"
                               @focus="openDropdown()"
                               @input="openDropdown()"
                               placeholder="Product / Part No / SKU..."
                               class="w-full rounded-xl border border-slate-300 bg-white py-2 pl-9 pr-10 text-xs text-slate-800 placeholder-slate-400 shadow-xs focus:border-indigo-500 focus:ring-2 focus:ring-indigo-500/20">
                        <button type="button" x-show="selectedId" @click="clearSelection()"
                                class="absolute inset-y-0 right-0 flex items-center pr-3 text-slate-400 hover:text-slate-600 font-bold">&times;</button>
                    </div>
                    <div x-show="isOpen && filteredProducts.length > 0"
                         x-transition
                         class="absolute z-50 left-0 right-0 mt-1 max-h-60 overflow-y-auto bg-white rounded-lg shadow-xl border border-slate-200 divide-y divide-slate-100"
                         style="display: none;">
                        <template x-for="prod in filteredProducts" :key="prod.id">
                            <div @click="selectProduct(prod)"
                                 class="p-2 hover:bg-indigo-50 cursor-pointer text-xs flex items-center justify-between">
                                <span class="font-medium text-slate-800" x-text="prod.name"></span>
                                <span class="font-mono text-[11px] text-slate-500" x-text="prod.sku"></span>
                            </div>
                        </template>
                    </div>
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
                    @if($registerFiltersActive)
                        <a href="{{ route('inventory.stock-register.index') }}" data-reset-filters
                           class="inline-flex min-h-[38px] items-center justify-center gap-1.5 rounded-xl border border-slate-300 bg-white px-3.5 py-2 text-xs font-semibold text-slate-900 shadow-xs transition hover:bg-slate-50 hover:border-slate-400 whitespace-nowrap"
                           title="Reset all filters">
                            <svg class="h-3.5 w-3.5 shrink-0 text-slate-700" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12" /></svg>
                            <span>Reset</span>
                        </a>
                    @endif
                </div>
            </div>

            <div x-show="filtersExpanded" x-cloak class="mt-3 grid grid-cols-2 gap-2.5 border-t border-slate-200/60 pt-3 sm:grid-cols-3 lg:grid-cols-3">
                <div class="min-w-0">
                    <label class="mb-1 block text-[11px] font-semibold text-slate-600">Warehouse</label>
                    <select name="warehouse_id" data-dynamic-filter class="{{ $registerFilterControlClass }}">
                        <option value="">All Warehouses</option>
                        @foreach($warehouses as $w)
                            <option value="{{ $w->id }}" @selected(($filters['warehouse_id'] ?? '') == $w->id)>{{ $w->name }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="min-w-0">
                    <label class="mb-1 block text-[11px] font-semibold text-slate-600">Stock Status</label>
                    <select name="stock_status" data-dynamic-filter class="{{ $registerFilterControlClass }}">
                        <option value="">All</option>
                        <option value="available" @selected(($filters['stock_status'] ?? '') == 'available')>Physical Available</option>
                        <option value="in_transit" @selected(($filters['stock_status'] ?? '') == 'in_transit')>In-Transit Only</option>
                        <option value="both" @selected(($filters['stock_status'] ?? '') == 'both')>Both</option>
                        <option value="low_stock" @selected(($filters['stock_status'] ?? '') == 'low_stock')>Low Stock</option>
                    </select>
                </div>
                <div class="min-w-0">
                    <label class="mb-1 block text-[11px] font-semibold text-slate-600">Expected Delivery</label>
                    <input type="date" name="expected_delivery_date"
                           value="{{ $filters['expected_delivery_date'] ?? '' }}" data-dynamic-filter
                           class="{{ $registerFilterControlClass }}">
                </div>
            </div>
        </form>
    </x-ui.card>

    <div class="flex flex-wrap items-center justify-between gap-3 text-[11px] text-slate-600 px-0.5">
        <div class="flex flex-wrap items-center gap-3">
            <span class="inline-flex items-center gap-1.5"><span class="w-2 h-2 rounded-full bg-emerald-500"></span> Physical = On-hand</span>
            <span class="inline-flex items-center gap-1.5"><span class="w-2 h-2 rounded-full bg-indigo-500"></span> In-Transit = Incoming PO/PI</span>
            <span class="inline-flex items-center gap-1.5"><span class="w-2 h-2 rounded-full bg-sky-500"></span> Total = Physical + In-Transit</span>
        </div>
        <div x-show="selectedCount > 0" x-cloak
             class="inline-flex items-center gap-2 rounded-lg border border-indigo-200 bg-indigo-50 px-3 py-1.5">
            <span class="text-xs font-semibold text-indigo-800" x-text="selectedCount + ' selected'"></span>
            <button type="button"
                    @click="openReceiveConfirm()"
                    class="inline-flex items-center rounded-md bg-emerald-600 px-2.5 py-1 text-xs font-semibold text-white hover:bg-emerald-700 shadow-sm">
                Mark as Received
            </button>
            <button type="button" @click="clearSelection()" class="text-xs font-medium text-slate-500 hover:text-slate-700">Clear</button>
        </div>
    </div>

    {{-- Stock Register Table --}}
    <x-ui.card padding="false">
        <div class="overflow-x-auto">
            <table class="w-full text-left text-xs border-collapse">
                <thead class="bg-slate-50 text-slate-600 tracking-wider border-b">
                    <tr>
                        <th class="px-3 py-2 w-10 text-center">
                            <input type="checkbox"
                                   class="rounded border-slate-300 text-indigo-600 focus:ring-indigo-500"
                                   title="Select all in-transit rows"
                                   :checked="allSelectableSelected"
                                   x-effect="$el.indeterminate = selectedCount > 0 && !allSelectableSelected"
                                   @change="toggleSelectAll($event.target.checked)"
                                   :disabled="selectableKeys.length === 0">
                        </th>
                        <x-ui.sortable-th column="product" label="Product Name" :current-sort="$sort ?? request('sort', 'product')" :current-direction="$direction ?? request('direction', 'asc')" />
                        <x-ui.sortable-th column="sku" label="Part Number / SKU" :current-sort="$sort ?? request('sort', 'product')" :current-direction="$direction ?? request('direction', 'asc')" />
                        <x-ui.sortable-th column="warehouse" label="Warehouse" :current-sort="$sort ?? request('sort', 'product')" :current-direction="$direction ?? request('direction', 'asc')" />
                        <x-ui.sortable-th
                            column="physical_stock"
                            label="Physical Available Stock"
                            tooltip="Physical Available Stock — Available immediately for dispatch"
                            :current-sort="$sort ?? request('sort', 'product')"
                            :current-direction="$direction ?? request('direction', 'asc')"
                            align="right"
                        />
                        <x-ui.sortable-th
                            column="in_transit"
                            label="In-Transit Stock"
                            tooltip="In-Transit Stock — Purchased from suppliers, not yet received"
                            :current-sort="$sort ?? request('sort', 'product')"
                            :current-direction="$direction ?? request('direction', 'asc')"
                            align="right"
                        />
                        <x-ui.sortable-th
                            column="total_expected"
                            label="Total Expected Stock"
                            tooltip="Total Expected Stock — Physical Available + In-Transit"
                            :current-sort="$sort ?? request('sort', 'product')"
                            :current-direction="$direction ?? request('direction', 'asc')"
                            align="right"
                        />
                        <x-ui.sortable-th column="expected_delivery_date" label="Expected Delivery Date" :current-sort="$sort ?? request('sort', 'product')" :current-direction="$direction ?? request('direction', 'asc')" />
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100 bg-white">
                    @forelse($stockRecords as $record)
                        @php
                            $physical = (float) $record->quantity;
                            $inTransit = (float) ($record->in_transit_quantity ?? 0);
                            $totalExpected = (float) ($record->total_expected_quantity ?? ($physical + $inTransit));
                            $deliveryDateRaw = $record->expected_delivery_date;
                            $deliveryDate = $deliveryDateRaw ? \Carbon\Carbon::parse($deliveryDateRaw) : null;
                            $isOverdue = $deliveryDate && $deliveryDate->isPast() && $inTransit > 0;
                            $invoiceCount = (int) ($record->incoming_invoices_count ?? 0);
                            $rowKey = $record->product_id.':'.$record->warehouse_id;
                        @endphp
                        <tr class="hover:bg-slate-50/60 transition-colors"
                            :class="isSelected('{{ $rowKey }}') ? 'bg-indigo-50/40' : ''">
                            <td class="p-3 text-center">
                                @if($inTransit > 0)
                                    <input type="checkbox"
                                           class="rounded border-slate-300 text-indigo-600 focus:ring-indigo-500"
                                           value="{{ $rowKey }}"
                                           :checked="isSelected('{{ $rowKey }}')"
                                           @change="toggleRow('{{ $rowKey }}', {{ (int) $record->product_id }}, {{ (int) $record->warehouse_id }}, $event.target.checked)">
                                @else
                                    <input type="checkbox" disabled class="rounded border-slate-200 text-slate-300 opacity-40 cursor-not-allowed">
                                @endif
                            </td>
                            <td class="p-3 font-semibold text-slate-900">
                                <div class="flex items-center gap-2">
                                    <a href="{{ route('masters.products.show', $record->product_id) }}" class="hover:text-indigo-600 hover:underline">
                                        {{ $record->product?->name ?? '—' }}
                                    </a>
                                    @if($record->product?->brand)
                                        <span class="text-[10px] text-slate-400 font-normal">({{ $record->product->brand->name }})</span>
                                    @endif
                                </div>
                            </td>
                            <td class="p-3 font-mono text-slate-600">
                                <div>{{ $record->product?->sku ?? '—' }}</div>
                                @if($record->product?->serial_no)
                                    <div class="text-[11px] text-slate-400">SN: {{ $record->product->serial_no }}</div>
                                @endif
                            </td>
                            <td class="p-3 text-slate-700">
                                <span class="inline-flex items-center gap-1 font-medium">
                                    <svg class="w-3.5 h-3.5 text-slate-400" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 21V5a2 2 0 00-2-2H7a2 2 0 00-2 2v16m14 0h2m-2 0h-5m-9 0H3m2 0h5M9 7h1m-1 4h1m4-4h1m-1 4h1m-5 10v-5a1 1 0 011-1h2a1 1 0 011 1v5m-4 0h4"/></svg>
                                    {{ $record->warehouse?->name ?? '—' }}
                                </span>
                            </td>
                            <td class="p-3 text-right font-mono font-semibold text-slate-900">
                                @if($physical > 0)
                                    <span class="text-emerald-700 font-bold">{{ number_format($physical, 2) }}</span>
                                @else
                                    <span class="text-slate-400">0.00</span>
                                @endif
                                <span class="text-[10px] text-slate-400 font-normal ml-0.5">{{ $record->uom?->code ?? '' }}</span>
                            </td>
                            <td class="p-3 text-right font-mono">
                                @if($inTransit > 0)
                                    <button type="button"
                                            @click="openInTransitModal({{ $record->product_id }}, {{ $record->warehouse_id }}, '{{ addslashes($record->product?->name ?? '') }}', '{{ addslashes($record->warehouse?->name ?? '') }}')"
                                            class="inline-flex items-center gap-1.5 px-2 py-0.5 rounded-lg bg-indigo-50 border border-indigo-200 text-indigo-700 font-bold hover:bg-indigo-100 hover:border-indigo-300 transition text-xs group"
                                            title="Click to view {{ $invoiceCount }} incoming Purchase Invoice(s)">
                                        <span>{{ number_format($inTransit, 2) }}</span>
                                        <svg class="w-3 h-3 text-indigo-400 group-hover:text-indigo-600 transition" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 16h-1v-4h-1m1-4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
                                    </button>
                                @else
                                    <span class="text-slate-300">0.00</span>
                                @endif
                            </td>
                            <td class="p-3 text-right font-mono font-bold text-slate-800">
                                @if($totalExpected > 0)
                                    <span class="text-indigo-900 font-bold">{{ number_format($totalExpected, 2) }}</span>
                                @else
                                    <span class="text-slate-400">0.00</span>
                                @endif
                            </td>
                            <td class="p-3 whitespace-nowrap">
                                @if($inTransit > 0 && $deliveryDate)
                                    <div class="flex items-center gap-1.5">
                                        <span class="font-medium text-slate-800 {{ $isOverdue ? 'text-rose-600 font-semibold' : '' }}">
                                            {{ $deliveryDate->format('d M Y') }}
                                        </span>
                                        @if($isOverdue)
                                            <span class="px-1.5 py-0.5 text-[9px] font-bold rounded bg-rose-50 text-rose-700 border border-rose-200 uppercase">Overdue</span>
                                        @endif
                                        @if($invoiceCount > 1)
                                            <span class="px-1.5 py-0.2 rounded text-[10px] font-semibold bg-slate-100 text-slate-600 border border-slate-200" title="{{ $invoiceCount }} incoming shipments">
                                                +{{ $invoiceCount - 1 }} more
                                            </span>
                                        @endif
                                    </div>
                                @elseif($inTransit > 0)
                                    <span class="text-slate-400 italic text-[11px]">Date not specified</span>
                                @else
                                    <span class="text-slate-300">—</span>
                                @endif
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="8" class="p-8 text-center text-slate-400">
                                <div class="py-6">
                                    <svg class="mx-auto h-10 w-10 text-slate-300 mb-2" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M20 7l-8-4-8 4m16 0l-8 4m8-4v10l-8 4m0-10L4 7m8 4v10M4 7v10l8 4"/></svg>
                                    <p class="font-medium text-slate-600">No stock records found</p>
                                    <p class="text-xs text-slate-400 mt-1">Try modifying your warehouse, product, or stock status filters.</p>
                                </div>
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        @if($stockRecords->hasPages())
            <div class="p-4 border-t border-slate-200">
                {{ $stockRecords->links() }}
            </div>
        @endif
    </x-ui.card>

    {{-- Confirm receive dialog --}}
    <div x-show="receiveConfirmOpen"
         x-cloak
         class="fixed inset-0 z-[60] overflow-y-auto"
         role="dialog"
         aria-modal="true"
         @keydown.escape.window="receiveConfirmOpen = false">
        <div class="flex items-center justify-center min-h-screen px-4">
            <div class="fixed inset-0 bg-slate-900/60" @click="receiveConfirmOpen = false"></div>
            <div class="relative w-full max-w-md rounded-2xl bg-white p-6 shadow-xl" @click.stop>
                <h3 class="text-base font-bold text-slate-800">Mark In-Transit as Received</h3>
                <p class="mt-1 text-xs text-slate-500">
                    Selected rows will move remaining in-transit quantity into physical stock.
                </p>
                <div class="mt-4">
                    <label class="block text-sm font-medium text-gray-700 mb-1">
                        Receipt Date <span class="text-red-500">*</span>
                    </label>
                    <input type="date" x-model="receiptDate"
                           class="block w-full rounded-lg border-gray-300 text-sm focus:border-indigo-500 focus:ring-indigo-500">
                </div>
                <div class="mt-5 flex justify-end gap-2">
                    <button type="button" @click="receiveConfirmOpen = false"
                            class="px-4 py-2 text-xs font-semibold text-slate-700 bg-white border border-slate-300 rounded-lg hover:bg-slate-50">
                        Cancel
                    </button>
                    <button type="button" @click="submitReceive()"
                            :disabled="receiving || !receiptDate"
                            class="px-4 py-2 text-xs font-semibold text-white bg-emerald-600 rounded-lg hover:bg-emerald-700 disabled:opacity-50">
                        <span x-text="receiving ? 'Receiving…' : 'Confirm Received'"></span>
                    </button>
                </div>
            </div>
        </div>
    </div>

    <form id="stock-register-receive-form" method="POST" action="{{ route('inventory.stock-register.receive-in-transit') }}" class="hidden">
        @csrf
        <input type="hidden" name="actual_material_receipt_date" :value="receiptDate">
        <template x-for="(row, index) in selectedRows" :key="row.key">
            <div>
                <input type="hidden" :name="'rows[' + index + '][product_id]'" :value="row.product_id">
                <input type="hidden" :name="'rows[' + index + '][warehouse_id]'" :value="row.warehouse_id">
            </div>
        </template>
        <template x-for="(itemId, index) in modalSelectedItemIds" :key="'item_' + itemId">
            <input type="hidden" :name="'item_ids[' + index + ']'" :value="itemId">
        </template>
    </form>

    {{-- Modal: In-Transit Incoming Purchase Invoices Breakdown --}}
    <div x-show="modalOpen"
         x-cloak
         class="fixed inset-0 z-50 overflow-y-auto"
         role="dialog"
         aria-modal="true"
         @keydown.escape.window="closeModal()">
        <div class="flex items-center justify-center min-h-screen px-4 pt-4 pb-20 text-center sm:block sm:p-0">
            <div x-show="modalOpen"
                 x-transition:enter="ease-out duration-300"
                 x-transition:enter-start="opacity-0"
                 x-transition:enter-end="opacity-100"
                 x-transition:leave="ease-in duration-200"
                 x-transition:leave-start="opacity-100"
                 x-transition:leave-end="opacity-0"
                 class="fixed inset-0 transition-opacity bg-slate-900/60 backdrop-blur-xs"
                 @click="closeModal()"></div>

            <span class="hidden sm:inline-block sm:align-middle sm:h-screen" aria-hidden="true">&#8203;</span>

            <div x-show="modalOpen"
                 x-transition:enter="ease-out duration-300"
                 x-transition:enter-start="opacity-0 translate-y-4 sm:translate-y-0 sm:scale-95"
                 x-transition:enter-end="opacity-100 translate-y-0 sm:scale-100"
                 x-transition:leave="ease-in duration-200"
                 x-transition:leave-start="opacity-100 translate-y-0 sm:scale-100"
                 x-transition:leave-end="opacity-0 translate-y-4 sm:translate-y-0 sm:scale-95"
                 class="relative inline-block w-full max-w-3xl p-6 my-8 overflow-hidden text-left align-middle transition-all transform bg-white rounded-2xl shadow-xl sm:my-8"
                 @click.stop>

                <div class="flex items-center justify-between pb-3 border-b border-slate-100">
                    <div>
                        <h3 class="text-base font-bold text-slate-800 flex items-center gap-2">
                            <span class="p-1 rounded bg-indigo-50 text-indigo-600">
                                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 16V6a1 1 0 00-1-1H4a1 1 0 00-1 1v10a1 1 0 001 1h1m8-1a1 1 0 01-1 1H9m4-1V8a1 1 0 011-1h2.586a1 1 0 01.707.293l3.414 3.414a1 1 0 01.293.707V16a1 1 0 01-1 1h-1m-6-1a1 1 0 001 1h1M5 17a2 2 0 104 0m-4 0a2 2 0 114 0m6 0a2 2 0 104 0m-4 0a2 2 0 114 0"/></svg>
                            </span>
                            <span>Incoming In-Transit Deliveries</span>
                        </h3>
                        <p class="text-xs text-slate-500 mt-1">
                            <strong class="text-slate-700" x-text="currentProductName"></strong> —
                            <span x-text="currentWarehouseName"></span>
                        </p>
                    </div>
                    <button type="button" @click="closeModal()" class="text-slate-400 hover:text-slate-600 p-1 rounded-lg hover:bg-slate-100 transition">
                        <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"/></svg>
                    </button>
                </div>

                <div x-show="loading" class="py-12 text-center text-slate-400">
                    <svg class="w-6 h-6 animate-spin mx-auto text-indigo-600 mb-2" fill="none" viewBox="0 0 24 24"><circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle><path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4zm2 5.291A7.962 7.962 0 014 12H0c0 3.042 1.135 5.824 3 7.938l3-2.647z"></path></svg>
                    <span>Loading in-transit details...</span>
                </div>

                <div x-show="!loading" class="mt-4">
                    <template x-if="invoices.length > 0">
                        <div class="space-y-3">
                            <div class="flex items-center justify-between gap-2">
                                <p class="text-xs text-slate-500">Select invoice lines to receive, or select the row on the main table to receive all.</p>
                                <button type="button"
                                        x-show="modalSelectedItemIds.length > 0"
                                        x-cloak
                                        @click="openReceiveConfirmFromModal()"
                                        class="inline-flex items-center rounded-md bg-emerald-600 px-2.5 py-1 text-xs font-semibold text-white hover:bg-emerald-700">
                                    Receive Selected (<span x-text="modalSelectedItemIds.length"></span>)
                                </button>
                            </div>
                            <div class="border border-slate-200 rounded-xl overflow-hidden">
                                <table class="w-full text-left text-xs border-collapse">
                                    <thead class="bg-slate-50 text-slate-600 border-b">
                                        <tr>
                                            <th class="p-2.5 w-10 text-center">
                                                <input type="checkbox"
                                                       class="rounded border-slate-300 text-indigo-600 focus:ring-indigo-500"
                                                       :checked="modalAllSelected"
                                                       @change="toggleModalSelectAll($event.target.checked)">
                                            </th>
                                            <th class="p-2.5">Invoice #</th>
                                            <th class="p-2.5">Supplier</th>
                                            <th class="p-2.5 text-right">Ordered</th>
                                            <th class="p-2.5 text-right">Received</th>
                                            <th class="p-2.5 text-right font-bold text-indigo-700">In Transit</th>
                                            <th class="p-2.5">Expected Delivery</th>
                                        </tr>
                                    </thead>
                                    <tbody class="divide-y divide-slate-100">
                                        <template x-for="inv in invoices" :key="inv.item_id">
                                            <tr class="hover:bg-slate-50/60">
                                                <td class="p-2.5 text-center">
                                                    <input type="checkbox"
                                                           class="rounded border-slate-300 text-indigo-600 focus:ring-indigo-500"
                                                           :checked="modalSelectedItemIds.includes(Number(inv.item_id))"
                                                           @change="toggleModalItem(Number(inv.item_id), $event.target.checked)">
                                                </td>
                                                <td class="p-2.5 font-mono">
                                                    <a :href="'{{ url('purchasing/invoices') }}/' + inv.invoice_id"
                                                       target="_blank"
                                                       class="text-indigo-600 font-semibold hover:underline flex items-center gap-1">
                                                        <span x-text="inv.invoice_no"></span>
                                                        <svg class="w-3 h-3 text-slate-400" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10 6H6a2 2 0 00-2 2v10a2 2 0 002 2h10a2 2 0 002-2v-4M14 4h6m0 0v6m0-6L10 14"/></svg>
                                                    </a>
                                                </td>
                                                <td class="p-2.5 text-slate-700 font-medium" x-text="inv.supplier_name"></td>
                                                <td class="p-2.5 text-right font-mono" x-text="Number(inv.ordered_qty).toFixed(2)"></td>
                                                <td class="p-2.5 text-right font-mono text-emerald-700" x-text="Number(inv.received_qty).toFixed(2)"></td>
                                                <td class="p-2.5 text-right font-mono font-bold text-indigo-700 bg-indigo-50/30" x-text="Number(inv.in_transit_qty).toFixed(2)"></td>
                                                <td class="p-2.5 whitespace-nowrap">
                                                    <div class="flex items-center gap-1">
                                                        <span :class="inv.is_overdue ? 'text-rose-600 font-semibold' : 'text-slate-800'" x-text="inv.expected_delivery_date"></span>
                                                        <span x-show="inv.is_overdue" class="px-1 py-0.2 rounded text-[9px] font-bold bg-rose-100 text-rose-700 uppercase" x-cloak>Overdue</span>
                                                    </div>
                                                </td>
                                            </tr>
                                        </template>
                                    </tbody>
                                    <tfoot class="bg-slate-50 border-t border-slate-200 font-semibold text-slate-800">
                                        <tr>
                                            <td colspan="5" class="p-2.5 text-right">Total In-Transit:</td>
                                            <td class="p-2.5 text-right font-mono font-bold text-indigo-700" x-text="totalInTransit.toFixed(2)"></td>
                                            <td></td>
                                        </tr>
                                    </tfoot>
                                </table>
                            </div>
                        </div>
                    </template>

                    <template x-if="invoices.length === 0">
                        <div class="py-8 text-center text-slate-400 italic">
                            No pending in-transit purchase invoices found for this item.
                        </div>
                    </template>
                </div>

                <div class="mt-5 flex justify-end gap-2">
                    <button type="button" @click="closeModal()" class="px-4 py-2 text-xs font-semibold text-slate-700 bg-white border border-slate-300 rounded-lg hover:bg-slate-50 transition">
                        Close
                    </button>
                </div>
            </div>
        </div>
    </div>
</div>

@php
    $selectableRows = collect($stockRecords->items())
        ->filter(fn ($r) => (float) ($r->in_transit_quantity ?? 0) > 0)
        ->map(fn ($r) => [
            'key' => $r->product_id.':'.$r->warehouse_id,
            'product_id' => (int) $r->product_id,
            'warehouse_id' => (int) $r->warehouse_id,
        ])
        ->values()
        ->all();
@endphp

<script>
function stockRegisterPage() {
    return {
        modalOpen: false,
        loading: false,
        currentProductName: '',
        currentWarehouseName: '',
        currentProductId: null,
        currentWarehouseId: null,
        invoices: [],
        totalInTransit: 0,
        selectableKeys: @js(collect($selectableRows)->pluck('key')->values()->all()),
        selectableMap: @js(collect($selectableRows)->keyBy('key')->all()),
        selected: {},
        receiveConfirmOpen: false,
        receiptDate: @js(now()->toDateString()),
        receiving: false,
        modalSelectedItemIds: [],

        get selectedRows() {
            return Object.values(this.selected);
        },
        get selectedCount() {
            return this.selectedRows.length;
        },
        get allSelectableSelected() {
            return this.selectableKeys.length > 0
                && this.selectableKeys.every((key) => !!this.selected[key]);
        },
        get modalAllSelected() {
            return this.invoices.length > 0
                && this.invoices.every((inv) => this.modalSelectedItemIds.includes(Number(inv.item_id)));
        },

        isSelected(key) {
            return !!this.selected[key];
        },

        toggleRow(key, productId, warehouseId, checked) {
            if (checked) {
                this.selected[key] = { key, product_id: productId, warehouse_id: warehouseId };
            } else {
                delete this.selected[key];
            }
            this.selected = { ...this.selected };
            this.modalSelectedItemIds = [];
        },

        toggleSelectAll(checked) {
            if (!checked) {
                this.selected = {};
                this.modalSelectedItemIds = [];
                return;
            }
            const next = {};
            this.selectableKeys.forEach((key) => {
                const row = this.selectableMap[key];
                if (row) next[key] = { ...row };
            });
            this.selected = next;
            this.modalSelectedItemIds = [];
        },

        clearSelection() {
            this.selected = {};
            this.modalSelectedItemIds = [];
        },

        openReceiveConfirm() {
            if (this.selectedCount === 0) return;
            this.modalSelectedItemIds = [];
            this.receiveConfirmOpen = true;
        },

        openReceiveConfirmFromModal() {
            if (!this.currentProductId || !this.currentWarehouseId || this.modalSelectedItemIds.length === 0) return;
            const key = `${this.currentProductId}:${this.currentWarehouseId}`;
            this.selected = {
                [key]: {
                    key,
                    product_id: this.currentProductId,
                    warehouse_id: this.currentWarehouseId,
                },
            };
            this.receiveConfirmOpen = true;
        },

        submitReceive() {
            if (!this.receiptDate || this.selectedCount === 0) return;
            this.receiving = true;
            this.$nextTick(() => {
                document.getElementById('stock-register-receive-form')?.submit();
            });
        },

        async openInTransitModal(productId, warehouseId, productName, warehouseName) {
            this.modalOpen = true;
            this.loading = true;
            this.currentProductName = productName;
            this.currentWarehouseName = warehouseName;
            this.currentProductId = productId;
            this.currentWarehouseId = warehouseId;
            this.invoices = [];
            this.totalInTransit = 0;
            this.modalSelectedItemIds = [];

            try {
                const url = `{{ url('inventory/stock-register') }}/${productId}/${warehouseId}/in-transit-details`;
                const res = await fetch(url, { credentials: 'same-origin', headers: { 'Accept': 'application/json' } });
                const data = await res.json();
                if (data.success) {
                    this.invoices = data.invoices || [];
                    this.totalInTransit = data.total_in_transit || 0;
                }
            } catch (e) {
                console.error('Failed to load in-transit details', e);
            } finally {
                this.loading = false;
            }
        },

        toggleModalItem(itemId, checked) {
            if (checked) {
                if (!this.modalSelectedItemIds.includes(itemId)) {
                    this.modalSelectedItemIds = [...this.modalSelectedItemIds, itemId];
                }
            } else {
                this.modalSelectedItemIds = this.modalSelectedItemIds.filter((id) => id !== itemId);
            }
        },

        toggleModalSelectAll(checked) {
            if (!checked) {
                this.modalSelectedItemIds = [];
                return;
            }
            this.modalSelectedItemIds = this.invoices.map((inv) => Number(inv.item_id));
        },

        closeModal() {
            this.modalOpen = false;
        }
    };
}

function searchableProductSelect(products, initialId, searchUrl) {
    return {
        products: products || [],
        selectedId: initialId || '',
        searchQuery: '',
        isOpen: false,
        searchUrl: searchUrl || '',
        searchTimer: null,
        searching: false,
        init() {
            if (this.selectedId) {
                const p = this.products.find(x => String(x.id) === String(this.selectedId));
                if (p) this.searchQuery = p.name;
            }
        },
        get filteredProducts() {
            return (this.products || []).slice(0, 30);
        },
        openDropdown() { this.isOpen = true; this.queueSearch(); },
        closeDropdown() { setTimeout(() => { this.isOpen = false; }, 200); },
        queueSearch() {
            clearTimeout(this.searchTimer);
            this.searchTimer = setTimeout(() => this.fetchProducts(), 250);
        },
        async fetchProducts() {
            if (!this.searchUrl) return;
            const q = (this.searchQuery || '').trim();
            this.searching = true;
            try {
                const url = new URL(this.searchUrl, window.location.origin);
                if (q) url.searchParams.set('q', q);
                const res = await fetch(url.toString(), {
                    headers: { 'Accept': 'application/json', 'X-Requested-With': 'XMLHttpRequest' },
                });
                if (!res.ok) return;
                const json = await res.json();
                const rows = Array.isArray(json.data) ? json.data : (Array.isArray(json) ? json : []);
                this.products = rows.map(p => ({
                    id: p.id,
                    name: p.name || p.label || '',
                    sku: p.sku || p.code || '',
                }));
            } catch (e) {
                console.error('Product search failed', e);
            } finally {
                this.searching = false;
            }
        },
        selectProduct(prod) {
            this.selectedId = prod.id;
            this.searchQuery = prod.name;
            this.isOpen = false;
            this.products = [prod];
        },
        clearSelection() {
            this.selectedId = '';
            this.searchQuery = '';
            this.products = [];
        }
    };
}
</script>
@endsection
