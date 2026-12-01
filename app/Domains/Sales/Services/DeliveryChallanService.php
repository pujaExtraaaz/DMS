<?php

namespace App\Domains\Sales\Services;

use App\Domains\Inventory\Services\StockMovementService;
use App\Domains\Master\Models\Product;
use App\Domains\Master\Models\Uom;
use App\Domains\Organization\Services\FinancialYearService;
use App\Domains\Purchasing\Models\ReceiptNote;
use App\Domains\Purchasing\Models\ReceiptNoteItem;
use App\Domains\Purchasing\Services\ReceiptNoteService;
use App\Domains\Purchasing\Services\SerialBatchService;
use App\Domains\Sales\Models\DeliveryChallan;
use App\Domains\Sales\Models\DeliveryChallanItem;
use App\Models\User;
use App\Support\AuditLogService;
use App\Support\DocumentNumberService;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use InvalidArgumentException;

class DeliveryChallanService
{
    public function __construct(
        protected DocumentNumberService $documentNumberService,
        protected AuditLogService $auditLogService,
        protected FinancialYearService $financialYearService,
        protected StockMovementService $stockMovementService,
        protected SerialBatchService $serialBatchService,
    ) {}

    public function create(array $data, User $actor): DeliveryChallan
    {
        return DB::transaction(function () use ($data, $actor) {
            $this->financialYearService->assertOpen($data['challan_date']);

            $challanType = (string) ($data['challan_type'] ?? DeliveryChallan::TYPE_OTHER);
            $partyType = (string) ($data['party_type'] ?? 'customer');
            $warehouseId = (int) ($data['warehouse_id'] ?? 0);
            $customerId = ! empty($data['customer_id']) ? (int) $data['customer_id'] : null;
            $supplierId = ! empty($data['supplier_id']) ? (int) $data['supplier_id'] : null;
            $referenceRnId = ! empty($data['reference_receipt_note_id']) ? (int) $data['reference_receipt_note_id'] : null;

            if (! $warehouseId) {
                throw ValidationException::withMessages(['warehouse_id' => 'Source warehouse is required.']);
            }

            if ($challanType === DeliveryChallan::TYPE_RETURN_TO_DISTRIBUTOR) {
                $partyType = in_array($partyType, ['distributor', 'supplier'], true) ? $partyType : 'distributor';
                if (! $supplierId) {
                    throw ValidationException::withMessages(['supplier_id' => 'Distributor / supplier is required for return to distributor.']);
                }
                if (! $referenceRnId) {
                    throw ValidationException::withMessages(['reference_receipt_note_id' => 'Reference Receipt Note is required when returning to distributor.']);
                }
                // Legacy customer_id column may still be NOT NULL on some DBs — mirror supplier as party.
                $customerId = $customerId ?: $supplierId;
            } elseif (! $customerId) {
                throw ValidationException::withMessages(['customer_id' => 'Customer is required.']);
            }

            $challan = DeliveryChallan::create([
                'challan_no' => $this->documentNumberService->nextDocument('DC', now(), 4),
                'company_id' => $data['company_id'] ?? $actor->company_id,
                'branch_id' => $data['branch_id'] ?? $actor->branch_id,
                'customer_id' => $customerId,
                'supplier_id' => $supplierId,
                'order_id' => $data['order_id'] ?? null,
                'invoice_id' => $data['invoice_id'] ?? null,
                'reference_receipt_note_id' => $referenceRnId,
                'reference_ticket' => $data['reference_ticket'] ?? null,
                'warehouse_id' => $warehouseId,
                'challan_date' => $data['challan_date'],
                'status' => DeliveryChallan::STATUS_DRAFT,
                'challan_type' => $challanType,
                'party_type' => $partyType,
                'purpose' => $data['purpose'] ?? null,
                'expected_return_date' => $data['expected_return_date'] ?? null,
                'vehicle_no' => $data['vehicle_no'] ?? null,
                'transporter_name' => $data['transporter_name'] ?? null,
                'lr_no' => $data['lr_no'] ?? null,
                'shipping_address' => $data['shipping_address'] ?? null,
                'notes' => $data['notes'] ?? null,
                'issued_by' => $data['issued_by'] ?? $actor->name,
                'acknowledged_by' => $data['acknowledged_by'] ?? null,
                'contact_person' => $data['contact_person'] ?? null,
                'contact_mobile' => $data['contact_mobile'] ?? null,
                'created_by' => $actor->id,
            ]);

            foreach ($data['items'] ?? [] as $item) {
                $qty = (float) ($item['quantity'] ?? 0);
                if ($qty <= 0) {
                    continue;
                }

                $productId = ! empty($item['product_id']) ? (int) $item['product_id'] : null;
                if (! $productId) {
                    continue;
                }

                $product = Product::findOrFail($productId);
                $uomId = ! empty($item['uom_id']) ? (int) $item['uom_id'] : (int) $product->base_uom_id;
                $rnItemId = ! empty($item['receipt_note_item_id']) ? (int) $item['receipt_note_item_id'] : null;

                if ($challanType === DeliveryChallan::TYPE_RETURN_TO_DISTRIBUTOR && $rnItemId) {
                    $this->assertDistributorReturnQty($rnItemId, $qty);
                }

                $serials = $this->normalizeSerials($item['serial_numbers'] ?? $item['serials'] ?? null);

                DeliveryChallanItem::create([
                    'delivery_challan_id' => $challan->id,
                    'product_id' => $productId,
                    'sku' => $item['sku'] ?? $product->sku ?? $product->product_code ?? null,
                    'receipt_note_item_id' => $rnItemId,
                    'uom_id' => $uomId,
                    'quantity' => $qty,
                    'qty_returned' => 0,
                    'description' => $item['description'] ?? null,
                    'serial_numbers' => $serials !== [] ? $serials : null,
                    'condition' => in_array(($item['condition'] ?? 'good'), ['good', 'damaged', 'incomplete'], true)
                        ? ($item['condition'] ?? 'good')
                        : 'good',
                    'line_remarks' => $item['line_remarks'] ?? null,
                ]);
            }

            if ($challan->items()->count() === 0) {
                throw ValidationException::withMessages(['items' => 'At least one product line with quantity is required.']);
            }

            $this->auditLogService->record($challan, 'created', $actor->name);

            if (! empty($data['dispatch_immediately'])) {
                return $this->dispatch($challan->fresh(), $actor);
            }

            return $challan->load(['customer', 'supplier', 'order', 'invoice', 'items.product', 'items.uom', 'referenceReceiptNote']);
        });
    }

