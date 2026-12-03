@extends('layouts.dms')
@section('title', 'Expense Claim #'.$item->id)

@php
    $badgeCls = match($item->status) {
        'approved' => 'bg-indigo-100 text-indigo-800',
        'settled' => 'bg-emerald-100 text-emerald-800',
        'pending' => 'bg-amber-100 text-amber-800',
        'rejected' => 'bg-red-100 text-red-800',
        default => 'bg-slate-100 text-slate-800',
    };
@endphp

@section('content')
<div class="space-y-4">
    <x-ui.page-header :title="'Expense Claim #'.$item->id">
        <x-slot name="actions">
            <x-ui.button variant="secondary" :href="route('hrms.expense-claims.index')">Back to Claims</x-ui.button>
            @if($item->status === 'pending')
                <form method="POST" action="{{ route('hrms.expense-claims.approve', $item) }}" class="inline">
                    @csrf
                    <button type="submit" class="inline-flex items-center rounded-lg bg-emerald-600 px-4 py-2 text-sm font-medium text-white hover:bg-emerald-700 shadow-sm">
                        Approve
                    </button>
                </form>
                <form method="POST" action="{{ route('hrms.expense-claims.reject', $item) }}" class="inline">
                    @csrf
                    <button type="submit" class="inline-flex items-center rounded-lg bg-rose-600 px-4 py-2 text-sm font-medium text-white hover:bg-rose-700 shadow-sm">
                        Reject
                    </button>
                </form>
            @endif
        </x-slot>
    </x-ui.page-header>

    <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4">
        <x-ui.card>
            <p class="text-xs text-slate-500">Status</p>
            <p class="mt-1">
                <span class="inline-flex px-2 py-0.5 text-xs font-semibold rounded-full {{ $badgeCls }}">
                    {{ ucfirst($item->status) }}
                </span>
            </p>
        </x-ui.card>
        <x-ui.card>
            <p class="text-xs text-slate-500">Claim Date</p>
            <p class="mt-1 font-medium text-slate-800">{{ $item->claim_date?->format('d M Y') }}</p>
        </x-ui.card>
        <x-ui.card>
            <p class="text-xs text-slate-500">Amount</p>
            <p class="mt-1 font-mono font-semibold text-slate-900">₹{{ number_format((float) $item->amount, 2) }}</p>
        </x-ui.card>
        <x-ui.card>
            <p class="text-xs text-slate-500">Employee</p>
            <p class="mt-1 font-medium text-slate-800">
                <a href="{{ route('hrms.employees.show', $item->employee_id) }}" class="text-indigo-600 hover:underline">
                    {{ $item->employee?->name ?: '—' }}
                </a>
            </p>
            <p class="text-[11px] text-slate-400 font-mono">{{ $item->employee?->employee_code }}</p>
        </x-ui.card>
    </div>

    <x-ui.card title="Claim Details">
        <dl class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-4 text-sm">
            <div>
                <dt class="text-xs font-semibold text-slate-500 tracking-wider">Expense Type / Category</dt>
                <dd class="mt-0.5 font-medium text-slate-900">{{ $item->claim_type }}</dd>
            </div>
            <div>
                <dt class="text-xs font-semibold text-slate-500 tracking-wider">Travel Related</dt>
                <dd class="mt-0.5 font-medium text-slate-900">{{ $item->is_travel_related ? 'Yes' : 'No' }}</dd>
            </div>
            @if($item->receipt_path)
                <div>
                    <dt class="text-xs font-semibold text-slate-500 tracking-wider">Receipt</dt>
                    <dd class="mt-0.5">
                        <a href="{{ route('hrms.expense-claims.receipt', $item) }}" class="text-indigo-600 hover:underline text-sm font-medium">Download / View</a>
                    </dd>
                </div>
            @endif
            <div class="sm:col-span-2 lg:col-span-3">
                <dt class="text-xs font-semibold text-slate-500 tracking-wider">Description / Purpose</dt>
                <dd class="mt-0.5 text-slate-800">{{ $item->description ?: '—' }}</dd>
            </div>
            @if($item->approver)
                <div>
                    <dt class="text-xs font-semibold text-slate-500 tracking-wider">Approved / Rejected By</dt>
                    <dd class="mt-0.5 text-slate-800">{{ $item->approver->name }} · {{ optional($item->approved_at)->format('d M Y H:i') }}</dd>
                </div>
            @endif
            @if($item->status === 'settled')
                <div>
                    <dt class="text-xs font-semibold text-slate-500 tracking-wider">Settlement</dt>
                    <dd class="mt-0.5 text-slate-800">
                        ₹{{ number_format((float) $item->settlement_amount, 2) }}
                        · Ref {{ $item->settlement_reference ?: '—' }}
                        · {{ $item->settler?->name ?: '—' }}
                    </dd>
                </div>
            @endif
        </dl>
    </x-ui.card>

    @if($item->is_travel_related)
        <x-ui.card title="Travel Details">
            <dl class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4 text-sm">
                <div>
                    <dt class="text-xs font-semibold text-slate-500 tracking-wider">Date of Travel</dt>
                    <dd class="mt-0.5 font-medium text-slate-900">{{ optional($item->travel_date)->format('d M Y') ?: '—' }}</dd>
                </div>
                <div>
                    <dt class="text-xs font-semibold text-slate-500 tracking-wider">From – To</dt>
                    <dd class="mt-0.5 font-medium text-slate-900">{{ $item->travel_from_to ?: '—' }}</dd>
                </div>
                <div>
                    <dt class="text-xs font-semibold text-slate-500 tracking-wider">Travel Mode</dt>
                    <dd class="mt-0.5 font-medium text-slate-900">{{ $item->travel_mode ?: '—' }}</dd>
                </div>
                <div>
                    <dt class="text-xs font-semibold text-slate-500 tracking-wider">Purpose</dt>
                    <dd class="mt-0.5 font-medium text-slate-900">{{ $item->travel_purpose ?: '—' }}</dd>
                </div>
            </dl>
        </x-ui.card>

        <x-ui.card title="Customer Visits">
            @if($item->visits->isEmpty())
                <p class="text-sm text-slate-500">No customer visits recorded for this travel claim.</p>
            @else
                <div class="overflow-x-auto border border-slate-200 rounded-lg">
                    <table class="min-w-full text-xs">
                        <thead class="bg-gray-100 text-slate-600">
                            <tr>
                                <th class="px-3 py-2 text-left font-semibold">#</th>
                                <th class="px-3 py-2 text-left font-semibold">Outlet / Customer</th>
                                <th class="px-3 py-2 text-left font-semibold">Type</th>
                                <th class="px-3 py-2 text-left font-semibold">Contact</th>
                                <th class="px-3 py-2 text-left font-semibold">Mobile</th>
                                <th class="px-3 py-2 text-left font-semibold">In</th>
                                <th class="px-3 py-2 text-left font-semibold">Out</th>
                                <th class="px-3 py-2 text-left font-semibold">Purpose</th>
                                <th class="px-3 py-2 text-left font-semibold">Remarks</th>
                                <th class="px-3 py-2 text-left font-semibold">Follow-up</th>
                                <th class="px-3 py-2 text-left font-semibold">Photo</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-100 bg-white">
                            @foreach($item->visits as $i => $visit)
                                <tr>
                                    <td class="px-3 py-2">{{ $i + 1 }}</td>
                                    <td class="px-3 py-2 font-medium text-slate-800">
                                        @if($visit->customer_id)
                                            <a href="{{ route('masters.customers.show', $visit->customer_id) }}" class="text-indigo-600 hover:underline">
                                                {{ $visit->outlet_name ?: $visit->customer?->name }}
                                            </a>
                                        @else
                                            {{ $visit->outlet_name ?: '—' }}
                                        @endif
                                    </td>
                                    <td class="px-3 py-2">{{ $visit->customer_type ?: '—' }}</td>
                                    <td class="px-3 py-2">{{ $visit->contact_person ?: '—' }}</td>
                                    <td class="px-3 py-2">{{ $visit->mobile ?: '—' }}</td>
                                    <td class="px-3 py-2 whitespace-nowrap">{{ $visit->visit_in_time ? substr((string) $visit->visit_in_time, 0, 5) : '—' }}</td>
                                    <td class="px-3 py-2 whitespace-nowrap">{{ $visit->visit_out_time ? substr((string) $visit->visit_out_time, 0, 5) : '—' }}</td>
                                    <td class="px-3 py-2">{{ $visit->visit_purpose ?: '—' }}</td>
                                    <td class="px-3 py-2 max-w-[160px] truncate" title="{{ $visit->remarks }}">{{ $visit->remarks ?: '—' }}</td>
                                    <td class="px-3 py-2 whitespace-nowrap">{{ optional($visit->next_follow_up_date)->format('d M Y') ?: '—' }}</td>
                                    <td class="px-3 py-2">
                                        @if($visit->photo_path)
                                            <a href="{{ route('hrms.expense-claims.visit-photo', [$item, $visit]) }}" class="text-indigo-600 hover:underline">View</a>
                                        @else
                                            —
                                        @endif
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            @endif
        </x-ui.card>
    @endif

    @include('partials.approval-panel', ['approvable' => $item])
</div>
@endsection
