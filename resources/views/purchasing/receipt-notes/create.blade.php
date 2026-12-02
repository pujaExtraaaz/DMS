@extends('layouts.dms')
@section('title', 'New Receipt Note')
@section('content')
<div class="max-w-6xl mx-auto space-y-6" x-data="receiptNoteForm()">
    <x-ui.page-header title="New Receipt Note" subtitle="Record physical goods inward (purchase, demo, sample, temporary, or customer return). No purchase invoice is created automatically.">
        <x-slot name="actions">
            <x-ui.button variant="secondary" :href="route('purchasing.receipt-notes.index')">Cancel</x-ui.button>
        </x-slot>
    </x-ui.page-header>

    @if ($errors->any())
        <div class="p-4 bg-rose-50 border border-rose-200 rounded-xl text-rose-700 text-xs">
            <p class="font-bold mb-1">Please fix the following errors:</p>
            <ul class="list-disc list-inside space-y-0.5">
                @foreach ($errors->all() as $err)
                    <li>{{ $err }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    <form method="POST" action="{{ route('purchasing.receipt-notes.store') }}" enctype="multipart/form-data" class="space-y-6">
        @csrf

        {{-- Create Receipt Type floating popup --}}
        <div x-show="receiptTypeCreateOpen" x-cloak class="fixed inset-0 z-[70] overflow-y-auto" role="dialog" aria-modal="true" aria-labelledby="receipt-type-create-title">
            <div class="fixed inset-0 bg-slate-900/60" @click="receiptTypeCreateOpen = false"></div>
            <div class="relative flex min-h-full items-center justify-center p-4">
                <div class="relative flex max-h-[85vh] w-full max-w-md flex-col overflow-hidden rounded-2xl border border-slate-100 bg-white shadow-2xl" @click.stop>
                    <div class="flex shrink-0 items-center justify-between border-b border-slate-100 bg-slate-50/80 px-6 py-4">
                        <div>
                            <h3 id="receipt-type-create-title" class="text-sm font-bold text-slate-900 sm:text-base">Add Receipt Type</h3>
                            <p class="text-xs text-slate-500">Create a custom receipt type for non-standard stock inward.</p>
                        </div>
                        <button type="button" @click="receiptTypeCreateOpen = false" class="rounded-lg p-1.5 text-slate-400 hover:bg-slate-100 hover:text-slate-600" title="Close">
                            <svg class="h-5 w-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"/></svg>
                        </button>
                    </div>
                    <div class="flex-1 space-y-4 overflow-y-auto px-6 py-5">
                        <div>
                            <label for="receipt_type_quick_name" class="mb-1.5 block text-xs font-bold uppercase tracking-wider text-slate-700">Type Name <span class="text-red-500">*</span></label>
                            <input id="receipt_type_quick_name" type="text" x-model="receiptTypeCreateName" @blur="receiptTypeCreateName = toTitleCase(receiptTypeCreateName)" @keydown.enter.prevent="saveReceiptType()" maxlength="150" placeholder="e.g. Exhibition Stock, Consignment Inward" class="block w-full rounded-xl border-slate-200 px-3.5 py-2.5 text-sm shadow-2xs placeholder:text-slate-400 focus:border-indigo-500 focus:ring-indigo-500">
                            <p class="mt-1 text-[11px] text-slate-500">Names are auto-formatted to Title Case.</p>
                        </div>
                        <p class="text-xs font-medium text-red-600" x-show="receiptTypeCreateError" x-text="receiptTypeCreateError"></p>
                    </div>
                    <div class="flex shrink-0 items-center justify-end gap-3 border-t border-slate-100 bg-slate-50/80 px-6 py-4">
                        <button type="button" @click="receiptTypeCreateOpen = false" :disabled="receiptTypeCreateSaving" class="rounded-xl border border-slate-200 px-4 py-2.5 text-xs font-semibold text-slate-700 hover:bg-slate-100">Cancel</button>
                        <button type="button" @click="saveReceiptType()" :disabled="receiptTypeCreateSaving" class="rounded-xl bg-indigo-600 px-5 py-2.5 text-xs font-semibold text-white shadow-sm hover:bg-indigo-500 disabled:opacity-50" x-text="receiptTypeCreateSaving ? 'Saving...' : 'Create Type'"></button>
                    </div>
                </div>
            </div>
        </div>

        {{-- Create Party Type floating popup --}}
        <div x-show="partyTypeCreateOpen" x-cloak class="fixed inset-0 z-[70] overflow-y-auto" role="dialog" aria-modal="true" aria-labelledby="party-type-create-title">
            <div class="fixed inset-0 bg-slate-900/60" @click="partyTypeCreateOpen = false"></div>
            <div class="relative flex min-h-full items-center justify-center p-4">
                <div class="relative flex max-h-[85vh] w-full max-w-md flex-col overflow-hidden rounded-2xl border border-slate-100 bg-white shadow-2xl" @click.stop>
                    <div class="flex shrink-0 items-center justify-between border-b border-slate-100 bg-slate-50/80 px-6 py-4">
                        <div>
                            <h3 id="party-type-create-title" class="text-sm font-bold text-slate-900 sm:text-base">Add Party Type</h3>
                            <p class="text-xs text-slate-500">Create a custom party type for receipt notes.</p>
                        </div>
                        <button type="button" @click="partyTypeCreateOpen = false" class="rounded-lg p-1.5 text-slate-400 hover:bg-slate-100 hover:text-slate-600" title="Close">
                            <svg class="h-5 w-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"/></svg>
                        </button>
                    </div>
                    <div class="flex-1 space-y-4 overflow-y-auto px-6 py-5">
                        <div>
                            <label for="party_type_quick_name" class="mb-1.5 block text-xs font-bold uppercase tracking-wider text-slate-700">Type Name <span class="text-red-500">*</span></label>
                            <input id="party_type_quick_name" type="text" x-model="partyTypeCreateName" @blur="partyTypeCreateName = toTitleCase(partyTypeCreateName)" @keydown.enter.prevent="savePartyType()" maxlength="150" placeholder="e.g. Dealer, Franchise Partner" class="block w-full rounded-xl border-slate-200 px-3.5 py-2.5 text-sm shadow-2xs placeholder:text-slate-400 focus:border-indigo-500 focus:ring-indigo-500">
                            <p class="mt-1 text-[11px] text-slate-500">Names are auto-formatted to Title Case.</p>
                        </div>
                        <p class="text-xs font-medium text-red-600" x-show="partyTypeCreateError" x-text="partyTypeCreateError"></p>
                    </div>
                    <div class="flex shrink-0 items-center justify-end gap-3 border-t border-slate-100 bg-slate-50/80 px-6 py-4">
                        <button type="button" @click="partyTypeCreateOpen = false" :disabled="partyTypeCreateSaving" class="rounded-xl border border-slate-200 px-4 py-2.5 text-xs font-semibold text-slate-700 hover:bg-slate-100">Cancel</button>
                        <button type="button" @click="savePartyType()" :disabled="partyTypeCreateSaving" class="rounded-xl bg-indigo-600 px-5 py-2.5 text-xs font-semibold text-white shadow-sm hover:bg-indigo-500 disabled:opacity-50" x-text="partyTypeCreateSaving ? 'Saving...' : 'Create Type'"></button>
                    </div>
                </div>
            </div>
        </div>

        {{-- Primary Information Card --}}
        <x-ui.card>
            <div class="p-6 space-y-6">
                <h3 class="text-sm font-bold text-slate-800 uppercase tracking-wider border-b border-slate-100 pb-3">
                    Receipt Details
                </h3>

                <div class="grid grid-cols-1 md:grid-cols-3 gap-6">
                    <div>
                        <div class="mb-1 flex items-center justify-between gap-2">
                            <label class="block text-xs font-semibold text-slate-700">Receipt Type <span class="text-rose-500">*</span></label>
                            <button type="button" @click="openReceiptTypeCreate()" class="text-[11px] font-semibold text-indigo-700 hover:text-indigo-900">+ Create</button>
                        </div>
                        <select name="receipt_type" x-model="receiptType" x-ref="receiptTypeSelect" class="w-full rounded-lg border-slate-300 py-2 px-3 text-xs text-slate-800 focus:border-indigo-500 focus:ring-indigo-500 shadow-sm">
                            @foreach(($receiptTypes ?? []) as $type)
                                <option value="{{ $type['code'] }}" @selected(old('receipt_type', request('receipt_type', 'purchase')) === $type['code'])>
                                    {{ $type['name'] }}
                                </option>
                            @endforeach
                        </select>
                    </div>
                    <div>
                        <div class="mb-1 flex items-center justify-between gap-2">
                            <label class="block text-xs font-semibold text-slate-700">Party Type</label>
                            <button type="button" @click="openPartyTypeCreate()" class="text-[11px] font-semibold text-indigo-700 hover:text-indigo-900">+ Create</button>
                        </div>
                        <select name="party_type" x-model="partyType" x-ref="partyTypeSelect" class="w-full rounded-lg border-slate-300 py-2 px-3 text-xs text-slate-800 focus:border-indigo-500 focus:ring-indigo-500 shadow-sm">
                            @foreach(($partyTypes ?? []) as $type)
                                <option value="{{ $type['code'] }}" @selected(old('party_type', 'supplier') === $type['code'])>
                                    {{ $type['name'] }}
                                </option>
                            @endforeach
                        </select>
                    </div>
                    <div>
                        <label class="block text-xs font-semibold text-slate-700 mb-1">Purpose</label>
                        <input type="text" name="purpose" value="{{ old('purpose') }}" placeholder="Why are goods being received?"
                               class="w-full rounded-lg border-slate-300 py-2 px-3 text-xs text-slate-800 focus:border-indigo-500 focus:ring-indigo-500 shadow-sm">
                    </div>

                    <div>
                        <label class="block text-xs font-semibold text-slate-700 mb-1">
                            Supplier / Distributor <span class="text-rose-500">*</span>
                        </label>
                        <select
                            name="supplier_id"
                            x-model="supplierId"
                            @change="onSupplierChange()"
                            required
                            class="w-full rounded-lg border-slate-300 py-2 px-3 text-xs text-slate-800 focus:border-indigo-500 focus:ring-indigo-500 shadow-sm"
                        >
                            <option value="">Select Supplier</option>
                            @foreach($suppliers as $supplier)
                                <option value="{{ $supplier->id }}" @selected(old('supplier_id', $preselectedPo?->supplier_id) == $supplier->id)>
                                    {{ $supplier->name }}
                                </option>
                            @endforeach
                        </select>
                    </div>

                    <div x-show="receiptType === 'customer_return'" x-cloak>
                        <label class="block text-xs font-semibold text-slate-700 mb-1">Reference Delivery Challan <span class="text-rose-500">*</span></label>
                        <select name="reference_delivery_challan_id"
                                :required="receiptType === 'customer_return'"
                                class="w-full rounded-lg border-slate-300 py-2 px-3 text-xs text-slate-800 focus:border-indigo-500 focus:ring-indigo-500 shadow-sm">
                            <option value="">Select Delivery Challan</option>
                            @foreach(($deliveryChallans ?? []) as $dc)
                                <option value="{{ $dc->id }}" @selected(old('reference_delivery_challan_id', request('reference_delivery_challan_id')) == $dc->id)>
                                    {{ $dc->challan_no }} · {{ $dc->customer?->name }} · {{ optional($dc->challan_date)->format('d/m/Y') }}
                                </option>
                            @endforeach
                        </select>
                        <p class="mt-1 text-[11px] text-slate-500">Customer is taken from the selected Delivery Challan.</p>
                    </div>

                    <div>
                        <label class="block text-xs font-semibold text-slate-700 mb-1">Destination Warehouse <span class="text-rose-500">*</span></label>
                        <select
                            name="warehouse_id"
                            required
                            class="w-full rounded-lg border-slate-300 py-2 px-3 text-xs text-slate-800 focus:border-indigo-500 focus:ring-indigo-500 shadow-sm"
                        >
                            <option value="">Select Warehouse</option>
                            @foreach($warehouses as $wh)
                                <option value="{{ $wh->id }}" @selected(old('warehouse_id', $preselectedPo?->warehouse_id) == $wh->id)>
                                    {{ $wh->name }}
                                </option>
                            @endforeach
                        </select>
                    </div>

                    <div>
                        <label class="block text-xs font-semibold text-slate-700 mb-1">Link Purchase Order (Optional)</label>
                        <select
                            name="purchase_order_id"
                            x-model="purchaseOrderId"
                            @change="onPoChange()"
                            class="w-full rounded-lg border-slate-300 py-2 px-3 text-xs text-slate-800 focus:border-indigo-500 focus:ring-indigo-500 shadow-sm"
                        >
                            <option value="">None (Direct Receipt)</option>
                            @foreach($purchaseOrders as $po)
                                <option value="{{ $po->id }}" data-supplier-id="{{ $po->supplier_id }}" @selected(old('purchase_order_id', $preselectedPo?->id) == $po->id)>
                                    {{ $po->po_no }} - {{ $po->supplier?->name }} ({{ $po->po_date->format('d/m/Y') }})
                                </option>
                            @endforeach
                        </select>
                    </div>

                    <div>
                        <label class="block text-xs font-semibold text-slate-700 mb-1">Receipt Date <span class="text-rose-500">*</span></label>
                        <input
                            type="date"
                            name="receipt_date"
                            value="{{ old('receipt_date', now()->toDateString()) }}"
                            required
                            class="w-full rounded-lg border-slate-300 py-2 px-3 text-xs text-slate-800 focus:border-indigo-500 focus:ring-indigo-500 shadow-sm"
                        >
                    </div>

                    <div>
                        <label class="block text-xs font-semibold text-slate-700 mb-1">Supplier Challan / Delivery Note No</label>
                        <input
                            type="text"
                            name="supplier_challan_no"
                            value="{{ old('supplier_challan_no') }}"
                            placeholder="e.g. DC-98421"
                            class="w-full rounded-lg border-slate-300 py-2 px-3 text-xs text-slate-800 focus:border-indigo-500 focus:ring-indigo-500 shadow-sm"
                        >
                    </div>

                    <div>
                        <label class="block text-xs font-semibold text-slate-700 mb-1">Supplier Challan Date</label>
                        <input
                            type="date"
                            name="supplier_challan_date"
                            value="{{ old('supplier_challan_date') }}"
                            class="w-full rounded-lg border-slate-300 py-2 px-3 text-xs text-slate-800 focus:border-indigo-500 focus:ring-indigo-500 shadow-sm"
                        >
                    </div>

                    <div>
                        <label class="block text-xs font-semibold text-slate-700 mb-1">Received By (Person / Gatekeeper)</label>
                        <input
                            type="text"
                            name="received_by"
                            value="{{ old('received_by', auth()->user()->name) }}"
                            class="w-full rounded-lg border-slate-300 py-2 px-3 text-xs text-slate-800 focus:border-indigo-500 focus:ring-indigo-500 shadow-sm"
                        >
                    </div>

                    <div>
                        <label class="block text-xs font-semibold text-slate-700 mb-1">Vehicle / Reference No</label>
                        <input
                            type="text"
                            name="reference_no"
                            value="{{ old('reference_no') }}"
                            placeholder="e.g. MH-12-AB-1234"
                            class="w-full rounded-lg border-slate-300 py-2 px-3 text-xs text-slate-800 focus:border-indigo-500 focus:ring-indigo-500 shadow-sm"
                        >
                    </div>

                    <div>
                        <label class="block text-xs font-semibold text-slate-700 mb-1">Upload Delivery Challan / Proof</label>
                        <input
                            type="file"
                            name="attachment"
                            class="w-full text-xs text-slate-500 file:mr-2 file:py-1.5 file:px-3 file:rounded-lg file:border-0 file:text-xs file:font-semibold file:bg-indigo-50 file:text-indigo-700 hover:file:bg-indigo-100"
                        >
                    </div>
                </div>

                {{-- Immediate Confirmation Flag --}}
                <div class="p-4 bg-emerald-50/60 border border-emerald-200/80 rounded-xl flex items-start gap-3">
                    <input
                        type="checkbox"
                        id="confirm_immediately"
                        name="confirm_immediately"
                        value="1"
                        checked
                        class="mt-1 h-4 w-4 rounded border-emerald-300 text-emerald-600 focus:ring-emerald-500"
                    >
                    <label for="confirm_immediately" class="text-xs text-emerald-950 font-medium cursor-pointer">
                        <span class="font-bold text-emerald-900 block">Confirm Receipt & Post Stock Movement Now</span>
                        Directly add the received physical materials into warehouse stock immediately. (Uncheck only if you want to save as an unverified draft).
                    </label>
                </div>
            </div>
        </x-ui.card>

        {{-- Line Items Card --}}
        <x-ui.card>
            <div class="p-6 space-y-4">
                <div class="flex items-center justify-between border-b border-slate-100 pb-3">
                    <div>
                        <h3 class="text-sm font-bold text-slate-800 uppercase tracking-wider">Received Items</h3>
                        <p class="text-xs text-slate-500">Record physically received product quantities, ref numbers, and serial numbers.</p>
                    </div>
                    <button
                        type="button"
                        @click="addItem()"
                        class="px-3 py-1.5 bg-indigo-50 hover:bg-indigo-100 text-indigo-700 rounded-lg text-xs font-semibold transition"
                    >
                        + Add Product
                    </button>
                </div>

                <div class="overflow-x-auto">
                    <table class="min-w-[1400px] w-full text-left text-xs text-slate-600">
                        <thead class="bg-slate-50 border-b border-slate-200 text-slate-700 font-semibold uppercase text-[11px]">
                            <tr>
                                <th class="px-3 py-2.5 w-10 text-center whitespace-nowrap">#</th>
                                <th class="px-3 py-2.5 min-w-[140px] whitespace-nowrap">Brand <span class="text-rose-500">*</span></th>
                                <th class="px-3 py-2.5 min-w-[140px] whitespace-nowrap">Category</th>
                                <th class="px-3 py-2.5 min-w-[140px] whitespace-nowrap">Sub Category</th>
                                <th class="px-3 py-2.5 min-w-[200px] whitespace-nowrap">Product <span class="text-rose-500">*</span></th>
                                <th class="px-3 py-2.5 min-w-[88px] text-right whitespace-nowrap" x-show="purchaseOrderId">PO Qty</th>
                                <th class="px-3 py-2.5 min-w-[110px] text-right whitespace-nowrap">Challan Qty</th>
                                <th class="px-3 py-2.5 min-w-[120px] text-right whitespace-nowrap">Received Qty <span class="text-rose-500">*</span></th>
                                <th class="px-3 py-2.5 min-w-[140px] whitespace-nowrap">Ref No</th>
                                <th class="px-3 py-2.5 min-w-[150px] whitespace-nowrap">Expiry Date</th>
                                <th class="px-3 py-2.5 w-10 text-center"></th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-100">
                            <template x-for="(item, index) in items" :key="index">
                                <tr class="hover:bg-slate-50/50 align-top">
                                    <td class="px-3 py-2 text-center text-slate-400 font-medium" x-text="index + 1"></td>
                                    <td class="px-3 py-2">
                                        <select
                                            x-model="item.brand_id"
                                            @change="onBrandChange(index)"
                                            required
                                            class="w-full rounded-md border-slate-300 py-1 px-2 text-xs text-slate-800 focus:border-indigo-500 focus:ring-indigo-500"
                                        >
                                            <option value="">Select Brand</option>
                                            <template x-for="brand in brands" :key="'b-' + index + '-' + brand.id">
                                                <option :value="brand.id" x-text="brand.name"></option>
                                            </template>
                                        </select>
                                    </td>
                                    <td class="px-3 py-2">
                                        <select
                                            x-model="item.category_id"
                                            @change="onCategoryChange(index)"
                                            :disabled="!item.brand_id"
                                            :class="!item.brand_id ? 'bg-slate-100 text-slate-400' : 'bg-white'"
                                            class="w-full rounded-md border-slate-300 py-1 px-2 text-xs text-slate-800 focus:border-indigo-500 focus:ring-indigo-500"
                                        >
                                            <option value="">All categories</option>
                                            <template x-for="cat in categoriesForRow(item)" :key="'c-' + index + '-' + cat.id">
                                                <option :value="cat.id" x-text="cat.name"></option>
                                            </template>
                                        </select>
                                    </td>
                                    <td class="px-3 py-2">
                                        <select
                                            x-model="item.sub_category_id"
                                            @change="onSubCategoryChange(index)"
                                            :disabled="!item.category_id"
                                            :class="!item.category_id ? 'bg-slate-100 text-slate-400' : 'bg-white'"
                                            class="w-full rounded-md border-slate-300 py-1 px-2 text-xs text-slate-800 focus:border-indigo-500 focus:ring-indigo-500"
                                        >
                                            <option value="">All sub categories</option>
                                            <template x-for="sub in subCategoriesForRow(item)" :key="'s-' + index + '-' + sub.id">
                                                <option :value="sub.id" x-text="sub.name"></option>
                                            </template>
                                        </select>
                                    </td>
                                    <td class="px-3 py-2">
                                        <select
                                            :name="`items[${index}][product_id]`"
                                            x-model="item.product_id"
                                            @change="onProductChange(index, $event.target.value)"
                                            :disabled="!item.brand_id"
                                            :class="!item.brand_id ? 'bg-slate-100 text-slate-400' : 'bg-white'"
                                            required
                                            class="w-full rounded-md border-slate-300 py-1 px-2 text-xs text-slate-800 focus:border-indigo-500 focus:ring-indigo-500"
                                        >
                                            <option value="">Select Product</option>
                                            <template x-for="prod in productsForRow(item)" :key="'p-' + index + '-' + prod.id">
                                                <option :value="prod.id" x-text="prod.label"></option>
                                            </template>
                                        </select>
                                        <input type="hidden" :name="`items[${index}][purchase_order_item_id]`" :value="item.purchase_order_item_id">
                                        <input type="hidden" :name="`items[${index}][unit_cost]`" :value="item.unit_cost">

                                        <template x-if="item.is_serial_tracked">
                                            <div class="mt-2 p-2 bg-amber-50/70 border border-amber-200 rounded text-[11px] space-y-1">
                                                <div class="flex items-center justify-between text-amber-900 font-semibold">
                                                    <span>Serial Numbers (Comma or newline separated):</span>
                                                    <span class="text-slate-500" x-text="`Count: ${countSerials(item.serials)} / ${Math.round(item.received_qty || 0)}`"></span>
                                                </div>
                                                <textarea
                                                    :name="`items[${index}][serials]`"
                                                    x-model="item.serials"
                                                    placeholder="Enter serial numbers..."
                                                    rows="2"
                                                    class="w-full rounded border-amber-300 p-1.5 text-xs text-slate-800 focus:border-indigo-500 focus:ring-indigo-500 font-mono"
                                                ></textarea>
                                            </div>
                                        </template>
                                    </td>
                                    <td class="px-3 py-2 text-right text-slate-500 font-medium" x-show="purchaseOrderId">
                                        <span x-text="item.ordered_qty || '—'"></span>
                                        <input type="hidden" :name="`items[${index}][ordered_qty]`" :value="item.ordered_qty">
                                    </td>
                                    <td class="px-3 py-2 text-right">
                                        <input
                                            type="number"
                                            step="0.0001"
                                            :name="`items[${index}][challan_qty]`"
                                            x-model.number="item.challan_qty"
                                            class="w-24 text-right rounded-md border-slate-300 py-1 px-2 text-xs text-slate-800 focus:border-indigo-500 focus:ring-indigo-500"
                                            placeholder="0.00"
                                        >
                                    </td>
                                    <td class="px-3 py-2 text-right">
                                        <input
                                            type="number"
                                            step="0.0001"
                                            :name="`items[${index}][received_qty]`"
                                            x-model.number="item.received_qty"
                                            required
                                            class="w-24 text-right rounded-md border-slate-300 py-1 px-2 text-xs font-bold text-emerald-700 bg-emerald-50/30 border-emerald-300 focus:border-indigo-500 focus:ring-indigo-500"
                                            placeholder="0.00"
                                        >
                                    </td>
                                    <td class="px-3 py-2 min-w-[140px]">
                                        <input
                                            type="text"
                                            :name="`items[${index}][batch_no]`"
                                            x-model="item.batch_no"
                                            placeholder="Ref #"
                                            class="block w-full min-w-[120px] rounded-md border-slate-300 py-1.5 px-2 text-xs text-slate-800 focus:border-indigo-500 focus:ring-indigo-500"
                                        >
                                    </td>
                                    <td class="px-3 py-2 min-w-[150px]">
                                        <input
                                            type="date"
                                            :name="`items[${index}][expiry_date]`"
                                            x-model="item.expiry_date"
                                            class="block w-full min-w-[130px] rounded-md border-slate-300 py-1.5 px-2 text-xs text-slate-800 focus:border-indigo-500 focus:ring-indigo-500"
                                        >
                                    </td>
                                    <td class="px-3 py-2 text-center">
                                        <button
                                            type="button"
                                            @click="removeItem(index)"
                                            class="text-slate-400 hover:text-rose-600 transition"
                                            title="Remove row"
                                        >
                                            <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16"/></svg>
                                        </button>
                                    </td>
                                </tr>
                            </template>
                        </tbody>
                        <tfoot class="bg-slate-50 border-t border-slate-200 font-semibold text-slate-700">
                            <tr>
                                <td colspan="5" class="px-3 py-2.5 text-right uppercase text-[11px]">Total Quantities:</td>
                                <td class="px-3 py-2.5 text-right font-medium text-slate-500" x-show="purchaseOrderId" x-text="totalOrderedQty().toFixed(2)"></td>
                                <td class="px-3 py-2.5 text-right font-medium" x-text="totalChallanQty().toFixed(2)"></td>
                                <td class="px-3 py-2.5 text-right font-bold text-emerald-700" x-text="totalReceivedQty().toFixed(2)"></td>
                                <td colspan="3"></td>
                            </tr>
                        </tfoot>
                    </table>
                </div>

                <div>
                    <label class="block text-xs font-semibold text-slate-700 mb-1">Receipt Remarks / Inspection Notes</label>
                    <textarea
                        name="remarks"
                        rows="2"
                        placeholder="Condition of package, seals checked, damage remarks if any..."
                        class="w-full rounded-lg border-slate-300 py-2 px-3 text-xs text-slate-800 focus:border-indigo-500 focus:ring-indigo-500 shadow-sm"
                    >{{ old('remarks') }}</textarea>
                </div>
            </div>
        </x-ui.card>

        {{-- Action buttons --}}
        <div class="flex items-center justify-end gap-3">
            <x-ui.button variant="secondary" :href="route('purchasing.receipt-notes.index')">Cancel</x-ui.button>
            <x-ui.button variant="primary" type="submit">
                Save Receipt Note
            </x-ui.button>
        </div>
    </form>
</div>

@php
    $brandsJson = ($brands ?? collect())->map(fn ($b) => [
        'id' => (string) $b->id,
        'name' => $b->name,
    ])->values()->toArray();

    $categoriesJson = ($categories ?? collect())->map(fn ($c) => [
        'id' => (string) $c->id,
        'brand_id' => $c->brand_id ? (string) $c->brand_id : '',
        'name' => $c->name,
    ])->values()->toArray();

    $subCategoriesJson = ($subCategories ?? collect())->map(fn ($sc) => [
        'id' => (string) $sc->id,
        'category_id' => $sc->category_id ? (string) $sc->category_id : '',
        'name' => $sc->name,
    ])->values()->toArray();

    $productsJson = ($products ?? collect())->map(fn ($p) => [
        'id' => (string) $p->id,
        'name' => $p->name,
        'label' => $p->name.($p->sku ? ' ('.$p->sku.')' : ' (No SKU)'),
        'brand_id' => $p->brand_id ? (string) $p->brand_id : '',
        'category_id' => $p->category_id ? (string) $p->category_id : '',
        'sub_category_id' => $p->sub_category_id ? (string) $p->sub_category_id : '',
        'purchase_price' => (float) ($p->purchase_price ?? 0),
        'is_serial_tracked' => (bool) $p->isSerialTracked(),
    ])->values()->toArray();

    $initialItems = old('items');
    if (!$initialItems) {
        if ($preselectedPo) {
            $initialItems = $preselectedPo->items->map(function ($pi) {
                $rem = max(0, (float) $pi->quantity - (float) $pi->received_qty);
                $product = $pi->product;

                return [
                    'purchase_order_item_id' => $pi->id,
                    'brand_id' => $product?->brand_id ? (string) $product->brand_id : '',
                    'category_id' => $product?->category_id ? (string) $product->category_id : '',
                    'sub_category_id' => $product?->sub_category_id ? (string) $product->sub_category_id : '',
                    'product_id' => $pi->product_id ? (string) $pi->product_id : '',
                    'ordered_qty' => (float) $pi->quantity,
                    'challan_qty' => $rem,
                    'received_qty' => $rem,
                    'unit_cost' => (float) $pi->unit_cost,
                    'batch_no' => $pi->batch_no ?? '',
                    'expiry_date' => '',
                    'serials' => '',
                    'is_serial_tracked' => $product?->isSerialTracked() ?? false,
                ];
            })->values()->all();
        } else {
            $initialItems = [
                [
                    'purchase_order_item_id' => null,
                    'brand_id' => '',
                    'category_id' => '',
                    'sub_category_id' => '',
                    'product_id' => '',
                    'ordered_qty' => 0,
                    'challan_qty' => '',
                    'received_qty' => '',
                    'unit_cost' => 0,
                    'batch_no' => '',
                    'expiry_date' => '',
                    'serials' => '',
                    'is_serial_tracked' => false,
                ],
            ];
        }
    } else {
        $initialItems = collect($initialItems)->map(function ($row) {
            return array_merge([
                'brand_id' => '',
                'category_id' => '',
                'sub_category_id' => '',
                'product_id' => '',
                'purchase_order_item_id' => null,
                'ordered_qty' => 0,
                'challan_qty' => '',
                'received_qty' => '',
                'unit_cost' => 0,
                'batch_no' => '',
                'expiry_date' => '',
                'serials' => '',
                'is_serial_tracked' => false,
            ], $row);
        })->values()->all();
    }
@endphp

<script>
function receiptNoteForm() {
    return {
        receiptType: '{{ old('receipt_type', request('receipt_type', 'purchase')) }}',
        partyType: '{{ old('party_type', 'supplier') }}',
        supplierId: '{{ old('supplier_id', $preselectedPo?->supplier_id ?? '') }}',
        purchaseOrderId: '{{ old('purchase_order_id', $preselectedPo?->id ?? '') }}',
        items: @json($initialItems),
        brands: @json($brandsJson),
        categories: @json($categoriesJson),
        subCategories: @json($subCategoriesJson),
        products: @json($productsJson),
        receiptTypes: @json($receiptTypes ?? []),
        receiptTypeStoreUrl: @js($receiptTypeStoreUrl ?? route('purchasing.receipt-notes.types.quick-store')),
        partyTypes: @json($partyTypes ?? []),
        partyTypeStoreUrl: @js($partyTypeStoreUrl ?? route('purchasing.receipt-notes.party-types.quick-store')),
        csrf: document.querySelector('meta[name="csrf-token"]')?.content || '{{ csrf_token() }}',
        receiptTypeCreateOpen: false,
        receiptTypeCreateName: '',
        receiptTypeCreateError: '',
        receiptTypeCreateSaving: false,
        partyTypeCreateOpen: false,
        partyTypeCreateName: '',
        partyTypeCreateError: '',
        partyTypeCreateSaving: false,

        toTitleCase(value) {
            return String(value || '')
                .trim()
                .replace(/\s+/g, ' ')
                .replace(/\w\S*/g, (w) => w.charAt(0).toUpperCase() + w.slice(1).toLowerCase());
        },

        openReceiptTypeCreate() {
            this.receiptTypeCreateName = '';
            this.receiptTypeCreateError = '';
            this.receiptTypeCreateOpen = true;
            this.$nextTick(() => document.getElementById('receipt_type_quick_name')?.focus());
        },

        async saveReceiptType() {
            this.receiptTypeCreateName = this.toTitleCase(this.receiptTypeCreateName);
            if (!this.receiptTypeCreateName) {
                this.receiptTypeCreateError = 'Receipt type name is required.';
                return;
            }

            this.receiptTypeCreateSaving = true;
            this.receiptTypeCreateError = '';

            try {
                const res = await fetch(this.receiptTypeStoreUrl, {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json',
                        'Accept': 'application/json',
                        'X-CSRF-TOKEN': this.csrf,
                    },
                    body: JSON.stringify({ name: this.receiptTypeCreateName }),
                });
                const data = await res.json();
                if (!res.ok || !data.success) {
                    this.receiptTypeCreateError = data.message || 'Could not create receipt type.';
                    return;
                }

                const item = data.item || {};
                const code = item.code || '';
                const name = item.name || this.receiptTypeCreateName;
                if (code && !this.receiptTypes.some((t) => String(t.code) === String(code))) {
                    this.receiptTypes = [...this.receiptTypes, { code, name }];
                    const select = this.$refs.receiptTypeSelect;
                    if (select && !Array.from(select.options).some((o) => String(o.value) === String(code))) {
                        const option = document.createElement('option');
                        option.value = code;
                        option.textContent = name;
                        select.appendChild(option);
                    }
                }
                if (code) {
                    this.receiptType = code;
                }
                this.receiptTypeCreateOpen = false;
            } catch (e) {
                this.receiptTypeCreateError = 'Could not create receipt type.';
            } finally {
                this.receiptTypeCreateSaving = false;
            }
        },

        openPartyTypeCreate() {
            this.partyTypeCreateName = '';
            this.partyTypeCreateError = '';
            this.partyTypeCreateOpen = true;
            this.$nextTick(() => document.getElementById('party_type_quick_name')?.focus());
        },

        async savePartyType() {
            this.partyTypeCreateName = this.toTitleCase(this.partyTypeCreateName);
            if (!this.partyTypeCreateName) {
                this.partyTypeCreateError = 'Party type name is required.';
                return;
            }

            this.partyTypeCreateSaving = true;
            this.partyTypeCreateError = '';

            try {
                const res = await fetch(this.partyTypeStoreUrl, {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json',
                        'Accept': 'application/json',
                        'X-CSRF-TOKEN': this.csrf,
                    },
                    body: JSON.stringify({ name: this.partyTypeCreateName }),
                });
                const data = await res.json();
                if (!res.ok || !data.success) {
                    this.partyTypeCreateError = data.message || 'Could not create party type.';
                    return;
                }

                const item = data.item || {};
                const code = item.code || '';
                const name = item.name || this.partyTypeCreateName;
                if (code && !this.partyTypes.some((t) => String(t.code) === String(code))) {
                    this.partyTypes = [...this.partyTypes, { code, name }];
                    const select = this.$refs.partyTypeSelect;
                    if (select && !Array.from(select.options).some((o) => String(o.value) === String(code))) {
                        const option = document.createElement('option');
                        option.value = code;
                        option.textContent = name;
                        select.appendChild(option);
                    }
                }
                if (code) {
                    this.partyType = code;
                }
                this.partyTypeCreateOpen = false;
            } catch (e) {
                this.partyTypeCreateError = 'Could not create party type.';
            } finally {
                this.partyTypeCreateSaving = false;
            }
        },

        blankItem() {
            return {
                purchase_order_item_id: null,
                brand_id: '',
                category_id: '',
                sub_category_id: '',
                product_id: '',
                ordered_qty: 0,
                challan_qty: '',
                received_qty: '',
                unit_cost: 0,
                batch_no: '',
                expiry_date: '',
                serials: '',
                is_serial_tracked: false,
            };
        },

        addItem() {
            this.items.push(this.blankItem());
        },

        removeItem(index) {
            if (this.items.length > 1) {
                this.items.splice(index, 1);
            }
        },

        onSupplierChange() {
            // If supplier changes and PO was selected from a different supplier, reset PO
        },

        categoriesForRow(row) {
            if (!row.brand_id) return [];
            return this.categories.filter(c => String(c.brand_id) === String(row.brand_id));
        },

        subCategoriesForRow(row) {
            if (!row.category_id) return [];
            return this.subCategories.filter(sc => String(sc.category_id) === String(row.category_id));
        },

        productsForRow(row) {
            if (!row.brand_id) return [];
            return this.products.filter(p => {
                if (String(p.brand_id) !== String(row.brand_id)) return false;
                if (row.category_id && String(p.category_id) !== String(row.category_id)) return false;
                if (row.sub_category_id && String(p.sub_category_id) !== String(row.sub_category_id)) return false;
                return true;
            });
        },

        clearProduct(row) {
            row.product_id = '';
            row.unit_cost = 0;
            row.is_serial_tracked = false;
            row.serials = '';
        },

        onBrandChange(index) {
            const row = this.items[index];
            if (!row) return;
            row.category_id = '';
            row.sub_category_id = '';
            this.clearProduct(row);
        },

        onCategoryChange(index) {
            const row = this.items[index];
            if (!row) return;
            row.sub_category_id = '';
            this.clearProduct(row);
        },

        onSubCategoryChange(index) {
            const row = this.items[index];
            if (!row) return;
            this.clearProduct(row);
        },

        onProductChange(index, selectedProductId = null) {
            const row = this.items[index];
            if (!row) return;

            const productId = selectedProductId !== null && selectedProductId !== undefined
                ? String(selectedProductId)
                : String(row.product_id || '');

            row.product_id = productId;

            if (!productId) {
                row.unit_cost = 0;
                row.is_serial_tracked = false;
                return;
            }

            const product = this.products.find(p => String(p.id) === productId);
            row.unit_cost = parseFloat(product?.purchase_price || 0);
            row.is_serial_tracked = !!product?.is_serial_tracked;
            if (!row.is_serial_tracked) {
                row.serials = '';
            }
        },

        async onPoChange() {
            if (!this.purchaseOrderId) {
                return;
            }

            try {
                const res = await fetch(`{{ url('purchasing/receipt-notes/purchase-order') }}/${this.purchaseOrderId}/items`);
                const data = await res.json();
                if (data.items && data.items.length > 0) {
                    this.items = data.items.map(it => ({
                        purchase_order_item_id: it.purchase_order_item_id,
                        brand_id: it.brand_id || '',
                        category_id: it.category_id || '',
                        sub_category_id: it.sub_category_id || '',
                        product_id: it.product_id ? String(it.product_id) : '',
                        ordered_qty: it.ordered_qty,
                        challan_qty: it.remaining_qty,
                        received_qty: it.remaining_qty,
                        unit_cost: it.unit_cost,
                        batch_no: it.batch_no || '',
                        expiry_date: '',
                        serials: '',
                        is_serial_tracked: !!it.is_serial_tracked,
                    }));
                }
            } catch (err) {
                console.error('Failed to load PO items', err);
            }
        },

        countSerials(text) {
            if (!text) return 0;
            return text.split(/[\r\n,]+/).map(s => s.trim()).filter(Boolean).length;
        },

        totalOrderedQty() {
            return this.items.reduce((sum, it) => sum + (parseFloat(it.ordered_qty) || 0), 0);
        },

        totalChallanQty() {
            return this.items.reduce((sum, it) => sum + (parseFloat(it.challan_qty) || 0), 0);
        },

        totalReceivedQty() {
            return this.items.reduce((sum, it) => sum + (parseFloat(it.received_qty) || 0), 0);
        }
    };
}
</script>
@endsection
