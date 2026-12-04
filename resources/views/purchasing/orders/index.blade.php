@extends('layouts.dms')
@section('title', 'Purchase Orders')
@section('content')
<div id="listing-container" data-dynamic-container x-data="purchaseOrderIndex()">
    <x-ui.page-header title="Purchase Orders">
        <x-slot name="actions">
            <x-ui.button variant="primary" :href="route('purchasing.orders.create')">+ New PO</x-ui.button>
        </x-slot>
    </x-ui.page-header>

    <x-ui.card>
        <x-ui.table-toolbar
            :search="$search ?? request('search')"
            search-placeholder="Search PO no, supplier, notes..."
            :reset-url="route('purchasing.orders.index')"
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
                        @foreach(['draft','pending_approval','approved','partially_received','closed','cancelled'] as $st)
                            <option value="{{ $st }}" @selected(request('status') === $st)>{{ str_replace('_', ' ', ucfirst($st)) }}</option>
                        @endforeach
                    </select>
                </div>

                <div class="min-w-0">
                    <label class="mb-1 block text-[11px] font-semibold text-slate-600">Supplier</label>
                    <select
                        name="supplier_id"
                        data-dynamic-filter
                        class="box-border h-9 w-full rounded-lg border border-slate-300 bg-white px-2.5 text-xs text-slate-700 shadow-xs focus:border-indigo-500 focus:outline-none focus:ring-1 focus:ring-indigo-500"
                    >
                        <option value="">All Suppliers</option>
                        @foreach($suppliers ?? [] as $s)
                            <option value="{{ $s->id }}" @selected(request('supplier_id') == $s->id)>{{ $s->name }}</option>
                        @endforeach
                    </select>
                </div>

                <div class="min-w-0">
                    <label class="mb-1 block text-[11px] font-semibold text-slate-600">Brand</label>
                    <select
                        name="brand_id"
                        data-dynamic-filter
                        title="Filter POs that include products of this brand"
                        class="box-border h-9 w-full rounded-lg border border-slate-300 bg-white px-2.5 text-xs text-slate-700 shadow-xs focus:border-indigo-500 focus:outline-none focus:ring-1 focus:ring-indigo-500"
                    >
                        <option value="">All Brands</option>
                        @foreach($brands ?? [] as $b)
                            <option value="{{ $b->id }}" @selected((string) request('brand_id') === (string) $b->id)>{{ $b->name }}</option>
                        @endforeach
                    </select>
                </div>

                <div class="min-w-0">
                    <label class="mb-1 block text-[11px] font-semibold text-slate-600">Warehouse</label>
                    <select
                        name="warehouse_id"
                        data-dynamic-filter
                        class="box-border h-9 w-full rounded-lg border border-slate-300 bg-white px-2.5 text-xs text-slate-700 shadow-xs focus:border-indigo-500 focus:outline-none focus:ring-1 focus:ring-indigo-500"
                    >
                        <option value="">All Warehouses</option>
                        @foreach($warehouses ?? [] as $w)
                            <option value="{{ $w->id }}" @selected(request('warehouse_id') == $w->id)>{{ $w->name }}</option>
                        @endforeach
                    </select>
                </div>

                <div class="min-w-0">
                    <label class="mb-1 block text-[11px] font-semibold text-slate-600">Delivery</label>
                    <select
                        name="pending_delivery"
                        data-dynamic-filter
                        data-no-search
                        title="Show only POs with qty still pending receipt"
                        class="box-border h-9 w-full rounded-lg border border-slate-300 bg-white px-2.5 text-xs text-slate-700 shadow-xs focus:border-indigo-500 focus:outline-none focus:ring-1 focus:ring-indigo-500"
                    >
                        <option value="">All</option>
                        <option value="1" @selected(!empty($pendingDelivery) || request('pending_delivery') === '1')>Pending delivery</option>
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
            <x-slot name="actions">
                <div class="flex items-center gap-2">
                    <span class="text-xs text-slate-500" x-show="selectedIds.length > 0" x-cloak>
                        <span x-text="selectedIds.length"></span> selected
                    </span>
                    <div class="relative inline-block text-left" x-data="{ open: false }">
                        <button
                            type="button"
                            @click="open = !open"
                            class="inline-flex items-center gap-1.5 rounded-lg border border-slate-300 bg-white px-3 py-1.5 text-xs font-medium text-slate-700 shadow-sm hover:bg-slate-50 focus:outline-none"
                        >
                            <svg class="h-3.5 w-3.5 text-slate-500" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 16v1a3 3 0 003 3h10a3 3 0 003-3v-1m-4-4l-4 4m0 0l-4-4m4 4V4"/></svg>
                            <span x-text="selectedIds.length ? 'Export Selected' : 'Export'"></span>
                            <svg class="h-3 w-3 text-slate-400" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7"/></svg>
                        </button>
                        <div
                            x-show="open"
                            x-cloak
                            @click.away="open = false"
                            class="absolute right-0 z-20 mt-1 w-44 origin-top-right rounded-md bg-white py-1 shadow-lg ring-1 ring-black ring-opacity-5 focus:outline-none"
                        >
                            <button type="button" @click="exportSelected('xlsx'); open = false" class="w-full text-left px-3 py-1.5 text-xs text-slate-700 hover:bg-slate-100">
                                Excel (.xlsx)
                            </button>
                            <button type="button" @click="exportSelected('csv'); open = false" class="w-full text-left px-3 py-1.5 text-xs text-slate-700 hover:bg-slate-100">
                                CSV
                            </button>
                            <button type="button" @click="exportSelected('pdf'); open = false" class="w-full text-left px-3 py-1.5 text-xs text-slate-700 hover:bg-slate-100">
                                PDF
                            </button>
                        </div>
                    </div>
                </div>
            </x-slot>
        </x-ui.table-toolbar>

        <div class="overflow-x-auto">
            <table class="min-w-full divide-y divide-slate-200 text-sm">
                <thead class="bg-slate-50">
                    <tr>
                        <th class="px-3 py-3 text-left">
                            <input type="checkbox"
                                   class="rounded border-slate-300 text-indigo-600 focus:ring-indigo-500"
                                   @click="toggleSelectAll($event.target.checked)"
                                   :checked="pageIds.length > 0 && pageIds.every(id => selectedIds.includes(id))"
                                   title="Select all on this page">
                        </th>
                        <x-ui.sortable-th column="po_no" :current-sort="$sort ?? request('sort', 'po_date')" :current-direction="$direction ?? request('direction', 'desc')">
                            PO No
                        </x-ui.sortable-th>
                        <x-ui.sortable-th column="po_date" :current-sort="$sort ?? request('sort', 'po_date')" :current-direction="$direction ?? request('direction', 'desc')" default-direction="desc">
                            Date
                        </x-ui.sortable-th>
                        <x-ui.sortable-th column="supplier" :current-sort="$sort ?? request('sort', 'po_date')" :current-direction="$direction ?? request('direction', 'desc')">
                            Supplier
                        </x-ui.sortable-th>
                        <th class="px-4 py-3 text-left text-xs font-semibold tracking-wider text-slate-500">Brand(s)</th>
                        <x-ui.sortable-th column="status" :current-sort="$sort ?? request('sort', 'po_date')" :current-direction="$direction ?? request('direction', 'desc')">
                            Status
                        </x-ui.sortable-th>
                        <th class="px-4 py-3 text-right text-xs font-semibold tracking-wider text-slate-500" title="Ordered qty still pending receipt">Pending Qty</th>
                        <x-ui.sortable-th column="grand_total" :current-sort="$sort ?? request('sort', 'po_date')" :current-direction="$direction ?? request('direction', 'desc')" default-direction="desc" align="right">
                            Total
                        </x-ui.sortable-th>
                        <th class="px-4 py-3 text-right text-xs font-semibold tracking-wider text-slate-500">Actions</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100 bg-white">
                    @forelse($orders as $order)
                        @php
                            $brandNames = $order->items
                                ->map(fn ($it) => $it->product?->brand?->name)
                                ->filter()
                                ->unique()
                                ->values();
                            if (!empty($brandId)) {
                                $brandNames = $brandNames->filter(fn ($name) => $order->items->contains(
                                    fn ($it) => (int) ($it->product?->brand_id) === (int) $brandId && $it->product?->brand?->name === $name
                                ))->values();
                            }
                            $orderedQty = (float) ($order->filtered_ordered_qty ?? $order->items->sum('quantity'));
                            $receivedQty = (float) ($order->filtered_received_qty ?? $order->items->sum('received_qty'));
                            $pendingQty = max(0, $orderedQty - $receivedQty);
                        @endphp
                        <tr class="hover:bg-slate-50/75 transition-colors" data-po-id="{{ $order->id }}">
                            <td class="px-3 py-3">
                                <input type="checkbox"
                                       class="po-row-check rounded border-slate-300 text-indigo-600 focus:ring-indigo-500"
                                       value="{{ $order->id }}"
                                       :checked="selectedIds.includes({{ (int) $order->id }})"
                                       @change="toggleRow({{ (int) $order->id }}, $event.target.checked)">
                            </td>
                            <td class="px-4 py-3 font-medium text-slate-900 font-mono text-xs">{{ $order->po_no }}</td>
                            <td class="px-4 py-3 text-slate-600">{{ $order->po_date?->format('d M Y') }}</td>
                            <td class="px-4 py-3 text-slate-900 font-medium">{{ $order->supplier?->name }}</td>
                            <td class="px-4 py-3 text-slate-700">
                                @if($brandNames->isEmpty())
                                    <span class="text-slate-400">—</span>
                                @else
                                    <div class="flex flex-wrap gap-1">
                                        @foreach($brandNames->take(3) as $brandName)
                                            <span class="inline-flex items-center rounded-full bg-indigo-50 px-2 py-0.5 text-[11px] font-medium text-indigo-700">{{ $brandName }}</span>
                                        @endforeach
                                        @if($brandNames->count() > 3)
                                            <span class="text-[11px] text-slate-500">+{{ $brandNames->count() - 3 }}</span>
                                        @endif
                                    </div>
                                @endif
                            </td>
                            <td class="px-4 py-3">
                                <span class="inline-flex items-center rounded-full px-2.5 py-0.5 text-xs font-medium bg-slate-100 text-slate-800">
                                    {{ str_replace('_', ' ', ucfirst($order->status)) }}
                                </span>
                            </td>
                            <td class="px-4 py-3 text-right font-mono text-xs {{ $pendingQty > 0 ? 'text-amber-700 font-semibold' : 'text-slate-500' }}">
                                {{ rtrim(rtrim(number_format($pendingQty, 4, '.', ''), '0'), '.') ?: '0' }}
                                <div class="text-[10px] font-normal text-slate-400">of {{ rtrim(rtrim(number_format($orderedQty, 4, '.', ''), '0'), '.') ?: '0' }}</div>
                            </td>
                            <td class="px-4 py-3 text-right text-slate-900 font-medium">₹{{ dms_format_total($order->grand_total) }}</td>
                            <td class="px-4 py-3 text-right whitespace-nowrap space-x-1">
                                <x-ui.button variant="secondary" size="sm" :href="route('purchasing.orders.preview', $order)" title="Preview Purchase Order" aria-label="Preview Purchase Order">Preview</x-ui.button>
                                <x-ui.button variant="secondary" size="sm" :href="route('purchasing.orders.show', $order)" title="View Purchase Order" aria-label="View Purchase Order">View</x-ui.button>
                                @if($order->isEditable())
                                    <x-ui.button variant="secondary" size="sm" :href="route('purchasing.orders.edit', $order)" class="!px-2.5 !py-1.5 inline-flex items-center gap-1" title="Edit Purchase Order" aria-label="Edit Purchase Order">
                                        <svg class="w-3.5 h-3.5 text-slate-600" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15.232 5.232l3.536 3.536m-2.036-5.036a2.5 2.5 0 113.536 3.536L6.5 21.036H3v-3.572L16.732 3.732z" />
                                        </svg>
                                        <span>Edit</span>
                                    </x-ui.button>
                                @else
                                    <button type="button" disabled class="inline-flex items-center gap-1 font-medium rounded-lg opacity-40 cursor-not-allowed bg-slate-100 text-slate-400 border border-slate-200 px-2.5 py-1.5 text-xs" title="Cannot edit: Purchase order is {{ str_replace('_', ' ', $order->status) }}" aria-label="Cannot edit">
                                        <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15.232 5.232l3.536 3.536m-2.036-5.036a2.5 2.5 0 113.536 3.536L6.5 21.036H3v-3.572L16.732 3.732z" />
                                        </svg>
                                        <span>Edit</span>
                                    </button>
                                @endif
                                @if($order->canBeDeleted())
                                    <form method="POST" action="{{ route('purchasing.orders.destroy', $order) }}" class="inline delete-po-form">
                                        @csrf
                                        @method('DELETE')
                                        <button type="button"
                                                @click="promptDelete('{{ $order->id }}', '{{ $order->po_no }}')"
                                                class="inline-flex items-center gap-1 font-medium rounded-lg transition focus:outline-none focus:ring-2 focus:ring-offset-2 disabled:opacity-40 disabled:cursor-not-allowed bg-red-600 text-white hover:bg-red-700 focus:ring-red-500 shadow-sm px-2.5 py-1.5 text-xs"
                                                title="Delete Purchase Order"
                                                aria-label="Delete Purchase Order"
                                                data-delete-po="{{ $order->id }}"
                                                data-po-no="{{ $order->po_no }}">
                                            <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16" />
                                            </svg>
                                            <span>Delete</span>
                                        </button>
                                    </form>
                                @else
                                    <button type="button"
                                            disabled
                                            class="inline-flex items-center gap-1 font-medium rounded-lg opacity-40 cursor-not-allowed bg-slate-100 text-slate-400 border border-slate-200 px-2.5 py-1.5 text-xs"
                                            title="{{ $order->getDeleteBlockReason() ?? 'Cannot delete purchase order' }}"
                                            aria-label="Cannot delete">
                                        <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16" />
                                        </svg>
                                        <span>Delete</span>
                                    </button>
                                @endif
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="9" class="p-0">
                                <x-ui.empty-state
                                    title="No purchase orders found"
                                    description="Try clearing search or filters to see more results."
                                    class="border-0 rounded-none py-10"
                                >
                                    <x-slot name="action">
                                        <a href="{{ route('purchasing.orders.index') }}" data-reset-filters class="inline-flex items-center rounded-lg bg-indigo-600 px-3 py-2 text-xs font-semibold text-white shadow-sm hover:bg-indigo-500">
                                            Reset Filters
                                        </a>
                                    </x-slot>
                                </x-ui.empty-state>
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        <div class="mt-4">{{ $orders->links() }}</div>
    </x-ui.card>

    <!-- Delete Confirmation Modal -->
    <div x-show="showDeleteModal"
         x-cloak
         class="fixed inset-0 z-50 overflow-y-auto"
         aria-labelledby="modal-title" role="dialog" aria-modal="true"
         @keydown.escape.window="cancelDelete()">
        <div class="flex items-end justify-center min-h-screen pt-4 px-4 pb-20 text-center sm:block sm:p-0">
            <!-- Backdrop -->
            <div x-show="showDeleteModal"
                 x-transition:enter="ease-out duration-300"
                 x-transition:enter-start="opacity-0"
                 x-transition:enter-end="opacity-100"
                 x-transition:leave="ease-in duration-200"
                 x-transition:leave-start="opacity-100"
                 x-transition:leave-end="opacity-0"
                 class="fixed inset-0 bg-slate-900/50 backdrop-blur-xs transition-opacity"
                 @click="cancelDelete()"></div>

            <span class="hidden sm:inline-block sm:align-middle sm:h-screen" aria-hidden="true">&#8203;</span>

            <!-- Dialog panel -->
            <div x-show="showDeleteModal"
                 x-transition:enter="ease-out duration-300"
                 x-transition:enter-start="opacity-0 translate-y-4 sm:translate-y-0 sm:scale-95"
                 x-transition:enter-end="opacity-100 translate-y-0 sm:scale-100"
                 x-transition:leave="ease-in duration-200"
                 x-transition:leave-start="opacity-100 translate-y-0 sm:scale-100"
                 x-transition:leave-end="opacity-0 translate-y-4 sm:translate-y-0 sm:scale-95"
                 class="inline-block align-bottom bg-white rounded-xl text-left overflow-hidden shadow-xl transform transition-all sm:my-8 sm:align-middle sm:max-w-md sm:w-full border border-slate-200">
                <div class="bg-white p-6">
                    <div class="sm:flex sm:items-start">
                        <div class="mx-auto flex-shrink-0 flex items-center justify-center h-12 w-12 rounded-full bg-red-100 sm:mx-0 sm:h-10 sm:w-10 text-red-600">
                            <svg class="h-6 w-6" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z" />
                            </svg>
                        </div>
                        <div class="mt-3 text-center sm:mt-0 sm:ml-4 sm:text-left">
                            <h3 class="text-base font-semibold leading-6 text-slate-900" id="modal-title">Delete Purchase Order</h3>
                            <div class="mt-2 space-y-1">
                                <p class="text-sm text-slate-600">
                                    Are you sure you want to delete this purchase order? This action cannot be undone.
                                </p>
                                <p class="text-xs text-slate-500 font-medium pt-1" x-show="deletingPoNo">
                                    PO Number: <span class="text-slate-800 font-bold font-mono" x-text="deletingPoNo"></span>
                                </p>
                            </div>
                        </div>
                    </div>
                </div>
                <div class="bg-slate-50 px-6 py-3.5 flex flex-row-reverse gap-2.5 border-t border-slate-100">
                    <button type="button"
                            @click="executeDelete()"
                            :disabled="isDeleting"
                            class="inline-flex items-center justify-center gap-1.5 rounded-lg bg-red-600 px-4 py-2 text-xs font-semibold text-white shadow-sm hover:bg-red-700 transition disabled:opacity-50 disabled:cursor-not-allowed">
                        <span x-show="!isDeleting">Confirm Delete</span>
                        <span x-show="isDeleting" class="inline-flex items-center gap-1.5">
                            <svg class="animate-spin h-3.5 w-3.5 text-white" fill="none" viewBox="0 0 24 24">
                                <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle>
                                <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4zm2 5.291A7.962 7.962 0 014 12H0c0 3.042 1.135 5.824 3 7.938l3-2.647z"></path>
                            </svg>
                            Deleting...
                        </span>
                    </button>
                    <button type="button"
                            @click="cancelDelete()"
                            :disabled="isDeleting"
                            class="inline-flex items-center justify-center rounded-lg border border-slate-300 bg-white px-4 py-2 text-xs font-semibold text-slate-700 shadow-sm hover:bg-slate-50 transition">
                        Cancel
                    </button>
                </div>
            </div>
        </div>
    </div>

    <!-- Notification Toast -->
    <div x-show="notification.show"
         x-cloak
         x-transition
         class="fixed bottom-4 right-4 z-50 max-w-sm rounded-lg p-4 shadow-lg text-white text-sm"
         :class="notification.type === 'success' ? 'bg-emerald-600' : 'bg-red-600'">
        <div class="flex items-center gap-2">
            <span x-text="notification.message"></span>
            <button type="button" @click="notification.show = false" class="ml-auto text-white/80 hover:text-white">&times;</button>
        </div>
    </div>
