@extends('layouts.dms')
@section('title', $item->exists ? 'Edit Quotation' : 'Create Quotation')
@section('content')
@php
    $initialRows = old('items');
    if (! is_array($initialRows)) {
        if ($item->exists) {
            $initialRows = $item->items->map(fn ($i) => [
                'product_id' => (string) $i->product_id,
                'uom_id' => (string) $i->uom_id,
                'quantity' => (float) $i->quantity,
                'unit_price' => (string) $i->unit_price,
                'description' => $i->description ?: '',
                'hsn_code' => $i->hsn_code ?: '',
                'mrp' => $i->mrp !== null ? (string) $i->mrp : '',
                'tax_rate' => $i->tax_rate !== null ? (string) $i->tax_rate : '',
                'existing_image_path' => $i->image_path ?: '',
                'image_preview' => $i->imageUrl() ?: '',
            ])->values()->all();
        } else {
            $initialRows = [[
                'product_id' => '',
                'uom_id' => '',
                'quantity' => 1,
                'unit_price' => '',
                'description' => '',
                'hsn_code' => '',
                'mrp' => '',
                'tax_rate' => '',
                'existing_image_path' => '',
                'image_preview' => '',
            ]];
        }
    } else {
        $initialRows = collect($initialRows)->map(function ($row) {
            $row = is_array($row) ? $row : [];
            $row['existing_image_path'] = $row['existing_image_path'] ?? '';
            $row['image_preview'] = $row['image_preview'] ?? (
                ! empty($row['existing_image_path'])
                    ? asset('storage/'.$row['existing_image_path'])
                    : ''
            );
            $row['uom_id'] = isset($row['uom_id']) ? (string) $row['uom_id'] : '';
            $row['product_id'] = isset($row['product_id']) ? (string) $row['product_id'] : '';

            return $row;
        })->values()->all();
    }
    $initialCustomerId = (string) old('customer_id', $item->customer_id ?? '');
@endphp
<x-ui.page-header :title="$item->exists ? 'Edit Quotation' : 'Create Quotation'">
    <x-slot name="actions"><x-ui.button variant="secondary" :href="route('quotations.index')">Back</x-ui.button></x-slot>
