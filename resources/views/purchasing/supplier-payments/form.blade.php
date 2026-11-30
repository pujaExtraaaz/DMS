@extends('layouts.dms')
@section('title', 'Record Supplier Payment')
@section('content')
<x-ui.page-header title="Record Supplier Payment">
    <x-slot name="actions"><x-ui.button variant="secondary" :href="route('purchasing.supplier-payments.index')">Back</x-ui.button></x-slot>
</x-ui.page-header>
<x-ui.card>
<form method="POST"
      action="{{ route('purchasing.supplier-payments.store') }}"
      class="space-y-4"
      x-data="{
          supplierId: @js((string) old('supplier_id', $item->supplier_id ?? '')),
          paymentDate: @js(old('payment_date', optional($item->payment_date)->toDateString() ?? now()->toDateString())),
          amount: @js((string) old('amount', '')),
          method: @js(old('method', $item->method ?? 'bank')),
          bankAccountNo: @js(old('bank_account_no', $item->bank_account_no ?? '')),
          referenceNo: @js(old('reference_no', $item->reference_no ?? '')),
          chequeNumber: @js(old('cheque_number', $item->cheque_number ?? '')),
          chequeDate: @js(old('cheque_date', optional($item->cheque_date)->toDateString() ?? '')),
          needsBank() { return ['bank', 'cheque'].includes(this.method); },
          showsBank() { return ['bank', 'cheque', 'upi'].includes(this.method); },
          showsReference() { return ['bank', 'upi', 'other'].includes(this.method); },
          needsReference() { return ['bank', 'upi'].includes(this.method); },
          isCheque() { return this.method === 'cheque'; },
          isValid() {
              if (!this.supplierId || !this.paymentDate || !(parseFloat(this.amount) > 0)) return false;
              if (this.needsBank() && !this.bankAccountNo) return false;
              if (this.needsReference() && !this.referenceNo.trim()) return false;
              if (this.isCheque() && (!this.chequeNumber.trim() || !this.chequeDate)) return false;
              return true;
          }
      }">
    @csrf
    <div class="grid grid-cols-1 md:grid-cols-3 gap-4">
        <x-ui.select name="supplier_id" label="Supplier" x-model="supplierId" required>
            <option value="">Select supplier</option>
            @foreach($suppliers as $supplier)
                <option value="{{ $supplier->id }}" @selected(old('supplier_id', $item->supplier_id)==$supplier->id)>{{ $supplier->name }}</option>
            @endforeach
        </x-ui.select>
        <x-ui.select name="purchase_invoice_id" label="Purchase Invoice">
            <option value="">Optional</option>
            @foreach($invoices as $invoice)
                <option value="{{ $invoice->id }}" @selected(old('purchase_invoice_id', $item->purchase_invoice_id)==$invoice->id)>{{ $invoice->invoice_no }} · {{ $invoice->supplier?->name }} · ₹{{ number_format($invoice->grand_total, 2) }}</option>
            @endforeach
        </x-ui.select>
        <x-ui.input name="payment_date" label="Payment Date" type="date" x-model="paymentDate" :value="old('payment_date', optional($item->payment_date)->toDateString() ?? now()->toDateString())" required />
        <x-ui.input name="amount" label="Amount" type="number" step="0.01" min="0.01" x-model="amount" :value="old('amount')" required />
        <x-ui.select name="method" label="Method" x-model="method" required>
            @foreach(['cash','upi','bank','cheque','other'] as $method)
                <option value="{{ $method }}" @selected(old('method', $item->method)===$method)>{{ $method === 'upi' ? 'UPI' : ucfirst($method) }}</option>
            @endforeach
        </x-ui.select>
        <div x-show="showsBank()" x-cloak>
            <label for="bank_account_no" class="block text-sm font-medium text-gray-700 mb-1">
                Bank Account
                <span x-show="needsBank()" class="text-red-500">*</span>
                <span x-show="method === 'upi'" class="text-xs font-normal text-gray-500">(Optional)</span>
            </label>
            @if($bankAccounts->isNotEmpty())
                <select id="bank_account_no"
                        name="bank_account_no"
                        x-model="bankAccountNo"
                        :required="needsBank()"
                        :disabled="!showsBank()"
                        class="block w-full rounded-lg border-gray-300 text-sm focus:border-indigo-500 focus:ring-indigo-500">
                    <option value="">Select bank account</option>
                    @foreach($bankAccounts as $acc)
                        <option value="{{ $acc['account_number'] }}" @selected(old('bank_account_no', $item->bank_account_no) === $acc['account_number'])>
                            {{ $acc['label'] }}@if($acc['upi_id'] ?? false) (UPI: {{ $acc['upi_id'] }})@endif
                        </option>
                    @endforeach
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
@endsection
