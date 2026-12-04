@extends('layouts.dms')
@section('title', 'Payments')
@section('content')
<x-ui.page-header title="Collections"><x-slot name="actions"><x-ui.button variant="primary" :href="route('payments.create')">Record Payment</x-ui.button></x-slot></x-ui.page-header>
<div id="listing-container" data-dynamic-container>
    <x-ui.card>
        <x-ui.table-toolbar
            search-placeholder="Search Payments By Number, Customer, Invoice..."
            :search="request('search')"
            :reset-url="route('payments.index')"
        >
            <x-slot name="filters">
                <div class="min-w-0">
                    <label class="mb-1 block text-[11px] font-semibold text-slate-600">Customer</label>
                    <select
                        name="customer_id"
                        data-dynamic-filter
                        class="box-border h-9 w-full rounded-lg border border-slate-300 bg-white px-2.5 text-xs text-slate-700 shadow-xs focus:border-indigo-500 focus:outline-none focus:ring-1 focus:ring-indigo-500"
                    >
                        <option value="">All Customers</option>
                        @foreach($customers as $c)
                            <option value="{{ $c->id }}" @selected(request('customer_id') == $c->id)>{{ $c->name }}</option>
                        @endforeach
                    </select>
                </div>

                <div class="min-w-0">
                    <label class="mb-1 block text-[11px] font-semibold text-slate-600">Method</label>
                    <select
                        name="method"
                        data-dynamic-filter
                        data-no-search
                        class="box-border h-9 w-full rounded-lg border border-slate-300 bg-white px-2.5 text-xs text-slate-700 shadow-xs focus:border-indigo-500 focus:outline-none focus:ring-1 focus:ring-indigo-500"
                    >
                        <option value="">All Methods</option>
                        @foreach(['cash', 'cheque', 'bank', 'upi', 'other'] as $m)
                            <option value="{{ $m }}" @selected(request('method') === $m)>{{ strtoupper(str_replace('_', ' ', $m)) }}</option>
                        @endforeach
                    </select>
                </div>
            </x-slot>
        </x-ui.table-toolbar>

        <div class="overflow-x-auto">
            <table class="min-w-full divide-y divide-slate-200 text-sm">
                <thead class="bg-slate-50">
                    <tr>
                        <x-ui.sortable-th column="payment_no" label="Payment" :currentSort="$sort" :currentDirection="$direction" />
                        <x-ui.sortable-th column="customer" label="Customer" :currentSort="$sort" :currentDirection="$direction" />
                        <x-ui.sortable-th column="invoice" label="Invoice" :currentSort="$sort" :currentDirection="$direction" />
                        <x-ui.sortable-th column="method" label="Method" :currentSort="$sort" :currentDirection="$direction" />
                        <x-ui.sortable-th column="amount" label="Amount" align="right" :currentSort="$sort" :currentDirection="$direction" />
                        <x-ui.sortable-th column="paid_at" label="Date" :currentSort="$sort" :currentDirection="$direction" />
                        <th class="px-6 py-3 text-right text-xs font-semibold tracking-wider text-slate-500">Actions</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @forelse($payments as $payment)
                        <tr class="hover:bg-slate-50">
                            <td class="px-6 py-4 font-mono font-medium">
                                <a href="{{ route('payments.show', $payment) }}" class="text-indigo-600 hover:text-indigo-800 hover:underline">
                                    {{ $payment->payment_no }}
                                </a>
                            </td>
                            <td class="px-6 py-4 text-slate-800">{{ $payment->customer->name }}</td>
                            <td class="px-6 py-4 text-slate-600">{{ $payment->invoice?->invoice_no ?? '—' }}</td>
                            <td class="px-6 py-4">
                                <x-ui.badge>{{ strtoupper(str_replace('_', ' ', $payment->method)) }}</x-ui.badge>
                                @if($payment->bankLedger)
                                    <div class="mt-1 text-xs text-slate-500">{{ $payment->bankLedger->name }}</div>
                                @elseif($payment->method === 'upi' && $payment->reference_no)
                                    <div class="mt-1 text-xs text-slate-500">{{ $payment->reference_no }}</div>
                                @endif
                            </td>
                            <td class="px-6 py-4 text-right font-semibold text-slate-900">₹{{ number_format($payment->amount, 2) }}</td>
                            <td class="px-6 py-4 text-slate-600 text-sm">{{ $payment->paid_at?->format('d M Y') ?? '—' }}</td>
                            <td class="px-6 py-4 text-right space-x-2 whitespace-nowrap">
                                <x-ui.button variant="secondary" size="sm" :href="route('payments.show', $payment)">View</x-ui.button>
                                <x-ui.button variant="secondary" size="sm" :href="route('payments.edit', $payment)">Edit</x-ui.button>
                                <form method="POST" action="{{ route('payments.destroy', $payment) }}" class="inline" onsubmit="return confirm('Delete payment {{ $payment->payment_no }}? This will reverse the invoice paid amount.');">
                                    @csrf
                                    @method('DELETE')
                                    <x-ui.button type="submit" variant="danger" size="sm">Delete</x-ui.button>
                                </form>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="7" class="px-6 py-8 text-center text-slate-500">
                                <x-ui.empty-state title="No payments found" />
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        <div class="mt-4">{{ $payments->links() }}</div>
    </x-ui.card>
</div>
@endsection
