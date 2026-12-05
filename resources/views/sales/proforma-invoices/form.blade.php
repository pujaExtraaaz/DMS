@extends('layouts.dms')
@section('title', isset($proforma) ? 'Edit Proforma Invoice: ' . $proforma->proforma_no : 'New Proforma Invoice')
@section('content')
@php
    $isEdit = isset($proforma);
    $companyState = $company?->state ?? '';

    $customersMap = $customers->mapWithKeys(fn ($c) => [
        (string) $c->id => [
            'id' => $c->id,
            'name' => $c->name,
            'code' => $c->code,
            'gstin' => $c->gstin ?? '',
            'pan' => $c->pan ?? '',
            'state' => $c->state ?? '',
            'address' => $c->address ?? '',
            'shipping_address' => $c->shipping_address ?? ($c->address ?? ''),
            'payment_terms' => $c->payment_terms ?? '',
            'credit_days' => $c->credit_days ?? 0,
            'salesperson_id' => $c->salesperson_id ? (string) $c->salesperson_id : '',
        ],
    ]);

    $productsMap = $products->mapWithKeys(fn ($p) => [
        (string) $p->id => [
            'id' => $p->id,
            'name' => $p->name,
            'sku' => $p->sku ?? '',
            'hsn_code' => $p->hsn_code ?? '',
            'uom_id' => $p->base_uom_id ? (string) $p->base_uom_id : '',
            'selling_price' => (float) ($p->selling_price ?? 0),
            'tax_rate' => (float) ($p->tax_rate ?? 0),
            'discount_type' => $p->selling_discount_type ?? 'percent',
            'discount_value' => (float) ($p->selling_discount_value ?? 0),
            'image_url' => $p->image_url ?? '',
        ],
    ]);

    $initialItems = old('items');
    if ($initialItems === null) {
        if ($isEdit && $proforma->items->isNotEmpty()) {
            $initialItems = $proforma->items->map(fn ($it) => [
                'product_id' => $it->product_id ? (string) $it->product_id : '',
                'is_general' => (bool) $it->is_general,
                'description' => $it->description ?? ($it->product?->name ?? ''),
                'hsn_code' => $it->hsn_code ?? '',
                'batch_no' => $it->batch_no ?? '',
                'uom_id' => $it->uom_id ? (string) $it->uom_id : '',
                'quantity' => (float) $it->quantity,
                'unit_price' => (float) $it->entered_unit_price,
                'discount_type' => $it->discount_type ?? 'percent',
                'discount_value' => (float) $it->discount_value,
                'tax_rate' => (float) $it->tax_rate,
            ])->values()->all();
        } else {
            $initialItems = [[
                'product_id' => '',
                'is_general' => false,
                'description' => '',
                'hsn_code' => '',
                'batch_no' => '',
                'uom_id' => '',
                'quantity' => 1,
                'unit_price' => 0,
                'discount_type' => 'percent',
                'discount_value' => 0,
                'tax_rate' => 0,
            ]];
        }
    }
@endphp

<x-ui.page-header :title="$isEdit ? 'Edit Proforma Invoice: ' . $proforma->proforma_no : 'New Proforma Invoice'">
    <x-slot name="actions">
        <x-ui.button variant="secondary" :href="$isEdit ? route('proforma-invoices.show', $proforma) : route('proforma-invoices.index')">Back</x-ui.button>
    </x-slot>
</x-ui.page-header>

@if($errors->any())
    <div class="mb-4 rounded-xl border border-rose-200 bg-rose-50 p-4 text-xs text-rose-700">
        <p class="font-semibold text-rose-900 mb-1">Please fix the following errors:</p>
        <ul class="list-disc list-inside space-y-0.5">
            @foreach($errors->all() as $err)
                <li>{{ $err }}</li>
            @endforeach
        </ul>
    </div>
@endif

