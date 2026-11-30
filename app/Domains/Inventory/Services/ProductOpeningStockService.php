<?php

namespace App\Domains\Inventory\Services;

use App\Domains\Inventory\Models\ProductOpeningStock;
use App\Domains\Inventory\Models\StockCostLayer;
use App\Domains\Master\Models\Product;
use App\Domains\Master\Models\Uom;
use App\Domains\Organization\Models\FinancialYear;
use App\Domains\Purchasing\Services\SerialBatchService;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class ProductOpeningStockService
{
    public function __construct(
        protected StockMovementService $stockMovementService,
        protected SerialBatchService $serialBatchService,
    ) {}

    /**
     * Synchronize warehouse-wise Opening Stock for a product.
     *
     * @param  array<int, array<string, mixed>>  $rows
     */
    public function sync(
        Product $product,
        bool $enabled,
        array $rows,
        ?User $actor = null
    ): void {
        $baseUom = $product->baseUom ?? ($product->base_uom_id ? Uom::find($product->base_uom_id) : null);
        if (! $baseUom) {
            return;
        }

        // Normalize submitted rows keyed by warehouse_id
        $normalized = [];
        if ($enabled) {
            foreach ($rows as $index => $row) {
                if (! is_array($row)) {
                    continue;
                }

                $qty = round((float) ($row['quantity'] ?? 0), 4);
                $rate = round((float) ($row['unit_cost'] ?? 0), 4);
                $warehouseId = ! empty($row['warehouse_id']) ? (int) $row['warehouse_id'] : null;
                $openingDate = ! empty($row['opening_date'])
                    ? Carbon::parse((string) $row['opening_date'])->toDateString()
                    : now()->toDateString();
                $remarks = filled($row['remarks'] ?? null) ? trim((string) $row['remarks']) : null;
                $batchNo = filled($row['batch_no'] ?? null) ? trim((string) $row['batch_no']) : null;
                $expiryDate = filled($row['expiry_date'] ?? null) ? Carbon::parse((string) $row['expiry_date'])->toDateString() : null;
                $serials = $this->parseSerials($row['serial_numbers'] ?? null);

                if ($qty <= 0) {
                    continue;
                }

                if (! $warehouseId) {
                    throw ValidationException::withMessages([
                        "opening_stocks.{$index}.warehouse_id" => 'Warehouse selection is mandatory when opening quantity is greater than zero.',
                    ]);
                }

                if (isset($normalized[$warehouseId])) {
                    throw ValidationException::withMessages([
                        "opening_stocks.{$index}.warehouse_id" => 'Each warehouse can only appear once in Opening Stock.',
                    ]);
                }

                if ($product->isBatchTracked() && ! $batchNo) {
                    throw ValidationException::withMessages([
                        "opening_stocks.{$index}.batch_no" => 'Batch number is required for batch-tracked products.',
                    ]);
                }

                if ($product->isSerialTracked() && count($serials) !== (int) round($qty)) {
                    throw ValidationException::withMessages([
                        "opening_stocks.{$index}.serial_numbers" => "Serial-tracked product requires exactly {$qty} serial number(s).",
                    ]);
                }

                $this->assertDateNotInClosedFinancialYear($openingDate, $product->company_id, "opening_stocks.{$index}.opening_date");

                $normalized[$warehouseId] = [
                    'warehouse_id' => $warehouseId,
                    'uom_id' => $baseUom->id,
                    'quantity' => $qty,
                    'unit_cost' => $rate,
                    'total_value' => round($qty * $rate, 2),
                    'opening_date' => $openingDate,
                    'batch_no' => $batchNo,
                    'expiry_date' => $expiryDate,
                    'serial_numbers' => $serials,
                    'remarks' => $remarks,
                ];
            }
        }

        $existingByWarehouse = ProductOpeningStock::query()
            ->where('product_id', $product->id)
            ->get()
            ->keyBy('warehouse_id');

        if ($normalized === [] && $existingByWarehouse->isEmpty()) {
            return;
        }

        DB::transaction(function () use ($product, $baseUom, $normalized, $existingByWarehouse, $actor) {
            // 1. Handle removed or zeroed-out warehouses (post adjustment OUT, never overwrite history)
            foreach ($existingByWarehouse as $whId => $existing) {
                if (! isset($normalized[$whId])) {
                    $oldQty = (float) $existing->quantity;
                    if ($oldQty > 0) {
                        $this->assertDateNotInClosedFinancialYear(
                            $existing->opening_date->toDateString(),
                            $product->company_id,
                            'opening_stocks'
                        );

                        $this->stockMovementService->recordOut(
                            product: $product,
                            uom: $baseUom,
                            quantity: $oldQty,
                            type: 'adjustment',
                            reference: $existing,
                            notes: "Opening stock removed/zeroed (was {$oldQty})",
                            user: $actor,
                            warehouseId: (int) $whId,
                        );
                    }
                    $existing->delete();
                }
            }

            // 2. Handle new or updated warehouses
            foreach ($normalized as $whId => $row) {
                /** @var ?ProductOpeningStock $existing */
                $existing = $existingByWarehouse->get($whId);

                if (! $existing) {
                    $created = ProductOpeningStock::create([
                        'product_id' => $product->id,
                        'warehouse_id' => $whId,
                        'uom_id' => $row['uom_id'],
                        'quantity' => $row['quantity'],
                        'unit_cost' => $row['unit_cost'],
                        'total_value' => $row['total_value'],
                        'opening_date' => $row['opening_date'],
                        'batch_no' => $row['batch_no'],
                        'expiry_date' => $row['expiry_date'],
                        'serial_numbers' => $row['serial_numbers'] ?: null,
                        'remarks' => $row['remarks'],
                        'created_by' => $actor?->id,
                        'updated_by' => $actor?->id,
                    ]);

                    $this->stockMovementService->recordIn(
                        product: $product,
                        uom: $baseUom,
                        quantity: $row['quantity'],
                        type: 'opening',
                        reference: $created,
                        notes: $row['remarks'] ?: 'Opening Stock',
                        user: $actor,
                        warehouseId: $whId,
                        unitCost: $row['unit_cost'],
                        batchNo: $row['batch_no'],
                    );

                    StockCostLayer::query()
                        ->where('reference_type', $created->getMorphClass())
                        ->where('reference_id', $created->id)
                        ->update(['received_on' => $row['opening_date']]);

                    if ($row['batch_no']) {
                        $this->serialBatchService->upsertBatch(
                            product: $product,
                            uom: $baseUom,
                            batchNo: $row['batch_no'],
                            quantity: $row['quantity'],
                            unitCost: $row['unit_cost'],
                            warehouseId: $whId,
                            expiryDate: $row['expiry_date'],
                            source: $created,
                        );
                    }

                    if (! empty($row['serial_numbers'])) {
                        $this->serialBatchService->assignSerials(
                            product: $product,
                            serialNumbers: $row['serial_numbers'],
                            warehouseId: $whId,
                            batchNo: $row['batch_no'],
                            source: $created,
                            unitCost: $row['unit_cost'],
                        );
                    }

                    continue;
                }

                $oldQty = round((float) $existing->quantity, 4);
                $oldRate = round((float) $existing->unit_cost, 4);
                $newQty = $row['quantity'];
                $newRate = $row['unit_cost'];
                $delta = round($newQty - $oldQty, 4);

                $unchanged = abs($delta) < 0.0001
                    && abs($oldRate - $newRate) < 0.0001
                    && $existing->opening_date->toDateString() === $row['opening_date']
                    && $existing->remarks === $row['remarks']
                    && $existing->batch_no === $row['batch_no'];

                if ($unchanged) {
                    continue;
                }

                $existing->update([
                    'uom_id' => $row['uom_id'],
                    'quantity' => $newQty,
                    'unit_cost' => $newRate,
                    'total_value' => $row['total_value'],
                    'opening_date' => $row['opening_date'],
                    'batch_no' => $row['batch_no'],
                    'expiry_date' => $row['expiry_date'],
                    'serial_numbers' => $row['serial_numbers'] ?: null,
                    'remarks' => $row['remarks'],
                    'updated_by' => $actor?->id,
                ]);

                if ($delta > 0.0001) {
                    $this->stockMovementService->recordIn(
                        product: $product,
                        uom: $baseUom,
                        quantity: $delta,
                        type: 'adjustment',
                        reference: $existing,
                        notes: "Opening stock increased from {$oldQty} to {$newQty}".($row['remarks'] ? " ({$row['remarks']})" : ''),
                        user: $actor,
                        warehouseId: $whId,
                        unitCost: $newRate,
                        batchNo: $row['batch_no'],
                    );
                } elseif ($delta < -0.0001) {
                    $this->stockMovementService->recordOut(
                        product: $product,
                        uom: $baseUom,
                        quantity: abs($delta),
                        type: 'adjustment',
                        reference: $existing,
                        notes: "Opening stock adjusted from {$oldQty} to {$newQty}".($row['remarks'] ? " ({$row['remarks']})" : ''),
                        user: $actor,
                        warehouseId: $whId,
                    );
                }

                if (abs($oldRate - $newRate) >= 0.0001) {
                    StockCostLayer::query()
                        ->where('reference_type', $existing->getMorphClass())
                        ->where('reference_id', $existing->id)
                        ->where('quantity_remaining', '>', 0)
                        ->update([
                            'unit_cost' => $newRate,
                            'received_on' => $row['opening_date'],
                        ]);
                }
            }
        });
    }

    /**
     * @return list<string>
     */
    protected function parseSerials(mixed $raw): array
    {
        if (is_array($raw)) {
            return array_values(array_filter(array_map('trim', $raw), fn ($s) => $s !== ''));
        }

        if (is_string($raw) && trim($raw) !== '') {
            $parts = preg_split('/[\r\n,;]+/', $raw) ?: [];

            return array_values(array_filter(array_map('trim', $parts), fn ($s) => $s !== ''));
        }

        return [];
    }

    protected function assertDateNotInClosedFinancialYear(string $date, ?int $companyId, string $errorKey): void
    {
        $parsed = Carbon::parse($date)->toDateString();

        $closedFy = FinancialYear::query()
            ->when($companyId, fn ($q) => $q->where('company_id', $companyId))
            ->whereDate('starts_on', '<=', $parsed)
            ->whereDate('ends_on', '>=', $parsed)
            ->where('is_closed', true)
            ->first();

        if ($closedFy) {
            throw ValidationException::withMessages([
                $errorKey => "Financial year {$closedFy->name} is closed. Opening stock cannot be posted for {$parsed}.",
            ]);
        }
    }
}
