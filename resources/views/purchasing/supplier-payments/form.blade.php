@extends('layouts.dms')
@section('title', 'Record Supplier Payment')
@section('content')
@php
    $invoicePayload = collect($invoices)->map(fn ($inv) => [
        'id' => $inv->id,
        'supplier_id' => $inv->supplier_id,
        'invoice_no' => $inv->invoice_no,
        'grand_total' => (float) $inv->grand_total,
        'supplier_name' => $inv->supplier?->name,
    ])->values();
    $bankPayload = collect($bankAccounts)->map(fn ($acc) => [
        'account_number' => $acc['account_number'],
        'bank_name' => $acc['bank_name'] ?? '',
        'ifsc' => $acc['ifsc'] ?? '',
        'branch' => $acc['branch'] ?? ($acc['bank_branch'] ?? ''),
        'account_holder_name' => $acc['account_holder_name'] ?? '',
        'masked_account' => $acc['masked_account'] ?? '',
        'upi_id' => $acc['upi_id'] ?? '',
        'label' => $acc['label'] ?? ($acc['bank_name'].' · '.$acc['masked_account']),
    ])->values();
    $upiPayload = $bankPayload->filter(fn ($a) => filled($a['upi_id']))->values();
@endphp
<x-ui.page-header title="Record Supplier Payment">
    <x-slot name="actions"><x-ui.button variant="secondary" :href="route('purchasing.supplier-payments.index')">Back</x-ui.button></x-slot>
