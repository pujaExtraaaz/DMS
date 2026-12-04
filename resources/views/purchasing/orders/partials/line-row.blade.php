@php
    $idx = $idx ?? 0;
    $selectedBrandId = $selectedBrandId ?? null;
    $selectedCategoryId = $selectedCategoryId ?? null;
    $selectedSubCategoryId = $selectedSubCategoryId ?? null;
    $selectedProductId = $selectedProductId ?? null;
    $selectedProductName = $selectedProductName ?? '';
    $batchNo = $batchNo ?? '';
    $uomId = $uomId ?? null;
    $quantity = $quantity ?? 1;
    $unitCost = (float) ($unitCost ?? 0);
    $taxPercent = (float) ($taxPercent ?? 0);
    $mrp = $mrp ?? 0;
    $priceInclusiveTax = $priceInclusiveTax ?? $purchasePriceInclusive ?? (
        $taxPercent > 0
            ? round($unitCost * (1 + ($taxPercent / 100)), 2)
            : round($unitCost, 2)
    );
    $mrpValue = (float) $mrp;
    $purchaseDiscountPercent = $purchaseDiscountPercent ?? (
        $mrpValue > 0
            ? round((($mrpValue - (float) $priceInclusiveTax) / $mrpValue) * 100, 2)
            : ''
    );
    $cgstPercent = $cgstPercent ?? 0;
    $sgstPercent = $sgstPercent ?? 0;
    $igstPercent = $igstPercent ?? 0;
    $showRemove = $showRemove ?? false;
    $isBrandSelected = !empty($selectedBrandId);
    $selectedProductObj = $selectedProductId ? $products->firstWhere('id', $selectedProductId) : null;
    $selectedProductImage = $selectedProductObj?->image_url ?? '';
