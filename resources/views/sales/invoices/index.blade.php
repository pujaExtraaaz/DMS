@extends('layouts.dms')
@section('title', 'Invoices')
@section('content')
<div id="listing-container" data-dynamic-container>
    <x-ui.page-header title="Tax Invoices">
        <x-slot name="actions">
            <x-ui.button variant="primary" :href="route('invoices.create')">+ Direct Billing</x-ui.button>
        </x-slot>
    </x-ui.page-header>

    <x-ui.card>
        <x-ui.table-toolbar
            :search="$search ?? request('search')"
            search-placeholder="Search Invoice No, Customer, Notes..."
            :reset-url="route('invoices.index')"
        >
            <x-slot name="filters">
                <select
                    name="status"
                    data-dynamic-filter
                    class="rounded-lg border-slate-300 py-1.5 pl-3 pr-8 text-xs text-slate-700 focus:border-indigo-500 focus:ring-indigo-500 shadow-sm"
                >
                    <option value="">Status: All</option>
                    @foreach(['draft', 'pending', 'paid', 'partially_paid', 'cancelled'] as $st)
                        <option value="{{ $st }}" @selected(request('status') === $st)>{{ ucfirst(str_replace('_', ' ', $st)) }}</option>
                    @endforeach
                </select>

                <select
                    name="due_filter"
                    data-dynamic-filter
                    class="rounded-lg border-slate-300 py-1.5 pl-3 pr-8 text-xs text-slate-700 focus:border-indigo-500 focus:ring-indigo-500 shadow-sm"
                >
                    <option value="">Due: All</option>
                    <option value="due_soon" @selected(request('due_filter') === 'due_soon')>Due Soon (1-15 Days)</option>
                    <option value="due_today" @selected(request('due_filter') === 'due_today')>Due Today</option>
                    <option value="overdue" @selected(request('due_filter') === 'overdue')>Overdue</option>
                </select>

                <select
                    name="einvoice_status"
                    data-dynamic-filter
                    class="rounded-lg border-slate-300 py-1.5 pl-3 pr-8 text-xs text-slate-700 focus:border-indigo-500 focus:ring-indigo-500 shadow-sm"
                >
                    <option value="">E-Invoice: All</option>
                    <option value="not_applicable" @selected(request('einvoice_status') === 'not_applicable')>E-Inv: N/A</option>
                    <option value="pending" @selected(request('einvoice_status') === 'pending')>E-Inv: Pending</option>
                    <option value="generated" @selected(request('einvoice_status') === 'generated')>E-Inv: Active</option>
                    <option value="cancelled" @selected(request('einvoice_status') === 'cancelled')>E-Inv: Cancelled</option>
                    <option value="failed" @selected(request('einvoice_status') === 'failed')>E-Inv: Failed</option>
                </select>

                <select
                    name="eway_bill_status"
                    data-dynamic-filter
                    class="rounded-lg border-slate-300 py-1.5 pl-3 pr-8 text-xs text-slate-700 focus:border-indigo-500 focus:ring-indigo-500 shadow-sm"
                >
                    <option value="">E-Way Bill: All</option>
                    <option value="not_applicable" @selected(request('eway_bill_status') === 'not_applicable')>EWB: N/A</option>
                    <option value="pending" @selected(request('eway_bill_status') === 'pending')>EWB: Pending</option>
                    <option value="generated" @selected(request('eway_bill_status') === 'generated')>EWB: Active</option>
                    <option value="cancelled" @selected(request('eway_bill_status') === 'cancelled')>EWB: Cancelled</option>
                    <option value="failed" @selected(request('eway_bill_status') === 'failed')>EWB: Failed</option>
                </select>

                <select
                    name="customer_id"
                    data-dynamic-filter
                    class="rounded-lg border-slate-300 py-1.5 pl-3 pr-8 text-xs text-slate-700 focus:border-indigo-500 focus:ring-indigo-500 shadow-sm"
                >
                    <option value="">Customer: All</option>
                    @foreach($customers as $c)
                        <option value="{{ $c->id }}" @selected(request('customer_id') == $c->id)>{{ $c->name }}</option>
                    @endforeach
                </select>

                <select
                    name="salesperson_id"
                    data-dynamic-filter
                    class="rounded-lg border-slate-300 py-1.5 pl-3 pr-8 text-xs text-slate-700 focus:border-indigo-500 focus:ring-indigo-500 shadow-sm"
                >
                    <option value="">Salesperson: All</option>
                    <option value="unassigned" @selected(request('salesperson_id') === 'unassigned')>Unassigned</option>
                    @foreach($salespersons as $sp)
                        <option value="{{ $sp->id }}" @selected(request('salesperson_id') == $sp->id)>{{ $sp->name }}</option>
                    @endforeach
                </select>

                <div class="flex items-center gap-1">
                    <input
                        type="date"
                        name="date_from"
                        value="{{ request('date_from') }}"
                        data-dynamic-filter
                        placeholder="From"
                        title="From Date"
                        class="rounded-lg border-slate-300 py-1 px-2 text-xs text-slate-700 focus:border-indigo-500 focus:ring-indigo-500 shadow-sm"
                    />
                    <span class="text-xs text-slate-400">to</span>
                    <input
                        type="date"
                        name="date_to"
                        value="{{ request('date_to') }}"
                        data-dynamic-filter
                        placeholder="To"
                        title="To Date"
                        class="rounded-lg border-slate-300 py-1 px-2 text-xs text-slate-700 focus:border-indigo-500 focus:ring-indigo-500 shadow-sm"
                    />
                </div>
            </x-slot>
            <x-slot name="actions">
                <div class="relative inline-block text-left" x-data="{ open: false }">
                    <button
                        type="button"
                        @click="open = !open"
                        class="inline-flex items-center gap-1.5 rounded-lg border border-slate-300 bg-white px-3 py-1.5 text-xs font-medium text-slate-700 shadow-sm hover:bg-slate-50 focus:outline-none"
                    >
                        <svg class="h-3.5 w-3.5 text-slate-500" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 16v1a3 3 0 003 3h10a3 3 0 003-3v-1m-4-4l-4 4m0 0l-4-4m4 4V4"/></svg>
                        <span>Export</span>
                        <svg class="h-3 w-3 text-slate-400" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7"/></svg>
                    </button>
                    <div
                        x-show="open"
                        x-cloak
                        @click.away="open = false"
                        class="absolute right-0 z-20 mt-1 w-36 origin-top-right rounded-md bg-white py-1 shadow-lg ring-1 ring-black ring-opacity-5 focus:outline-none"
                    >
                        <a href="{{ request()->fullUrlWithQuery(['export' => 'xlsx']) }}" class="flex items-center px-3 py-1.5 text-xs text-slate-700 hover:bg-slate-100">
                            Excel (.xlsx)
                        </a>
                        <a href="{{ request()->fullUrlWithQuery(['export' => 'csv']) }}" class="flex items-center px-3 py-1.5 text-xs text-slate-700 hover:bg-slate-100">
                            CSV
                        </a>
                        <a href="{{ request()->fullUrlWithQuery(['export' => 'pdf']) }}" class="flex items-center px-3 py-1.5 text-xs text-slate-700 hover:bg-slate-100">
                            PDF
                        </a>
                    </div>
                </div>
            </x-slot>
        </x-ui.table-toolbar>

        <x-ui.table>
            <x-slot name="head">
                <tr>
                    <x-ui.sortable-th column="invoice_no" :current-sort="$sort ?? request('sort', 'invoice_date')" :current-direction="$direction ?? request('direction', 'desc')">
                        Invoice No
                    </x-ui.sortable-th>
                    <x-ui.sortable-th column="customer" :current-sort="$sort ?? request('sort', 'invoice_date')" :current-direction="$direction ?? request('direction', 'desc')">
                        Customer
                    </x-ui.sortable-th>
                    <x-ui.sortable-th column="salesperson" :current-sort="$sort ?? request('sort', 'invoice_date')" :current-direction="$direction ?? request('direction', 'desc')">
                        Salesperson
                    </x-ui.sortable-th>
                    <x-ui.sortable-th column="invoice_date" :current-sort="$sort ?? request('sort', 'invoice_date')" :current-direction="$direction ?? request('direction', 'desc')" default-direction="desc">
                        Date
                    </x-ui.sortable-th>
                    <x-ui.sortable-th column="status" :current-sort="$sort ?? request('sort', 'invoice_date')" :current-direction="$direction ?? request('direction', 'desc')">
                        Status
                    </x-ui.sortable-th>
                    <x-ui.sortable-th column="due_date" :current-sort="$sort ?? request('sort', 'invoice_date')" :current-direction="$direction ?? request('direction', 'desc')">
                        Remaining Days
                    </x-ui.sortable-th>
                    <th class="px-6 py-3 text-left text-xs font-semibold text-gray-500">Compliance</th>
                    <x-ui.sortable-th column="grand_total" :current-sort="$sort ?? request('sort', 'invoice_date')" :current-direction="$direction ?? request('direction', 'desc')" default-direction="desc" align="right">
                        Total
                    </x-ui.sortable-th>
                    <th class="px-6 py-3 text-right text-xs font-semibold text-gray-500">Actions</th>
                </tr>
            </x-slot>
            @forelse($invoices as $invoice)
                <tr class="hover:bg-slate-50/75 transition-colors">
                    <td class="px-6 py-4 text-sm font-medium font-mono text-xs text-slate-900">
                        <div>{{ $invoice->invoice_no }}</div>
                        @if($invoice->scheme)
                            <span class="inline-flex items-center px-1.5 py-0.5 rounded text-[10px] font-medium bg-indigo-50 text-indigo-700 font-sans" title="{{ $invoice->scheme->name }}">Scheme: {{ $invoice->scheme->code }}</span>
                        @endif
                    </td>
                    <td class="px-6 py-4 text-sm font-medium text-slate-900">{{ $invoice->customer?->name }}</td>
                    <td class="px-6 py-4 text-sm text-slate-600">{{ $invoice->salespersonNames() !== '' ? $invoice->salespersonNames() : '—' }}</td>
                    <td class="px-6 py-4 text-sm text-slate-600">{{ $invoice->invoice_date?->format('d M Y') }}</td>
                    <td class="px-6 py-4 text-sm">
                        <x-ui.badge variant="info">{{ ucfirst($invoice->status) }}</x-ui.badge>
                    </td>
                    <td class="px-6 py-4 text-xs whitespace-nowrap">
                        @php
                            $dueInfo = $invoice->getRemainingDaysInfo();
                        @endphp
                        <div class="flex flex-col gap-1 items-start">
                            <x-ui.badge :variant="$dueInfo['badge_variant']" size="sm">
                                {{ $dueInfo['display_text'] }}
                            </x-ui.badge>
                            @if($dueInfo['credit_period_label'] && $dueInfo['credit_period_label'] !== 'N/A')
                                <span class="text-[11px] text-slate-500 font-medium">
                                    Credit: {{ $dueInfo['credit_period_label'] }}
                                </span>
                            @endif
                        </div>
                    </td>
                    <td class="px-6 py-4 text-xs whitespace-nowrap">
                        <div class="flex flex-col gap-1 items-start">
                            {{-- E-Invoice badge --}}
                            @if($invoice->einvoice_status === 'generated')
                                <a href="{{ route('invoices.e-invoice.document', $invoice) }}" class="inline-flex items-center gap-1 px-2 py-0.5 rounded text-[10px] font-semibold bg-emerald-50 text-emerald-700 border border-emerald-200 hover:bg-emerald-100" title="IRN: {{ $invoice->eInvoice?->irn }}">
                                    <svg class="w-3 h-3 text-emerald-600" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M5 13l4 4L19 7"/></svg>
                                    IRN Active
                                </a>
                            @elseif($invoice->einvoice_status === 'pending')
                                <span class="inline-flex items-center px-2 py-0.5 rounded text-[10px] font-medium bg-amber-50 text-amber-700 border border-amber-200" title="IRN Pending">
                                    IRN Pending
                                </span>
                            @elseif($invoice->einvoice_status === 'cancelled')
                                <span class="inline-flex items-center px-2 py-0.5 rounded text-[10px] font-medium bg-rose-50 text-rose-700 border border-rose-200" title="IRN Cancelled">
                                    IRN Cancelled
                                </span>
                            @elseif($invoice->einvoice_status === 'failed')
                                <span class="inline-flex items-center px-2 py-0.5 rounded text-[10px] font-medium bg-red-50 text-red-700 border border-red-200" title="IRN Generation Failed">
                                    IRN Failed
                                </span>
                            @else
                                <span class="inline-flex items-center px-2 py-0.5 rounded text-[10px] font-medium text-slate-400 bg-slate-50 border border-slate-200" title="B2C or Non-Tax Invoice">
                                    IRN N/A
                                </span>
                            @endif

                            {{-- E-Way Bill badge --}}
                            @if($invoice->eway_bill_status === 'generated')
                                <a href="{{ route('invoices.e-way-bill', $invoice) }}" class="inline-flex items-center gap-1 px-2 py-0.5 rounded text-[10px] font-semibold bg-blue-50 text-blue-700 border border-blue-200 hover:bg-blue-100" title="E-Way Bill: {{ $invoice->eWayBill?->eway_bill_no }}">
                                    <svg class="w-3 h-3 text-blue-600" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 16V6a1 1 0 00-1-1H4a1 1 0 00-1 1v10a1 1 0 001 1h1m8-1a1 1 0 01-1 1H9m4-1V8a1 1 0 011-1h2.586a1 1 0 01.707.293l3.414 3.414a1 1 0 01.293.707V16a1 1 0 01-1 1h-1m-6-1a1 1 0 001 1h1M5 17a2 2 0 104 0m-4 0a2 2 0 114 0m6 0a2 2 0 104 0m-4 0a2 2 0 114 0"/></svg>
                                    EWB Active
                                </a>
                            @elseif($invoice->eway_bill_status === 'pending')
                                <span class="inline-flex items-center px-2 py-0.5 rounded text-[10px] font-medium bg-amber-50 text-amber-700 border border-amber-200" title="EWB Pending">
                                    EWB Pending
                                </span>
                            @elseif($invoice->eway_bill_status === 'cancelled')
                                <span class="inline-flex items-center px-2 py-0.5 rounded text-[10px] font-medium bg-rose-50 text-rose-700 border border-rose-200" title="EWB Cancelled">
                                    EWB Cancelled
                                </span>
                            @elseif($invoice->eway_bill_status === 'failed')
                                <span class="inline-flex items-center px-2 py-0.5 rounded text-[10px] font-medium bg-red-50 text-red-700 border border-red-200" title="EWB Failed">
                                    EWB Failed
                                </span>
                            @else
                                <span class="inline-flex items-center px-2 py-0.5 rounded text-[10px] font-medium text-slate-400 bg-slate-50 border border-slate-200">
                                    EWB N/A
                                </span>
                            @endif
                        </div>
                    </td>
                    <td class="px-6 py-4 text-sm text-right font-medium text-slate-900">₹{{ number_format($invoice->grand_total, 2) }}</td>
                    <td class="px-6 py-4 text-right whitespace-nowrap space-x-1">
                        <x-ui.button variant="secondary" size="sm" :href="route('invoices.preview', $invoice)">Preview</x-ui.button>
                        <x-ui.button variant="secondary" size="sm" :href="route('invoices.show', $invoice)">View</x-ui.button>
                        @if(auth()->user()?->can('invoices.edit') || auth()->user()?->can('invoices.manage') || auth()->user()?->can('sales.edit') || auth()->user()?->can('sales.manage') || auth()->user()?->hasRole('super-admin'))
                            <x-ui.button variant="secondary" size="sm" :href="route('invoices.edit', $invoice)">Edit</x-ui.button>
                        @endif
                    </td>
                </tr>
            @empty
                <tr>
                    <td colspan="9" class="p-0">
                        <x-ui.empty-state
                            title="No invoices found"
                            description="Try clearing search or filters to see more results."
                            class="border-0 rounded-none py-10"
                        >
                            <x-slot name="action">
                                <a href="{{ route('invoices.index') }}" data-reset-filters class="inline-flex items-center rounded-lg bg-indigo-600 px-3 py-2 text-xs font-semibold text-white shadow-sm hover:bg-indigo-500">
                                    Reset Filters
                                </a>
                            </x-slot>
                        </x-ui.empty-state>
                    </td>
                </tr>
            @endforelse
        </x-ui.table>
        <div class="mt-4">{{ $invoices->links() }}</div>
    </x-ui.card>
</div>
@endsection
