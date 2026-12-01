@extends('layouts.dms')
@section('title', 'Create Delivery Challan')
@section('content')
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
        'brand_id' => $p->brand_id ? (string) $p->brand_id : '',
        'category_id' => $p->category_id ? (string) $p->category_id : '',
        'sub_category_id' => $p->sub_category_id ? (string) $p->sub_category_id : '',
        'base_uom_id' => $p->base_uom_id ? (string) $p->base_uom_id : '',
        'unit' => $p->baseUom?->code ?: ($p->baseUom?->name ?: ''),
    ])->values()->toArray();
@endphp

<x-ui.page-header title="Create Delivery Challan" subtitle="Issue goods without a sale (demo/sample/temporary) or return stock to distributor. No sales invoice or GST is created.">
    <x-slot name="actions"><x-ui.button variant="secondary" :href="route('delivery-challans.index')">Back</x-ui.button></x-slot>
</x-ui.page-header>
@if ($errors->any())
    <div class="mb-4 p-4 bg-rose-50 border border-rose-200 rounded-xl text-rose-700 text-xs">
        <ul class="list-disc list-inside">@foreach($errors->all() as $err)<li>{{ $err }}</li>@endforeach</ul>
    </div>
@endif
<x-ui.card>
<form method="POST" action="{{ route('delivery-challans.store') }}" class="space-y-4"
      x-data="deliveryChallanForm()">
    @csrf

    {{-- Create Challan Type floating popup --}}
    <div x-show="challanTypeCreateOpen" x-cloak class="fixed inset-0 z-[70] overflow-y-auto" role="dialog" aria-modal="true" aria-labelledby="challan-type-create-title">
        <div class="fixed inset-0 bg-slate-900/60" @click="challanTypeCreateOpen = false"></div>
        <div class="relative flex min-h-full items-center justify-center p-4">
            <div class="relative flex max-h-[85vh] w-full max-w-md flex-col overflow-hidden rounded-2xl border border-slate-100 bg-white shadow-2xl" @click.stop>
                <div class="flex shrink-0 items-center justify-between border-b border-slate-100 bg-slate-50/80 px-6 py-4">
                    <div>
                        <h3 id="challan-type-create-title" class="text-sm font-bold text-slate-900 sm:text-base">Add Challan Type</h3>
                        <p class="text-xs text-slate-500">Create a custom challan type for non-standard stock issue.</p>
                    </div>
                    <button type="button" @click="challanTypeCreateOpen = false" class="rounded-lg p-1.5 text-slate-400 hover:bg-slate-100 hover:text-slate-600" title="Close">
                        <svg class="h-5 w-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"/></svg>
                    </button>
                </div>
                <div class="flex-1 space-y-4 overflow-y-auto px-6 py-5">
                    <div>
                        <label for="challan_type_quick_name" class="mb-1.5 block text-xs font-bold uppercase tracking-wider text-slate-700">Type Name <span class="text-red-500">*</span></label>
                        <input id="challan_type_quick_name" type="text" x-model="challanTypeCreateName" @blur="challanTypeCreateName = toTitleCase(challanTypeCreateName)" @keydown.enter.prevent="saveChallanType()" maxlength="150" placeholder="e.g. Exhibition Issue, Loaner Stock" class="block w-full rounded-xl border-slate-200 px-3.5 py-2.5 text-sm shadow-2xs placeholder:text-slate-400 focus:border-indigo-500 focus:ring-indigo-500">
                        <p class="mt-1 text-[11px] text-slate-500">Names are auto-formatted to Title Case.</p>
                    </div>
                    <p class="text-xs font-medium text-red-600" x-show="challanTypeCreateError" x-text="challanTypeCreateError"></p>
                </div>
                <div class="flex shrink-0 items-center justify-end gap-3 border-t border-slate-100 bg-slate-50/80 px-6 py-4">
                    <button type="button" @click="challanTypeCreateOpen = false" :disabled="challanTypeCreateSaving" class="rounded-xl border border-slate-200 px-4 py-2.5 text-xs font-semibold text-slate-700 hover:bg-slate-100">Cancel</button>
                    <button type="button" @click="saveChallanType()" :disabled="challanTypeCreateSaving" class="rounded-xl bg-indigo-600 px-5 py-2.5 text-xs font-semibold text-white shadow-sm hover:bg-indigo-500 disabled:opacity-50" x-text="challanTypeCreateSaving ? 'Saving...' : 'Create Type'"></button>
                </div>
            </div>
        </div>
    </div>

    {{-- Create Party Type floating popup --}}
    <div x-show="partyTypeCreateOpen" x-cloak class="fixed inset-0 z-[70] overflow-y-auto" role="dialog" aria-modal="true" aria-labelledby="dc-party-type-create-title">
        <div class="fixed inset-0 bg-slate-900/60" @click="partyTypeCreateOpen = false"></div>
        <div class="relative flex min-h-full items-center justify-center p-4">
            <div class="relative flex max-h-[85vh] w-full max-w-md flex-col overflow-hidden rounded-2xl border border-slate-100 bg-white shadow-2xl" @click.stop>
                <div class="flex shrink-0 items-center justify-between border-b border-slate-100 bg-slate-50/80 px-6 py-4">
                    <div>
                        <h3 id="dc-party-type-create-title" class="text-sm font-bold text-slate-900 sm:text-base">Add Party Type</h3>
                        <p class="text-xs text-slate-500">Create a custom party type for delivery challans.</p>
                    </div>
                    <button type="button" @click="partyTypeCreateOpen = false" class="rounded-lg p-1.5 text-slate-400 hover:bg-slate-100 hover:text-slate-600" title="Close">
                        <svg class="h-5 w-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"/></svg>
                    </button>
                </div>
                <div class="flex-1 space-y-4 overflow-y-auto px-6 py-5">
                    <div>
                        <label for="dc_party_type_quick_name" class="mb-1.5 block text-xs font-bold uppercase tracking-wider text-slate-700">Type Name <span class="text-red-500">*</span></label>
                        <input id="dc_party_type_quick_name" type="text" x-model="partyTypeCreateName" @blur="partyTypeCreateName = toTitleCase(partyTypeCreateName)" @keydown.enter.prevent="savePartyType()" maxlength="150" placeholder="e.g. Dealer, Franchise Partner" class="block w-full rounded-xl border-slate-200 px-3.5 py-2.5 text-sm shadow-2xs placeholder:text-slate-400 focus:border-indigo-500 focus:ring-indigo-500">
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

    <div class="grid grid-cols-1 md:grid-cols-3 gap-4">
        <div>
            <div class="mb-1 flex items-center justify-between gap-2">
                <label class="block text-sm font-medium text-gray-700">Challan Type *</label>
                <button type="button" @click="openChallanTypeCreate()" class="text-[11px] font-semibold text-indigo-700 hover:text-indigo-900">+ Create</button>
            </div>
            <select name="challan_type" x-model="challanType" x-ref="challanTypeSelect" class="block w-full rounded-lg border-gray-300 text-sm" required>
                @foreach(($challanTypes ?? []) as $type)
                    <option value="{{ $type['code'] }}" @selected(old('challan_type', $item->challan_type ?? 'demo') === $type['code'])>
                        {{ $type['name'] }}
                    </option>
                @endforeach
            </select>
        </div>
        <div>
            <div class="mb-1 flex items-center justify-between gap-2">
                <label class="block text-sm font-medium text-gray-700">Party Type</label>
                <button type="button" @click="openPartyTypeCreate()" class="text-[11px] font-semibold text-indigo-700 hover:text-indigo-900">+ Create</button>
            </div>
            <select name="party_type" x-model="partyType" x-ref="partyTypeSelect" class="block w-full rounded-lg border-gray-300 text-sm">
                @foreach(($partyTypes ?? []) as $type)
                    <option value="{{ $type['code'] }}" @selected(old('party_type', 'customer') === $type['code'])>
                        {{ $type['name'] }}
                    </option>
                @endforeach
            </select>
        </div>
        <x-ui.input name="purpose" label="Purpose" :value="old('purpose')" />

        <div x-show="challanType !== 'return_to_distributor'">
            <label class="block text-sm font-medium text-gray-700 mb-1">Customer *</label>
            <select name="customer_id" class="block w-full rounded-lg border-gray-300 text-sm" :required="challanType !== 'return_to_distributor'">
                <option value="">Select customer</option>
                @foreach($customers as $customer)
                    <option value="{{ $customer->id }}" @selected(old('customer_id', $item->customer_id)==$customer->id)>{{ $customer->name }}</option>
                @endforeach
            </select>
        </div>
        <div x-show="challanType === 'return_to_distributor'" x-cloak>
            <label class="block text-sm font-medium text-gray-700 mb-1">Distributor / Supplier *</label>
            <select name="supplier_id" class="block w-full rounded-lg border-gray-300 text-sm" :required="challanType === 'return_to_distributor'">
                <option value="">Select party</option>
                @foreach(($suppliers ?? []) as $supplier)
                    <option value="{{ $supplier->id }}" @selected(old('supplier_id')==$supplier->id)>{{ $supplier->name }}</option>
                @endforeach
            </select>
        </div>
        <div>
            <label class="block text-sm font-medium text-gray-700 mb-1">
                Reference Receipt Note
                <span class="text-rose-500" x-show="challanType === 'return_to_distributor'" x-cloak>*</span>
            </label>
            <select name="reference_receipt_note_id" class="block w-full rounded-lg border-gray-300 text-sm" :required="challanType === 'return_to_distributor'">
                <option value="" x-text="challanType === 'return_to_distributor' ? 'Select Receipt Note' : 'Optional'"></option>
                @foreach(($receiptNotes ?? []) as $rn)
                    <option value="{{ $rn->id }}" @selected(old('reference_receipt_note_id', $item->reference_receipt_note_id)==$rn->id)>
                        {{ $rn->receipt_note_no }} · {{ $rn->supplier?->name }}
                    </option>
                @endforeach
            </select>
        </div>

        <x-ui.select name="order_id" label="Sales Order">
            <option value="">Optional</option>
            @foreach($orders as $order)
                <option value="{{ $order->id }}" @selected(old('order_id', $item->order_id)==$order->id)>{{ $order->order_no }} · {{ $order->customer?->name }}</option>
            @endforeach
        </x-ui.select>
        <x-ui.select name="invoice_id" label="Tax Invoice">
            <option value="">Optional</option>
            @foreach($invoices as $invoice)
                <option value="{{ $invoice->id }}" @selected(old('invoice_id', $item->invoice_id)==$invoice->id)>{{ $invoice->invoice_no }} · {{ $invoice->customer?->name }}</option>
            @endforeach
        </x-ui.select>
        <x-ui.input name="challan_date" label="Date" type="date" :value="old('challan_date', optional($item->challan_date)->toDateString() ?? now()->toDateString())" required />
        <div>
            <label class="block text-sm font-medium text-gray-700 mb-1">Source Warehouse *</label>
            <select name="warehouse_id" required class="block w-full rounded-lg border-gray-300 text-sm">
                <option value="">Select warehouse</option>
                @foreach($warehouses as $warehouse)
                    <option value="{{ $warehouse->id }}" @selected(old('warehouse_id')==$warehouse->id)>{{ $warehouse->name }}</option>
                @endforeach
            </select>
        </div>
        <x-ui.input name="expected_return_date" label="Expected Return Date" type="date" :value="old('expected_return_date')" />
        <x-ui.input name="vehicle_no" label="Vehicle No" :value="old('vehicle_no')" />
        <x-ui.input name="transporter_name" label="Transporter" :value="old('transporter_name')" />
        <x-ui.input name="lr_no" label="LR No" :value="old('lr_no')" />
    </div>
    <label class="inline-flex items-center gap-2 text-sm text-slate-700">
        <input type="checkbox" name="dispatch_immediately" value="1" checked class="rounded border-gray-300 text-indigo-600 focus:ring-indigo-500">
        Issue / dispatch immediately (decrease warehouse stock)
    </label>
    <div>
        <label class="block text-sm font-medium text-gray-700 mb-1">Shipping Address</label>
        <textarea name="shipping_address" rows="2" class="block w-full rounded-lg border-gray-300 text-sm">{{ old('shipping_address') }}</textarea>
    </div>
    <div>
        <label class="block text-sm font-medium text-gray-700 mb-1">Notes</label>
        <textarea name="notes" rows="2" class="block w-full rounded-lg border-gray-300 text-sm">{{ old('notes') }}</textarea>
    </div>
    <div class="border rounded-xl overflow-hidden">
        <div class="bg-slate-50 px-3 py-2 text-sm font-semibold">Lines</div>
        <div class="p-3 space-y-3">
            <template x-for="(row, index) in rows" :key="index">
                <div class="grid grid-cols-1 md:grid-cols-7 gap-2 items-start">
                    <div>
                        <select x-model="row.brand_id"
                                @change="onBrandChange(index)"
                                class="block w-full rounded-lg border-gray-300 text-sm"
                                required>
                            <option value="">Brand *</option>
                            <template x-for="brand in brands" :key="'b-' + index + '-' + brand.id">
                                <option :value="brand.id" x-text="brand.name"></option>
                            </template>
                        </select>
                    </div>
                    <div>
                        <select x-model="row.category_id"
                                @change="onCategoryChange(index)"
                                :disabled="!row.brand_id"
                                :class="!row.brand_id ? 'bg-slate-100 text-slate-400' : 'bg-white'"
                                class="block w-full rounded-lg border-gray-300 text-sm">
                            <option value="">All categories</option>
                            <template x-for="cat in categoriesForRow(row)" :key="'c-' + index + '-' + cat.id">
                                <option :value="cat.id" x-text="cat.name"></option>
                            </template>
                        </select>
                    </div>
                    <div>
                        <select x-model="row.sub_category_id"
                                @change="onSubCategoryChange(index)"
                                :disabled="!row.category_id"
                                :class="!row.category_id ? 'bg-slate-100 text-slate-400' : 'bg-white'"
                                class="block w-full rounded-lg border-gray-300 text-sm">
                            <option value="">All sub categories</option>
                            <template x-for="sub in subCategoriesForRow(row)" :key="'s-' + index + '-' + sub.id">
                                <option :value="sub.id" x-text="sub.name"></option>
                            </template>
                        </select>
                    </div>
                    <div>
                        <select :name="`items[${index}][product_id]`"
                                x-model="row.product_id"
                                @change="onProductChange(index, $event.target.value)"
                                :disabled="!row.brand_id"
                                :class="!row.brand_id ? 'bg-slate-100 text-slate-400' : 'bg-white'"
                                class="block w-full rounded-lg border-gray-300 text-sm"
                                required>
                            <option value="" x-text="row.brand_id ? 'Product *' : 'Select brand first'"></option>
                            <template x-for="product in productsForRow(row)" :key="'p-' + index + '-' + product.id">
                                <option :value="product.id" x-text="product.name"></option>
                            </template>
                        </select>
                    </div>
                    <div>
                        <input type="hidden" :name="`items[${index}][uom_id]`" :value="row.uom_id">
                        <div class="flex h-[38px] items-center justify-center rounded-lg border border-slate-200 bg-slate-100 px-2 text-xs font-semibold text-slate-700 select-none"
                             :title="row.unit ? ('Unit: ' + row.unit) : 'Select a product'"
                             x-text="row.unit || '—'">
                        </div>
                    </div>
                    <div>
                        <input type="number" step="0.0001" :name="`items[${index}][quantity]`" x-model="row.quantity" class="block w-full rounded-lg border-gray-300 text-sm" placeholder="Qty" required>
                    </div>
                    <div>
                        <input type="text" :name="`items[${index}][description]`" x-model="row.description" class="block w-full rounded-lg border-gray-300 text-sm" placeholder="Description">
                    </div>
                </div>
            </template>
            <button type="button" class="text-sm font-medium text-indigo-600" @click="addRow()">+ Add line</button>
        </div>
    </div>
    <x-ui.button type="submit" variant="primary">Save Delivery Challan</x-ui.button>
