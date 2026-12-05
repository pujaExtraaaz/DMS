@extends('layouts.dms')
@php $isEdit = (bool) ($item->exists ?? false); @endphp
@section('title', $isEdit ? 'Edit Credit Note' : 'Create Credit Note')
@section('content')
@php
    $productUomMap = $products->mapWithKeys(fn ($p) => [(string) $p->id => (string) ($p->base_uom_id ?? '')])->all();
@endphp
<x-ui.page-header :title="$isEdit ? 'Edit Credit Note' : 'Create Credit Note'">
    <x-slot name="actions"><x-ui.button variant="secondary" :href="route('credit-notes.index')">Back</x-ui.button></x-slot>
</x-ui.page-header>

@if($errors->any())
    <div class="mb-4 rounded-xl border border-rose-200 bg-rose-50 p-4 text-xs text-rose-700">
        <p class="font-semibold text-rose-900 mb-1">Please correct the following errors:</p>
        <ul class="list-disc list-inside space-y-0.5">
            @foreach($errors->all() as $err)
                <li>{{ $err }}</li>
            @endforeach
        </ul>
    </div>
@endif

<x-ui.card>
<form method="POST"
      action="{{ $isEdit ? route('credit-notes.update', $item) : route('credit-notes.store') }}"
      class="space-y-4"
      x-data="creditNoteForm({
          initialCustomerId: @js((string) old('customer_id', $item->customer_id ?? '')),
          initialInvoiceId: @js((string) old('invoice_id', $item->invoice_id ?? '')),
          initialInvoices: @js($invoices ?? []),
          initialLines: @js(old('items', $initialLines ?? [])),
          customerTaxMeta: @js($customerTaxMeta ?? []),
          initialTaxType: @js($defaultTaxType ?? 'intra'),
          initialRoundOff: @js((float) old('round_off', $item->round_off ?? 0)),
          productUomsMap: @js($productUomsMap ?? []),
          allUoms: @js($uoms->map(fn ($u) => ['id' => (string) $u->id, 'code' => $u->code, 'name' => $u->name])->values()->all()),
          invoicesUrlTemplate: @js(route('credit-notes.customer-invoices', ['customer' => '__CUSTOMER__'])),
          invoiceDetailsUrlTemplate: @js(route('credit-notes.invoice-details', ['invoice' => '__INVOICE__'])),
          productUomsUrlTemplate: @js(route('credit-notes.product-uoms', ['product' => '__PRODUCT__']))
      })">
    @csrf
    @if($isEdit) @method('PUT') @endif
    <div class="grid grid-cols-1 md:grid-cols-3 gap-4">
        <x-ui.select name="customer_id" id="customer_id" label="Customer" x-model="customerId" @change="onCustomerChange()" required>
            <option value="">Select customer</option>
            @foreach($customers as $customer)
                <option value="{{ $customer->id }}" @selected((string) old('customer_id', $item->customer_id)===(string) $customer->id)>{{ $customer->name }}</option>
            @endforeach
        </x-ui.select>

        <div>
            <div class="flex items-center justify-between mb-1">
                <label for="invoice_id" class="block text-sm font-medium text-gray-700">Linked Invoice</label>
                <span x-show="loadingInvoices || loadingInvoiceItems" x-cloak class="text-[11px] font-medium text-indigo-600" x-text="loadingInvoiceItems ? 'Loading items...' : 'Loading...'"></span>
            </div>
            <select id="invoice_id"
                    name="invoice_id"
                    x-model="invoiceId"
                    @change="onInvoiceChange()"
                    :disabled="!customerId || loadingInvoices"
                    class="block w-full rounded-lg border-gray-300 shadow-sm text-sm focus:border-indigo-500 focus:ring-indigo-500 disabled:bg-gray-50 disabled:text-gray-500">
                <option value="" x-text="!customerId ? 'Select customer first' : (loadingInvoices ? 'Loading invoices...' : (invoices.length === 0 ? 'No invoices available for this customer' : 'Optional — Select invoice'))"></option>
                <template x-for="inv in invoices" :key="inv.id">
                    <option :value="inv.id" x-text="inv.label" :selected="String(inv.id) === String(invoiceId)"></option>
                </template>
            </select>
            <p x-show="invoiceError" x-text="invoiceError" x-cloak class="mt-1 text-xs text-red-600"></p>
            <p x-show="customerId && !loadingInvoices && !invoiceError && invoices.length === 0" x-cloak class="mt-1 text-xs text-amber-600">
                No invoices available for this customer.
            </p>
            @error('invoice_id')
                <p class="mt-1 text-xs text-red-600">{{ $message }}</p>
            @enderror
        </div>

        <x-ui.input name="credit_note_date" label="Date" type="date" :value="old('credit_note_date', optional($item->credit_note_date)->toDateString() ?? now()->toDateString())" required />
        <x-ui.select name="reason" label="Reason" required>
            @foreach(['return','price','scheme','damage','settlement','interest_reversal','other'] as $reason)
                <option value="{{ $reason }}" @selected(old('reason', $item->reason)===$reason)>{{ ucfirst(str_replace('_',' ', $reason)) }}</option>
            @endforeach
        </x-ui.select>
    </div>

    <label class="flex items-center gap-2 text-sm">
        <input type="checkbox" name="affects_stock" value="1" @checked(old('affects_stock', $item->affects_stock ?? true)) class="rounded border-gray-300 text-indigo-600">
        Affects stock (return)
    </label>

    <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
        <div>
            <label class="block text-sm font-medium text-gray-700 mb-1">Notes</label>
            <textarea name="notes" rows="2" class="block w-full rounded-lg border-gray-300 text-sm">{{ old('notes', $item->notes) }}</textarea>
        </div>
        <div>
            <label class="block text-sm font-medium text-gray-700 mb-1">Terms &amp; Conditions</label>
            <textarea name="terms_and_conditions" rows="2" class="block w-full rounded-lg border-gray-300 text-sm" placeholder="Optional terms for this credit note">{{ old('terms_and_conditions', $item->terms_and_conditions) }}</textarea>
        </div>
    </div>

    <div class="border border-slate-200 rounded-xl bg-white">
        <div class="bg-slate-50 px-3 py-2 text-sm font-semibold flex flex-wrap items-center justify-between gap-2 border-b border-slate-200 rounded-t-xl">
            <div class="flex items-center gap-2">
                <span>Lines</span>
                <input type="hidden" name="tax_type" :value="taxType">
                <span class="inline-flex items-center rounded-full px-2 py-0.5 text-[11px] font-medium"
                      :class="taxType === 'inter' ? 'bg-amber-100 text-amber-800' : 'bg-indigo-100 text-indigo-700'"
                      x-text="taxType === 'inter' ? 'Inter-State · IGST' : 'Intra-State · CGST + SGST'"></span>
            </div>
            <span x-show="loadingInvoiceItems" x-cloak class="text-xs font-medium text-indigo-600">Fetching invoice items...</span>
        </div>

        <div class="p-3 space-y-3">
            <p x-show="itemsError" x-text="itemsError" x-cloak class="text-xs text-red-600"></p>

            <template x-for="(row, index) in rows" :key="row._key">
                <div class="rounded-lg border border-slate-200 bg-slate-50/40 p-3 space-y-2">
                    <div class="grid grid-cols-1 md:grid-cols-12 gap-2 items-end">
                        <input type="hidden" :name="`items[${index}][hsn_code]`" :value="row.hsn_code || ''">
                        <div class="md:col-span-3 min-w-0">
                            <label class="block text-xs font-medium text-slate-600 mb-1">Product / Item</label>
                            <select :name="`items[${index}][product_id]`"
                                    x-model="row.product_id"
                                    @change="onProductChange(index)"
                                    data-no-search
                                    class="block w-full rounded-lg border-gray-300 text-sm bg-white">
                                <option value="">Product</option>
                                @foreach($products as $product)
                                    <option value="{{ $product->id }}">{{ $product->name }}</option>
                                @endforeach
                            </select>
                        </div>

                        <div class="md:col-span-2 min-w-0">
                            <label class="block text-xs font-medium text-slate-600 mb-1">UOM</label>
                            <select :name="`items[${index}][uom_id]`"
                                    x-model="row.uom_id"
                                    :required="Boolean(row.product_id)"
                                    :disabled="Boolean(row.product_id) && row.allowed_uoms.length === 0"
                                    data-no-search
                                    :class="row.uom_error ? 'border-rose-400 focus:border-rose-500 focus:ring-rose-500' : 'border-gray-300'"
                                    class="block w-full rounded-lg text-sm bg-white disabled:bg-gray-100 disabled:text-gray-400">
                                <option value="">UOM</option>
                                <template x-for="u in rowUomOptions(row)" :key="u.id">
                                    <option :value="String(u.id)" x-text="u.code || u.name" :selected="String(u.id) === String(row.uom_id)"></option>
                                </template>
                            </select>
                            <p x-show="row.uom_error" x-text="row.uom_error" x-cloak class="mt-1 text-[11px] text-rose-600 leading-tight"></p>
                        </div>

                        <div class="md:col-span-2 min-w-0">
                            <label class="block text-xs font-medium text-slate-600 mb-1">Credit Qty *</label>
                            <input type="number"
                                   step="0.0001"
                                   min="0"
                                   :max="row.remaining_qty !== null ? row.remaining_qty : null"
                                   :name="`items[${index}][quantity]`"
                                   x-model="row.quantity"
                                   @input="onQtyOrPriceChange(index)"
                                   class="block w-full rounded-lg border-gray-300 text-sm text-right bg-white"
                                   placeholder="Qty"
                                   required>
                        </div>

                        <div class="md:col-span-2 min-w-0">
                            <label class="block text-xs font-medium text-slate-600 mb-1">Unit Price *</label>
                            <input type="number"
                                   step="0.01"
                                   min="0"
                                   :name="`items[${index}][unit_price]`"
                                   x-model="row.unit_price"
                                   @input="onQtyOrPriceChange(index)"
                                   class="block w-full rounded-lg border-gray-300 text-sm text-right bg-white"
                                   placeholder="Price"
                                   required>
                        </div>

                        <div class="md:col-span-1 min-w-0">
                            <label class="block text-xs font-medium text-slate-600 mb-1">GST %</label>
                            <input type="number"
                                   step="0.01"
                                   min="0"
                                   max="100"
                                   :name="`items[${index}][tax_rate]`"
                                   x-model="row.tax_rate"
                                   @input="onQtyOrPriceChange(index)"
                                   class="block w-full rounded-lg border-gray-300 text-sm text-right bg-white"
                                   placeholder="0">
                        </div>

                        <div class="md:col-span-1 min-w-0">
                            <label class="block text-xs font-medium text-slate-600 mb-1">Tax (₹)</label>
                            <input type="number"
                                   step="0.01"
                                   min="0"
                                   :name="`items[${index}][tax_amount]`"
                                   x-model="row.tax_amount"
                                   class="block w-full rounded-lg border-gray-300 text-sm text-right bg-white"
                                   placeholder="Tax">
                        </div>

                        <div class="md:col-span-1 min-w-0 text-right">
                            <label class="block text-xs font-medium text-slate-600 mb-1">Total</label>
                            <div class="text-sm font-mono font-semibold text-slate-900 py-2">
                                ₹<span x-text="lineTotal(row).toFixed(2)"></span>
                            </div>
                        </div>
                    </div>

                    <div class="flex flex-col sm:flex-row items-start sm:items-center justify-between gap-2 pt-1">
                        <div class="flex-1 w-full min-w-0">
                            <input type="text"
                                   :name="`items[${index}][description]`"
                                   x-model="row.description"
                                   class="block w-full rounded-lg border-gray-300 text-xs bg-white"
                                   placeholder="Description">
                        </div>

                        <div class="flex items-center gap-3 shrink-0">
                            <template x-if="row.original_qty !== null">
                                <span class="text-[11px] text-slate-600 font-mono bg-white border border-slate-200 rounded px-2 py-1">
                                    Inv: <strong x-text="row.original_qty"></strong>
                                    · Credited: <strong x-text="row.credited_qty"></strong>
                                    · Eligible: <strong class="text-indigo-700" x-text="row.remaining_qty"></strong>
                                    <template x-if="row.tax_rate > 0">
                                        <span> · GST: <strong x-text="row.tax_rate + '%'"></strong></span>
                                    </template>
                                </span>
                            </template>

                            <button type="button"
                                    x-show="rows.length > 1"
                                    @click="removeRow(index)"
                                    class="text-xs font-semibold text-rose-600 hover:text-rose-800 px-2 py-1">
                                Remove
                            </button>
                        </div>
                    </div>
                </div>
            </template>

            <div class="flex flex-wrap items-center justify-between gap-3 pt-2 border-t border-slate-200">
                <button type="button"
                        class="text-sm font-medium text-indigo-600 hover:text-indigo-800"
                        @click="addRow()">
                    + Add line
                </button>

                <div class="flex flex-wrap items-center gap-4 text-sm">
                    <span class="text-slate-600">Taxable: <strong class="font-mono text-slate-900">₹<span x-text="totals.subtotal.toFixed(2)"></span></strong></span>
                    <template x-if="taxType === 'intra'">
                        <span class="text-slate-600">CGST: <strong class="font-mono text-slate-900">₹<span x-text="totals.cgst.toFixed(2)"></span></strong></span>
                    </template>
                    <template x-if="taxType === 'intra'">
                        <span class="text-slate-600">SGST: <strong class="font-mono text-slate-900">₹<span x-text="totals.sgst.toFixed(2)"></span></strong></span>
                    </template>
                    <template x-if="taxType === 'inter'">
                        <span class="text-slate-600">IGST: <strong class="font-mono text-slate-900">₹<span x-text="totals.igst.toFixed(2)"></span></strong></span>
                    </template>
                    <span class="text-slate-600">Tax: <strong class="font-mono text-slate-900">₹<span x-text="totals.tax.toFixed(2)"></span></strong></span>
                    <label class="inline-flex items-center gap-1.5 text-slate-600">
                        Round Off
                        <input type="number" step="0.01" name="round_off" x-model.number="roundOff" class="w-24 rounded-md border-gray-300 px-2 py-1 text-xs font-mono text-right">
                    </label>
                    <span class="text-slate-800 font-semibold">Grand Total: <strong class="font-mono text-indigo-700">₹<span x-text="totals.grandTotal.toFixed(2)"></span></strong></span>
                </div>
            </div>
        </div>
    </div>

    <x-ui.button type="submit" variant="primary">{{ $isEdit ? 'Update Credit Note' : 'Save Credit Note' }}</x-ui.button>
