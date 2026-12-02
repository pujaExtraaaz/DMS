<?php

namespace Tests\Feature\Master;

use App\Domains\Catalog\Models\Brand;
use App\Domains\Inventory\Models\ProductOpeningStock;
use App\Domains\Inventory\Models\StockCostLayer;
use App\Domains\Inventory\Models\StockLevel;
use App\Domains\Inventory\Models\StockMovement;
use App\Domains\Inventory\Services\StockMovementService;
use App\Domains\Master\Models\Customer;
use App\Domains\Master\Models\Product;
use App\Domains\Master\Models\Uom;
use App\Domains\Organization\Models\Branch;
use App\Domains\Organization\Models\Company;
use App\Domains\Organization\Models\FinancialYear;
use App\Domains\Organization\Models\Warehouse;
use App\Domains\Purchasing\Models\PurchaseInvoice;
use App\Domains\Purchasing\Models\SupplierPayable;
use App\Domains\Sales\Models\Invoice;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class ProductOpeningStockTest extends TestCase
{
    use RefreshDatabase;

    protected User $user;
    protected Company $company;
    protected Warehouse $warehouseA;
    protected Warehouse $warehouseB;
    protected Uom $uom;
    protected Brand $brand;

    protected function setUp(): void
    {
        parent::setUp();

        $role = Role::firstOrCreate(['name' => 'super-admin', 'guard_name' => 'web']);

        $this->company = Company::create([
            'name' => 'Avit Digital Systems',
            'code' => 'ADS-01',
            'is_active' => true,
        ]);

        $this->user = User::factory()->create([
            'company_id' => $this->company->id,
        ]);
        $this->user->assignRole($role);

        FinancialYear::create([
            'company_id' => $this->company->id,
            'name' => 'FY 2026-27',
            'starts_on' => '2026-04-01',
            'ends_on' => '2027-03-31',
            'is_current' => true,
            'is_closed' => false,
        ]);

        $branch = Branch::create([
            'name' => 'Main Branch',
            'code' => 'MB-01',
            'company_id' => $this->company->id,
            'is_active' => true,
        ]);

        $this->warehouseA = Warehouse::create([
            'name' => 'Central Warehouse',
            'code' => 'CW-01',
            'company_id' => $this->company->id,
            'branch_id' => $branch->id,
            'is_active' => true,
        ]);

        $this->warehouseB = Warehouse::create([
            'name' => 'Secondary Depot',
            'code' => 'SD-01',
            'company_id' => $this->company->id,
            'branch_id' => $branch->id,
            'is_active' => true,
        ]);

        $this->uom = Uom::firstOrCreate(
            ['code' => 'PCS'],
            ['name' => 'Pieces', 'is_active' => true]
        );

        $this->brand = Brand::create([
            'name' => 'Samsung',
            'is_active' => true,
        ]);
    }

    protected function baseProductPayload(array $overrides = []): array
    {
        return array_merge([
            'name' => 'Smart Interactive Panel 65',
            'sku' => 'SIP-65-01',
            'brand_id' => $this->brand->id,
            'base_uom_id' => $this->uom->id,
            'alternate_uom_not_applicable' => '1',
            'dimensions_not_applicable' => '1',
            'tax_rate' => 18,
            'selling_price' => 85000,
            'trade_price' => 78000,
            'purchase_price' => 65000,
            'calculation_mrp' => 95000,
            'is_active' => '1',
        ], $overrides);
    }

    public function test_create_product_with_single_and_multi_warehouse_opening_stock_valuation_and_reports(): void
    {
        // 1 & 2: Create product with 100 units in Warehouse A & 50 units in Warehouse B
        $response = $this->actingAs($this->user)->post(route('masters.products.store'), $this->baseProductPayload([
            'enable_opening_stock' => '1',
            'opening_stocks' => [
                [
                    'warehouse_id' => $this->warehouseA->id,
                    'quantity' => '100',
                    'unit_cost' => '500',
                    'opening_date' => '2026-04-01',
                    'remarks' => 'Opening stock Warehouse A',
                ],
                [
                    'warehouse_id' => $this->warehouseB->id,
                    'quantity' => '50',
                    'unit_cost' => '600',
                    'opening_date' => '2026-04-01',
                    'remarks' => 'Opening stock Warehouse B',
                ],
            ],
        ]));
        $response->assertRedirect(route('masters.products.index'));

        $product = Product::where('sku', 'SIP-65-01')->firstOrFail();

        // No purchase invoice or supplier payable created
        $this->assertSame(0, PurchaseInvoice::count());
        $this->assertSame(0, SupplierPayable::count());

        // 3 & 4: Combined and warehouse-wise stock balances
        $levelA = StockLevel::where('product_id', $product->id)->where('warehouse_id', $this->warehouseA->id)->first();
        $levelB = StockLevel::where('product_id', $product->id)->where('warehouse_id', $this->warehouseB->id)->first();
        $this->assertEquals(100.0, (float) $levelA->quantity);
        $this->assertEquals(50.0, (float) $levelB->quantity);
        $this->assertEquals(150.0, (float) StockLevel::where('product_id', $product->id)->sum('quantity'));

        // 5: Stock valuation (100*500 + 50*600 = 80,000)
        $totalValuation = (float) StockCostLayer::where('product_id', $product->id)
            ->selectRaw('SUM(quantity_remaining * unit_cost) as val')
            ->value('val');
        $this->assertEquals(80000.0, $totalValuation);

        // Balance Sheet & balanced Trial Balance
        $bsRes = $this->actingAs($this->user)->get(route('reports.balance-sheet', ['as_of' => now()->toDateString()]));
        $bsRes->assertOk();
        $this->assertEquals(80000.0, (float) $bsRes->viewData('summary')['stockValue']);

        $tbRes = $this->actingAs($this->user)->get(route('reports.trial-balance', [
            'date_from' => '2026-04-01',
            'date_to' => '2026-11-30',
        ]));
        $tbRes->assertOk();
        $tbTotals = $tbRes->viewData('totals');
        $tbRows = $tbRes->viewData('rows');
        $this->assertEquals((float) $tbTotals['debit'], (float) $tbTotals['credit']);
        $this->assertEquals(80000.0, (float) $tbRows->firstWhere('ledger', 'Inventory / Opening Stock')['debit']);
        $this->assertEquals(0.0, (float) $tbRows->firstWhere('ledger', 'Purchases')['debit']);

        // 10: Product Show & Stock Ledger show "Opening Stock"
        $showRes = $this->actingAs($this->user)->get(route('masters.products.show', $product));
        $showRes->assertOk()->assertSee('Central Warehouse')->assertSee('Secondary Depot')->assertSee('50,000.00')->assertSee('30,000.00');

        $ledgerRes = $this->actingAs($this->user)->get(route('reports.stock-ledger', [
            'product_id' => $product->id,
            'date_from' => now()->subDay()->toDateString(),
            'date_to' => now()->addDay()->toDateString(),
        ]));
        $ledgerRes->assertOk()->assertSee('Opening Stock');
    }

    public function test_edit_opening_stock_no_duplicates_and_normal_purchase_sale_stock_flow(): void
    {
        $this->actingAs($this->user)->post(route('masters.products.store'), $this->baseProductPayload([
            'sku' => 'SIP-EDIT-01',
            'name' => 'Editable Opening Panel',
            'enable_opening_stock' => '1',
            'opening_stocks' => [
                [
                    'warehouse_id' => $this->warehouseA->id,
                    'quantity' => '100',
                    'unit_cost' => '500',
                    'opening_date' => '2026-04-01',
                    'remarks' => 'Initial opening',
                ],
            ],
        ]))->assertRedirect();

        $product = Product::where('sku', 'SIP-EDIT-01')->firstOrFail();

        // 7: Re-save without changing opening stock -> NO duplicate movements
        $this->actingAs($this->user)->put(route('masters.products.update', $product), $this->baseProductPayload([
            'sku' => 'SIP-EDIT-01',
            'name' => 'Editable Opening Panel',
            'enable_opening_stock' => '1',
            'opening_stocks' => [
                [
                    'warehouse_id' => $this->warehouseA->id,
                    'quantity' => '100',
                    'unit_cost' => '500',
                    'opening_date' => '2026-04-01',
                    'remarks' => 'Initial opening',
                ],
            ],
        ]))->assertRedirect();

        $this->assertSame(1, StockMovement::where('product_id', $product->id)->count());

        // 6: Edit opening stock 100 -> 120 -> posts +20 adjustment, keeps original opening movement intact
        $this->actingAs($this->user)->put(route('masters.products.update', $product), $this->baseProductPayload([
            'sku' => 'SIP-EDIT-01',
            'name' => 'Editable Opening Panel',
            'enable_opening_stock' => '1',
            'opening_stocks' => [
                [
                    'warehouse_id' => $this->warehouseA->id,
                    'quantity' => '120',
                    'unit_cost' => '500',
                    'opening_date' => '2026-04-01',
                    'remarks' => 'Recounted opening',
                ],
            ],
        ]))->assertRedirect();

        $this->assertSame(1, StockMovement::where('product_id', $product->id)->where('type', 'opening')->count());
        $this->assertSame(1, StockMovement::where('product_id', $product->id)->where('type', 'adjustment')->count());
        $this->assertEquals(120.0, (float) StockLevel::where('product_id', $product->id)->where('warehouse_id', $this->warehouseA->id)->value('quantity'));

        // 8 & 9: Normal purchase (+30) and sale (-25) work cleanly on top of opening stock (120 + 30 - 25 = 125)
        $stockService = app(StockMovementService::class);
        $stockService->recordIn(
            product: $product,
            uom: $this->uom,
            quantity: 30,
            type: 'purchase',
            notes: 'Normal purchase receipt',
            user: $this->user,
            warehouseId: $this->warehouseA->id,
            unitCost: 520,
        );
        $stockService->recordOut(
            product: $product,
            uom: $this->uom,
            quantity: 25,
            type: 'sale',
            notes: 'Normal sales dispatch',
            user: $this->user,
            warehouseId: $this->warehouseA->id,
        );

        $this->assertEquals(125.0, (float) StockLevel::where('product_id', $product->id)->where('warehouse_id', $this->warehouseA->id)->value('quantity'));
    }

    public function test_opening_stock_respects_batch_serial_validation_and_closed_fy_lock(): void
    {
        // Batch-tracked product requires batch_no when opening qty > 0
        $batchFail = $this->actingAs($this->user)->post(route('masters.products.store'), $this->baseProductPayload([
            'sku' => 'BATCH-PROD-01',
            'name' => 'Batch Tracked Item',
            'tracking_type' => ['batch'],
            'enable_opening_stock' => '1',
            'opening_stocks' => [
                [
                    'warehouse_id' => $this->warehouseA->id,
                    'quantity' => '10',
                    'unit_cost' => '100',
                    'opening_date' => '2026-04-01',
                ],
            ],
        ]));
        $batchFail->assertSessionHasErrors('opening_stocks.0.batch_no');

        // Closed Financial Year blocks posting opening stock
        FinancialYear::create([
            'company_id' => $this->company->id,
            'name' => 'FY 2025-26',
            'starts_on' => '2025-04-01',
            'ends_on' => '2026-03-31',
            'is_current' => false,
            'is_closed' => true,
        ]);

        $fyFail = $this->actingAs($this->user)->post(route('masters.products.store'), $this->baseProductPayload([
            'sku' => 'CLOSED-FY-01',
            'name' => 'Closed FY Product',
            'enable_opening_stock' => '1',
            'opening_stocks' => [
                [
                    'warehouse_id' => $this->warehouseA->id,
                    'quantity' => '10',
                    'unit_cost' => '100',
                    'opening_date' => '2025-05-01',
                ],
            ],
        ]));
        $fyFail->assertSessionHasErrors('opening_stocks.0.opening_date');
    }
}
