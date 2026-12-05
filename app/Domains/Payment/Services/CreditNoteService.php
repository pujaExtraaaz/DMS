<?php

namespace App\Domains\Payment\Services;

use App\Domains\Inventory\Services\StockMovementService;
use App\Domains\Master\Models\Customer;
use App\Domains\Master\Models\Product;
use App\Domains\Master\Models\Uom;
use App\Domains\Master\Services\GstTaxCalculationService;
use App\Domains\Organization\Models\Company;
use App\Domains\Payment\Models\CreditNote;
use App\Domains\Payment\Models\CreditNoteItem;
use App\Domains\Organization\Services\FinancialYearService;
use App\Domains\Sales\Models\Invoice;
use App\Models\User;
use App\Support\AuditLogService;
use App\Support\DocumentNumberService;
use Illuminate\Support\Facades\DB;
use InvalidArgumentException;

class CreditNoteService
{
    public function __construct(
        protected DocumentNumberService $documentNumberService,
        protected OutstandingLedgerService $outstandingLedgerService,
        protected AuditLogService $auditLogService,
        protected StockMovementService $stockMovementService,
        protected FinancialYearService $financialYearService,
    ) {}

    public function create(array $data, User $actor): CreditNote
    {
        return DB::transaction(function () use ($data, $actor) {
            $items = $data['items'] ?? [];
            $taxType = $this->resolveTaxType($data);
            $isIntraState = $taxType === 'intra';

            $productIds = collect($items)->pluck('product_id')->filter()->unique()->values();
            $productsById = $productIds->isNotEmpty()
                ? Product::query()->whereIn('id', $productIds)->get()->keyBy('id')
                : collect();

            $subtotal = 0.0;
            $tax = 0.0;
            $totalCgst = 0.0;
            $totalSgst = 0.0;
            $totalIgst = 0.0;
            $preparedItems = [];

            foreach ($items as $item) {
                $qty = max(0.0, (float) ($item['quantity'] ?? 0));
                $unitPrice = max(0.0, (float) ($item['unit_price'] ?? 0));
                $taxable = round($qty * $unitPrice, 2);

                $product = ! empty($item['product_id']) ? $productsById->get((int) $item['product_id']) : null;
                $hasExplicitTaxRate = array_key_exists('tax_rate', $item) && $item['tax_rate'] !== null && $item['tax_rate'] !== '';
                $taxRate = $hasExplicitTaxRate
                    ? max(0.0, (float) $item['tax_rate'])
                    : (float) ($product?->tax_rate ?? 0);

                if ($hasExplicitTaxRate || ($taxRate > 0 && ! array_key_exists('tax_amount', $item))) {
                    $lineTax = round($taxable * ($taxRate / 100), 2);
                } elseif (array_key_exists('tax_amount', $item) && $item['tax_amount'] !== null && $item['tax_amount'] !== '') {
                    $lineTax = round(max(0.0, (float) $item['tax_amount']), 2);
                } else {
                    $lineTax = round($taxable * ($taxRate / 100), 2);
                }

                $cgstRate = $isIntraState ? round($taxRate / 2, 2) : 0.0;
                $sgstRate = $isIntraState ? round($taxRate / 2, 2) : 0.0;
                $igstRate = $isIntraState ? 0.0 : $taxRate;

                $cgstAmount = $isIntraState ? round($lineTax / 2, 2) : 0.0;
                $sgstAmount = $isIntraState ? round($lineTax - $cgstAmount, 2) : 0.0;
                $igstAmount = $isIntraState ? 0.0 : $lineTax;

                $subtotal += $taxable;
                $tax += $lineTax;
                $totalCgst += $cgstAmount;
                $totalSgst += $sgstAmount;
                $totalIgst += $igstAmount;

                $preparedItems[] = [
                    'product_id' => $item['product_id'] ?? null,
                    'uom_id' => $item['uom_id'] ?? null,
                    'hsn_code' => $item['hsn_code'] ?? $product?->hsn_code ?? null,
                    'quantity' => $qty,
                    'unit_price' => $unitPrice,
                    'taxable_amount' => $taxable,
                    'tax_rate' => $taxRate,
                    'cgst_rate' => $cgstRate,
                    'sgst_rate' => $sgstRate,
                    'igst_rate' => $igstRate,
                    'tax_amount' => $lineTax,
                    'cgst_amount' => $cgstAmount,
                    'sgst_amount' => $sgstAmount,
                    'igst_amount' => $igstAmount,
                    'line_total' => round($taxable + $lineTax, 2),
                    'description' => $item['description'] ?? null,
                ];
            }

            if ($items === [] && isset($data['grand_total'])) {
                $subtotal = (float) $data['grand_total'];
                $tax = (float) ($data['tax_amount'] ?? 0);
                $totalCgst = $isIntraState ? round($tax / 2, 2) : 0.0;
                $totalSgst = $isIntraState ? round($tax - $totalCgst, 2) : 0.0;
                $totalIgst = $isIntraState ? 0.0 : $tax;
            }

            $roundOff = round((float) ($data['round_off'] ?? 0), 2);

            $creditNote = CreditNote::create([
                'credit_note_no' => $this->documentNumberService->nextDocument('CN', now(), 4),
                'customer_id' => $data['customer_id'],
                'invoice_id' => $data['invoice_id'] ?? null,
                'credit_note_date' => $data['credit_note_date'],
                'reason' => $data['reason'] ?? 'other',
                'status' => 'draft',
                'tax_type' => $taxType,
                'subtotal' => round($subtotal, 2),
                'tax_amount' => round($tax, 2),
                'cgst_amount' => round($totalCgst, 2),
                'sgst_amount' => round($totalSgst, 2),
                'igst_amount' => round($totalIgst, 2),
                'round_off' => $roundOff,
                'grand_total' => round($subtotal + $tax + $roundOff, 2),
                'affects_stock' => (bool) ($data['affects_stock'] ?? ($data['reason'] ?? '') === 'return'),
                'notes' => $data['notes'] ?? null,
                'terms_and_conditions' => $data['terms_and_conditions'] ?? null,
                'created_by_name' => $this->auditLogService->actorName($actor->name),
            ]);

            foreach ($preparedItems as $prepared) {
                CreditNoteItem::create(array_merge([
                    'credit_note_id' => $creditNote->id,
                ], $prepared));
            }

            $this->auditLogService->record($creditNote, 'created', $actor->name);

            return $creditNote->load(['customer', 'items.product', 'items.uom', 'invoice']);
        });
    }

