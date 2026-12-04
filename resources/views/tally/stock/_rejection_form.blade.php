@php
    $isIn = $type === \Tally\Inventory\StockTransactionType::RejectionIn;
    $isOut = $type === \Tally\Inventory\StockTransactionType::RejectionOut;
    $defaultLine = [
        'product_id' => '', 'godown_id' => '', 'uom_id' => '',
        'return_quantity' => '', 'accepted_quantity' => '', 'damaged_quantity' => '',
        'rate' => '', 'batch_number' => '', 'manufactured_on' => '', 'expires_on' => '',
        'serial_number' => '', 'item_condition' => '', 'stock_disposition' => $isIn ? 'hold_as_rejected' : '',
        'remarks' => '', 'available_rejected_quantity' => '',
    ];
    $rows = old('lines', array_fill(0, 3, $defaultLine));
    $conditions = ['good' => 'Good', 'damaged' => 'Damaged', 'mixed' => 'Mixed', 'defective' => 'Defective'];
    $dispositions = [
        'return_to_saleable' => 'Return to saleable',
        'hold_as_rejected' => 'Hold as rejected stock',
        'scrap' => 'Scrap / write-off',
    ];
@endphp

<div class="form-grid">
    <x-tally::form.field name="voucher_number" label="Voucher Number">
        <x-tally::form.input name="voucher_number" value="{{ old('voucher_number', $previewNumber ?? '') }}" maxlength="60" placeholder="Auto from Setup" />
        <p class="form-note" style="margin-top:4px">Auto from Setup (RJI/RJO). Override if series allows manual.</p>
    </x-form.field>

    <x-tally::form.field name="transaction_date" label="Date" required>
        <x-tally::form.input name="transaction_date" type="date" value="{{ old('transaction_date', $date) }}" required />
    </x-form.field>

    <x-tally::form.field name="party_id" label="{{ $isIn ? 'Customer / Party' : 'Supplier / Party' }}" required>
        <select name="party_id" id="rejection_party_id" class="input" required
                onchange="(function(sel){ var o=sel.options[sel.selectedIndex]; var h=document.getElementById('rejection_party_name'); if(h){ h.value=o&&o.value? (o.getAttribute('data-name')||'') : ''; } })(this)">
            <option value="">Select party</option>
            @foreach(($parties ?? []) as $party)
                <option value="{{ $party->id }}"
                        data-name="{{ $party->name }}"
                        @selected((string) old('party_id') === (string) $party->id)>
                    {{ $party->name }}
                </option>
            @endforeach
        </select>
        <input type="hidden" name="party_name" id="rejection_party_name" value="{{ old('party_name') }}">
        @error('party_id')<p class="field-error">{{ $message }}</p>@enderror
    </x-form.field>

    @if($isIn)
        <x-tally::form.field name="original_sales_invoice_no" label="Original Sales Invoice No.">
            <x-tally::form.input name="original_sales_invoice_no" value="{{ old('original_sales_invoice_no') }}" maxlength="80" />
        </x-form.field>
        <x-tally::form.field name="original_delivery_challan_no" label="Original Delivery Challan No.">
            <x-tally::form.input name="original_delivery_challan_no" value="{{ old('original_delivery_challan_no') }}" maxlength="80" />
        </x-form.field>
    @else
        <x-tally::form.field name="original_purchase_invoice_no" label="Original Purchase Invoice No.">
            <x-tally::form.input name="original_purchase_invoice_no" value="{{ old('original_purchase_invoice_no') }}" maxlength="80" />
        </x-form.field>
        <x-tally::form.field name="original_receipt_note_no" label="Original Receipt Note / GRN No.">
            <x-tally::form.input name="original_receipt_note_no" value="{{ old('original_receipt_note_no') }}" maxlength="80" />
        </x-form.field>
        <x-tally::form.field name="original_rejection_in_no" label="Original Rejection In No.">
            <x-tally::form.input name="original_rejection_in_no" value="{{ old('original_rejection_in_no') }}" maxlength="80" placeholder="If applicable" />
        </x-form.field>
    @endif

    <x-tally::form.field name="return_reference_no" label="Return Reference No.">
        <x-tally::form.input name="return_reference_no" value="{{ old('return_reference_no') }}" maxlength="80" />
    </x-form.field>

    <x-tally::form.field name="rejection_reason" label="Rejection Reason" required class="span-2">
        <x-tally::form.input name="rejection_reason" value="{{ old('rejection_reason') }}" maxlength="255" required />
        @error('rejection_reason')<p class="field-error">{{ $message }}</p>@enderror
    </x-form.field>

    <x-tally::form.field name="narration" label="Narration" class="span-2">
        <x-tally::form.input name="narration" value="{{ old('narration') }}" maxlength="1000" />
    </x-form.field>

    <x-tally::form.field name="attachment" label="Attachment">
        <input type="file" name="attachment" class="input" accept=".pdf,.jpg,.jpeg,.png,.webp,.doc,.docx">
    </x-form.field>
