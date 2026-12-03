<?php

namespace App\Domains\Sales\Services;

use App\Domains\Master\Models\Customer;
use App\Domains\Master\Models\Product;
use App\Domains\Organization\Models\Company;
use App\Domains\Sales\Models\Invoice;
use App\Domains\Sales\Models\InvoiceItem;
use App\Domains\Sales\Models\ProformaInvoice;
use App\Domains\Sales\Models\ProformaInvoiceItem;
use App\Models\User;
use App\Support\DocumentNumberService;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class ProformaInvoiceService
{
    public function __construct(
        protected DocumentNumberService $documentNumberService,
    ) {}

    public function create(array $data, User $actor): ProformaInvoice
    {
        return DB::transaction(function () use ($data, $actor) {
            $customer = Customer::query()->findOrFail($data['customer_id']);
            $company = Company::query()->find($data['company_id'] ?? $actor->company_id)
                ?? Company::resolveCurrent()
                ?? Company::query()->first();

            $companyId = $company?->id ?? $actor->company_id ?? $customer->company_id;
            $taxType = $this->resolveTaxType($data['tax_type'] ?? null, $data['place_of_supply_state'] ?? $customer->state, $company?->state);
            $priceType = $data['price_type'] ?? 'exclusive';

            $calculated = $this->computeLinesAndTotals(
                $data['items'] ?? [],
                $taxType,
                $priceType,
                $data['universal_discount_type'] ?? null,
                (float) ($data['universal_discount_value'] ?? 0),
                array_key_exists('round_off', $data) && $data['round_off'] !== null && $data['round_off'] !== ''
                    ? (float) $data['round_off']
                    : null
            );

            $proformaNo = $this->documentNumberService->nextDocument('PI', null, $companyId);

            $proforma = ProformaInvoice::create([
                'company_id' => $companyId,
                'proforma_no' => $proformaNo,
                'customer_id' => $customer->id,
                'salesperson_id' => $data['salesperson_id'] ?? $actor->id,
                'invoice_date' => $data['invoice_date'],
                'valid_until' => $data['valid_until'] ?? null,
                'price_type' => $priceType,
                'tax_type' => $taxType,
                'status' => in_array($data['status'] ?? 'draft', [ProformaInvoice::STATUS_DRAFT, ProformaInvoice::STATUS_ISSUED], true)
                    ? ($data['status'] ?? 'draft')
                    : ProformaInvoice::STATUS_DRAFT,
                'subtotal' => $calculated['subtotal'],
                'taxable_amount' => $calculated['taxable_amount'],
                'discount_amount' => $calculated['discount_amount'],
                'universal_discount_type' => $data['universal_discount_type'] ?? null,
                'universal_discount_value' => (float) ($data['universal_discount_value'] ?? 0),
                'item_discount_total' => $calculated['item_discount_total'],
                'tax_amount' => $calculated['tax_amount'],
                'cgst_amount' => $calculated['cgst_amount'],
                'sgst_amount' => $calculated['sgst_amount'],
                'igst_amount' => $calculated['igst_amount'],
                'round_off' => $calculated['round_off'],
                'grand_total' => $calculated['grand_total'],
                'customer_gstin' => $data['customer_gstin'] ?? $customer->gstin,
                'customer_pan' => $data['customer_pan'] ?? $customer->pan,
                'place_of_supply_state' => $data['place_of_supply_state'] ?? $customer->state,
                'delivery_state' => $data['delivery_state'] ?? ($data['place_of_supply_state'] ?? $customer->state),
                'billing_address_id' => $data['billing_address_id'] ?? null,
                'shipping_address_id' => $data['shipping_address_id'] ?? null,
                'billing_address' => $data['billing_address'] ?? $customer->address,
                'shipping_address' => $data['shipping_address'] ?? ($data['billing_address'] ?? $customer->address),
                'reference_no' => $data['reference_no'] ?? null,
                'order_no' => $data['order_no'] ?? null,
                'other_references' => $data['other_references'] ?? null,
                'payment_terms' => $data['payment_terms'] ?? $customer->payment_terms,
                'credit_days' => $data['credit_days'] ?? $customer->credit_days,
                'terms_of_delivery' => $data['terms_of_delivery'] ?? null,
                'terms_and_conditions' => $data['terms_and_conditions'] ?? $company?->selling_terms_and_conditions,
                'notes' => $data['notes'] ?? null,
                'created_by' => $actor->id,
                'updated_by' => $actor->id,
            ]);

            foreach ($calculated['lines'] as $line) {
                $proforma->items()->create($line);
            }

            return $proforma->load(['customer', 'items.product', 'items.uom', 'salesperson']);
        });
    }

    public function update(ProformaInvoice $proforma, array $data, User $actor): ProformaInvoice
    {
        if (! $proforma->canEdit()) {
            throw ValidationException::withMessages([
                'status' => 'Converted or cancelled Proforma Invoices cannot be edited.',
            ]);
        }

        return DB::transaction(function () use ($proforma, $data, $actor) {
            $customer = Customer::query()->findOrFail($data['customer_id']);
            $company = Company::query()->find($proforma->company_id ?? $actor->company_id)
                ?? Company::resolveCurrent()
                ?? Company::query()->first();

            $taxType = $this->resolveTaxType($data['tax_type'] ?? null, $data['place_of_supply_state'] ?? $customer->state, $company?->state);
            $priceType = $data['price_type'] ?? $proforma->price_type ?? 'exclusive';

            $calculated = $this->computeLinesAndTotals(
                $data['items'] ?? [],
                $taxType,
                $priceType,
                $data['universal_discount_type'] ?? null,
                (float) ($data['universal_discount_value'] ?? 0),
                array_key_exists('round_off', $data) && $data['round_off'] !== null && $data['round_off'] !== ''
                    ? (float) $data['round_off']
                    : null
            );

            $nextStatus = in_array($data['status'] ?? $proforma->status, [ProformaInvoice::STATUS_DRAFT, ProformaInvoice::STATUS_ISSUED], true)
                ? ($data['status'] ?? $proforma->status)
                : $proforma->status;

            $proforma->update([
                'customer_id' => $customer->id,
                'salesperson_id' => $data['salesperson_id'] ?? $proforma->salesperson_id,
                'invoice_date' => $data['invoice_date'],
                'valid_until' => $data['valid_until'] ?? null,
                'price_type' => $priceType,
                'tax_type' => $taxType,
                'status' => $nextStatus,
                'subtotal' => $calculated['subtotal'],
                'taxable_amount' => $calculated['taxable_amount'],
                'discount_amount' => $calculated['discount_amount'],
                'universal_discount_type' => $data['universal_discount_type'] ?? null,
                'universal_discount_value' => (float) ($data['universal_discount_value'] ?? 0),
                'item_discount_total' => $calculated['item_discount_total'],
                'tax_amount' => $calculated['tax_amount'],
                'cgst_amount' => $calculated['cgst_amount'],
                'sgst_amount' => $calculated['sgst_amount'],
                'igst_amount' => $calculated['igst_amount'],
                'round_off' => $calculated['round_off'],
                'grand_total' => $calculated['grand_total'],
                'customer_gstin' => $data['customer_gstin'] ?? $customer->gstin,
                'customer_pan' => $data['customer_pan'] ?? $customer->pan,
                'place_of_supply_state' => $data['place_of_supply_state'] ?? $customer->state,
                'delivery_state' => $data['delivery_state'] ?? ($data['place_of_supply_state'] ?? $customer->state),
                'billing_address_id' => $data['billing_address_id'] ?? null,
                'shipping_address_id' => $data['shipping_address_id'] ?? null,
                'billing_address' => $data['billing_address'] ?? $customer->address,
                'shipping_address' => $data['shipping_address'] ?? ($data['billing_address'] ?? $customer->address),
                'reference_no' => $data['reference_no'] ?? null,
                'order_no' => $data['order_no'] ?? null,
                'other_references' => $data['other_references'] ?? null,
                'payment_terms' => $data['payment_terms'] ?? $customer->payment_terms,
                'credit_days' => $data['credit_days'] ?? $customer->credit_days,
                'terms_of_delivery' => $data['terms_of_delivery'] ?? null,
                'terms_and_conditions' => $data['terms_and_conditions'] ?? $proforma->terms_and_conditions,
                'notes' => $data['notes'] ?? null,
                'updated_by' => $actor->id,
            ]);

            $proforma->items()->delete();
            foreach ($calculated['lines'] as $line) {
                $proforma->items()->create($line);
            }

            return $proforma->load(['customer', 'items.product', 'items.uom', 'salesperson']);
        });
    }

    public function issue(ProformaInvoice $proforma): ProformaInvoice
    {
        if ($proforma->status === ProformaInvoice::STATUS_CONVERTED || $proforma->status === ProformaInvoice::STATUS_CANCELLED) {
            throw ValidationException::withMessages([
                'status' => 'Only draft Proforma Invoices can be issued.',
            ]);
        }

        $proforma->update(['status' => ProformaInvoice::STATUS_ISSUED]);

        return $proforma->fresh();
    }

    public function cancel(ProformaInvoice $proforma): ProformaInvoice
    {
        if (! $proforma->canCancel()) {
            throw ValidationException::withMessages([
                'status' => 'This Proforma Invoice cannot be cancelled.',
            ]);
        }

        $proforma->update(['status' => ProformaInvoice::STATUS_CANCELLED]);

        return $proforma->fresh();
    }

    public function convertToTaxInvoice(ProformaInvoice $proforma, User $actor): Invoice
    {
        return DB::transaction(function () use ($proforma, $actor) {
            /** @var ProformaInvoice $locked */
            $locked = ProformaInvoice::query()
                ->with('items')
                ->whereKey($proforma->id)
                ->lockForUpdate()
                ->firstOrFail();

            if (! $locked->canConvert()) {
                throw ValidationException::withMessages([
                    'status' => 'This Proforma Invoice has already been converted or cannot be converted.',
                ]);
            }

            $invoiceNo = $this->documentNumberService->nextDocument('INV', null, $locked->company_id);

            $invoice = Invoice::create([
                'company_id' => $locked->company_id,
                'invoice_no' => $invoiceNo,
                'customer_id' => $locked->customer_id,
                'salesperson_id' => $locked->salesperson_id ?? $actor->id,
                'invoice_date' => now()->toDateString(),
                'due_date' => $locked->credit_days ? now()->addDays((int) $locked->credit_days)->toDateString() : now()->toDateString(),
                'payment_terms' => $locked->payment_terms,
                'credit_days' => $locked->credit_days,
                'price_type' => $locked->price_type,
                'tax_type' => $locked->tax_type,
                'status' => 'draft',
                'subtotal' => $locked->subtotal,
                'taxable_amount' => $locked->taxable_amount,
                'discount_amount' => $locked->discount_amount,
                'universal_discount_type' => $locked->universal_discount_type ?: 'percent',
                'universal_discount_value' => $locked->universal_discount_value,
                'item_discount_total' => $locked->item_discount_total,
                'tax_amount' => $locked->tax_amount,
                'cgst_amount' => $locked->cgst_amount,
                'sgst_amount' => $locked->sgst_amount,
                'igst_amount' => $locked->igst_amount,
                'round_off' => $locked->round_off,
                'grand_total' => $locked->grand_total,
                'notes' => $locked->notes,
                'terms_and_conditions' => $locked->terms_and_conditions,
                'terms_of_delivery' => $locked->terms_of_delivery,
                'reference_no' => $locked->proforma_no,
                'order_no' => $locked->order_no,
                'other_references' => $locked->other_references,
                'delivery_state' => $locked->delivery_state,
                'place_of_supply_state' => $locked->place_of_supply_state,
                'billing_address_id' => $locked->billing_address_id,
                'shipping_address_id' => $locked->shipping_address_id,
                'billing_address' => $locked->billing_address,
                'shipping_address' => $locked->shipping_address,
            ]);

            foreach ($locked->items as $item) {
                InvoiceItem::create([
                    'invoice_id' => $invoice->id,
                    'product_id' => $item->product_id,
                    'is_general' => $item->is_general,
                    'description' => $item->description,
                    'uom_id' => $item->uom_id,
                    'quantity' => $item->quantity,
                    'price_type' => $item->price_type,
                    'entered_unit_price' => $item->entered_unit_price,
                    'unit_price' => $item->unit_price,
                    'discount_amount' => $item->discount_amount,
                    'discount_type' => $item->discount_type,
                    'discount_value' => $item->discount_value,
                    'taxable_amount' => $item->taxable_amount,
                    'tax_rate' => $item->tax_rate,
                    'cgst_rate' => $item->cgst_rate,
                    'sgst_rate' => $item->sgst_rate,
                    'igst_rate' => $item->igst_rate,
                    'hsn_code' => $item->hsn_code,
                    'batch_no' => $item->batch_no,
                    'tax_amount' => $item->tax_amount,
                    'cgst_amount' => $item->cgst_amount,
                    'sgst_amount' => $item->sgst_amount,
                    'igst_amount' => $item->igst_amount,
                    'line_total' => $item->line_total,
                ]);
            }

            $locked->update([
                'status' => ProformaInvoice::STATUS_CONVERTED,
                'converted_invoice_id' => $invoice->id,
                'converted_at' => now(),
                'updated_by' => $actor->id,
            ]);

            return $invoice;
        });
    }

    public function resolveTaxType(?string $explicitTaxType, ?string $customerState, ?string $companyState): string
    {
        if (in_array($explicitTaxType, ['intra', 'inter'], true)) {
            return $explicitTaxType;
        }

        if (filled($customerState) && filled($companyState)) {
            return strcasecmp(trim($customerState), trim($companyState)) === 0 ? 'intra' : 'inter';
        }

        return 'intra';
    }

    /**
     * @param  array<int, array<string, mixed>>  $rawItems
     * @return array<string, mixed>
     */
    public function computeLinesAndTotals(
        array $rawItems,
        string $taxType,
        string $priceType = 'exclusive',
        ?string $universalDiscountType = null,
        float $universalDiscountValue = 0.0,
        ?float $manualRoundOff = null
    ): array {
        $lines = [];
        $subtotal = 0.0;
        $taxableTotal = 0.0;
        $itemDiscountTotal = 0.0;
        $cgstTotal = 0.0;
        $sgstTotal = 0.0;
        $igstTotal = 0.0;

        foreach ($rawItems as $raw) {
            $isGeneral = ! empty($raw['is_general']) || empty($raw['product_id']);
            $product = ! empty($raw['product_id']) ? Product::query()->find($raw['product_id']) : null;

            $qty = max(0.0001, (float) ($raw['quantity'] ?? 1));
            $enteredRate = max(0, (float) ($raw['unit_price'] ?? ($product?->selling_price ?? 0)));
            $taxRate = max(0, (float) ($raw['tax_rate'] ?? ($product?->tax_rate ?? 0)));
            $linePriceType = $raw['price_type'] ?? $priceType;

            $baseUnitPrice = $linePriceType === 'inclusive' && $taxRate > 0
                ? round($enteredRate / (1 + ($taxRate / 100)), 2)
                : round($enteredRate, 2);

            $grossLine = round($qty * $baseUnitPrice, 2);
            $discountType = ($raw['discount_type'] ?? 'percent') === 'amount' ? 'amount' : 'percent';
            $discountValue = max(0, (float) ($raw['discount_value'] ?? 0));

            $lineDiscount = $discountType === 'amount'
                ? min($grossLine, round($discountValue, 2))
                : round($grossLine * min(100, $discountValue) / 100, 2);

            $taxable = max(0, round($grossLine - $lineDiscount, 2));

            $cgstRate = $taxType === 'intra' ? round($taxRate / 2, 2) : 0.0;
            $sgstRate = $taxType === 'intra' ? round($taxRate / 2, 2) : 0.0;
            $igstRate = $taxType === 'inter' ? round($taxRate, 2) : 0.0;

            $cgstAmt = $taxType === 'intra' ? round($taxable * $cgstRate / 100, 2) : 0.0;
            $sgstAmt = $taxType === 'intra' ? round($taxable * $sgstRate / 100, 2) : 0.0;
            $igstAmt = $taxType === 'inter' ? round($taxable * $igstRate / 100, 2) : 0.0;
            $lineTax = round($cgstAmt + $sgstAmt + $igstAmt, 2);
            $lineTotal = round($taxable + $lineTax, 2);

            $subtotal += $grossLine;
            $itemDiscountTotal += $lineDiscount;
            $taxableTotal += $taxable;
            $cgstTotal += $cgstAmt;
            $sgstTotal += $sgstAmt;
            $igstTotal += $igstAmt;

            $lines[] = [
                'product_id' => $product?->id,
                'is_general' => $isGeneral,
                'description' => $isGeneral ? ($raw['description'] ?? 'Item') : ($raw['description'] ?? $product?->name),
                'uom_id' => $raw['uom_id'] ?? $product?->base_uom_id,
                'quantity' => $qty,
                'price_type' => $linePriceType,
                'entered_unit_price' => $enteredRate,
                'unit_price' => $baseUnitPrice,
                'discount_type' => $discountType,
                'discount_value' => $discountValue,
                'discount_amount' => $lineDiscount,
                'taxable_amount' => $taxable,
                'tax_rate' => $taxRate,
                'cgst_rate' => $cgstRate,
                'sgst_rate' => $sgstRate,
                'igst_rate' => $igstRate,
                'hsn_code' => $raw['hsn_code'] ?? $product?->hsn_code,
                'batch_no' => $raw['batch_no'] ?? null,
                'tax_amount' => $lineTax,
                'cgst_amount' => $cgstAmt,
                'sgst_amount' => $sgstAmt,
                'igst_amount' => $igstAmt,
                'line_total' => $lineTotal,
            ];
        }

        $universalDiscount = 0.0;
        if ($universalDiscountValue > 0 && $taxableTotal > 0) {
            $universalDiscount = $universalDiscountType === 'amount'
                ? min($taxableTotal, round($universalDiscountValue, 2))
                : round($taxableTotal * min(100, $universalDiscountValue) / 100, 2);
        }

        $totalTax = round($cgstTotal + $sgstTotal + $igstTotal, 2);
        $netBeforeRound = round($taxableTotal - $universalDiscount + $totalTax, 2);
        $roundOff = $manualRoundOff !== null
            ? round($manualRoundOff, 2)
            : round(round($netBeforeRound) - $netBeforeRound, 2);
        $grandTotal = round($netBeforeRound + $roundOff, 2);

        return [
            'lines' => $lines,
            'subtotal' => round($subtotal, 2),
            'taxable_amount' => round($taxableTotal, 2),
            'item_discount_total' => round($itemDiscountTotal, 2),
            'discount_amount' => round($itemDiscountTotal + $universalDiscount, 2),
            'tax_amount' => $totalTax,
            'cgst_amount' => round($cgstTotal, 2),
            'sgst_amount' => round($sgstTotal, 2),
            'igst_amount' => round($igstTotal, 2),
            'round_off' => $roundOff,
            'grand_total' => $grandTotal,
        ];
    }
}
