@extends('layouts.dms')
@section('title', 'Outstanding Balances')
@section('content')
@php
    $viewMode = $viewMode ?? 'receivables';
    $ageingTotals = $ageingTotals ?? [];
    $grandTotal = $grandTotal ?? 0;
    $bucketAccents = [
        'Not Due' => 'emerald',
        '1–30 days' => 'sky',
        '31–60 days' => 'amber',
        '61–90 days' => 'violet',
        '90+ days' => 'rose',
    ];
    $statusBadge = [
        'not_due' => 'bg-emerald-50 text-emerald-700 border-emerald-200',
        'due_today' => 'bg-amber-50 text-amber-800 border-amber-200',
        'partial' => 'bg-sky-50 text-sky-700 border-sky-200',
        'overdue' => 'bg-rose-50 text-rose-700 border-rose-200',
    ];
    $tabClass = fn (string $mode) => 'px-3 py-1.5 rounded-md text-xs font-semibold transition '
        . ($viewMode === $mode
            ? 'bg-white text-indigo-700 shadow-sm'
            : 'text-slate-600 hover:text-slate-900');
@endphp

<x-ui.page-header title="Outstanding Balances" description="Party-wise outstanding with due date, ageing and collection status.">
    <x-slot name="actions">
        <div class="inline-flex items-center rounded-lg border border-slate-200 bg-slate-100 p-0.5" role="group" aria-label="Outstanding view">
            <a href="{{ route('outstanding.index', array_merge(request()->except('page'), ['tab' => 'receivables'])) }}" class="{{ $tabClass('receivables') }}">Receivables</a>
            <a href="{{ route('outstanding.index', array_merge(request()->except('page'), ['tab' => 'payables'])) }}" class="{{ $tabClass('payables') }}">Payables</a>
            <a href="{{ route('outstanding.index', array_merge(request()->except('page'), ['tab' => 'ledger'])) }}" class="{{ $tabClass('ledger') }}">Ledger</a>
        </div>
    </x-slot>
</x-ui.page-header>

