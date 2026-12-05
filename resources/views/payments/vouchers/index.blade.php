@extends('layouts.dms')
@section('title', $voucherType->label().' Vouchers')
@section('content')
@php
    $pageTitle = $voucherType->label().' Vouchers';
    $pageDesc = $company->name.' · '.$year->name;
@endphp
<x-ui.page-header :title="$pageTitle" :description="$pageDesc">
    <x-slot name="actions">
        <x-ui.button variant="primary" :href="route('receivables.vouchers.create', $type)">+ New {{ $voucherType->label() }}</x-ui.button>
    </x-slot>
</x-ui.page-header>

<x-ui.report-filters
    :date-from="$dateFrom ?? request('date_from')"
    :date-to="$dateTo ?? request('date_to')"
    search-placeholder="Search number, narration, reference..."
    :search-value="$filters['search'] ?? request('search')"
    :reset-url="route('receivables.vouchers.index', $type)"
    :filters-open="request()->anyFilled(['date_from','date_to','ledger_id','search','q'])"
>
    <div class="min-w-[180px] shrink-0">
        <label class="mb-1 block text-[11px] font-semibold text-slate-600">Ledger</label>
        <select
            name="ledger_id"
            class="box-border h-9 w-full min-w-[180px] rounded-lg border border-slate-300 bg-white px-2.5 text-xs text-slate-700 shadow-xs focus:border-indigo-500 focus:outline-none focus:ring-1 focus:ring-indigo-500"
        >
            <option value="">All Ledgers</option>
            @foreach($ledgers ?? [] as $ledger)
                <option value="{{ $ledger->id }}" @selected((string) ($filters['ledger_id'] ?? request('ledger_id')) === (string) $ledger->id)>
                    {{ $ledger->name }}
                </option>
            @endforeach
        </select>
    </div>
</x-ui.report-filters>

<x-ui.card>
    <div class="overflow-x-auto">
        <table class="min-w-full divide-y divide-slate-200 text-sm">
            <thead class="bg-slate-50 text-left text-xs font-semibold uppercase tracking-wide text-slate-500">
                <tr>
                    <th class="px-4 py-3">Date</th>
                    <th class="px-4 py-3">Number</th>
                    <th class="px-4 py-3">Ledgers</th>
                    <th class="px-4 py-3">Narration</th>
                    <th class="px-4 py-3 text-right">Debit</th>
                    <th class="px-4 py-3 text-right">Credit</th>
                    <th class="px-4 py-3">Status</th>
                    <th class="px-4 py-3 text-right">Actions</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-slate-100">
                @forelse($vouchers as $voucher)
                    <tr class="hover:bg-slate-50/70">
                        <td class="px-4 py-3 text-slate-700">{{ $voucher->voucher_date?->format('d M Y') }}</td>
                        <td class="px-4 py-3">
                            <a href="{{ route('receivables.vouchers.show', ['type' => $type, 'voucher' => $voucher]) }}" class="font-medium text-indigo-600 hover:text-indigo-800">
                                {{ $voucher->voucher_number }}
                            </a>
                        </td>
                        <td class="px-4 py-3 text-slate-600">{{ $voucher->ledgerSummary() }}</td>
                        <td class="px-4 py-3 text-slate-600">{{ $voucher->narration ?: '—' }}</td>
                        <td class="px-4 py-3 text-right font-mono text-slate-800">{{ $voucher->total_debit }}</td>
                        <td class="px-4 py-3 text-right font-mono text-slate-800">{{ $voucher->total_credit }}</td>
                        <td class="px-4 py-3">
                            <x-ui.badge :variant="$voucher->isCancelled() ? 'red' : ($voucher->isPosted() ? 'emerald' : 'gray')">
                                {{ $voucher->status->label() }}
                            </x-ui.badge>
                        </td>
                        <td class="px-4 py-3 text-right">
                            <div class="inline-flex flex-nowrap items-center justify-end gap-1 whitespace-nowrap">
                                <x-ui.button variant="secondary" size="sm" :href="route('receivables.vouchers.show', ['type' => $type, 'voucher' => $voucher])">View</x-ui.button>
                                @unless($voucher->isCancelled())
                                    <x-ui.button variant="secondary" size="sm" :href="route('receivables.vouchers.edit', ['type' => $type, 'voucher' => $voucher])">Edit</x-ui.button>
                                    <form method="POST" action="{{ route('receivables.vouchers.destroy', ['type' => $type, 'voucher' => $voucher]) }}" class="inline" onsubmit="return confirm(@js($voucher->isDraft() ? 'Delete this draft?' : 'Delete this posted entry?'));">
                                        @csrf
                                        @method('DELETE')
                                        <x-ui.button type="submit" variant="secondary" size="sm">Delete</x-ui.button>
                                    </form>
                                @endunless
                            </div>
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="8" class="px-4 py-10">
                            <x-ui.empty-state :title="'No '.$voucherType->label().' vouchers'" description="Create one to get started." />
                        </td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>

    @if($vouchers->hasPages())
        <div class="mt-4">{{ $vouchers->links() }}</div>
    @endif
</x-ui.card>
@endsection