</div>

@foreach ($errors->getMessages() as $field => $messages)
    @if (str_starts_with((string) $field, 'lines'))
        @foreach ($messages as $message)
            <p class="field-error">{{ $message }}</p>
        @endforeach
    @endif
@endforeach

<div class="table-wrap" style="overflow-x:auto">
    <table class="data" id="rejection-lines-table">
        <thead>
            <tr>
                <th>Product *</th>
                <th>Godown *</th>
                @if($isOut)<th>Avail. Rejected</th>@endif
                <th>Return Qty *</th>
                <th>UOM *</th>
                <th>Rate *</th>
                <th class="money">Value</th>
                <th>Batch</th>
                <th>Mfg</th>
                <th>Expiry</th>
                <th>Serial</th>
                <th>Condition *</th>
                @if($isIn)
                    <th>Accepted Qty *</th>
                    <th>Damaged Qty *</th>
                    <th>Disposition *</th>
                @endif
                <th>Remarks</th>
            </tr>
        </thead>
        <tbody>
            @foreach ($rows as $index => $line)
                <tr data-line="{{ $index }}">
                    <td>
                        <select class="input" name="lines[{{ $index }}][product_id]" data-product required>
                            <option value="">Select</option>
                            @foreach ($products as $product)
                                <option value="{{ $product->id }}"
                                        data-uom="{{ $product->primaryUnit?->symbol ?? $product->primaryUnit?->name ?? 'PCS' }}"
                                        data-rate="{{ $product->selling_rate ?? $product->rate ?? '' }}"
                                        @selected((string) ($line['product_id'] ?? '') === (string) $product->id)>
                                    {{ $product->name }}
                                </option>
                            @endforeach
                        </select>
                    </td>
                    <td>
                        <select class="input" name="lines[{{ $index }}][godown_id]" data-godown required>
                            <option value="">Select</option>
                            @foreach ($godowns as $godown)
                                <option value="{{ $godown->id }}" @selected((string) ($line['godown_id'] ?? '') === (string) $godown->id)>{{ $godown->name }}</option>
                            @endforeach
                        </select>
                    </td>
                    @if($isOut)
                        <td><input class="input" data-available readonly value="{{ $line['available_rejected_quantity'] ?? '' }}" placeholder="—"></td>
                    @endif
                    <td>
                        <input class="input" data-qty name="lines[{{ $index }}][return_quantity]" value="{{ $line['return_quantity'] ?? $line['quantity'] ?? '' }}" required>
                        <input type="hidden" name="lines[{{ $index }}][quantity]" data-qty-mirror value="{{ $line['return_quantity'] ?? $line['quantity'] ?? '' }}">
                    </td>
                    <td>
                        <input class="input" name="lines[{{ $index }}][uom_label]" data-uom readonly value="{{ $line['uom_label'] ?? '' }}" placeholder="UOM">
                        <input type="hidden" name="lines[{{ $index }}][uom_id]" value="{{ $line['uom_id'] ?? '' }}">
                    </td>
                    <td><input class="input" data-rate name="lines[{{ $index }}][rate]" value="{{ $line['rate'] ?? '' }}" required></td>
                    <td class="money" data-line-amount>0.00</td>
                    <td><input class="input" name="lines[{{ $index }}][batch_number]" value="{{ $line['batch_number'] ?? '' }}" maxlength="40"></td>
                    <td><input class="input" type="date" name="lines[{{ $index }}][manufactured_on]" value="{{ $line['manufactured_on'] ?? '' }}"></td>
                    <td><input class="input" type="date" name="lines[{{ $index }}][expires_on]" value="{{ $line['expires_on'] ?? '' }}"></td>
                    <td><input class="input" name="lines[{{ $index }}][serial_number]" value="{{ $line['serial_number'] ?? '' }}" maxlength="60"></td>
                    <td>
                        <select class="input" name="lines[{{ $index }}][item_condition]" required>
                            <option value="">Select</option>
                            @foreach($conditions as $val => $label)
                                <option value="{{ $val }}" @selected(($line['item_condition'] ?? '') === $val)>{{ $label }}</option>
                            @endforeach
                        </select>
                    </td>
                    @if($isIn)
                        <td><input class="input" data-accepted name="lines[{{ $index }}][accepted_quantity]" value="{{ $line['accepted_quantity'] ?? '' }}" required></td>
                        <td><input class="input" data-damaged name="lines[{{ $index }}][damaged_quantity]" value="{{ $line['damaged_quantity'] ?? '' }}" required></td>
                        <td>
                            <select class="input" name="lines[{{ $index }}][stock_disposition]" required>
                                @foreach($dispositions as $val => $label)
                                    <option value="{{ $val }}" @selected(($line['stock_disposition'] ?? 'hold_as_rejected') === $val)>{{ $label }}</option>
                                @endforeach
                            </select>
                        </td>
                    @endif
                    <td><input class="input" name="lines[{{ $index }}][remarks]" value="{{ $line['remarks'] ?? '' }}" maxlength="500"></td>
                </tr>
            @endforeach
        </tbody>
        <tfoot>
            <tr>
                <td colspan="{{ $isOut ? 3 : 2 }}" class="text-right"><strong>Totals</strong></td>
                <td><strong data-total-return>0</strong></td>
                <td colspan="2"></td>
                <td class="money"><strong data-total-value>0.00</strong></td>
                @if($isIn)
                    <td colspan="4"></td>
                    <td><strong data-total-accepted>0</strong></td>
                    <td><strong data-total-damaged>0</strong></td>
                    <td colspan="2"></td>
                @else
                    <td colspan="6"></td>
                @endif
            </tr>
        </tfoot>
    </table>
