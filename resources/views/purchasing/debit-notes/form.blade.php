@extends('layouts.dms')
@section('title', 'Create Debit Note')
@section('content')
<x-ui.page-header title="Create Debit Note">
    <x-slot name="actions"><x-ui.button variant="secondary" :href="route('purchasing.debit-notes.index')">Back</x-ui.button></x-slot>
</x-ui.page-header>
<x-ui.card>
<form method="POST"
      action="{{ route('purchasing.debit-notes.store') }}"
      class="space-y-4"
      x-data="debitNoteForm({
          initialSupplierId: @js((string) old('supplier_id', $item->supplier_id ?? '')),
          initialInvoiceId: @js((string) old('purchase_invoice_id', $item->purchase_invoice_id ?? '')),
          initialInvoices: @js($invoices ?? []),
          invoicesUrlTemplate: @js(route('purchasing.debit-notes.supplier-purchase-invoices', ['supplier' => '__SUPPLIER__']))
      })">
    @csrf
    <div class="grid grid-cols-1 md:grid-cols-3 gap-4">
        <x-ui.select name="supplier_id" id="supplier_id" label="Supplier" x-model="supplierId" @change="onSupplierChange()" required>
            <option value="">Select supplier</option>
            @foreach($suppliers as $supplier)
                <option value="{{ $supplier->id }}" @selected((string) old('supplier_id', $item->supplier_id)===(string) $supplier->id)>{{ $supplier->name }}</option>
            @endforeach
        </x-ui.select>

        <div>
            <div class="flex items-center justify-between mb-1">
                <label for="purchase_invoice_id" class="block text-sm font-medium text-gray-700">Linked Purchase Invoice</label>
                <span x-show="loadingInvoices" x-cloak class="text-[11px] font-medium text-indigo-600">Loading...</span>
            </div>
            <select id="purchase_invoice_id"
                    name="purchase_invoice_id"
                    x-model="purchaseInvoiceId"
                    :disabled="!supplierId || loadingInvoices"
                    class="block w-full rounded-lg border-gray-300 shadow-sm text-sm focus:border-indigo-500 focus:ring-indigo-500 disabled:bg-gray-50 disabled:text-gray-500">
                <option value="" x-text="!supplierId ? 'Select supplier first' : (loadingInvoices ? 'Loading invoices...' : (invoices.length === 0 ? 'No eligible purchase invoices' : 'Optional — Select purchase invoice'))"></option>
                <template x-for="inv in invoices" :key="inv.id">
                    <option :value="inv.id" x-text="inv.label" :selected="String(inv.id) === String(purchaseInvoiceId)"></option>
                </template>
            </select>
            <p x-show="invoiceError" x-text="invoiceError" x-cloak class="mt-1 text-xs text-red-600"></p>
            <p x-show="supplierId && !loadingInvoices && !invoiceError && invoices.length === 0" x-cloak class="mt-1 text-xs text-amber-600">
                No eligible (non-cancelled) purchase invoices found for this supplier.
            </p>
            @error('purchase_invoice_id')
                <p class="mt-1 text-xs text-red-600">{{ $message }}</p>
            @enderror
        </div>

        <x-ui.input name="debit_note_date" label="Date" type="date" :value="old('debit_note_date', optional($item->debit_note_date)->toDateString() ?? now()->toDateString())" required />
        <x-ui.select name="reason" label="Reason" required>
            @foreach(['return','price','damage','shortage','other'] as $reason)
                <option value="{{ $reason }}" @selected(old('reason', $item->reason)===$reason)>{{ ucfirst($reason) }}</option>
            @endforeach
        </x-ui.select>
        <x-ui.select name="warehouse_id" label="Warehouse">
            <option value="">Default</option>
            @foreach($warehouses as $warehouse)
                <option value="{{ $warehouse->id }}" @selected(old('warehouse_id')==$warehouse->id)>{{ $warehouse->name }}</option>
            @endforeach
        </x-ui.select>
    </div>
    <label class="flex items-center gap-2 text-sm"><input type="checkbox" name="affects_stock" value="1" @checked(old('affects_stock', true)) class="rounded border-gray-300 text-indigo-600"> Affects stock (purchase return)</label>
    <div>
        <label class="block text-sm font-medium text-gray-700 mb-1">Notes</label>
        <textarea name="notes" rows="2" class="block w-full rounded-lg border-gray-300 text-sm">{{ old('notes') }}</textarea>
    </div>
    <div class="border rounded-xl overflow-hidden" x-data="{ rows: [{product_id:'',uom_id:'',quantity:1,unit_cost:0,tax_amount:0,description:''}] }">
        <div class="bg-slate-50 px-3 py-2 text-sm font-semibold">Lines</div>
        <div class="p-3 space-y-3">
            <template x-for="(row, index) in rows" :key="index">
                <div class="grid grid-cols-1 md:grid-cols-6 gap-2">
                    <select :name="`items[${index}][product_id]`" x-model="row.product_id" class="rounded-lg border-gray-300 text-sm">
                        <option value="">Product</option>
                        @foreach($products as $product)
                            <option value="{{ $product->id }}">{{ $product->name }}</option>
                        @endforeach
                    </select>
                    <select :name="`items[${index}][uom_id]`" x-model="row.uom_id" class="rounded-lg border-gray-300 text-sm">
                        <option value="">UOM</option>
                        @foreach($uoms as $uom)
                            <option value="{{ $uom->id }}">{{ $uom->code }}</option>
                        @endforeach
                    </select>
                    <input type="number" step="0.0001" :name="`items[${index}][quantity]`" x-model="row.quantity" class="rounded-lg border-gray-300 text-sm" placeholder="Qty" required>
                    <input type="number" step="0.01" :name="`items[${index}][unit_cost]`" x-model="row.unit_cost" class="rounded-lg border-gray-300 text-sm" placeholder="Cost" required>
                    <input type="number" step="0.01" :name="`items[${index}][tax_amount]`" x-model="row.tax_amount" class="rounded-lg border-gray-300 text-sm" placeholder="Tax">
                    <input type="text" :name="`items[${index}][description]`" x-model="row.description" class="rounded-lg border-gray-300 text-sm" placeholder="Description">
                </div>
            </template>
            <button type="button" class="text-sm font-medium text-indigo-600" @click="rows.push({product_id:'',uom_id:'',quantity:1,unit_cost:0,tax_amount:0,description:''})">+ Add line</button>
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