    protected function resolveTaxType(array $data): string
    {
        if (! empty($data['tax_type']) && in_array($data['tax_type'], ['intra', 'inter'], true)) {
            return $data['tax_type'];
        }

        if (! empty($data['invoice_id'])) {
            $invoice = Invoice::query()->find($data['invoice_id']);
            if ($invoice) {
                if (in_array($invoice->tax_type, ['intra', 'inter'], true)) {
                    return $invoice->tax_type;
                }
                if ((float) ($invoice->igst_amount ?? 0) > 0) {
                    return 'inter';
                }
            }
        }

        if (! empty($data['customer_id'])) {
            $customer = Customer::query()->find($data['customer_id']);
            if ($customer) {
                $company = Company::find($customer->company_id) ?? Company::resolveCurrent() ?? Company::first();
                $sellerState = GstTaxCalculationService::resolveSellerState($company);
                $customerState = trim((string) ($customer->shipping_state ?: ($customer->state ?: '')));
                if ($sellerState !== '' && $customerState !== '') {
                    return GstTaxCalculationService::isIntraState($sellerState, $customerState) ? 'intra' : 'inter';
                }
                $sellerGstin = trim((string) ($company?->gstin ?? ''));
                $buyerGstin = trim((string) ($customer->gstin ?? ''));
                if (strlen($sellerGstin) >= 2 && strlen($buyerGstin) >= 2 && ctype_digit(substr($sellerGstin, 0, 2)) && ctype_digit(substr($buyerGstin, 0, 2))) {
                    return substr($sellerGstin, 0, 2) === substr($buyerGstin, 0, 2) ? 'intra' : 'inter';
                }
            }
        }

        return 'intra';
    }