</form>
</x-ui.card>

@push('scripts')
<script>
function creditNoteForm(config) {
    let nextKey = 1;
    const makeRow = (src = null) => ({
        _key: nextKey++,
        product_id: src && src.product_id ? String(src.product_id) : '',
        hsn_code: src && src.hsn_code ? String(src.hsn_code) : '',
        uom_id: src && src.uom_id ? String(src.uom_id) : '',
        allowed_uoms: Array.isArray(src?.allowed_uoms) ? src.allowed_uoms : [],
        uom_error: '',
        quantity: src && src.quantity !== undefined ? Number(src.quantity) : 1,
        unit_price: src && src.unit_price !== undefined ? Number(src.unit_price) : 0,
        tax_rate: src && src.tax_rate !== undefined ? Number(src.tax_rate) : 0,
        tax_amount: src && src.tax_amount !== undefined ? Number(src.tax_amount) : 0,
        description: src && src.description ? String(src.description) : '',
        original_qty: src && src.original_qty !== undefined && src.original_qty !== null ? Number(src.original_qty) : null,
        credited_qty: src && src.credited_qty !== undefined && src.credited_qty !== null ? Number(src.credited_qty) : null,
        remaining_qty: src && src.remaining_qty !== undefined && src.remaining_qty !== null ? Number(src.remaining_qty) : null,
    });

    const initialRows = Array.isArray(config.initialLines) && config.initialLines.length > 0
        ? config.initialLines.map(makeRow)
        : [makeRow()];

    return {
        customerId: config.initialCustomerId || '',
        invoiceId: config.initialInvoiceId || '',
        taxType: config.initialTaxType || 'intra',
        roundOff: Number(config.initialRoundOff ?? 0) || 0,
        customerTaxMeta: config.customerTaxMeta || {},
        invoices: Array.isArray(config.initialInvoices) ? config.initialInvoices : [],
        productUomsMap: config.productUomsMap || {},
        allUoms: Array.isArray(config.allUoms) ? config.allUoms : [],
        invoicesUrlTemplate: config.invoicesUrlTemplate || '',
        invoiceDetailsUrlTemplate: config.invoiceDetailsUrlTemplate || '',
        productUomsUrlTemplate: config.productUomsUrlTemplate || '',
        rows: initialRows,
        loadingInvoices: false,
        loadingInvoiceItems: false,
        invoiceError: '',
        itemsError: '',

        init() {
            this.rows.forEach((row) => this.hydrateRowUoms(row, true));
            if (this.customerId && this.invoices.length === 0) {
                this.fetchCustomerInvoices(this.customerId, true);
            }
        },

        rowUomOptions(row) {
            if (row.product_id) {
                return Array.isArray(row.allowed_uoms) ? row.allowed_uoms : [];
            }
            return this.allUoms;
        },

        hydrateRowUoms(row, preserveExistingUom = false) {
            if (!row || !row.product_id) return;
            const meta = this.productUomsMap[String(row.product_id)];
            if (!meta) return;

            const allowed = Array.isArray(meta.allowed_uoms) ? [...meta.allowed_uoms] : [];
            if (preserveExistingUom && row.uom_id && !allowed.some(u => String(u.id) === String(row.uom_id))) {
                const existing = this.allUoms.find(u => String(u.id) === String(row.uom_id));
                if (existing) allowed.push(existing);
            }

            if (allowed.length === 0) {
                row.allowed_uoms = [];
                row.uom_error = 'No UOM configured for this product. Please configure a Base UOM in Product Master.';
                if (!preserveExistingUom) row.uom_id = '';
                return;
            }

            row.uom_error = '';
            row.allowed_uoms = allowed;
            if (!preserveExistingUom || !row.uom_id) {
                const targetUom = meta.base_uom_id || String(allowed[0].id);
                row.uom_id = targetUom;
                this.$nextTick(() => {
                    row.uom_id = targetUom;
                });
            }
        },

        async onProductChange(index) {
            const row = this.rows[index];
            if (!row) return;

            row.uom_error = '';
            row.uom_id = '';
            row.allowed_uoms = [];

            const pid = String(row.product_id || '');
            if (!pid) return;

            let meta = this.productUomsMap[pid];
            if (!meta && this.productUomsUrlTemplate) {
                try {
                    const url = this.productUomsUrlTemplate.replace('__PRODUCT__', encodeURIComponent(pid));
                    const res = await fetch(url, {
                        headers: { 'Accept': 'application/json', 'X-Requested-With': 'XMLHttpRequest' },
                        credentials: 'same-origin'
                    });
                    if (res.ok) {
                        meta = await res.json();
                        this.productUomsMap[pid] = meta;
                    }
                } catch (e) {
                    row.uom_error = 'Unable to load product UOMs. Please try again.';
                    return;
                }
            }

            if (this.rows[index] !== row || String(row.product_id || '') !== pid) return;
            if (!meta || !Array.isArray(meta.allowed_uoms) || meta.allowed_uoms.length === 0) {
                row.allowed_uoms = [];
                row.uom_id = '';
                row.uom_error = 'No UOM configured for this product. Please configure a Base UOM in Product Master.';
                return;
            }

            const targetUom = meta.base_uom_id || String(meta.allowed_uoms[0].id);
            row.allowed_uoms = [...meta.allowed_uoms];
            row.uom_id = targetUom;
            row.hsn_code = meta.hsn_code || '';
            row.tax_rate = Number(meta.tax_rate ?? 0);
            if ((Number(row.unit_price) || 0) === 0 && Number(meta.selling_price) > 0) {
                row.unit_price = Number(meta.selling_price);
            }
            this.recalculateRowTax(row);
            this.$nextTick(() => {
                if (this.rows[index] === row && String(row.product_id || '') === pid) {
                    row.uom_id = targetUom;
                }
            });
        },

        recalculateRowTax(row) {
            if (!row) return;
            const qty = Math.max(0, Number(row.quantity) || 0);
            const price = Math.max(0, Number(row.unit_price) || 0);
            const rate = Math.max(0, Number(row.tax_rate) || 0);
            row.tax_amount = Number(((qty * price) * (rate / 100)).toFixed(2));
        },

        addRow() {
            this.rows.push(makeRow());
        },

        removeRow(index) {
            if (this.rows.length > 1) {
                this.rows.splice(index, 1);
            }
        },

        onQtyOrPriceChange(index) {
            const row = this.rows[index];
            if (!row) return;
            if (row.remaining_qty !== null && Number(row.quantity) > row.remaining_qty) {
                row.quantity = row.remaining_qty;
            }
            this.recalculateRowTax(row);
        },

        lineTotal(row) {
            const qty = Math.max(0, Number(row.quantity) || 0);
            const price = Math.max(0, Number(row.unit_price) || 0);
            const tax = Math.max(0, Number(row.tax_amount) || 0);
            return (qty * price) + tax;
        },

        get totals() {
            let subtotal = 0, tax = 0, cgst = 0, sgst = 0, igst = 0;
            this.rows.forEach(r => {
                const qty = Math.max(0, Number(r.quantity) || 0);
                const price = Math.max(0, Number(r.unit_price) || 0);
                const t = Number((Math.max(0, Number(r.tax_amount) || 0)).toFixed(2));
                subtotal += Number((qty * price).toFixed(2));
                tax += t;
                if (this.taxType === 'inter') {
                    igst += t;
                } else {
                    const c = Number((t / 2).toFixed(2));
                    cgst += c;
                    sgst += Number((t - c).toFixed(2));
                }
            });
            const roundOff = Number(this.roundOff) || 0;
            return { subtotal, tax, cgst, sgst, igst, roundOff, grandTotal: subtotal + tax + roundOff };
        },

        async onCustomerChange() {
            this.invoiceId = '';
            this.invoiceError = '';
            this.itemsError = '';
            this.taxType = this.customerTaxMeta[String(this.customerId)]?.tax_type || 'intra';
            this.rows = [makeRow()];
            this.syncInvoiceSelectDisplay();

            if (!this.customerId) {
                this.invoices = [];
                this.syncInvoiceSelectDisplay();
                return;
            }

            await this.fetchCustomerInvoices(this.customerId, false);
        },

        async onInvoiceChange() {
            this.itemsError = '';
            if (!this.invoiceId) {
                this.taxType = this.customerTaxMeta[String(this.customerId)]?.tax_type || 'intra';
                this.rows = [makeRow()];
                return;
            }
            await this.fetchInvoiceDetails(this.invoiceId);
        },

        async fetchCustomerInvoices(customerId, preserveSelected) {
            if (!customerId || !this.invoicesUrlTemplate) return;
            this.loadingInvoices = true;
            this.invoiceError = '';

            try {
                const url = this.invoicesUrlTemplate.replace('__CUSTOMER__', encodeURIComponent(customerId));
                const response = await fetch(url, {
                    headers: {
                        'Accept': 'application/json',
                        'X-Requested-With': 'XMLHttpRequest',
                    },
                });
                if (!response.ok) {
                    throw new Error('HTTP ' + response.status);
                }
                const data = await response.json();
                this.invoices = Array.isArray(data.invoices) ? data.invoices : [];
                if (!preserveSelected || !this.invoices.some(i => String(i.id) === String(this.invoiceId))) {
                    this.invoiceId = '';
                }
            } catch (err) {
                console.error('Failed to load customer invoices:', err);
                this.invoices = [];
                this.invoiceId = '';
                this.invoiceError = 'Failed to load invoices for this customer. Please try again.';
            } finally {
                this.loadingInvoices = false;
                this.$nextTick(() => this.syncInvoiceSelectDisplay());
            }
        },

        async fetchInvoiceDetails(invoiceId) {
            if (!invoiceId || !this.invoiceDetailsUrlTemplate) return;
            this.loadingInvoiceItems = true;
            this.itemsError = '';

            try {
                const url = this.invoiceDetailsUrlTemplate.replace('__INVOICE__', encodeURIComponent(invoiceId));
                const response = await fetch(url, {
                    headers: {
                        'Accept': 'application/json',
                        'X-Requested-With': 'XMLHttpRequest',
                    },
                });
                if (!response.ok) {
                    throw new Error('HTTP ' + response.status);
                }
                const data = await response.json();
                if (data.invoice && data.invoice.tax_type) {
                    this.taxType = data.invoice.tax_type;
                }
                const items = Array.isArray(data.items) ? data.items : [];
                this.rows = items.length > 0 ? items.map(makeRow) : [makeRow()];
                if (items.length === 0) {
                    this.itemsError = 'Selected invoice has no line items.';
                }
            } catch (err) {
                console.error('Failed to load invoice items:', err);
                this.itemsError = 'Failed to load items for the selected invoice. Please try again.';
            } finally {
                this.loadingInvoiceItems = false;
            }
        },

        syncInvoiceSelectDisplay() {
            const sel = document.getElementById('invoice_id');
            if (!sel) return;
            sel.value = this.invoiceId || '';
            sel.dispatchEvent(new CustomEvent('dms:select-value-updated', { bubbles: false }));
        }
    };
}
</script>
@endpush
@endsection
