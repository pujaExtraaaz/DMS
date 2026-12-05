@extends('layouts.dms')
@section('title', 'Edit '.$voucherType->label())
@section('content')
@php
    $fieldClass = 'block w-full rounded-lg border-gray-300 text-sm shadow-sm focus:border-indigo-500 focus:ring-indigo-500';
    $isJournal = $type === 'journal';
    $isContra = $type === 'contra';
    $defaults = $defaults ?? [];
@endphp
<x-ui.page-header :title="'Edit '.$voucher->voucher_number" :description="$company->name.' · '.$branch->code.' · '.$year->name">
    <x-slot name="actions">
        <x-ui.button variant="secondary" :href="route('receivables.vouchers.show', ['type' => $type, 'voucher' => $voucher])">Back</x-ui.button>
    </x-slot>
</x-ui.page-header>

<x-ui.card>
<form
    method="POST"
    action="{{ route('receivables.vouchers.update', ['type' => $type, 'voucher' => $voucher]) }}"
    class="space-y-5"
    @if($isJournal)
        x-data="{
            rows: @js(old('entries', $defaults['entries'] ?? [
                ['ledger_id' => '', 'debit' => '', 'credit' => '', 'narration' => ''],
                ['ledger_id' => '', 'debit' => '', 'credit' => '', 'narration' => ''],
            ]))
        }"
    @endif