</div>

<p class="form-note">
    @if($isIn)
        Rejection In receives goods from a customer. Accepted qty posts to saleable stock; damaged qty posts to rejected stock (or scrap if disposition is Scrap). Configure voucher numbers under Setup → Document Number Series (RJI).
    @else
        Rejection Out returns goods to a supplier and <strong>reduces rejected stock only</strong> — not unrestricted saleable stock. Configure numbers under Setup (RJO).
    @endif
</p>

<div class="form-actions" style="display:flex;gap:8px;flex-wrap:wrap;margin-top:16px">
    <button class="btn" type="submit" name="action" value="draft">Save Draft</button>
    <button class="btn btn-primary" type="submit" name="action" value="post">{{ $isIn ? 'Post Rejection In' : 'Post Rejection Out' }}</button>
    <a class="btn" data-esc href="{{ tally_route($type->routeName('index')) }}">Cancel</a>
</div>

<script>
(function () {
    const table = document.getElementById('rejection-lines-table');
    if (!table) return;
    const isOut = {{ $isOut ? 'true' : 'false' }};
    const rejectedQtyUrl = @js($rejectedQtyUrl ?? '');

    function num(v) {
        const n = parseFloat(String(v ?? '').replace(/,/g, ''));
        return Number.isFinite(n) ? n : 0;
    }

    function paint() {
        let totalReturn = 0, totalAccepted = 0, totalDamaged = 0, totalValue = 0;
        table.querySelectorAll('tbody tr').forEach(function (row) {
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

    table.addEventListener('input', paint);
    table.addEventListener('change', function (e) {
        const row = e.target.closest('tr');
        if (!row) return;
        if (e.target.matches('[data-product]')) {
            const opt = e.target.options[e.target.selectedIndex];
            const uom = row.querySelector('[data-uom]');
            const rate = row.querySelector('[data-rate]');
            if (uom) uom.value = opt?.getAttribute('data-uom') || '';
            if (rate && !rate.value) rate.value = opt?.getAttribute('data-rate') || '';
        }
        if (e.target.matches('[data-product], [data-godown]')) {
            fetchRejected(row);
        }
        paint();
    });
    paint();
})();
</script>