<form method="POST"
      action="{{ $isEdit ? route('proforma-invoices.update', $proforma) : route('proforma-invoices.store') }}"
      class="space-y-5"
      x-data="proformaForm({
          companyState: @js($companyState),
          customersMap: @js($customersMap),
          productsMap: @js($productsMap),
          initialCustomerId: @js((string) old('customer_id', $isEdit ? $proforma->customer_id : '')),
          initialTaxType: @js((string) old('tax_type', $isEdit ? $proforma->tax_type : 'intra')),
          initialPriceType: @js((string) old('price_type', $isEdit ? $proforma->price_type : 'exclusive')),
          initialPlaceOfSupply: @js((string) old('place_of_supply_state', $isEdit ? $proforma->place_of_supply_state : '')),
          initialGstin: @js((string) old('customer_gstin', $isEdit ? $proforma->customer_gstin : '')),
          initialPan: @js((string) old('customer_pan', $isEdit ? $proforma->customer_pan : '')),
          initialBillingAddress: @js((string) old('billing_address', $isEdit ? $proforma->billing_address : '')),
          initialShippingAddress: @js((string) old('shipping_address', $isEdit ? $proforma->shipping_address : '')),
          initialItems: @js($initialItems),
          initialUniversalDiscountType: @js((string) old('universal_discount_type', $isEdit ? ($proforma->universal_discount_type ?? 'percent') : 'percent')),
          initialUniversalDiscountValue: {{ (float) old('universal_discount_value', $isEdit ? ($proforma->universal_discount_value ?? 0) : 0) }},
          initialManualRoundOff: @js(old('round_off', $isEdit ? (string) $proforma->round_off : ''))
      })">
    @csrf
    @if($isEdit) @method('PUT') @endif

    <x-ui.card>
        <div class="grid grid-cols-1 md:grid-cols-4 gap-4">
            <div>
                <label class="block text-sm font-medium text-slate-700 mb-1">Proforma Invoice No</label>
                <input type="text"
                       value="{{ $isEdit ? $proforma->proforma_no : 'Auto-generated (PI series)' }}"
                       readonly
                       class="block w-full rounded-lg border-gray-300 bg-slate-50 text-slate-600 text-sm font-mono" />
            </div>

            <x-ui.input name="invoice_date" label="Invoice Date" type="date" :value="old('invoice_date', $isEdit ? $proforma->invoice_date?->format('Y-m-d') : now()->toDateString())" required />
            <x-ui.input name="valid_until" label="Valid Until" type="date" :value="old('valid_until', $isEdit ? $proforma->valid_until?->format('Y-m-d') : '')" />

            <div>
                <label for="status" class="block text-sm font-medium text-slate-700 mb-1">Status</label>
                <select id="status" name="status" class="block w-full rounded-lg border-gray-300 text-sm">
                    <option value="draft" @selected(old('status', $isEdit ? $proforma->status : 'draft') === 'draft')>Draft</option>
                    <option value="issued" @selected(old('status', $isEdit ? $proforma->status : 'draft') === 'issued')>Issued</option>
                </select>
            </div>

            <div class="md:col-span-2">
                <label for="customer_id" class="block text-sm font-medium text-slate-700 mb-1">Customer / Party Name <span class="text-red-500">*</span></label>
                <select id="customer_id" name="customer_id" x-model="customerId" @change="onCustomerChange()" required class="block w-full rounded-lg border-gray-300 text-sm">
                    <option value="">Select Customer</option>
                    @foreach($customers as $c)
                        <option value="{{ $c->id }}">{{ $c->name }} @if($c->code)({{ $c->code }})@endif</option>
                    @endforeach
                </select>
            </div>

            <div>
                <label for="place_of_supply_state" class="block text-sm font-medium text-slate-700 mb-1">Place of Supply / State</label>
                <input id="place_of_supply_state" type="text" name="place_of_supply_state" x-model="placeOfSupply" @input="syncTaxTypeFromState()" class="block w-full rounded-lg border-gray-300 text-sm" placeholder="e.g. Maharashtra" />
            </div>

            <div>
                <label for="tax_type" class="block text-sm font-medium text-slate-700 mb-1">Tax Type</label>
                <select id="tax_type" name="tax_type" x-model="taxType" class="block w-full rounded-lg border-gray-300 text-sm">
                    <option value="intra">Intra-State (CGST + SGST)</option>
                    <option value="inter">Inter-State (IGST)</option>
                </select>
            </div>

            <div>
                <label for="customer_gstin" class="block text-sm font-medium text-slate-700 mb-1">Customer GSTIN</label>
                <input id="customer_gstin" type="text" name="customer_gstin" x-model="customerGstin" class="block w-full rounded-lg border-gray-300 text-sm font-mono uppercase" />
            </div>

            <div>
                <label for="customer_pan" class="block text-sm font-medium text-slate-700 mb-1">Customer PAN</label>
                <input id="customer_pan" type="text" name="customer_pan" x-model="customerPan" class="block w-full rounded-lg border-gray-300 text-sm font-mono uppercase" />
            </div>

            <div>
                <label for="price_type" class="block text-sm font-medium text-slate-700 mb-1">Rate Mode</label>
                <select id="price_type" name="price_type" x-model="priceType" class="block w-full rounded-lg border-gray-300 text-sm">
                    <option value="exclusive">Tax Exclusive</option>
                    <option value="inclusive">Tax Inclusive</option>
                </select>
            </div>

            <x-ui.input name="reference_no" label="Reference No" :value="old('reference_no', $isEdit ? $proforma->reference_no : '')" />

            <div class="md:col-span-2">
                <label for="billing_address" class="block text-sm font-medium text-slate-700 mb-1">Billing Address</label>
                <textarea id="billing_address" name="billing_address" x-model="billingAddress" rows="2" class="block w-full rounded-lg border-gray-300 text-sm"></textarea>
            </div>

            <div class="md:col-span-2">
                <label for="shipping_address" class="block text-sm font-medium text-slate-700 mb-1">Shipping / Delivery Address</label>
                <textarea id="shipping_address" name="shipping_address" x-model="shippingAddress" rows="2" class="block w-full rounded-lg border-gray-300 text-sm"></textarea>
            </div>
        </div>
    </x-ui.card>

    <x-ui.card>
        <div class="flex items-center justify-between mb-3">
            <h3 class="text-sm font-semibold text-slate-900">Products / Services</h3>
            <button type="button" @click="addLine()" class="inline-flex items-center rounded-lg bg-indigo-50 px-3 py-1.5 text-xs font-semibold text-indigo-700 hover:bg-indigo-100">
                + Add Line
            </button>
        </div>

        <div class="overflow-x-auto">
            <table class="min-w-full text-xs divide-y divide-slate-200">
                <thead class="bg-slate-50">
                    <tr>
                        <th class="px-2 py-2 text-center font-semibold text-slate-600 w-14">Img</th>
                        <th class="px-2 py-2 text-left font-semibold text-slate-600 min-w-[200px]">Product / Description</th>
                        <th class="px-2 py-2 text-left font-semibold text-slate-600 w-24">HSN/SAC</th>
                        <th class="px-2 py-2 text-left font-semibold text-slate-600 w-24">Batch No</th>
                        <th class="px-2 py-2 text-right font-semibold text-slate-600 w-20">Qty</th>
                        <th class="px-2 py-2 text-left font-semibold text-slate-600 w-24">UOM</th>
                        <th class="px-2 py-2 text-right font-semibold text-slate-600 w-24">Rate</th>
                        <th class="px-2 py-2 text-right font-semibold text-slate-600 min-w-[140px]">Discount</th>
                        <th class="px-2 py-2 text-right font-semibold text-slate-600 w-20">GST %</th>
                        <th class="px-2 py-2 text-right font-semibold text-slate-600 w-24">Line Total</th>
                        <th class="px-2 py-2 text-center font-semibold text-slate-600 w-10"></th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    <template x-for="(line, index) in items" :key="index">
                        <tr>
                            <td class="px-2 py-2 align-middle text-center">
                                <x-ui.product-image-cell size="sm" src-expr="getProductImage(line.product_id)" title-expr="line.description || 'Product image'" />
                            </td>
                            <td class="px-2 py-2 align-top">
                                <div class="space-y-1 min-w-0">
                                    <select :name="`items[${index}][product_id]`" x-model="line.product_id" @change="onProductChange(index)" class="block w-full rounded border-gray-300 text-xs">
                                        <option value="">-- Custom / Service Item --</option>
                                        @foreach($products as $p)
                                            <option value="{{ $p->id }}">{{ $p->name }} @if($p->sku)({{ $p->sku }})@endif</option>
                                        @endforeach
                                    </select>
                                    <input type="hidden" :name="`items[${index}][is_general]`" :value="line.product_id ? 0 : 1" />
                                    <input type="text" :name="`items[${index}][description]`" x-model="line.description" placeholder="Item / Service Description" class="block w-full rounded border-gray-300 text-xs" />
                                </div>
                            </td>
                            <td class="px-2 py-2 align-top">
                                <input type="text" :name="`items[${index}][hsn_code]`" x-model="line.hsn_code" placeholder="HSN/SAC" class="block w-full rounded border-gray-300 text-xs font-mono" />
                            </td>
                            <td class="px-2 py-2 align-top">
                                <input type="text" :name="`items[${index}][batch_no]`" x-model="line.batch_no" placeholder="Batch" class="block w-full rounded border-gray-300 text-xs font-mono" />
                            </td>
                            <td class="px-2 py-2 align-top">
                                <input type="number" step="0.0001" min="0.0001" :name="`items[${index}][quantity]`" x-model="line.quantity" required onwheel="this.blur()" class="block w-full rounded border-gray-300 text-xs text-right" />
                            </td>
                            <td class="px-2 py-2 align-top">
                                <select :name="`items[${index}][uom_id]`" x-model="line.uom_id" class="block w-full rounded border-gray-300 text-xs" data-no-search>
                                    <option value="">—</option>
                                    @foreach($uoms as $u)
                                        <option value="{{ $u->id }}">{{ $u->code ?? $u->name }}</option>
                                    @endforeach
                                </select>
                            </td>
                            <td class="px-2 py-2 align-top">
                                <input type="number" step="0.01" min="0" :name="`items[${index}][unit_price]`" x-model="line.unit_price" required onwheel="this.blur()" class="block w-full rounded border-gray-300 text-xs text-right" />
                            </td>
                            <td class="px-2 py-2 align-top">
                                <div class="flex items-center gap-1.5 min-w-[130px]">
                                    <select :name="`items[${index}][discount_type]`"
                                            x-model="line.discount_type"
                                            data-no-search
                                            class="w-14 shrink-0 rounded border-gray-300 text-[11px] px-1 py-1.5 bg-white">
                                        <option value="percent">%</option>
                                        <option value="amount">₹</option>
                                    </select>
                                    <input type="number"
                                           step="0.01"
                                           min="0"
                                           :name="`items[${index}][discount_value]`"
                                           x-model="line.discount_value"
                                           placeholder="0"
                                           onwheel="this.blur()"
                                           class="min-w-0 flex-1 rounded border-gray-300 text-xs text-right py-1.5 px-2" />
                                </div>
                            </td>
                            <td class="px-2 py-2 align-top">
                                <input type="number" step="0.01" min="0" max="100" :name="`items[${index}][tax_rate]`" x-model="line.tax_rate" onwheel="this.blur()" class="block w-full rounded border-gray-300 text-xs text-right" />
                            </td>
                            <td class="px-2 py-2 align-top text-right font-mono font-semibold text-slate-900 pt-3">
                                ₹<span x-text="lineCalc(line).lineTotal.toFixed(2)"></span>
                            </td>
                            <td class="px-2 py-2 align-top text-center pt-2">
                                <button type="button" @click="removeLine(index)" x-show="items.length > 1" class="text-rose-500 hover:text-rose-700 font-bold" title="Remove">✕</button>
                            </td>
                        </tr>
                    </template>
                </tbody>
            </table>
        </div>
    </x-ui.card>

    <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
        <x-ui.card class="space-y-3">
            <div>
                <label for="terms_and_conditions" class="block text-sm font-medium text-slate-700 mb-1">Terms &amp; Conditions</label>
                <textarea id="terms_and_conditions" name="terms_and_conditions" rows="3" class="block w-full rounded-lg border-gray-300 text-sm">{{ old('terms_and_conditions', $isEdit ? $proforma->terms_and_conditions : ($company?->selling_terms_and_conditions ?? '')) }}</textarea>
            </div>
            <div>
                <label for="notes" class="block text-sm font-medium text-slate-700 mb-1">Notes / Remarks</label>
                <textarea id="notes" name="notes" rows="2" class="block w-full rounded-lg border-gray-300 text-sm">{{ old('notes', $isEdit ? $proforma->notes : '') }}</textarea>
            </div>
        </x-ui.card>

        <x-ui.card>
            <div class="space-y-2 text-sm">
                <div class="flex justify-between"><span class="text-slate-600">Subtotal:</span><span class="font-mono">₹<span x-text="totals.subtotal.toFixed(2)"></span></span></div>
                <div class="flex justify-between"><span class="text-slate-600">Item Discounts:</span><span class="font-mono">-₹<span x-text="totals.itemDiscount.toFixed(2)"></span></span></div>
                <div class="flex items-center justify-between gap-2">
                    <span class="text-slate-600">Extra Discount:</span>
                    <div class="flex items-center gap-1 w-40">
                        <select name="universal_discount_type" x-model="universalDiscountType" data-no-search class="w-14 shrink-0 rounded border-gray-300 text-xs px-1.5 py-1.5 bg-white">
                            <option value="percent">%</option>
                            <option value="amount">₹</option>
                        </select>
                        <input type="number" step="0.01" min="0" name="universal_discount_value" x-model="universalDiscountValue" placeholder="0" class="block w-full min-w-[4.5rem] rounded border-gray-300 text-xs text-right py-1.5 px-2" />
                    </div>
                </div>
                <div class="flex justify-between"><span class="text-slate-600">Taxable Amount:</span><span class="font-mono">₹<span x-text="totals.taxable.toFixed(2)"></span></span></div>
                <template x-if="taxType === 'intra'">
                    <div class="space-y-1">
                        <div class="flex justify-between"><span class="text-slate-600">CGST:</span><span class="font-mono">₹<span x-text="totals.cgst.toFixed(2)"></span></span></div>
                        <div class="flex justify-between"><span class="text-slate-600">SGST:</span><span class="font-mono">₹<span x-text="totals.sgst.toFixed(2)"></span></span></div>
                    </div>
                </template>
                <template x-if="taxType === 'inter'">
                    <div class="flex justify-between"><span class="text-slate-600">IGST:</span><span class="font-mono">₹<span x-text="totals.igst.toFixed(2)"></span></span></div>
                </template>
                <div class="flex items-center justify-between gap-2">
                    <span class="text-slate-600">Round Off (blank = auto):</span>
                    <input type="number" step="0.01" name="round_off" x-model="manualRoundOff" placeholder="Auto" class="w-24 rounded border-gray-300 text-xs text-right py-1 font-mono" />
                </div>
                <div class="flex justify-between pt-2 border-t border-slate-200 text-base font-bold text-slate-900">
                    <span>Grand Total:</span>
                    <span class="font-mono">₹<span x-text="totals.grandTotal.toFixed(2)"></span></span>
                </div>
            </div>
        </x-ui.card>
    </div>

    <div class="flex items-center gap-3">
        <x-ui.button type="submit" variant="primary">{{ $isEdit ? 'Update Proforma Invoice' : 'Save Proforma Invoice' }}</x-ui.button>
        <x-ui.button variant="secondary" :href="$isEdit ? route('proforma-invoices.show', $proforma) : route('proforma-invoices.index')">Cancel</x-ui.button>
    </div>