</div>

@push('scripts')
<script>
function purchaseOrderIndex() {
    return {
        showDeleteModal: false,
        deletingOrderId: null,
        deletingPoNo: '',
        isDeleting: false,
        selectedIds: [],
        pageIds: @json(($orders ?? collect())->pluck('id')->map(fn ($id) => (int) $id)->values()),
        notification: { show: false, type: 'success', message: '' },

        toggleRow(id, checked) {
            id = Number(id);
            if (checked) {
                if (!this.selectedIds.includes(id)) this.selectedIds.push(id);
            } else {
                this.selectedIds = this.selectedIds.filter((x) => x !== id);
            }
        },

        toggleSelectAll(checked) {
            if (checked) {
                this.pageIds.forEach((id) => {
                    if (!this.selectedIds.includes(id)) this.selectedIds.push(id);
                });
            } else {
                this.selectedIds = this.selectedIds.filter((id) => !this.pageIds.includes(id));
            }
        },

        exportSelected(format) {
            const url = new URL(window.location.href);
            url.searchParams.set('export', format);
            url.searchParams.delete('ids');
            url.searchParams.delete('ids[]');
            // Clear any previous ids[] params
            [...url.searchParams.keys()].filter((k) => k.startsWith('ids')).forEach((k) => url.searchParams.delete(k));

            if (this.selectedIds.length > 0) {
                this.selectedIds.forEach((id) => url.searchParams.append('ids[]', id));
            }
            window.location.href = url.toString();
        },

        promptDelete(id, poNo) {
            this.deletingOrderId = id;
            this.deletingPoNo = poNo || 'this purchase order';
            this.showDeleteModal = true;
        },

        cancelDelete() {
            if (this.isDeleting) return;
            this.showDeleteModal = false;
            this.deletingOrderId = null;
            this.deletingPoNo = '';
        },

        async executeDelete() {
            if (!this.deletingOrderId || this.isDeleting) return;
            this.isDeleting = true;

            const url = `{{ url('purchasing/orders') }}/${this.deletingOrderId}`;
            const token = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content');

            try {
                const response = await fetch(url, {
                    method: 'DELETE',
                    headers: {
                        'X-CSRF-TOKEN': token,
                        'X-Requested-With': 'XMLHttpRequest',
                        'Accept': 'application/json',
                    }
                });

                const data = await response.json();

                if (response.ok && data.success) {
                    this.showDeleteModal = false;
                    this.showNotification('success', data.message || 'Purchase order deleted successfully.');

                    const rows = document.querySelectorAll('#listing-container tbody tr:not([data-empty])');
                    const currentUrl = new URL(window.location.href);
                    let currentPage = parseInt(currentUrl.searchParams.get('page') || '1', 10);

                    if (rows.length <= 1 && currentPage > 1) {
                        currentUrl.searchParams.set('page', currentPage - 1);
                        window.history.replaceState(null, '', currentUrl.toString());
                    }

                    await this.refreshList();
                } else {
                    this.showNotification('error', data.message || 'Failed to delete purchase order.');
                    this.showDeleteModal = false;
                }
            } catch (err) {
                console.error('Delete error:', err);
                this.showNotification('error', 'A network error occurred while deleting the purchase order.');
                this.showDeleteModal = false;
            } finally {
                this.isDeleting = false;
                this.deletingOrderId = null;
            }
        },

        async refreshList() {
            const container = document.querySelector('#listing-container');
            if (!container) return;
            const currentUrl = new URL(window.location.href);

            try {
                const refreshRes = await fetch(currentUrl.toString(), {
                    headers: {
                        'X-Requested-With': 'XMLHttpRequest',
                        'X-DMS-Dynamic': '1',
                    }
                });

                if (refreshRes.ok) {
                    const html = await refreshRes.text();
                    const doc = new DOMParser().parseFromString(html, 'text/html');
                    const newContainer = doc.querySelector('#listing-container');
                    if (newContainer) {
                        container.innerHTML = newContainer.innerHTML;
                        window.history.replaceState(null, '', currentUrl.toString());
                        if (window.Alpine && typeof window.Alpine.initTree === 'function') {
                            window.Alpine.initTree(container);
                        }
                    } else {
                        window.location.href = currentUrl.toString();
                    }
                } else {
                    window.location.href = currentUrl.toString();
                }
            } catch (e) {
                console.error('Refresh list error:', e);
                window.location.href = currentUrl.toString();
            }
        },

        showNotification(type, message) {
            this.notification = { show: true, type, message };
            setTimeout(() => {
                this.notification.show = false;
            }, 6000);
        }
    };
}
</script>
@endpush
@endsection