</x-ui.page-header>
<x-ui.card>
<form method="POST"
      action="{{ $item->exists ? route('quotations.update', $item) : route('quotations.store') }}"
      enctype="multipart/form-data"
      class="space-y-4"
      x-data="quotationForm(@js($productPayload), @js($initialRows), @js($initialCustomerId), @js(route('orders.resolve-price')))">
    @csrf
    @if($item->exists) @method('PUT') @endif
    @if($item->company_id)
        <input type="hidden" name="company_id" value="{{ old('company_id', $item->company_id) }}">
    @endif

    <div class="grid grid-cols-1 md:grid-cols-4 gap-4">
        @if($item->exists)
            <div>
                <label class="block text-sm font-medium text-gray-700 mb-1">Quotation No.</label>
                <input type="text" value="{{ $item->quotation_no }}" class="block w-full rounded-lg border-gray-300 bg-slate-100 text-slate-600 text-sm cursor-not-allowed font-mono" readonly disabled>
                <p class="mt-1 text-xs text-slate-500">Voucher number is locked.</p>
            </div>
        @elseif(isset($qtnSeries) && $qtnSeries && $qtnSeries->isManual())
            <div>
                <label class="block text-sm font-medium text-gray-700 mb-1">Quotation No. *</label>
                <input type="text" name="quotation_no" value="{{ old('quotation_no') }}" placeholder="Enter quotation number" class="block w-full rounded-lg border-gray-300 text-sm uppercase" required>
                <p class="mt-1 text-xs text-amber-600">Manual voucher numbering is active.</p>
            </div>
        @elseif(isset($qtnSeries) && $qtnSeries && $qtnSeries->isManualOverride())
            <div>
                <label class="block text-sm font-medium text-gray-700 mb-1">Quotation No. (Manual Override)</label>
                <input type="text" name="quotation_no" value="{{ old('quotation_no', $nextNumber) }}" placeholder="{{ $nextNumber ?? 'Leave blank to auto-generate' }}" class="block w-full rounded-lg border-gray-300 text-sm uppercase font-mono">
                <p class="mt-1 text-xs text-indigo-600">Auto-suggested. You may edit or keep default.</p>
            </div>
        @elseif(isset($qtnSeries) && $qtnSeries && $qtnSeries->isMultiUserAuto())
            <div>
                <label class="block text-sm font-medium text-gray-700 mb-1">Quotation No.</label>
                <input type="text" value="[Auto-generated on Save]" class="block w-full rounded-lg border-gray-300 bg-slate-50 text-slate-500 text-sm cursor-not-allowed font-mono" readonly disabled>
                <p class="mt-1 text-xs text-emerald-600">Multi-user Auto sequence: {{ $qtnSeries->preview() }}</p>
            </div>
        @elseif(isset($qtnSeries) && $qtnSeries && $qtnSeries->isAutomatic())
            <div>
                <label class="block text-sm font-medium text-gray-700 mb-1">Quotation No.</label>
                <input type="text" value="{{ $nextNumber ?? $qtnSeries->preview() }}" class="block w-full rounded-lg border-gray-300 bg-slate-50 text-slate-500 text-sm cursor-not-allowed font-mono" readonly disabled>
                <p class="mt-1 text-xs text-sky-600">Automatic numbering: {{ $qtnSeries->preview() }}</p>
            </div>
        @else
            <div>
                <label class="block text-sm font-medium text-gray-700 mb-1">Quotation No.</label>
                <input type="text" name="quotation_no" value="{{ old('quotation_no') }}" placeholder="Auto-generated if blank" class="block w-full rounded-lg border-gray-300 text-sm uppercase font-mono">
                <p class="mt-1 text-xs text-slate-500">Leave blank to auto-generate.</p>
            </div>
        @endif

        <div class="space-y-1">
            <label for="customer_id" class="block text-sm font-medium text-gray-700">Customer <span class="text-red-500">*</span></label>
            <select id="customer_id" name="customer_id" x-model="customerId" @change="onCustomerChange()" required
                    class="block w-full rounded-lg border-gray-300 shadow-sm text-sm focus:border-indigo-500 focus:ring-indigo-500">
                <option value="">Select customer</option>
                @foreach($customers as $customer)
                    <option value="{{ $customer->id }}" @selected($initialCustomerId == (string) $customer->id)>{{ $customer->name }}</option>
                @endforeach
            </select>
        </div>
        <x-ui.input name="quotation_date" label="Quotation Date" type="date" :value="old('quotation_date', optional($item->quotation_date)->toDateString() ?? now()->toDateString())" required />
        <x-ui.input name="valid_until" label="Valid Until" type="date" :value="old('valid_until', optional($item->valid_until)->toDateString())" />
    </div>

    @if(!empty($isManualNumbering) && ! $item->exists)
        <div class="grid grid-cols-1 md:grid-cols-3 gap-4">
            <x-ui.input name="quotation_no" label="Quotation No (Manual)" :value="old('quotation_no')" required
                        placeholder="Enter voucher number" />
            <div class="md:col-span-2 text-xs text-slate-500 self-end pb-2">
                Sales Quotation numbering is set to <strong>Manual</strong> in Setup → Voucher Numbering.
                @if(!empty($numberSeries))
                    Series: {{ $numberSeries->name }} ({{ $numberSeries->prefix }})
                @endif
            </div>
        </div>
    @elseif(!empty($numberSeries) && ! $item->exists)
        <div class="text-xs text-slate-500 -mt-2">
            Numbering: <strong>{{ $numberSeries->name }}</strong>
            — preview style <code class="bg-slate-100 px-1 rounded">{{ $numberSeries->preview() }}</code>
            (configure in Setup → Voucher Numbering)
        </div>
    @endif

    <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
        <x-ui.input name="title" label="Quotation Title / Section" :value="old('title', $item->title)"/>
        <x-ui.input name="discount_amount" label="Discount Amount" type="number" step="0.01" :value="old('discount_amount', $item->discount_amount ?? 0)" />
    </div>

    <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
        <div>
            <label class="block text-sm font-medium text-gray-700 mb-1">Special Instructions</label>
            <textarea name="special_instructions" rows="4" class="block w-full rounded-lg border-gray-300 text-sm"
                      placeholder="Shown beside customer details on preview">{{ old('special_instructions', $item->special_instructions ?? $defaultSpecialInstructions) }}</textarea>
        </div>
        <div>
            <label class="block text-sm font-medium text-gray-700 mb-1">Terms & Conditions</label>
            <textarea name="terms_conditions" rows="4" class="block w-full rounded-lg border-gray-300 text-sm">{{ old('terms_conditions', $item->terms_conditions ?? $defaultTerms) }}</textarea>
        </div>
    </div>

    <div>
        <label class="block text-sm font-medium text-gray-700 mb-1">Internal Notes</label>
        <textarea name="notes" rows="2" class="block w-full rounded-lg border-gray-300 text-sm">{{ old('notes', $item->notes) }}</textarea>
    </div>

    <div class="border rounded-xl overflow-hidden">
        <div class="bg-slate-50 px-3 py-2 text-sm font-semibold flex items-center justify-between">
            <span>Line Items</span>
            <button type="button" class="text-sm font-medium text-indigo-600" @click="addRow()">+ Add line</button>
        </div>
        <div class="p-3 space-y-4">
            <template x-for="(row, index) in rows" :key="row._key">
                <div class="rounded-lg border border-slate-200 p-3 space-y-3 bg-white">
                    <div class="grid grid-cols-1 md:grid-cols-12 gap-2 items-end">
                        <div class="md:col-span-2 flex items-end gap-2">
                            <div class="shrink-0">
                                <label class="text-xs text-slate-500 block mb-1">Image</label>
                                <div class="relative h-14 w-14 rounded-lg border border-slate-200 bg-slate-50 overflow-hidden flex items-center justify-center">
                                    <template x-if="row.image_preview">
                                        <button type="button" @click="$dispatch('open-image-lightbox', { src: row.image_preview, title: row.description || 'Product Image' })" class="h-full w-full flex items-center justify-center cursor-zoom-in">
                                            <img :src="row.image_preview" alt="Product image" class="h-full w-full object-contain">
                                        </button>
                                    </template>
                                    <template x-if="!row.image_preview">
                                        <span class="text-[10px] text-slate-400 text-center px-1">No image</span>
                                    </template>
                                </div>
                            </div>
                            <div class="min-w-0 flex-1">
                                <label class="text-xs text-slate-500">Upload</label>
                                <input type="file"
                                       :name="`items[${index}][image]`"
                                       accept="image/jpeg,image/png,image/webp,image/gif"
                                       @change="onImageChange(index, $event)"
                                       class="block w-full text-[11px] text-slate-600 file:mr-2 file:rounded file:border-0 file:bg-indigo-50 file:px-2 file:py-1 file:text-xs file:font-medium file:text-indigo-700">
                                <input type="hidden" :name="`items[${index}][existing_image_path]`" :value="row.existing_image_path || ''">
                            </div>
                        </div>

                        {{-- Row 1: Product · UOM · HSN --}}
                        <div class="md:col-span-4">
                            <label class="text-xs text-slate-500">Product *</label>
                            <select :name="`items[${index}][product_id]`"
                                    x-model="row.product_id"
                                    @change="onProductChange(index)"
                                    class="w-full rounded-lg border-gray-300 text-sm" required>
                                <option value="">Select</option>
                                @foreach($products as $product)
                                    <option value="{{ $product->id }}">{{ $product->name }}{{ $product->sku ? ' ('.$product->sku.')' : '' }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div class="md:col-span-3">
                            <label class="text-xs text-slate-500">UOM *</label>
                            <select :name="`items[${index}][uom_id]`"
                                    x-model="row.uom_id"
                                    @change="onLineCalcChange(index)"
                                    :disabled="!row.product_id || (!(row.allowed_uoms || []).length)"
                                    :required="!!row.product_id"
                                    class="w-full rounded-lg border-gray-300 text-sm"
                                    data-no-search>
                                <option value="" x-text="row.product_id ? 'Select UOM' : 'Select product first'"></option>
                                <template x-for="uom in (row.allowed_uoms || [])" :key="'uom-'+row._key+'-'+uom.id">
                                    <option :value="String(uom.id)" x-text="uomLabel(uom)"></option>
                                </template>
                            </select>
                            <p class="mt-1 text-[11px] text-rose-600" x-show="row.product_id && !(row.allowed_uoms || []).length" x-cloak>
                                No UOM configured for this product in Product Master.
                            </p>
                        </div>
                        <div class="md:col-span-3">
                            <label class="text-xs text-slate-500">HSN</label>
                            <input type="text" :name="`items[${index}][hsn_code]`" x-model="row.hsn_code" class="w-full rounded-lg border-gray-300 text-sm">
                        </div>
                    </div>

                    {{-- Row 2: Unit Price · Qty · Tax % --}}
                    <div class="grid grid-cols-1 md:grid-cols-3 gap-2">
                        <div>
                            <label class="text-xs text-slate-500">Unit Price</label>
                            <input type="number" step="0.01" min="0" :name="`items[${index}][unit_price]`" x-model="row.unit_price" @input="syncLineMrp(row)" class="w-full rounded-lg border-gray-300 text-sm" placeholder="Auto from price list">
                        </div>
                        <div>
                            <label class="text-xs text-slate-500">Qty *</label>
                            <input type="number" step="0.0001" min="0.0001" :name="`items[${index}][quantity]`" x-model="row.quantity" @input="syncLineMrp(row)" @change="onLineCalcChange(index)" class="w-full rounded-lg border-gray-300 text-sm" required>
                        </div>
                        <div>
                            <label class="text-xs text-slate-500">Tax %</label>
                            <input type="number" step="0.01" min="0" max="100" :name="`items[${index}][tax_rate]`" x-model="row.tax_rate" @input="syncLineMrp(row)" class="w-full rounded-lg border-gray-300 text-sm">
                        </div>
                    </div>

                    {{-- Row 3: MRP = (Unit Price × Qty) + Tax --}}
                    <div class="rounded-lg border border-indigo-100 bg-indigo-50/60 px-3 py-2.5">
                        <div class="flex flex-wrap items-center justify-between gap-2">
                            <div>
                                <label class="text-xs font-semibold text-indigo-800">MRP</label>
                                <p class="text-[11px] text-indigo-600 mt-0.5">
                                    (Unit Price × Qty) + Tax
                                    <span class="text-indigo-400" x-show="lineTaxable(row) > 0" x-cloak>
                                        · ₹<span x-text="formatMoney(lineTaxable(row))"></span>
                                        + ₹<span x-text="formatMoney(lineTaxAmount(row))"></span>
                                        (<span x-text="Number(row.tax_rate || 0)"></span>%)
                                    </span>
                                </p>
                            </div>
                            <div class="text-right">
                                <input type="hidden" :name="`items[${index}][mrp]`" :value="row.mrp">
                                <p class="text-lg font-bold text-indigo-900 tabular-nums">
                                    ₹<span x-text="Number(row.mrp || 0).toLocaleString('en-IN')">0</span>
                                </p>
                            </div>
                        </div>
                    </div>

                    <div class="flex items-start justify-between gap-3">
                        <div class="flex-1">
                            <label class="text-xs text-slate-500">Description (shown on preview)</label>
                            <textarea :name="`items[${index}][description]`" x-model="row.description" rows="2" class="w-full rounded-lg border-gray-300 text-sm"></textarea>
                        </div>
                        <button type="button" class="text-sm text-red-600 shrink-0 mt-5" @click="removeRow(index)" x-show="rows.length > 1">Remove</button>
                    </div>
                </div>
            </template>
        </div>
    </div>

    <x-ui.button type="submit" variant="primary">Save Quotation</x-ui.button>
</form>
</x-ui.card>
@endsection

@push('scripts')
<script>
function quotationForm(products, initialRows, initialCustomerId, resolvePriceUrl) {
    const catalog = {};
    (products || []).forEach((p) => { catalog[String(p.id)] = p; });

    let rowKeySeq = 1;
    const blankRow = () => ({
        _key: 'r' + (rowKeySeq++),
        product_id: '',
        uom_id: '',
        allowed_uoms: [],
        allow_unit_change: false,
        quantity: 1,
        unit_price: '',
        description: '',
        hsn_code: '',
        mrp: '',
        tax_rate: '',
        existing_image_path: '',
        image_preview: '',
    });

    const resolveUomState = (prod, requestedUomId = null) => {
        const allowed = (prod && Array.isArray(prod.allowed_uoms) && prod.allowed_uoms.length)
            ? prod.allowed_uoms.map((u) => ({
                id: String(u.id),
                code: u.code || '',
                name: u.name || '',
                is_base: !!u.is_base,
                label: u.label || '',
            }))
            : (prod && prod.base_uom_id
                ? [{
                    id: String(prod.base_uom_id),
                    code: prod.base_uom_code || '',
                    name: prod.base_uom_code || '',
                    is_base: true,
                    label: 'Base UOM',
                }]
                : []);

        let matched = requestedUomId
            ? allowed.find((u) => String(u.id) === String(requestedUomId))
            : null;
        if (!matched) {
            matched = allowed.find((u) => u.is_base) || allowed[0] || null;
        }

        return {
            uom_id: matched ? String(matched.id) : '',
            allowed_uoms: allowed,
            allow_unit_change: allowed.length > 1,
        };
    };

    const seedRows = (initialRows && initialRows.length)
        ? initialRows.map((row) => {
            const base = Object.assign(blankRow(), row, {
                product_id: row.product_id != null ? String(row.product_id) : '',
                uom_id: row.uom_id != null ? String(row.uom_id) : '',
                existing_image_path: row.existing_image_path || '',
                image_preview: row.image_preview || '',
            });
            const prod = catalog[String(base.product_id)];
            if (prod) {
                Object.assign(base, resolveUomState(prod, base.uom_id));
            }
            return base;
        })
        : [blankRow()];

    return {
        products: catalog,
        customerId: initialCustomerId ? String(initialCustomerId) : '',
        resolvePriceUrl: resolvePriceUrl || '',
        rows: seedRows,
        init() {
            this.rows.forEach((row) => this.syncLineMrp(row));
        },
        addRow() {
            this.rows.push(blankRow());
        },
        removeRow(index) {
            if (this.rows.length <= 1) return;
            this.rows.splice(index, 1);
        },
        uomLabel(uom) {
            if (!uom) return '';
            const code = uom.code || '';
            const name = uom.name || '';
            if (code && name && code !== name) return code + ' - ' + name;
            return code || name || '';
        },
        formatMoney(value) {
            return Number(value || 0).toLocaleString('en-IN', {
                minimumFractionDigits: 2,
                maximumFractionDigits: 2,
            });
        },
        lineTaxable(row) {
            const qty = Math.max(0, Number(row?.quantity || 0));
            const price = Math.max(0, Number(row?.unit_price || 0));
            return Math.round(qty * price * 100) / 100;
        },
        lineTaxAmount(row) {
            const taxable = this.lineTaxable(row);
            const rate = Math.max(0, Number(row?.tax_rate || 0));
            return Math.round(taxable * (rate / 100) * 100) / 100;
        },
        lineMrp(row) {
            // Round off to nearest rupee for quotation MRP display/storage.
            return Math.round(this.lineTaxable(row) + this.lineTaxAmount(row));
        },
        syncLineMrp(row) {
            if (!row) return;
            const mrp = this.lineMrp(row);
            row.mrp = mrp > 0 ? String(mrp) : '';
        },
        catalogFallbackPrice(prod) {
            if (!prod) return '';
            if (prod.selling_price !== null && prod.selling_price !== undefined && Number(prod.selling_price) > 0) {
                return String(prod.selling_price);
            }
            if (prod.trade_price !== null && prod.trade_price !== undefined && Number(prod.trade_price) > 0) {
                return String(prod.trade_price);
            }
            return '';
        },
        applyProductDefaults(index) {
            const row = this.rows[index];
            if (!row) return null;

            if (!row.product_id) {
                row.uom_id = '';
                row.allowed_uoms = [];
                row.allow_unit_change = false;
                this.syncLineMrp(row);
                return null;
            }

            const prod = this.products[String(row.product_id)];
            if (!prod) {
                row.uom_id = '';
                row.allowed_uoms = [];
                row.allow_unit_change = false;
                this.syncLineMrp(row);
                return null;
            }

            const uomState = resolveUomState(prod);
            row.allowed_uoms = uomState.allowed_uoms;
            row.allow_unit_change = uomState.allow_unit_change;
            row.uom_id = uomState.uom_id;
            row.hsn_code = prod.hsn_code || '';
            row.tax_rate = (prod.tax_rate !== null && prod.tax_rate !== undefined)
                ? String(prod.tax_rate)
                : '';
            row.description = prod.description || prod.name || '';
            row.unit_price = this.catalogFallbackPrice(prod);
            this.syncLineMrp(row);

            if (!row.existing_image_path || !row.image_preview) {
                row.image_preview = prod.image_url || '';
                if (!row.existing_image_path && prod.image_path) {
                    row.existing_image_path = prod.image_path;
                }
            }

            // Ensure Alpine finishes rendering UOM <option>s before locking value.
            this.$nextTick(() => {
                row.uom_id = uomState.uom_id;
                this.syncLineMrp(row);
                this.resolvePrice(index);
            });

            return prod;
        },
        onProductChange(index) {
            this.applyProductDefaults(index);
        },
        onLineCalcChange(index) {
            const row = this.rows[index];
            this.syncLineMrp(row);
            this.resolvePrice(index);
        },
        onImageChange(index, event) {
            const row = this.rows[index];
            if (!row) return;
            const file = event.target.files && event.target.files[0];
            if (!file) return;
            const reader = new FileReader();
            reader.onload = (e) => {
                row.image_preview = e.target.result;
            };
            reader.readAsDataURL(file);
        },
        onCustomerChange() {
            this.rows.forEach((_, index) => this.resolvePrice(index));
        },
        async resolvePrice(index) {
            const row = this.rows[index];
            if (!row || !row.product_id || !row.uom_id || Number(row.quantity) <= 0) {
                this.syncLineMrp(row);
                return;
            }

            if (!this.customerId || !this.resolvePriceUrl) {
                this.syncLineMrp(row);
                return;
            }

            try {
                const params = new URLSearchParams({
                    customer_id: this.customerId,
                    product_id: row.product_id,
                    uom_id: row.uom_id,
                    quantity: row.quantity,
                });
                const response = await fetch(this.resolvePriceUrl + '?' + params.toString(), {
                    headers: {
                        'Accept': 'application/json',
                        'X-Requested-With': 'XMLHttpRequest',
                    },
                });
                const data = await response.json();
                if (response.ok && data.found && data.unit_price !== null && data.unit_price !== undefined) {
                    row.unit_price = String(data.unit_price);
                }
            } catch (e) {
                // Keep catalog fallback already applied.
            }

            this.syncLineMrp(row);
        },
    };
}
</script>
@endpush