    public function dispatch(DeliveryChallan $challan, User $actor): DeliveryChallan
    {
        return DB::transaction(function () use ($challan, $actor) {
            $locked = DeliveryChallan::query()->whereKey($challan->id)->lockForUpdate()->firstOrFail();

            if ($locked->status !== DeliveryChallan::STATUS_DRAFT) {
                throw new InvalidArgumentException('Only draft challans can be dispatched.');
            }

            if (! $locked->warehouse_id) {
                throw ValidationException::withMessages(['warehouse_id' => 'Warehouse is required before dispatch.']);
            }

            $locked->load(['items.product.baseUom', 'items.uom', 'items.receiptNoteItem']);

            foreach ($locked->items as $item) {
                $qty = (float) $item->quantity;
                if ($qty <= 0 || ! $item->product_id) {
                    continue;
                }

                $product = $item->product;
                $uom = $item->uom ?? $product->baseUom;
                if (! $uom instanceof Uom) {
                    throw ValidationException::withMessages(['items' => "UOM missing for {$product->name}."]);
                }

                if ($locked->isReturnToDistributor() && $item->receipt_note_item_id) {
                    $this->assertDistributorReturnQty((int) $item->receipt_note_item_id, $qty);
                }

                $this->stockMovementService->recordOut(
                    product: $product,
                    uom: $uom,
                    quantity: $qty,
                    type: 'delivery_challan',
                    reference: $locked,
                    notes: "Delivery Challan {$locked->challan_no}",
                    user: $actor,
                    warehouseId: (int) $locked->warehouse_id,
                );

                $serials = is_array($item->serial_numbers) ? $item->serial_numbers : [];
                if ($serials !== []) {
                    try {
                        $this->serialBatchService->deliverSerials($serials, $locked);
                    } catch (\Throwable $e) {
                        report($e);
                    }
                }

                if ($locked->isReturnToDistributor() && $item->receipt_note_item_id) {
                    $rnItem = ReceiptNoteItem::query()->lockForUpdate()->find($item->receipt_note_item_id);
                    if ($rnItem) {
                        $rnItem->update([
                            'returned_qty' => (float) $rnItem->returned_qty + $qty,
                        ]);
                    }
                }
            }

            $locked->update([
                'status' => DeliveryChallan::STATUS_DISPATCHED,
                'dispatched_at' => now(),
            ]);

            if ($locked->isReturnToDistributor() && $locked->reference_receipt_note_id) {
                app(ReceiptNoteService::class)->syncReceiptNoteStatus(
                    ReceiptNote::query()->findOrFail($locked->reference_receipt_note_id)
                );
            }

            $this->auditLogService->record($locked, 'dispatched', $actor->name);

            return $locked->fresh(['customer', 'supplier', 'items', 'order', 'invoice', 'referenceReceiptNote']);
        });
    }

