@extends('layouts.dms')
@section('title', 'Sales Register')
@section('content')
@php
    $kpiBase = request()->except(['export', 'page', 'balance', 'status']);
    $kpiAllUrl = route('reports.sales', $kpiBase);
    $kpiCollectedUrl = route('reports.sales', array_merge($kpiBase, ['balance' => 'collected']));
    $kpiOutstandingUrl = route('reports.sales', array_merge($kpiBase, ['balance' => 'outstanding']));
    $activeBalance = request('balance');
    $activeStatus = request('status');
@endphp
<x-ui.page-header title="Sales Register" description="Invoice-wise sales for the selected period with automatic totals">
    <x-slot name="actions">
        @if(\Illuminate\Support\Facades\Route::has('invoices.index'))
            <a href="{{ route('invoices.index') }}" class="inline-flex shrink-0 rounded-xl border border-slate-300 bg-white px-3 py-1.5 text-xs font-semibold text-slate-700 hover:bg-slate-50">Sales Invoices</a>
        @endif
        <a href="{{ request()->fullUrlWithQuery(['export' => 'csv']) }}" class="inline-flex shrink-0 rounded-xl border border-slate-300 bg-white px-3 py-1.5 text-xs font-semibold text-slate-700 hover:bg-slate-50">⬇ CSV</a>
        <a href="{{ request()->fullUrlWithQuery(['export' => 'pdf']) }}" class="inline-flex shrink-0 rounded-xl bg-indigo-600 px-3 py-1.5 text-xs font-semibold text-white hover:bg-indigo-700">⬇ PDF</a>
        <button type="button" onclick="window.print()" class="inline-flex shrink-0 rounded-xl border border-slate-300 bg-white px-3 py-1.5 text-xs font-semibold text-slate-700 hover:bg-slate-50">🖨 Print</button>
    </x-slot>
</x-ui.page-header>

@include('reporting.partials.integrity-hints')

<x-ui.report-filters
    :date-from="$dateFrom"
    :date-to="$dateTo"
    search-placeholder="Search invoice no, party, salesperson initials..."
    :reset-url="route('reports.sales')"
    :show-party="true"
    :show-salesperson="true"
    :show-unassigned-salesperson="true"
    :show-status="true"
    :statuses="['draft', 'issued', 'partial', 'paid', 'cancelled']"
    :show-branch="true"
    :show-brand="true"
    :show-category="true"
    :show-product="true"
    :customers="$customers"
    :salespeople="$salespeople"
    :branches="$branches"
    :brands="$brands"
    :categories="$categories"
    :products="$products"
/>

{{-- Period sales totals (auto-calculated for selected date filters) --}}
<div class="mb-2 text-xs font-medium text-slate-500">
    Period sales: {{ \Carbon\Carbon::parse($dateFrom)->format('d M Y') }} → {{ \Carbon\Carbon::parse($dateTo)->format('d M Y') }}
</div>
<div class="grid grid-cols-1 gap-4 mb-6 md:grid-cols-3 lg:grid-cols-6">
    <x-ui.stat-card
        label="Total Invoices"
        value="{{ $summary['count'] }}"
        accent="indigo"
        :href="$kpiAllUrl"
        class="{{ ! $activeBalance && ! $activeStatus ? 'ring-2 ring-indigo-400' : '' }}"
    />
    <x-ui.stat-card
        label="Subtotal"
        value="₹{{ dms_format_total($summary['subtotal'], 0) }}"
        accent="blue"
        :href="$kpiAllUrl"
    />
    <x-ui.stat-card
        label="Tax"
        value="₹{{ dms_format_total($summary['tax'], 0) }}"
        accent="purple"
        :href="$kpiAllUrl"
    />
    <x-ui.stat-card
        label="Period Sales Total"
        value="₹{{ dms_format_total($summary['total'], 0) }}"
        accent="violet"
        :href="$kpiAllUrl"
    />
    <x-ui.stat-card
        label="Collected"
        value="₹{{ dms_format_total($summary['collected'], 0) }}"
        change="{{ ($summary['percentage_collected'] ?? 0).'% collected' }}"
        change-type="positive"
        accent="emerald"
        :href="$kpiCollectedUrl"
        class="{{ $activeBalance === 'collected' ? 'ring-2 ring-emerald-400' : '' }}"
    />
    <x-ui.stat-card
        label="Outstanding"
        value="₹{{ dms_format_total($summary['outstanding'], 0) }}"
        accent="rose"
        :href="$kpiOutstandingUrl"
        class="{{ $activeBalance === 'outstanding' ? 'ring-2 ring-rose-400' : '' }}"
    />
</div>