</x-ui.page-header>
<x-ui.card>
<form method="POST"
      action="{{ route('purchasing.supplier-payments.store') }}"
      class="space-y-4"
      x-data="supplierPaymentForm({
          supplierId: @js((string) old('supplier_id', $item->supplier_id ?? '')),
          invoiceId: @js((string) old('purchase_invoice_id', $item->purchase_invoice_id ?? '')),
          paymentDate: @js(old('payment_date', optional($item->payment_date)->toDateString() ?? now()->toDateString())),
          amount: @js((string) old('amount', '')),
          method: @js(old('method', $item->method ?? 'bank')),
          bankAccountNo: @js(old('bank_account_no', $item->bank_account_no ?? '')),
          upiId: @js(old('upi_id', '')),
          referenceNo: @js(old('reference_no', $item->reference_no ?? '')),
          chequeNumber: @js(old('cheque_number', $item->cheque_number ?? '')),
          chequeDate: @js(old('cheque_date', optional($item->cheque_date)->toDateString() ?? '')),
          invoices: @js($invoicePayload),
          banks: @js($bankPayload),
          upis: @js($upiPayload),
      })">
    @csrf
    <div class="grid grid-cols-1 md:grid-cols-3 gap-4">
        <div>
            <label class="block text-sm font-medium text-gray-700 mb-1">Supplier <span class="text-red-500">*</span></label>
            <select name="supplier_id" x-model="supplierId" @change="onSupplierChange()" required class="block w-full rounded-lg border-gray-300 text-sm focus:border-indigo-500 focus:ring-indigo-500">
                <option value="">Select supplier</option>
                @foreach($suppliers as $supplier)
                    <option value="{{ $supplier->id }}">{{ $supplier->name }}</option>
                @endforeach
            </select>
        </div>
        <div>
            <label class="block text-sm font-medium text-gray-700 mb-1">Purchase Invoice</label>
            <select name="purchase_invoice_id" x-model="invoiceId" @change="onInvoiceChange()" class="block w-full rounded-lg border-gray-300 text-sm focus:border-indigo-500 focus:ring-indigo-500">
                <option value="">Optional</option>
                <template x-for="inv in filteredInvoices" :key="inv.id">
                    <option :value="inv.id" x-text="`${inv.invoice_no} · ₹${Number(inv.grand_total).toLocaleString('en-IN', {minimumFractionDigits: 2})}`"></option>
                </template>
            </select>
            <p class="mt-1 text-xs text-slate-500" x-show="supplierId && filteredInvoices.length === 0" x-cloak>No posted invoices for this supplier.</p>
            <p class="mt-1 text-xs text-slate-500" x-show="!supplierId" x-cloak>Select a supplier to load their invoices.</p>
        </div>
        <x-ui.input name="payment_date" label="Payment Date" type="date" x-model="paymentDate" :value="old('payment_date', optional($item->payment_date)->toDateString() ?? now()->toDateString())" required />
        <x-ui.input name="amount" label="Amount" type="number" step="0.01" min="0.01" x-model="amount" :value="old('amount')" required />
        <div>
            <label class="block text-sm font-medium text-gray-700 mb-1">Method <span class="text-red-500">*</span></label>
            <select name="method" x-model="method" required class="block w-full rounded-lg border-gray-300 text-sm focus:border-indigo-500 focus:ring-indigo-500">
                @foreach(['cash','upi','bank','cheque','other'] as $method)
                    <option value="{{ $method }}">{{ $method === 'upi' ? 'UPI' : ucfirst($method) }}</option>
                @endforeach
            </select>
        </div>

        <div x-show="needsBank()" x-cloak class="md:col-span-3 space-y-3 rounded-xl border border-slate-200 bg-slate-50/70 p-4">
            <div>
                <label for="bank_account_no" class="block text-sm font-medium text-gray-700 mb-1">
                    Bank Account <span class="text-red-500">*</span>
                </label>
                @if($bankAccounts->isNotEmpty())
                    <select id="bank_account_no"
                            name="bank_account_no"
                            x-model="bankAccountNo"
                            :required="needsBank()"
                            :disabled="!needsBank()"
                            class="block w-full rounded-lg border-gray-300 text-sm focus:border-indigo-500 focus:ring-indigo-500">
                        <option value="">Select bank account</option>
                        <template x-for="acc in banks" :key="acc.account_number">
                            <option :value="acc.account_number" x-text="acc.label"></option>
                        </template>
                    </select>
                @else
                    <div class="rounded-lg border border-amber-200 bg-amber-50 px-3 py-2 text-xs text-amber-800">
                        No active company bank accounts configured.
                        <a href="{{ $bankSetupUrl }}" class="font-semibold underline hover:text-amber-900">Configure Company Bank Accounts</a>
                    </div>
                @endif
                @error('bank_account_no')
                    <p class="mt-1 text-xs text-red-600">{{ $message }}</p>
                @enderror
            </div>
            <div x-show="selectedBank" x-cloak class="rounded-lg border border-indigo-100 bg-white p-3 text-sm text-slate-700 space-y-1">
                <p class="text-xs font-semibold uppercase tracking-wider text-indigo-800">Bank details</p>
                <p><span class="text-slate-500">Bank:</span> <span x-text="selectedBank?.bank_name || '—'"></span></p>
                <p><span class="text-slate-500">Account holder:</span> <span x-text="selectedBank?.account_holder_name || '—'"></span></p>
                <p><span class="text-slate-500">A/C No:</span> <span x-text="selectedBank?.account_number || '—'"></span></p>
                <p><span class="text-slate-500">IFSC:</span> <span x-text="selectedBank?.ifsc || '—'"></span></p>
                <p><span class="text-slate-500">Branch:</span> <span x-text="selectedBank?.branch || '—'"></span></p>
            </div>
        </div>

        <div x-show="method === 'upi'" x-cloak class="md:col-span-3 space-y-3 rounded-xl border border-slate-200 bg-slate-50/70 p-4">
            <div>
                <label class="block text-sm font-medium text-gray-700 mb-1">UPI ID <span class="text-red-500">*</span></label>
                <select name="upi_id" x-model="upiId" :required="method === 'upi'" class="block w-full rounded-lg border-gray-300 text-sm focus:border-indigo-500 focus:ring-indigo-500">
                    <option value="">Select UPI ID</option>
                    <template x-for="upi in upis" :key="upi.upi_id">
                        <option :value="upi.upi_id" x-text="`${upi.upi_id}${upi.bank_name ? ' — ' + upi.bank_name : ''}`"></option>
                    </template>
                </select>
                <p class="mt-1 text-xs text-slate-500" x-show="upis.length === 0" x-cloak>No UPI IDs configured on company bank accounts.</p>
                @error('upi_id')
                    <p class="mt-1 text-xs text-red-600">{{ $message }}</p>
                @enderror
            </div>
            <div x-show="selectedUpi" x-cloak class="rounded-lg border border-indigo-100 bg-white p-3 text-sm text-slate-700 space-y-1">
                <p class="text-xs font-semibold uppercase tracking-wider text-indigo-800">UPI details</p>
                <p><span class="text-slate-500">UPI ID:</span> <span x-text="selectedUpi?.upi_id || '—'"></span></p>
                <p><span class="text-slate-500">Linked bank:</span> <span x-text="selectedUpi?.bank_name || '—'"></span></p>
            </div>
        </div>

        <div x-show="showsReference()" x-cloak>
            <label for="reference_no" class="block text-sm font-medium text-gray-700 mb-1">
                <span x-text="method === 'bank' ? 'Transaction Reference / UTR No' : (method === 'upi' ? 'UPI Transaction Reference' : 'Reference No')">Transaction Reference / UTR No</span>
                <span x-show="needsReference()" class="text-red-500">*</span>
            </label>
            <input id="reference_no"
                   type="text"
                   name="reference_no"
                   x-model="referenceNo"
                   :required="needsReference()"
                   :disabled="!showsReference()"
                   maxlength="80"
                   placeholder="Enter UTR / Transaction Reference"
                   class="block w-full rounded-lg border-gray-300 text-sm focus:border-indigo-500 focus:ring-indigo-500" />
            @error('reference_no')
                <p class="mt-1 text-xs text-red-600">{{ $message }}</p>
            @enderror
        </div>
        <div x-show="isCheque()" x-cloak>
            <label for="cheque_number" class="block text-sm font-medium text-gray-700 mb-1">
                Cheque Number <span class="text-red-500">*</span>
            </label>
            <input id="cheque_number"
                   type="text"
                   name="cheque_number"
                   x-model="chequeNumber"
                   :required="isCheque()"
                   :disabled="!isCheque()"
                   maxlength="50"
                   placeholder="Enter cheque number"
                   class="block w-full rounded-lg border-gray-300 text-sm focus:border-indigo-500 focus:ring-indigo-500" />
            @error('cheque_number')
                <p class="mt-1 text-xs text-red-600">{{ $message }}</p>
            @enderror
        </div>
        <div x-show="isCheque()" x-cloak>
            <label for="cheque_date" class="block text-sm font-medium text-gray-700 mb-1">
                Cheque Date <span class="text-red-500">*</span>
            </label>
            <input id="cheque_date"
                   type="date"
                   name="cheque_date"
                   x-model="chequeDate"
                   :required="isCheque()"
                   :disabled="!isCheque()"
                   class="block w-full rounded-lg border-gray-300 text-sm focus:border-indigo-500 focus:ring-indigo-500" />
            @error('cheque_date')
                <p class="mt-1 text-xs text-red-600">{{ $message }}</p>
            @enderror
        </div>
    </div>
    <div>
        <label class="block text-sm font-medium text-gray-700 mb-1">Notes</label>
        <textarea name="notes" rows="2" class="block w-full rounded-lg border-gray-300 text-sm">{{ old('notes') }}</textarea>
    </div>
    <x-ui.button type="submit" variant="primary" x-bind:disabled="!isValid()" x-bind:class="{ 'opacity-50 cursor-not-allowed': !isValid() }">Save Payment</x-ui.button>