    public function markDelivered(DeliveryChallan $challan, User $actor): DeliveryChallan
    {
        return DB::transaction(function () use ($challan, $actor) {
            $locked = DeliveryChallan::query()->whereKey($challan->id)->lockForUpdate()->firstOrFail();

            if ($locked->status === DeliveryChallan::STATUS_DRAFT) {
                // Dispatch (stock out) first, then acknowledge delivery.
                $locked = $this->dispatch($locked, $actor);
                $locked = DeliveryChallan::query()->whereKey($locked->id)->lockForUpdate()->firstOrFail();
            }

            if (! in_array($locked->status, [DeliveryChallan::STATUS_DISPATCHED, DeliveryChallan::STATUS_DELIVERED], true)) {
                throw new InvalidArgumentException('Challan cannot be marked delivered in its current status.');
            }

            if ($locked->status !== DeliveryChallan::STATUS_DELIVERED) {
                $locked->update([
                    'status' => DeliveryChallan::STATUS_DELIVERED,
                    'dispatched_at' => $locked->dispatched_at ?? now(),
                ]);
                $this->auditLogService->record($locked, 'delivered', $actor->name);
            }

            return $locked->fresh(['customer', 'items', 'order', 'invoice']);
        });
    }

    public function cancel(DeliveryChallan $challan, User $actor): DeliveryChallan
    {
        return DB::transaction(function () use ($challan, $actor) {
            $locked = DeliveryChallan::query()->whereKey($challan->id)->lockForUpdate()->firstOrFail();

            if ($locked->status === DeliveryChallan::STATUS_CANCELLED) {
                return $locked;
            }

            if (in_array($locked->status, [DeliveryChallan::STATUS_PARTIALLY_RETURNED, DeliveryChallan::STATUS_RETURNED], true)) {
                throw new InvalidArgumentException('Challans with customer returns cannot be cancelled.');
            }

            if ($locked->isDispatched()) {
                $locked->load(['items.product.baseUom', 'items.uom']);
                foreach ($locked->items as $item) {
                    $qty = (float) $item->quantity;
                    if ($qty <= 0 || ! $item->product_id) {
                        continue;
                    }
                    $product = $item->product;
                    $uom = $item->uom ?? $product->baseUom;
                    $this->stockMovementService->recordIn(
                        product: $product,
                        uom: $uom,
                        quantity: $qty,
                        type: 'delivery_challan_return',
                        reference: $locked,
                        notes: "Cancel Delivery Challan {$locked->challan_no}",
                        user: $actor,
                        warehouseId: (int) $locked->warehouse_id,
                    );

                    if ($locked->isReturnToDistributor() && $item->receipt_note_item_id) {
                        $rnItem = ReceiptNoteItem::query()->lockForUpdate()->find($item->receipt_note_item_id);
                        if ($rnItem) {
                            $rnItem->update([
                                'returned_qty' => max(0, (float) $rnItem->returned_qty - $qty),
                            ]);
                        }
                    }
                }

                if ($locked->isReturnToDistributor() && $locked->reference_receipt_note_id) {
                    app(ReceiptNoteService::class)->syncReceiptNoteStatus(
                        ReceiptNote::query()->findOrFail($locked->reference_receipt_note_id)
                    );
                }
            }

            $locked->update(['status' => DeliveryChallan::STATUS_CANCELLED]);
            $this->auditLogService->record($locked, 'cancelled', $actor->name);

            return $locked->fresh(['customer', 'items']);
        });
    }

    /**
     * @return array<int, string>
     */
    protected function normalizeSerials(mixed $raw): array
    {
        if (is_array($raw)) {
            return array_values(array_filter(array_map('trim', $raw)));
        }
        if (is_string($raw) && trim($raw) !== '') {
            return array_values(array_filter(array_map('trim', preg_split('/[\r\n,]+/', $raw) ?: [])));
        }

        return [];
    }

    protected function assertDistributorReturnQty(int $receiptNoteItemId, float $qty): void
    {
        $rnItem = ReceiptNoteItem::query()->find($receiptNoteItemId);
        if (! $rnItem) {
            throw ValidationException::withMessages([
                'items' => 'Invalid Receipt Note line for distributor return.',
            ]);
        }
        $outstanding = max(0, (float) $rnItem->received_qty - (float) $rnItem->returned_qty);
        if ($qty > $outstanding + 0.0001) {
            throw ValidationException::withMessages([
                'items' => "Return quantity cannot exceed outstanding {$outstanding} on the Receipt Note line.",
            ]);
        }
    }
}