@if($viewMode !== 'ledger')
    <div class="mb-5 grid grid-cols-2 md:grid-cols-3 xl:grid-cols-6 gap-3">
        @foreach(($ageingBuckets ?? array_keys($ageingTotals)) as $bucket)
            <x-ui.stat-card
                :label="$bucket"
                :value="'₹'.number_format((float) ($ageingTotals[$bucket] ?? 0), 2)"
                :accent="$bucketAccents[$bucket] ?? 'indigo'"
            />
        @endforeach
        <x-ui.stat-card
            label="Total Outstanding"
            :value="'₹'.number_format((float) $grandTotal, 2)"
            accent="indigo"
        />
    </div>

    <x-ui.card :title="$viewMode === 'payables' ? 'Payables Outstanding' : 'Receivables Outstanding'">
        <form method="GET" class="mb-4 space-y-3">
            <input type="hidden" name="tab" value="{{ $viewMode }}">

            <div class="flex flex-wrap items-center gap-2">
                <select name="company_id" class="rounded-full border-slate-300 text-sm focus:ring-indigo-500 focus:border-indigo-500" onchange="this.form.requestSubmit()">
                    <option value="">All Companies</option>
                    @foreach($companies as $company)
                        <option value="{{ $company->id }}" @selected((string) request('company_id') === (string) $company->id)>{{ $company->name }}</option>
                    @endforeach
                </select>

                <select name="branch_id" class="rounded-full border-slate-300 text-sm focus:ring-indigo-500 focus:border-indigo-500" onchange="this.form.requestSubmit()">
                    <option value="">All Branches</option>
                    @foreach($branches as $branch)
                        <option value="{{ $branch->id }}" @selected((string) request('branch_id') === (string) $branch->id)>{{ $branch->name }}</option>
                    @endforeach
                </select>

                <select name="salesperson_id" class="rounded-full border-slate-300 text-sm focus:ring-indigo-500 focus:border-indigo-500" onchange="this.form.requestSubmit()">
                    <option value="">All Salespersons</option>
                    @foreach($salespeople as $sp)
                        <option value="{{ $sp->id }}" @selected((string) request('salesperson_id') === (string) $sp->id)>{{ $sp->name }}</option>
                    @endforeach
                </select>

                <select name="area_id" class="rounded-full border-slate-300 text-sm focus:ring-indigo-500 focus:border-indigo-500" onchange="this.form.requestSubmit()">
                    <option value="">All Areas</option>
                    @foreach($areas as $area)
                        <option value="{{ $area->id }}" @selected((string) request('area_id') === (string) $area->id)>{{ $area->name }}</option>
                    @endforeach
                </select>

                <select name="customer_id" class="rounded-full border-slate-300 text-sm focus:ring-indigo-500 focus:border-indigo-500 min-w-[10rem]" onchange="this.form.requestSubmit()">
                    <option value="">All Parties</option>
                    @foreach($customers as $party)
                        <option value="{{ $party->id }}" @selected((string) request('customer_id') === (string) $party->id)>{{ $party->name }}</option>
                    @endforeach
                </select>

                <select name="collection_status" class="rounded-full border-slate-300 text-sm focus:ring-indigo-500 focus:border-indigo-500" onchange="this.form.requestSubmit()">
                    <option value="">All Collection Status</option>
                    @foreach($collectionStatuses as $key => $label)
                        <option value="{{ $key }}" @selected(request('collection_status') === $key)>{{ $label }}</option>
                    @endforeach
                </select>

                <select name="ageing" class="rounded-full border-slate-300 text-sm focus:ring-indigo-500 focus:border-indigo-500" onchange="this.form.requestSubmit()">
                    <option value="">All Ageing</option>
                    @foreach($ageingBuckets as $bucket)
                        <option value="{{ $bucket }}" @selected(request('ageing') === $bucket)>{{ $bucket }}</option>
                    @endforeach
                </select>
            </div>

            <div class="flex flex-wrap items-center gap-2">
                <label class="text-xs font-medium text-slate-500">Due from</label>
                <input type="date" name="due_from" value="{{ request('due_from') }}" class="rounded-full border-slate-300 text-sm focus:ring-indigo-500 focus:border-indigo-500" onchange="this.form.requestSubmit()">
                <label class="text-xs font-medium text-slate-500">Due to</label>
                <input type="date" name="due_to" value="{{ request('due_to') }}" class="rounded-full border-slate-300 text-sm focus:ring-indigo-500 focus:border-indigo-500" onchange="this.form.requestSubmit()">

                <div class="relative ml-auto min-w-[14rem] w-56">
                    <input
                        type="search"
                        name="search"
                        value="{{ request('search') }}"
                        placeholder="Search party, city, salesperson..."
                        class="block w-full rounded-full border-slate-300 pl-4 pr-9 text-sm placeholder:text-slate-400 focus:border-indigo-500 focus:ring-indigo-500 shadow-sm"
                    >
                </div>
                <button type="submit" class="rounded-full bg-indigo-600 px-3.5 py-1.5 text-xs font-semibold text-white hover:bg-indigo-700">Apply</button>
                <a href="{{ route('outstanding.index', ['tab' => $viewMode]) }}" class="rounded-full border border-slate-200 bg-white px-3 py-1.5 text-xs font-medium text-slate-600 hover:bg-slate-50">Reset</a>
            </div>
        </form>

        <div class="overflow-x-auto">
            <table class="min-w-full divide-y divide-slate-200 text-sm" data-report-table>
                <thead class="bg-gray-100">
                    <tr>
                        <th class="px-3 py-2 text-left text-xs font-semibold text-slate-600">Party</th>
                        <th class="px-3 py-2 text-left text-xs font-semibold text-slate-600">City</th>
                        <th class="px-3 py-2 text-left text-xs font-semibold text-slate-600">Salesperson</th>
                        <th class="px-3 py-2 text-left text-xs font-semibold text-slate-600">Document</th>
                        <th class="px-3 py-2 text-right text-xs font-semibold text-slate-600">Outstanding</th>
                        <th class="px-3 py-2 text-left text-xs font-semibold text-slate-600">Due Date</th>
                        <th class="px-3 py-2 text-left text-xs font-semibold text-slate-600">Ageing</th>
                        <th class="px-3 py-2 text-left text-xs font-semibold text-slate-600">Status</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @forelse($rows as $row)
                        <tr
                            class="hover:bg-slate-50"
                            data-search="{{ trim(($row['party_name'] ?? '').' '.($row['city'] ?? '').' '.($row['salesperson'] ?? '').' '.($row['document_no'] ?? '').' '.($row['bucket'] ?? '').' '.($row['status_label'] ?? '')) }}"
                        >
                            <td class="px-3 py-2.5">
                                @if(!empty($row['party_url']))
                                    <a href="{{ $row['party_url'] }}" class="font-medium text-indigo-600 hover:underline">{{ $row['party_name'] }}</a>
                                @else
                                    {{ $row['party_name'] }}
                                @endif
                            </td>
                            <td class="px-3 py-2.5 text-slate-600">{{ $row['city'] }}</td>
                            <td class="px-3 py-2.5 text-slate-700">{{ $row['salesperson'] }}</td>
                            <td class="px-3 py-2.5">
                                <a href="{{ $row['document_url'] }}" class="text-indigo-600 hover:underline">{{ $row['document_no'] ?: '—' }}</a>
                            </td>
                            <td class="px-3 py-2.5 text-right font-semibold text-slate-900">₹{{ number_format($row['outstanding'], 2) }}</td>
                            <td class="px-3 py-2.5">{{ $row['due_date']?->format('d M Y') ?? '—' }}</td>
                            <td class="px-3 py-2.5">
                                <div class="font-medium text-slate-800">{{ $row['bucket'] }}</div>
                                @if(($row['days_past_due'] ?? 0) > 0)
                                    <div class="text-[11px] text-rose-600">{{ $row['ageing_days'] }} days overdue</div>
                                @elseif(($row['days_past_due'] ?? 0) === 0)
                                    <div class="text-[11px] text-amber-600">Due today</div>
                                @else
                                    <div class="text-[11px] text-emerald-600">{{ abs($row['days_past_due']) }} days left</div>
                                @endif
                            </td>
                            <td class="px-3 py-2.5">
                                <span class="inline-flex items-center rounded-full border px-2 py-0.5 text-[11px] font-semibold {{ $statusBadge[$row['status_key']] ?? 'bg-slate-50 text-slate-700 border-slate-200' }}">
                                    {{ $row['status_label'] }}
                                </span>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="8" class="px-3 py-8 text-center text-slate-500" data-report-empty>
                                No {{ $viewMode === 'payables' ? 'payable' : 'receivable' }} outstanding balances found.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
                @if($rows->isNotEmpty())
                    <tfoot class="bg-slate-50">
                        <tr>
                            <td colspan="4" class="px-3 py-3 text-right text-xs font-semibold uppercase tracking-wide text-slate-500">Total</td>
                            <td class="px-3 py-3 text-right text-sm font-bold text-slate-900">₹{{ number_format($grandTotal, 2) }}</td>
                            <td colspan="3"></td>
                        </tr>
                    </tfoot>
                @endif
            </table>
        </div>
    </x-ui.card>
