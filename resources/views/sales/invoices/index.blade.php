@extends('layouts.dms')
@section('title', 'Invoices')
@section('content')
@php
    $invoiceFiltersActive = request()->anyFilled([
        'search', 'status', 'due_filter', 'einvoice_status', 'eway_bill_status',
        'customer_id', 'salesperson_id', 'date_from', 'date_to',
    ]);
    $invoiceFilterControlClass = 'box-border h-9 w-full rounded-lg border border-slate-300 bg-white px-2.5 text-xs text-slate-700 shadow-xs focus:border-indigo-500 focus:outline-none focus:ring-1 focus:ring-indigo-500';
@endphp
<div
    id="listing-container"
    data-dynamic-container
    x-data="{ filtersExpanded: {{ $invoiceFiltersActive ? 'true' : 'false' }} }"
>
    <x-ui.page-header title="Tax Invoices">
        <x-slot name="actions">
            <x-ui.button variant="primary" :href="route('invoices.create')">+ Direct Billing</x-ui.button>
        </x-slot>
    </x-ui.page-header>

    <x-ui.card>
        <form method="GET" action="{{ route('invoices.index') }}" id="invoiceFilterForm" class="mb-4 rounded-xl border border-slate-200/70 bg-slate-50/50 p-3.5">
            <input type="hidden" name="sort" value="{{ $sort ?? request('sort', 'invoice_date') }}">
            <input type="hidden" name="direction" value="{{ $direction ?? request('direction', 'desc') }}">

            <div class="flex flex-col gap-3 lg:flex-row lg:items-center">
                <div class="relative flex-1">
                    <div class="pointer-events-none absolute inset-y-0 left-0 flex items-center pl-3 text-slate-400">
                        <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z" /></svg>
                    </div>
                    <input
                        type="text"
                        name="search"
                        id="invoiceGlobalSearchInput"
                        value="{{ request('search', $search ?? '') }}"
                        placeholder="Search Invoice No, Customer, Notes..."
                        class="w-full rounded-xl border border-slate-300 bg-white py-2 pl-9 pr-10 text-xs text-slate-800 placeholder-slate-400 shadow-xs focus:border-indigo-500 focus:ring-2 focus:ring-indigo-500/20"
                    >
                    @if(request('search') || ($search ?? false))
                        <button
                            type="button"
                            onclick="document.getElementById('invoiceGlobalSearchInput').value = ''; document.getElementById('invoiceFilterForm').submit();"
                            class="absolute inset-y-0 right-0 flex items-center pr-3 text-slate-400 hover:text-slate-600"
                            title="Clear search"
                        >
                            <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12" /></svg>
                        </button>
                    @endif
                </div>

                <div class="flex flex-wrap items-center gap-2">
                    <button
                        type="button"
                        @click="filtersExpanded = !filtersExpanded"
                        class="inline-flex min-h-[38px] items-center justify-center gap-1.5 rounded-xl border px-3.5 py-2 text-xs font-semibold shadow-xs transition whitespace-nowrap focus:outline-none focus:ring-2 focus:ring-indigo-500/20"
                        :class="filtersExpanded ? 'border-indigo-400 bg-indigo-50 text-indigo-950 font-bold' : 'border-slate-300 bg-white text-slate-900 hover:bg-slate-50 hover:border-slate-400'"
                    >
                        <svg class="h-4 w-4 shrink-0" :class="filtersExpanded ? 'text-indigo-700' : 'text-slate-800'" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M3 4a1 1 0 011-1h16a1 1 0 011 1v2.586a1 1 0 01-.293.707l-6.414 6.414a1 1 0 00-.293.707V17l-4 4v-6.586a1 1 0 00-.293-.707L3.293 7.293A1 1 0 013 6.586V4z" />
                        </svg>
                        <span>Filter Options</span>
                        <svg class="h-3 w-3 shrink-0 transition-transform" :class="[filtersExpanded ? 'rotate-180 text-indigo-700' : 'text-slate-700']" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.5">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M19 9l-7 7-7-7" />
                        </svg>
                    </button>

                    <button
                        type="submit"
                        class="inline-flex min-h-[38px] items-center justify-center gap-1.5 rounded-xl bg-indigo-600 px-4 py-2 text-xs font-semibold text-white shadow-sm transition hover:bg-indigo-700 focus:outline-none focus:ring-2 focus:ring-indigo-500 focus:ring-offset-2 whitespace-nowrap"
                    >
                        <svg class="h-3.5 w-3.5 shrink-0 text-white" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M4.5 12.75l6 6 9-13.5" />
                        </svg>
                        <span>Apply</span>
                    </button>

                    @if($invoiceFiltersActive)
                        <a
                            href="{{ route('invoices.index') }}"
                            class="inline-flex min-h-[38px] items-center justify-center gap-1.5 rounded-xl border border-slate-300 bg-white px-3.5 py-2 text-xs font-semibold text-slate-900 shadow-xs transition hover:bg-slate-50 hover:border-slate-400 focus:outline-none focus:ring-2 focus:ring-indigo-500/20 whitespace-nowrap"
                            title="Reset all filters"
                        >
                            <svg class="h-3.5 w-3.5 shrink-0 text-slate-700" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12" />
                            </svg>
                            <span>Reset</span>
                        </a>
                    @endif

                    <div class="relative inline-block text-left" x-data="{ open: false }">
                        <button
                            type="button"
                            @click="open = !open"
                            class="inline-flex min-h-[38px] items-center gap-1.5 rounded-xl border border-slate-300 bg-white px-3.5 py-2 text-xs font-semibold text-slate-900 shadow-xs hover:bg-slate-50"
                        >
                            <svg class="h-3.5 w-3.5 text-slate-500" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 16v1a3 3 0 003 3h10a3 3 0 003-3v-1m-4-4l-4 4m0 0l-4-4m4 4V4"/></svg>
                            <span>Export</span>
                        </button>
                        <div
                            x-show="open"
                            x-cloak
                            @click.away="open = false"
                            class="absolute right-0 z-20 mt-1 w-36 origin-top-right rounded-md bg-white py-1 shadow-lg ring-1 ring-black ring-opacity-5"
                        >
                            <a href="{{ request()->fullUrlWithQuery(['export' => 'xlsx']) }}" class="flex items-center px-3 py-1.5 text-xs text-slate-700 hover:bg-slate-100">Excel (.xlsx)</a>
                            <a href="{{ request()->fullUrlWithQuery(['export' => 'csv']) }}" class="flex items-center px-3 py-1.5 text-xs text-slate-700 hover:bg-slate-100">CSV</a>
                            <a href="{{ request()->fullUrlWithQuery(['export' => 'pdf']) }}" class="flex items-center px-3 py-1.5 text-xs text-slate-700 hover:bg-slate-100">PDF</a>
                        </div>
                    </div>
                </div>
            </div>

            <div x-show="filtersExpanded" x-cloak class="mt-3 grid grid-cols-2 gap-2.5 border-t border-slate-200/60 pt-3 sm:grid-cols-3 lg:grid-cols-4 xl:grid-cols-4">
                <div class="min-w-0">
                    <label class="mb-1 block text-[11px] font-semibold text-slate-600">Status</label>
                    <select name="status" data-no-search class="{{ $invoiceFilterControlClass }}">
                        <option value="">All Statuses</option>
                        @foreach(['draft', 'pending', 'paid', 'partially_paid', 'cancelled'] as $st)
                            <option value="{{ $st }}" @selected(request('status') === $st)>{{ ucfirst(str_replace('_', ' ', $st)) }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="min-w-0">
                    <label class="mb-1 block text-[11px] font-semibold text-slate-600">Due</label>
                    <select name="due_filter" data-no-search class="{{ $invoiceFilterControlClass }}">
                        <option value="">All</option>
                        <option value="due_soon" @selected(request('due_filter') === 'due_soon')>Due Soon (1-15 Days)</option>
                        <option value="due_today" @selected(request('due_filter') === 'due_today')>Due Today</option>
                        <option value="overdue" @selected(request('due_filter') === 'overdue')>Overdue</option>
                    </select>
                </div>
                <div class="min-w-0">
                    <label class="mb-1 block text-[11px] font-semibold text-slate-600">E-Invoice</label>
                    <select name="einvoice_status" data-no-search class="{{ $invoiceFilterControlClass }}">
                        <option value="">All</option>
                        <option value="not_applicable" @selected(request('einvoice_status') === 'not_applicable')>N/A</option>
                        <option value="pending" @selected(request('einvoice_status') === 'pending')>Pending</option>
                        <option value="generated" @selected(request('einvoice_status') === 'generated')>Active</option>
                        <option value="cancelled" @selected(request('einvoice_status') === 'cancelled')>Cancelled</option>
                        <option value="failed" @selected(request('einvoice_status') === 'failed')>Failed</option>
                    </select>
                </div>
                <div class="min-w-0">
                    <label class="mb-1 block text-[11px] font-semibold text-slate-600">E-Way Bill</label>
                    <select name="eway_bill_status" data-no-search class="{{ $invoiceFilterControlClass }}">
                        <option value="">All</option>
                        <option value="not_applicable" @selected(request('eway_bill_status') === 'not_applicable')>N/A</option>
                        <option value="pending" @selected(request('eway_bill_status') === 'pending')>Pending</option>
                        <option value="generated" @selected(request('eway_bill_status') === 'generated')>Active</option>
                        <option value="cancelled" @selected(request('eway_bill_status') === 'cancelled')>Cancelled</option>
                        <option value="failed" @selected(request('eway_bill_status') === 'failed')>Failed</option>
                    </select>
                </div>
                <div class="min-w-0">
                    <label class="mb-1 block text-[11px] font-semibold text-slate-600">Customer</label>
                    <select name="customer_id" class="{{ $invoiceFilterControlClass }}">
                        <option value="">All Customers</option>
                        @foreach($customers as $c)
                            <option value="{{ $c->id }}" @selected((string) request('customer_id') === (string) $c->id)>{{ $c->name }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="min-w-0">
                    <label class="mb-1 block text-[11px] font-semibold text-slate-600">Salesperson</label>
                    <select name="salesperson_id" data-no-search class="{{ $invoiceFilterControlClass }}">
                        <option value="">All Salespersons</option>
                        <option value="unassigned" @selected(request('salesperson_id') === 'unassigned')>Unassigned</option>
                        @foreach($salespersons as $sp)
                            <option value="{{ $sp->id }}" @selected((string) request('salesperson_id') === (string) $sp->id)>{{ $sp->name }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="min-w-0">
                    <label class="mb-1 block text-[11px] font-semibold text-slate-600">From</label>
                    <input type="date" name="date_from" value="{{ request('date_from') }}" class="{{ $invoiceFilterControlClass }}">
                </div>
                <div class="min-w-0">
                    <label class="mb-1 block text-[11px] font-semibold text-slate-600">To</label>
                    <input type="date" name="date_to" value="{{ request('date_to') }}" class="{{ $invoiceFilterControlClass }}">
                </div>
            </div>
        </form>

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
                    <td class="px-6 py-4 text-sm text-right font-medium text-slate-900">₹{{ dms_format_total($invoice->grand_total) }}</td>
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