>
    @csrf
    @method('PUT')

    <div class="grid grid-cols-1 gap-4 md:grid-cols-3">
        <div>
            <label class="mb-1 block text-sm font-medium text-slate-700">Voucher Date <span class="text-rose-500">*</span></label>
            <input type="date" name="voucher_date" value="{{ old('voucher_date', $defaultDate) }}" required class="{{ $fieldClass }}">
            @error('voucher_date')<p class="mt-1 text-xs text-rose-600">{{ $message }}</p>@enderror
        </div>
        <div>
            <label class="mb-1 block text-sm font-medium text-slate-700">Voucher Number</label>
            <input type="text" value="{{ $nextNumber }}" readonly class="{{ $fieldClass }} bg-slate-50 text-slate-500">
        </div>
        <div>
            <label class="mb-1 block text-sm font-medium text-slate-700">Reference</label>
            <input type="text" name="reference_number" value="{{ old('reference_number', $voucher->reference_number) }}" maxlength="50" class="{{ $fieldClass }}">
        </div>
    </div>

    <div>
        <label class="mb-1 block text-sm font-medium text-slate-700">Narration</label>
        <textarea name="narration" rows="2" maxlength="1000" class="{{ $fieldClass }}">{{ old('narration', $voucher->narration) }}</textarea>
    </div>

    @if($isContra)
        <div class="grid grid-cols-1 gap-4 md:grid-cols-3">
            <div>
                <label class="mb-1 block text-sm font-medium text-slate-700">From (Cash/Bank) <span class="text-rose-500">*</span></label>
                <select name="from_ledger_id" required class="{{ $fieldClass }}">
                    <option value="">Select ledger</option>
                    @foreach($cashBankLedgers as $ledger)
                        <option value="{{ $ledger->id }}" @selected((string) old('from_ledger_id', $defaults['from_ledger_id'] ?? '') === (string) $ledger->id)>{{ $ledger->name }}</option>
                    @endforeach
                </select>
                @error('from_ledger_id')<p class="mt-1 text-xs text-rose-600">{{ $message }}</p>@enderror
            </div>
            <div>
                <label class="mb-1 block text-sm font-medium text-slate-700">To (Cash/Bank) <span class="text-rose-500">*</span></label>
                <select name="to_ledger_id" required class="{{ $fieldClass }}">
                    <option value="">Select ledger</option>
                    @foreach($cashBankLedgers as $ledger)
                        <option value="{{ $ledger->id }}" @selected((string) old('to_ledger_id', $defaults['to_ledger_id'] ?? '') === (string) $ledger->id)>{{ $ledger->name }}</option>
                    @endforeach
                </select>
            </div>
            <div>
                <label class="mb-1 block text-sm font-medium text-slate-700">Amount <span class="text-rose-500">*</span></label>
                <input type="number" step="0.01" min="0.01" name="amount" value="{{ old('amount', $defaults['amount'] ?? '') }}" required class="{{ $fieldClass }}">
                @error('amount')<p class="mt-1 text-xs text-rose-600">{{ $message }}</p>@enderror
            </div>
        </div>
    @elseif($isJournal)
        <div class="overflow-hidden rounded-xl border border-slate-200">
            <div class="border-b border-slate-200 bg-slate-50 px-4 py-2.5 text-sm font-semibold text-slate-800">Journal Lines</div>
            <div class="overflow-x-auto">
                <table class="min-w-full text-sm">
                    <thead class="bg-slate-50 text-xs font-semibold uppercase tracking-wide text-slate-500">
                        <tr>
                            <th class="px-3 py-2 text-left">Ledger</th>
                            <th class="px-3 py-2 text-right w-36">Debit</th>
                            <th class="px-3 py-2 text-right w-36">Credit</th>
                            <th class="px-3 py-2 text-left">Line Narration</th>
                            <th class="px-3 py-2 w-12"></th>
                        </tr>
                    </thead>
                    <tbody>
                        <template x-for="(row, index) in rows" :key="index">
                            <tr class="border-t border-slate-100">
                                <td class="px-3 py-2">
                                    <select :name="`entries[${index}][ledger_id]`" x-model="row.ledger_id" class="{{ $fieldClass }}">
                                        <option value="">Select ledger</option>
                                        @foreach($allLedgers as $ledger)
                                            <option value="{{ $ledger->id }}">{{ $ledger->name }}</option>
                                        @endforeach
                                    </select>
                                </td>
                                <td class="px-3 py-2">
                                    <input type="number" step="0.01" min="0" :name="`entries[${index}][debit]`" x-model="row.debit" class="{{ $fieldClass }} text-right">
                                </td>
                                <td class="px-3 py-2">
                                    <input type="number" step="0.01" min="0" :name="`entries[${index}][credit]`" x-model="row.credit" class="{{ $fieldClass }} text-right">
                                </td>
                                <td class="px-3 py-2">
                                    <input type="text" :name="`entries[${index}][narration]`" x-model="row.narration" class="{{ $fieldClass }}">
                                </td>
                                <td class="px-3 py-2 text-center">
                                    <button type="button" class="text-rose-500 hover:text-rose-700" x-show="rows.length > 2" @click="rows.splice(index, 1)">✕</button>
                                </td>
                            </tr>
                        </template>
                    </tbody>
                </table>
            </div>
            <div class="border-t border-slate-200 bg-slate-50/70 px-4 py-3">
                <button type="button" class="text-sm font-medium text-indigo-600 hover:text-indigo-800" @click="rows.push({ledger_id:'',debit:'',credit:'',narration:''})">+ Add line</button>
            </div>
        </div>
        @error('entries')<p class="text-xs text-rose-600">{{ $message }}</p>@enderror
    @else
        <div class="grid grid-cols-1 gap-4 md:grid-cols-3">
            <div>
                <label class="mb-1 block text-sm font-medium text-slate-700">
                    {{ $type === 'receipt' ? 'Party (Customer/Supplier)' : 'Party / Payee Ledger' }}
                    <span class="text-rose-500">*</span>
                </label>
                <select name="party_ledger_id" required class="{{ $fieldClass }}">
                    <option value="">Select party ledger</option>
                    @foreach($partyLedgers as $ledger)
                        <option value="{{ $ledger->id }}" @selected((string) old('party_ledger_id', $defaults['party_ledger_id'] ?? '') === (string) $ledger->id)>{{ $ledger->name }}</option>
                    @endforeach
                </select>
                @error('party_ledger_id')<p class="mt-1 text-xs text-rose-600">{{ $message }}</p>@enderror
                @if($partyLedgers->isEmpty())
                    <p class="mt-1 text-xs text-amber-700">No party ledgers found. Sync parties from Masters / Books first.</p>
                @endif
            </div>
            <div>
                <label class="mb-1 block text-sm font-medium text-slate-700">Cash / Bank Ledger <span class="text-rose-500">*</span></label>
                <select name="cash_bank_ledger_id" required class="{{ $fieldClass }}">
                    <option value="">Select cash/bank</option>
                    @foreach($cashBankLedgers as $ledger)
                        <option value="{{ $ledger->id }}" @selected((string) old('cash_bank_ledger_id', $defaults['cash_bank_ledger_id'] ?? '') === (string) $ledger->id)>{{ $ledger->name }}</option>
                    @endforeach
                </select>
                @if($cashBankLedgers->isEmpty())
                    <p class="mt-1 text-xs text-amber-700">No cash/bank ledgers found for this company.</p>
                @endif
            </div>
            <div>
                <label class="mb-1 block text-sm font-medium text-slate-700">Amount <span class="text-rose-500">*</span></label>
                <input type="number" step="0.01" min="0.01" name="amount" value="{{ old('amount', $defaults['amount'] ?? '') }}" required class="{{ $fieldClass }}">
                @error('amount')<p class="mt-1 text-xs text-rose-600">{{ $message }}</p>@enderror
            </div>
        </div>
    @endif

    <div class="flex flex-wrap items-center gap-2 pt-2">
        <button type="submit" name="action" value="draft" class="inline-flex items-center rounded-lg border border-slate-300 bg-white px-4 py-2 text-sm font-semibold text-slate-700 hover:bg-slate-50">
            Update Draft
        </button>
        <button type="submit" name="action" value="post" class="inline-flex items-center rounded-lg bg-indigo-600 px-4 py-2 text-sm font-semibold text-white hover:bg-indigo-700">
            Post {{ $voucherType->label() }}
        </button>
    </div>
</form>
</x-ui.card>
@endsection