@endphp
<tr class="po-line-row">
    <td class="px-2 py-1.5 align-top">
        <div class="flex flex-col gap-0.5">
            <select name="items[{{ $idx }}][brand_id]" class="po-brand block w-36 rounded-md border-gray-300 text-sm focus:border-indigo-500 focus:ring-indigo-500 bg-white" required>
                <option value="">Select brand</option>
                @foreach($brands as $b)
                    <option value="{{ $b->id }}" @selected((string) $selectedBrandId === (string) $b->id)>{{ $b->name }}</option>
                @endforeach
            </select>
            <button type="button" class="self-start text-[10px] leading-none font-semibold text-indigo-600 hover:text-indigo-800" onclick="quickCreatePoBrand(this)">+ Create Brand</button>
        </div>
    </td>
    <td class="px-2 py-1.5 align-top">
        <div class="flex flex-col gap-0.5">
            <select name="items[{{ $idx }}][category_id]" class="po-category block w-32 rounded-md border-gray-300 text-sm bg-white {{ $isBrandSelected ? '' : 'bg-slate-100 text-slate-400' }}" {{ $isBrandSelected ? '' : 'disabled' }}>
                <option value="">All categories</option>
                @foreach(($categories ?? []) as $c)
                    @if($selectedBrandId && (string) $c->brand_id === (string) $selectedBrandId)
                        <option value="{{ $c->id }}" data-brand="{{ $c->brand_id }}" @selected((string) $selectedCategoryId === (string) $c->id)>{{ $c->name }}</option>
                    @endif
                @endforeach
            </select>
            <button type="button" class="self-start text-[10px] leading-none font-semibold text-indigo-600 hover:text-indigo-800" onclick="quickCreatePoCategory(this)">+ Create Category</button>
        </div>
    </td>
    <td class="px-2 py-1.5 align-top">
        <div class="flex flex-col gap-0.5">
            <select name="items[{{ $idx }}][sub_category_id]" class="po-subcategory block w-32 rounded-md border-gray-300 text-sm bg-white {{ $selectedCategoryId ? '' : 'bg-slate-100 text-slate-400' }}" {{ $selectedCategoryId ? '' : 'disabled' }}>
                <option value="">All sub categories</option>
                @foreach(($subCategories ?? []) as $sc)
                    @if($selectedCategoryId && (string) $sc->category_id === (string) $selectedCategoryId)
                        <option value="{{ $sc->id }}" data-category="{{ $sc->category_id }}" @selected((string) $selectedSubCategoryId === (string) $sc->id)>{{ $sc->name }}</option>
                    @endif
                @endforeach
            </select>
            <button type="button" class="self-start text-[10px] leading-none font-semibold text-indigo-600 hover:text-indigo-800" onclick="quickCreatePoSubCategory(this)">+ Create Sub Category</button>
        </div>
    </td>
    <td class="px-2 py-1.5 align-top">
        <div class="flex items-start gap-2">
            <div class="po-product-thumb shrink-0 rounded-lg border border-slate-200 bg-slate-50 overflow-hidden flex items-center justify-center" style="width: 56px; height: 56px; min-width: 56px;">
                @if($selectedProductImage !== '')
                    <button type="button"
                            onclick="window.dispatchEvent(new CustomEvent('open-image-lightbox', { detail: { src: this.dataset.src, title: this.dataset.title } }))"
                            data-src="{{ $selectedProductImage }}"
                            data-title="{{ $selectedProductName ?: 'Product Image' }}"
                            class="h-full w-full flex items-center justify-center p-0.5 cursor-zoom-in">
                        <img src="{{ $selectedProductImage }}"
                             alt="{{ $selectedProductName }}"
                             class="h-full w-full object-contain"
                             onerror="this.closest('.po-product-thumb').innerHTML='<span class=\'text-slate-300 text-xs\'>No img</span>'">
                    </button>
                @else
                    <svg class="h-5 w-5 text-slate-300" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M2.25 15.75l5.159-5.159a2.25 2.25 0 013.182 0l5.159 5.159m-1.5-1.5l1.409-1.409a2.25 2.25 0 013.182 0l2.909 2.909m-18 3.75h16.5a1.5 1.5 0 001.5-1.5V6a1.5 1.5 0 00-1.5-1.5H3.75A1.5 1.5 0 002.25 6v12a1.5 1.5 0 001.5 1.5zm10.5-11.25h.008v.008h-.008V8.25zm.375 0a.375.375 0 11-.75 0 .375.375 0 01.75 0z" />
                    </svg>
                @endif
            </div>
        <div class="flex flex-col gap-0.5 flex-1 min-w-0">
            <div class="relative po-product-picker-container w-56">
                <select name="items[{{ $idx }}][product_id]" class="po-product hidden">
                    <option value="">Select product</option>
                    @foreach($products as $p)
                        <option value="{{ $p->id }}"
                                data-brand="{{ $p->brand_id }}"
                                data-category="{{ $p->category_id }}"
                                data-sub-category="{{ $p->sub_category_id }}"
                                data-tax="{{ $p->tax_rate ?? 0 }}"
                                data-cost="{{ $p->purchase_price ?? 0 }}"
                                data-mrp="{{ $p->calculation_mrp ?? $p->mrp ?? 0 }}"
                                data-uom="{{ $p->base_uom_id }}"
                                data-image="{{ $p->image_url ?? '' }}"
                                @selected((string) $selectedProductId === (string) $p->id)>{{ $p->name }}</option>
                    @endforeach
                </select>
                <div class="relative">
                    <input type="text"
                           class="po-product-search block w-full rounded-md border-gray-300 text-sm focus:border-indigo-500 focus:ring-indigo-500 pr-14 {{ $isBrandSelected ? 'bg-white' : 'bg-slate-100 text-slate-400 cursor-not-allowed' }}"
                           placeholder="{{ $isBrandSelected ? 'Select product...' : 'Select brand first' }}"
                           autocomplete="off"
                           value="{{ $selectedProductName }}"
                           {{ $isBrandSelected ? '' : 'disabled' }}
                           onfocus="openPoProductDropdown(this)"
                           onclick="openPoProductDropdown(this)"
                           oninput="handlePoProductSearchInput(this)"
                           onkeydown="handlePoProductSearchKeydown(event, this)">
                    <div class="absolute inset-y-0 right-0 flex items-center pr-1.5 gap-0.5">
                        <button type="button"
                                class="po-clear-product p-1 text-gray-400 hover:text-gray-600 transition"
                                title="Clear product"
                                style="{{ $selectedProductName !== '' ? '' : 'display: none;' }}"
                                onclick="clearPoProductSelection(this)">
                            <svg class="h-3.5 w-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12" />
                            </svg>
                        </button>
                        <button type="button"
                                class="po-dropdown-toggle p-1 text-gray-400 hover:text-gray-600 transition {{ $isBrandSelected ? '' : 'opacity-40 pointer-events-none' }}"
                                tabindex="-1"
                                {{ $isBrandSelected ? '' : 'disabled' }}
                                onclick="togglePoProductDropdown(this)">
                            <svg class="h-4 w-4 transform transition-transform" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7" />
                            </svg>
                        </button>
                    </div>
                </div>
            </div>
            <button type="button" class="self-start text-[10px] leading-none font-semibold text-indigo-600 hover:text-indigo-800" onclick="quickCreatePoProduct(this)">+ Create Product</button>
        </div>
        </div>
    </td>
    <td class="px-2 py-1.5 align-top">
        <input type="text" name="items[{{ $idx }}][batch_no]" list="po-batch-list-{{ $idx }}" class="po-batch-input block w-24 rounded-md border-gray-300 text-sm" placeholder="Optional" value="{{ $batchNo }}">
        <datalist id="po-batch-list-{{ $idx }}"></datalist>
    </td>
    <td class="px-2 py-1.5 align-top">
        <div class="flex flex-col gap-0.5">
            <select name="items[{{ $idx }}][uom_id]" class="po-uom block w-20 rounded-md border-gray-300 text-sm" required>
                @foreach($uoms as $u)
                    <option value="{{ $u->id }}" @selected((string) $uomId === (string) $u->id)>{{ $u->code }}</option>
                @endforeach
            </select>
            <button type="button" class="self-start text-[10px] leading-none font-semibold text-indigo-600 hover:text-indigo-800" onclick="quickCreatePoUom(this)">+ Create UOM</button>
        </div>
    </td>
    <td class="px-2 py-1.5 align-top"><input type="number" step="0.0001" name="items[{{ $idx }}][quantity]" class="block w-16 rounded-md border-gray-300 text-sm" value="{{ $quantity }}" required></td>
    <td class="px-2 py-1.5 align-top">
        <input type="number" step="0.01" min="0" name="items[{{ $idx }}][mrp]" class="po-mrp block w-24 rounded-md border-gray-300 text-sm" value="{{ $mrpValue }}" title="MRP">
    </td>
    <td class="px-2 py-1.5 align-top">
        <input type="number" step="0.01" min="0" name="items[{{ $idx }}][price_inclusive_tax]" class="po-price-inclusive block w-24 rounded-md border-gray-300 text-sm" value="{{ $priceInclusiveTax }}" title="Purchase Price Including GST">
    </td>
    <td class="px-2 py-1.5 align-top">
        <input type="number" step="0.01" name="items[{{ $idx }}][purchase_discount_percent]" class="po-purchase-discount block w-20 rounded-md border-gray-300 text-sm bg-slate-50" value="{{ $purchaseDiscountPercent }}" title="Purchase Discount %" readonly tabindex="-1">
    </td>
    <td class="px-2 py-1.5 align-top"><input type="number" step="0.0001" name="items[{{ $idx }}][unit_cost]" class="po-cost block w-24 rounded-md border-gray-300 text-sm" value="{{ $unitCost }}" required></td>
    <td class="px-2 py-1.5 align-top">
        <input type="number" step="0.01" min="0" max="100" name="items[{{ $idx }}][tax_percent]" class="po-tax block w-16 rounded-md border-gray-300 text-sm" value="{{ $taxPercent }}">
    </td>
    <td class="px-2 py-1.5 align-top po-cgst-cell">
        <input type="number" step="0.01" min="0" max="100" name="items[{{ $idx }}][cgst_percent]" class="po-cgst block w-16 rounded-md border-gray-300 text-sm" value="{{ $cgstPercent }}">
    </td>
    <td class="px-2 py-1.5 align-top po-sgst-cell">
        <input type="number" step="0.01" min="0" max="100" name="items[{{ $idx }}][sgst_percent]" class="po-sgst block w-16 rounded-md border-gray-300 text-sm" value="{{ $sgstPercent }}">
    </td>
    <td class="px-2 py-1.5 align-top po-igst-cell" style="display:none;">
        <input type="number" step="0.01" min="0" max="100" name="items[{{ $idx }}][igst_percent]" class="po-igst block w-16 rounded-md border-gray-300 text-sm" value="{{ $igstPercent }}">
    </td>
    <td class="px-2 py-1.5 align-middle text-right">
        <button type="button" onclick="removePoRow(this)" class="text-[11px] leading-none text-red-600 hover:text-red-800 po-remove-btn" @if(! $showRemove) style="display:none;" @endif>Remove</button>
    </td>
</tr>
