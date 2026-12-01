@extends('layouts.dms')
@section('title', 'Tax Invoice (Direct Billing)')

@section('content')
@php
    $company = ($company ?? null) ?: (\App\Domains\Organization\Models\Company::resolveCurrent() ?? \App\Domains\Organization\Models\Company::query()->first());
    $companyState = $company?->state ?? '';
    $companyGstin = $company?->gstin ?? '';
    $ewayThreshold = \App\Domains\Sales\Services\GstComplianceService::EWAY_BILL_THRESHOLD;

    $productsJson = $products->map(function ($p) {
        $isTracked = (bool) ($p->isSerialTracked() || $p->productType?->track_serial);
        $allowedUoms = $p->getAllowedUoms();
        return [
            'id' => $p->id,
            'name' => $p->name,
            'brand_id' => $p->brand_id,
            'base_uom_id' => $p->base_uom_id ? (string) $p->base_uom_id : '',
            'base_uom_code' => $p->baseUom?->code ?? $p->baseUom?->name ?? 'PCS',
            'unit' => $p->baseUom?->code ?? $p->baseUom?->name ?? 'PCS',
            'allowed_uoms' => $allowedUoms->values()->toArray(),
            'allow_unit_change' => $allowedUoms->count() > 1,
            'selling_price' => (float) $p->selling_price,
            'tax_rate' => (float) ($p->tax_rate ?? 0),
            'tracking_type' => $isTracked ? 'serial' : ($p->tracking_type ?? 'none'),
            'selling_discount_type' => $p->selling_discount_type ?? 'percent',
            'selling_discount_value' => (float) ($p->selling_discount_value ?? 0),
            'hsn_code' => $p->hsn_code ?? '',
        ];
    })->values()->toArray();

    $uomsJson = $uoms->map(fn($u) => [
        'id' => $u->id,
        'code' => $u->code,
        'name' => $u->name,
    ])->values()->toArray();

    $schemesJson = ($schemes ?? collect())->map(fn($s) => [
        'id' => $s->id,
        'code' => $s->code,
        'name' => $s->name,
        'scheme_type' => $s->scheme_type,
        'brand_id' => $s->brand_id,
        'brand_name' => $s->brand?->name,
        'product_ids' => $s->products->pluck('product_id')->filter()->map(fn($id) => (int)$id)->values()->toArray(),
        'starts_on' => optional($s->starts_on)->toDateString(),
        'ends_on' => optional($s->ends_on)->toDateString(),
        'basis' => $s->basis,
        'net_credit_notes' => (bool) $s->net_credit_notes,
        'slabs' => $s->slabs->map(fn($sl) => [
            'from_value' => (float) $sl->from_value,
            'to_value' => $sl->to_value !== null ? (float) $sl->to_value : null,
            'benefit_percent' => (float) $sl->benefit_percent,
            'benefit_amount' => (float) $sl->benefit_amount,
        ])->values()->toArray(),
    ])->values()->toArray();

    $initialOrdersJson = ($initialOrders ?? collect())->values()->toArray();
    $orderJson = $order ? [
        'id' => $order->id,
        'order_no' => $order->order_no,
        'customer_id' => $order->customer_id,
        'salesperson_id' => $order->salesperson_id,
        'credit_days' => $order->customer?->credit_days ?? 0,
        'reference_no' => $order->reference_no,
        'notes' => $order->notes,
        'billing_address_id' => $order->billing_address_id,
        'shipping_address_id' => $order->shipping_address_id,
        'billing_address' => $order->billing_address,
        'shipping_address' => $order->shipping_address,
        'delivery_state' => $order->shippingAddress?->state ?? $order->billingAddress?->state ?? $order->customer?->state,
        'items' => $order->items->map(fn($it) => [
            'product_id' => $it->product_id,
            'uom_id' => $it->uom_id,
            'quantity' => (float) $it->quantity,
            'unit_price' => (float) $it->unit_price,
            'line_total' => (float) $it->line_total,
            'serial_numbers' => is_array($it->serial_numbers) ? implode(', ', $it->serial_numbers) : ($it->serial_numbers ?? ''),
        ])->values()->toArray(),
    ] : null;

    $customersList = $customers->map(function ($c) {
        $phone = filled($c->phone) ? trim((string)$c->phone) : '';
        return [
            'id' => $c->id,
            'name' => $c->name,
            'phone' => $phone,
            'label' => $c->name . ($phone !== '' ? ' - ' . $phone : ''),
            'credit_days' => (int) ($c->credit_days ?? 0),
            'state' => $c->shipping_state ?? $c->state ?? '',
            'salesperson_id' => $c->salesperson_id,
            'gstin' => $c->gstin ?? '',
        ];
    })->values()->toArray();

    $newProductJson = ($newProduct ?? null) ? [
        'id' => $newProduct->id,
        'name' => $newProduct->name,
        'brand_id' => $newProduct->brand_id,
        'base_uom_id' => $newProduct->base_uom_id ? (string) $newProduct->base_uom_id : '',
        'base_uom_code' => $newProduct->baseUom?->code ?? $newProduct->baseUom?->name ?? 'PCS',
        'unit' => $newProduct->baseUom?->code ?? $newProduct->baseUom?->name ?? 'PCS',
        'allowed_uoms' => $newProduct->getAllowedUoms()->values()->toArray(),
        'allow_unit_change' => $newProduct->allowsUnitChange(),
        'selling_price' => (float) $newProduct->selling_price,
        'tax_rate' => (float) ($newProduct->tax_rate ?? 0),
        'tracking_type' => (bool) ($newProduct->isSerialTracked() || $newProduct->productType?->track_serial) ? 'serial' : ($newProduct->tracking_type ?? 'none'),
        'selling_discount_type' => $newProduct->selling_discount_type ?? 'percent',
        'selling_discount_value' => (float) ($newProduct->selling_discount_value ?? 0),
        'hsn_code' => $newProduct->hsn_code ?? '',
    ] : null;

    $updatedProductJson = ($updatedProduct ?? null) ? [
        'id' => $updatedProduct->id,
        'name' => $updatedProduct->name,
        'brand_id' => $updatedProduct->brand_id,
        'base_uom_id' => $updatedProduct->base_uom_id ? (string) $updatedProduct->base_uom_id : '',
        'base_uom_code' => $updatedProduct->baseUom?->code ?? $updatedProduct->baseUom?->name ?? 'PCS',
        'unit' => $updatedProduct->baseUom?->code ?? $updatedProduct->baseUom?->name ?? 'PCS',
        'allowed_uoms' => $updatedProduct->getAllowedUoms()->values()->toArray(),
        'allow_unit_change' => $updatedProduct->allowsUnitChange(),
        'selling_price' => (float) $updatedProduct->selling_price,
        'tax_rate' => (float) ($updatedProduct->tax_rate ?? 0),
        'tracking_type' => (bool) ($updatedProduct->isSerialTracked() || $updatedProduct->productType?->track_serial) ? 'serial' : ($updatedProduct->tracking_type ?? 'none'),
        'selling_discount_type' => $updatedProduct->selling_discount_type ?? 'percent',
        'selling_discount_value' => (float) ($updatedProduct->selling_discount_value ?? 0),
        'hsn_code' => $updatedProduct->hsn_code ?? '',
    ] : null;

    $savedDraftJson = $savedDraft ?? null;

    $newCustomerJson = ($newCustomer ?? null) ? [
        'id' => $newCustomer->id,
        'name' => $newCustomer->name,
        'code' => $newCustomer->code ?? '',
        'phone' => $newCustomer->phone ?? '',
        'credit_days' => (int) ($newCustomer->credit_days ?? 0),
        'state' => $newCustomer->shipping_state ?? $newCustomer->state ?? '',
        'salesperson_id' => $newCustomer->salesperson_id,
        'gstin' => $newCustomer->gstin ?? '',
    ] : null;

    $selectedSalespersonId = old('salesperson_id', $order?->salesperson_id ?? request('new_salesperson_id') ?? request('salesperson_id'));

    $newSalespersonJson = ($newSalesperson ?? null) ? [
        'id' => $newSalesperson->id,
        'name' => $newSalesperson->name,
        'email' => $newSalesperson->email,
        'phone' => $newSalesperson->phone ?? '',
    ] : null;

    $salespersonCreateUrl = route('hrms.employees.create', [
        'is_salesperson' => 1,
        'return_to' => 'invoices.create',
        'return_url' => route('invoices.create', ['returned_from' => 'salesperson_create']),
    ]);

    $partyCreateUrl = route('masters.customers.create', [
        'party_type' => \App\Domains\Master\Models\Customer::PARTY_TYPE_SUNDRY_DEBTORS,
        'return_to' => 'invoices.create',
        'return_url' => route('invoices.create', ['returned_from' => 'party_create']),
    ]);

    $selectedCustomerId = old('customer_id', $order?->customer_id ?? request('new_customer_id') ?? request('customer_id'));
    $initialCustomer = $selectedCustomerId ? $customers->firstWhere('id', $selectedCustomerId) : null;
    $initialDeliveryState = old('delivery_state', $orderJson['delivery_state'] ?? ($initialCustomer?->shipping_state ?? ($initialCustomer?->state ?? '')));
@endphp

<x-ui.page-header title="Tax Invoice (Direct Billing)">
    <x-slot name="actions">
        <x-ui.button variant="secondary" :href="route('invoices.index')">Back</x-ui.button>
    </x-slot>
</x-ui.page-header>

