@extends('layouts.dms')
@section('title', $type->label())

@section('content')
<div class="space-y-4">
    <x-ui.page-header :title="$type->label()">
        <x-slot name="actions">
            <x-ui.button variant="primary" :href="tally_route($type->routeName('create'))">
                + New {{ $type->label() }}
            </x-ui.button>
        </x-slot>
    </x-ui.page-header>

    <x-ui.card>
        <form method="GET" action="{{ tally_route($type->routeName('index')) }}" class="mb-4 flex flex-wrap items-end gap-3">
            <div class="min-w-[220px] flex-1">
                <label class="block text-xs font-semibold text-slate-700 tracking-wider mb-1">Search</label>
                <input type="search" name="q" value="{{ $filters['q'] ?? '' }}"
                       placeholder="Number, party, reason, narration..."
                       class="block w-full rounded-lg border-gray-300 text-sm focus:border-indigo-500 focus:ring-indigo-500">
            </div>
            <x-ui.button type="submit" variant="secondary">Apply</x-ui.button>
            <x-ui.button variant="secondary" :href="tally_route($type->routeName('index'))">Reset</x-ui.button>
        </form>

        <div class="overflow-x-auto border border-slate-200 rounded-lg">
            <table class="min-w-full text-sm">
                <thead class="bg-slate-50 text-slate-600 border-b border-slate-200">
                    <tr>
                        <th class="px-4 py-3 text-left text-xs font-semibold tracking-wider">Voucher No</th>
                        <th class="px-4 py-3 text-left text-xs font-semibold tracking-wider">Date</th>
                        <th class="px-4 py-3 text-left text-xs font-semibold tracking-wider">Party</th>
                        <th class="px-4 py-3 text-left text-xs font-semibold tracking-wider">Reason</th>
                        <th class="px-4 py-3 text-left text-xs font-semibold tracking-wider">Status</th>
                        <th class="px-4 py-3 text-right text-xs font-semibold tracking-wider">Actions</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100 bg-white">
                    @forelse($transactions as $transaction)
                        <tr class="hover:bg-slate-50/80">
                            <td class="px-4 py-3 font-medium text-indigo-700">
                                <a href="{{ tally_route($type->routeName('show'), $transaction) }}" class="hover:underline">{{ $transaction->number }}</a>
                            </td>
                            <td class="px-4 py-3 text-slate-700">{{ $transaction->transaction_date->format('d-m-Y') }}</td>
                            <td class="px-4 py-3 text-slate-700">{{ $transaction->party_name ?: '—' }}</td>
                            <td class="px-4 py-3 text-slate-600">{{ \Illuminate\Support\Str::limit($transaction->rejection_reason ?: ($transaction->narration ?: '—'), 48) }}</td>
                            <td class="px-4 py-3">
                                @php
                                    $statusClass = match ($transaction->status->value ?? '') {
                                        'posted' => 'bg-emerald-50 text-emerald-700 border-emerald-200',
                                        'draft' => 'bg-amber-50 text-amber-700 border-amber-200',
                                        'cancelled' => 'bg-rose-50 text-rose-700 border-rose-200',
                                        default => 'bg-slate-50 text-slate-600 border-slate-200',
                                    };
                                @endphp
                                <span class="inline-flex items-center px-2 py-0.5 rounded-full text-[11px] font-semibold border {{ $statusClass }}">
                                    {{ $transaction->status->label() }}
                                </span>
                            </td>
                            <td class="px-4 py-3 text-right">
                                <a href="{{ tally_route($type->routeName('show'), $transaction) }}"
                                   class="inline-flex items-center rounded-lg px-2.5 py-1.5 text-xs font-medium text-slate-700 hover:text-indigo-700 hover:bg-slate-100 border border-transparent hover:border-slate-200">
                                    View
                                </a>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="6" class="px-4 py-10 text-center text-sm text-slate-500">
                                No {{ strtolower($type->label()) }} records for this branch and period.
                                <div class="mt-3">
                                    <x-ui.button variant="primary" :href="tally_route($type->routeName('create'))">+ Create first</x-ui.button>
                                </div>
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        @if($transactions->hasPages())
            <div class="mt-4">{{ $transactions->links() }}</div>
        @endif
    </x-ui.card>
</div>
@endsection
