@php
    $isIn = $type === \Tally\Inventory\StockTransactionType::RejectionIn;
    $isOut = $type === \Tally\Inventory\StockTransactionType::RejectionOut;
    $defaultLine = [
        'product_id' => '', 'godown_id' => '', 'uom_id' => '',
        'return_quantity' => '', 'accepted_quantity' => '', 'damaged_quantity' => '',
        'rate' => '', 'batch_number' => '', 'manufactured_on' => '', 'expires_on' => '',
        'serial_number' => '', 'item_condition' => '', 'stock_disposition' => $isIn ? 'hold_as_rejected' : '',
        'remarks' => '', 'available_rejected_quantity' => '', 'uom_label' => '',
    ];
    $rows = old('lines', array_fill(0, 1, $defaultLine));
    $conditions = ['good' => 'Good', 'damaged' => 'Damaged', 'mixed' => 'Mixed', 'defective' => 'Defective'];
    $dispositions = [
        'return_to_saleable' => 'Return to saleable',
        'hold_as_rejected' => 'Hold as rejected stock',
        'scrap' => 'Scrap / write-off',
    ];
    $fieldClass = 'block w-full rounded-lg border-gray-300 text-sm focus:border-indigo-500 focus:ring-indigo-500';
    $labelClass = 'block text-xs font-semibold text-slate-700 tracking-wider mb-1';
    $cellInput = 'block w-full h-9 px-2.5 text-xs rounded-md border-gray-300 shadow-sm focus:border-indigo-500 focus:ring-1 focus:ring-indigo-500 bg-white';
    $colCount = 8 + ($isOut ? 1 : 0) + ($isIn ? 3 : 0); // product..actions (+ avail) (+ in cols)
@endphp

@extends('layouts.dms')
@section('title', 'New '.$type->label())