{{-- Status & Customer Breakdowns --}}
<div class="grid grid-cols-1 gap-6 mb-6 lg:grid-cols-2">
    {{-- By Status --}}
    <x-ui.card title="By Status">
        <div class="space-y-3">
            @forelse($byStatus as $status => $count)
                @php
                    $statusColors = ['draft' => 'gray', 'issued' => 'blue', 'partial' => 'amber', 'paid' => 'emerald', 'cancelled' => 'red'];
                    $color = $statusColors[$status] ?? 'gray';
                    $statusUrl = route('reports.sales', array_merge($kpiBase, ['status' => $status]));
                @endphp
                <a href="{{ $statusUrl }}" class="flex items-center justify-between rounded-xl px-2 py-1.5 transition hover:bg-slate-50 {{ $activeStatus === $status ? 'bg-indigo-50 ring-1 ring-indigo-200' : '' }}">
                    <div class="flex items-center gap-2">
                        <x-ui.badge :variant="$color">{{ ucfirst($status) }}</x-ui.badge>
                        <span class="text-sm text-slate-600">{{ $count }} invoice{{ $count != 1 ? 's' : '' }}</span>
                    </div>
                    <span class="text-sm font-semibold text-slate-900">{{ $summary['count'] > 0 ? round(($count / $summary['count']) * 100) : 0 }}%</span>
                </a>
            @empty
                <p class="text-sm text-slate-500">No invoices</p>
            @endforelse
        </div>
    </x-ui.card>

    {{-- Top Customers --}}
    <x-ui.card title="Top Customers">
        <div class="space-y-3">
            @forelse($byCustomer->sortByDesc('total')->take(5) as $customerId => $row)
                @php
                    $customerUrl = route('reports.sales', array_merge($kpiBase, ['customer_id' => $customerId]));
                @endphp
                <a href="{{ $customerUrl }}" class="flex items-center justify-between rounded-xl px-2 py-1.5 transition hover:bg-slate-50 {{ (string) request('customer_id') === (string) $customerId ? 'bg-indigo-50 ring-1 ring-indigo-200' : '' }}">
                    <div>
                        <p class="text-sm font-medium text-slate-900">{{ $row['customer'] }}</p>
                        <p class="text-xs text-slate-500">{{ $row['count'] }} invoice{{ $row['count'] != 1 ? 's' : '' }}</p>
                    </div>
                    <div class="text-right">
                        <p class="text-sm font-semibold text-slate-900">₹{{ dms_format_total($row['total'], 0) }}</p>
                        <p class="text-xs text-emerald-600">{{ $row['total'] > 0 ? round(($row['collected'] / $row['total']) * 100) : 0 }}% collected</p>
                    </div>
                </a>
            @empty
                <p class="text-sm text-slate-500">No customers</p>
            @endforelse
        </div>
    </x-ui.card>
</div>