</form>
</x-ui.card>

<script>
function supplierPaymentForm(config) {
    return {
        supplierId: config.supplierId || '',
        invoiceId: config.invoiceId || '',
        paymentDate: config.paymentDate || '',
        amount: config.amount || '',
        method: config.method || 'bank',
        bankAccountNo: config.bankAccountNo || '',
        upiId: config.upiId || '',
        referenceNo: config.referenceNo || '',
        chequeNumber: config.chequeNumber || '',
        chequeDate: config.chequeDate || '',
        invoices: config.invoices || [],
        banks: config.banks || [],
        upis: config.upis || [],
        get filteredInvoices() {
            if (!this.supplierId) return [];
            return this.invoices.filter(inv => String(inv.supplier_id) === String(this.supplierId));
        },
        get selectedBank() {
            return this.banks.find(b => String(b.account_number) === String(this.bankAccountNo)) || null;
        },
        get selectedUpi() {
            return this.upis.find(u => String(u.upi_id) === String(this.upiId)) || null;
        },
        needsBank() { return ['bank', 'cheque'].includes(this.method); },
        showsReference() { return ['bank', 'upi', 'other'].includes(this.method); },
        needsReference() { return ['bank', 'upi'].includes(this.method); },
        isCheque() { return this.method === 'cheque'; },
        isValid() {
            if (!this.supplierId || !this.paymentDate || !(parseFloat(this.amount) > 0)) return false;
            if (this.needsBank() && !this.bankAccountNo) return false;
            if (this.method === 'upi' && !this.upiId) return false;
            if (this.needsReference() && !String(this.referenceNo || '').trim()) return false;
            if (this.isCheque() && (!String(this.chequeNumber || '').trim() || !this.chequeDate)) return false;
            return true;
        },
        onSupplierChange() {
            const stillValid = this.filteredInvoices.some(inv => String(inv.id) === String(this.invoiceId));
            if (!stillValid) {
                this.invoiceId = '';
            }
            if (this.filteredInvoices.length === 1) {
                this.invoiceId = String(this.filteredInvoices[0].id);
                this.onInvoiceChange();
            }
        },
        onInvoiceChange() {
            const inv = this.invoices.find(i => String(i.id) === String(this.invoiceId));
            if (inv && (!this.amount || this.amount === '0')) {
                this.amount = String(inv.grand_total);
            }
        },
        init() {
            if (this.invoiceId) {
                const inv = this.invoices.find(i => String(i.id) === String(this.invoiceId));
                if (inv) this.supplierId = String(inv.supplier_id);
            }
            this.onSupplierChange();
        },
    };
}
</script>
@endsection