@section('content')
<div class="space-y-4">
    <x-ui.page-header :title="'New '.$type->label()">
        <x-slot name="actions">
            <x-ui.button variant="secondary" :href="tally_route($type->routeName('index'))">Back</x-ui.button>
        </x-slot>
    </x-ui.page-header>

    @if ($errors->any())
        <div class="rounded-lg border border-rose-200 bg-rose-50 px-4 py-3 text-sm text-rose-700" role="alert">
            {{ $errors->first() }}
        </div>
    @endif

    <x-ui.card :padding="false">
        <div class="px-4 pt-4 pb-3 border-b border-slate-100 flex items-center justify-between gap-3 flex-wrap">
            <div>
                <h2 class="text-sm font-bold text-slate-800 tracking-wider">{{ $type->label() }}</h2>
                <p class="text-xs text-slate-500 mt-0.5">
                    {{ $company->name }} · {{ $branch->code }} · {{ $year->name }}
                </p>
            </div>
            <span class="px-2.5 py-1 rounded-full text-[10px] font-semibold border
                {{ $isIn ? 'bg-amber-50 text-amber-700 border-amber-200' : 'bg-rose-50 text-rose-700 border-rose-200' }}">
                {{ $isIn ? 'Customer return → stock' : 'Return to supplier (rejected pool)' }}
            </span>
        </div>

        <form method="POST" action="{{ tally_route($type->routeName('store')) }}" enctype="multipart/form-data" class="space-y-0">
            @csrf

            <div class="px-4 py-4 grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-4">
                <div>
                    <label class="{{ $labelClass }}">Voucher Number</label>
                    <input type="text" name="voucher_number" maxlength="60"
                           value="{{ old('voucher_number', $previewNumber ?? '') }}"
                           placeholder="Auto from Setup"
                           class="{{ $fieldClass }}">
                    <p class="text-[11px] text-slate-500 mt-1">Auto from Setup ({{ $isIn ? 'RJI' : 'RJO' }}). Override if series allows manual.</p>
                </div>

                <div>
                    <label class="{{ $labelClass }}">Date <span class="text-rose-500">*</span></label>
                    <input type="date" name="transaction_date" required
                           value="{{ old('transaction_date', $date) }}"
                           class="{{ $fieldClass }}">
                    @error('transaction_date')<p class="text-xs text-rose-600 mt-1">{{ $message }}</p>@enderror
                </div>

                <div>
                    <label class="{{ $labelClass }}">{{ $isIn ? 'Customer / Party' : 'Supplier / Party' }} <span class="text-rose-500">*</span></label>
                    <select name="party_id" id="rejection_party_id" required class="{{ $fieldClass }}"
                            onchange="(function(sel){ var o=sel.options[sel.selectedIndex]; var h=document.getElementById('rejection_party_name'); if(h){ h.value=o&&o.value? (o.getAttribute('data-name')||'') : ''; } })(this)">
                        <option value="">Select party...</option>
                        @foreach(($parties ?? []) as $party)
                            <option value="{{ $party->id }}"
                                    data-name="{{ $party->name }}"
                                    @selected((string) old('party_id') === (string) $party->id)>
                                {{ $party->name }}
                            </option>
                        @endforeach
                    </select>
                    <input type="hidden" name="party_name" id="rejection_party_name" value="{{ old('party_name') }}">
                    @error('party_id')<p class="text-xs text-rose-600 mt-1">{{ $message }}</p>@enderror
                </div>

                @if($isIn)
                    <div>
                        <label class="{{ $labelClass }}">Original Sales Invoice No.</label>
                        <input type="text" name="original_sales_invoice_no" maxlength="80"
                               value="{{ old('original_sales_invoice_no') }}" class="{{ $fieldClass }}">
                    </div>
                    <div>
                        <label class="{{ $labelClass }}">Original Delivery Challan No.</label>
                        <input type="text" name="original_delivery_challan_no" maxlength="80"
                               value="{{ old('original_delivery_challan_no') }}" class="{{ $fieldClass }}">
                    </div>
                @else
                    <div>
                        <label class="{{ $labelClass }}">Original Purchase Invoice No.</label>
                        <input type="text" name="original_purchase_invoice_no" maxlength="80"
                               value="{{ old('original_purchase_invoice_no') }}" class="{{ $fieldClass }}">
                    </div>
                    <div>
                        <label class="{{ $labelClass }}">Original Receipt Note / GRN No.</label>
                        <input type="text" name="original_receipt_note_no" maxlength="80"
                               value="{{ old('original_receipt_note_no') }}" class="{{ $fieldClass }}">
                    </div>
                    <div>
                        <label class="{{ $labelClass }}">Original Rejection In No.</label>
                        <input type="text" name="original_rejection_in_no" maxlength="80"
                               value="{{ old('original_rejection_in_no') }}"
                               placeholder="If applicable" class="{{ $fieldClass }}">
                    </div>
                @endif

                <div>
                    <label class="{{ $labelClass }}">Return Reference No.</label>
                    <input type="text" name="return_reference_no" maxlength="80"
                           value="{{ old('return_reference_no') }}" class="{{ $fieldClass }}">
                </div>

                <div class="md:col-span-2">
                    <label class="{{ $labelClass }}">Rejection Reason <span class="text-rose-500">*</span></label>
                    <input type="text" name="rejection_reason" maxlength="255" required
                           value="{{ old('rejection_reason') }}" class="{{ $fieldClass }}">
                    @error('rejection_reason')<p class="text-xs text-rose-600 mt-1">{{ $message }}</p>@enderror
                </div>

                <div class="md:col-span-2 lg:col-span-3">
                    <label class="{{ $labelClass }}">Narration</label>
                    <input type="text" name="narration" maxlength="1000"
                           value="{{ old('narration') }}" class="{{ $fieldClass }}">
                </div>

                <div>
                    <label class="{{ $labelClass }}">Attachment</label>
                    <input type="file" name="attachment" accept=".pdf,.jpg,.jpeg,.png,.webp,.doc,.docx"
                           class="block w-full text-sm text-slate-600 file:mr-3 file:rounded-lg file:border-0 file:bg-slate-100 file:px-3 file:py-2 file:text-xs file:font-semibold file:text-slate-700 hover:file:bg-slate-200">
                </div>
            </div>

            @foreach ($errors->getMessages() as $field => $messages)
                @if (str_starts_with((string) $field, 'lines'))
                    @foreach ($messages as $message)
                        <p class="px-4 text-xs text-rose-600">{{ $message }}</p>
                    @endforeach
                @endif
            @endforeach

            <div class="px-4 pb-3 flex items-center justify-between gap-2">
                <p class="text-xs font-semibold text-slate-600 tracking-wider uppercase">Line Items</p>
                <button type="button" id="rejection-add-line"
                        class="inline-flex items-center gap-1 rounded-lg bg-indigo-50 px-3 py-1.5 text-xs font-semibold text-indigo-700 hover:bg-indigo-100 transition">
                    + Add Item
                </button>
            </div>

            <div class="px-4 pb-4">
                <div class="overflow-hidden rounded-xl border border-gray-200 bg-white shadow-sm">
                    <div class="overflow-x-auto">
                        <table class="min-w-full text-left text-xs" id="rejection-lines-table">
                            <thead class="bg-gray-100 text-gray-600 border-b border-gray-200">
                                <tr class="text-[11px] font-semibold tracking-wider uppercase">
                                    <th class="px-3 py-3 min-w-[220px]">Product *</th>
                                    <th class="px-3 py-3 w-20 text-center">Unit</th>
                                    <th class="px-3 py-3 min-w-[140px]">Godown *</th>
                                    @if($isOut)
                                        <th class="px-3 py-3 w-28 text-right">Avail.</th>
                                    @endif
                                    <th class="px-3 py-3 w-28 text-right">Qty *</th>
                                    <th class="px-3 py-3 w-28 text-right">Rate *</th>
                                    <th class="px-3 py-3 w-28 text-right">Value</th>
                                    <th class="px-3 py-3 min-w-[120px]">Condition *</th>
                                    @if($isIn)
                                        <th class="px-3 py-3 w-28 text-right">Accepted *</th>
                                        <th class="px-3 py-3 w-28 text-right">Damaged *</th>
                                        <th class="px-3 py-3 min-w-[150px]">Disposition *</th>
                                    @endif
                                    <th class="px-3 py-3 w-12"></th>
                                </tr>
                            </thead>
                            <tbody class="bg-white" id="rejection-lines-body">
                                @foreach ($rows as $index => $line)
                                    @php
                                        $selectedProduct = $products->firstWhere('id', (int) ($line['product_id'] ?? 0));
                                        $uomLabel = $line['uom_label']
                                            ?? ($selectedProduct?->primaryUnit?->symbol ?? $selectedProduct?->primaryUnit?->name ?? '');
                                        $uomId = $line['uom_id'] ?? ($selectedProduct?->primary_unit_id ?? '');
                                    @endphp
                                    <tr class="border-t border-gray-100 align-middle" data-line-group="{{ $index }}" data-line-main>
                                        <td class="px-3 py-2.5">
                                            <select name="lines[{{ $index }}][product_id]" data-product required
                                                    class="{{ $cellInput }} font-medium text-slate-800">
                                                <option value="">Select product...</option>
                                                @foreach ($products as $product)
                                                    <option value="{{ $product->id }}"
                                                            data-uom-id="{{ $product->primary_unit_id }}"
                                                            data-uom="{{ $product->primaryUnit?->symbol ?? $product->primaryUnit?->name ?? 'PCS' }}"
                                                            data-rate="{{ $isIn ? ($product->sales_rate ?? '') : ($product->purchase_rate ?? $product->sales_rate ?? '') }}"
                                                            @selected((string) ($line['product_id'] ?? '') === (string) $product->id)>
                                                        {{ $product->name }}
                                                    </option>
                                                @endforeach
                                            </select>
                                        </td>
                                        <td class="px-3 py-2.5 text-center">
                                            <input type="hidden" name="lines[{{ $index }}][uom_id]" data-uom-id value="{{ $uomId }}">
                                            <input type="hidden" name="lines[{{ $index }}][uom_label]" data-uom-label value="{{ $uomLabel }}">
                                            <span data-uom-display
                                                  class="inline-flex items-center justify-center min-w-[3.5rem] h-9 px-2 text-xs font-semibold text-slate-700 bg-gray-100 border border-gray-200 rounded-md select-none"
                                                  title="Auto from product">{{ $uomLabel !== '' ? $uomLabel : '—' }}</span>
                                        </td>
                                        <td class="px-3 py-2.5">
                                            <select name="lines[{{ $index }}][godown_id]" data-godown required class="{{ $cellInput }}">
                                                <option value="">Select...</option>
                                                @foreach ($godowns as $godown)
                                                    <option value="{{ $godown->id }}" @selected((string) ($line['godown_id'] ?? '') === (string) $godown->id)>{{ $godown->name }}</option>
                                                @endforeach
                                            </select>
                                        </td>
                                        @if($isOut)
                                            <td class="px-3 py-2.5">
                                                <input data-available readonly
                                                       value="{{ $line['available_rejected_quantity'] ?? '' }}"
                                                       placeholder="—"
                                                       class="block w-full h-9 px-2.5 text-xs font-mono text-right rounded-md border-gray-200 bg-gray-50 text-slate-600 cursor-not-allowed">
                                            </td>
                                        @endif
                                        <td class="px-3 py-2.5">
                                            <input type="number" step="0.0001" min="0.0001" data-qty required
                                                   name="lines[{{ $index }}][return_quantity]"
                                                   value="{{ $line['return_quantity'] ?? $line['quantity'] ?? '' }}"
                                                   class="{{ $cellInput }} font-mono text-right">
                                            <input type="hidden" name="lines[{{ $index }}][quantity]" data-qty-mirror
                                                   value="{{ $line['return_quantity'] ?? $line['quantity'] ?? '' }}">
                                        </td>
                                        <td class="px-3 py-2.5">
                                            <input type="number" step="0.01" min="0" data-rate required
                                                   name="lines[{{ $index }}][rate]"
                                                   value="{{ $line['rate'] ?? '' }}"
                                                   class="{{ $cellInput }} font-mono text-right font-semibold text-slate-900">
                                        </td>
                                        <td class="px-3 py-2.5 text-right">
                                            <span class="inline-flex items-center justify-end h-9 font-mono text-xs font-semibold text-slate-800" data-line-amount>0.00</span>
                                        </td>
                                        <td class="px-3 py-2.5">
                                            <select name="lines[{{ $index }}][item_condition]" required class="{{ $cellInput }}">
                                                <option value="">Select...</option>
                                                @foreach($conditions as $val => $condLabel)
                                                    <option value="{{ $val }}" @selected(($line['item_condition'] ?? '') === $val)>{{ $condLabel }}</option>
                                                @endforeach
                                            </select>
                                        </td>
                                        @if($isIn)
                                            <td class="px-3 py-2.5">
                                                <input type="number" step="0.0001" min="0" data-accepted required
                                                       name="lines[{{ $index }}][accepted_quantity]"
                                                       value="{{ $line['accepted_quantity'] ?? '' }}"
                                                       class="{{ $cellInput }} font-mono text-right">
                                            </td>
                                            <td class="px-3 py-2.5">
                                                <input type="number" step="0.0001" min="0" data-damaged required
                                                       name="lines[{{ $index }}][damaged_quantity]"
                                                       value="{{ $line['damaged_quantity'] ?? '' }}"
                                                       class="{{ $cellInput }} font-mono text-right">
                                            </td>
                                            <td class="px-3 py-2.5">
                                                <select name="lines[{{ $index }}][stock_disposition]" required class="{{ $cellInput }}">
                                                    @foreach($dispositions as $val => $dispLabel)
                                                        <option value="{{ $val }}" @selected(($line['stock_disposition'] ?? 'hold_as_rejected') === $val)>{{ $dispLabel }}</option>
                                                    @endforeach
                                                </select>
                                            </td>
                                        @endif
                                        <td class="px-2 py-2.5 text-center">
                                            <button type="button" data-remove-line
                                                    class="inline-flex items-center justify-center w-8 h-8 rounded-md text-gray-400 hover:text-rose-600 hover:bg-rose-50 transition"
                                                    title="Remove line">&times;</button>
                                        </td>
                                    </tr>
                                    <tr class="bg-gray-50/80 border-b border-gray-200" data-line-group="{{ $index }}" data-line-detail>
                                        <td colspan="{{ $colCount }}" class="px-3 py-2.5">
                                            <div class="grid grid-cols-2 md:grid-cols-3 lg:grid-cols-5 gap-2">
                                                <div>
                                                    <label class="block text-[10px] font-semibold text-gray-500 mb-1">Batch</label>
                                                    <input type="text" name="lines[{{ $index }}][batch_number]"
                                                           value="{{ $line['batch_number'] ?? '' }}" maxlength="40"
                                                           class="{{ $cellInput }}">
                                                </div>
                                                <div>
                                                    <label class="block text-[10px] font-semibold text-gray-500 mb-1">Serial</label>
                                                    <input type="text" name="lines[{{ $index }}][serial_number]"
                                                           value="{{ $line['serial_number'] ?? '' }}" maxlength="60"
                                                           class="{{ $cellInput }} font-mono">
                                                </div>
                                                <div>
                                                    <label class="block text-[10px] font-semibold text-gray-500 mb-1">Mfg Date</label>
                                                    <input type="date" name="lines[{{ $index }}][manufactured_on]"
                                                           value="{{ $line['manufactured_on'] ?? '' }}"
                                                           class="{{ $cellInput }}">
                                                </div>
                                                <div>
                                                    <label class="block text-[10px] font-semibold text-gray-500 mb-1">Expiry</label>
                                                    <input type="date" name="lines[{{ $index }}][expires_on]"
                                                           value="{{ $line['expires_on'] ?? '' }}"
                                                           class="{{ $cellInput }}">
                                                </div>
                                                <div class="col-span-2 md:col-span-3 lg:col-span-1">
                                                    <label class="block text-[10px] font-semibold text-gray-500 mb-1">Remarks</label>
                                                    <input type="text" name="lines[{{ $index }}][remarks]"
                                                           value="{{ $line['remarks'] ?? '' }}" maxlength="500"
                                                           class="{{ $cellInput }}">
                                                </div>
                                            </div>
                                        </td>
                                    </tr>
                                @endforeach
                            </tbody>
                            <tfoot class="bg-gray-100 border-t border-gray-200">
                                <tr class="text-xs font-semibold text-gray-700">
                                    <td colspan="{{ $isOut ? 4 : 3 }}" class="px-3 py-3 text-right tracking-wider uppercase text-[11px] text-gray-500">Totals</td>
                                    <td class="px-3 py-3 text-right font-mono"><span data-total-return>0</span></td>
                                    <td></td>
                                    <td class="px-3 py-3 text-right font-mono"><span data-total-value>0.00</span></td>
                                    <td></td>
                                    @if($isIn)
                                        <td class="px-3 py-3 text-right font-mono"><span data-total-accepted>0</span></td>
                                        <td class="px-3 py-3 text-right font-mono"><span data-total-damaged>0</span></td>
                                        <td colspan="2"></td>
                                    @else
                                        <td></td>
                                    @endif
                                </tr>
                            </tfoot>
                        </table>
                    </div>
                </div>
            </div>

            <div class="px-4 py-4 flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3 border-t border-slate-100">
                <p class="text-xs text-slate-500">
                    @if($isIn)
                        Accepted qty posts to saleable stock; damaged qty posts to rejected stock (or scrap if disposition is Scrap). Unit is taken from the product master.
                    @else
                        Reduces rejected stock only — not unrestricted saleable stock. Unit is taken from the product master.
                    @endif
                </p>
                <div class="flex items-center justify-end gap-2">
                    <x-ui.button variant="secondary" :href="tally_route($type->routeName('index'))">Cancel</x-ui.button>
                    <x-ui.button type="submit" name="action" value="draft" variant="secondary">Save Draft</x-ui.button>
                    <x-ui.button type="submit" name="action" value="post" variant="primary">
                        {{ $isIn ? 'Post Rejection In' : 'Post Rejection Out' }}
                    </x-ui.button>
                </div>
            </div>
        </form>
    </x-ui.card>