    public function update(CreditNote $creditNote, array $data, User $actor): CreditNote
    {
        return DB::transaction(function () use ($creditNote, $data, $actor) {
            $locked = CreditNote::query()->with('items')->whereKey($creditNote->id)->lockForUpdate()->firstOrFail();

            if ($locked->status === 'posted') {
                $this->reversePostedEffects($locked, $actor, 'Edit credit note');
            }

            $items = $data['items'] ?? [];
            $taxType = $this->resolveTaxType($data);
            $isIntraState = $taxType === 'intra';

            $productIds = collect($items)->pluck('product_id')->filter()->unique()->values();
            $productsById = $productIds->isNotEmpty()
                ? Product::query()->whereIn('id', $productIds)->get()->keyBy('id')
                : collect();

            $subtotal = 0.0;
            $tax = 0.0;
            $totalCgst = 0.0;
            $totalSgst = 0.0;
            $totalIgst = 0.0;
            $preparedItems = [];

            foreach ($items as $item) {
                $qty = max(0.0, (float) ($item['quantity'] ?? 0));
                $unitPrice = max(0.0, (float) ($item['unit_price'] ?? 0));
                $taxable = round($qty * $unitPrice, 2);

                $product = ! empty($item['product_id']) ? $productsById->get((int) $item['product_id']) : null;
                $hasExplicitTaxRate = array_key_exists('tax_rate', $item) && $item['tax_rate'] !== null && $item['tax_rate'] !== '';
                $taxRate = $hasExplicitTaxRate
                    ? max(0.0, (float) $item['tax_rate'])
                    : (float) ($product?->tax_rate ?? 0);

                if ($hasExplicitTaxRate || ($taxRate > 0 && ! array_key_exists('tax_amount', $item))) {
                    $lineTax = round($taxable * ($taxRate / 100), 2);
                } elseif (array_key_exists('tax_amount', $item) && $item['tax_amount'] !== null && $item['tax_amount'] !== '') {
                    $lineTax = round(max(0.0, (float) $item['tax_amount']), 2);
                } else {
                    $lineTax = round($taxable * ($taxRate / 100), 2);
                }

                $cgstRate = $isIntraState ? round($taxRate / 2, 2) : 0.0;
                $sgstRate = $isIntraState ? round($taxRate / 2, 2) : 0.0;
                $igstRate = $isIntraState ? 0.0 : $taxRate;
                $cgstAmount = $isIntraState ? round($lineTax / 2, 2) : 0.0;
                $sgstAmount = $isIntraState ? round($lineTax - $cgstAmount, 2) : 0.0;
                $igstAmount = $isIntraState ? 0.0 : $lineTax;

                $subtotal += $taxable;
                $tax += $lineTax;
                $totalCgst += $cgstAmount;
                $totalSgst += $sgstAmount;
                $totalIgst += $igstAmount;

                $preparedItems[] = [
                    'product_id' => $item['product_id'] ?? null,
                    'uom_id' => $item['uom_id'] ?? null,
                    'hsn_code' => $item['hsn_code'] ?? $product?->hsn_code ?? null,
                    'quantity' => $qty,
                    'unit_price' => $unitPrice,
                    'taxable_amount' => $taxable,
                    'tax_rate' => $taxRate,
                    'cgst_rate' => $cgstRate,
                    'sgst_rate' => $sgstRate,
                    'igst_rate' => $igstRate,
                    'tax_amount' => $lineTax,
                    'cgst_amount' => $cgstAmount,
                    'sgst_amount' => $sgstAmount,
                    'igst_amount' => $igstAmount,
                    'line_total' => round($taxable + $lineTax, 2),
                    'description' => $item['description'] ?? null,
                ];
            }

            $roundOff = round((float) ($data['round_off'] ?? 0), 2);

            $wasPosted = $locked->status === 'posted';

            $locked->items()->delete();
            $locked->update([
                'customer_id' => $data['customer_id'],
                'invoice_id' => $data['invoice_id'] ?? null,
                'credit_note_date' => $data['credit_note_date'],
                'reason' => $data['reason'] ?? 'other',
                'tax_type' => $taxType,
                'subtotal' => round($subtotal, 2),
                'tax_amount' => round($tax, 2),
                'cgst_amount' => round($totalCgst, 2),
                'sgst_amount' => round($totalSgst, 2),
                'igst_amount' => round($totalIgst, 2),
                'round_off' => $roundOff,
                'grand_total' => round($subtotal + $tax + $roundOff, 2),
                'affects_stock' => (bool) ($data['affects_stock'] ?? ($data['reason'] ?? '') === 'return'),
                'notes' => $data['notes'] ?? null,
                'terms_and_conditions' => $data['terms_and_conditions'] ?? null,
                // Edited posted notes return to draft so they can be re-posted cleanly.
                'status' => $wasPosted || in_array($locked->status, ['rejected'], true) ? 'draft' : $locked->status,
                'posted_at' => $wasPosted ? null : $locked->posted_at,
            ]);

            foreach ($preparedItems as $prepared) {
                CreditNoteItem::create(array_merge(['credit_note_id' => $locked->id], $prepared));
            }

            $this->auditLogService->record($locked, 'updated', $actor->name);

            return $locked->fresh(['customer', 'items.product', 'items.uom', 'invoice']);
        });
    }

