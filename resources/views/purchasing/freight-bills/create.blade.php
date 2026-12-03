@extends('layouts.dms')
@section('title', 'New Freight Bill')
@section('content')
@php
    $invoiceDataMap = $invoices->mapWithKeys(fn ($inv) => [
        (string) $inv->id => [
            'supplier_id' => $inv->supplier_id,
            'supplier_name' => $inv->supplier?->name ?? '',
            'invoice_date' => $inv->invoice_date?->format('Y-m-d') ?? '',
        ],
    ]);
@endphp

<x-ui.page-header title="New Freight Bill">
    <x-slot name="actions"><x-ui.button variant="secondary" :href="route('purchasing.freight-bills.index')">Back</x-ui.button></x-slot>
</x-ui.page-header>

<x-ui.card>
    <form method="POST"
          action="{{ route('purchasing.freight-bills.store') }}"
          class="space-y-4"
          x-data="freightBillForm({
              invoicesMap: @js($invoiceDataMap),
              initialInvoiceId: @js((string) old('purchase_invoice_id', '')),
              initialPartyId: @js((string) old('party_id', '')),
              initialPurchaseDate: @js((string) old('purchase_date', ''))
          })">
        @csrf

        <div class="grid grid-cols-1 md:grid-cols-3 gap-4">
            <x-ui.input name="bill_date" label="Bill Date" type="date" :value="old('bill_date', now()->toDateString())" required />

            <div x-ref="partySelectHost" :class="isLinkedToInvoice ? 'pointer-events-none opacity-80' : ''">
                <x-ui.searchable-select
                    name="party_id"
                    label="Party Name"
                    :options="$parties"
                    :value="old('party_id')"
                    placeholder="Select party"
                    search-placeholder="Search party name..."
                    :allow-clear="true"
                    required
                />
            </div>

            <div>
                <x-ui.input
                    name="purchase_date"
                    label="Purchase Date"
                    type="date"
                    :value="old('purchase_date')"
                    x-model="purchaseDate"
                    x-bind:readonly="isLinkedToInvoice"
                    x-bind:class="isLinkedToInvoice ? 'bg-slate-50 text-slate-600 cursor-not-allowed' : ''"
                    required
                />
            </div>

            <x-ui.input name="transporter_name" label="Transporter" :value="old('transporter_name')" />
            <x-ui.input name="vehicle_no" label="Vehicle No" :value="old('vehicle_no')" />
            <x-ui.input name="lr_no" label="LR No" :value="old('lr_no')" />
            <x-ui.input name="amount" label="Amount" type="number" step="0.01" :value="old('amount')" required />
            <x-ui.input name="tax_amount" label="Tax" type="number" step="0.01" :value="old('tax_amount', 0)" />

            <div>
                <label for="purchase_invoice_id" class="block text-sm font-medium text-slate-700 mb-1">Link Purchase Invoice (optional)</label>
                <select id="purchase_invoice_id"
                        name="purchase_invoice_id"
                        x-model="selectedInvoiceId"
                        @change="onInvoiceChange()"
                        class="block w-full rounded-lg border-gray-300 text-sm focus:border-indigo-500 focus:ring-indigo-500">
                    <option value="">—</option>
                    @foreach($invoices as $inv)
                        <option value="{{ $inv->id }}" @selected((string) old('purchase_invoice_id') === (string) $inv->id)>
                            {{ $inv->invoice_no }} — {{ $inv->supplier?->name }}
                        </option>
                    @endforeach
                </select>
                @error('purchase_invoice_id')
                    <p class="mt-1 text-xs text-red-600">{{ $message }}</p>
                @enderror
            </div>
        </div>

        <div x-show="isLinkedToInvoice" x-cloak class="rounded-lg border border-indigo-200 bg-indigo-50 px-3 py-2 text-xs text-indigo-800 flex items-center gap-2">
            <svg class="w-4 h-4 text-indigo-600 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 16h-1v-4h-1m1-4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z" />
            </svg>
            <span>Party Name and Purchase Date are automatically synchronized from the linked Purchase Invoice. Clear the invoice selection to enter them manually.</span>
        </div>

        <div>
            <label class="block text-sm font-medium text-slate-700 mb-2">Allocation basis (how freight will be split across invoice lines when landed cost is generated)</label>
            @php $selected = old('allocation_basis', 'value'); @endphp
            <div class="flex flex-wrap gap-4 text-sm">
                @foreach([
                    'value' => 'By Value (line total ratio) — recommended for mixed goods',
                    'qty' => 'By Quantity',
                    'weight' => 'By Weight (needs item weight)',
                    'volume' => 'By Volume (needs item volume)',
                    'equal' => 'Equal split per line',
                    'manual' => 'Manual (enter per line during landed cost run)',
                ] as $key => $label)
                    <label class="flex items-center gap-2">
                        <input type="radio" name="allocation_basis" value="{{ $key }}" @checked($selected === $key) class="text-indigo-600">
                        <span>{{ $label }}</span>
                    </label>
                @endforeach
            </div>
        </div>

        <div>
            <label for="notes" class="block text-sm font-medium text-slate-700 mb-1">Notes</label>
            <textarea id="notes" name="notes" rows="2" class="block w-full rounded-lg border-gray-300 text-sm">{{ old('notes') }}</textarea>
        </div>

        <x-ui.button type="submit" variant="primary">Save Freight Bill</x-ui.button>
    </form>
</x-ui.card>

@push('scripts')
<script>
function freightBillForm(config) {
    return {
        invoicesMap: config.invoicesMap || {},
        selectedInvoiceId: config.initialInvoiceId || '',
        purchaseDate: config.initialPurchaseDate || '',
        isLinkedToInvoice: Boolean(config.initialInvoiceId && config.invoicesMap && config.invoicesMap[config.initialInvoiceId]),

        init() {
            if (this.isLinkedToInvoice) {
                this.$nextTick(() => this.applyInvoiceDetails(this.selectedInvoiceId));
            }
        },

        onInvoiceChange() {
            if (this.selectedInvoiceId && this.invoicesMap[this.selectedInvoiceId]) {
                this.isLinkedToInvoice = true;
                this.applyInvoiceDetails(this.selectedInvoiceId);
            } else {
                this.isLinkedToInvoice = false;
            }
        },

        applyInvoiceDetails(invoiceId) {
            const inv = this.invoicesMap[invoiceId];
            if (!inv) return;

            this.purchaseDate = inv.invoice_date || '';

            const selectEl = this.$refs.partySelectHost?.querySelector('[x-data]');
            const comp = selectEl && window.Alpine ? Alpine.$data(selectEl) : null;
            if (comp && inv.supplier_id) {
                const found = (comp.options || []).find(o => String(o.id) === String(inv.supplier_id));
                const opt = found || { id: String(inv.supplier_id), name: inv.supplier_name || '' };
                comp.selectedId = String(opt.id);
                comp.selectedName = opt.name;
                comp.searchQuery = opt.name;
                comp.isOpen = false;
            }
        }
    };
}
</script>
@endpush
@endsection