</div>

@php
    $productOptionsHtml = '';
    foreach ($products as $product) {
        $uom = e($product->primaryUnit?->symbol ?? $product->primaryUnit?->name ?? 'PCS');
        $rate = e($isIn ? ($product->sales_rate ?? '') : ($product->purchase_rate ?? $product->sales_rate ?? ''));
        $productOptionsHtml .= '<option value="'.e($product->id).'" data-uom-id="'.e($product->primary_unit_id).'" data-uom="'.$uom.'" data-rate="'.$rate.'">'.e($product->name).'</option>';
    }
    $godownOptionsHtml = '';
    foreach ($godowns as $godown) {
        $godownOptionsHtml .= '<option value="'.e($godown->id).'">'.e($godown->name).'</option>';
    }
    $conditionOptionsHtml = '';
    foreach ($conditions as $val => $condLabel) {
        $conditionOptionsHtml .= '<option value="'.e($val).'">'.e($condLabel).'</option>';
    }
    $dispositionOptionsHtml = '';
    foreach ($dispositions as $val => $dispLabel) {
        $selected = $val === 'hold_as_rejected' ? ' selected' : '';
        $dispositionOptionsHtml .= '<option value="'.e($val).'"'.$selected.'>'.e($dispLabel).'</option>';
    }
