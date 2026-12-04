@extends('layouts.dms')
@section('title', 'Expense Claims')
@section('content')
<x-ui.page-header title="Expense Claims">
<x-slot name="actions">
    <x-ui.button variant="primary" :href="route('hrms.expense-claims.create')">+ New Claim</x-ui.button>
</x-slot>
</x-ui.page-header>

<div id="listing-container" data-dynamic-container>
    <x-ui.card>
        <x-ui.table-toolbar
            placeholder="Search Expense Claims By Type, Description, Employee..."
            :searchValue="request('search')"
            :resetUrl="route('hrms.expense-claims.index')"
        >
            <x-slot name="filters">
                <div class="min-w-0">
                    <label class="mb-1 block text-[11px] font-semibold text-slate-600">Status</label>
                    <select name="status" data-dynamic-filter data-no-search class="box-border h-9 w-full rounded-lg border border-slate-300 bg-white px-2.5 text-xs text-slate-700 shadow-xs focus:border-indigo-500 focus:outline-none focus:ring-1 focus:ring-indigo-500">
                        <option value="">All Statuses</option>
                        @foreach(['pending', 'approved', 'settled', 'rejected'] as $st)
                            <option value="{{ $st }}" @selected(request('status') === $st)>{{ ucfirst($st) }}</option>
                        @endforeach
                    </select>
                </div>

                <div class="min-w-0">
                    <label class="mb-1 block text-[11px] font-semibold text-slate-600">Employee</label>
                    <select name="employee_id" data-dynamic-filter class="box-border h-9 w-full rounded-lg border border-slate-300 bg-white px-2.5 text-xs text-slate-700 shadow-xs focus:border-indigo-500 focus:outline-none focus:ring-1 focus:ring-indigo-500">
                        <option value="">All Employees</option>
                        @foreach($employees as $e)
                            <option value="{{ $e->id }}" @selected(request('employee_id') == $e->id)>{{ $e->name }}</option>
                        @endforeach
                    </select>
                </div>
            </x-slot>
        </x-ui.table-toolbar>

        <div class="overflow-x-auto">
            <table class="min-w-full divide-y divide-slate-200 text-sm">
                <thead class="bg-gray-100 border-b border-gray-200">
                    <tr>
                        <x-ui.sortable-th column="claim_date" label="Date" :currentSort="$sort" :currentDirection="$direction" />
                        <th class="px-3 py-2 text-left text-xs font-semibold text-gray-600">Expense Type</th>
                        <x-ui.sortable-th column="employee" label="Employee" :currentSort="$sort" :currentDirection="$direction" />
                        <x-ui.sortable-th column="claim_type" label="Category" :currentSort="$sort" :currentDirection="$direction" />
                        <x-ui.sortable-th column="claim_amount" label="Claim Amount" align="right" :currentSort="$sort" :currentDirection="$direction" />
                        <th class="px-3 py-2 text-center text-xs font-semibold text-gray-600">Receipt</th>
                        <x-ui.sortable-th column="status" label="Status" align="center" :currentSort="$sort" :currentDirection="$direction" />
                        <th class="px-3 py-2 text-right text-xs font-semibold text-gray-600">Actions / Settlement</th>
                    </tr>
                </thead>
            <tbody class="divide-y divide-slate-100">
                @forelse($items as $item)
                    <tr>
                        <td class="px-3 py-2 font-medium text-slate-700 whitespace-nowrap">{{ $item->claim_date->format('d M Y') }}</td>
                        <td class="px-3 py-2 whitespace-nowrap">
                            @php
                                $typeKey = $item->expense_type ?: 'employee';
                                $typeLabel = \App\Domains\Hrms\Models\ExpenseClaim::EXPENSE_TYPES[$typeKey] ?? ucfirst($typeKey);
                                $typeCls = $typeKey === 'company'
                                    ? 'bg-violet-100 text-violet-800'
                                    : 'bg-sky-100 text-sky-800';
                            @endphp
                            <span class="inline-flex px-2 py-0.5 text-xs font-semibold rounded-full {{ $typeCls }}">{{ $typeLabel }}</span>
                        </td>
                        <td class="px-3 py-2">
                            @if($item->employee_id)
                                <a href="{{ route('hrms.employees.show', $item->employee_id) }}" class="font-medium text-indigo-600 hover:underline">{{ $item->employee?->name }}</a>
                                <div class="text-xs text-slate-400 font-mono">{{ $item->employee?->employee_code }}</div>
                            @else
                                <span class="text-slate-400">—</span>
                            @endif
                        </td>
                        <td class="px-3 py-2">
                            <span class="font-medium text-slate-800">{{ $item->claim_type }}</span>
                            @if($item->is_travel_related)
                                <div class="mt-0.5 text-[11px] text-indigo-700">
                                    Travel · {{ $item->travel_mode ?: '—' }}
                                    @if($item->travel_from_to)
                                        · {{ $item->travel_from_to }}
                                    @endif
                                </div>
                            @endif
                            @if($item->description)
                                <div class="text-xs text-slate-500 truncate max-w-xs" title="{{ $item->description }}">{{ $item->description }}</div>
                            @endif
                        </td>
                        <td class="px-3 py-2 text-right font-mono font-semibold text-slate-800">₹{{ number_format($item->amount, 2) }}</td>
                        <td class="px-3 py-2 text-center">
                            @if($item->receipt_path)
                                <a href="{{ route('hrms.expense-claims.receipt', $item) }}" class="inline-flex items-center text-xs font-medium text-indigo-600 hover:underline">
                                    View Receipt
                                </a>
                            @else
                                <span class="text-xs text-slate-400">—</span>
                            @endif
                        </td>
                        <td class="px-3 py-2 text-center">
                            @php
                                $badgeCls = match($item->status) {
                                    'approved' => 'bg-indigo-100 text-indigo-800',
                                    'settled' => 'bg-emerald-100 text-emerald-800',
                                    'pending' => 'bg-amber-100 text-amber-800',
                                    'rejected' => 'bg-red-100 text-red-800',
                                    default => 'bg-slate-100 text-slate-800',
                                };
                            @endphp
                            <span class="inline-flex px-2 py-0.5 text-xs font-semibold rounded-full {{ $badgeCls }}">
                                {{ ucfirst($item->status) }}
                            </span>
                            @if($item->status === 'settled')
                                <div class="text-[10px] text-slate-500 mt-0.5">₹{{ number_format($item->settlement_amount, 2) }}</div>
                            @endif
                        </td>
                        <td class="px-3 py-2 text-right whitespace-nowrap space-x-1">
                            <a href="{{ route('hrms.expense-claims.show', $item) }}"
                               class="inline-flex items-center rounded-lg bg-blue-600 px-2.5 py-1 text-xs font-semibold text-white hover:bg-blue-700 shadow-sm">
                                View
                            </a>
                            @if($item->status === 'pending')
                                <form method="POST" action="{{ route('hrms.expense-claims.approve', $item) }}" class="inline">
                                    @csrf
                                    <button type="submit" class="inline-flex items-center rounded-lg bg-emerald-600 px-2.5 py-1 text-xs font-semibold text-white hover:bg-emerald-700 shadow-sm">
                                        Approve
                                    </button>
                                </form>
                                <form method="POST" action="{{ route('hrms.expense-claims.reject', $item) }}" class="inline">
                                    @csrf
                                    <button type="submit" class="inline-flex items-center rounded-lg bg-rose-600 px-2.5 py-1 text-xs font-semibold text-white hover:bg-rose-700 shadow-sm">
                                        Reject
                                    </button>
                                </form>
                            @elseif($item->status === 'approved')
                                <details class="inline-block text-left">
                                    <summary class="cursor-pointer text-xs font-semibold text-emerald-600 hover:text-emerald-800 py-1 px-2 rounded border border-emerald-300 bg-emerald-50">Settle</summary>
                                    <div class="absolute right-4 mt-2 w-72 p-4 bg-white rounded-lg shadow-lg border border-slate-200 z-20 text-left">
                                        <form method="POST" action="{{ route('hrms.expense-claims.settle', $item) }}" class="space-y-3">
                                            @csrf
                                            <div class="text-xs font-semibold text-slate-700">Record Settlement</div>
                                            <div>
                                                <label class="block text-[11px] font-medium text-slate-600 mb-0.5">Amount (₹) *</label>
                                                <input type="number" step="0.01" name="settlement_amount" value="{{ $item->amount }}" required class="block w-full text-xs rounded border-gray-300">
                                            </div>
                                            <div>
                                                <label class="block text-[11px] font-medium text-slate-600 mb-0.5">Reference / UTR</label>
                                                <input type="text" name="settlement_reference" placeholder="E.G. TXN123456" class="block w-full text-xs rounded border-gray-300">
                                            </div>
                                            <div>
                                                <label class="block text-[11px] font-medium text-slate-600 mb-0.5">Notes</label>
                                                <input type="text" name="settlement_notes" placeholder="Optional Notes" class="block w-full text-xs rounded border-gray-300">
                                            </div>
                                            <x-ui.button type="submit" size="sm" variant="primary" class="w-full bg-emerald-600 hover:bg-emerald-700">Confirm Settlement</x-ui.button>
                                        </form>
                                    </div>
                                </details>
                            @elseif($item->status === 'settled')
                                <span class="text-xs text-slate-400">Ref: {{ $item->settlement_reference ?: '—' }}</span>
                            @endif
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="8" class="px-3 py-6 text-center text-slate-500">No expense claims found.</td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>
    <div class="mt-4">{{ $items->links() }}</div>
</x-ui.card>
</div>
@endsection