{{-- Detailed Invoices Table --}}
<x-ui.card title="Invoice Details">
    <div class="overflow-x-auto">
        <table class="min-w-full border-collapse text-sm" data-report-table>
            <thead class="bg-slate-50 border-b border-slate-200">
                <tr>
                    <x-ui.sortable-th column="invoice_no" :current-sort="$sort ?? 'invoice_date'" :current-direction="$direction ?? 'desc'">Invoice</x-ui.sortable-th>
                    <x-ui.sortable-th column="customer" :current-sort="$sort ?? 'invoice_date'" :current-direction="$direction ?? 'desc'">Customer</x-ui.sortable-th>
                    <x-ui.sortable-th column="salesperson" :current-sort="$sort ?? 'invoice_date'" :current-direction="$direction ?? 'desc'">Salesperson</x-ui.sortable-th>
                    <x-ui.sortable-th column="status" :current-sort="$sort ?? 'invoice_date'" :current-direction="$direction ?? 'desc'" align="center">Status</x-ui.sortable-th>
                    <x-ui.sortable-th column="invoice_date" :current-sort="$sort ?? 'invoice_date'" :current-direction="$direction ?? 'desc'" default-direction="desc" align="right">Date</x-ui.sortable-th>
                    <th class="px-4 py-3 text-right font-semibold text-slate-600">Items</th>
                    <x-ui.sortable-th column="subtotal" :current-sort="$sort ?? 'invoice_date'" :current-direction="$direction ?? 'desc'" default-direction="asc" align="right">Subtotal</x-ui.sortable-th>
                    <x-ui.sortable-th column="tax_amount" :current-sort="$sort ?? 'invoice_date'" :current-direction="$direction ?? 'desc'" default-direction="asc" align="right">Tax</x-ui.sortable-th>
                    <x-ui.sortable-th column="grand_total" :current-sort="$sort ?? 'invoice_date'" :current-direction="$direction ?? 'desc'" default-direction="asc" align="right">Total</x-ui.sortable-th>
                    <x-ui.sortable-th column="paid_amount" :current-sort="$sort ?? 'invoice_date'" :current-direction="$direction ?? 'desc'" default-direction="asc" align="right">Collected</x-ui.sortable-th>
                    <th class="px-4 py-3 text-right font-semibold text-slate-600">Outstanding</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-slate-100">
                @php $totalItems = 0; $totalSubtotalCol = 0; $totalTaxCol = 0; $totalGrandCol = 0; $totalPaidCol = 0; $totalOutstandingCol = 0; @endphp
                @forelse($invoices as $invoice)
                    @php
                        $outstanding = dms_round_total($invoice->grand_total) - dms_round_total($invoice->paid_amount);
                        $itemCount = $invoice->items->count();
                        $totalItems += $itemCount;
                        $totalSubtotalCol += dms_round_total($invoice->subtotal);
                        $totalTaxCol += dms_round_total($invoice->tax_amount);
                        $totalGrandCol += dms_round_total($invoice->grand_total);
                        $totalPaidCol += dms_round_total($invoice->paid_amount);
                        $totalOutstandingCol += $outstanding;
                        $rowSearch = trim(($invoice->invoice_no ?? '').' '.($invoice->customer?->name ?? '').' '.($invoice->salesperson?->name ?? '').' '.($invoice->status ?? ''));
                    @endphp
                    <tr class="hover:bg-slate-50" data-search="{{ $rowSearch }}">
                        <td class="px-4 py-3">
                            <a href="{{ route('invoices.show', ['invoice' => $invoice, 'return_url' => request()->fullUrl()]) }}" class="text-indigo-600 hover:text-indigo-700 font-medium">{{ $invoice->invoice_no }}</a>
                        </td>
                        <td class="px-4 py-3 text-slate-700">{{ $invoice->customer->name }}</td>
                        <td class="px-4 py-3 text-slate-700">{{ $invoice->salesperson?->name ?: '—' }}</td>
                        <td class="px-4 py-3 text-center">
                            @php
                                $statusColors = ['draft' => 'gray', 'issued' => 'blue', 'partial' => 'amber', 'paid' => 'emerald', 'cancelled' => 'red'];
                            @endphp
                            <x-ui.badge :variant="$statusColors[$invoice->status] ?? 'gray'">{{ ucfirst($invoice->status) }}</x-ui.badge>
                        </td>
                        <td class="px-4 py-3 text-right text-slate-700">{{ $invoice->invoice_date->format('d M Y') }}</td>
                        <td class="px-4 py-3 text-right text-slate-700">{{ $itemCount }}</td>
                        <td class="px-4 py-3 text-right text-slate-700">₹{{ dms_format_total($invoice->subtotal, 0) }}</td>
                        <td class="px-4 py-3 text-right text-slate-700">₹{{ dms_format_total($invoice->tax_amount, 0) }}</td>
                        <td class="px-4 py-3 text-right font-semibold text-slate-900">₹{{ dms_format_total($invoice->grand_total, 0) }}</td>
                        <td class="px-4 py-3 text-right {{ $invoice->paid_amount > 0 ? 'text-emerald-600 font-semibold' : 'text-slate-700' }}">₹{{ dms_format_total($invoice->paid_amount, 0) }}</td>
                        <td class="px-4 py-3 text-right {{ $outstanding > 0 ? 'text-rose-600 font-semibold' : 'text-emerald-600' }}">₹{{ dms_format_total($outstanding, 0) }}</td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="11" class="px-4 py-8" data-report-empty>
                            <x-ui.empty-state title="No invoices found" description="Adjust filters and try again" />
                        </td>
                    </tr>
                @endforelse
                @if($invoices->isNotEmpty())
                    <tr class="bg-slate-50 font-semibold text-slate-900 border-t-2 border-slate-300" data-report-empty>
                        <td colspan="5" class="px-4 py-4 text-right">TOTALS</td>
                        <td class="px-4 py-4 text-right">{{ $totalItems }}</td>
                        <td class="px-4 py-4 text-right">₹{{ dms_format_total($totalSubtotalCol, 0) }}</td>
                        <td class="px-4 py-4 text-right">₹{{ dms_format_total($totalTaxCol, 0) }}</td>
                        <td class="px-4 py-4 text-right">₹{{ dms_format_total($totalGrandCol, 0) }}</td>
                        <td class="px-4 py-4 text-right text-emerald-600">₹{{ dms_format_total($totalPaidCol, 0) }}</td>
                        <td class="px-4 py-4 text-right text-rose-600">₹{{ dms_format_total($totalOutstandingCol, 0) }}</td>
                    </tr>
                @endif
            </tbody>
        </table>
    </div>
</x-ui.card>
@endsection