@endphp

@push('scripts')
<script>
(function () {
    const table = document.getElementById('rejection-lines-table');
    const body = document.getElementById('rejection-lines-body');
    const addBtn = document.getElementById('rejection-add-line');
    if (!table || !body) return;

    const isOut = {{ $isOut ? 'true' : 'false' }};
    const isIn = {{ $isIn ? 'true' : 'false' }};
    const colCount = {{ $colCount }};
    const rejectedQtyUrl = @js($rejectedQtyUrl ?? '');
    const productOptions = @js($productOptionsHtml);
    const godownOptions = @js($godownOptionsHtml);
    const conditionOptions = @js($conditionOptionsHtml);
    const dispositionOptions = @js($dispositionOptionsHtml);
    const cellInput = 'block w-full h-9 px-2.5 text-xs rounded-md border-gray-300 shadow-sm focus:border-indigo-500 focus:ring-1 focus:ring-indigo-500 bg-white';
    let lineIndex = body.querySelectorAll('[data-line-main]').length;

    function num(v) {
        const n = parseFloat(String(v ?? '').replace(/,/g, ''));
        return Number.isFinite(n) ? n : 0;
    }

    function mainRows() {
        return body.querySelectorAll('[data-line-main]');
    }

    function groupRows(groupId) {
        return body.querySelectorAll('[data-line-group="' + groupId + '"]');
    }

    function applyProductUom(row) {
        const select = row.querySelector('[data-product]');
        const opt = select?.options?.[select.selectedIndex];
        const uomId = opt?.getAttribute('data-uom-id') || '';
        const uomLabel = opt?.getAttribute('data-uom') || '';
        const rateVal = opt?.getAttribute('data-rate') || '';

        const uomIdInput = row.querySelector('[data-uom-id]');
        const uomLabelInput = row.querySelector('[data-uom-label]');
        const uomDisplay = row.querySelector('[data-uom-display]');
        const rateInput = row.querySelector('[data-rate]');

        if (uomIdInput) uomIdInput.value = uomId;
        if (uomLabelInput) uomLabelInput.value = uomLabel;
        if (uomDisplay) uomDisplay.textContent = uomLabel || '—';
        if (rateInput && !rateInput.value && rateVal) rateInput.value = rateVal;
    }

    function paint() {
        let totalReturn = 0, totalAccepted = 0, totalDamaged = 0, totalValue = 0;
        mainRows().forEach(function (row) {
            const qty = num(row.querySelector('[data-qty]')?.value);
            const rate = num(row.querySelector('[data-rate]')?.value);
            const accepted = num(row.querySelector('[data-accepted]')?.value);
            const damaged = num(row.querySelector('[data-damaged]')?.value);
            const value = qty * rate;
            const cell = row.querySelector('[data-line-amount]');
            if (cell) cell.textContent = value.toFixed(2);
            const mirror = row.querySelector('[data-qty-mirror]');
            if (mirror) mirror.value = row.querySelector('[data-qty]')?.value || '';
            totalReturn += qty;
            totalAccepted += accepted;
            totalDamaged += damaged;
            totalValue += value;
        });
        const tr = table.querySelector('[data-total-return]');
        const tv = table.querySelector('[data-total-value]');
        const ta = table.querySelector('[data-total-accepted]');
        const td = table.querySelector('[data-total-damaged]');
        if (tr) tr.textContent = totalReturn.toFixed(4).replace(/\.?0+$/, '') || '0';
        if (tv) tv.textContent = totalValue.toFixed(2);
        if (ta) ta.textContent = totalAccepted.toFixed(4).replace(/\.?0+$/, '') || '0';
        if (td) td.textContent = totalDamaged.toFixed(4).replace(/\.?0+$/, '') || '0';
    }

    async function fetchRejected(row) {
        if (!isOut || !rejectedQtyUrl) return;
        const productId = row.querySelector('[data-product]')?.value;
        const godownId = row.querySelector('[data-godown]')?.value;
        const avail = row.querySelector('[data-available]');
        if (!productId || !godownId || !avail) return;
        try {
            const url = new URL(rejectedQtyUrl, window.location.origin);
            url.searchParams.set('product_id', productId);
            url.searchParams.set('godown_id', godownId);
            const res = await fetch(url.toString(), { headers: { 'Accept': 'application/json' } });
            const data = await res.json();
            avail.value = data.quantity ?? '0';
        } catch (e) {
            avail.value = '';
        }
    }

    function reindexNames() {
        const mains = Array.from(mainRows());
        mains.forEach(function (main, index) {
            const groupId = main.getAttribute('data-line-group');
            groupRows(groupId).forEach(function (row) {
                row.setAttribute('data-line-group', String(index));
                row.querySelectorAll('[name]').forEach(function (el) {
                    el.name = el.name.replace(/lines\[\d+]/g, 'lines[' + index + ']');
                });
            });
        });
        lineIndex = mains.length;
    }

    function clearGroup(main) {
        const groupId = main.getAttribute('data-line-group');
        groupRows(groupId).forEach(function (row) {
            row.querySelectorAll('input, select').forEach(function (el) {
                if (el.type === 'hidden' && (el.hasAttribute('data-qty-mirror') || el.hasAttribute('data-uom-id') || el.hasAttribute('data-uom-label'))) {
                    el.value = '';
                    return;
                }
                if (el.tagName === 'SELECT') {
                    if (el.name && el.name.includes('stock_disposition')) {
                        el.value = 'hold_as_rejected';
                    } else {
                        el.selectedIndex = 0;
                    }
                } else if (el.type !== 'hidden') {
                    el.value = '';
                }
            });
        });
        const display = main.querySelector('[data-uom-display]');
        if (display) display.textContent = '—';
        paint();
    }

    function buildGroup(index) {
        const availCol = isOut
            ? `<td class="px-3 py-2.5">
                    <input data-available readonly placeholder="—"
                           class="block w-full h-9 px-2.5 text-xs font-mono text-right rounded-md border-gray-200 bg-gray-50 text-slate-600 cursor-not-allowed">
               </td>`
            : '';
        const inCols = isIn
            ? `<td class="px-3 py-2.5">
                    <input type="number" step="0.0001" min="0" data-accepted required name="lines[${index}][accepted_quantity]" class="${cellInput} font-mono text-right">
               </td>
               <td class="px-3 py-2.5">
                    <input type="number" step="0.0001" min="0" data-damaged required name="lines[${index}][damaged_quantity]" class="${cellInput} font-mono text-right">
               </td>
               <td class="px-3 py-2.5">
                    <select name="lines[${index}][stock_disposition]" required class="${cellInput}">${dispositionOptions}</select>
               </td>`
            : '';

        return `
        <tr class="border-t border-gray-100 align-middle" data-line-group="${index}" data-line-main>
            <td class="px-3 py-2.5">
                <select name="lines[${index}][product_id]" data-product required class="${cellInput} font-medium text-slate-800">
                    <option value="">Select product...</option>
                    ${productOptions}
                </select>
            </td>
            <td class="px-3 py-2.5 text-center">
                <input type="hidden" name="lines[${index}][uom_id]" data-uom-id value="">
                <input type="hidden" name="lines[${index}][uom_label]" data-uom-label value="">
                <span data-uom-display class="inline-flex items-center justify-center min-w-[3.5rem] h-9 px-2 text-xs font-semibold text-slate-700 bg-gray-100 border border-gray-200 rounded-md select-none" title="Auto from product">—</span>
            </td>
            <td class="px-3 py-2.5">
                <select name="lines[${index}][godown_id]" data-godown required class="${cellInput}">
                    <option value="">Select...</option>
                    ${godownOptions}
                </select>
            </td>
            ${availCol}
            <td class="px-3 py-2.5">
                <input type="number" step="0.0001" min="0.0001" data-qty required name="lines[${index}][return_quantity]" class="${cellInput} font-mono text-right">
                <input type="hidden" name="lines[${index}][quantity]" data-qty-mirror value="">
            </td>
            <td class="px-3 py-2.5">
                <input type="number" step="0.01" min="0" data-rate required name="lines[${index}][rate]" class="${cellInput} font-mono text-right font-semibold text-slate-900">
            </td>
            <td class="px-3 py-2.5 text-right">
                <span class="inline-flex items-center justify-end h-9 font-mono text-xs font-semibold text-slate-800" data-line-amount>0.00</span>
            </td>
            <td class="px-3 py-2.5">
                <select name="lines[${index}][item_condition]" required class="${cellInput}">
                    <option value="">Select...</option>
                    ${conditionOptions}
                </select>
            </td>
            ${inCols}
            <td class="px-2 py-2.5 text-center">
                <button type="button" data-remove-line class="inline-flex items-center justify-center w-8 h-8 rounded-md text-gray-400 hover:text-rose-600 hover:bg-rose-50 transition" title="Remove line">&times;</button>
            </td>
        </tr>
        <tr class="bg-gray-50/80 border-b border-gray-200" data-line-group="${index}" data-line-detail>
            <td colspan="${colCount}" class="px-3 py-2.5">
                <div class="grid grid-cols-2 md:grid-cols-3 lg:grid-cols-5 gap-2">
                    <div>
                        <label class="block text-[10px] font-semibold text-gray-500 mb-1">Batch</label>
                        <input type="text" name="lines[${index}][batch_number]" maxlength="40" class="${cellInput}">
                    </div>
                    <div>
                        <label class="block text-[10px] font-semibold text-gray-500 mb-1">Serial</label>
                        <input type="text" name="lines[${index}][serial_number]" maxlength="60" class="${cellInput} font-mono">
                    </div>
                    <div>
                        <label class="block text-[10px] font-semibold text-gray-500 mb-1">Mfg Date</label>
                        <input type="date" name="lines[${index}][manufactured_on]" class="${cellInput}">
                    </div>
                    <div>
                        <label class="block text-[10px] font-semibold text-gray-500 mb-1">Expiry</label>
                        <input type="date" name="lines[${index}][expires_on]" class="${cellInput}">
                    </div>
                    <div class="col-span-2 md:col-span-3 lg:col-span-1">
                        <label class="block text-[10px] font-semibold text-gray-500 mb-1">Remarks</label>
                        <input type="text" name="lines[${index}][remarks]" maxlength="500" class="${cellInput}">
                    </div>
                </div>
            </td>
        </tr>`;
    }

    if (addBtn) {
        addBtn.addEventListener('click', function () {
            body.insertAdjacentHTML('beforeend', buildGroup(lineIndex++));
            paint();
        });
    }

    body.addEventListener('click', function (e) {
        const btn = e.target.closest('[data-remove-line]');
        if (!btn) return;
        const main = btn.closest('[data-line-main]');
        if (!main) return;
        if (mainRows().length <= 1) {
            clearGroup(main);
            return;
        }
        const groupId = main.getAttribute('data-line-group');
        groupRows(groupId).forEach(function (row) { row.remove(); });
        reindexNames();
        paint();
    });

    table.addEventListener('input', paint);
    table.addEventListener('change', function (e) {
        const row = e.target.closest('[data-line-main]');
        if (!row) return;
        if (e.target.matches('[data-product]')) {
            applyProductUom(row);
            fetchRejected(row);
        }
        if (e.target.matches('[data-godown]')) {
            fetchRejected(row);
        }
        paint();
    });

    mainRows().forEach(function (row) {
        const product = row.querySelector('[data-product]');
        if (product && product.value) applyProductUom(row);
    });
    paint();
})();
</script>
@endpush
@endsection
