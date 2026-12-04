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

<x-ui.card>
    @php $voucherSearchActive = filled($filters['q'] ?? null); @endphp
    <form method="GET" class="mb-4 rounded-xl border border-slate-200/70 bg-slate-50/50 p-3.5">
        <div class="flex flex-col gap-3 lg:flex-row lg:items-center">
            <div class="relative flex-1">
                <div class="pointer-events-none absolute inset-y-0 left-0 flex items-center pl-3 text-slate-400">
                    <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z" /></svg>
                </div>
                <input
                    type="search"
                    name="q"
                    value="{{ $filters['q'] ?? '' }}"
                    placeholder="Search number, narration, reference..."
                    class="w-full rounded-xl border border-slate-300 bg-white py-2 pl-9 pr-3 text-xs text-slate-800 placeholder-slate-400 shadow-xs focus:border-indigo-500 focus:ring-2 focus:ring-indigo-500/20"
                >
            </div>
            <div class="flex flex-wrap items-center gap-2">
                <button type="submit" class="inline-flex min-h-[38px] items-center justify-center gap-1.5 rounded-xl bg-indigo-600 px-4 py-2 text-xs font-semibold text-white shadow-sm transition hover:bg-indigo-700 whitespace-nowrap">
                    <svg class="h-3.5 w-3.5 shrink-0 text-white" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" d="M4.5 12.75l6 6 9-13.5" /></svg>
                    <span>Apply</span>
                </button>
                @if($voucherSearchActive)
                    <a href="{{ route('receivables.vouchers.index', $type) }}" class="inline-flex min-h-[38px] items-center justify-center gap-1.5 rounded-xl border border-slate-300 bg-white px-3.5 py-2 text-xs font-semibold text-slate-900 shadow-xs transition hover:bg-slate-50 hover:border-slate-400 whitespace-nowrap" title="Reset search">
                        <svg class="h-3.5 w-3.5 shrink-0 text-slate-700" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12" /></svg>
                        <span>Reset</span>
                    </a>
                @endif
            </div>
        </div>
    </form>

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
                    <th class="px-4 py-3"></th>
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
                            <x-ui.button variant="secondary" size="sm" :href="route('receivables.vouchers.show', ['type' => $type, 'voucher' => $voucher])">View</x-ui.button>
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
