<?php

namespace Tests\Feature\Purchasing;

use App\Domains\Master\Models\Customer;
use App\Domains\Organization\Models\Company;
use App\Domains\Purchasing\Models\PurchaseOrder;
use App\Support\DocumentNumberService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Tests\TestCase;

class PurchaseOrderNumberCollisionTest extends TestCase
{
    use RefreshDatabase;

    public function test_legacy_po_number_skips_existing_voucher_and_uses_yearly_sequence(): void
    {
        $company = Company::create([
            'name' => 'Avit Digital',
            'code' => 'AVIT',
            'is_active' => true,
        ]);

        $supplier = Customer::create([
            'company_id' => $company->id,
            'name' => 'Test Supplier',
            'code' => 'SUP-COLL-1',
            'party_type' => Customer::PARTY_TYPE_SUNDRY_CREDITORS,
            'is_active' => true,
        ]);

        $date = Carbon::parse('2026-12-04');

        PurchaseOrder::create([
            'company_id' => $company->id,
            'supplier_id' => $supplier->id,
            'po_no' => 'PO-2627-0001',
            'po_date' => $date->toDateString(),
            'status' => 'draft',
            'subtotal' => 0,
            'tax_amount' => 0,
            'grand_total' => 0,
            'round_off' => 0,
        ]);

        $service = app(DocumentNumberService::class);

        $collisionCheck = fn (string $no) => PurchaseOrder::query()
            ->where('po_no', $no)
            ->where('company_id', $company->id)
            ->exists();

        $first = $service->next('PO', $date, 4, $company->id, null, null, $collisionCheck);
        $this->assertSame('PO-2627-0002', $first);

        // Same calendar year, different day — must continue yearly sequence, not reset.
        $second = $service->next('PO', Carbon::parse('2026-12-05'), 4, $company->id, null, null, $collisionCheck);
        $this->assertSame('PO-2627-0003', $second);
    }
}
