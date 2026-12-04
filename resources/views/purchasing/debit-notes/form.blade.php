@extends('layouts.dms')
@section('title', 'Create Debit Note')
@section('content')
@php
    $productCatalog = $products->mapWithKeys(fn ($p) => [(string) $p->id => [
        'uom_id' => (string) ($p->base_uom_id ?? ''),
        'purchase_price' => (float) ($p->purchase_price ?? 0),
        'tax_rate' => (float) ($p->tax_rate ?? 0),
        'name' => (string) ($p->name ?? ''),
        'sku' => (string) ($p->sku ?? ''),
    ]])->all();
    $initialSupplierId = (string) old('supplier_id', $item->supplier_id ?? '');
    $initialInvoiceId = (string) old('purchase_invoice_id', $item->purchase_invoice_id ?? '');
    $fieldClass = 'box-border h-10 w-full rounded-lg border border-gray-300 bg-white px-3 text-sm text-slate-800 shadow-sm focus:border-indigo-500 focus:outline-none focus:ring-1 focus:ring-indigo-500 disabled:bg-slate-50 disabled:text-slate-400';
    $labelClass = 'mb-1 block text-sm font-medium text-gray-700';
@endphp
<x-ui.page-header title="Create Debit Note">
    <x-slot name="actions"><x-ui.button variant="secondary" :href="route('purchasing.debit-notes.index')">Back</x-ui.button></x-slot>
</x-ui.page-header>
<x-ui.card>
<form
    method="POST"
    action="{{ route('purchasing.debit-notes.store') }}"
    class="space-y-5"
    x-data="debitNoteForm({
        supplierId: @js($initialSupplierId),
        invoiceId: @js($initialInvoiceId),
        invoiceOptions: @js($invoiceOptions ?? []),
    })"
