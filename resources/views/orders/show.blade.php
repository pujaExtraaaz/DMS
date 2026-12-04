@extends('layouts.dms')

@section('title', 'Order '.$order->order_no)

@section('content')
    <x-ui.page-header
        :title="'Order '.$order->order_no"
        :description="$order->customer->name"
    >
        <x-slot name="actions">
            <x-ui.button
                variant="secondary"
                :href="route('orders.index')"
            >
                Back
            </x-ui.button>

                @if(in_array($order->status, ['draft', 'pending']))
                    <x-ui.button
                        variant="secondary"
                        :href="route('orders.edit', $order)"
                    >
                        Edit Order
                    </x-ui.button>
                @endif

            <div class="relative inline-block text-left" x-data="{ exportOpen: false }">
                <button type="button" @click="exportOpen = !exportOpen" @click.away="exportOpen = false" class="inline-flex items-center px-4 py-2 border border-gray-300 shadow-sm text-sm font-medium rounded-lg text-gray-700 bg-white hover:bg-gray-50">
                    Export
                    <svg class="ml-1.5 h-4 w-4 text-gray-500" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7"/></svg>
                </button>
                <div x-show="exportOpen" class="origin-top-right absolute right-0 mt-2 w-48 rounded-lg shadow-lg bg-white ring-1 ring-black ring-opacity-5 z-50 py-1" style="display: none;">
                    <a href="{{ route('orders.export.single', ['order' => $order, 'format' => 'xlsx']) }}" class="flex items-center px-4 py-2 text-xs text-gray-700 hover:bg-gray-100 font-medium">Excel (.xlsx)</a>
                    <a href="{{ route('orders.export.single', ['order' => $order, 'format' => 'csv']) }}" class="flex items-center px-4 py-2 text-xs text-gray-700 hover:bg-gray-100 font-medium">CSV</a>
                    <a href="{{ route('orders.export.single', ['order' => $order, 'format' => 'pdf']) }}" class="flex items-center px-4 py-2 text-xs text-gray-700 hover:bg-gray-100 font-medium">PDF</a>
                </div>
            </div>

            @can('update', $order)
                <x-ui.button
                    variant="secondary"
                    :href="route('orders.edit', $order)"
                >
                    Edit
                </x-ui.button>
            @endcan

            @can('approve', $order)
                @if(in_array($order->status, ['pending', 'draft']))
                    <form
                        method="POST"
                        action="{{ route('orders.approve', $order) }}"
                        class="inline-flex flex-wrap items-center gap-2"
                    >
                        @csrf

                        <input
                            type="text"
                            name="approved_by_name"
                            value="{{ old('approved_by_name', auth()->user()->name ?? '') }}"
                            maxlength="100"
                            required
                            placeholder="Approved By"
                            class="w-44 rounded-lg border-gray-300 text-sm shadow-sm focus:border-indigo-500 focus:ring-indigo-500"
                        >

                        <input
                            type="text"
                            name="credit_override_reason"
                            value="{{ old('credit_override_reason') }}"
                            maxlength="1000"
                            placeholder="Credit Override Reason (If Blocked)"
                            class="w-64 rounded-lg border-gray-300 text-sm shadow-sm focus:border-indigo-500 focus:ring-indigo-500"
                        >

                        <x-ui.button
                            type="submit"
                            variant="primary"
                        >
                            Approve
                        </x-ui.button>
                    </form>
                @endif
            @endcan

            @can('convert', $order)
                @if(in_array($order->status, ['approved', 'pending'], true))
                    <form
                        method="POST"
                        action="{{ route('orders.convert', $order) }}"
                        class="inline"
                        onsubmit="return confirm('Convert this order into an invoice?')"
                    >
                        @csrf

                        <x-ui.button
                            type="submit"
                            variant="primary"
                        >
                            Convert to Invoice
                        </x-ui.button>
                    </form>
                @endif
            @endcan

            @can('cancel', $order)
                @if(in_array($order->status, ['draft', 'pending', 'approved']))
                    <form
                        method="POST"
                        action="{{ route('orders.cancel', $order) }}"
                        class="inline"
                        onsubmit="return confirm('Cancel this order? This cannot be undone.')"
                    >
                        @csrf

                        <x-ui.button
                            type="submit"
                            variant="danger"
                        >
                            Cancel
                        </x-ui.button>
                    </form>
                @endif
            @endcan

            @if($order->invoice)
                <x-ui.button
                    variant="ghost"
                    :href="route('invoices.show', $order->invoice)"
                >
                    View Invoice
                </x-ui.button>
            @endif
            @if(! in_array($order->status, ['cancelled'], true))
                <x-ui.button
                    variant="secondary"
                    :href="route('delivery-challans.create', ['customer_id' => $order->customer_id, 'order_id' => $order->id, 'invoice_id' => $order->invoice?->id])"
                >
                    Delivery Challan
                </x-ui.button>
            @endif
        </x-slot>
    </x-ui.page-header>

    <div class="grid grid-cols-1 lg:grid-cols-3 gap-6">
        <div class="lg:col-span-2 space-y-6">
            <x-ui.card
                title="Line Items"
            >
            <x-ui.table>
                <x-slot name="head">
                    <tr>
                        <th class="px-6 py-3 text-left text-xs font-semibold text-gray-500">
                            Product
                        </th>

                        <th class="px-6 py-3 text-left text-xs font-semibold text-gray-500">
                            UOM
                        </th>

                        <th class="px-6 py-3 text-right text-xs font-semibold text-gray-500">
                            Qty
                        </th>

                        <th class="px-6 py-3 text-right text-xs font-semibold text-gray-500">
                            Price
                        </th>

                        <th class="px-6 py-3 text-right text-xs font-semibold text-gray-500">
                            Total
                        </th>
                    </tr>
                </x-slot>

                @foreach($order->items as $item)
                    <tr>
                        <td class="px-6 py-4 text-sm">
                            <div class="flex items-center gap-2.5">
                                <x-ui.product-thumbnail :src="$item->product?->image_url" :alt="$item->product?->name" size="sm" />
                                <div>
                                    <div class="font-medium">
                                        {{ $item->product->name }}
                                    </div>

                                    <div class="text-xs text-gray-500">
                                        {{ $item->product->sku }}
                                    </div>
                                </div>
                            </div>
                        </td>

                        <td class="px-6 py-4 text-sm">
                            {{ $item->uom->code }}
                        </td>

                        <td class="px-6 py-4 text-sm text-right">
                            {{ $item->quantity }}
                            @if((float) $item->reserved_qty > 0 || (float) $item->back_order_qty > 0)
                                <div class="text-xs text-gray-500">
                                    R: {{ $item->reserved_qty }} · D: {{ $item->delivered_qty }} · BO: {{ $item->back_order_qty }}
                                </div>
                            @endif
                        </td>

                        <td class="px-6 py-4 text-sm text-right">
                            ₹{{ number_format($item->unit_price, 2) }}
                        </td>

                        <td class="px-6 py-4 text-sm font-medium text-right">
                            ₹{{ number_format($item->line_total, 2) }}
                        </td>
                    </tr>
                @endforeach
            </x-ui.table>
            <div class="p-4 border-t border-slate-100 bg-slate-50/50">
                <h4 class="text-xs font-bold tracking-wider text-slate-500 mb-2">Addresses</h4>
                <div class="grid grid-cols-1 md:grid-cols-2 gap-4 text-sm">
                    <div class="p-3 bg-white rounded-lg border border-slate-200">
                        <span class="text-xs font-semibold uppercase text-slate-500">Billing Address</span>
                        <div class="mt-1 font-medium text-slate-800 whitespace-pre-line">{{ $order->billing_address ?: ($order->customer->address ?: '—') }}</div>
                    </div>
                    <div class="p-3 bg-white rounded-lg border border-slate-200">
                        <span class="text-xs font-semibold uppercase text-slate-500">Delivery Address</span>
                        <div class="mt-1 font-medium text-slate-800 whitespace-pre-line">{{ $order->shipping_address ?: ($order->billing_address ?: ($order->customer->shipping_address ?: ($order->customer->address ?: '—'))) }}</div>
                    </div>
                </div>
            </div>
        </x-ui.card>

        {{-- Payment Terms & Advance Details --}}
        <x-ui.card title="Payment Terms & Advance Details">
            <div class="grid grid-cols-1 md:grid-cols-3 gap-4 text-sm mb-4">
                <div class="p-3 bg-slate-50 rounded-lg border border-slate-200">
                    <span class="text-xs font-medium text-slate-500">Advance Amount Received</span>
                    <div class="text-lg font-bold text-emerald-700 mt-1">₹{{ number_format($order->advance_amount ?? 0, 2) }}</div>
                    @if($order->advance_percentage)
                        <span class="text-xs text-slate-500 font-medium">{{ number_format($order->advance_percentage, 2) }}% of total</span>
                    @endif
                </div>
                <div class="p-3 bg-slate-50 rounded-lg border border-slate-200">
                    <span class="text-xs font-medium text-slate-500">Balance Amount Pending</span>
                    <div class="text-lg font-bold text-indigo-700 mt-1">₹{{ number_format($order->balance_amount ?? max(0, $order->grand_total - ($order->advance_amount ?? 0)), 2) }}</div>
                </div>
                <div class="p-3 bg-slate-50 rounded-lg border border-slate-200">
                    <span class="text-xs font-medium text-slate-500">Order Grand Total</span>
                    <div class="text-lg font-bold text-slate-800 mt-1">₹{{ dms_format_total($order->grand_total) }}</div>
                </div>
            </div>

            <div>
                <span class="text-xs font-semibold uppercase text-slate-500">Payment Terms / Schedule</span>
                <div class="mt-1 p-3 bg-white rounded-lg border border-slate-200 text-sm text-slate-700 whitespace-pre-line">
                    {{ $order->payment_terms ?: 'No special payment terms recorded.' }}
                </div>
            </div>
        </x-ui.card>

        {{-- Sales, Delivery & Additional Details --}}
        <x-ui.card title="Sales, Delivery & Reference Details">
            <div class="grid grid-cols-1 md:grid-cols-2 gap-4 text-sm">
                <div class="space-y-3">
                    <div class="flex justify-between border-b pb-2">
                        <span class="text-slate-500">Salesperson</span>
                        <span class="font-medium text-slate-800">{{ $order->salesperson?->name ?: ($order->salesperson_name ?: '—') }}</span>
                    </div>
                    <div class="flex justify-between border-b pb-2">
                        <span class="text-slate-500">Reference No / Enquiry</span>
                        <span class="font-medium text-slate-800">{{ $order->reference_no ?: '—' }}</span>
                    </div>
                    <div class="flex justify-between border-b pb-2">
                        <span class="text-slate-500">Terms of Delivery</span>
                        <span class="font-medium text-slate-800">
                            @if($order->terms_of_delivery === 'freight_inclusive')
                                Freight Inclusive
                            @elseif($order->terms_of_delivery === 'freight_exclusive')
                                Freight Exclusive
                            @else
                                {{ $order->terms_of_delivery ?: '—' }}
                            @endif
                        </span>
                    </div>
                    <div class="flex justify-between">
                        <span class="text-slate-500">Fulfilment Mode</span>
                        <span class="font-medium text-slate-800">{{ $order->fulfilment_mode ? ucfirst($order->fulfilment_mode) : '—' }}</span>
                    </div>
                </div>

                <div class="space-y-3">
                    <div class="flex justify-between border-b pb-2">
                        <span class="text-slate-500">Supervisor / Caretaker Phone</span>
                        <span class="font-medium text-slate-800">{{ $order->caretaker_phone ?: '—' }}</span>
                    </div>
                    <div class="flex justify-between border-b pb-2">
                        <span class="text-slate-500">Architect / Firm</span>
                        <span class="font-medium text-slate-800">{{ $order->architect_name ?: '—' }}</span>
                    </div>
                    <div class="flex justify-between">
                        <span class="text-slate-500">Architect Phone</span>
                        <span class="font-medium text-slate-800">{{ $order->architect_phone ?: '—' }}</span>
                    </div>
                </div>
            </div>
        </x-ui.card>
    </div>

    <div class="space-y-6">
        <x-ui.card title="Summary">
            <dl class="space-y-3 text-sm">
                <div class="flex justify-between">
                    <dt class="text-gray-500">Status</dt>
                    <dd>
                        <x-ui.badge variant="info">
                            {{ ucfirst($order->status) }}
                        </x-ui.badge>
                    </dd>
                </div>

                <div class="flex justify-between">
                    <dt class="text-gray-500">Order Date</dt>
                    <dd>
                        {{ $order->order_date->format('d M Y') }}
                    </dd>
                </div>

                <div class="flex justify-between">
                    <dt class="text-gray-500">Due Date</dt>
                    <dd>
                        {{ $order->due_date?->format('d M Y') ?? '—' }}
                    </dd>
                </div>

                <div class="flex justify-between">
                    <dt class="text-gray-500">Fulfilment</dt>
                    <dd>
                        {{ $order->fulfilment_mode ? ucfirst($order->fulfilment_mode) : '—' }}
                        @if($order->back_order)
                            <span class="ml-1 text-xs text-amber-600">Back-order</span>
                        @endif
                    </dd>
                </div>

                <div class="flex justify-between">
                    <dt class="text-gray-500">Credit Check</dt>
                    <dd>
                        {{ ucfirst(str_replace('_', ' ', $order->credit_check_status ?? 'pending')) }}
                    </dd>
                </div>

                <div class="flex justify-between">
                    <dt class="text-gray-500">Customer</dt>
                    <dd class="text-right">
                        {{ $order->customer->name }}
                        @if(filled($order->customer->phone))
                            <div class="text-xs text-gray-500">
                                {{ $order->customer->phone }}
                            </div>
                        @endif
                    </dd>
                </div>

                <div class="flex justify-between">
                    <dt class="text-gray-500">Customer Type</dt>
                    <dd>
                        {{ $order->customer->customerType?->name ?? '—' }}
                    </dd>
                </div>

                <div class="flex justify-between">
                    <dt class="text-gray-500">Area</dt>
                    <dd>
                        {{ $order->customer->area?->name ?? '—' }}
                    </dd>
                </div>

                <div class="flex justify-between">
                    <dt class="text-gray-500">Created By</dt>
                    <dd class="font-medium">
                        {{ $order->created_by_name ?: ($order->salesperson?->name ?? '—') }}
                    </dd>
                </div>

                <div class="flex justify-between">
                    <dt class="text-gray-500">Last Edited By</dt>
                    <dd class="font-medium">
                        {{ $order->updated_by_name ?: '—' }}
                    </dd>
                </div>

                <div class="flex justify-between">
                    <dt class="text-gray-500">Approved By</dt>
                    <dd class="font-medium">
                        {{ $order->approved_by_name ?: ($order->approver->name ?? '—') }}
                    </dd>
                </div>

                <div class="flex justify-between">
                    <dt class="text-gray-500">Approved At</dt>
                    <dd>
                        {{ $order->approved_at?->format('d M Y, h:i A') ?? '—' }}
                    </dd>
                </div>

                <div class="border-t pt-3 flex justify-between">
                    <dt class="text-gray-500">Subtotal</dt>
                    <dd>
                        ₹{{ number_format($order->subtotal, 2) }}
                    </dd>
                </div>

                <div class="flex justify-between">
                    <dt class="text-gray-500">Discount</dt>
                    <dd>
                        ₹{{ number_format($order->discount_amount, 2) }}
                    </dd>
                </div>

                <div class="flex justify-between">
                    <dt class="text-gray-500">Tax</dt>
                    <dd>
                        ₹{{ number_format($order->tax_amount, 2) }}
                    </dd>
                </div>

                <div class="border-t pt-3 flex justify-between font-semibold text-base">
                    <dt>Grand Total</dt>
                    <dd>
                        ₹{{ dms_format_total($order->grand_total) }}
                    </dd>
                </div>

                <div class="flex justify-between text-emerald-700">
                    <dt>Advance Received</dt>
                    <dd class="font-semibold">
                        ₹{{ number_format($order->advance_amount ?? 0, 2) }}
                        @if($order->advance_percentage)
                            <span class="text-xs text-emerald-600 font-normal">({{ number_format($order->advance_percentage, 1) }}%)</span>
                        @endif
                    </dd>
                </div>

                <div class="flex justify-between text-indigo-700 font-semibold">
                    <dt>Balance Pending</dt>
                    <dd>
                        ₹{{ number_format($order->balance_amount ?? max(0, $order->grand_total - ($order->advance_amount ?? 0)), 2) }}
                    </dd>
                </div>
            </dl>

            @if($order->approved_at)
                <div class="mt-5 rounded-lg bg-gray-50 p-3 text-sm">
                    <p class="font-medium">
                        Approved
                    </p>

                    <p class="text-gray-500">
                        {{ $order->approved_at->format('d M Y H:i') }}
                        by
                        {{ $order->approver?->name ?? '—' }}
                    </p>
                </div>
            @endif

            @if($order->notes)
                <div class="mt-5">
                    <p class="text-xs font-semibold uppercase text-gray-500">
                        Notes
                    </p>

                    <p class="mt-1 text-sm text-gray-700 whitespace-pre-line">
                        {{ $order->notes }}
                    </p>
                </div>
            @endif

            @if($order->invoice)
                <div class="mt-5 rounded-lg bg-emerald-50 p-4">
                    <p class="text-sm font-semibold text-emerald-800">
                        Invoice Created
                    </p>

                    <a
                        href="{{ route('invoices.show', $order->invoice) }}"
                        class="mt-1 inline-block text-sm text-emerald-700 underline"
                    >
                        {{ $order->invoice->invoice_no }}
                    </a>
                </div>
            @endif

            @if($order->deliveryChallans->isNotEmpty())
                <div class="mt-5">
                    <p class="text-xs font-semibold uppercase text-gray-500">Delivery Challans</p>
                    <ul class="mt-2 space-y-1 text-sm">
                        @foreach($order->deliveryChallans as $dc)
                            <li class="flex justify-between gap-2">
                                <a href="{{ route('delivery-challans.show', $dc) }}" class="font-mono text-indigo-600 hover:underline">{{ $dc->challan_no }}</a>
                                <span class="text-slate-500">{{ ucfirst($dc->status) }}</span>
                            </li>
                        @endforeach
                    </ul>
                </div>
            @endif
        </x-ui.card>
    </div>
</div>
@endsection