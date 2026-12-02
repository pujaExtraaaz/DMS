@extends('layouts.dms')
@section('title', $product->name)

@section('content')
@php
    $effectiveReturnUrl = $returnUrl ?? request('return_url');
@endphp
<div class="space-y-6 max-w-6xl mx-auto">
    <x-ui.page-header :title="$product->name" description="View only. This page does not change the product.">
        <x-slot name="actions">
            <x-ui.button variant="secondary" :href="$effectiveReturnUrl ?: route('masters.products.index')">Back</x-ui.button>
            <x-ui.button variant="primary" :href="route('masters.products.edit', array_filter(['product' => $product, 'return_url' => $effectiveReturnUrl]))">Edit</x-ui.button>
        </x-slot>
    </x-ui.page-header>

    <x-ui.card>
        <div class="flex flex-wrap items-center gap-2">
            <span class="inline-flex items-center rounded-full px-2.5 py-0.5 text-xs font-semibold {{ $product->is_active ? 'bg-emerald-50 text-emerald-700' : 'bg-slate-100 text-slate-600' }}">
                {{ $product->is_active ? 'Active' : 'Inactive' }}
            </span>
            @if($product->is_hidden)
                <span class="inline-flex items-center rounded-full bg-amber-50 px-2.5 py-0.5 text-xs font-semibold text-amber-800 border border-amber-300">
                    Hidden Product
                </span>
            @endif
            <span class="inline-flex items-center rounded-full bg-indigo-50 px-2.5 py-0.5 text-xs font-semibold text-indigo-700">
                {{ $product->warranty ?: 'No warranty' }}
            </span>
            @if($product->warranty_months)
                <span class="text-xs text-slate-500">{{ $product->warranty_months }} months</span>
            @endif
        </div>
    </x-ui.card>

    <div class="grid grid-cols-1 lg:grid-cols-2 gap-6">
        <x-ui.card title="Product">
            <dl class="grid grid-cols-1 sm:grid-cols-2 gap-4 text-sm">
                <div>
                    <dt class="text-xs font-semibold text-slate-500">Name</dt>
                    <dd class="mt-0.5 font-medium text-slate-900">{{ $product->name }}</dd>
                </div>
                <div>
                    <dt class="text-xs font-semibold text-slate-500">Part Number</dt>
                    <dd class="mt-0.5 font-mono text-slate-900">{{ $product->sku ?: '—' }}</dd>
                </div>
                <div>
                    <dt class="text-xs font-semibold text-slate-500">Serial No.</dt>
                    <dd class="mt-0.5 font-mono text-slate-900">{{ $product->serial_no ?: '—' }}</dd>
                </div>
                <div>
                    <dt class="text-xs font-semibold text-slate-500">Model</dt>
                    <dd class="mt-0.5 text-slate-900">{{ $product->model ?: ($product->models ?: '—') }}</dd>
                </div>
                <div>
                    <dt class="text-xs font-semibold text-slate-500">Brand</dt>
                    <dd class="mt-0.5 text-slate-900">{{ $product->brand?->name ?: '—' }}</dd>
                </div>
                <div>
                    <dt class="text-xs font-semibold text-slate-500">Category</dt>
                    <dd class="mt-0.5 text-slate-900">{{ collect([$product->category?->name, $product->subCategory?->name])->filter()->join(' · ') ?: '—' }}</dd>
                </div>
                <div>
                    <dt class="text-xs font-semibold text-slate-500">Product Type</dt>
                    <dd class="mt-0.5 text-slate-900">{{ $product->productType?->name ?: ($product->product_type ?: '—') }}</dd>
                </div>
                <div>
                    <dt class="text-xs font-semibold text-slate-500">Type of Supply</dt>
                    <dd class="mt-0.5 text-slate-900">{{ \App\Domains\Master\Models\Product::SUPPLY_TYPES[$product->supply_type] ?? '—' }}</dd>
                </div>
                <div>
                    <dt class="text-xs font-semibold text-slate-500">HSN Code</dt>
                    <dd class="mt-0.5 font-mono text-slate-900">{{ $product->hsn_code ?: '—' }}</dd>
                </div>
                <div>
                    <dt class="text-xs font-semibold text-slate-500">GST Rate</dt>
                    <dd class="mt-0.5 text-slate-900">{{ $product->tax_rate }}%</dd>
                </div>
            </dl>
        </x-ui.card>

        <x-ui.card title="Warranty">
            <dl class="grid grid-cols-1 sm:grid-cols-2 gap-4 text-sm">
                <div>
                    <dt class="text-xs font-semibold text-slate-500">Warranty Period</dt>
                    <dd class="mt-0.5 font-medium text-slate-900">{{ $product->warranty ?: 'No warranty' }}</dd>
                </div>
                <div>
                    <dt class="text-xs font-semibold text-slate-500">Length</dt>
                    <dd class="mt-0.5 text-slate-900">{{ $product->warranty_months ? $product->warranty_months.' months' : '—' }}</dd>
                </div>
                <div class="sm:col-span-2">
                    <dt class="text-xs font-semibold text-slate-500">How dates are applied</dt>
                    <dd class="mt-0.5 text-slate-700">Each serial starts from its purchase or inward date. After a sale, the warranty starts again from the sales invoice date. Under Warranty or Out of Warranty is shown on the serial, not on this product.</dd>
                </div>
            </dl>
        </x-ui.card>

        <x-ui.card title="Units and Price">
            <dl class="grid grid-cols-1 sm:grid-cols-2 gap-4 text-sm">
                <div>
                    <dt class="text-xs font-semibold text-slate-500">Base Unit</dt>
                    <dd class="mt-0.5 text-slate-900">{{ $product->baseUom?->code ?: '—' }}</dd>
                </div>
                <div>
                    <dt class="text-xs font-semibold text-slate-500">Alternative Unit</dt>
                    <dd class="mt-0.5 text-slate-900">{{ $product->alternateUom?->code ?: '—' }}</dd>
                </div>
                <div>
                    <dt class="text-xs font-semibold text-slate-500">Conversion</dt>
                    <dd class="mt-0.5 text-slate-900">{{ $product->conversion_factor ?: '—' }}</dd>
                </div>
                <div>
                    <dt class="text-xs font-semibold text-slate-500">Purchase Price</dt>
                    <dd class="mt-0.5 text-slate-900">
                        {{ $product->purchase_price !== null ? number_format((float) $product->purchase_price, 2) : '—' }}
                        <span class="text-slate-500">{{ \App\Domains\Master\Models\Product::PURCHASE_TAX_BASES[$product->purchase_price_tax_basis] ?? '' }}</span>
                    </dd>
                </div>
                <div>
                    <dt class="text-xs font-semibold text-slate-500">Selling Price</dt>
                    <dd class="mt-0.5 text-slate-900">{{ $product->selling_price !== null ? number_format((float) $product->selling_price, 2) : '—' }}</dd>
                </div>
                <div>
                    <dt class="text-xs font-semibold text-slate-500">Trade Price</dt>
                    <dd class="mt-0.5 text-slate-900">{{ $product->trade_price !== null ? number_format((float) $product->trade_price, 2) : '—' }}</dd>
                </div>
            </dl>
        </x-ui.card>

        <x-ui.card title="Costing">
            <dl class="grid grid-cols-1 sm:grid-cols-2 gap-4 text-sm">
                <div>
                    <dt class="text-xs font-semibold text-slate-500">Costing Method</dt>
                    <dd class="mt-0.5 text-slate-900">{{ \App\Domains\Master\Models\Product::COSTING_METHODS[$product->costing_method] ?? 'Company default' }}</dd>
                </div>
                <div>
                    <dt class="text-xs font-semibold text-slate-500">Market Valuation</dt>
                    <dd class="mt-0.5 text-slate-900">{{ \App\Domains\Master\Models\Product::MARKET_VALUATION_METHODS[$product->market_valuation_method] ?? '—' }}</dd>
                </div>
                @unless($product->dimensions_not_applicable)
                    <div>
                        <dt class="text-xs font-semibold text-slate-500">Dimensions (CM)</dt>
                        <dd class="mt-0.5 text-slate-900">{{ collect([$product->height_cm, $product->length_cm, $product->width_cm])->filter()->join(' × ') ?: '—' }}</dd>
                    </div>
                    <div>
                        <dt class="text-xs font-semibold text-slate-500">Net Weight</dt>
                        <dd class="mt-0.5 text-slate-900">{{ $product->net_weight ? $product->net_weight.' '.($product->weight_unit ?: 'KG') : '—' }}</dd>
                    </div>
                @endunless
            </dl>
        </x-ui.card>

        <x-ui.card title="Inventory Behaviour">
            <dl class="grid grid-cols-1 sm:grid-cols-2 gap-4 text-sm">
                <div class="sm:col-span-2">
                    <dt class="text-xs font-semibold text-slate-500">Provide Behaviour Options</dt>
                    <dd class="mt-0.5 font-medium {{ $product->provide_behaviour ? 'text-emerald-700' : 'text-slate-600' }}">
                        {{ $product->provide_behaviour ? 'Yes (Active)' : 'No (Default Rules Apply)' }}
                    </dd>
                </div>
                @if($product->provide_behaviour)
                    @foreach(\App\Domains\Master\Models\Product::BEHAVIOUR_FLAGS as $flag => $label)
                        <div>
                            <dt class="text-xs font-semibold text-slate-500">{{ $label }}</dt>
                            <dd class="mt-0.5 font-medium {{ $product->{$flag} ? 'text-indigo-600' : 'text-slate-600' }}">
                                {{ $product->{$flag} ? 'Yes' : 'No' }}
                            </dd>
                        </div>
                    @endforeach
                @endif
            </dl>
        </x-ui.card>
    </div>

    <x-ui.card title="Opening Stock">
        @if($product->openingStocks->isNotEmpty())
            <div class="overflow-x-auto">
                <table class="min-w-full text-sm">
                    <thead class="bg-slate-50 text-xs uppercase text-slate-500">
                        <tr>
                            <th class="px-3 py-2 text-left">Warehouse</th>
                            <th class="px-3 py-2 text-right">Quantity</th>
                            <th class="px-3 py-2 text-left">Unit</th>
                            <th class="px-3 py-2 text-right">Rate (₹)</th>
                            <th class="px-3 py-2 text-right">Total Value (₹)</th>
                            <th class="px-3 py-2 text-left">As On Date</th>
                            <th class="px-3 py-2 text-left">Remarks</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                        @foreach($product->openingStocks as $os)
                            <tr>
                                <td class="px-3 py-2 font-medium text-slate-900">{{ $os->warehouse?->name ?? '—' }}</td>
                                <td class="px-3 py-2 text-right font-mono">{{ number_format((float) $os->quantity, 2) }}</td>
                                <td class="px-3 py-2">{{ $os->uom?->code ?? $product->baseUom?->code ?? '—' }}</td>
                                <td class="px-3 py-2 text-right font-mono">₹{{ number_format((float) $os->unit_cost, 2) }}</td>
                                <td class="px-3 py-2 text-right font-mono font-semibold text-indigo-700">₹{{ number_format((float) $os->total_value, 2) }}</td>
                                <td class="px-3 py-2">{{ $os->opening_date?->format('d M Y') ?? '—' }}</td>
                                <td class="px-3 py-2 text-slate-600">{{ $os->remarks ?: '—' }}</td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        @else
            <p class="text-sm text-slate-500">No opening stock recorded for this product.</p>
        @endif
    </x-ui.card>
</div>
@endsection