>
    @csrf

    <div class="grid grid-cols-1 gap-4 md:grid-cols-2 xl:grid-cols-3">
        <div class="min-w-0 space-y-1">
            <label for="supplier_id" class="{{ $labelClass }}">
                Party Name <span class="text-red-500">*</span>
            </label>
            <select
                id="supplier_id"
                name="supplier_id"
                required
                data-no-search
                x-model="supplierId"
                @change="onSupplierChange()"
                class="{{ $fieldClass }}"
            >
                <option value="">Select party name</option>
                @foreach($suppliers as $supplier)
                    <option
                        value="{{ $supplier->id }}"
                        @selected((string) old('supplier_id', $item->supplier_id) === (string) $supplier->id)
                    >{{ $supplier->name }}@if($supplier->code) ({{ $supplier->code }})@endif</option>
                @endforeach
            </select>
            @error('supplier_id')
                <p class="text-xs text-red-600">{{ $message }}</p>
            @enderror
        </div>

        <div class="min-w-0 space-y-1">
            <label for="purchase_invoice_id" class="{{ $labelClass }}">
                Purchase Invoice
            </label>
            <select
                id="purchase_invoice_id"
                name="purchase_invoice_id"
                data-no-search
                x-ref="invoiceSelect"
                x-model="invoiceId"
                class="{{ $fieldClass }}"
                :disabled="!supplierId"
            >
                <option value="">Select party first</option>
            </select>
            <p class="text-[11px] text-slate-500" x-show="supplierId && partyInvoices.length === 0" x-cloak>
                No purchase invoices found for this party.
            </p>
            @error('purchase_invoice_id')
                <p class="text-xs text-red-600">{{ $message }}</p>
            @enderror
        </div>

        <div class="min-w-0 space-y-1">
            <label for="debit_note_date" class="{{ $labelClass }}">
                Debit Note Date <span class="text-red-500">*</span>
            </label>
            <input
                id="debit_note_date"
                type="date"
                name="debit_note_date"
                required
                value="{{ old('debit_note_date', optional($item->debit_note_date)->toDateString() ?? now()->toDateString()) }}"
                class="{{ $fieldClass }}"
            >
            @error('debit_note_date')
                <p class="text-xs text-red-600">{{ $message }}</p>
            @enderror
        </div>

        <div class="min-w-0 space-y-1">
            <label for="reason" class="{{ $labelClass }}">
                Reason <span class="text-red-500">*</span>
            </label>
            <select id="reason" name="reason" required data-no-search class="{{ $fieldClass }}">
                @foreach([
                    'return' => 'Return',
                    'price' => 'Price Difference',
                    'damage' => 'Damage',
                    'shortage' => 'Shortage',
                    'other' => 'Other',
                ] as $value => $label)
                    <option value="{{ $value }}" @selected(old('reason', $item->reason) === $value)>{{ $label }}</option>
                @endforeach
            </select>
            @error('reason')
                <p class="text-xs text-red-600">{{ $message }}</p>
            @enderror
        </div>

        <div class="min-w-0 space-y-1">
            <label for="warehouse_id" class="{{ $labelClass }}">
                Warehouse
            </label>
            <select id="warehouse_id" name="warehouse_id" data-no-search class="{{ $fieldClass }}">
                <option value="">Select warehouse</option>
                @foreach($warehouses as $warehouse)
                    <option value="{{ $warehouse->id }}" @selected((string) old('warehouse_id') === (string) $warehouse->id)>{{ $warehouse->name }}</option>
                @endforeach
            </select>
            @error('warehouse_id')
                <p class="text-xs text-red-600">{{ $message }}</p>
            @enderror
        </div>
    </div>

    <label class="inline-flex items-center gap-2 text-sm text-slate-700">
        <input type="checkbox" name="affects_stock" value="1" @checked(old('affects_stock', true)) class="rounded border-gray-300 text-indigo-600 focus:ring-indigo-500">
        Affects stock (purchase return)
    </label>

    <div class="space-y-1">
        <label for="notes" class="{{ $labelClass }}">Notes</label>
        <textarea
            id="notes"
            name="notes"
            rows="3"
            placeholder="Optional remarks for this debit note"
            class="block w-full rounded-lg border border-gray-300 px-3 py-2 text-sm shadow-sm focus:border-indigo-500 focus:outline-none focus:ring-1 focus:ring-indigo-500"
        >{{ old('notes') }}</textarea>
    </div>

    @php
        $lineInputClass = 'block w-full min-h-[38px] rounded-md border-gray-300 px-2.5 py-2 text-xs font-mono shadow-sm focus:border-indigo-500 focus:ring-1 focus:ring-indigo-500';
        $lineSelectClass = 'block w-full min-h-[38px] rounded-md border-gray-300 bg-white px-2.5 py-2 text-xs font-medium text-slate-800 shadow-sm focus:border-indigo-500 focus:ring-1 focus:ring-indigo-500';
    @endphp
    <div
        class="overflow-hidden rounded-xl border border-slate-200"
        x-data="{
            rows: [{product_id:'',uom_id:'',quantity:1,unit_cost:0,tax_percent:0,description:''}],
            productCatalog: @js($productCatalog),
            blankRow() {
                return {product_id:'',uom_id:'',quantity:1,unit_cost:0,tax_percent:0,description:''};
            },
            lineTaxable(row) {
                return (Number(row.quantity) || 0) * (Number(row.unit_cost) || 0);
            },
            lineTaxAmount(row) {
                return Math.round(this.lineTaxable(row) * ((Number(row.tax_percent) || 0) / 100) * 100) / 100;
            },
            lineMrp(row) {
                return Math.round((this.lineTaxable(row) + this.lineTaxAmount(row)) * 100) / 100;
            },
            formatMoney(value) {
                return Number(value || 0).toLocaleString('en-IN', { minimumFractionDigits: 2, maximumFractionDigits: 2 });
            },
            onProductChange(row) {
                const product = this.productCatalog[String(row.product_id)] || null;
                if (!product) {
                    row.uom_id = '';
                    row.unit_cost = 0;
                    row.tax_percent = 0;
                    this.$nextTick(() => window.DmsSearchableSelect?.syncAll?.());
                    return;
                }
                row.uom_id = product.uom_id || '';
                row.unit_cost = Number(product.purchase_price) || 0;
                row.tax_percent = Number(product.tax_rate) || 0;
                this.$nextTick(() => {
                    row.uom_id = product.uom_id || '';
                    window.DmsSearchableSelect?.syncAll?.();
                });
            }
        }"
    >
        <div class="border-b border-slate-200 bg-slate-50 px-4 py-2.5 text-sm font-semibold text-slate-800">Line Items</div>
        <div class="overflow-x-auto">
            <table class="w-full min-w-[980px] border-collapse text-left text-xs">
                <thead class="border-b border-slate-200 bg-slate-50 text-[11px] font-semibold tracking-wider text-slate-600">
                    <tr>
                        <th class="p-3 min-w-[280px]">Product / Description</th>
                        <th class="p-3 min-w-[80px] w-24 text-center">UOM</th>
                        <th class="p-3 min-w-[100px] w-28 text-right">Qty *</th>
                        <th class="p-3 min-w-[120px] w-32 text-right">Unit Cost (₹) *</th>
                        <th class="p-3 min-w-[100px] w-24 text-right">Tax %</th>
                        <th class="p-3 min-w-[120px] w-32 text-right" title="(Qty × Unit Cost) + Tax">MRP (₹)</th>
                        <th class="p-3 min-w-[48px] w-12 text-center"></th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    <template x-for="(row, index) in rows" :key="index">
                        <tr class="align-top transition-colors hover:bg-slate-50/50">
                            <td class="p-3 min-w-[280px]">
                                <div class="space-y-2">
                                    <select
                                        :name="`items[${index}][product_id]`"
                                        x-model="row.product_id"
                                        @change="onProductChange(row)"
                                        class="{{ $lineSelectClass }}"
                                    >
                                        <option value="">Select product...</option>
                                        @foreach($products as $product)
                                            <option
                                                value="{{ $product->id }}"
                                                @if($product->sku) data-code="{{ $product->sku }}" data-subtext="Part No: {{ $product->sku }}" @endif
                                            >{{ $product->name }}@if($product->sku) ({{ $product->sku }})@endif</option>
                                        @endforeach
                                    </select>
                                    <input
                                        type="text"
                                        :name="`items[${index}][description]`"
                                        x-model="row.description"
                                        placeholder="Description"
                                        class="block w-full min-h-[34px] rounded-md border-gray-300 px-2.5 py-1.5 text-xs text-slate-700 shadow-sm focus:border-indigo-500 focus:ring-1 focus:ring-indigo-500"
                                    >
                                </div>
                            </td>
                            <td class="p-3 align-top">
                                <select
                                    :name="`items[${index}][uom_id]`"
                                    x-model="row.uom_id"
                                    data-no-search
                                    class="{{ $lineSelectClass }}"
                                >
                                    <option value="">—</option>
                                    @foreach($uoms as $uom)
                                        <option value="{{ $uom->id }}">{{ $uom->code }}</option>
                                    @endforeach
                                </select>
                            </td>
                            <td class="p-3 align-top">
                                <input
                                    type="number"
                                    step="0.0001"
                                    min="0"
                                    :name="`items[${index}][quantity]`"
                                    x-model="row.quantity"
                                    required
                                    class="{{ $lineInputClass }} text-right"
                                >
                            </td>
                            <td class="p-3 align-top">
                                <input
                                    type="number"
                                    step="0.01"
                                    min="0"
                                    :name="`items[${index}][unit_cost]`"
                                    x-model="row.unit_cost"
                                    required
                                    class="{{ $lineInputClass }} text-right"
                                >
                            </td>
                            <td class="p-3 align-top">
                                <input
                                    type="number"
                                    step="0.01"
                                    min="0"
                                    max="100"
                                    x-model="row.tax_percent"
                                    class="{{ $lineInputClass }} text-right"
                                    placeholder="0"
                                >
                                <input type="hidden" :name="`items[${index}][tax_amount]`" :value="lineTaxAmount(row)">
                            </td>
                            <td class="p-3 align-top pt-5 text-right font-mono text-sm font-bold whitespace-nowrap text-slate-900">
                                ₹<span x-text="formatMoney(lineMrp(row))">0.00</span>
                            </td>
                            <td class="p-3 align-top pt-4 text-center">
                                <button
                                    type="button"
                                    @click="rows.splice(index, 1)"
                                    x-show="rows.length > 1"
                                    class="inline-flex h-8 w-8 items-center justify-center rounded-md text-rose-500 transition hover:bg-rose-50 hover:text-rose-700"
                                    title="Remove row"
                                >
                                    <svg class="h-4 w-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16"/>
                                    </svg>
                                </button>
                            </td>
                        </tr>
                    </template>
                </tbody>
                <tfoot>
                    <tr class="border-t border-slate-200 bg-slate-50/60">
                        <td colspan="7" class="p-3">
                            <button
                                type="button"
                                @click="rows.push(blankRow())"
                                class="inline-flex items-center gap-1.5 rounded-lg border border-indigo-200/60 bg-indigo-50 px-3.5 py-2 text-xs font-semibold text-indigo-700 transition hover:bg-indigo-100 hover:text-indigo-800"
                            >
                                <svg class="h-4 w-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4"/>
                                </svg>
                                + Add Item
                            </button>
                        </td>
                    </tr>
                </tfoot>
            </table>
        </div>
    </div>

    <x-ui.button type="submit" variant="primary">Save Debit Note</x-ui.button>
