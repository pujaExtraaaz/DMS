@extends('layouts.dms')
@section('title', $voucher->voucher_number)
@section('content')
<x-ui.page-header :title="$voucher->voucher_number" :description="$voucherType->label().' · '.$company->name">
    <x-slot name="actions">
        <x-ui.button variant="secondary" :href="route('receivables.vouchers.index', $type)">Back</x-ui.button>
        @unless($voucher->isCancelled())
            <x-ui.button variant="secondary" :href="route('receivables.vouchers.edit', ['type' => $type, 'voucher' => $voucher])">Edit</x-ui.button>
            <form method="POST" action="{{ route('receivables.vouchers.destroy', ['type' => $type, 'voucher' => $voucher]) }}" onsubmit="return confirm(@js($voucher->isDraft() ? 'Delete this draft '.strtolower($voucherType->label()).'?' : 'Delete this posted '.strtolower($voucherType->label()).'?'));">
                @csrf
                @method('DELETE')
                <x-ui.button type="submit" variant="secondary">Delete</x-ui.button>
            </form>
        @endunless
        <x-ui.button variant="primary" :href="route('receivables.vouchers.create', $type)">+ New {{ $voucherType->label() }}</x-ui.button>
    </x-slot>
</x-ui.page-header>

<div class="mb-4 grid grid-cols-1 gap-4 md:grid-cols-4">
    <x-ui.stat-card label="Date" :value="$voucher->voucher_date?->format('d M Y') ?? '—'" accent="indigo" />
    <x-ui.stat-card label="Status" :value="$voucher->status->label()" accent="{{ $voucher->isPosted() ? 'emerald' : 'gray' }}" />
    <x-ui.stat-card label="Debit" :value="'₹'.$voucher->total_debit" accent="blue" />
    <x-ui.stat-card label="Credit" :value="'₹'.$voucher->total_credit" accent="violet" />
</div>

<x-ui.card title="Details">
    <dl class="grid grid-cols-1 gap-3 text-sm md:grid-cols-2">
        <div>
            <dt class="text-xs font-semibold uppercase tracking-wide text-slate-400">Reference</dt>
            <dd class="mt-0.5 text-slate-800">{{ $voucher->reference_number ?: '—' }}</dd>
        </div>
        <div>
            <dt class="text-xs font-semibold uppercase tracking-wide text-slate-400">Branch</dt>
            <dd class="mt-0.5 text-slate-800">{{ $voucher->branch?->name ?: '—' }}</dd>
        </div>
        <div class="md:col-span-2">
            <dt class="text-xs font-semibold uppercase tracking-wide text-slate-400">Narration</dt>
            <dd class="mt-0.5 text-slate-800">{{ $voucher->narration ?: '—' }}</dd>
        </div>
    </dl>
</x-ui.card>

<x-ui.card title="Entries" class="mt-4">
    <div class="overflow-x-auto">
        <table class="min-w-full divide-y divide-slate-200 text-sm">
            <thead class="bg-slate-50 text-left text-xs font-semibold uppercase tracking-wide text-slate-500">
                <tr>
                    <th class="px-4 py-3">Ledger</th>
                    <th class="px-4 py-3 text-right">Debit</th>
                    <th class="px-4 py-3 text-right">Credit</th>
                    <th class="px-4 py-3">Narration</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-slate-100">
                @foreach($voucher->entries as $entry)
                    <tr>
                        <td class="px-4 py-3 font-medium text-slate-800">{{ $entry->ledger?->name ?: '—' }}</td>
                        <td class="px-4 py-3 text-right font-mono text-slate-700">{{ $entry->debit > 0 ? number_format((float) $entry->debit, 2) : '—' }}</td>
                        <td class="px-4 py-3 text-right font-mono text-slate-700">{{ $entry->credit > 0 ? number_format((float) $entry->credit, 2) : '—' }}</td>
                        <td class="px-4 py-3 text-slate-600">{{ $entry->narration ?: '—' }}</td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    </div>
</x-ui.card>
@endsection