    public function deleteDraft(CreditNote $creditNote, User $actor): void
    {
        DB::transaction(function () use ($creditNote, $actor) {
            $locked = CreditNote::query()->with('items')->whereKey($creditNote->id)->lockForUpdate()->firstOrFail();

            if ($locked->status === 'posted') {
                $this->reversePostedEffects($locked, $actor, 'Delete credit note');
            }

            $this->auditLogService->record($locked, 'deleted', $actor->name);
            $locked->items()->delete();
            $locked->delete();
        });
    }

    /**
     * Undo stock + outstanding ledger effects created when the credit note was posted.
     */
    protected function reversePostedEffects(CreditNote $note, User $actor, string $reason): void
    {
        if ($note->affects_stock) {
            foreach ($note->items as $item) {
                if (! $item->product_id || ! $item->uom_id || (float) $item->quantity <= 0) {
                    continue;
                }

                $product = Product::findOrFail($item->product_id);
                $uom = Uom::findOrFail($item->uom_id);
                $this->stockMovementService->recordOut(
                    $product,
                    $uom,
                    (float) $item->quantity,
                    'adjustment',
                    $note,
                    "{$reason} {$note->credit_note_no}",
                    $actor
                );
            }
        }

        // Credit note posting credits the customer; reverse with a debit adjustment.
        $this->outstandingLedgerService->recordAdjustment(
            (int) $note->customer_id,
            (float) $note->grand_total,
            0,
            "{$reason} {$note->credit_note_no}"
        );
    }

    public function approve(CreditNote $creditNote, User $actor): CreditNote
    {
        return DB::transaction(function () use ($creditNote, $actor) {
            $locked = CreditNote::query()->with('items')->whereKey($creditNote->id)->lockForUpdate()->firstOrFail();

            if ($locked->status !== 'draft') {
                throw new InvalidArgumentException('Only draft credit notes can be approved.');
            }

            $locked->update([
                'status' => 'approved',
                'approved_by' => $actor->id,
                'approved_by_name' => $this->auditLogService->actorName($actor->name),
                'approved_at' => now(),
            ]);

            $this->auditLogService->approval($locked, 'credit_note_approve', 'approved');
            $this->auditLogService->record($locked, 'approved', $actor->name);

            return $locked->fresh(['customer', 'items', 'invoice']);
        });
    }

    public function post(CreditNote $creditNote, User $actor): CreditNote
    {
        return DB::transaction(function () use ($creditNote, $actor) {
            $locked = CreditNote::query()->with('items')->whereKey($creditNote->id)->lockForUpdate()->firstOrFail();

            if (! in_array($locked->status, ['draft', 'approved'], true)) {
                throw new InvalidArgumentException('Credit note cannot be posted in its current status.');
            }

            $this->financialYearService->assertOpen(
                $locked->credit_note_date?->toDateString() ?: now()->toDateString()
            );

            if ($locked->status === 'draft') {
                $locked->update([
                    'approved_by' => $actor->id,
                    'approved_by_name' => $this->auditLogService->actorName($actor->name),
                    'approved_at' => now(),
                ]);
            }

            if ($locked->affects_stock) {
                foreach ($locked->items as $item) {
                    if (! $item->product_id || ! $item->uom_id || (float) $item->quantity <= 0) {
                        continue;
                    }

                    $product = Product::findOrFail($item->product_id);
                    $uom = Uom::findOrFail($item->uom_id);
                    $this->stockMovementService->recordIn(
                        $product,
                        $uom,
                        (float) $item->quantity,
                        'return',
                        $locked,
                        "Credit note {$locked->credit_note_no}",
                        $actor
                    );
                }
            }

            $this->outstandingLedgerService->recordCreditNote($locked);

            $locked->update([
                'status' => 'posted',
                'posted_at' => now(),
            ]);

            $this->auditLogService->record($locked, 'posted', $actor->name);

            return $locked->fresh(['customer', 'items', 'invoice']);
        });
    }
}