</form>
</x-ui.card>
@endsection

@push('scripts')
<script>
function deliveryChallanForm() {
    return {
        challanType: '{{ old('challan_type', $item->challan_type ?? 'demo') }}',
        partyType: '{{ old('party_type', 'customer') }}',
        brands: @json($brandsJson),
        categories: @json($categoriesJson),
        subCategories: @json($subCategoriesJson),
        products: @json($productsJson),
        challanTypes: @json($challanTypes ?? []),
        challanTypeStoreUrl: @js($challanTypeStoreUrl ?? route('delivery-challans.types.quick-store')),
        partyTypes: @json($partyTypes ?? []),
        partyTypeStoreUrl: @js($partyTypeStoreUrl ?? route('delivery-challans.party-types.quick-store')),
        csrf: document.querySelector('meta[name="csrf-token"]')?.content || '{{ csrf_token() }}',
        challanTypeCreateOpen: false,
        challanTypeCreateName: '',
        challanTypeCreateError: '',
        challanTypeCreateSaving: false,
        partyTypeCreateOpen: false,
        partyTypeCreateName: '',
        partyTypeCreateError: '',
        partyTypeCreateSaving: false,
        rows: [{ brand_id: '', category_id: '', sub_category_id: '', product_id: '', uom_id: '', unit: '', quantity: 1, description: '' }],

        toTitleCase(value) {
            return String(value || '')
                .trim()
                .replace(/\s+/g, ' ')
                .replace(/\w\S*/g, (w) => w.charAt(0).toUpperCase() + w.slice(1).toLowerCase());
        },

        openChallanTypeCreate() {
            this.challanTypeCreateName = '';
            this.challanTypeCreateError = '';
            this.challanTypeCreateOpen = true;
            this.$nextTick(() => document.getElementById('challan_type_quick_name')?.focus());
        },

        async saveChallanType() {
            this.challanTypeCreateName = this.toTitleCase(this.challanTypeCreateName);
            if (!this.challanTypeCreateName) {
                this.challanTypeCreateError = 'Challan type name is required.';
                return;
            }

            this.challanTypeCreateSaving = true;
            this.challanTypeCreateError = '';

            try {
                const res = await fetch(this.challanTypeStoreUrl, {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json',
                        'Accept': 'application/json',
                        'X-CSRF-TOKEN': this.csrf,
                    },
                    body: JSON.stringify({ name: this.challanTypeCreateName }),
                });
                const data = await res.json();
                if (!res.ok || !data.success) {
                    this.challanTypeCreateError = data.message || 'Could not create challan type.';
                    return;
                }

                const item = data.item || {};
                const code = item.code || '';
                const name = item.name || this.challanTypeCreateName;
                if (code && !this.challanTypes.some((t) => String(t.code) === String(code))) {
                    this.challanTypes = [...this.challanTypes, { code, name }];
                    const select = this.$refs.challanTypeSelect;
                    if (select && !Array.from(select.options).some((o) => String(o.value) === String(code))) {
                        const option = document.createElement('option');
                        option.value = code;
                        option.textContent = name;
                        select.appendChild(option);
                    }
                }
                if (code) {
                    this.challanType = code;
                }
                this.challanTypeCreateOpen = false;
            } catch (e) {
                this.challanTypeCreateError = 'Could not create challan type.';
            } finally {
                this.challanTypeCreateSaving = false;
            }
        },

        openPartyTypeCreate() {
            this.partyTypeCreateName = '';
            this.partyTypeCreateError = '';
            this.partyTypeCreateOpen = true;
            this.$nextTick(() => document.getElementById('dc_party_type_quick_name')?.focus());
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

        blankRow() {
            return { brand_id: '', category_id: '', sub_category_id: '', product_id: '', uom_id: '', unit: '', quantity: 1, description: '' };
        },

        addRow() {
            this.rows.push(this.blankRow());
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

        clearProductAndUom(row) {
            row.product_id = '';
            row.uom_id = '';
            row.unit = '';
        },

        onBrandChange(index) {
            const row = this.rows[index];
            if (!row) return;
            row.category_id = '';
            row.sub_category_id = '';
            this.clearProductAndUom(row);
        },

        onCategoryChange(index) {
            const row = this.rows[index];
            if (!row) return;
            row.sub_category_id = '';
            this.clearProductAndUom(row);
        },

        onSubCategoryChange(index) {
            const row = this.rows[index];
            if (!row) return;
            this.clearProductAndUom(row);
        },

        onProductChange(index, selectedProductId = null) {
            const row = this.rows[index];
            if (!row) return;

            const productId = selectedProductId !== null && selectedProductId !== undefined
                ? String(selectedProductId)
                : String(row.product_id || '');

            row.product_id = productId;

            if (!productId) {
                row.uom_id = '';
                row.unit = '';
                return;
            }

            const product = this.products.find(p => String(p.id) === productId);
            row.uom_id = product?.base_uom_id ? String(product.base_uom_id) : '';
            row.unit = product?.unit ? String(product.unit) : '';
        },
    };
}
</script>
@endpush
