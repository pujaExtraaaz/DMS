@extends('layouts.dms')
@section('title', 'Sales Report')
@section('content')
<x-ui.page-header title="Sales Report" description="Comprehensive sales analysis and invoicing details">
    <x-slot name="actions">
        @if(\Illuminate\Support\Facades\Route::has('invoices.index'))
            <a href="{{ route('invoices.index') }}" class="rounded-lg border border-slate-300 bg-white px-3 py-1.5 text-xs font-semibold text-slate-700 hover:bg-slate-50">Sales Invoices</a>
        @endif
        <a href="{{ request()->fullUrlWithQuery(['export' => 'csv']) }}" class="rounded-lg border border-slate-300 bg-white px-3 py-1.5 text-xs font-semibold text-slate-700 hover:bg-slate-50">⬇ CSV</a>
        <a href="{{ request()->fullUrlWithQuery(['export' => 'pdf']) }}" class="rounded-lg bg-indigo-600 px-3 py-1.5 text-xs font-semibold text-white hover:bg-indigo-700">⬇ PDF</a>
        <button type="button" onclick="window.print()" class="rounded-lg border border-slate-300 bg-white px-3 py-1.5 text-xs font-semibold text-slate-700 hover:bg-slate-50">🖨 Print</button>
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

{{-- Summary KPIs --}}
<div class="grid grid-cols-1 gap-4 mb-6 md:grid-cols-3 lg:grid-cols-6">
    <x-ui.stat-card label="Total Invoices" value="{{ $summary['count'] }}" accent="indigo" />
    <x-ui.stat-card label="Subtotal" value="₹{{ number_format($summary['subtotal'], 2) }}" accent="blue" />
    <x-ui.stat-card label="Tax" value="₹{{ number_format($summary['tax'], 2) }}" accent="purple" />
    <x-ui.stat-card label="Gross Total" value="₹{{ dms_format_total($summary['total']) }}" accent="violet" />
    <x-ui.stat-card label="Collected" value="₹{{ number_format($summary['collected'], 2) }}" change="{{ ($summary['percentage_collected'] ?? 0).'% collected' }}" change-type="positive" accent="emerald" />
    <x-ui.stat-card label="Outstanding" value="₹{{ number_format($summary['outstanding'], 2) }}" accent="rose" />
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
                @endphp
                <div class="flex items-center justify-between">
                    <div class="flex items-center gap-2">
                        <x-ui.badge :variant="$color">{{ ucfirst($status) }}</x-ui.badge>
                        <span class="text-sm text-slate-600">{{ $count }} invoice{{ $count != 1 ? 's' : '' }}</span>
                    </div>
                    <span class="text-sm font-semibold text-slate-900">{{ round(($count / $summary['count']) * 100) }}%</span>
                </div>
            @empty
                <p class="text-sm text-slate-500">No invoices</p>
            @endforelse
        </div>
    </x-ui.card>

    {{-- Top Customers --}}
    <x-ui.card title="Top Customers">
        <div class="space-y-3">
            @forelse($byCustomer->sortByDesc('total')->take(5) as $row)
                <div class="flex items-center justify-between">
                    <div>
                        <p class="text-sm font-medium text-slate-900">{{ $row['customer'] }}</p>
                        <p class="text-xs text-slate-500">{{ $row['count'] }} invoice{{ $row['count'] != 1 ? 's' : '' }}</p>
                    </div>
                    <div class="text-right">
                        <p class="text-sm font-semibold text-slate-900">₹{{ dms_format_total($row['total']) }}</p>
                        <p class="text-xs text-emerald-600">{{ round(($row['collected'] / $row['total']) * 100) }}% collected</p>
                    </div>
                </div>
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
                        $outstanding = dms_round_total($invoice->grand_total) - (float) $invoice->paid_amount;
                        $itemCount = $invoice->items->count();
                        $totalItems += $itemCount;
                        $totalSubtotalCol += $invoice->subtotal;
                        $totalTaxCol += $invoice->tax_amount;
                        $totalGrandCol += dms_round_total($invoice->grand_total);
                        $totalPaidCol += $invoice->paid_amount;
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
                        <td class="px-4 py-3 text-right text-slate-700">₹{{ number_format($invoice->subtotal, 2) }}</td>
                        <td class="px-4 py-3 text-right text-slate-700">₹{{ number_format($invoice->tax_amount, 2) }}</td>
                        <td class="px-4 py-3 text-right font-semibold text-slate-900">₹{{ dms_format_total($invoice->grand_total) }}</td>
                        <td class="px-4 py-3 text-right {{ $invoice->paid_amount > 0 ? 'text-emerald-600 font-semibold' : 'text-slate-700' }}">₹{{ number_format($invoice->paid_amount, 2) }}</td>
                        <td class="px-4 py-3 text-right {{ $outstanding > 0 ? 'text-rose-600 font-semibold' : 'text-emerald-600' }}">₹{{ dms_format_total($outstanding) }}</td>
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
                        <td class="px-4 py-4 text-right">₹{{ number_format($totalSubtotalCol, 2) }}</td>
                        <td class="px-4 py-4 text-right">₹{{ number_format($totalTaxCol, 2) }}</td>
                        <td class="px-4 py-4 text-right">₹{{ dms_format_total($totalGrandCol) }}</td>
                        <td class="px-4 py-4 text-right text-emerald-600">₹{{ dms_format_total($totalPaidCol) }}</td>
                        <td class="px-4 py-4 text-right text-rose-600">₹{{ dms_format_total($totalOutstandingCol) }}</td>
                    </tr>
                @endif
            </tbody>
        </table>
    </div>
</x-ui.card>
@endsection