</form>
</x-ui.card>

@push('scripts')
<script>
function debitNoteForm(config) {
    return {
        supplierId: config.initialSupplierId || '',
        purchaseInvoiceId: config.initialInvoiceId || '',
        invoices: Array.isArray(config.initialInvoices) ? config.initialInvoices : [],
        invoicesUrlTemplate: config.invoicesUrlTemplate || '',
        loadingInvoices: false,
        invoiceError: '',

        init() {
            if (this.supplierId && this.invoices.length === 0) {
                this.fetchSupplierInvoices(this.supplierId, true);
            }
        },

        async onSupplierChange() {
            this.purchaseInvoiceId = '';
            this.invoiceError = '';
            this.syncInvoiceSelectDisplay();

            if (!this.supplierId) {
                this.invoices = [];
                this.syncInvoiceSelectDisplay();
                return;
            }

            await this.fetchSupplierInvoices(this.supplierId, false);
        },

        async fetchSupplierInvoices(supplierId, preserveSelected) {
            if (!supplierId || !this.invoicesUrlTemplate) return;
            this.loadingInvoices = true;
            this.invoiceError = '';

            try {
                const url = this.invoicesUrlTemplate.replace('__SUPPLIER__', encodeURIComponent(supplierId));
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
                if (!preserveSelected || !this.invoices.some(i => String(i.id) === String(this.purchaseInvoiceId))) {
                    this.purchaseInvoiceId = '';
                }
            } catch (err) {
                console.error('Failed to load supplier purchase invoices:', err);
                this.invoices = [];
                this.purchaseInvoiceId = '';
                this.invoiceError = 'Failed to load purchase invoices for this supplier. Please try again.';
            } finally {
                this.loadingInvoices = false;
                this.$nextTick(() => this.syncInvoiceSelectDisplay());
            }
        },

        syncInvoiceSelectDisplay() {
            const sel = document.getElementById('purchase_invoice_id');
            if (!sel) return;
            sel.value = this.purchaseInvoiceId || '';
            sel.dispatchEvent(new CustomEvent('dms:select-value-updated', { bubbles: false }));
        }
    };
}
</script>
@endpush
@endsection