</form>

@push('scripts')
<script>
function proformaForm(config) {
    return {
        companyState: config.companyState || '',
        customersMap: config.customersMap || {},
        productsMap: config.productsMap || {},
        customerId: config.initialCustomerId || '',
        taxType: config.initialTaxType || 'intra',
        priceType: config.initialPriceType || 'exclusive',
        placeOfSupply: config.initialPlaceOfSupply || '',
        customerGstin: config.initialGstin || '',
        customerPan: config.initialPan || '',
        billingAddress: config.initialBillingAddress || '',
        shippingAddress: config.initialShippingAddress || '',
        items: config.initialItems && config.initialItems.length ? config.initialItems : [{
            product_id: '', is_general: false, description: '', hsn_code: '', batch_no: '',
            uom_id: '', quantity: 1, unit_price: 0, discount_type: 'percent', discount_value: 0, tax_rate: 0
        }],
        universalDiscountType: config.initialUniversalDiscountType || 'percent',
        universalDiscountValue: config.initialUniversalDiscountValue || 0,
        manualRoundOff: config.initialManualRoundOff ?? '',

        onCustomerChange() {
            const c = this.customersMap[this.customerId];
            if (!c) return;
            this.customerGstin = c.gstin || '';
            this.customerPan = c.pan || '';
            this.placeOfSupply = c.state || '';
            this.billingAddress = c.address || '';
            this.shippingAddress = c.shipping_address || c.address || '';
            this.syncTaxTypeFromState();
        },

        syncTaxTypeFromState() {
            if (this.placeOfSupply && this.companyState) {
                this.taxType = this.placeOfSupply.trim().toLowerCase() === this.companyState.trim().toLowerCase()
                    ? 'intra' : 'inter';
            }
        },

        getProductImage(productId) {
            if (!productId) return '';
            const p = this.productsMap[String(productId)];
            return p ? (p.image_url || '') : '';
        },

        onProductChange(index) {
            const line = this.items[index];
            const p = this.productsMap[line.product_id];
            if (!p) {
                line.is_general = true;
                return;
            }
            line.is_general = false;
            line.description = p.name;
            line.hsn_code = p.hsn_code || '';
            const resolvedUom = p.uom_id || '';
            line.uom_id = resolvedUom;
            line.unit_price = p.selling_price || 0;
            line.tax_rate = p.tax_rate || 0;
            line.discount_type = p.discount_type || 'percent';
            line.discount_value = p.discount_value || 0;
            this.$nextTick(() => {
                line.uom_id = resolvedUom;
            });
        },

        addLine() {
            this.items.push({
                product_id: '', is_general: false, description: '', hsn_code: '', batch_no: '',
                uom_id: '', quantity: 1, unit_price: 0, discount_type: 'percent', discount_value: 0, tax_rate: 0
            });
        },

        removeLine(index) {
            if (this.items.length > 1) {
                this.items.splice(index, 1);
            }
        },

        lineCalc(line) {
            const qty = Math.max(0, parseFloat(line.quantity) || 0);
            const rate = Math.max(0, parseFloat(line.unit_price) || 0);
            const taxRate = Math.max(0, parseFloat(line.tax_rate) || 0);
            const baseRate = (this.priceType === 'inclusive' && taxRate > 0) ? (rate / (1 + taxRate / 100)) : rate;
            const gross = qty * baseRate;
            const dVal = Math.max(0, parseFloat(line.discount_value) || 0);
            const disc = line.discount_type === 'amount' ? Math.min(gross, dVal) : (gross * Math.min(100, dVal) / 100);
            const taxable = Math.max(0, gross - disc);
            const tax = taxable * taxRate / 100;
            return { gross, disc, taxable, tax, lineTotal: taxable + tax };
        },

        get totals() {
            let subtotal = 0, itemDiscount = 0, taxable = 0, totalTax = 0;
            this.items.forEach(l => {
                const c = this.lineCalc(l);
                subtotal += c.gross;
                itemDiscount += c.disc;
                taxable += c.taxable;
                totalTax += c.tax;
            });
            const uVal = Math.max(0, parseFloat(this.universalDiscountValue) || 0);
            const uDisc = uVal > 0 ? (this.universalDiscountType === 'amount' ? Math.min(taxable, uVal) : taxable * Math.min(100, uVal) / 100) : 0;
            const cgst = this.taxType === 'intra' ? totalTax / 2 : 0;
            const sgst = this.taxType === 'intra' ? totalTax / 2 : 0;
            const igst = this.taxType === 'inter' ? totalTax : 0;
            const net = taxable - uDisc + totalTax;
            const ro = this.manualRoundOff !== '' && this.manualRoundOff !== null
                ? (parseFloat(this.manualRoundOff) || 0)
                : (Math.round(net) - net);
            return {
                subtotal,
                itemDiscount,
                taxable,
                cgst,
                sgst,
                igst,
                roundOff: ro,
                grandTotal: net + ro
            };
        }
    };
}
</script>
@endpush
@endsection
