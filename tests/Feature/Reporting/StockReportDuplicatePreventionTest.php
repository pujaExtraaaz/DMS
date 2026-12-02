<?php

namespace Tests\Feature\Reporting;

use App\Domains\Catalog\Models\Brand;
use App\Domains\Inventory\Models\StockLevel;
use App\Domains\Inventory\Services\StockMovementService;
use App\Domains\Master\Models\Product;
use App\Domains\Master\Models\ProductUom;
use App\Domains\Master\Models\Uom;
use App\Domains\Organization\Models\Branch;
use App\Domains\Organization\Models\Company;
use App\Domains\Organization\Models\Warehouse;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use PhpOffice\PhpSpreadsheet\IOFactory;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class StockReportDuplicatePreventionTest extends TestCase
{
    use RefreshDatabase;

    protected User $user;
    protected Company $company;
    protected Branch $branch;
    protected Warehouse $activeWh1;
    protected Warehouse $activeWh2;
    protected Warehouse $archivedWh;
    protected Uom $pcsUom;
    protected Uom $boxUom;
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

        $this->branch = Branch::create([
            'name' => 'Main Branch',
            'code' => 'MB-01',
            'company_id' => $this->company->id,
            'is_active' => true,
        ]);

        $this->activeWh1 = Warehouse::create([
            'name' => 'Main Location',
            'code' => 'ML-01',
            'company_id' => $this->company->id,
            'branch_id' => $this->branch->id,
            'is_active' => true,
        ]);

        $this->activeWh2 = Warehouse::create([
            'name' => 'Branch Depot',
            'code' => 'BD-01',
            'company_id' => $this->company->id,
            'branch_id' => $this->branch->id,
            'is_active' => true,
        ]);

        $this->archivedWh = Warehouse::create([
            'name' => 'Main Location',
            'code' => 'ML-OLD',
            'company_id' => $this->company->id,
            'branch_id' => $this->branch->id,
            'is_active' => true,
        ]);
        $this->archivedWh->delete(); // Soft-delete -> Main Location (Archived)

        $this->pcsUom = Uom::firstOrCreate(['code' => 'PCS'], ['name' => 'Pieces', 'is_active' => true]);
        $this->boxUom = Uom::firstOrCreate(['code' => 'BOX'], ['name' => 'Box of 10', 'is_active' => true]);
        $this->brand = Brand::create(['name' => 'Ahuja', 'is_active' => true]);
    }

    public function test_stock_report_excludes_archived_warehouses_by_default_and_aggregates_correctly(): void
    {
        $product = Product::create([
            'company_id' => $this->company->id,
            'brand_id' => $this->brand->id,
            'name' => 'Ahuja Mixing Amp. TZA-2000 Dp',
            'sku' => 'AHUJA-TZA',
            'serial_no' => 'SN-AHUJA-TZA',
            'base_uom_id' => $this->pcsUom->id,
            'is_active' => true,
        ]);

        ProductUom::create([
            'product_id' => $product->id,
            'uom_id' => $this->boxUom->id,
            'conversion_factor' => 10,
            'is_base' => false,
        ]);

        $stockService = app(StockMovementService::class);

        // 1 & 4 & 5: Opening + Purchase + Sale in Active Warehouse 1 (50 + 20 - 15 = 55)
        $stockService->recordIn($product, $this->pcsUom, 50, 'opening', notes: 'Opening', user: $this->user, warehouseId: $this->activeWh1->id, unitCost: 100);
        $stockService->recordIn($product, $this->pcsUom, 20, 'purchase', notes: 'Purchase', user: $this->user, warehouseId: $this->activeWh1->id, unitCost: 100);
        $stockService->recordOut($product, $this->pcsUom, 15, 'sale', notes: 'Sale', user: $this->user, warehouseId: $this->activeWh1->id);

        // 7: Alternate UOM receipt (2 BOX = 20 PCS) -> total in Active Warehouse 1 = 75
        $stockService->recordIn($product, $this->boxUom, 2, 'purchase', notes: 'Box purchase', user: $this->user, warehouseId: $this->activeWh1->id, unitCost: 1000);

        // 2: Same product in second active warehouse (30 PCS)
        $stockService->recordIn($product, $this->pcsUom, 30, 'opening', notes: 'Opening WH2', user: $this->user, warehouseId: $this->activeWh2->id, unitCost: 100);

        // 3: Historical stock level in archived warehouse (Main Location (Archived))
        StockLevel::create([
            'warehouse_id' => $this->archivedWh->id,
            'product_id' => $product->id,
            'uom_id' => $this->pcsUom->id,
            'quantity' => 99,
        ]);

        // 6: Zero-stock product in active warehouse
        $zeroProduct = Product::create([
            'company_id' => $this->company->id,
            'brand_id' => $this->brand->id,
            'name' => 'Acoustic Work',
            'sku' => 'AC-01',
            'serial_no' => 'SN-AC-01',
            'base_uom_id' => $this->pcsUom->id,
            'is_active' => true,
        ]);
        StockLevel::create([
            'warehouse_id' => $this->activeWh1->id,
            'product_id' => $zeroProduct->id,
            'uom_id' => $this->pcsUom->id,
            'quantity' => 0,
        ]);

        // Default Stock Report: excludes archived warehouse, shows 2 rows for Ahuja (75 + 30) and 1 for Acoustic Work (0)
        $res = $this->actingAs($this->user)->get(route('reports.stock'));
        $res->assertOk();
        $res->assertDontSee('(Archived)');
        $levels = $res->viewData('stockLevels');

        $ahujaRows = $levels->where('product_id', $product->id)->values();
        $this->assertCount(2, $ahujaRows);
        $this->assertEquals(75.0, (float) $ahujaRows->firstWhere('warehouse_id', $this->activeWh1->id)->quantity);
        $this->assertEquals(30.0, (float) $ahujaRows->firstWhere('warehouse_id', $this->activeWh2->id)->quantity);

        // Optional Include Archived Locations filter brings back Main Location (Archived)
        $archivedRes = $this->actingAs($this->user)->get(route('reports.stock', ['include_archived' => '1']));
        $archivedRes->assertOk()->assertSee('(Archived)');
        $this->assertCount(3, $archivedRes->viewData('stockLevels')->where('product_id', $product->id));

        // CSV Export matches default screen dataset (excludes archived)
        $csvRes = $this->actingAs($this->user)->get(route('reports.stock', ['export' => 'csv']));
        $csvRes->assertOk();
        $csvContent = $csvRes->streamedContent();
        $this->assertStringNotContainsString('(Archived)', $csvContent);
        $this->assertStringContainsString('Ahuja Mixing Amp. TZA-2000 Dp', $csvContent);

        // Excel Export matches default screen dataset (excludes archived)
        $xlsxRes = $this->actingAs($this->user)->get(route('reports.stock', ['export' => 'xlsx']));
        $xlsxRes->assertOk();
        $tmpFile = tempnam(sys_get_temp_dir(), 'stock_xlsx_');
        file_put_contents($tmpFile, $xlsxRes->streamedContent());
        $spreadsheet = IOFactory::load($tmpFile);
        $sheetText = json_encode($spreadsheet->getActiveSheet()->toArray(), JSON_UNESCAPED_UNICODE);
        @unlink($tmpFile);
        $this->assertStringNotContainsString('(Archived)', (string) $sheetText);
        $this->assertStringContainsString('Ahuja Mixing Amp. TZA-2000 Dp', (string) $sheetText);

        // Inventory Stock Register also excludes archived warehouse by default
        $invStockRes = $this->actingAs($this->user)->get(route('inventory.stock.index'));
        $invStockRes->assertOk()->assertDontSee('(Archived)');
    }
}