<form method="POST" action="{{ route('invoices.store') }}"
      x-data="salesInvoiceForm(
          @js($productsJson),
          @js($uomsJson),
          @js($schemesJson),
          @js($customersList),
          @js($orderJson),
          @js($initialOrdersJson),
          @js($companyState),
          @js($newProductJson),
          @js($savedDraftJson),
          @js($targetRow ?? null),
          @js($newCustomerJson),
          @js($newSalespersonJson),
          @js($updatedProductJson)
      )"
      x-init="init()"
      x-on:product-quick-added.window="onProductAdded($event.detail)"
      x-on:customer-quick-added.window="onCustomerAdded($event.detail)"
      @submit="handleInvoiceSubmit($event)"
      class="space-y-6">
    @csrf

    {{-- Remarks & Additional Delivery Banner at Top (Matches Purchase Invoice layout) --}}
    <div class="rounded-xl border-2 border-amber-400 bg-amber-50 p-4">
        <label class="block text-sm font-extrabold uppercase tracking-wide text-amber-950">Remarks & Additional Delivery</label>
        <p class="mt-1 text-xs font-medium text-amber-800">Put delivery instructions, transport notes, and invoice remarks here. Stays at the top so it is never missed.</p>
        <textarea name="notes" rows="2" placeholder="Delivery instructions and invoice remarks..."
                  x-model="notes"
                  class="mt-2 block w-full rounded-lg border-amber-300 bg-white text-sm font-bold text-slate-900 focus:border-amber-500 focus:ring-amber-500">{{ old('notes') }}</textarea>
        @error('notes')
            <p class="text-xs text-rose-600 mt-1">{{ $message }}</p>
        @enderror
    </div>

    {{-- Card 1: Invoice Header Details --}}
    <x-ui.card>
        <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-5 gap-4">
            {{-- Customer / Debtor Searchable Select --}}
            <div>
                <div class="flex items-center justify-between mb-1">
                    <label for="customer_id" class="block text-xs font-semibold text-slate-700 tracking-wider">Customer / Debtor *</label>
                    <a :href="partyCreateUrl" @click="saveDraftAndRedirectToParty($event)"
                       class="text-xs text-indigo-600 hover:text-indigo-800 font-semibold inline-flex items-center gap-1 cursor-pointer">
                        + Add New
                    </a>
                </div>
                <select name="customer_id" id="customer_id" x-model="customerId" @change="onCustomerChange()" required
                        class="block w-full rounded-lg border-gray-300 text-sm focus:border-indigo-500 focus:ring-indigo-500">
                    <option value="">Select customer</option>
                    @foreach($customers as $c)
                        @php
                            $cPhone = filled($c->phone) ? trim((string)$c->phone) : (filled($c->mobile_number) ? trim((string)$c->mobile_number) : '');
                        @endphp
                        <option value="{{ $c->id }}"
                                data-credit-days="{{ $c->credit_days ?? 0 }}"
                                data-state="{{ $c->shipping_state ?? ($c->state ?? '') }}"
                                data-gstin="{{ $c->gstin ?? '' }}"
                                @if(!empty($cPhone)) data-code="{{ $cPhone }}" data-subtext="{{ $cPhone }}" @elseif(!empty($c->code)) data-code="{{ $c->code }}" @endif
                                @selected(($selectedCustomerId ?? old('customer_id', $order?->customer_id)) == $c->id)>
                            {{ $c->name }}
                        </option>
                    @endforeach
                </select>
                @error('customer_id')
                    <p class="text-xs text-rose-600 mt-1">{{ $message }}</p>
                @enderror
            </div>

            {{-- Salesperson Searchable Select --}}
            <div>
                <div class="flex items-center justify-between mb-1">
                    <label for="salesperson_id" class="block text-xs font-semibold text-slate-700 tracking-wider">
                        Salesperson
                    </label>
                    <button type="button"
                            @click="openSalespersonModal()"
                            class="text-xs text-indigo-600 hover:text-indigo-800 font-semibold inline-flex items-center gap-1 cursor-pointer">
                        + Create Salesperson
                    </button>
                </div>
                <select name="salesperson_id"
                        id="salesperson_id"
                        x-model="salespersonId"
                        class="block w-full rounded-lg border-gray-300 text-sm focus:border-indigo-500 focus:ring-indigo-500">
                    <option value="">Select Salesperson (Optional)</option>
                    @foreach($salespersons as $sp)
                        <option value="{{ $sp->id }}" @selected(($selectedSalespersonId ?? old('salesperson_id', $order?->salesperson_id)) == $sp->id)>
                            {{ $sp->name }}
                        </option>
                    @endforeach
                </select>
                @error('salesperson_id')
                    <p class="text-xs text-rose-600 mt-1">{{ $message }}</p>
                @enderror
            </div>

            {{-- Sales Order Dropdown (Matches Purchase Invoice PO pattern) --}}
            <div>
                <div class="flex items-center justify-between mb-1">
                    <label class="block text-xs font-semibold text-slate-700 tracking-wider">Sales Order (Optional)</label>
                    <span x-show="soLoading" class="text-[11px] text-indigo-600 animate-pulse font-medium inline-flex items-center gap-1" x-cloak>
                        <svg class="animate-spin h-3 w-3 text-indigo-600" fill="none" viewBox="0 0 24 24">
                            <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle>
                            <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4zm2 5.291A7.962 7.962 0 014 12H0c0 3.042 1.135 5.824 3 7.938l3-2.647z"></path>
                        </svg>
                        Loading...
                    </span>
                </div>
                <select name="order_id"
                        id="order_id"
                        x-model="orderId"
                        @change="onSalesOrderChange()"
                        :disabled="!customerId || soLoading"
                        class="block w-full rounded-lg border-gray-300 text-sm focus:border-indigo-500 focus:ring-indigo-500 disabled:bg-slate-100 disabled:text-slate-400 disabled:cursor-not-allowed">
                    <option value="">Select Sales Order (Direct Billing if empty)</option>
                    <template x-for="so in customerOrders" :key="so.id">
                        <option :value="so.id" x-text="so.label" :selected="String(so.id) === String(orderId)"></option>
                    </template>
                </select>
                <p x-show="customerId && !soLoading && customerOrders.length === 0" class="mt-1 text-[11px] text-amber-600 font-medium" x-cloak>
                    No eligible sales orders found for this customer
                </p>
                <p x-show="!customerId" class="mt-1 text-[11px] text-slate-400">
                    Select a customer first to load sales orders
                </p>
                <p x-show="selectedOrderLabel && orderId" class="mt-1 text-[11px] text-emerald-600 font-medium" x-cloak>
                    Linked to <span x-text="selectedOrderLabel"></span>
                </p>
                @error('order_id')
                    <p class="text-xs text-rose-600 mt-1">{{ $message }}</p>
                @enderror
            </div>

            {{-- Invoice Date --}}
            <div>
                <label class="block text-xs font-semibold text-slate-700 tracking-wider mb-1">Invoice Date *</label>
                <input type="date"
                       name="invoice_date"
                       id="invoice_date"
                       x-model="invoiceDate"
                       @change="recalcDueDate()"
                       @input="recalcDueDate()"
                       value="{{ old('invoice_date', date('Y-m-d')) }}"
                       required
                       class="block w-full rounded-lg border-gray-300 text-sm focus:border-indigo-500 focus:ring-indigo-500">
                @error('invoice_date')
                    <p class="text-xs text-rose-600 mt-1">{{ $message }}</p>
                @enderror
            </div>

            {{-- Credit Days & Due Date with Quick Buttons (Matches Purchase Invoice) --}}
            <div>
                <div class="flex items-center justify-between mb-1">
                    <label class="block text-xs font-semibold text-slate-700 tracking-wider">Credit Days</label>
                    <span class="text-xs text-slate-500" x-show="dueDatePreview">
                        Due: <span class="font-semibold text-indigo-600" x-text="dueDatePreview"></span>
                    </span>
                </div>
                <input type="number"
                       name="credit_days"
                       min="0"
                       placeholder="0"
                       x-model.number="creditDays"
                       @input="recalcDueDate()"
                       value="{{ old('credit_days', $order?->customer?->credit_days ?? 0) }}"
                       class="block w-full rounded-lg border-gray-300 text-sm focus:border-indigo-500 focus:ring-indigo-500">
                <input type="hidden" name="due_date" :value="dueDateFormattedYmd">

                <div class="flex items-center gap-1.5 mt-2">
                    <span class="text-[11px] font-medium text-slate-400">Quick:</span>
                    <button type="button"
                            @click="setCreditDays(30)"
                            :class="creditDays === 30 ? 'bg-indigo-600 text-white border-indigo-600 shadow-sm' : 'bg-white text-slate-700 hover:bg-slate-50 border-slate-300'"
                            class="px-2 py-0.5 text-xs font-medium rounded border transition-colors">
                        30 Days
                    </button>
                    <button type="button"
                            @click="setCreditDays(45)"
                            :class="creditDays === 45 ? 'bg-indigo-600 text-white border-indigo-600 shadow-sm' : 'bg-white text-slate-700 hover:bg-slate-50 border-slate-300'"
                            class="px-2 py-0.5 text-xs font-medium rounded border transition-colors">
                        45 Days
                    </button>
                    <button type="button"
                            @click="setCreditDays(50)"
                            :class="creditDays === 50 ? 'bg-indigo-600 text-white border-indigo-600 shadow-sm' : 'bg-white text-slate-700 hover:bg-slate-50 border-slate-300'"
                            class="px-2 py-0.5 text-xs font-medium rounded border transition-colors">
                        50 Days
                    </button>
                </div>
                <p class="mt-1 text-[11px] text-slate-500" x-show="dueDatePreview">
                    Due Date Preview: <strong class="text-slate-700" x-text="dueDatePreview"></strong>
                </p>
                @error('credit_days')
                    <p class="text-xs text-rose-600 mt-1">{{ $message }}</p>
                @enderror
            </div>

            {{-- Delivery State Searchable Dropdown --}}
            <x-ui.state-dropdown name="delivery_state"
                                 id="delivery_state"
                                 label="Delivery State"
                                 model="deliveryState"
                                 onChange="recalc()"
                                 placeholder="Search or select delivery state..." />
        </div>
    </x-ui.card>

    {{-- Party Addresses Selection Card (Matches Purchase Invoice) --}}
    <div x-show="customerId" x-cloak class="rounded-xl border border-slate-200 bg-slate-50/70 p-4 space-y-4">
        <div class="flex items-center justify-between pb-2 border-b border-slate-200">
            <span class="text-xs font-bold uppercase tracking-wider text-slate-700">Billing &amp; Delivery Addresses</span>
            <span class="text-xs text-slate-500" x-text="addressesLoading ? 'Loading addresses...' : `${partyAddresses.length} address(es) available`"></span>
        </div>

        <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
            {{-- Billing Address Card --}}
            <div class="bg-white p-3.5 rounded-lg border border-slate-200 space-y-2">
                <div class="flex items-center justify-between">
                    <label class="block text-xs font-semibold text-slate-700 tracking-wider">Billing Address</label>
                    <span class="text-[11px] text-indigo-600 font-medium">Billed To</span>
                </div>
                <select name="billing_address_id"
                        x-model="selectedBillingId"
                        @change="onBillingAddressChange()"
                        class="block w-full rounded-lg border-gray-300 text-sm focus:border-indigo-500 focus:ring-indigo-500">
                    <option value="">Default Address</option>
                    <template x-for="addr in partyAddresses" :key="addr.id">
                        <option :value="addr.id" x-text="`${addr.label} — ${addr.full_address}`"></option>
                    </template>
                </select>
                <textarea name="billing_address"
                          x-model="billingSnapshot"
                          rows="3"
                          placeholder="Billing Address Snapshot"
                          class="block w-full rounded-lg border-gray-200 text-xs text-slate-700 bg-slate-50 focus:bg-white focus:border-indigo-500 focus:ring-indigo-500"></textarea>
                @error('billing_address_id')
                    <p class="text-xs text-rose-600 mt-1">{{ $message }}</p>
                @enderror
            </div>

            {{-- Delivery Address Card --}}
            <div class="bg-white p-3.5 rounded-lg border border-slate-200 space-y-2.5">
                <div class="flex items-center justify-between">
                    <label class="block text-xs font-semibold text-slate-700 tracking-wider">Delivery / Consignee Address</label>
                    <label class="inline-flex items-center gap-1.5 text-xs text-slate-700 cursor-pointer font-medium select-none">
                        <input type="checkbox"
                               x-model="sameAsBilling"
                               @change="onSameAsBillingToggle()"
                               class="rounded border-gray-300 text-indigo-600 focus:ring-indigo-500">
                        <span>Same as Billing Address</span>
                    </label>
                </div>
                
                {{-- Dropdown and Quick Add button when not Same as Billing --}}
                <div x-show="!sameAsBilling" class="space-y-2">
                    <div class="flex items-center gap-2">
                        <select name="shipping_address_id"
                                x-model="selectedShippingId"
                                @change="onShippingAddressChange()"
                                class="block w-full rounded-lg border-gray-300 text-sm focus:border-indigo-500 focus:ring-indigo-500">
                            <option value="">-- Select Saved Delivery Address --</option>
                            <template x-for="addr in partyAddresses" :key="addr.id">
                                <option :value="addr.id" x-text="`${addr.label || 'Address'} — ${addr.full_address || addr.address_line_1}`"></option>
                            </template>
                        </select>
                        <button type="button"
                                @click="openAddressModal()"
                                class="inline-flex items-center gap-1 whitespace-nowrap px-3 py-2 text-xs font-semibold text-indigo-700 bg-indigo-50 hover:bg-indigo-100 border border-indigo-200 rounded-lg shadow-sm transition">
                            <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4"/></svg>
                            <span>Add Address</span>
                        </button>
                    </div>
                </div>

                {{-- Alert when no delivery addresses found --}}
                <div x-show="!sameAsBilling && partyAddresses.length === 0 && customerId" class="p-2.5 bg-amber-50 border border-amber-200 rounded-lg text-xs text-amber-800 flex items-center justify-between" x-cloak>
                    <span>No saved delivery addresses found for this party.</span>
                    <button type="button" @click="openAddressModal()" class="font-semibold text-indigo-700 hover:underline">+ Add Delivery Address</button>
                </div>

                <div x-show="sameAsBilling" class="text-xs text-slate-500 italic py-1 bg-slate-50 px-2.5 rounded border border-slate-100 flex items-center gap-1.5" x-cloak>
                    <svg class="w-3.5 h-3.5 text-slate-400" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 16h-1v-4h-1m1-4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
                    <span>Delivery address automatically matches the selected Billing Address.</span>
                </div>

                {{-- Selected Delivery Address Formatted Card --}}
                <div x-show="selectedShippingAddress" class="p-3 bg-slate-50 border border-slate-200 rounded-lg text-xs space-y-1.5" x-cloak>
                    <div class="flex items-center justify-between pb-1 border-b border-slate-200">
                        <div class="flex items-center gap-1.5">
                            <span class="font-semibold text-slate-800" x-text="selectedShippingAddress?.name || selectedShippingAddress?.contact_person || 'Consignee'"></span>
                            <span class="inline-block px-1.5 py-0.5 text-[10px] font-semibold bg-indigo-100 text-indigo-700 rounded" x-text="selectedShippingAddress?.label || selectedShippingAddress?.type || 'Delivery'"></span>
                        </div>
                        <template x-if="selectedShippingAddress?.gstin">
                            <span class="inline-block px-1.5 py-0.5 text-[10px] font-mono font-medium bg-emerald-50 text-emerald-700 border border-emerald-200 rounded">
                                GST: <span x-text="selectedShippingAddress.gstin"></span>
                            </span>
                        </template>
                    </div>
                    <div class="text-slate-600">
                        <template x-if="selectedShippingAddress?.contact_phone">
                            <div class="text-[11px] text-slate-500">Contact: <span class="font-medium text-slate-700" x-text="selectedShippingAddress.contact_phone"></span></div>
                        </template>
                        <div x-text="selectedShippingAddress?.address_line_1 || ''"></div>
                        <template x-if="selectedShippingAddress?.address_line_2">
                            <div x-text="selectedShippingAddress.address_line_2"></div>
                        </template>
                        <div>
                            <span x-text="selectedShippingAddress?.city || ''"></span><span x-show="selectedShippingAddress?.city && selectedShippingAddress?.state">, </span>
                            <span class="font-medium text-slate-700" x-text="selectedShippingAddress?.state || ''"></span>
                            <template x-if="selectedShippingAddress?.pincode">
                                <span> - <span x-text="selectedShippingAddress.pincode"></span></span>
                            </template>
                        </div>
                    </div>
                </div>

                {{-- Snapshot Textarea --}}
                <div>
                    <label class="block text-[11px] font-medium text-slate-500 mb-1">Address Snapshot (Stored with Invoice)</label>
                    <textarea name="shipping_address"
                              x-model="shippingSnapshot"
                              rows="2"
                              placeholder="Delivery Address Snapshot"
                              class="block w-full rounded-lg border-gray-200 text-xs text-slate-700 bg-slate-50 focus:bg-white focus:border-indigo-500 focus:ring-indigo-500"></textarea>
                </div>
                @error('shipping_address_id')
                    <p class="text-xs text-rose-600 mt-1">{{ $message }}</p>
                @enderror
            </div>
        </div>

        {{-- Place of Party Section --}}
        <div class="mt-4 pt-3.5 border-t border-slate-200">
            <div class="flex items-center justify-between mb-2.5">
                <span class="text-xs font-bold uppercase tracking-wider text-slate-700 flex items-center gap-1.5">
                    <svg class="w-4 h-4 text-indigo-600" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17.657 16.657L13.414 20.9a1.998 1.998 0 01-2.827 0l-4.244-4.243a8 8 0 1111.314 0z"/><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 11a3 3 0 11-6 0 3 3 0 016 0z"/></svg>
                    Place of Party
                </span>
                <span class="text-[11px] text-slate-500">Auto-populated from party billing and delivery places</span>
            </div>
            <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                <div class="bg-white p-3 rounded-lg border border-slate-200">
                    <label class="block text-xs font-semibold text-slate-700 tracking-wider mb-1">
                        Bill to Place
                    </label>
                    <input type="text"
                           name="bill_to_place"
                           x-model="billToPlace"
                           placeholder="E.g. Mumbai, Pune"
                           class="block w-full rounded-lg border-gray-300 text-sm focus:border-indigo-500 focus:ring-indigo-500">
                    <p class="mt-1 text-[11px] text-slate-400">Buyer city / supply origin for billing.</p>
                    @error('bill_to_place')
                        <p class="text-xs text-rose-600 mt-1">{{ $message }}</p>
                    @enderror
                </div>
                <div class="bg-white p-3 rounded-lg border border-slate-200">
                    <label class="block text-xs font-semibold text-slate-700 tracking-wider mb-1">
                        Ship to Place
                    </label>
                    <input type="text"
                           name="ship_to_place"
                           x-model="shipToPlace"
                           placeholder="E.g. Pune, Nagpur"
                           class="block w-full rounded-lg border-gray-300 text-sm focus:border-indigo-500 focus:ring-indigo-500">
                    <p class="mt-1 text-[11px] text-slate-400">Consignee delivery destination place.</p>
                    @error('ship_to_place')
                        <p class="text-xs text-rose-600 mt-1">{{ $message }}</p>
                    @enderror
                </div>
            </div>
        </div>
    </div>

    {{-- Additional Details: Delivery Note, Dispatch Details, and Order Details --}}
    <div class="grid grid-cols-1 lg:grid-cols-2 gap-6">
        {{-- Section 1 & 2: Delivery Note & Dispatch Details --}}
        <x-ui.card>
            <div class="space-y-4">
                {{-- 1. Delivery Note Details --}}
                <div class="pb-3 border-b border-slate-200">
                    <div class="flex items-center justify-between mb-2">
                        <label class="block text-xs font-bold uppercase tracking-wider text-slate-800">
                            Delivery Note Details
                        </label>
                        <label class="inline-flex items-center gap-1.5 text-xs text-slate-600 cursor-pointer font-medium select-none">
                            <input type="checkbox"
                                   name="delivery_note_na"
                                   value="1"
                                   x-model="deliveryNoteNa"
                                   @change="onDeliveryNoteNaToggle()"
                                   class="rounded border-gray-300 text-indigo-600 focus:ring-indigo-500">
                            <span>Not Applicable</span>
                        </label>
                    </div>

                    <div>
                        <label class="block text-xs font-semibold text-slate-700 tracking-wider mb-1">
                            Delivery Note No(s)
                        </label>
                        <input type="text"
                               name="delivery_note_no"
                               x-model="deliveryNoteNo"
                               :disabled="deliveryNoteNa"
                               :placeholder="deliveryNoteNa ? 'Not Applicable' : 'E.g. DN-2024-001, DN-2024-002'"
                               :class="deliveryNoteNa ? 'bg-slate-100 text-slate-400 cursor-not-allowed' : 'bg-white text-slate-900'"
                               class="block w-full rounded-lg border-gray-300 text-sm focus:border-indigo-500 focus:ring-indigo-500 transition-colors">
                        @error('delivery_note_no')
                            <p class="text-xs text-rose-600 mt-1">{{ $message }}</p>
                        @enderror
                    </div>
                </div>

                {{-- 2. Dispatch Details --}}
                <div>
                    <h4 class="text-xs font-bold uppercase tracking-wider text-slate-800 mb-3">Dispatch Details</h4>
                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-3.5">
                        {{-- 1. Dispatch Doc No. --}}
                        <div>
                            <label class="block text-xs font-semibold text-slate-700 tracking-wider mb-1">
                                Dispatch Doc No.
                            </label>
                            <input type="text"
                                   name="dispatch_doc_no"
                                   x-model="dispatchDocNo"
                                   placeholder="E.g. DISP-1092"
                                   class="block w-full rounded-lg border-gray-300 text-sm focus:border-indigo-500 focus:ring-indigo-500">
                            @error('dispatch_doc_no')
                                <p class="text-xs text-rose-600 mt-1">{{ $message }}</p>
                            @enderror
                        </div>

                        {{-- 2. Dispatched Through --}}
                        <div>
                            <label class="block text-xs font-semibold text-slate-700 tracking-wider mb-1">
                                Dispatched Through
                            </label>
                            <input type="text"
                                   name="dispatched_through"
                                   x-model="dispatchedThrough"
                                   placeholder="E.g. Road, Blue Dart, Express"
                                   class="block w-full rounded-lg border-gray-300 text-sm focus:border-indigo-500 focus:ring-indigo-500">
                            <input type="hidden" name="transport_mode" :value="dispatchedThrough">
                            @error('dispatched_through')
                                <p class="text-xs text-rose-600 mt-1">{{ $message }}</p>
                            @enderror
                        </div>

                        {{-- 3. Destination --}}
                        <div>
                            <label class="block text-xs font-semibold text-slate-700 tracking-wider mb-1">
                                Destination
                            </label>
                            <input type="text"
                                   name="destination"
                                   x-model="destination"
                                   placeholder="E.g. Mumbai, Pune Warehouse"
                                   class="block w-full rounded-lg border-gray-300 text-sm focus:border-indigo-500 focus:ring-indigo-500">
                            @error('destination')
                                <p class="text-xs text-rose-600 mt-1">{{ $message }}</p>
                            @enderror
                        </div>

                        {{-- 4. Carrier Name / Agent --}}
                        <div>
                            <label class="block text-xs font-semibold text-slate-700 tracking-wider mb-1">
                                Carrier Name / Agent
                            </label>
                            <input type="text"
                                   name="carrier_name"
                                   x-model="carrierName"
                                   placeholder="E.g. VRL Logistics, SafeX"
                                   class="block w-full rounded-lg border-gray-300 text-sm focus:border-indigo-500 focus:ring-indigo-500">
                            @error('carrier_name')
                                <p class="text-xs text-rose-600 mt-1">{{ $message }}</p>
                            @enderror
                        </div>

                        {{-- 5. Bill of Lading / LR-RR No. --}}
                        <div>
                            <label class="block text-xs font-semibold text-slate-700 tracking-wider mb-1">
                                Bill of Lading / LR-RR No.
                            </label>
                            <input type="text"
                                   name="lr_rr_no"
                                   x-model="lrRrNo"
                                   placeholder="E.g. LR-987654"
                                   class="block w-full rounded-lg border-gray-300 text-sm focus:border-indigo-500 focus:ring-indigo-500">
                            @error('lr_rr_no')
                                <p class="text-xs text-rose-600 mt-1">{{ $message }}</p>
                            @enderror
                        </div>

                        {{-- 6. Bill of Lading / LR-RR Date --}}
                        <div>
                            <label class="block text-xs font-semibold text-slate-700 tracking-wider mb-1">
                                Bill of Lading / LR-RR Date
                            </label>
                            <input type="date"
                                   name="lr_rr_date"
                                   x-model="lrRrDate"
                                   class="block w-full rounded-lg border-gray-300 text-sm focus:border-indigo-500 focus:ring-indigo-500">
                            @error('lr_rr_date')
                                <p class="text-xs text-rose-600 mt-1">{{ $message }}</p>
                            @enderror
                        </div>

                        {{-- 7. Motor Vehicle No. & Vehicle Type --}}
                        <div>
                            <label class="block text-xs font-semibold text-slate-700 tracking-wider mb-1">
                                Motor Vehicle No.
                            </label>
                            <input type="text"
                                   name="motor_vehicle_no"
                                   x-model="motorVehicleNo"
                                   placeholder="E.g. MH-12-AB-1234"
                                   class="block w-full rounded-lg border-gray-300 text-sm focus:border-indigo-500 focus:ring-indigo-500">
                            <input type="hidden" name="vehicle_no" :value="motorVehicleNo">
                            @error('motor_vehicle_no')
                                <p class="text-xs text-rose-600 mt-1">{{ $message }}</p>
                            @enderror
                        </div>
                    </div>
                </div>
            </div>
        </x-ui.card>

        {{-- Section 3: Order Details --}}
        <x-ui.card>
            <div class="space-y-3.5">
                <div class="flex items-center justify-between pb-2 border-b border-slate-200">
                    <h4 class="text-xs font-bold uppercase tracking-wider text-slate-800">Order Details</h4>
                    <span x-show="selectedOrderLabel" class="text-xs font-semibold text-emerald-600" x-cloak>
                        Auto-linked from <span x-text="selectedOrderLabel"></span>
                    </span>
                </div>

                {{-- 1. Order No(s) --}}
                <div>
                    <label class="block text-xs font-semibold text-slate-700 tracking-wider mb-1">
                        Order No(s)
                    </label>
                    <input type="text"
                           name="order_no"
                           x-model="orderNo"
                           placeholder="E.g. SO-2024-001 or PO-Client-449"
                           class="block w-full rounded-lg border-gray-300 text-sm focus:border-indigo-500 focus:ring-indigo-500">
                    <p class="mt-1 text-[11px] text-slate-400">
                        Populated automatically when a Sales Order is selected, or entered manually for direct billing.
                    </p>
                    @error('order_no')
                        <p class="text-xs text-rose-600 mt-1">{{ $message }}</p>
                    @enderror
                </div>

                {{-- 2. Mode/Terms of Payment --}}
                <div>
                    <label class="block text-xs font-semibold text-slate-700 tracking-wider mb-1">
                        Mode / Terms of Payment
                    </label>
                    <input type="text"
                           name="payment_terms"
                           x-model="paymentTerms"
                           placeholder="E.g. Net 30, Advance 50% / Balance on Delivery, Immediate"
                           class="block w-full rounded-lg border-gray-300 text-sm focus:border-indigo-500 focus:ring-indigo-500">
                    @error('payment_terms')
                        <p class="text-xs text-rose-600 mt-1">{{ $message }}</p>
                    @enderror
                </div>

                {{-- 3. Other References --}}
                <div>
                    <label class="block text-xs font-semibold text-slate-700 tracking-wider mb-1">
                        Other References
                    </label>
                    <input type="text"
                           name="other_references"
                           x-model="otherReferences"
                           placeholder="E.g. Customer PO No, Quotation Ref, Tender No"
                           class="block w-full rounded-lg border-gray-300 text-sm focus:border-indigo-500 focus:ring-indigo-500">
                    <input type="hidden" name="reference_no" :value="otherReferences">
                    @error('other_references')
                        <p class="text-xs text-rose-600 mt-1">{{ $message }}</p>
                    @enderror
                </div>

                {{-- 4. Terms of Delivery --}}
                <div>
                    <label class="block text-xs font-semibold text-slate-700 tracking-wider mb-1">
                        Terms of Delivery
                    </label>
                    <textarea name="terms_of_delivery"
                              x-model="termsOfDelivery"
                              rows="4"
                              placeholder="Enter delivery terms, instructions, or conditions (supports multiple lines)..."
                              class="block w-full rounded-lg border-gray-300 text-sm focus:border-indigo-500 focus:ring-indigo-500 resize-y min-h-[105px] leading-relaxed">{{ old('terms_of_delivery') }}</textarea>
                    <p class="mt-1 text-[11px] text-slate-400">
                        Supports detailed delivery instructions, timing, and conditions across multiple lines.
                    </p>
                    @error('terms_of_delivery')
                        <p class="text-xs text-rose-600 mt-1">{{ $message }}</p>
                    @enderror
                </div>
            </div>
        </x-ui.card>
    </div>


    {{-- Card 2: Dynamic Line Items (Matches Purchase Invoice layout and design) --}}
    <x-ui.card padding="false">
        <div class="p-4 border-b border-slate-200 flex flex-col sm:flex-row sm:items-center justify-between gap-3">
            <div>
                <div class="flex items-center gap-3">
                    <h3 class="text-sm font-semibold text-slate-700">Line Items</h3>
                    {{-- Price Type Toggle (Tax Exclusive / Tax Inclusive) --}}
                    <div class="inline-flex items-center rounded-lg border border-slate-200 bg-slate-100 p-0.5 text-xs font-semibold" role="group" aria-label="Tax Mode Toggle">
                        <button type="button"
                                @click="setPriceType('exclusive')"
                                :class="priceType === 'exclusive' ? 'bg-white text-indigo-700 shadow-2xs font-bold border border-slate-200' : 'text-slate-600 hover:text-slate-900 font-medium border border-transparent'"
                                class="cursor-pointer px-3 py-1 rounded-md transition flex items-center gap-1.5 focus:outline-none">
                            <span class="w-1.5 h-1.5 rounded-full transition-colors" :class="priceType === 'exclusive' ? 'bg-indigo-600' : 'bg-transparent'"></span>
                            Tax Exclusive
                        </button>
                        <button type="button"
                                @click="setPriceType('inclusive')"
                                :class="priceType === 'inclusive' ? 'bg-white text-indigo-700 shadow-2xs font-bold border border-slate-200' : 'text-slate-600 hover:text-slate-900 font-medium border border-transparent'"
                                class="cursor-pointer px-3 py-1 rounded-md transition flex items-center gap-1.5 focus:outline-none">
                            <span class="w-1.5 h-1.5 rounded-full transition-colors" :class="priceType === 'inclusive' ? 'bg-indigo-600' : 'bg-transparent'"></span>
                            Tax Inclusive
                        </button>
                    </div>
                    <input type="hidden" name="price_type" :value="priceType">
                </div>
                <p class="text-xs text-slate-500 mt-0.5">
                    <span x-show="priceType === 'exclusive'">Unit price is taxable base price. Applicable GST is added to calculate total.</span>
                    <span x-show="priceType === 'inclusive'" class="text-indigo-600 font-medium" x-cloak>Unit price already includes GST. Tax is extracted without double taxation.</span>
                </p>
            </div>
            <div class="flex items-center gap-2">
                <a href="{{ route('masters.products.create', ['return_to' => 'invoices.create', 'return_url' => route('invoices.create')]) }}"
                   @click="saveDraftAndRedirectToProduct($event)"
                   class="rounded-lg bg-emerald-50 px-3 py-1.5 text-xs font-semibold text-emerald-700 hover:bg-emerald-100 transition inline-flex items-center gap-1">
                    + Quick Add Product
                </a>
                <button type="button" @click="addItem()"
                        class="inline-flex items-center gap-1 rounded-lg bg-indigo-50 px-3 py-1.5 text-xs font-semibold text-indigo-700 hover:bg-indigo-100 transition">
                    + Add Item
                </button>
                <button type="button" @click="addGeneralEntry()"
                        class="inline-flex items-center gap-1 rounded-lg bg-amber-50 px-3 py-1.5 text-xs font-semibold text-amber-800 hover:bg-amber-100 transition border border-amber-200/70">
                    + General Entry
                </button>
            </div>
        </div>

        <div class="overflow-x-auto border-t border-slate-200">
            <table class="w-full min-w-[1440px] text-left text-xs border-collapse">
                <thead class="bg-slate-50 text-slate-600 tracking-wider border-b border-slate-200 font-semibold text-[11px]">
                    <tr>
                        <th class="p-3 min-w-[320px] lg:min-w-[360px]">Product / Description</th>
                        <th class="p-3 min-w-[85px] w-24 text-center">Unit</th>
                        <th class="p-3 min-w-[110px] w-28 text-right">Qty *</th>
                        <th class="p-3 min-w-[140px] w-36 text-right" x-text="priceType === 'inclusive' ? 'Unit Price (Inc GST) *' : 'Unit Price (₹) *'">Unit Price (₹) *</th>
                        <th class="p-3 min-w-[170px] w-44 text-left">Discount</th>
                        <th class="p-3 min-w-[90px] w-24 text-right" x-show="isIntraState()">CGST %</th>
                        <th class="p-3 min-w-[90px] w-24 text-right" x-show="isIntraState()">SGST %</th>
                        <th class="p-3 min-w-[100px] w-28 text-center" x-text="isIntraState() ? 'Total Tax %' : 'IGST %'">Tax Rate / IGST</th>
                        <th class="p-3 min-w-[140px] w-40">Batch No</th>
                        <th class="p-3 min-w-[140px] w-36 text-right">Line Total (₹)</th>
                        <th class="p-3 min-w-[50px] w-14 text-center"></th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    <template x-for="(row, i) in lines" :key="row._key">
                        <tr class="align-top hover:bg-slate-50/50 transition-colors">
                            {{-- Product / General Entry Column --}}
                            <td class="p-3 align-top min-w-[320px] lg:min-w-[360px]">
                                <input type="hidden" :name="`items[${i}][is_general]`" :value="row.is_general ? 1 : 0">

                                <template x-if="row.is_general">
                                    <div>
                                        <div class="flex items-center justify-between gap-2 mb-1">
                                            <span class="text-[11px] font-semibold text-amber-700">General Entry</span>
                                            <span class="text-[10px] font-medium text-slate-400">Non-inventory charge</span>
                                        </div>
                                        <input type="text"
                                               :name="`items[${i}][description]`"
                                               x-model="row.description"
                                               placeholder=""
                                               required
                                               class="block w-full rounded-md border-amber-200 text-xs sm:text-sm font-medium text-slate-800 shadow-sm focus:border-amber-500 focus:ring-1 focus:ring-amber-500 h-[38px] px-3 py-2 bg-amber-50/40">
                                    </div>
                                </template>

                                <template x-if="!row.is_general">
                                    <div>
                                        <select :name="`items[${i}][product_id]`"
                                                x-model="row.product_id"
                                                @change="onProductChange(i)"
                                                required
                                                class="block w-full rounded-md border-gray-300 text-xs sm:text-sm font-medium text-slate-800 shadow-sm focus:border-indigo-500 focus:ring-1 focus:ring-indigo-500 h-[38px] px-3 py-2 bg-white">
                                            <option value="">Select product...</option>
                                            <template x-for="p in products" :key="p.id">
                                                <option :value="p.id" x-text="p.name" :selected="String(p.id) === String(row.product_id)"></option>
                                            </template>
                                        </select>
                                        <div class="mt-1 flex items-center justify-between text-[11px]">
                                            <a href="{{ route('masters.products.create', ['return_to' => 'invoices.create', 'return_url' => route('invoices.create')]) }}"
                                               @click="saveDraftAndRedirectToProduct($event, i)"
                                               class="font-semibold text-indigo-600 hover:text-indigo-800 inline-flex items-center gap-0.5"
                                               title="Add a new product to master catalog">
                                                + Quick Add
                                            </a>
                                            <template x-if="row.product_id">
                                                <a :href="productEditUrl(row.product_id, i)"
                                                   @click="saveDraftAndRedirectToEditProduct($event, row.product_id, i)"
                                                   class="font-semibold text-amber-600 hover:text-amber-800 inline-flex items-center gap-1 transition-colors"
                                                   title="Edit this product in Product Master">
                                                    <svg class="w-3 h-3" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15.232 5.232l3.536 3.536m-2.036-5.036a2.5 2.5 0 113.536 3.536L6.5 21.036H3v-3.572L16.732 3.732z"/></svg>
                                                    Edit Product
                                                </a>
                                            </template>
                                        </div>

                                        {{-- Serial Number Tracking Block --}}
                                        <div class="mt-2" x-show="isSerialTracked(row)" x-cloak>
                                            <div class="flex items-center justify-between mb-1">
                                                <label class="flex items-center gap-1.5 text-[11px] font-bold uppercase tracking-wider text-amber-800">
                                                    Serial Numbers
                                                    <span class="text-[10px] font-bold uppercase text-amber-700 bg-amber-100 px-1.5 py-0.2 rounded">Tracked</span>
                                                </label>
                                                <span class="text-[10px] font-semibold text-slate-500 font-mono"
                                                      x-text="`Expected: ${Math.round(Number(row.quantity) || 1)}`"></span>
                                            </div>
                                            <input type="text"
                                                   :name="`items[${i}][serial_numbers]`"
                                                   x-model="row.serial_numbers"
                                                   :required="isSerialTracked(row)"
                                                   placeholder="Enter serial number(s) comma separated"
                                                   class="block w-full rounded-md border-gray-300 px-2.5 py-2 text-xs font-mono text-slate-800 shadow-sm focus:border-indigo-500 focus:ring-1 focus:ring-indigo-500">
                                            <p class="mt-1 text-[10px] text-amber-700 font-medium"
                                               x-text="`Requires ${Math.round(Number(row.quantity) || 1)} serial number(s), comma separated.`"></p>
                                        </div>
                                    </div>
                                </template>
                            </td>

                            {{-- UOM Column --}}
                            <td class="p-3 align-top min-w-[95px] w-28 text-center">
                                <template x-if="!row.allow_unit_change">
                                    <div class="relative">
                                        <input type="hidden" :name="`items[${i}][uom_id]`" :value="row.uom_id">
                                        <span class="inline-flex items-center justify-center w-full h-[38px] px-2 text-xs font-semibold text-slate-700 bg-slate-100 border border-slate-200 rounded-md cursor-not-allowed select-none"
                                              x-text="row.unit || '—'"
                                              :title="row.product_id ? ('Unit locked to ' + (row.unit || 'configured unit') + ' (single unit configured)') : 'Select a product'">
                                        </span>
                                    </div>
                                </template>
                                <template x-if="row.allow_unit_change">
                                    <div>
                                        <select :name="`items[${i}][uom_id]`"
                                                x-model="row.uom_id"
                                                @change="onUomChange(i)"
                                                required
                                                class="block w-full rounded-md border-gray-300 text-xs font-semibold text-slate-700 h-[38px] px-2 bg-white shadow-sm focus:border-indigo-500 focus:ring-1 focus:ring-indigo-500">
                                            <template x-for="u in (row.allowed_uoms || [])" :key="u.id">
                                                <option :value="String(u.id)" x-text="u.code || u.name" :selected="String(u.id) === String(row.uom_id)"></option>
                                            </template>
                                        </select>
                                    </div>
                                </template>
                            </td>

                            {{-- Quantity Column --}}
                            <td class="p-3 align-top min-w-[110px] w-28">
                                <input type="number"
                                       step="0.0001"
                                       min="0.0001"
                                       :name="`items[${i}][quantity]`"
                                       x-model.number="row.quantity"
                                       @input="recalc()"
                                       required
                                       class="block w-full h-[38px] px-2.5 py-2 text-xs font-mono text-right rounded-md border-gray-300 shadow-sm focus:border-indigo-500 focus:ring-1 focus:ring-indigo-500">
                                <template x-if="row.ordered_quantity">
                                    <p class="mt-1 text-[10px] text-slate-400 text-right" x-text="`Order Qty: ${row.ordered_quantity}`"></p>
                                </template>
                            </td>

                            {{-- Manual Selling Price Column (NO popup, fully editable) --}}
                            <td class="p-3 align-top min-w-[140px] w-36">
                                <input type="number"
                                       step="0.01"
                                       min="0"
                                       :name="`items[${i}][unit_price]`"
                                       x-model.number="row.unit_price"
                                       @input="recalc()"
                                       required
                                       class="block w-full h-[38px] px-2.5 py-2 text-xs font-mono text-right rounded-md border-gray-300 shadow-sm focus:border-indigo-500 focus:ring-1 focus:ring-indigo-500 font-semibold text-slate-900">
                            </td>

                            {{-- Line Discount Column --}}
                            <td class="p-3 align-top min-w-[170px] w-44">
                                <div class="flex items-stretch rounded-md shadow-sm border border-gray-300 focus-within:border-indigo-500 focus-within:ring-1 focus-within:ring-indigo-500 bg-white overflow-hidden">
                                    <div class="shrink-0 border-r border-gray-200 bg-slate-50" style="width:1.15rem;flex:0 0 1.15rem;max-width:1.15rem;">
                                        <select :name="`items[${i}][discount_type]`"
                                                x-model="row.discount_type"
                                                @change="recalc()"
                                                aria-label="Discount Type"
                                                style="width:1.15rem;max-width:1.15rem;min-width:0;margin:0;border:0;box-shadow:none;border-radius:0;background-color:transparent;padding:0;height:38px;text-align:center;appearance:none;-webkit-appearance:none;-moz-appearance:none;"
                                                class="text-xs font-semibold text-slate-700 focus:ring-0 focus:outline-none"
                                                title="Discount type">
                                            <option value="percent">%</option>
                                            <option value="flat">₹</option>
                                        </select>
                                    </div>
                                    <input type="number"
                                           step="0.01"
                                           min="0"
                                           :name="`items[${i}][discount_value]`"
                                           x-model.number="row.discount_value"
                                           @input="recalc()"
                                           placeholder="0"
                                           aria-label="Discount Value"
                                           style="width:auto;flex:1 1 auto;min-width:0;margin:0;border:0;box-shadow:none;border-radius:0;height:38px;"
                                           class="px-2.5 py-2 text-xs font-mono text-right text-slate-900 focus:ring-0 focus:outline-none">
                                </div>
                                <template x-if="lineDiscount(row) > 0">
                                    <p class="mt-1 text-[10px] text-slate-500 text-right font-mono" x-text="`- ${formatCurrency(lineDiscount(row))}`"></p>
                                </template>
                            </td>

                            {{-- CGST % Column (Intra-State only) --}}
                            <td class="p-3 align-top min-w-[90px] w-24 text-right" x-show="isIntraState()">
                                <div class="h-[38px] flex items-center justify-end font-mono text-xs text-slate-700">
                                    <span x-text="((row.tax_rate / 2).toFixed(2) + '%')"></span>
                                </div>
                            </td>

                            {{-- SGST % Column (Intra-State only) --}}
                            <td class="p-3 align-top min-w-[90px] w-24 text-right" x-show="isIntraState()">
                                <div class="h-[38px] flex items-center justify-end font-mono text-xs text-slate-700">
                                    <span x-text="((row.tax_rate / 2).toFixed(2) + '%')"></span>
                                </div>
                            </td>

                            {{-- Tax Rate / IGST % Column --}}
                            <td class="p-3 align-top min-w-[100px] w-28 text-center">
                                <template x-if="row.is_general">
                                    <input type="number"
                                           step="0.01"
                                           min="0"
                                           max="100"
                                           :name="`items[${i}][tax_rate]`"
                                           x-model.number="row.tax_rate"
                                           @input="recalc()"
                                           class="block w-full h-[38px] px-2 py-2 text-xs font-mono text-center rounded-md border-amber-200 bg-amber-50/40 shadow-sm focus:border-amber-500 focus:ring-1 focus:ring-amber-500">
                                </template>
                                <template x-if="!row.is_general">
                                    <div class="h-[38px] flex items-center justify-center font-semibold text-xs text-slate-700">
                                        <input type="hidden" :name="`items[${i}][tax_rate]`" :value="row.tax_rate || 0">
                                        <span x-text="isIntraState() ? ((row.tax_rate || 0).toFixed(2) + '%') : ((row.tax_rate || 0).toFixed(2) + '% (IGST)')"></span>
                                    </div>
                                </template>
                            </td>

                            {{-- Batch No Column --}}
                            <td class="p-3 align-top min-w-[140px] w-40">
                                <div class="flex items-center gap-1" x-show="!row.is_general">
                                    <input type="text"
                                           :name="`items[${i}][batch_no]`"
                                           x-model="row.batch_no"
                                           placeholder="Optional"
                                           class="block w-full h-[38px] px-2.5 py-2 text-xs rounded-md border-gray-300 shadow-sm focus:border-indigo-500 focus:ring-1 focus:ring-indigo-500">
                                    <button type="button"
                                            @click="openBatchPicker(i)"
                                            x-show="row.product_id"
                                            title="Pick batch"
                                            class="h-[38px] rounded-md border border-slate-300 bg-white px-2.5 py-2 text-xs font-semibold text-slate-700 hover:bg-slate-100 shrink-0">
                                        Pick
                                    </button>
                                </div>
                                <div x-show="row.is_general" class="h-[38px] flex items-center justify-center text-[10px] text-slate-400">—</div>
                                <template x-if="row.batch_meta">
                                    <p class="mt-1 text-[10px] text-slate-500" x-text="`Avail: ${row.batch_meta.available_qty} @ ₹${row.batch_meta.selling_price ?? row.batch_meta.unit_cost}` + (row.batch_meta.expiry_date ? ` · exp ${row.batch_meta.expiry_date}` : '')"></p>
                                </template>
                            </td>

                            {{-- Line Total Column --}}
                            <td class="p-3 align-top min-w-[140px] w-36 text-right">
                                <div class="h-[38px] flex items-center justify-end font-bold font-mono text-slate-900 text-sm whitespace-nowrap"
                                     x-text="formatCurrency(lineTotal(row))">
                                </div>
                            </td>

                            {{-- Remove Row Action Column --}}
                            <td class="p-3 align-top min-w-[50px] w-14 text-center">
                                <div class="h-[38px] flex items-center justify-center">
                                    <button type="button"
                                            @click="removeItem(i)"
                                            x-show="lines.length > 1"
                                            class="inline-flex items-center justify-center w-8 h-8 rounded-md text-rose-500 hover:text-rose-700 hover:bg-rose-50 transition cursor-pointer"
                                            title="Remove row">
                                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16"/>
                                        </svg>
                                    </button>
                                </div>
                            </td>
                        </tr>
                    </template>
                </tbody>
            </table>
        </div>

        {{-- Bottom Summary & Totals Block (Matches Purchase Invoice layout) --}}
        <div class="p-4 bg-slate-50/50 border-t border-slate-200 grid grid-cols-1 lg:grid-cols-2 gap-6 items-start">
            {{-- Left: Universal Discount, Terms & Conditions --}}
            <div class="space-y-4">
                <div class="bg-white p-4 rounded-lg border border-slate-200 shadow-2xs space-y-3">
                    <h4 class="text-xs font-bold uppercase tracking-wider text-slate-700">Universal Invoice Discount</h4>
                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                        <div>
                            <label class="block text-xs font-semibold text-slate-600 mb-1">Discount Type</label>
                            <select name="universal_discount_type" x-model="universalType" @change="recalc()"
                                    class="block w-full rounded-md border-gray-300 text-xs">
                                <option value="flat">Flat ₹</option>
                                <option value="percent">Percent %</option>
                            </select>
                        </div>
                        <div>
                            <label class="block text-xs font-semibold text-slate-600 mb-1">Discount Value</label>
                            <input type="number" step="0.01" min="0" name="universal_discount_value" x-model.number="universalValue" @input="recalc()"
                                   class="block w-full rounded-md border-gray-300 text-xs font-mono">
                        </div>
                    </div>
                    <p class="text-[11px] text-slate-400">Applied on the invoice taxable subtotal in addition to per-line discounts.</p>
                </div>

                <div class="bg-white p-4 rounded-lg border border-slate-200 shadow-2xs space-y-2">
                    <label class="block text-xs font-bold uppercase tracking-wider text-slate-700">Terms &amp; Conditions</label>
                    <textarea name="terms_and_conditions" rows="4"
                              class="block w-full rounded-md border-gray-300 text-xs">{{ old('terms_and_conditions', $sellingTermsAndConditions ?? '') }}</textarea>
                </div>
            </div>

            {{-- Right: Live Financial Summary Card --}}
            <div class="bg-white p-4 rounded-lg border border-slate-200 shadow-2xs space-y-3 text-xs lg:max-w-md lg:justify-self-end w-full">
                <h4 class="text-xs font-bold uppercase tracking-wider text-slate-700 border-b pb-2">Invoice Summary</h4>

                <div class="flex justify-between items-center text-slate-600">
                    <span class="font-medium" x-text="priceType === 'inclusive' ? 'Total Before Tax & Discounts:' : 'Taxable Subtotal:'"></span>
                    <span class="font-mono font-semibold text-slate-800 text-sm" x-text="formatCurrency(subTotal())"></span>
                </div>

                <div class="flex justify-between items-center text-slate-600" x-show="priceType === 'inclusive'" x-cloak>
                    <span class="font-medium">Net Taxable Value:</span>
                    <span class="font-mono font-semibold text-indigo-700 text-sm" x-text="formatCurrency(netTaxableSubtotal())"></span>
                </div>

                <div class="flex justify-between items-center text-slate-600" x-show="itemDiscountTotal() > 0" x-cloak>
                    <span class="font-medium">Item Discounts Total:</span>
                    <span class="font-mono font-semibold text-amber-700 text-sm" x-text="`- ${formatCurrency(itemDiscountTotal())}`"></span>
                </div>

                <div class="flex justify-between items-center text-slate-600" x-show="universalDiscountAmount() > 0" x-cloak>
                    <span class="font-medium">Universal Discount:</span>
                    <span class="font-mono font-semibold text-amber-700 text-sm" x-text="`- ${formatCurrency(universalDiscountAmount())}`"></span>
                </div>

                {{-- Tax Breakdown --}}
                <template x-if="isIntraState()">
                    <div class="space-y-1.5 pt-1 border-t border-dashed border-slate-200">
                        <div class="flex justify-between items-center text-slate-500 text-[11px]">
                            <span x-text="priceType === 'inclusive' ? 'Extracted CGST Total:' : 'CGST Total:'">CGST Total:</span>
                            <span class="font-mono" x-text="formatCurrency(cgstTotal())"></span>
                        </div>
                        <div class="flex justify-between items-center text-slate-500 text-[11px]">
                            <span x-text="priceType === 'inclusive' ? 'Extracted SGST Total:' : 'SGST Total:'">SGST Total:</span>
                            <span class="font-mono" x-text="formatCurrency(sgstTotal())"></span>
                        </div>
                        <div class="flex justify-between items-center text-slate-700 font-medium">
                            <span x-text="priceType === 'inclusive' ? 'Total Extracted Tax (CGST + SGST):' : 'Total Tax (CGST + SGST):'">Total Tax (CGST + SGST):</span>
                            <span class="font-mono font-semibold text-sm" x-text="formatCurrency(totalTaxAmount())"></span>
                        </div>
                    </div>
                </template>

                <template x-if="!isIntraState()">
                    <div class="space-y-1.5 pt-1 border-t border-dashed border-slate-200">
                        <div class="flex justify-between items-center text-slate-700 font-medium">
                            <span x-text="priceType === 'inclusive' ? 'Total Extracted Tax (IGST):' : 'Total Tax (IGST - Inter-State):'">Total Tax (IGST - Inter-State):</span>
                            <span class="font-mono font-semibold text-sm" x-text="formatCurrency(totalTaxAmount())"></span>
                        </div>
                    </div>
                </template>

                <template x-if="selectedSchemeBenefit() > 0">
                    <div class="flex justify-between items-center text-emerald-700 bg-emerald-50 p-2 rounded border border-emerald-100 font-medium">
                        <span>Scheme Benefit (Rebate):</span>
                        <span class="font-mono font-bold" x-text="formatCurrency(selectedSchemeBenefit())"></span>
                    </div>
                </template>

                {{-- Round Off (Editable / Automatic) --}}
                <div class="flex items-center justify-between text-slate-600 pt-2 border-t border-slate-200">
                    <div class="flex items-center gap-1.5">
                        <span class="font-medium">Round Off (₹):</span>
                        <button type="button" @click="autoRoundOff()" class="text-[10px] text-indigo-600 hover:text-indigo-800 underline" title="Re-calculate automatic round off">Auto</button>
                    </div>
                    <input type="number" step="0.01" min="-500" max="500" name="round_off" x-model.number="roundOff" @input="isManualRoundOff = true; recalc()"
                           placeholder="0.00"
                           class="w-28 min-h-[32px] px-2 py-1 rounded-md border-gray-300 text-xs font-mono text-right shadow-2xs focus:border-indigo-500 focus:ring-1 focus:ring-indigo-500">
                </div>

                {{-- Grand Total --}}
                <div class="flex justify-between items-center font-bold text-base text-slate-900 border-t border-slate-200 pt-3 mt-1">
                    <span>Grand Total:</span>
                    <span class="font-mono text-indigo-700 text-xl font-extrabold" x-text="formatCurrency(grandTotal())"></span>
                </div>
            </div>
        </div>
    </x-ui.card>

    {{-- Card 4: Commercial Scheme Selection (Preserved Functionality) --}}
    <div class="rounded-xl border border-slate-200 bg-slate-50/70 p-4 space-y-3">
        <div class="flex items-center justify-between border-b border-slate-200 pb-2">
            <div>
                <label class="block text-sm font-bold text-slate-800">Commercial Schemes</label>
                <p class="text-xs text-slate-500">Optionally apply an eligible commercial scheme to accrue rebate benefits for this invoice.</p>
            </div>
            <span class="text-xs font-semibold px-2.5 py-1 rounded-full bg-slate-200 text-slate-700"
                  x-text="`${eligibleSchemes().length} scheme(s) available`"></span>
        </div>

        <div class="grid grid-cols-1 md:grid-cols-2 gap-4 items-start">
            <div>
                <label for="scheme_id" class="block text-xs font-semibold text-slate-700 tracking-wider mb-1">Select Scheme</label>
                <select name="scheme_id"
                        id="scheme_id"
                        x-model="selectedSchemeId"
                        class="block w-full rounded-lg border-gray-300 text-sm focus:border-indigo-500 focus:ring-indigo-500">
                    <option value="">No Scheme</option>
                    <template x-for="s in eligibleSchemes()" :key="s.id">
                        <option :value="s.id" x-text="`${s.name} (${s.code}) · ${s.basis === 'quantity' ? 'Quantity Basis' : 'Value Basis'}${s.brand_name ? ' · ' + s.brand_name : ''}`"></option>
                    </template>
                </select>

                <template x-if="eligibleSchemes().length === 0">
                    <p class="mt-2 text-xs text-amber-700 bg-amber-50 p-2.5 rounded-lg border border-amber-200">
                        No eligible schemes available for the current invoice date and selected items. You can proceed without selecting a scheme.
                    </p>
                </template>
            </div>

            <div>
                <template x-if="currentSchemeDetails()">
                    <div class="bg-white p-3.5 rounded-lg border border-indigo-100 shadow-sm space-y-2 text-xs">
                        <div class="flex items-center justify-between">
                            <span class="font-bold text-indigo-900" x-text="currentSchemeDetails().scheme.name"></span>
                            <span class="px-2 py-0.5 rounded text-[10px] font-semibold bg-indigo-50 text-indigo-700" x-text="currentSchemeDetails().scheme.basis === 'quantity' ? 'Quantity Basis' : 'Value Basis'"></span>
                        </div>

                        <div class="grid grid-cols-2 gap-2 pt-1 border-t border-slate-100">
                            <div>
                                <span class="text-slate-500">Qualified:</span>
                                <span class="font-medium text-slate-800 ml-1" x-text="currentSchemeDetails().scheme.basis === 'quantity' ? `${currentSchemeDetails().qualified} Units` : formatCurrency(currentSchemeDetails().qualified)"></span>
                            </div>
                            <div>
                                <span class="text-slate-500">Calculated Benefit:</span>
                                <span class="font-bold text-emerald-600 ml-1" x-text="formatCurrency(currentSchemeDetails().benefit)"></span>
                            </div>
                        </div>

                        <template x-if="currentSchemeDetails().slab">
                            <div class="text-[11px] text-slate-600 bg-slate-50 p-2 rounded border border-slate-100">
                                <span class="font-medium">Applied Slab:</span>
                                <span x-text="`From ${currentSchemeDetails().scheme.basis === 'quantity' ? currentSchemeDetails().slab.from_value + ' units' : formatCurrency(currentSchemeDetails().slab.from_value)}` + (currentSchemeDetails().slab.to_value ? ` to ${currentSchemeDetails().scheme.basis === 'quantity' ? currentSchemeDetails().slab.to_value + ' units' : formatCurrency(currentSchemeDetails().slab.to_value)}` : ' onwards')"></span>
                                <span class="text-slate-500" x-text="` · Benefit: ${currentSchemeDetails().slab.benefit_amount > 0 ? formatCurrency(currentSchemeDetails().slab.benefit_amount) : currentSchemeDetails().slab.benefit_percent + '%'}`"></span>
                            </div>
                        </template>

                        <template x-if="!currentSchemeDetails().slab && currentSchemeDetails().qualifyingCount > 0">
                            <div class="text-[11px] text-amber-700 bg-amber-50 p-2 rounded border border-amber-200">
                                <span class="font-medium">Minimum slab not reached:</span>
                                <span x-text="`Requires minimum ${currentSchemeDetails().scheme.basis === 'quantity' ? currentSchemeDetails().minSlab + ' units' : formatCurrency(currentSchemeDetails().minSlab)}. Current benefit: ₹0.00`"></span>
                            </div>
                        </template>

                        <p class="text-[10px] text-slate-400 italic">
                            * Scheme rebate will be credited via commercial credit note / settlement as per scheme policy.
                        </p>
                    </div>
                </template>

                <template x-if="!currentSchemeDetails()">
                    <div class="h-full flex items-center justify-center p-3 border border-dashed border-slate-200 rounded-lg text-xs text-slate-400 text-center">
                        Select a scheme from the dropdown to view calculated rebate benefits.
                    </div>
                </template>
            </div>
        </div>
    </div>


    {{-- Card 5: Statutory Compliance & Logistics (E-Invoice / E-Way Bill) --}}
    {{-- Displayed after Line Items, Schemes, and Totals, before final Create Invoice action --}}
    <x-ui.card id="compliance-and-logistics-section">
        <div class="space-y-6">
            {{-- Header with Dynamic Status Badges --}}
            <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3 pb-4 border-b border-slate-200">
                <div>
                    <div class="flex items-center gap-2">
                        <svg class="w-5 h-5 text-indigo-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m5.618-4.016A11.955 11.955 0 0112 2.944a11.955 11.955 0 01-8.618 3.04A12.02 12.02 0 003 9c0 5.591 3.824 10.29 9 11.622 5.176-1.332 9-6.03 9-11.622 0-1.042-.133-2.052-.382-3.016z"/>
                        </svg>
                        <h4 class="text-sm font-bold uppercase tracking-wider text-slate-800">
                            Statutory Compliance &amp; Logistics (E-Invoice &amp; E-Way Bill)
                        </h4>
                    </div>
                    <p class="text-xs text-slate-500 mt-0.5">
                        Evaluated dynamically based on customer registration, line items, and consignment value (<span class="font-semibold text-slate-700" x-text="formatCurrency(grandTotal())"></span>).
                    </p>
                </div>

                {{-- Status Badges --}}
                <div class="flex flex-wrap items-center gap-2">
                    {{-- E-Invoice Badge --}}
                    <template x-if="isEInvoiceApplicable">
                        <span class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-full text-xs font-semibold bg-emerald-50 text-emerald-700 border border-emerald-200 shadow-2xs">
                            <span class="w-2 h-2 rounded-full bg-emerald-500 animate-pulse"></span>
                            E-Invoice Applicable (B2B)
                        </span>
                    </template>
                    <template x-if="!isEInvoiceApplicable">
                        <span class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-full text-xs font-medium bg-slate-100 text-slate-600 border border-slate-200">
                            <span class="w-1.5 h-1.5 rounded-full bg-slate-400"></span>
                            E-Invoice Not Required (B2C / Unregistered)
                        </span>
                    </template>

                    {{-- E-Way Bill Badge --}}
                    <template x-if="isEWayBillMandatory">
                        <span class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-full text-xs font-semibold bg-amber-50 text-amber-800 border border-amber-200 shadow-2xs">
                            <span class="w-2 h-2 rounded-full bg-amber-500 animate-pulse"></span>
                            e-Way Bill Mandatory (&gt; ₹50,000)
                        </span>
                    </template>
                    <template x-if="!isEWayBillMandatory && isEWayBillApplicable">
                        <span class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-full text-xs font-semibold bg-indigo-50 text-indigo-700 border border-indigo-200">
                            <span class="w-1.5 h-1.5 rounded-full bg-indigo-500"></span>
                            e-Way Bill Enabled (Optional)
                        </span>
                    </template>
                    <template x-if="!isEWayBillApplicable">
                        <span class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-full text-xs font-medium bg-slate-100 text-slate-600 border border-slate-200">
                            <span class="w-1.5 h-1.5 rounded-full bg-slate-400"></span>
                            e-Way Bill Not Required (&lt; ₹50,000)
                        </span>
                    </template>
                </div>
            </div>

            {{-- Non-applicable Clean Banner when neither compliance is needed --}}
            <div x-show="!isEInvoiceApplicable && !isEWayBillApplicable" class="rounded-xl border border-slate-200 bg-slate-50/80 p-4 space-y-3" x-cloak>
                <div class="flex flex-col sm:flex-row sm:items-start justify-between gap-3">
                    <div class="flex items-start gap-3">
                        <div class="p-2 rounded-lg bg-slate-200 text-slate-600 shrink-0 mt-0.5">
                            <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 16h-1v-4h-1m1-4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
                        </div>
                        <div class="space-y-1">
                            <h5 class="text-xs font-bold text-slate-800">E-Invoice &amp; E-Way Bill Not Required for this Invoice</h5>
                            <p class="text-xs text-slate-600 leading-relaxed">
                                • <strong class="text-slate-700">E-Invoice:</strong> Not applicable because the selected customer is unregistered / B2C (Under GST Rule 48(4), e-invoicing is restricted to registered B2B supplies).<br>
                                • <strong class="text-slate-700">E-Way Bill:</strong> Not required because consignment value (<span class="font-semibold text-slate-800" x-text="formatCurrency(grandTotal())"></span>) is below the statutory ₹50,000 threshold.
                            </p>
                        </div>
                    </div>
                    <button type="button"
                            @click="ewayBillRequired = 'yes'; ewayNa = false;"
                            class="shrink-0 px-3 py-1.5 text-xs font-semibold rounded-lg border border-indigo-200 bg-white text-indigo-700 hover:bg-indigo-50 shadow-2xs transition">
                        + Enable e-Way Bill / Transport Details
                    </button>
                </div>
            </div>

            {{-- E-Invoice Section (Applicable for B2B) --}}
            <div x-show="isEInvoiceApplicable" class="rounded-xl border border-emerald-200 bg-emerald-50/40 p-4 space-y-3" x-cloak>
                <div class="flex items-center justify-between pb-2 border-b border-emerald-200/60">
                    <div class="flex items-center gap-2">
                        <span class="w-2.5 h-2.5 rounded-full bg-emerald-600"></span>
                        <h5 class="text-xs font-bold uppercase tracking-wider text-emerald-950">GST E-Invoice Compliance (IRN Generation)</h5>
                    </div>
                    <span class="text-[11px] font-semibold text-emerald-800 bg-emerald-100/80 px-2 py-0.5 rounded">
                        Mandatory B2B Supply (Rule 48(4))
                    </span>
                </div>
                <div class="grid grid-cols-1 sm:grid-cols-3 gap-3 text-xs">
                    <div class="bg-white/90 p-3 rounded-lg border border-emerald-100">
                        <span class="text-slate-500 block text-[11px] font-medium">Buyer / Customer GSTIN</span>
                        <span class="font-mono font-bold text-slate-900 text-sm mt-0.5 block" x-text="buyerGstin || '—'"></span>
                        <span class="text-[10px] text-emerald-700 font-medium">Registered Regular Taxpayer</span>
                    </div>
                    <div class="bg-white/90 p-3 rounded-lg border border-emerald-100">
                        <span class="text-slate-500 block text-[11px] font-medium">Supplier / Company GSTIN</span>
                        <span class="font-mono font-bold text-slate-900 text-sm mt-0.5 block" x-text="companyGstin || '—'"></span>
                        <span class="text-[10px] text-slate-500">Turnover &gt; ₹5 Cr Statutory Mandate</span>
                    </div>
                    <div class="bg-white/90 p-3 rounded-lg border border-emerald-100">
                        <span class="text-slate-500 block text-[11px] font-medium">IRN Registration Status</span>
                        <span class="font-semibold text-amber-700 text-sm mt-0.5 block">Pending Invoice Issuance</span>
                        <span class="text-[10px] text-slate-500">IRN &amp; Signed QR attached upon creation</span>
                    </div>
                </div>
                <p class="text-[11px] text-emerald-800/90 leading-relaxed">
                    Under GST Rule 48(4), invoice data will be reported to the Invoice Registration Portal (IRP). The signed QR code and 64-character IRN will be attached to the invoice voucher.
                </p>
            </div>

            {{-- If E-Way bill is applicable but E-Invoice is not, show subtle B2C clarification --}}
            <div x-show="!isEInvoiceApplicable && isEWayBillApplicable" class="p-3 bg-slate-50 rounded-lg border border-slate-200 text-slate-600 text-xs flex items-center justify-between" x-cloak>
                <div class="flex items-center gap-2">
                    <span class="w-2 h-2 rounded-full bg-slate-400"></span>
                    <span><strong>E-Invoice Not Required:</strong> Customer is unregistered / B2C (No 15-digit GSTIN). Statutory e-invoicing under Rule 48(4) applies only to B2B supplies.</span>
                </div>
            </div>

            {{-- E-Way Bill & Transport Section (Applicable when >= 50k or user opt-in) --}}
            <div x-show="isEWayBillApplicable" class="space-y-6 pt-2" x-cloak>
                {{-- E-Way Bill Header & Requirement Mode --}}
                <div class="rounded-xl border border-slate-200 bg-slate-50/70 p-4 space-y-3">
                    <div class="flex flex-wrap items-center justify-between gap-3 pb-2 border-b border-slate-200">
                        <div class="flex items-center gap-2">
                            <span class="w-2.5 h-2.5 rounded-full bg-blue-600"></span>
                            <h5 class="text-xs font-bold uppercase tracking-wider text-slate-800">e-Way Bill Details &amp; Movement of Goods</h5>
                        </div>
                        <div class="flex items-center gap-3">
                            <label class="inline-flex items-center gap-1.5 text-xs text-slate-600 cursor-pointer font-medium select-none"
                                   :class="isEWayBillMandatory ? 'opacity-50 cursor-not-allowed' : ''">
                                <input type="checkbox"
                                       x-model="ewayNa"
                                       :disabled="isEWayBillMandatory"
                                       @change="onEwayNaToggle()"
                                       class="rounded border-gray-300 text-indigo-600 focus:ring-indigo-500">
                                <span>Not Applicable / Exempt</span>
                            </label>
                        </div>
                    </div>

                    {{-- Requirement Selector --}}
                    <div class="p-3 bg-white rounded-lg border border-slate-200">
                        <label class="block text-xs font-semibold text-slate-700 tracking-wider mb-2">
                            e-Way Bill Requirement Mode
                        </label>
                        <div class="flex flex-wrap items-center gap-5 text-xs">
                            <label class="inline-flex items-center gap-1.5 cursor-pointer">
                                <input type="radio" name="eway_bill_required" value="auto" x-model="ewayBillRequired" class="text-indigo-600 focus:ring-indigo-500">
                                <span class="font-medium text-slate-800">Auto-Determined (Recommended — Mandatory if &gt; ₹50,000)</span>
                            </label>
                            <label class="inline-flex items-center gap-1.5 cursor-pointer">
                                <input type="radio" name="eway_bill_required" value="yes" x-model="ewayBillRequired" class="text-indigo-600 focus:ring-indigo-500">
                                <span class="font-medium text-slate-800">Yes (Generate / Mandatory)</span>
                            </label>
                            <label class="inline-flex items-center gap-1.5 cursor-pointer" :class="isEWayBillMandatory ? 'opacity-50 cursor-not-allowed' : ''">
                                <input type="radio" name="eway_bill_required" value="no" x-model="ewayBillRequired" :disabled="isEWayBillMandatory" class="text-indigo-600 focus:ring-indigo-500">
                                <span class="font-medium text-slate-800">No (Exempt)</span>
                            </label>
                        </div>
                        <p x-show="isEWayBillMandatory" class="mt-2 text-[11px] text-amber-700 font-medium flex items-center gap-1.5" x-cloak>
                            <svg class="w-4 h-4 text-amber-600 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z"/></svg>
                            <span>Consignment value (<strong x-text="formatCurrency(grandTotal())"></strong>) exceeds ₹50,000 threshold; E-Way Bill is legally mandatory under GST Rule 138.</span>
                        </p>
                    </div>

                    {{-- Document & Classification Fields --}}
                    <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-5 gap-3.5 mt-3" :class="ewayNa ? 'opacity-50 pointer-events-none' : ''">
                        <div>
                            <label class="block text-xs font-semibold text-slate-700 tracking-wider mb-1">
                                e-Way Bill No. <span class="text-slate-400 font-normal">(Optional / Manual)</span>
                            </label>
                            <input type="text"
                                   name="eway_bill_no"
                                   x-model="ewayBillNo"
                                   placeholder="12-digit e-Way Bill No"
                                   class="block w-full rounded-lg border-gray-300 text-sm focus:border-indigo-500 focus:ring-indigo-500 font-mono">
                            @error('eway_bill_no')
                                <p class="text-xs text-rose-600 mt-1">{{ $message }}</p>
                            @enderror
                        </div>

                        <div>
                            <label class="block text-xs font-semibold text-slate-700 tracking-wider mb-1">
                                e-Way Bill Date
                            </label>
                            <input type="date"
                                   name="eway_bill_date"
                                   x-model="ewayBillDate"
                                   class="block w-full rounded-lg border-gray-300 text-sm focus:border-indigo-500 focus:ring-indigo-500">
                            @error('eway_bill_date')
                                <p class="text-xs text-rose-600 mt-1">{{ $message }}</p>
                            @enderror
                        </div>

                        <div>
                            <label class="block text-xs font-semibold text-slate-700 tracking-wider mb-1">
                                Sub-Type
                            </label>
                            <select name="eway_sub_type" x-model="ewaySubType"
                                    class="block w-full rounded-lg border-gray-300 text-sm focus:border-indigo-500 focus:ring-indigo-500">
                                <option value="Supply">Supply</option>
                                <option value="Export">Export</option>
                                <option value="Job Work">Job Work</option>
                                <option value="SKD/CKD">SKD / CKD</option>
                                <option value="Recipient Not Known">Recipient Not Known</option>
                                <option value="For Own Use">For Own Use</option>
                                <option value="Exhibition/Fair">Exhibition or Fair</option>
                                <option value="Line Sales">Line Sales</option>
                                <option value="Others">Others</option>
                            </select>
                        </div>

                        <div>
                            <label class="block text-xs font-semibold text-slate-700 tracking-wider mb-1">
                                Document Type
                            </label>
                            <select name="eway_doc_type" x-model="ewayDocType"
                                    class="block w-full rounded-lg border-gray-300 text-sm focus:border-indigo-500 focus:ring-indigo-500">
                                <option value="Tax Invoice">Tax Invoice</option>
                                <option value="Bill of Supply">Bill of Supply</option>
                                <option value="Delivery Challan">Delivery Challan</option>
                                <option value="Others">Others</option>
                            </select>
                        </div>

                        <div>
                            <label class="block text-xs font-semibold text-slate-700 tracking-wider mb-1">
                                Supply Type
                            </label>
                            <select name="eway_supply_type" x-model="ewaySupplyType"
                                    class="block w-full rounded-lg border-gray-300 text-sm focus:border-indigo-500 focus:ring-indigo-500">
                                <option value="Outward">Outward</option>
                                <option value="Inward">Inward</option>
                            </select>
                        </div>
                    </div>
                </div>

                {{-- Consignor & Consignee Details (2 Columns) --}}
                <div class="grid grid-cols-1 lg:grid-cols-2 gap-6">
                    {{-- Consignor Details (From) --}}
                    <div class="bg-slate-50/70 p-4 rounded-xl border border-slate-200 space-y-3">
                        <div class="flex items-center justify-between pb-2 border-b border-slate-200">
                            <h5 class="text-xs font-bold uppercase tracking-wider text-slate-800 flex items-center gap-1.5">
                                <span class="w-2 h-2 rounded-full bg-indigo-600"></span>
                                Consignor Details (From - Seller)
                            </h5>
                            <span class="text-[10px] font-semibold text-indigo-700 bg-indigo-50 px-2 py-0.5 rounded border border-indigo-100">
                                Company Master
                            </span>
                        </div>

                        <div class="grid grid-cols-1 sm:grid-cols-2 gap-3 text-xs">
                            <div class="sm:col-span-2">
                                <label class="block text-[11px] font-semibold text-slate-600 mb-1">Party / Company Name</label>
                                <input type="text" name="consignor_name" x-model="consignorName" class="block w-full rounded-lg border-gray-300 text-xs focus:border-indigo-500 focus:ring-indigo-500">
                            </div>
                            <div>
                                <label class="block text-[11px] font-semibold text-slate-600 mb-1">GSTIN / UIN</label>
                                <input type="text" name="consignor_gstin" x-model="consignorGstin" class="block w-full rounded-lg border-gray-300 text-xs font-mono uppercase focus:border-indigo-500 focus:ring-indigo-500">
                            </div>
                            <div>
                                <label class="block text-[11px] font-semibold text-slate-600 mb-1">State</label>
                                <input type="text" name="consignor_state" x-model="consignorState" class="block w-full rounded-lg border-gray-300 text-xs focus:border-indigo-500 focus:ring-indigo-500">
                            </div>
                            <div>
                                <label class="block text-[11px] font-semibold text-slate-600 mb-1">Address Type</label>
                                <input type="text" name="consignor_address_type" x-model="consignorAddressType" class="block w-full rounded-lg border-gray-300 text-xs focus:border-indigo-500 focus:ring-indigo-500">
                            </div>
                            <div>
                                <label class="block text-[11px] font-semibold text-slate-600 mb-1">Actual State</label>
                                <input type="text" name="consignor_actual_state" x-model="consignorActualState" class="block w-full rounded-lg border-gray-300 text-xs focus:border-indigo-500 focus:ring-indigo-500">
                            </div>
                            <div class="sm:col-span-2">
                                <label class="block text-[11px] font-semibold text-slate-600 mb-1">Address Line 1</label>
                                <input type="text" name="consignor_address_line_1" x-model="consignorAddressLine1" class="block w-full rounded-lg border-gray-300 text-xs focus:border-indigo-500 focus:ring-indigo-500">
                            </div>
                            <div class="sm:col-span-2">
                                <label class="block text-[11px] font-semibold text-slate-600 mb-1">Address Line 2</label>
                                <input type="text" name="consignor_address_line_2" x-model="consignorAddressLine2" class="block w-full rounded-lg border-gray-300 text-xs focus:border-indigo-500 focus:ring-indigo-500">
                            </div>
                            <div>
                                <label class="block text-[11px] font-semibold text-slate-600 mb-1">City / Place</label>
                                <input type="text" name="consignor_city" x-model="consignorCity" class="block w-full rounded-lg border-gray-300 text-xs focus:border-indigo-500 focus:ring-indigo-500">
                            </div>
                            <div>
                                <label class="block text-[11px] font-semibold text-slate-600 mb-1">PIN Code</label>
                                <input type="text" name="consignor_pincode" x-model="consignorPincode" class="block w-full rounded-lg border-gray-300 text-xs focus:border-indigo-500 focus:ring-indigo-500 font-mono">
                            </div>
                        </div>
                    </div>

                    {{-- Consignee Details (To) --}}
                    <div class="bg-slate-50/70 p-4 rounded-xl border border-slate-200 space-y-3">
                        <div class="flex items-center justify-between pb-2 border-b border-slate-200">
                            <h5 class="text-xs font-bold uppercase tracking-wider text-slate-800 flex items-center gap-1.5">
                                <span class="w-2 h-2 rounded-full bg-emerald-600"></span>
                                Consignee Details (To - Delivery Party)
                            </h5>
                            <span class="text-[10px] font-semibold text-emerald-700 bg-emerald-50 px-2 py-0.5 rounded border border-emerald-100">
                                Party Delivery Master
                            </span>
                        </div>

                        <div class="grid grid-cols-1 sm:grid-cols-2 gap-3 text-xs">
                            <div class="sm:col-span-2">
                                <label class="block text-[11px] font-semibold text-slate-600 mb-1">Consignee Name</label>
                                <input type="text" name="consignee_name" x-model="consigneeName" class="block w-full rounded-lg border-gray-300 text-xs focus:border-indigo-500 focus:ring-indigo-500">
                            </div>
                            <div>
                                <label class="block text-[11px] font-semibold text-slate-600 mb-1">GSTIN / UIN</label>
                                <input type="text" name="consignee_gstin" x-model="consigneeGstin" class="block w-full rounded-lg border-gray-300 text-xs font-mono uppercase focus:border-indigo-500 focus:ring-indigo-500">
                            </div>
                            <div>
                                <label class="block text-[11px] font-semibold text-slate-600 mb-1">State</label>
                                <input type="text" name="consignee_state" x-model="consigneeState" class="block w-full rounded-lg border-gray-300 text-xs focus:border-indigo-500 focus:ring-indigo-500">
                            </div>
                            <div>
                                <label class="block text-[11px] font-semibold text-slate-600 mb-1">Address Type</label>
                                <input type="text" name="consignee_address_type" x-model="consigneeAddressType" class="block w-full rounded-lg border-gray-300 text-xs focus:border-indigo-500 focus:ring-indigo-500">
                            </div>
                            <div>
                                <label class="block text-[11px] font-semibold text-slate-600 mb-1">Actual State</label>
                                <input type="text" name="consignee_actual_state" x-model="consigneeActualState" class="block w-full rounded-lg border-gray-300 text-xs focus:border-indigo-500 focus:ring-indigo-500">
                            </div>
                            <div class="sm:col-span-2">
                                <label class="block text-[11px] font-semibold text-slate-600 mb-1">Address Line 1</label>
                                <input type="text" name="consignee_address_line_1" x-model="consigneeAddressLine1" class="block w-full rounded-lg border-gray-300 text-xs focus:border-indigo-500 focus:ring-indigo-500">
                            </div>
                            <div class="sm:col-span-2">
                                <label class="block text-[11px] font-semibold text-slate-600 mb-1">Address Line 2</label>
                                <input type="text" name="consignee_address_line_2" x-model="consigneeAddressLine2" class="block w-full rounded-lg border-gray-300 text-xs focus:border-indigo-500 focus:ring-indigo-500">
                            </div>
                            <div>
                                <label class="block text-[11px] font-semibold text-slate-600 mb-1">City / Place</label>
                                <input type="text" name="consignee_city" x-model="consigneeCity" class="block w-full rounded-lg border-gray-300 text-xs focus:border-indigo-500 focus:ring-indigo-500">
                            </div>
                            <div>
                                <label class="block text-[11px] font-semibold text-slate-600 mb-1">PIN Code</label>
                                <input type="text" name="consignee_pincode" x-model="consigneePincode" class="block w-full rounded-lg border-gray-300 text-xs focus:border-indigo-500 focus:ring-indigo-500 font-mono">
                            </div>
                        </div>
                    </div>
                </div>

                {{-- Transport Details & Part B (Vehicle / Transporter) --}}
                <div class="pt-4 border-t border-slate-200">
                    <div class="flex flex-wrap items-center justify-between gap-3 mb-3">
                        <h5 class="text-xs font-bold uppercase tracking-wider text-slate-800 flex items-center gap-1.5">
                            <span class="w-2 h-2 rounded-full bg-blue-600"></span>
                            Transport Details &amp; Part B (Vehicle Details)
                        </h5>
                        <label class="inline-flex items-center gap-1.5 text-xs text-slate-600 cursor-pointer font-medium select-none">
                            <input type="checkbox"
                                   x-model="partBNa"
                                   @change="onPartBNaToggle()"
                                   class="rounded border-gray-300 text-indigo-600 focus:ring-indigo-500">
                            <span>Part B Not Applicable (Direct Handover / Local)</span>
                        </label>
                    </div>

                    <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-3.5 text-xs" :class="partBNa ? 'opacity-50 pointer-events-none' : ''">
                        <div>
                            <label class="block font-semibold text-slate-700 mb-1">
                                Mode of Transport
                            </label>
                            <select name="transport_mode"
                                    x-model="transportMode"
                                    @change="onTransportModeChange()"
                                    class="block w-full rounded-lg border-gray-300 text-xs focus:border-indigo-500 focus:ring-indigo-500 bg-white">
                                <option value="Not Applicable">Not Applicable</option>
                                <option value="1 - Road">1 - Road</option>
                                <option value="2 - Rail">2 - Rail</option>
                                <option value="3 - Air">3 - Air</option>
                                <option value="4 - Ship">4 - Ship</option>
                            </select>
                            @error('transport_mode')
                                <p class="text-xs text-rose-600 mt-1">{{ $message }}</p>
                            @enderror
                        </div>

                        <div>
                            <label class="block font-semibold text-slate-700 mb-1">
                                Distance (in KM)
                            </label>
                            <input type="number"
                                   min="0"
                                   max="9999"
                                   name="distance_km"
                                   x-model.number="distanceKm"
                                   placeholder="E.g. 150 (0 for auto-calc)"
                                   class="block w-full rounded-lg border-gray-300 text-xs focus:border-indigo-500 focus:ring-indigo-500">
                            <p class="mt-0.5 text-[10px] text-slate-400">Portal auto-calculates if left 0 based on PIN codes.</p>
                            @error('distance_km')
                                <p class="text-xs text-rose-600 mt-1">{{ $message }}</p>
                            @enderror
                        </div>

                        <div>
                            <label class="block font-semibold text-slate-700 mb-1">
                                Transporter Name
                            </label>
                            <select name="transporter_name"
                                    x-model="transporterName"
                                    @change="onTransporterChange($event)"
                                    class="block w-full rounded-lg border-gray-300 text-xs focus:border-indigo-500 focus:ring-indigo-500 bg-white">
                                <option value="">-- None / Select Transporter --</option>
                                @foreach($transporters as $transporter)
                                    <option value="{{ $transporter->name }}"
                                            data-transporter-id="{{ $transporter->gstin ?: $transporter->code }}"
                                            @selected(old('transporter_name') === $transporter->name)>
                                        {{ $transporter->name }} @if($transporter->gstin)({{ $transporter->gstin }})@elseif($transporter->code)({{ $transporter->code }})@endif
                                    </option>
                                @endforeach
                                @if(filled(old('transporter_name')) && !$transporters->contains('name', old('transporter_name')))
                                    <option value="{{ old('transporter_name') }}" selected>{{ old('transporter_name') }}</option>
                                @endif
                            </select>
                            <p class="mt-0.5 text-[10px] text-slate-400">Selects party and auto-fetches Transporter ID.</p>
                            @error('transporter_name')
                                <p class="text-xs text-rose-600 mt-1">{{ $message }}</p>
                            @enderror
                        </div>

                        <div>
                            <label class="block font-semibold text-slate-700 mb-1">
                                Transporter ID / GSTIN
                            </label>
                            <input type="text"
                                   name="transporter_id"
                                   x-model="transporterId"
                                   placeholder="15-digit GSTIN or TRANS ID"
                                   maxlength="25"
                                   class="block w-full rounded-lg border-gray-300 text-xs focus:border-indigo-500 focus:ring-indigo-500 font-mono uppercase">
                            <p class="mt-0.5 text-[10px] text-slate-400">Auto-filled from master; editable if missing.</p>
                            @error('transporter_id')
                                <p class="text-xs text-rose-600 mt-1">{{ $message }}</p>
                            @enderror
                        </div>

                        <div>
                            <label class="block font-semibold text-slate-700 mb-1 flex items-center justify-between">
                                <span>Doc / LR / RR / Airway Bill No.</span>
                                <span x-show="!isRoadMode && transportMode !== 'Not Applicable'" class="text-[10px] text-indigo-600 font-semibold" x-cloak>(Required)</span>
                            </label>
                            <input type="text"
                                   name="lr_rr_no"
                                   x-model="lrRrNo"
                                   placeholder="E.g. LR-10293 or AWB-88123"
                                   class="block w-full rounded-lg border-gray-300 text-xs focus:border-indigo-500 focus:ring-indigo-500">
                            @error('lr_rr_no')
                                <p class="text-xs text-rose-600 mt-1">{{ $message }}</p>
                            @enderror
                        </div>

                        <div>
                            <label class="block font-semibold text-slate-700 mb-1">
                                Doc / LR-RR Date
                            </label>
                            <input type="date"
                                   name="lr_rr_date"
                                   x-model="lrRrDate"
                                   class="block w-full rounded-lg border-gray-300 text-xs focus:border-indigo-500 focus:ring-indigo-500">
                            @error('lr_rr_date')
                                <p class="text-xs text-rose-600 mt-1">{{ $message }}</p>
                            @enderror
                        </div>

                        <div :class="isRoadMode ? '' : 'opacity-70'">
                            <label class="block font-semibold text-slate-700 mb-1 flex items-center justify-between">
                                <span>Vehicle Number</span>
                                <span x-show="!isRoadMode" class="text-[10px] text-slate-400 font-normal" x-cloak>(Optional for Rail/Air/Ship)</span>
                            </label>
                            <input type="text"
                                   name="motor_vehicle_no"
                                   x-model="motorVehicleNo"
                                   placeholder="E.g. MH-12-AB-1234"
                                   class="block w-full rounded-lg border-gray-300 text-xs focus:border-indigo-500 focus:ring-indigo-500 font-mono uppercase">
                            <input type="hidden" name="vehicle_no" :value="motorVehicleNo">
                            @error('motor_vehicle_no')
                                <p class="text-xs text-rose-600 mt-1">{{ $message }}</p>
                            @enderror
                        </div>

                        <div :class="isRoadMode ? '' : 'opacity-70'">
                            <label class="block font-semibold text-slate-700 mb-1">
                                Vehicle Type
                            </label>
                            <select name="vehicle_type" x-model="vehicleType"
                                    class="block w-full rounded-lg border-gray-300 text-xs focus:border-indigo-500 focus:ring-indigo-500 bg-white">
                                <option value="R">Regular Cargo (R)</option>
                                <option value="O">Over Dimensional Cargo (ODC)</option>
                            </select>
                        </div>
                    </div>
                </div>
            </div>

            {{-- Subtle optional trigger if E-Way bill is not active but E-Invoice is --}}
            <div x-show="isEInvoiceApplicable && !isEWayBillApplicable" class="pt-2 text-right" x-cloak>
                <button type="button"
                        @click="ewayBillRequired = 'yes'; ewayNa = false;"
                        class="text-xs text-indigo-600 hover:text-indigo-800 font-medium inline-flex items-center gap-1">
                    + Add E-Way Bill &amp; Vehicle Transport Details (Optional)
                </button>
            </div>

            {{-- Packing Slip --}}
            <div class="rounded-xl border border-slate-200 bg-white p-4 space-y-4">
                <div class="flex flex-wrap items-center justify-between gap-3 pb-2 border-b border-slate-200">
                    <div>
                        <h5 class="text-xs font-bold uppercase tracking-wider text-slate-800">Packing Slip</h5>
                        <p class="text-[11px] text-slate-500 mt-0.5">Split invoice products into boxes for printable box labels.</p>
                    </div>
                    <div class="flex items-center gap-4 text-xs">
                        <input type="hidden" name="packing_slip_enabled" :value="packingSlipEnabled === 'yes' ? 'yes' : 'no'">
                        <label class="inline-flex items-center gap-1.5 cursor-pointer font-medium text-slate-700">
                            <input type="radio" value="yes" x-model="packingSlipEnabled" @change="syncPackingSlipBoxes()" class="text-indigo-600 focus:ring-indigo-500">
                            <span>Yes</span>
                        </label>
                        <label class="inline-flex items-center gap-1.5 cursor-pointer font-medium text-slate-700">
                            <input type="radio" value="no" x-model="packingSlipEnabled" class="text-indigo-600 focus:ring-indigo-500">
                            <span>No</span>
                        </label>
                    </div>
                </div>

                <div x-show="packingSlipEnabled === 'yes'" class="space-y-4" x-cloak>
                    <div class="max-w-xs">
                        <label class="block text-xs font-semibold text-slate-700 mb-1">Number of Boxes</label>
                        <input type="number"
                               min="1"
                               max="50"
                               name="packing_slip_box_count"
                               x-model="packingSlipBoxCount"
                               @input="syncPackingSlipBoxes()"
                               @blur="normalizePackingSlipBoxCount()"
                               class="block w-full rounded-lg border-gray-300 text-sm focus:border-indigo-500 focus:ring-indigo-500">
                    </div>

                    <div class="grid grid-cols-1 md:grid-cols-2 gap-3">
                        <template x-for="(box, boxIndex) in packingSlipBoxes" :key="'pack-box-' + boxIndex">
                            <div class="rounded-lg border border-slate-200 bg-slate-50/70 p-3 space-y-2">
                                <div class="flex items-center justify-between">
                                    <h6 class="text-xs font-bold text-slate-800" x-text="'Box ' + (boxIndex + 1)"></h6>
                                    <span class="text-[10px] text-slate-500" x-text="(box.selectedKeys?.length || 0) + ' selected'"></span>
                                </div>
                                <div class="space-y-1.5 max-h-56 overflow-y-auto">
                                    <template x-if="packingSlipSelectableLines.length === 0">
                                        <p class="text-[11px] text-slate-500 italic">Add invoice products first.</p>
                                    </template>
                                    <template x-for="line in packingSlipSelectableLines" :key="'pack-line-' + boxIndex + '-' + line.key">
                                        <label class="flex items-start gap-2 rounded-md border border-slate-200 bg-white px-2.5 py-2 text-xs"
                                               :class="isPackingLineLocked(boxIndex, line.key) ? 'opacity-50 cursor-not-allowed' : 'cursor-pointer hover:border-indigo-300'">
                                            <input type="checkbox"
                                                   class="mt-0.5 rounded border-gray-300 text-indigo-600 focus:ring-indigo-500"
                                                   :checked="box.selectedKeys.includes(line.key)"
                                                   :disabled="isPackingLineLocked(boxIndex, line.key)"
                                                   @change="togglePackingSlipLine(boxIndex, line.key)">
                                            <span class="min-w-0">
                                                <span class="block font-medium text-slate-800 truncate" x-text="line.label"></span>
                                                <span class="block text-[10px] text-slate-500" x-text="'Qty: ' + line.quantity"></span>
                                                <span class="block text-[10px] text-amber-700" x-show="isPackingLineLocked(boxIndex, line.key)" x-cloak x-text="'Already in Box ' + packingSlipLockedBoxNo(boxIndex, line.key)"></span>
                                            </span>
                                        </label>
                                    </template>
                                </div>
                            </div>
                        </template>
                    </div>

                    <template x-for="(box, boxIndex) in packingSlipBoxes" :key="'pack-hidden-' + boxIndex">
                        <template x-for="key in box.selectedKeys" :key="'pack-hidden-key-' + boxIndex + '-' + key">
                            <input type="hidden"
                                   :name="'packing_slip[boxes][' + boxIndex + '][line_indexes][]'"
                                   :value="packingSlipLineIndex(key)">
                        </template>
                    </template>
                </div>
            </div>
        </div>
    </x-ui.card>

    {{-- Hidden field for legacy compatibility --}}
    <input type="hidden" name="discount_amount" :value="itemDiscountTotal()">

    {{-- Form Footer Actions --}}
    <div class="flex items-center justify-end gap-3 pt-4 border-t border-slate-200">
        <x-ui.button variant="secondary" :href="route('invoices.index')">Cancel</x-ui.button>
        <x-ui.button type="submit" variant="primary" class="px-6 py-2.5 text-sm font-semibold shadow-sm">
            Create Invoice
        </x-ui.button>
    </div>

    {{-- Quick Add Delivery Address Modal --}}
    <div x-show="addressModal.open"
         x-cloak
         class="fixed inset-0 z-50 overflow-y-auto"
         aria-labelledby="modal-title" role="dialog" aria-modal="true">
        <div class="flex items-end justify-center min-h-screen pt-4 px-4 pb-20 text-center sm:block sm:p-0">
            <div x-show="addressModal.open"
                 x-transition:enter="ease-out duration-300"
                 x-transition:enter-start="opacity-0"
                 x-transition:enter-end="opacity-100"
                 x-transition:leave="ease-in duration-200"
                 x-transition:leave-start="opacity-100"
                 x-transition:leave-end="opacity-0"
                 @click="addressModal.open = false"
                 class="fixed inset-0 bg-slate-900/60 backdrop-blur-sm transition-opacity"></div>

            <span class="hidden sm:inline-block sm:align-middle sm:h-screen" aria-hidden="true">&#8203;</span>

            <div x-show="addressModal.open"
                 x-transition:enter="ease-out duration-300"
                 x-transition:enter-start="opacity-0 translate-y-4 sm:translate-y-0 sm:scale-95"
                 x-transition:enter-end="opacity-100 translate-y-0 sm:scale-100"
                 x-transition:leave="ease-in duration-200"
                 x-transition:leave-start="opacity-100 translate-y-0 sm:scale-100"
                 x-transition:leave-end="opacity-0 translate-y-4 sm:translate-y-0 sm:scale-95"
                 class="inline-block align-bottom bg-white rounded-xl text-left overflow-hidden shadow-2xl transform transition-all sm:my-8 sm:align-middle sm:max-w-xl sm:w-full">
                
                <div class="bg-indigo-600 px-5 py-3.5 flex items-center justify-between text-white">
                    <h3 class="text-sm font-bold flex items-center gap-2">
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17.657 16.657L13.414 20.9a1.998 1.998 0 01-2.827 0l-4.244-4.243a8 8 0 1111.314 0z"/><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 11a3 3 0 11-6 0 3 3 0 016 0z"/></svg>
                        <span>Add New Delivery Address</span>
                    </h3>
                    <button type="button" @click="addressModal.open = false" class="text-indigo-100 hover:text-white">
                        <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"/></svg>
                    </button>
                </div>

                <div class="p-6 space-y-4 text-xs">
                    <div x-show="addressModal.error" class="p-2.5 bg-rose-50 border border-rose-200 text-rose-700 rounded-lg" x-text="addressModal.error"></div>

                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-3.5">
                        <div>
                            <label class="block font-semibold text-slate-700 mb-1">Address Label *</label>
                            <input type="text" x-model="addressModal.label" placeholder="E.g. Main Warehouse, Branch 2" class="w-full rounded-lg border-gray-300 text-xs focus:ring-indigo-500 focus:border-indigo-500">
                        </div>
                        <div>
                            <label class="block font-semibold text-slate-700 mb-1">Address Type</label>
                            <select x-model="addressModal.type" class="w-full rounded-lg border-gray-300 text-xs focus:ring-indigo-500 focus:border-indigo-500">
                                <option value="delivery">Delivery</option>
                                <option value="warehouse">Warehouse</option>
                                <option value="both">Both (Billing & Delivery)</option>
                                <option value="shipping">Shipping</option>
                            </select>
                        </div>
                        <div>
                            <label class="block font-semibold text-slate-700 mb-1">Contact Person</label>
                            <input type="text" x-model="addressModal.contact_person" placeholder="Name" class="w-full rounded-lg border-gray-300 text-xs focus:ring-indigo-500 focus:border-indigo-500">
                        </div>
                        <div>
                            <label class="block font-semibold text-slate-700 mb-1">Contact Phone</label>
                            <input type="text" x-model="addressModal.contact_phone" placeholder="Phone Number" class="w-full rounded-lg border-gray-300 text-xs focus:ring-indigo-500 focus:border-indigo-500">
                        </div>
                        <div class="sm:col-span-2">
                            <label class="block font-semibold text-slate-700 mb-1">Address Line 1 *</label>
                            <input type="text" x-model="addressModal.address_line_1" placeholder="Plot / Flat / Building / Street" class="w-full rounded-lg border-gray-300 text-xs focus:ring-indigo-500 focus:border-indigo-500">
                        </div>
                        <div class="sm:col-span-2">
                            <label class="block font-semibold text-slate-700 mb-1">Address Line 2</label>
                            <input type="text" x-model="addressModal.address_line_2" placeholder="Area / Landmark" class="w-full rounded-lg border-gray-300 text-xs focus:ring-indigo-500 focus:border-indigo-500">
                        </div>
                        <div>
                            <label class="block font-semibold text-slate-700 mb-1">City *</label>
                            <input type="text" x-model="addressModal.city" placeholder="City / Town" class="w-full rounded-lg border-gray-300 text-xs focus:ring-indigo-500 focus:border-indigo-500">
                        </div>
                        <div>
                            <label class="block font-semibold text-slate-700 mb-1">State *</label>
                            <select x-model="addressModal.state" class="w-full rounded-lg border-gray-300 text-xs focus:ring-indigo-500 focus:border-indigo-500">
                                <option value="">-- Select State --</option>
                                @foreach(\App\Support\IndianStates::namesAlphabetical() as $st)
                                    <option value="{{ $st }}">{{ $st }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div>
                            <label class="block font-semibold text-slate-700 mb-1">PIN Code</label>
                            <input type="text" x-model="addressModal.pincode" placeholder="6-digit PIN" class="w-full rounded-lg border-gray-300 text-xs font-mono focus:ring-indigo-500 focus:border-indigo-500">
                        </div>
                        <div>
                            <label class="block font-semibold text-slate-700 mb-1">GSTIN (Optional)</label>
                            <input type="text" x-model="addressModal.gstin" placeholder="15-digit GSTIN" class="w-full rounded-lg border-gray-300 text-xs font-mono uppercase focus:ring-indigo-500 focus:border-indigo-500">
                        </div>
                        <div class="sm:col-span-2 pt-1">
                            <label class="inline-flex items-center gap-2 cursor-pointer font-medium text-slate-700">
                                <input type="checkbox" x-model="addressModal.is_default_delivery" class="rounded border-gray-300 text-indigo-600 focus:ring-indigo-500">
                                <span>Set as default delivery address for this customer</span>
                            </label>
                        </div>
                    </div>
                </div>

                <div class="bg-slate-50 px-5 py-3 flex items-center justify-end gap-2.5 border-t border-slate-200">
                    <button type="button" @click="addressModal.open = false" class="px-4 py-2 text-xs font-semibold text-slate-700 hover:bg-slate-200 rounded-lg transition">Cancel</button>
                    <button type="button" @click="saveNewAddress()" :disabled="addressModal.saving" class="inline-flex items-center gap-1.5 px-4 py-2 text-xs font-semibold text-white bg-indigo-600 hover:bg-indigo-700 rounded-lg shadow-sm transition disabled:opacity-50">
                        <span x-show="!addressModal.saving">Save Address</span>
                        <span x-show="addressModal.saving">Saving...</span>
                    </button>
                </div>
            </div>
        </div>
    </div>

    {{-- Create Salesperson Modal --}}
    <div x-show="salespersonModal.open"
         x-cloak
         class="fixed inset-0 z-50 overflow-y-auto"
         aria-labelledby="salesperson-modal-title" role="dialog" aria-modal="true"
         @keydown.escape.window="closeSalespersonModal()">
        <div class="flex items-end justify-center min-h-screen pt-4 px-4 pb-20 text-center sm:block sm:p-0">
            <div x-show="salespersonModal.open"
                 x-transition:enter="ease-out duration-300"
                 x-transition:enter-start="opacity-0"
                 x-transition:enter-end="opacity-100"
                 x-transition:leave="ease-in duration-200"
                 x-transition:leave-start="opacity-100"
                 x-transition:leave-end="opacity-0"
                 @click="closeSalespersonModal()"
                 class="fixed inset-0 bg-slate-900/60 backdrop-blur-sm transition-opacity"></div>

            <span class="hidden sm:inline-block sm:align-middle sm:h-screen" aria-hidden="true">&#8203;</span>

            <div x-show="salespersonModal.open"
                 x-transition:enter="ease-out duration-300"
                 x-transition:enter-start="opacity-0 translate-y-4 sm:translate-y-0 sm:scale-95"
                 x-transition:enter-end="opacity-100 translate-y-0 sm:scale-100"
                 x-transition:leave="ease-in duration-200"
                 x-transition:leave-start="opacity-100 translate-y-0 sm:scale-100"
                 x-transition:leave-end="opacity-0 translate-y-4 sm:translate-y-0 sm:scale-95"
                 class="inline-block align-bottom bg-white rounded-xl text-left overflow-hidden shadow-2xl transform transition-all sm:my-8 sm:align-middle sm:max-w-lg sm:w-full">

                <div class="bg-indigo-600 px-5 py-3.5 flex items-center justify-between text-white">
                    <h3 class="text-sm font-bold flex items-center gap-2" id="salesperson-modal-title">
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M16 7a4 4 0 11-8 0 4 4 0 018 0zM12 14a7 7 0 00-7 7h14a7 7 0 00-7-7z"/></svg>
                        <span>Create New Salesperson</span>
                    </h3>
                    <button type="button" @click="closeSalespersonModal()" class="text-indigo-100 hover:text-white text-lg font-bold">✕</button>
                </div>

                <div class="p-5 space-y-4 text-xs">
                    <div x-show="salespersonModal.error" class="p-2.5 bg-rose-50 border border-rose-200 text-rose-700 rounded-lg text-xs" x-text="salespersonModal.error" x-cloak></div>

                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                        <div class="sm:col-span-2">
                            <label class="block font-semibold text-slate-700 mb-1">Salesperson / Employee Name <span class="text-rose-500">*</span></label>
                            <input type="text" x-model="salespersonModal.name" placeholder="Full name of salesperson" class="w-full rounded-lg border-gray-300 text-xs focus:ring-indigo-500 focus:border-indigo-500">
                        </div>

                        <div>
                            <label class="block font-semibold text-slate-700 mb-1">Employee Code</label>
                            <input type="text" x-model="salespersonModal.employee_code" placeholder="Auto-generated if blank" class="w-full rounded-lg border-gray-300 text-xs focus:ring-indigo-500 focus:border-indigo-500">
                        </div>

                        <div>
                            <label class="block font-semibold text-slate-700 mb-1">Mobile Number</label>
                            <input type="text" x-model="salespersonModal.phone" placeholder="E.g. 9876543210" class="w-full rounded-lg border-gray-300 text-xs focus:ring-indigo-500 focus:border-indigo-500">
                        </div>

                        <div>
                            <label class="block font-semibold text-slate-700 mb-1">Email</label>
                            <input type="email" x-model="salespersonModal.email" placeholder="salesperson@example.com" class="w-full rounded-lg border-gray-300 text-xs focus:ring-indigo-500 focus:border-indigo-500">
                        </div>

                        <div>
                            <label class="block font-semibold text-slate-700 mb-1">Status</label>
                            <select x-model="salespersonModal.status" class="w-full rounded-lg border-gray-300 text-xs focus:ring-indigo-500 focus:border-indigo-500">
                                <option value="active">Active</option>
                                <option value="inactive">Inactive</option>
                            </select>
                        </div>

                        <div>
                            <label class="block font-semibold text-slate-700 mb-1">Department</label>
                            <select x-model="salespersonModal.department_id" class="w-full rounded-lg border-gray-300 text-xs focus:ring-indigo-500 focus:border-indigo-500">
                                <option value="">— Select Department (Optional) —</option>
                                @foreach($departments as $dept)
                                    <option value="{{ $dept->id }}">{{ $dept->name }}</option>
                                @endforeach
                            </select>
                        </div>

                        <div>
                            <label class="block font-semibold text-slate-700 mb-1">Designation</label>
                            <select x-model="salespersonModal.designation_id" class="w-full rounded-lg border-gray-300 text-xs focus:ring-indigo-500 focus:border-indigo-500">
                                <option value="">— Select Designation (Optional) —</option>
                                @foreach($designations as $desig)
                                    <option value="{{ $desig->id }}">{{ $desig->name }}</option>
                                @endforeach
                            </select>
                        </div>
                    </div>

                    <div class="pt-2 text-slate-500 text-[11px] flex items-center justify-between">
                        <span>Creates employee profile &amp; assigns salesperson role.</span>
                        <a :href="salespersonCreateUrl" @click="saveDraftAndRedirectToSalesperson($event)" class="text-indigo-600 hover:text-indigo-800 font-semibold underline">
                            Full Employee Form &rarr;
                        </a>
                    </div>
                </div>

                <div class="bg-slate-50 px-5 py-3 border-t border-slate-100 flex items-center justify-end gap-2">
                    <button type="button" @click="closeSalespersonModal()" class="px-4 py-2 text-xs font-semibold text-slate-700 hover:bg-slate-200 rounded-lg transition">Cancel</button>
                    <button type="button" @click="saveNewSalesperson()" :disabled="salespersonModal.saving" class="inline-flex items-center gap-1.5 px-4 py-2 text-xs font-semibold text-white bg-indigo-600 hover:bg-indigo-700 rounded-lg shadow-sm transition disabled:opacity-50">
                        <span x-show="!salespersonModal.saving">Save Salesperson</span>
                        <span x-show="salespersonModal.saving" x-cloak>Saving...</span>
                    </button>
                </div>
            </div>
        </div>
    </div>

    {{-- Pick Batch Modal --}}
    <div x-show="batchPicker.open" x-cloak class="fixed inset-0 z-50 flex items-center justify-center bg-black/40 p-4" @keydown.escape.window="closeBatchPicker()">
        <div class="w-full max-w-2xl rounded-xl bg-white p-5 shadow-xl">
            <div class="mb-3 flex items-center justify-between">
                <h3 class="text-lg font-semibold text-slate-800">Pick Available Batch</h3>
                <button type="button" @click="closeBatchPicker()" class="text-slate-400 hover:text-slate-600 font-bold text-lg">✕</button>
            </div>
            <template x-if="batchPicker.loading">
                <div class="py-8 text-center text-slate-500 flex flex-col items-center justify-center gap-2">
                    <svg class="w-6 h-6 animate-spin text-indigo-600" fill="none" viewBox="0 0 24 24">
                        <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle>
                        <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8v8H4z"></path>
                    </svg>
                    <span>Loading available batches…</span>
                </div>
            </template>
            <template x-if="!batchPicker.loading && batchPicker.error">
                <div class="py-6 text-center text-rose-600 font-medium" x-text="batchPicker.error"></div>
            </template>
            <template x-if="!batchPicker.loading && !batchPicker.error && batchPicker.batches.length === 0">
                <div class="py-6 text-center text-slate-500">
                    <p>No active batches available for this product.</p>
                    <p class="text-xs text-slate-400 mt-1">You may enter a batch number manually in the line item.</p>
                </div>
            </template>
            <template x-if="!batchPicker.loading && !batchPicker.error && batchPicker.batches.length > 0">
                <div class="max-h-96 overflow-y-auto">
                    <table class="min-w-full divide-y divide-slate-200 text-sm">
                        <thead class="sticky top-0 bg-slate-50">
                            <tr>
                                <th class="px-3 py-2 text-left text-xs font-semibold text-slate-500">Batch No</th>
                                <th class="px-3 py-2 text-left text-xs font-semibold text-slate-500">Warehouse</th>
                                <th class="px-3 py-2 text-left text-xs font-semibold text-slate-500">Expiry</th>
                                <th class="px-3 py-2 text-right text-xs font-semibold text-slate-500">Available</th>
                                <th class="px-3 py-2 text-right text-xs font-semibold text-slate-500">Selling Price (₹)</th>
                                <th class="px-3 py-2"></th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-100">
                            <template x-for="b in batchPicker.batches" :key="b.id">
                                <tr class="hover:bg-slate-50">
                                    <td class="px-3 py-2 font-mono font-medium text-slate-800" x-text="b.batch_no || '—'"></td>
                                    <td class="px-3 py-2 text-slate-600" x-text="b.warehouse || '—'"></td>
                                    <td class="px-3 py-2 text-slate-500" x-text="b.expiry_date || '—'"></td>
                                    <td class="px-3 py-2 text-right font-mono font-semibold text-slate-800" x-text="b.available_qty"></td>
                                    <td class="px-3 py-2 text-right font-mono text-slate-700" x-text="formatCurrency(b.selling_price ?? b.unit_cost)"></td>
                                    <td class="px-3 py-2 text-right">
                                        <button type="button" @click="applyBatch(b)" class="rounded-lg bg-indigo-600 px-2.5 py-1 text-xs font-semibold text-white hover:bg-indigo-700 transition">
                                            Use
                                        </button>
                                    </td>
                                </tr>
                            </template>
                        </tbody>
                    </table>
                </div>
            </template>
        </div>
    </div>
</form>

{{-- Quick Add Customer Modal Component --}}
<x-quick-add-customer target-select="customer_id" />

{{-- Quick Add Product Modal Component --}}
<x-quick-add-product />

@push('scripts')
<script>
window.batchPicker = window.batchPicker || {
    open: false,
    loading: false,
    targetIdx: null,
    productId: null,
    selectedBatch: null,
    batches: [],
    error: null,
};

function salesInvoiceForm(products, uoms, schemes, customers, initialOrder, initialOrders, companyState, newProduct, savedDraft, targetRow, newCustomer = null, newSalesperson = null, updatedProduct = null) {
    return {
        products: products || [],
        uoms: uoms || [],
        schemes: schemes || [],
        customers: customers || [],
        companyState: companyState || '',
        companyGstin: '{{ $companyGstin }}',
        ewayThreshold: {{ $ewayThreshold }},
        newProduct: newProduct || null,
        updatedProduct: updatedProduct || null,
        newCustomer: newCustomer || null,
        newSalesperson: newSalesperson || null,
        savedDraft: savedDraft || null,
        targetRow: targetRow !== undefined ? targetRow : null,
        partyCreateUrl: @json($partyCreateUrl),
        salespersonCreateUrl: @json($salespersonCreateUrl),
        _seq: 0,
        lines: [],

        salespersonModal: {
            open: false,
            saving: false,
            error: '',
            name: '',
            employee_code: '',
            phone: '',
            email: '',
            department_id: '',
            designation_id: '',
            status: 'active',
        },

        // Header models
        priceType: '{{ old('price_type', 'exclusive') }}',
        roundOff: {{ old('round_off', 0) }},
        isManualRoundOff: {{ old('round_off') !== null ? 'true' : 'false' }},
        customerId: initialOrder ? initialOrder.customer_id : '{{ old('customer_id', $selectedCustomerId ?? '') }}',
        salespersonId: initialOrder && initialOrder.salesperson_id ? String(initialOrder.salesperson_id) : '{{ old('salesperson_id', $selectedSalespersonId ?? '') }}',

        orderId: initialOrder ? initialOrder.id : '{{ old('order_id', '') }}',
        customerOrders: initialOrders || [],
        soLoading: false,
        selectedOrderLabel: initialOrder ? (initialOrder.order_no || initialOrder.order_number || '') : '',
        linkedOrderId: initialOrder ? initialOrder.id : null,

        invoiceDate: '{{ old('invoice_date', date('Y-m-d')) }}',
        deliveryState: '{{ old('delivery_state', $initialDeliveryState ?? '') }}',
        isManualState: {{ old('delivery_state') ? 'true' : 'false' }},
        notes: '{{ old('notes', '') }}',

        // Delivery Note Details
        deliveryNoteNo: initialOrder ? (initialOrder.delivery_note_no || '') : '{{ old('delivery_note_no', '') }}',
        deliveryNoteNa: {{ old('delivery_note_na') ? 'true' : 'false' }},

        // Dispatch Details
        dispatchDocNo: initialOrder ? (initialOrder.dispatch_doc_no || '') : '{{ old('dispatch_doc_no', '') }}',
        dispatchedThrough: initialOrder ? (initialOrder.dispatched_through || initialOrder.transport_mode || '') : '{{ old('dispatched_through', old('transport_mode', '')) }}',
        destination: initialOrder ? (initialOrder.destination || '') : '{{ old('destination', '') }}',
        carrierName: initialOrder ? (initialOrder.carrier_name || '') : '{{ old('carrier_name', '') }}',
        lrRrNo: initialOrder ? (initialOrder.lr_rr_no || '') : '{{ old('lr_rr_no', '') }}',
        lrRrDate: initialOrder ? (initialOrder.lr_rr_date || '') : '{{ old('lr_rr_date', '') }}',
        motorVehicleNo: initialOrder ? (initialOrder.vehicle_no || '') : '{{ old('motor_vehicle_no', old('vehicle_no', '')) }}',
        transportMode: '{{ old('transport_mode', '1 - Road') }}',
        vehicleType: '{{ old('vehicle_type', 'R') }}',
        distanceKm: {{ old('distance_km', 0) }},
        transporterId: '{{ old('transporter_id', '') }}',
        transporterName: '{{ old('transporter_name', '') }}',
        billToPlace: initialOrder ? (initialOrder.bill_to_place || '') : '{{ old('bill_to_place', '') }}',
        shipToPlace: initialOrder ? (initialOrder.ship_to_place || '') : '{{ old('ship_to_place', '') }}',
        ewayBillRequired: '{{ old('eway_bill_required', 'auto') }}',
        ewayBillNo: '{{ old('eway_bill_no', '') }}',
        ewayBillDate: '{{ old('eway_bill_date', '') }}',
        ewaySubType: '{{ old('eway_sub_type', 'Supply') }}',
        ewayDocType: '{{ old('eway_doc_type', 'Tax Invoice') }}',
        ewaySupplyType: '{{ old('eway_supply_type', 'Outward') }}',
        ewayNa: false,
        partBNa: false,

        packingSlipEnabled: '{{ old('packing_slip_enabled', 'no') }}',
        packingSlipBoxCount: {{ (int) old('packing_slip_box_count', 1) }},
        packingSlipBoxes: [],

        get isRoadMode() {
            return !this.transportMode || this.transportMode === '1 - Road' || this.transportMode === '1' || this.transportMode === 'Road';
        },

        onTransporterChange(event) {
            const select = event.target;
            if (!this.transporterName) {
                this.transporterId = '';
                return;
            }
            const opt = select.options[select.selectedIndex];
            const tid = opt ? opt.getAttribute('data-transporter-id') : '';
            this.transporterId = tid ? tid.trim() : '';
        },

        onTransportModeChange() {
            this.partBNa = (this.transportMode === 'Not Applicable');
        },

        // Consignor Details (From)
        consignorName: '{{ old('consignor_name', $company?->name ?? '') }}',
        consignorGstin: '{{ old('consignor_gstin', $company?->gstin ?? '') }}',
        consignorState: '{{ old('consignor_state', $company?->state ?? '') }}',
        consignorAddressType: '{{ old('consignor_address_type', 'Principal Place of Business') }}',
        consignorAddressLine1: '{{ old('consignor_address_line_1', $company?->address ?? '') }}',
        consignorAddressLine2: '{{ old('consignor_address_line_2', '') }}',
        consignorPincode: '{{ old('consignor_pincode', $company?->pincode ?? '') }}',
        consignorCity: '{{ old('consignor_city', '') }}',
        consignorActualState: '{{ old('consignor_actual_state', $company?->state ?? '') }}',

        // Consignee Details (To)
        consigneeName: '{{ old('consignee_name', '') }}',
        consigneeGstin: '{{ old('consignee_gstin', '') }}',
        consigneeState: '{{ old('consignee_state', '') }}',
        consigneeAddressType: '{{ old('consignee_address_type', 'Delivery') }}',
        consigneeAddressLine1: '{{ old('consignee_address_line_1', '') }}',
        consigneeAddressLine2: '{{ old('consignee_address_line_2', '') }}',
        consigneePincode: '{{ old('consignee_pincode', '') }}',
        consigneeCity: '{{ old('consignee_city', '') }}',
        consigneeActualState: '{{ old('consignee_actual_state', '') }}',

        // Quick Add Address Modal state
        addressModal: {
            open: false,
            saving: false,
            error: '',
            label: 'Delivery Branch',
            type: 'delivery',
            contact_person: '',
            contact_phone: '',
            address_line_1: '',
            address_line_2: '',
            city: '',
            state: '',
            pincode: '',
            gstin: '',
            is_default_delivery: true,
        },

        // Order Details
        orderNo: initialOrder ? (initialOrder.order_no || initialOrder.order_number || '') : '{{ old('order_no', '') }}',
        paymentTerms: initialOrder ? (initialOrder.payment_terms || '') : '{{ old('payment_terms', '') }}',
        otherReferences: initialOrder ? (initialOrder.other_references || initialOrder.reference_no || '') : '{{ old('other_references', old('reference_no', '')) }}',
        termsOfDelivery: initialOrder ? (initialOrder.terms_of_delivery || '') : '{{ old('terms_of_delivery', '') }}',

        creditDays: {{ old('credit_days', $order?->customer?->credit_days ?? 0) }},
        dueDatePreview: '',
        dueDateFormattedYmd: '',

        partyAddresses: [],
        addressesLoading: false,
        selectedBillingId: initialOrder ? (initialOrder.billing_address_id || '') : '{{ old('billing_address_id', '') }}',
        selectedShippingId: initialOrder ? (initialOrder.shipping_address_id || '') : '{{ old('shipping_address_id', '') }}',
        billingSnapshot: initialOrder ? (initialOrder.billing_address || '') : '{{ old('billing_address', '') }}',
        shippingSnapshot: initialOrder ? (initialOrder.shipping_address || '') : '{{ old('shipping_address', '') }}',
        sameAsBilling: true,

        universalType: '{{ old('universal_discount_type', 'flat') }}',
        universalValue: {{ old('universal_discount_value', 0) }},
        selectedSchemeId: '{{ old('scheme_id', '') }}',

        batchPicker: {
            open: false,
            loading: false,
            targetIdx: null,
            productId: null,
            selectedBatch: null,
            batches: [],
            error: null,
        },

        onDeliveryNoteNaToggle() {
            if (this.deliveryNoteNa) {
                this.deliveryNoteNo = '';
            }
        },

        async init() {
            this.recalcDueDate();
            this.$watch('packingSlipEnabled', (value) => {
                if (value === 'yes') this.normalizePackingSlipBoxCount();
            });

            const urlParams = new URLSearchParams(window.location.search);
            const returnedNewProductId = (newProduct && newProduct.id ? String(newProduct.id) : '') || urlParams.get('new_product_id');
            const returnedUpdatedProductId = (this.updatedProduct && this.updatedProduct.id ? String(this.updatedProduct.id) : '') || urlParams.get('updated_product_id');
            const returnedNewCustomerId = (newCustomer && newCustomer.id ? String(newCustomer.id) : '') || urlParams.get('new_customer_id') || urlParams.get('customer_id');
            const returnedNewSalespersonId = (newSalesperson && newSalesperson.id ? String(newSalesperson.id) : '') || urlParams.get('new_salesperson_id') || urlParams.get('salesperson_id');
            const isReturnedFromProduct = Boolean(returnedNewProductId) || urlParams.get('returned_from') === 'product_create';
            const isReturnedFromProductEdit = Boolean(returnedUpdatedProductId) || urlParams.get('returned_from') === 'product_edit';
            const isReturnedFromParty = Boolean(returnedNewCustomerId) || urlParams.get('returned_from') === 'party_create';
            const isReturnedFromSalesperson = Boolean(returnedNewSalespersonId) || urlParams.get('returned_from') === 'salesperson_create';
            const hasServerOldValues = @json(old('_token') !== null);

            let draft = savedDraft || null;
            if (!draft) {
                try {
                    const raw = sessionStorage.getItem('dms_sales_invoice_draft');
                    if (raw) draft = JSON.parse(raw);
                } catch (e) {
                    draft = null;
                }
            }

            if (draft && (isReturnedFromProduct || isReturnedFromProductEdit || isReturnedFromParty || isReturnedFromSalesperson || !hasServerOldValues)) {
                if (isReturnedFromParty || returnedNewCustomerId) {
                    this.customerId = String(returnedNewCustomerId);
                } else if (draft.customerId) {
                    this.customerId = String(draft.customerId);
                }
                const custSel = document.querySelector('select[name="customer_id"]');
                if (custSel && this.customerId) {
                    custSel.value = this.customerId;
                    custSel.dispatchEvent(new Event('change', { bubbles: true }));
                }

                if (isReturnedFromSalesperson || returnedNewSalespersonId) {
                    this.salespersonId = String(returnedNewSalespersonId);
                } else if (draft.salespersonId !== undefined && draft.salespersonId !== null && draft.salespersonId !== '') {
                    this.salespersonId = String(draft.salespersonId);
                }
                const spSel = document.querySelector('select[name="salesperson_id"]');
                if (spSel && this.salespersonId) {
                    spSel.value = this.salespersonId;
                    spSel.dispatchEvent(new Event('change', { bubbles: true }));
                }
                if (draft.orderId) {
                    this.orderId = draft.orderId;
                    this.selectedOrderLabel = draft.selectedOrderLabel || '';
                    this.linkedOrderId = draft.linkedOrderId || null;
                }
                if (draft.invoiceDate) this.invoiceDate = draft.invoiceDate;
                if (draft.deliveryState) this.deliveryState = draft.deliveryState;
                if (draft.notes) this.notes = draft.notes;
                if (draft.deliveryNoteNo) this.deliveryNoteNo = draft.deliveryNoteNo;
                this.deliveryNoteNa = Boolean(draft.deliveryNoteNa);
                if (draft.dispatchDocNo) this.dispatchDocNo = draft.dispatchDocNo;
                if (draft.dispatchedThrough) this.dispatchedThrough = draft.dispatchedThrough;
                if (draft.destination) this.destination = draft.destination;
                if (draft.carrierName) this.carrierName = draft.carrierName;
                if (draft.lrRrNo) this.lrRrNo = draft.lrRrNo;
                if (draft.lrRrDate) this.lrRrDate = draft.lrRrDate;
                if (draft.motorVehicleNo) this.motorVehicleNo = draft.motorVehicleNo;
                if (draft.transportMode) this.transportMode = draft.transportMode;
                if (draft.transporterName) this.transporterName = draft.transporterName;
                if (draft.transporterId) this.transporterId = draft.transporterId;
                if (draft.vehicleType) this.vehicleType = draft.vehicleType;
                if (draft.distanceKm !== undefined) this.distanceKm = draft.distanceKm;
                if (draft.billToPlace) this.billToPlace = draft.billToPlace;
                if (draft.shipToPlace) this.shipToPlace = draft.shipToPlace;
                if (draft.orderNo) this.orderNo = draft.orderNo;
                if (draft.paymentTerms) this.paymentTerms = draft.paymentTerms;
                if (draft.otherReferences) this.otherReferences = draft.otherReferences;
                if (draft.termsOfDelivery) this.termsOfDelivery = draft.termsOfDelivery;
                if (draft.creditDays) {
                    this.creditDays = Number(draft.creditDays) || 0;
                    this.recalcDueDate();
                }
                if (draft.selectedBillingId) this.selectedBillingId = draft.selectedBillingId;
                if (draft.selectedShippingId) this.selectedShippingId = draft.selectedShippingId;
                if (draft.billingSnapshot) this.billingSnapshot = draft.billingSnapshot;
                if (draft.shippingSnapshot) this.shippingSnapshot = draft.shippingSnapshot;
                if (draft.sameAsBilling !== undefined) this.sameAsBilling = Boolean(draft.sameAsBilling);
                if (draft.universalType) this.universalType = draft.universalType;
                if (draft.universalValue !== undefined) this.universalValue = draft.universalValue;
                if (draft.selectedSchemeId) this.selectedSchemeId = draft.selectedSchemeId;
                if (draft.priceType) this.priceType = draft.priceType;

                if (Array.isArray(draft.lines) && draft.lines.length > 0) {
                    this.lines = draft.lines.map(it => {
                        const isGeneral = Boolean(it.is_general);
                        const p = isGeneral ? null : this.products.find(prod => String(prod.id) === String(it.product_id));
                        const nos = this.defaultNosUom;
                        const uomInfo = isGeneral
                            ? {
                                uom_id: it.uom_id ? String(it.uom_id) : (nos ? String(nos.id) : ''),
                                unit: it.unit || (nos ? (nos.code || nos.name || 'NOS') : 'NOS'),
                                allowed_uoms: nos ? [{ id: String(nos.id), code: nos.code || 'NOS', name: nos.name || 'Nos' }] : [],
                                allow_unit_change: false,
                            }
                            : this.resolveLineUom(it.product_id, it.uom_id, it.unit);
                        return {
                            _key: ++this._seq,
                            is_general: isGeneral,
                            description: it.description || '',
                            product_id: isGeneral ? '' : (it.product_id || ''),
                            uom_id: uomInfo.uom_id,
                            unit: uomInfo.unit,
                            allowed_uoms: uomInfo.allowed_uoms,
                            allow_unit_change: uomInfo.allow_unit_change,
                            tracking_type: isGeneral ? 'none' : (it.tracking_type || (p ? p.tracking_type : 'none')),
                            quantity: Number(it.quantity) || 1,
                            ordered_quantity: Number(it.ordered_quantity || it.quantity) || 1,
                            unit_price: Number(it.unit_price) || 0,
                            discount_type: it.discount_type || 'flat',
                            discount_value: Number(it.discount_value) || 0,
                            tax_rate: (it.tax_rate !== undefined && it.tax_rate !== null) ? Number(it.tax_rate) : (p ? Number(p.tax_rate) : 0),
                            batch_no: isGeneral ? '' : (it.batch_no || ''),
                            serial_numbers: isGeneral ? '' : (it.serial_numbers || ''),
                            batch_meta: null,
                        };
                    });
                } else {
                    this.addItem();
                }

                if (this.customerId) {
                    await this.loadCustomerAddresses(this.customerId);
                    await this.loadCustomerOrders(this.customerId, this.orderId);
                }
            } else if (initialOrder) {
                this.orderId = initialOrder.id;
                this.selectedOrderLabel = initialOrder.order_no || initialOrder.order_number || '';
                this.linkedOrderId = initialOrder.id;
                if (initialOrder.order_no && !this.orderNo) {
                    this.orderNo = initialOrder.order_no;
                }
                if (initialOrder.payment_terms && !this.paymentTerms) {
                    this.paymentTerms = initialOrder.payment_terms;
                }
                if (initialOrder.terms_of_delivery && !this.termsOfDelivery) {
                    this.termsOfDelivery = initialOrder.terms_of_delivery;
                }
                if ((initialOrder.other_references || initialOrder.reference_no) && !this.otherReferences) {
                    this.otherReferences = initialOrder.other_references || initialOrder.reference_no;
                }
                if (initialOrder.destination && !this.destination) {
                    this.destination = initialOrder.destination;
                }
                if (initialOrder.notes && !this.notes) {
                    this.notes = initialOrder.notes;
                }
                if (initialOrder.delivery_state && !this.deliveryState) {
                    this.deliveryState = initialOrder.delivery_state;
                }

                if (this.customerId) {
                    await this.loadCustomerAddresses(this.customerId);
                    if (!this.customerOrders.length) {
                        await this.loadCustomerOrders(this.customerId, this.orderId);
                    }
                }

                if (initialOrder.items && initialOrder.items.length) {
                    this.lines = initialOrder.items.map(it => {
                        const p = this.products.find(prod => String(prod.id) === String(it.product_id));
                        const uomInfo = this.resolveLineUom(it.product_id, it.uom_id, it.unit);
                        return {
                            _key: ++this._seq,
                            is_general: false,
                            description: '',
                            product_id: it.product_id,
                            uom_id: uomInfo.uom_id,
                            unit: uomInfo.unit,
                            allowed_uoms: uomInfo.allowed_uoms,
                            allow_unit_change: uomInfo.allow_unit_change,
                            tracking_type: p ? p.tracking_type : 'none',
                            quantity: Number(it.quantity) || 1,
                            ordered_quantity: Number(it.ordered_quantity || it.quantity) || 1,
                            unit_price: Number(it.unit_price) || 0,
                            discount_type: it.discount_type || 'flat',
                            discount_value: Number(it.discount_value) || 0,
                            tax_rate: p ? Number(p.tax_rate) : 0,
                            batch_no: it.batch_no || '',
                            serial_numbers: it.serial_numbers || '',
                            batch_meta: null,
                        };
                    });
                } else {
                    this.addItem();
                }
            } else {
                if (this.customerId) {
                    await this.loadCustomerAddresses(this.customerId);
                    await this.loadCustomerOrders(this.customerId, this.orderId);
                }
                this.addItem();
            }

            // Ensure new product is registered in this.products
            if (newProduct && !this.products.some(p => String(p.id) === String(newProduct.id))) {
                this.products.push(newProduct);
            }

            // Ensure updated product is updated or added in this.products, and refresh active lines
            if (this.updatedProduct && this.updatedProduct.id) {
                const uId = String(this.updatedProduct.id);
                const existingIdx = this.products.findIndex(p => String(p.id) === uId);
                if (existingIdx !== -1) {
                    this.products[existingIdx] = { ...this.products[existingIdx], ...this.updatedProduct };
                } else {
                    this.products.push(this.updatedProduct);
                }

                this.lines.forEach(row => {
                    if (String(row.product_id) === uId) {
                        row.tracking_type = this.updatedProduct.tracking_type || 'none';
                        row.tax_rate = Number(this.updatedProduct.tax_rate) || 0;
                        row.allowed_uoms = this.updatedProduct.allowed_uoms || [];
                        row.allow_unit_change = Boolean(this.updatedProduct.allow_unit_change);
                        if (!this.isSerialTracked(row)) {
                            row.serial_numbers = '';
                        }
                    }
                });
            }

            // Automatically select newly created product
            if (returnedNewProductId) {
                const targetIdx = (targetRow !== null && targetRow !== undefined && targetRow !== '') ? Number(targetRow) : (draft && draft.targetRow !== null && draft.targetRow !== undefined ? Number(draft.targetRow) : null);
                const newProdIdStr = String(returnedNewProductId);

                let placed = false;
                if (targetIdx !== null && this.lines[targetIdx] && !this.lines[targetIdx].is_general && !this.lines[targetIdx].product_id) {
                    this.lines[targetIdx].product_id = newProdIdStr;
                    this.onProductChange(targetIdx);
                    placed = true;
                }

                if (!placed) {
                    const emptyIdx = this.lines.findIndex(r => !r.is_general && !r.product_id);
                    if (emptyIdx !== -1) {
                        this.lines[emptyIdx].product_id = newProdIdStr;
                        this.onProductChange(emptyIdx);
                    } else {
                        this.addItem();
                        const lastIdx = this.lines.length - 1;
                        this.lines[lastIdx].product_id = newProdIdStr;
                        this.onProductChange(lastIdx);
                    }
                }
            }

            this.recalc();
            this.syncPackingSlipBoxes();

            // Clear sessionStorage draft
            try {
                sessionStorage.removeItem('dms_sales_invoice_draft');
            } catch (e) {}

            // Clean query parameters from URL so refreshes don't re-trigger
            if ((isReturnedFromProduct || isReturnedFromProductEdit || isReturnedFromParty || isReturnedFromSalesperson) && window.history && window.history.replaceState) {
                window.history.replaceState({}, document.title, window.location.pathname);
            }
        },

        getInvoiceDraftState(targetRowIndex = null) {
            const custEl = document.querySelector('select[name="customer_id"]');
            const custId = custEl ? custEl.value : this.customerId;

            return {
                customerId: custId || '',
                salespersonId: this.salespersonId || '',
                orderId: this.orderId || '',
                selectedOrderLabel: this.selectedOrderLabel || '',
                linkedOrderId: this.linkedOrderId || null,
                invoiceDate: this.invoiceDate || '',
                deliveryState: this.deliveryState || '',
                notes: this.notes || '',
                deliveryNoteNo: this.deliveryNoteNo || '',
                deliveryNoteNa: Boolean(this.deliveryNoteNa),
                dispatchDocNo: this.dispatchDocNo || '',
                dispatchedThrough: this.dispatchedThrough || '',
                destination: this.destination || '',
                carrierName: this.carrierName || '',
                lrRrNo: this.lrRrNo || '',
                lrRrDate: this.lrRrDate || '',
                motorVehicleNo: this.motorVehicleNo || '',
                transportMode: this.transportMode || '',
                transporterName: this.transporterName || '',
                transporterId: this.transporterId || '',
                vehicleType: this.vehicleType || '',
                distanceKm: this.distanceKm || 0,
                billToPlace: this.billToPlace || '',
                shipToPlace: this.shipToPlace || '',
                orderNo: this.orderNo || '',
                paymentTerms: this.paymentTerms || '',
                otherReferences: this.otherReferences || '',
                termsOfDelivery: this.termsOfDelivery || '',
                creditDays: this.creditDays || 0,
                selectedBillingId: this.selectedBillingId || '',
                selectedShippingId: this.selectedShippingId || '',
                billingSnapshot: this.billingSnapshot || '',
                shippingSnapshot: this.shippingSnapshot || '',
                sameAsBilling: Boolean(this.sameAsBilling),
                universalType: this.universalType || 'flat',
                universalValue: this.universalValue || 0,
                selectedSchemeId: this.selectedSchemeId || '',
                priceType: this.priceType || 'exclusive',
                roundOff: this.roundOff,
                isManualRoundOff: Boolean(this.isManualRoundOff),
                ewayBillRequired: this.ewayBillRequired || 'auto',
                ewayBillNo: this.ewayBillNo || '',
                ewayBillDate: this.ewayBillDate || '',
                ewaySubType: this.ewaySubType || 'Supply',
                ewayDocType: this.ewayDocType || 'Tax Invoice',
                ewaySupplyType: this.ewaySupplyType || 'Outward',
                consignorName: this.consignorName || '',
                consignorGstin: this.consignorGstin || '',
                consignorState: this.consignorState || '',
                consignorAddressType: this.consignorAddressType || '',
                consignorAddressLine1: this.consignorAddressLine1 || '',
                consignorAddressLine2: this.consignorAddressLine2 || '',
                consignorPincode: this.consignorPincode || '',
                consignorCity: this.consignorCity || '',
                consignorActualState: this.consignorActualState || '',
                consigneeName: this.consigneeName || '',
                consigneeGstin: this.consigneeGstin || '',
                consigneeState: this.consigneeState || '',
                consigneeAddressType: this.consigneeAddressType || '',
                consigneeAddressLine1: this.consigneeAddressLine1 || '',
                consigneeAddressLine2: this.consigneeAddressLine2 || '',
                consigneePincode: this.consigneePincode || '',
                consigneeCity: this.consigneeCity || '',
                consigneeActualState: this.consigneeActualState || '',
                lines: (this.lines || []).map(r => ({
                    is_general: Boolean(r.is_general),
                    description: r.description || '',
                    product_id: r.product_id || '',
                    uom_id: r.uom_id || '',
                    unit: r.unit || 'PCS',
                    tracking_type: r.tracking_type || 'none',
                    quantity: Number(r.quantity) || 1,
                    ordered_quantity: Number(r.ordered_quantity || r.quantity) || 1,
                    unit_price: Number(r.unit_price) || 0,
                    discount_type: r.discount_type || 'flat',
                    discount_value: Number(r.discount_value) || 0,
                    tax_rate: Number(r.tax_rate) || 0,
                    batch_no: r.batch_no || '',
                    serial_numbers: r.serial_numbers || '',
                })),
                targetRow: targetRowIndex !== null ? targetRowIndex : null,
                timestamp: Date.now()
            };
        },

        saveDraftAndRedirectToProduct(event, targetRowIndex = null) {
            if (event) {
                event.preventDefault();
            }

            const draft = this.getInvoiceDraftState(targetRowIndex);

            try {
                sessionStorage.setItem('dms_sales_invoice_draft', JSON.stringify(draft));
            } catch (e) {
                console.error('Failed to save invoice draft to sessionStorage', e);
            }

            let targetUrl = @json(route('masters.products.create', ['return_to' => 'invoices.create', 'return_url' => route('invoices.create')]));
            if (targetRowIndex !== null && targetRowIndex !== undefined) {
                targetUrl += (targetUrl.includes('?') ? '&' : '?') + 'target_row=' + encodeURIComponent(targetRowIndex);
            }

            const csrfToken = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') ||
                              document.querySelector('input[name="_token"]')?.value;

            if (csrfToken && window.fetch) {
                const controller = new AbortController();
                const timeoutId = setTimeout(() => controller.abort(), 1200);
                fetch(@json(route('invoices.draft.save')), {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json',
                        'Accept': 'application/json',
                        'X-CSRF-TOKEN': csrfToken
                    },
                    body: JSON.stringify({ draft }),
                    signal: controller.signal
                }).finally(() => {
                    clearTimeout(timeoutId);
                    window.location.href = targetUrl;
                });
            } else {
                window.location.href = targetUrl;
            }
        },

        saveDraftAndRedirectToParty(event) {
            if (event) {
                event.preventDefault();
            }

            const draft = this.getInvoiceDraftState();

            try {
                sessionStorage.setItem('dms_sales_invoice_draft', JSON.stringify(draft));
            } catch (e) {
                console.error('Failed to save invoice draft to sessionStorage', e);
            }

            const targetUrl = this.partyCreateUrl;

            const csrfToken = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') ||
                              document.querySelector('input[name="_token"]')?.value;

            if (csrfToken && window.fetch) {
                const controller = new AbortController();
                const timeoutId = setTimeout(() => controller.abort(), 1200);
                fetch(@json(route('invoices.draft.save')), {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json',
                        'Accept': 'application/json',
                        'X-CSRF-TOKEN': csrfToken
                    },
                    body: JSON.stringify({ draft }),
                    signal: controller.signal
                }).finally(() => {
                    clearTimeout(timeoutId);
                    window.location.href = targetUrl;
                });
            } else {
                window.location.href = targetUrl;
            }
        },

        saveDraftAndRedirectToSalesperson(event) {
            if (event) {
                event.preventDefault();
            }

            const draft = this.getInvoiceDraftState();

            try {
                sessionStorage.setItem('dms_sales_invoice_draft', JSON.stringify(draft));
            } catch (e) {
                console.error('Failed to save invoice draft to sessionStorage', e);
            }

            const targetUrl = this.salespersonCreateUrl;

            const csrfToken = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') ||
                              document.querySelector('input[name="_token"]')?.value;

            if (csrfToken && window.fetch) {
                const controller = new AbortController();
                const timeoutId = setTimeout(() => controller.abort(), 1200);
                fetch(@json(route('invoices.draft.save')), {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json',
                        'Accept': 'application/json',
                        'X-CSRF-TOKEN': csrfToken
                    },
                    body: JSON.stringify({ draft }),
                    signal: controller.signal
                }).finally(() => {
                    clearTimeout(timeoutId);
                    window.location.href = targetUrl;
                });
            } else {
                window.location.href = targetUrl;
            }
        },

        openSalespersonModal() {
            this.salespersonModal.open = true;
            this.salespersonModal.saving = false;
            this.salespersonModal.error = '';
            this.salespersonModal.name = '';
            this.salespersonModal.employee_code = '';
            this.salespersonModal.phone = '';
            this.salespersonModal.email = '';
            this.salespersonModal.department_id = '';
            this.salespersonModal.designation_id = '';
            this.salespersonModal.status = 'active';
        },

        closeSalespersonModal() {
            this.salespersonModal.open = false;
            this.salespersonModal.saving = false;
            this.salespersonModal.error = '';
        },

        async saveNewSalesperson() {
            if (!this.salespersonModal.name || !this.salespersonModal.name.trim()) {
                this.salespersonModal.error = 'Salesperson / Employee Name is required.';
                return;
            }

            this.salespersonModal.saving = true;
            this.salespersonModal.error = '';

            const csrfToken = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') ||
                              document.querySelector('input[name="_token"]')?.value;

            try {
                const res = await fetch(@json(route('invoices.salespersons.quick-add')), {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json',
                        'Accept': 'application/json',
                        'X-CSRF-TOKEN': csrfToken
                    },
                    body: JSON.stringify({
                        name: this.salespersonModal.name.trim(),
                        employee_code: this.salespersonModal.employee_code.trim(),
                        phone: this.salespersonModal.phone.trim(),
                        email: this.salespersonModal.email.trim(),
                        department_id: this.salespersonModal.department_id || null,
                        designation_id: this.salespersonModal.designation_id || null,
                        status: this.salespersonModal.status || 'active',
                    })
                });

                const data = await res.json();

                if (!res.ok || !data.success) {
                    this.salespersonModal.error = data.message || (data.errors ? Object.values(data.errors).flat().join(', ') : 'Failed to save salesperson.');
                    return;
                }

                const newSp = data.salesperson;
                const spIdStr = String(newSp.id);

                // Add to select options if not present
                const sel = document.querySelector('select[name="salesperson_id"]');
                if (sel) {
                    let opt = sel.querySelector(`option[value="${spIdStr}"]`);
                    if (!opt) {
                        opt = document.createElement('option');
                        opt.value = spIdStr;
                        opt.textContent = newSp.name;
                        sel.appendChild(opt);
                    }
                    opt.selected = true;
                    sel.value = spIdStr;
                    sel.dispatchEvent(new Event('change', { bubbles: true }));
                }

                // Update Alpine state
                this.salespersonId = spIdStr;

                // Close modal
                this.closeSalespersonModal();
            } catch (err) {
                console.error('Failed to create salesperson:', err);
                this.salespersonModal.error = 'Network or server error while saving salesperson.';
            } finally {
                this.salespersonModal.saving = false;
            }
        },

        productEditUrl(productId, targetRowIndex = null) {
            if (!productId) return '#';
            let url = @json(route('masters.products.edit', ['product' => '__PID__'])).replace('__PID__', encodeURIComponent(productId));
            url += (url.includes('?') ? '&' : '?') + 'return_to=invoices.create&return_url=' + encodeURIComponent(@json(route('invoices.create')));
            if (targetRowIndex !== null && targetRowIndex !== undefined) {
                url += '&target_row=' + encodeURIComponent(targetRowIndex);
            }
            return url;
        },

        saveDraftAndRedirectToEditProduct(event, productId, targetRowIndex = null) {
            if (event) {
                event.preventDefault();
            }

            const draft = this.getInvoiceDraftState(targetRowIndex);

            try {
                sessionStorage.setItem('dms_sales_invoice_draft', JSON.stringify(draft));
            } catch (e) {
                console.error('Failed to save invoice draft to sessionStorage', e);
            }

            const targetUrl = this.productEditUrl(productId, targetRowIndex);

            const csrfToken = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') ||
                              document.querySelector('input[name="_token"]')?.value;

            if (csrfToken && window.fetch) {
                const controller = new AbortController();
                const timeoutId = setTimeout(() => controller.abort(), 1200);
                fetch(@json(route('invoices.draft.save')), {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json',
                        'Accept': 'application/json',
                        'X-CSRF-TOKEN': csrfToken
                    },
                    body: JSON.stringify({ draft }),
                    signal: controller.signal
                }).finally(() => {
                    clearTimeout(timeoutId);
                    window.location.href = targetUrl;
                });
            } else {
                window.location.href = targetUrl;
            }
        },

        handleInvoiceSubmit(event) {
            for (let i = 0; i < this.lines.length; i++) {
                const row = this.lines[i];
                if (this.isSerialTracked(row)) {
                    const expectedCount = Math.round(Number(row.quantity) || 1);
                    const rawSerials = (row.serial_numbers || '')
                        .split(',')
                        .map(s => s.trim())
                        .filter(s => s.length > 0);

                    if (rawSerials.length === 0) {
                        alert(`Line #${i + 1} requires ${expectedCount} serial number(s) for the tracked product.`);
                        if (event) event.preventDefault();
                        return false;
                    }

                    if (rawSerials.length !== expectedCount) {
                        alert(`Line #${i + 1} requires exactly ${expectedCount} serial number(s), but ${rawSerials.length} provided.`);
                        if (event) event.preventDefault();
                        return false;
                    }

                    const uniqueSerials = new Set(rawSerials.map(s => s.toLowerCase()));
                    if (uniqueSerials.size !== rawSerials.length) {
                        alert(`Line #${i + 1} contains duplicate serial numbers.`);
                        if (event) event.preventDefault();
                        return false;
                    }
                }
            }
            this.clearDraftOnSubmit();
            return true;
        },

        clearDraftOnSubmit() {
            try {
                sessionStorage.removeItem('dms_sales_invoice_draft');
            } catch (e) {}
        },

        // Customer selection helpers
        clearCustomer() {
            this.customerId = '';
            const sel = document.querySelector('select[name="customer_id"]');
            if (sel && sel.value !== '') {
                sel.value = '';
                sel.dispatchEvent(new Event('change', { bubbles: true }));
            }
            this.customerOrders = [];
            this.orderId = '';
            this.selectedOrderLabel = '';
            this.partyAddresses = [];
            this.selectedBillingId = '';
            this.selectedShippingId = '';
            this.billingSnapshot = '';
            this.shippingSnapshot = '';
            this.deliveryState = '';
            this.billToPlace = '';
            this.shipToPlace = '';
        },

        async onCustomerChange(id) {
            const sel = document.querySelector('select[name="customer_id"]');
            if (sel && sel.value !== undefined) {
                this.customerId = sel.value;
                id = sel.value;
            } else if (id !== undefined) {
                this.customerId = id;
            } else {
                id = this.customerId;
            }

            const hadLinkedOrder = !!this.linkedOrderId;
            this.orderId = '';
            this.selectedOrderLabel = '';
            this.customerOrders = [];

            if (hadLinkedOrder) {
                this.lines = [];
                this.addItem();
                this.linkedOrderId = null;
                this.recalc();
            }

            if (!id) {
                this.clearCustomer();
                return;
            }

            // Customer changed: allow new customer's registered billing/shipping state to preselect
            this.isManualState = false;

            const custOpt = document.querySelector(`select[name="customer_id"] option[value="${id}"]`);
            if (custOpt) {
                if (custOpt.dataset.creditDays && (!this.creditDays || this.creditDays === 0)) {
                    const cDays = parseInt(custOpt.dataset.creditDays, 10);
                    if (cDays > 0) {
                        this.setCreditDays(cDays);
                    }
                }
                if (custOpt.dataset.state) {
                    this.deliveryState = custOpt.dataset.state;
                    this.recalc();
                }
            }

            const custData = this.customers.find(c => String(c.id) === String(id));
            if (custData) {
                if (custData.salesperson_id && !this.salespersonId) {
                    this.salespersonId = String(custData.salesperson_id);
                    const spSel = document.querySelector('select[name="salesperson_id"]');
                    if (spSel) {
                        spSel.value = this.salespersonId;
                        spSel.dispatchEvent(new Event('change', { bubbles: true }));
                    }
                }
                if (custData.state && !this.deliveryState) {
                    this.deliveryState = custData.state;
                    this.recalc();
                }
            }

            await Promise.all([
                this.loadCustomerAddresses(id),
                this.loadCustomerOrders(id)
            ]);
        },

        get selectedShippingAddress() {
            const id = this.sameAsBilling ? this.selectedBillingId : this.selectedShippingId;
            return this.partyAddresses.find(a => String(a.id) === String(id)) || null;
        },

        openAddressModal() {
            if (!this.customerId) {
                alert('Please select a customer first.');
                return;
            }
            const cust = this.customers.find(c => String(c.id) === String(this.customerId));
            this.addressModal.open = true;
            this.addressModal.saving = false;
            this.addressModal.error = '';
            this.addressModal.label = 'Delivery Branch';
            this.addressModal.type = 'delivery';
            this.addressModal.contact_person = cust?.name || '';
            this.addressModal.contact_phone = cust?.phone || '';
            this.addressModal.address_line_1 = '';
            this.addressModal.address_line_2 = '';
            this.addressModal.city = cust?.city || '';
            this.addressModal.state = cust?.state || '';
            this.addressModal.pincode = cust?.pincode || '';
            this.addressModal.gstin = cust?.gstin || '';
            this.addressModal.is_default_delivery = true;
        },

        async saveNewAddress() {
            if (!this.addressModal.address_line_1 || !this.addressModal.city || !this.addressModal.state) {
                this.addressModal.error = 'Address Line 1, City, and State are required.';
                return;
            }
            this.addressModal.saving = true;
            this.addressModal.error = '';
            try {
                const res = await fetch(`{{ url('/masters/customers') }}/${this.customerId}/addresses`, {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json',
                        'Accept': 'application/json',
                        'X-CSRF-TOKEN': '{{ csrf_token() }}'
                    },
                    body: JSON.stringify({
                        label: this.addressModal.label,
                        type: this.addressModal.type,
                        contact_person: this.addressModal.contact_person,
                        contact_phone: this.addressModal.contact_phone,
                        address_line_1: this.addressModal.address_line_1,
                        address_line_2: this.addressModal.address_line_2,
                        city: this.addressModal.city,
                        state: this.addressModal.state,
                        pincode: this.addressModal.pincode,
                        gstin: this.addressModal.gstin,
                        is_default_delivery: this.addressModal.is_default_delivery,
                    })
                });
                const data = await res.json();
                if (!res.ok || !data.success) {
                    this.addressModal.error = data.message || (data.errors ? Object.values(data.errors).flat().join(', ') : 'Failed to save address.');
                    return;
                }
                const newAddr = data.address;
                this.partyAddresses.push(newAddr);
                this.sameAsBilling = false;
                this.selectedShippingId = newAddr.id;
                this.onShippingAddressChange();
                this.addressModal.open = false;
            } catch (err) {
                console.error(err);
                this.addressModal.error = 'Network or server error while saving address.';
            } finally {
                this.addressModal.saving = false;
            }
        },

        syncConsigneeFromAddress(addr) {
            const cust = this.customers.find(c => String(c.id) === String(this.customerId));
            if (addr) {
                this.consigneeName = addr.contact_person || addr.name || cust?.name || '';
                this.consigneeGstin = addr.gstin || cust?.gstin || '';
                this.consigneeState = addr.state || cust?.state || '';
                this.consigneeAddressType = addr.label || 'Delivery';
                this.consigneeAddressLine1 = addr.address_line_1 || addr.address || cust?.address || '';
                this.consigneeAddressLine2 = addr.address_line_2 || '';
                this.consigneePincode = addr.pincode || cust?.pincode || '';
                this.consigneeCity = addr.city || cust?.city || '';
                this.consigneeActualState = addr.state || cust?.state || '';
            } else if (cust) {
                this.consigneeName = cust.name || '';
                this.consigneeGstin = cust.gstin || '';
                this.consigneeState = cust.state || '';
                this.consigneeAddressType = 'Delivery';
                this.consigneeAddressLine1 = cust.address || '';
                this.consigneeAddressLine2 = '';
                this.consigneePincode = cust.pincode || '';
                this.consigneeCity = cust.city || '';
                this.consigneeActualState = cust.state || '';
            }
        },

        onEwayNaToggle() {
            if (this.ewayNa) {
                this.ewayBillRequired = 'no';
                this.ewayBillNo = '';
                this.ewayBillDate = '';
            } else {
                this.ewayBillRequired = 'auto';
            }
        },

        onPartBNaToggle() {
            if (this.partBNa) {
                this.distanceKm = 0;
            }
        },

        async loadCustomerAddresses(id) {
            this.addressesLoading = true;
            try {
                const res = await fetch(`{{ url('/masters/customers') }}/${id}/addresses`, {
                    headers: { 'Accept': 'application/json' }
                });
                const data = await res.json();
                if (data.success) {
                    this.partyAddresses = data.addresses || [];
                    if (this.partyAddresses.length === 1) {
                        this.selectedBillingId = this.partyAddresses[0].id;
                        this.selectedShippingId = this.partyAddresses[0].id;
                    } else {
                        this.selectedBillingId = data.default_billing_id || (this.partyAddresses[0]?.id ?? '');
                        this.selectedShippingId = data.default_delivery_id || this.selectedBillingId;
                    }

                    this.onBillingAddressChange();
                    if (!this.sameAsBilling) {
                        this.onShippingAddressChange();
                    } else {
                        this.shippingSnapshot = this.billingSnapshot;
                        this.syncConsigneeFromAddress(this.selectedShippingAddress);
                    }
                }
            } catch (e) {
                console.error('Failed to load party addresses:', e);
            } finally {
                this.addressesLoading = false;
            }
        },

        onBillingAddressChange() {
            const addr = this.partyAddresses.find(a => String(a.id) === String(this.selectedBillingId));
            this.billingSnapshot = addr ? (addr.snapshot || addr.full_address) : '';
            if (addr?.city) {
                this.billToPlace = addr.city;
            }
            if (this.sameAsBilling) {
                this.selectedShippingId = this.selectedBillingId;
                this.shippingSnapshot = this.billingSnapshot;
                if (addr?.city) {
                    this.shipToPlace = addr.city;
                }
                if (addr?.state) {
                    this.deliveryState = addr.state;
                    this.recalc();
                }
                this.syncConsigneeFromAddress(addr);
            }
        },

        onShippingAddressChange() {
            const addr = this.partyAddresses.find(a => String(a.id) === String(this.selectedShippingId));
            this.shippingSnapshot = addr ? (addr.snapshot || addr.full_address) : '';
            if (addr?.city) {
                this.shipToPlace = addr.city;
            }
            if (addr?.state) {
                this.deliveryState = addr.state;
                this.recalc();
            }
            this.syncConsigneeFromAddress(addr);
        },

        onSameAsBillingToggle() {
            if (this.sameAsBilling) {
                this.selectedShippingId = this.selectedBillingId;
                this.shippingSnapshot = this.billingSnapshot;
                this.shipToPlace = this.billToPlace;
                const addr = this.partyAddresses.find(a => String(a.id) === String(this.selectedBillingId));
                if (addr?.city) {
                    this.shipToPlace = addr.city;
                }
                if (addr?.state) {
                    this.deliveryState = addr.state;
                    this.recalc();
                }
                this.syncConsigneeFromAddress(addr);
            } else {
                this.onShippingAddressChange();
            }
        },

        // Sales Orders loading & selection
        async loadCustomerOrders(custId, preselectId = null) {
            if (!custId) {
                this.customerOrders = [];
                this.orderId = '';
                this.selectedOrderLabel = '';
                return;
            }

            this.soLoading = true;
            try {
                const res = await fetch(`{{ url('/invoices/customers') }}/${custId}/sales-orders`, {
                    headers: { 'Accept': 'application/json' }
                });
                const data = await res.json();
                this.customerOrders = data.orders || [];

                if (preselectId) {
                    const found = this.customerOrders.find(o => String(o.id) === String(preselectId));
                    if (found) {
                        this.orderId = found.id;
                        this.selectedOrderLabel = found.order_no;
                    }
                } else if (this.orderId) {
                    const found = this.customerOrders.find(o => String(o.id) === String(this.orderId));
                    if (!found) {
                        this.orderId = '';
                        this.selectedOrderLabel = '';
                    }
                }
            } catch (e) {
                console.error('Failed to load customer sales orders:', e);
                this.customerOrders = [];
            } finally {
                this.soLoading = false;
            }
        },

        async onSalesOrderChange() {
            if (!this.orderId) {
                if (this.linkedOrderId) {
                    this.lines = [];
                    this.addItem();
                    this.linkedOrderId = null;
                    this.selectedOrderLabel = '';
                    this.recalc();
                }
                return;
            }

            this.soLoading = true;
            try {
                const res = await fetch(`{{ url('/invoices/sales-orders') }}/${this.orderId}/data`, {
                    headers: { 'Accept': 'application/json' }
                });
                const data = await res.json();
                if (data.order) {
                    const ord = data.order;
                    this.linkedOrderId = ord.id;
                    this.selectedOrderLabel = ord.order_no || ord.order_number;

                    if (ord.salesperson_id) {
                        this.salespersonId = String(ord.salesperson_id);
                        const spSel = document.querySelector('select[name="salesperson_id"]');
                        if (spSel) {
                            spSel.value = this.salespersonId;
                            spSel.dispatchEvent(new Event('change', { bubbles: true }));
                        }
                    }

                    if (ord.order_no) {
                        this.orderNo = ord.order_no;
                    }
                    if (ord.payment_terms && !this.paymentTerms) {
                        this.paymentTerms = ord.payment_terms;
                    }
                    if (ord.terms_of_delivery && !this.termsOfDelivery) {
                        this.termsOfDelivery = ord.terms_of_delivery;
                    }
                    if ((ord.other_references || ord.reference_no) && !this.otherReferences) {
                        this.otherReferences = ord.other_references || ord.reference_no;
                    }
                    if (ord.destination && !this.destination) {
                        this.destination = ord.destination;
                    }

                    if (ord.credit_days) {
                        this.setCreditDays(ord.credit_days);
                    }
                    if (ord.notes && !this.notes) {
                        this.notes = ord.notes;
                    }
                    if (ord.delivery_state) {
                        this.deliveryState = ord.delivery_state;
                    }
                    if (ord.bill_to_place) {
                        this.billToPlace = ord.bill_to_place;
                    }
                    if (ord.ship_to_place) {
                        this.shipToPlace = ord.ship_to_place;
                    }
                    if (ord.transport_mode) {
                        this.transportMode = ord.transport_mode;
                    }
                    if (ord.transporter_name) {
                        this.transporterName = ord.transporter_name;
                    }
                    if (ord.transporter_id) {
                        this.transporterId = ord.transporter_id;
                    }

                    if (ord.billing_address_id) {
                        this.selectedBillingId = ord.billing_address_id;
                    }
                    if (ord.shipping_address_id) {
                        this.selectedShippingId = ord.shipping_address_id;
                    }
                    if (ord.billing_address) {
                        this.billingSnapshot = ord.billing_address;
                    }
                    if (ord.shipping_address) {
                        this.shippingSnapshot = ord.shipping_address;
                    }
                    this.sameAsBilling = (!ord.shipping_address_id || ord.shipping_address_id === ord.billing_address_id);

                    if (ord.items && ord.items.length) {
                        this.lines = ord.items.map(it => {
                            const p = this.products.find(prod => String(prod.id) === String(it.product_id));
                            const uomInfo = this.resolveLineUom(it.product_id, it.uom_id, it.unit);
                            return {
                                _key: ++this._seq,
                                is_general: false,
                                description: '',
                                product_id: it.product_id,
                                uom_id: uomInfo.uom_id,
                                unit: uomInfo.unit,
                                allowed_uoms: uomInfo.allowed_uoms,
                                allow_unit_change: uomInfo.allow_unit_change,
                                tracking_type: it.tracking_type || (p ? p.tracking_type : 'none'),
                                quantity: Number(it.quantity) || 1,
                                ordered_quantity: Number(it.ordered_quantity || it.quantity) || 1,
                                unit_price: Number(it.unit_price) || 0,
                                discount_type: it.discount_type || 'flat',
                                discount_value: Number(it.discount_value) || 0,
                                tax_rate: Number(it.tax_rate ?? p?.tax_rate ?? 0),
                                batch_no: it.batch_no || '',
                                serial_numbers: it.serial_numbers || '',
                                batch_meta: null,
                            };
                        });
                    }
                    this.recalc();
                }
            } catch (e) {
                console.error('Failed to load sales order data:', e);
            } finally {
                this.soLoading = false;
            }
        },

        // Due date calculation
        setCreditDays(days) {
            this.creditDays = days;
            this.recalcDueDate();
        },

        recalcDueDate() {
            if (!this.invoiceDate) {
                this.dueDatePreview = '';
                this.dueDateFormattedYmd = '';
                return;
            }
            const date = new Date(this.invoiceDate);
            if (isNaN(date.getTime())) {
                this.dueDatePreview = '';
                this.dueDateFormattedYmd = '';
                return;
            }
            const days = parseInt(this.creditDays, 10) || 0;
            date.setDate(date.getDate() + days);

            const yyyy = date.getFullYear();
            const mm = String(date.getMonth() + 1).padStart(2, '0');
            const dd = String(date.getDate()).padStart(2, '0');

            this.dueDateFormattedYmd = `${yyyy}-${mm}-${dd}`;
            this.dueDatePreview = `${dd}-${mm}-${yyyy}`;
        },

        // Place of supply / GST determination
        isIntraState() {
            if (!this.companyState || !this.deliveryState) return true;
            return this.companyState.trim().toLowerCase() === this.deliveryState.trim().toLowerCase();
        },

        get currentCustomer() {
            return this.customers.find(c => String(c.id) === String(this.customerId)) || null;
        },

        get buyerGstin() {
            const addr = this.partyAddresses.find(a => String(a.id) === String(this.selectedBillingId));
            if (addr && addr.gstin && addr.gstin.trim() !== '') {
                return addr.gstin.trim();
            }
            const c = this.currentCustomer;
            return (c && c.gstin) ? c.gstin.trim() : '';
        },

        get isB2B() {
            const g = (this.buyerGstin || '').trim();
            return g.length === 15 && g.toUpperCase() !== 'URP';
        },

        get hasValidLineItems() {
            return Array.isArray(this.lines) && this.lines.some(l => {
                const qtyOk = (Number(l.quantity) || 0) > 0;
                if (l.is_general) {
                    return qtyOk && String(l.description || '').trim() !== '';
                }
                return qtyOk && l.product_id;
            });
        },

        defaultNosUom: @js(($defaultNosUom ?? null) ? ['id' => (string) $defaultNosUom->id, 'code' => $defaultNosUom->code, 'name' => $defaultNosUom->name] : null),

        get isEInvoiceApplicable() {
            return Boolean(this.companyGstin) && this.isB2B && this.hasValidLineItems;
        },

        get isEWayBillMandatory() {
            return (Number(this.grandTotal()) || 0) >= this.ewayThreshold;
        },

        get isEWayBillApplicable() {
            if (this.isEWayBillMandatory) return true;
            return this.ewayBillRequired === 'yes';
        },

        get packingSlipSelectableLines() {
            return (this.lines || []).map((line, idx) => {
                let label = 'Product';
                if (line.is_general) {
                    label = (line.description || '').trim() || 'General entry';
                } else {
                    const product = (this.products || []).find(p => String(p.id) === String(line.product_id));
                    label = product?.name || 'Select product';
                }
                const hasProduct = line.is_general
                    ? !!(line.description || '').trim()
                    : !!line.product_id;
                return {
                    key: line._key,
                    idx,
                    label,
                    quantity: line.quantity || 0,
                    hasProduct,
                };
            }).filter(l => l.hasProduct);
        },

        syncPackingSlipBoxes() {
            let n = Number(this.packingSlipBoxCount);
            // Allow empty/partial input while typing; clamp on blur via normalizePackingSlipBoxCount()
            if (!Number.isFinite(n) || n < 1) return;
            if (n > 50) {
                n = 50;
                this.packingSlipBoxCount = n;
            }
            const next = [];
            for (let i = 0; i < n; i++) {
                const prev = this.packingSlipBoxes[i];
                next.push({
                    selectedKeys: Array.isArray(prev?.selectedKeys) ? [...prev.selectedKeys] : [],
                });
            }
            const validKeys = new Set(this.packingSlipSelectableLines.map(l => l.key));
            next.forEach(box => {
                box.selectedKeys = box.selectedKeys.filter(k => validKeys.has(k));
            });
            this.packingSlipBoxes = next;
        },

        normalizePackingSlipBoxCount() {
            let n = Number(this.packingSlipBoxCount);
            if (!Number.isFinite(n) || n < 1) n = 1;
            if (n > 50) n = 50;
            this.packingSlipBoxCount = n;
            this.syncPackingSlipBoxes();
        },

        packingSlipLineIndex(key) {
            return (this.lines || []).findIndex(l => l._key === key);
        },

        packingSlipLockedBoxNo(boxIndex, key) {
            const idx = (this.packingSlipBoxes || []).findIndex((box, i) =>
                i !== boxIndex && Array.isArray(box.selectedKeys) && box.selectedKeys.includes(key)
            );
            return idx >= 0 ? idx + 1 : null;
        },

        isPackingLineLocked(boxIndex, key) {
            return this.packingSlipLockedBoxNo(boxIndex, key) !== null;
        },

        togglePackingSlipLine(boxIndex, key) {
            if (this.isPackingLineLocked(boxIndex, key)) return;
            const box = this.packingSlipBoxes[boxIndex];
            if (!box) return;
            if (!Array.isArray(box.selectedKeys)) box.selectedKeys = [];
            const pos = box.selectedKeys.indexOf(key);
            if (pos >= 0) box.selectedKeys.splice(pos, 1);
            else box.selectedKeys.push(key);
        },

        get isComplianceSectionApplicable() {
            return this.isEInvoiceApplicable || this.isEWayBillApplicable;
        },

        // Items and lines management
        resolveLineUom(productId, requestedUomId = null, fallbackUnit = null) {
            const p = this.products.find(prod => String(prod.id) === String(productId));
            if (!p) {
                return {
                    uom_id: requestedUomId ? String(requestedUomId) : '',
                    unit: fallbackUnit || '—',
                    allowed_uoms: [],
                    allow_unit_change: false,
                };
            }

            const allowedUoms = (p.allowed_uoms && p.allowed_uoms.length)
                ? p.allowed_uoms
                : [{
                    id: String(p.base_uom_id || ''),
                    code: p.unit || p.base_uom_code || 'PCS',
                    name: p.unit || p.base_uom_code || 'PCS',
                    is_base: true
                }];

            const allowUnitChange = Boolean(p.allow_unit_change ?? (allowedUoms.length > 1));

            // Check if requestedUomId matches any allowed UOM
            let matched = requestedUomId ? allowedUoms.find(u => String(u.id) === String(requestedUomId)) : null;

            // If not found, default to the base UOM configured for this product
            if (!matched) {
                matched = allowedUoms.find(u => u.is_base) || allowedUoms[0];
            }

            return {
                uom_id: matched ? String(matched.id) : (p.base_uom_id ? String(p.base_uom_id) : ''),
                unit: matched ? (matched.code || matched.name) : (p.unit || 'PCS'),
                allowed_uoms: allowedUoms,
                allow_unit_change: allowUnitChange,
            };
        },

        createBlankItem(overrides = {}) {
            return Object.assign({
                _key: ++this._seq,
                is_general: false,
                description: '',
                product_id: '',
                uom_id: '',
                unit: '—',
                allowed_uoms: [],
                allow_unit_change: false,
                tracking_type: 'none',
                quantity: 1,
                ordered_quantity: null,
                unit_price: 0,
                discount_type: 'percent',
                discount_value: 0,
                tax_rate: 0,
                batch_no: '',
                serial_numbers: '',
                batch_meta: null,
            }, overrides);
        },

        addItem() {
            this.lines.push(this.createBlankItem());
            this.recalc();
            this.syncPackingSlipBoxes();
        },

        addGeneralEntry() {
            const nos = this.defaultNosUom;
            this.lines.push(this.createBlankItem({
                is_general: true,
                description: '',
                product_id: '',
                uom_id: nos ? String(nos.id) : '',
                unit: nos ? (nos.code || nos.name || 'NOS') : 'NOS',
                allowed_uoms: nos ? [{ id: String(nos.id), code: nos.code || 'NOS', name: nos.name || 'Nos' }] : [],
                allow_unit_change: false,
            }));
            this.recalc();
            this.syncPackingSlipBoxes();
        },

        removeItem(index) {
            if (this.lines.length > 1) {
                this.lines.splice(index, 1);
                this.recalc();
                this.syncPackingSlipBoxes();
            }
        },

        isSerialTracked(row) {
            if (!row || !row.tracking_type) return false;
            const tt = String(row.tracking_type).toLowerCase();
            return tt === 'serial' || tt.includes('serial');
        },

        onProductChange(index) {
            const row = this.lines[index];
            if (!row) return;
            const prodId = row.product_id;
            if (!prodId) {
                row.uom_id = '';
                row.unit = '—';
                row.allowed_uoms = [];
                row.allow_unit_change = false;
                this.recalc();
                return;
            }

            const p = this.products.find(item => String(item.id) === String(prodId));
            if (p) {
                const uomInfo = this.resolveLineUom(p.id, null, p.unit);
                row.uom_id = uomInfo.uom_id;
                row.unit = uomInfo.unit;
                row.allowed_uoms = uomInfo.allowed_uoms;
                row.allow_unit_change = uomInfo.allow_unit_change;

                row.tracking_type = p.tracking_type || 'none';
                row.unit_price = Number(p.selling_price) || 0;
                row.discount_type = p.selling_discount_type || 'percent';
                row.discount_value = Number(p.selling_discount_value) || 0;
                row.tax_rate = Number(p.tax_rate) || 0;
            }
            this.recalc();
        },

        onUomChange(index) {
            const row = this.lines[index];
            if (!row) return;
            const selected = (row.allowed_uoms || []).find(u => String(u.id) === String(row.uom_id));
            if (selected) {
                row.unit = selected.code || selected.name;
            }
            this.recalc();
        },

        onProductAdded(p) {
            const allowedUoms = (p.allowed_uoms && p.allowed_uoms.length)
                ? p.allowed_uoms
                : [{
                    id: String(p.base_uom_id || ''),
                    code: p.base_uom_code || p.base_uom_name || p.unit || 'PCS',
                    name: p.base_uom_name || p.unit || 'PCS',
                    is_base: true
                }];

            this.products.push({
                id: p.id,
                name: p.name,
                brand_id: p.brand_id,
                base_uom_id: p.base_uom_id ? String(p.base_uom_id) : '',
                base_uom_code: p.base_uom_code || p.base_uom_name || p.unit || 'PCS',
                unit: p.base_uom_code || p.base_uom_name || p.unit || 'PCS',
                allowed_uoms: allowedUoms,
                allow_unit_change: Boolean(p.allow_unit_change ?? (allowedUoms.length > 1)),
                selling_price: Number(p.selling_price) || 0,
                tax_rate: Number(p.tax_rate) || 0,
                tracking_type: p.tracking_type || 'none',
                selling_discount_type: 'percent',
                selling_discount_value: 0,
            });
            const empty = this.lines.find(r => !r.is_general && !r.product_id) || this.lines[this.lines.length - 1];
            if (empty && !empty.is_general) {
                empty.product_id = p.id;
                this.onProductChange(this.lines.indexOf(empty));
            } else {
                this.addItem();
                const lastIdx = this.lines.length - 1;
                this.lines[lastIdx].product_id = p.id;
                this.onProductChange(lastIdx);
            }
        },

        onCustomerAdded(c) {
            const phone = c.phone ? String(c.phone).trim() : '';
            const newCust = {
                id: c.id,
                name: c.name,
                phone: phone,
                label: c.name + (phone ? ' - ' + phone : ''),
                credit_days: Number(c.credit_days) || 0,
                state: c.state || '',
                gstin: c.gstin || '',
            };
            this.customers.push(newCust);
            this.customerId = String(c.id);

            const sel = document.querySelector('select[name="customer_id"]');
            if (sel) {
                let opt = sel.querySelector(`option[value="${c.id}"]`);
                if (!opt) {
                    opt = document.createElement('option');
                    opt.value = c.id;
                    opt.textContent = c.name + (phone ? ' — ' + phone : '');
                    opt.dataset.creditDays = c.credit_days || 0;
                    opt.dataset.state = c.state || '';
                    if (phone) {
                        opt.dataset.code = phone;
                        opt.dataset.subtext = phone;
                    }
                    sel.appendChild(opt);
                }
                sel.value = c.id;
                sel.dispatchEvent(new Event('change', { bubbles: true }));
            }
            this.onCustomerChange(this.customerId);
        },

        // Batch Picker Modal Handlers
        async openBatchPicker(idx) {
            const row = this.lines[idx];
            if (!row || !row.product_id) return;
            this.batchPicker.open = true;
            this.batchPicker.loading = true;
            this.batchPicker.error = null;
            this.batchPicker.targetIdx = idx;
            this.batchPicker.productId = row.product_id;
            this.batchPicker.selectedBatch = null;
            this.batchPicker.batches = [];

            if (window.batchPicker) {
                window.batchPicker.open = true;
                window.batchPicker.loading = true;
                window.batchPicker.error = null;
                window.batchPicker.targetIdx = idx;
                window.batchPicker.productId = row.product_id;
                window.batchPicker.batches = [];
            }

            try {
                const params = new URLSearchParams();
                if (row.uom_id) params.set('uom_id', row.uom_id);
                const res = await fetch(`{{ url('/inventory/batches') }}/${row.product_id}?${params.toString()}`, {
                    headers: { 'Accept': 'application/json' }
                });
                if (!res.ok) {
                    throw new Error(`HTTP error ${res.status}`);
                }
                const data = await res.json();
                const fetchedBatches = Array.isArray(data.batches) ? data.batches : [];
                this.batchPicker.batches = fetchedBatches;
                if (window.batchPicker) {
                    window.batchPicker.batches = fetchedBatches;
                }
            } catch (e) {
                console.error('Batch fetch error:', e);
                this.batchPicker.batches = [];
                this.batchPicker.error = 'Unable to load batches. Please try again.';
                if (window.batchPicker) {
                    window.batchPicker.batches = [];
                    window.batchPicker.error = this.batchPicker.error;
                }
            } finally {
                this.batchPicker.loading = false;
                if (window.batchPicker) {
                    window.batchPicker.loading = false;
                }
            }
        },

        closeBatchPicker() {
            this.batchPicker.open = false;
            this.batchPicker.loading = false;
            this.batchPicker.targetIdx = null;
            this.batchPicker.selectedBatch = null;
            this.batchPicker.error = null;
            if (window.batchPicker) {
                window.batchPicker.open = false;
                window.batchPicker.loading = false;
                window.batchPicker.targetIdx = null;
                window.batchPicker.selectedBatch = null;
                window.batchPicker.error = null;
            }
        },

        applyBatch(b) {
            if (!b || this.batchPicker.targetIdx === null) return;
            const row = this.lines[this.batchPicker.targetIdx];
            if (!row) return;
            row.batch_no = b.batch_no || '';
            row.batch_meta = b;
            this.batchPicker.selectedBatch = b;
            if (b.uom_id) row.uom_id = b.uom_id;
            const price = b.selling_price ?? b.unit_cost;
            if (price !== null && price !== undefined && price !== '') {
                row.unit_price = Number(price);
            }
            if (b.available_qty && Number(row.quantity) > Number(b.available_qty)) {
                row.quantity = Number(b.available_qty);
            }
            this.closeBatchPicker();
            this.recalc();
        },

        // Mathematical calculations
        lineGross(row) {
            const qty = Number(row.quantity) || 0;
            const entered = Number(row.unit_price) || 0;
            return Math.max(0, qty * entered);
        },

        lineDiscount(row) {
            const g = this.lineGross(row);
            const v = Number(row.discount_value) || 0;
            if (v <= 0) return 0;
            return row.discount_type === 'flat' ? Math.min(g, v * Math.max(Number(row.quantity) || 1, 1)) : (g * v / 100);
        },

        lineTaxable(row) {
            const g = this.lineGross(row);
            const d = this.lineDiscount(row);
            const net = Math.max(0, g - d);
            const rate = Number(row.tax_rate) || 0;

            if (this.priceType === 'inclusive') {
                return rate > 0 ? (net * 100 / (100 + rate)) : net;
            }
            return net;
        },

        lineTax(row) {
            const taxable = this.lineTaxable(row);
            const rate = Number(row.tax_rate) || 0;
            return (taxable * rate) / 100;
        },

        lineTotal(row) {
            if (this.priceType === 'inclusive') {
                // If tax-inclusive, total after discount is gross - discount (tax is inside)
                return Math.max(0, this.lineGross(row) - this.lineDiscount(row));
            }
            return this.lineTaxable(row) + this.lineTax(row);
        },

        subTotal() {
            // Gross amount before taxes and discounts
            return this.lines.reduce((sum, r) => sum + this.lineGross(r), 0);
        },

        netTaxableSubtotal() {
            return this.lines.reduce((sum, r) => sum + this.lineTaxable(r), 0);
        },

        itemDiscountTotal() {
            return this.lines.reduce((sum, r) => sum + this.lineDiscount(r), 0);
        },

        universalDiscountAmount() {
            const sub = this.netTaxableSubtotal();
            const v = Number(this.universalValue) || 0;
            if (v <= 0) return 0;
            return this.universalType === 'flat' ? Math.min(sub, v) : (sub * v / 100);
        },

        totalTaxAmount() {
            const netSub = this.netTaxableSubtotal();
            const uDisc = this.universalDiscountAmount();
            if (uDisc <= 0 || netSub <= 0) {
                return this.lines.reduce((sum, r) => sum + this.lineTax(r), 0);
            }
            // Pro-rate tax reduction when universal discount is applied
            const factor = Math.max(0, (netSub - uDisc) / netSub);
            return this.lines.reduce((sum, r) => sum + (this.lineTax(r) * factor), 0);
        },

        cgstTotal() {
            if (!this.isIntraState()) return 0;
            return this.totalTaxAmount() / 2;
        },

        sgstTotal() {
            if (!this.isIntraState()) return 0;
            return this.totalTaxAmount() / 2;
        },

        igstTotal() {
            if (this.isIntraState()) return 0;
            return this.totalTaxAmount();
        },

        totalBeforeRoundOff() {
            const netTaxable = Math.max(0, this.netTaxableSubtotal() - this.universalDiscountAmount());
            return netTaxable + this.totalTaxAmount();
        },

        autoRoundOff() {
            this.isManualRoundOff = false;
            const total = this.totalBeforeRoundOff();
            this.roundOff = Math.round((Math.round(total) - total) * 100) / 100;
        },

        grandTotal() {
            const total = this.totalBeforeRoundOff();
            const r = Number(this.roundOff) || 0;
            return Math.max(0, Math.round((total + r) * 100) / 100);
        },

        recalc() {
            if (!this.isManualRoundOff) {
                const total = this.totalBeforeRoundOff();
                this.roundOff = Math.round((Math.round(total) - total) * 100) / 100;
            }
            if (this.isEWayBillMandatory && this.ewayBillRequired === 'no') {
                this.ewayBillRequired = 'auto';
                this.ewayNa = false;
            }
        },

        setPriceType(type) {
            if (this.priceType === type) return;
            this.priceType = type;
            this.recalc();
        },

        formatCurrency(n) {
            return '₹' + Number(n || 0).toLocaleString('en-IN', {
                minimumFractionDigits: 2,
                maximumFractionDigits: 2
            });
        },

        // Commercial Scheme Helpers (preserved)
        eligibleSchemes() {
            const date = this.invoiceDate;
            const validLines = this.lines.filter(l => !l.is_general && l.product_id && (Number(l.quantity) || 0) > 0);

            return this.schemes.filter(s => {
                if (s.starts_on && date < s.starts_on) return false;
                if (s.ends_on && date > s.ends_on) return false;
                if (validLines.length === 0) return true;

                if (s.product_ids && s.product_ids.length > 0) {
                    return validLines.some(l => s.product_ids.includes(Number(l.product_id)));
                }

                if (s.brand_id) {
                    return validLines.some(l => {
                        const p = this.products.find(x => String(x.id) === String(l.product_id));
                        return p && Number(p.brand_id) === Number(s.brand_id);
                    });
                }

                return true;
            });
        },

        currentSchemeDetails() {
            if (!this.selectedSchemeId) return null;
            const s = this.schemes.find(x => String(x.id) === String(this.selectedSchemeId));
            if (!s) return null;

            const validLines = this.lines.filter(l => !l.is_general && l.product_id && (Number(l.quantity) || 0) > 0);
            let qualifying = [];

            if (s.product_ids && s.product_ids.length > 0) {
                qualifying = validLines.filter(l => s.product_ids.includes(Number(l.product_id)));
            } else if (s.brand_id) {
                qualifying = validLines.filter(l => {
                    const p = this.products.find(x => String(x.id) === String(l.product_id));
                    return p && Number(p.brand_id) === Number(s.brand_id);
                });
            } else {
                qualifying = validLines;
            }

            let qualified = 0;
            if (s.basis === 'quantity') {
                qualified = qualifying.reduce((sum, l) => sum + (Number(l.quantity) || 0), 0);
            } else {
                qualified = qualifying.reduce((sum, l) => sum + this.lineTotal(l), 0);
            }

            const sortedSlabs = (s.slabs || []).slice().sort((a, b) => Number(b.from_value) - Number(a.from_value));
            const matchedSlab = sortedSlabs.find(sl => {
                const from = Number(sl.from_value) || 0;
                const to = (sl.to_value !== null && sl.to_value !== '') ? Number(sl.to_value) : null;
                return qualified >= from && (to === null || qualified <= to);
            });

            let benefit = 0;
            if (matchedSlab) {
                if (Number(matchedSlab.benefit_amount) > 0) {
                    benefit = Number(matchedSlab.benefit_amount);
                } else {
                    benefit = qualified * (Number(matchedSlab.benefit_percent) || 0) / 100;
                }
            }

            const minSlab = sortedSlabs.length > 0 ? Math.min(...sortedSlabs.map(x => Number(x.from_value))) : 0;

            return {
                scheme: s,
                qualifyingCount: qualifying.length,
                qualified: Math.round(qualified * 100) / 100,
                slab: matchedSlab,
                benefit: Math.round(benefit * 100) / 100,
                minSlab: minSlab,
            };
        },

        selectedSchemeBenefit() {
            const det = this.currentSchemeDetails();
            return det ? det.benefit : 0;
        },
    };
}

window.salesInvoiceForm = salesInvoiceForm;

function registerSalesInvoiceAlpine() {
    if (typeof window.Alpine !== 'undefined' && typeof Alpine.data === 'function') {
        Alpine.data('salesInvoiceForm', salesInvoiceForm);
        Alpine.data('batchPicker', () => window.batchPicker);
    }
}

if (typeof window.Alpine !== 'undefined') {
    registerSalesInvoiceAlpine();
} else {
    document.addEventListener('alpine:init', registerSalesInvoiceAlpine);
}
</script>
@endpush
@endsection