@push('scripts')
<script>
function debitNoteForm(config) {
    return {
        supplierId: config.supplierId || '',
        invoiceId: config.invoiceId || '',
        invoiceOptions: config.invoiceOptions || [],

        get partyInvoices() {
            if (!this.supplierId) return [];
            return this.invoiceOptions.filter((row) => String(row.supplier_id) === String(this.supplierId));
        },

        init() {
            this.rebuildInvoiceOptions(false);
        },

        onSupplierChange() {
            this.rebuildInvoiceOptions(true);
        },

        rebuildInvoiceOptions(resetIfInvalid) {
            const select = this.$refs.invoiceSelect;
            if (!select) return;

            const invoices = this.partyInvoices;
            const previous = String(this.invoiceId || '');
            const stillValid = invoices.some((row) => String(row.id) === previous);

            select.innerHTML = '';
            const blank = document.createElement('option');
            blank.value = '';
            blank.textContent = this.supplierId
                ? (invoices.length ? 'Select purchase invoice (optional)' : 'No invoices for this party')
                : 'Select party first';
            select.appendChild(blank);

            invoices.forEach((invoice) => {
                const option = document.createElement('option');
                option.value = invoice.id;
                option.textContent = invoice.label;
                select.appendChild(option);
            });

            if (resetIfInvalid && !stillValid) {
                this.invoiceId = '';
            } else if (stillValid) {
                this.invoiceId = previous;
            }

            select.value = this.invoiceId || '';
        },
    };
}
</script>
@endpush