@else
    <div class="grid grid-cols-1 lg:grid-cols-3 gap-6">
        <x-ui.card class="lg:col-span-1" title="Customer Balances">
            @forelse($customerBalances as $row)
                <div class="flex justify-between py-2 border-b text-sm">
                    <span>{{ $row['customer']->name }}</span>
                    <span class="font-medium">₹{{ number_format($row['balance'], 2) }}</span>
                </div>
            @empty
                <p class="text-sm text-gray-500">No outstanding balances.</p>
            @endforelse
        </x-ui.card>
        <div id="listing-container" data-dynamic-container class="lg:col-span-2">
            <x-ui.card title="Ledger Entries">
                <x-ui.table-toolbar
                    search-placeholder="Search Ledger By Description, Type..."
                    :search="request('search')"
                    :reset-url="route('outstanding.index', ['tab' => 'ledger'])"
                >
                    <x-slot name="filters">
                        <input type="hidden" name="tab" value="ledger" data-dynamic-filter>
                        <div class="min-w-0">
                            <label class="mb-1 block text-[11px] font-semibold text-slate-600">Customer</label>
                            <select
                                name="customer_id"
                                data-dynamic-filter
                                class="box-border h-9 w-full rounded-lg border border-slate-300 bg-white px-2.5 text-xs text-slate-700 shadow-xs focus:border-indigo-500 focus:outline-none focus:ring-1 focus:ring-indigo-500"
                            >
                                <option value="">All Customers</option>
                                @foreach($customers as $c)
                                    <option value="{{ $c->id }}" @selected(request('customer_id')==$c->id)>{{ $c->name }}</option>
                                @endforeach
                            </select>
                        </div>
                    </x-slot>
                </x-ui.table-toolbar>

                <div class="overflow-x-auto">
                    <table class="min-w-full divide-y divide-slate-200 text-sm">
                        <thead class="bg-gray-100">
                            <tr>
                                <x-ui.sortable-th column="created_at" label="Date" :currentSort="$sort" :currentDirection="$direction" />
                                <x-ui.sortable-th column="customer" label="Customer" :currentSort="$sort" :currentDirection="$direction" />
                                <x-ui.sortable-th column="type" label="Type" :currentSort="$sort" :currentDirection="$direction" />
                                <x-ui.sortable-th column="debit" label="Debit" align="right" :currentSort="$sort" :currentDirection="$direction" />
                                <x-ui.sortable-th column="credit" label="Credit" align="right" :currentSort="$sort" :currentDirection="$direction" />
                                <x-ui.sortable-th column="balance" label="Balance" align="right" :currentSort="$sort" :currentDirection="$direction" />
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-100">
                            @forelse($ledger as $entry)
                                <tr class="hover:bg-slate-50">
                                    <td class="px-6 py-4 text-sm">{{ $entry->created_at->format('d M Y') }}</td>
                                    <td class="px-6 py-4 text-sm">{{ $entry->customer->name }}</td>
                                    <td class="px-6 py-4 text-sm"><x-ui.badge>{{ strtoupper($entry->type) }}</x-ui.badge></td>
                                    <td class="px-6 py-4 text-sm text-right text-rose-600">{{ $entry->debit ? '₹'.number_format($entry->debit,2) : '—' }}</td>
                                    <td class="px-6 py-4 text-sm text-right text-emerald-600">{{ $entry->credit ? '₹'.number_format($entry->credit,2) : '—' }}</td>
                                    <td class="px-6 py-4 text-sm text-right font-medium">₹{{ number_format($entry->balance, 2) }}</td>
                                </tr>
                            @empty
                                <tr><td colspan="6" class="px-6 py-8 text-center text-slate-500">No ledger entries found.</td></tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
                <div class="mt-4">{{ $ledger->links() }}</div>
            </x-ui.card>
        </div>
    </div>
@endif
@endsection
