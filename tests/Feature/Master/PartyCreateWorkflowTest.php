<?php

namespace Tests\Feature\Master;

use App\Domains\Catalog\Models\Brand;
use App\Domains\Master\Models\Area;
use App\Domains\Master\Models\Customer;
use App\Domains\Master\Models\CustomerType;
use App\Domains\Master\Models\Route as MasterRoute;
use App\Domains\Organization\Models\BusinessGroup;
use App\Domains\Organization\Models\Company;
use App\Domains\PhoneDirectory\Models\PhoneDirectoryContact;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class PartyCreateWorkflowTest extends TestCase
{
    use RefreshDatabase;

    protected User $user;
    protected Company $company;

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
    }

    public function test_create_party_form_has_no_hidden_modal_required_blocking_attributes(): void
    {
        $response = $this->actingAs($this->user)->get(route('masters.customers.create'));
        $response->assertOk();
        $response->assertSee('id="party-master-form"', false);
        $response->assertSee('enctype="multipart/form-data"', false);
        $response->assertSee('isSubmitting', false);

        // Ensure customContactForm modal inputs do not carry HTML5 `required` inside the hidden modal
        $content = $response->getContent();
        $this->assertDoesNotMatchRegularExpression(
            '/x-model="customContactForm\.(name|phone)"[^>]*\brequired\b/s',
            $content
        );
    }

    public function test_create_party_with_only_mandatory_fields(): void
    {
        $response = $this->actingAs($this->user)->post(route('masters.customers.store'), [
            'name' => 'Minimal Mandatory Party',
            'party_type' => Customer::PARTY_TYPE_SUNDRY_DEBTORS,
            'is_active' => '1',
        ]);

        $response->assertRedirect(route('masters.customers.index'));
        $response->assertSessionHas('status');
        $this->assertStringContainsStringIgnoringCase('party created successfully', (string) session('status'));

        $party = Customer::first();
        $this->assertNotNull($party);
        $this->assertSame(Customer::PARTY_TYPE_SUNDRY_DEBTORS, $party->party_type);
        $this->assertTrue((bool) $party->is_active);
        $this->assertSame(1, Customer::count());
    }

    public function test_create_party_with_all_sections_files_edit_and_update(): void
    {
        Storage::fake('public');

        $group = BusinessGroup::create([
            'name' => 'Avit Group',
            'code' => 'AVG-01',
            'is_active' => true,
        ]);
        $classification = CustomerType::create([
            'name' => 'Enterprise',
            'code' => 'ENT',
            'is_active' => true,
        ]);
        $area = Area::create([
            'name' => 'Mumbai West',
            'code' => 'MW-01',
            'is_active' => true,
        ]);
        $route = MasterRoute::create([
            'name' => 'Western Express',
            'code' => 'WE-01',
            'area_id' => $area->id,
            'is_active' => true,
        ]);
        $brand = Brand::create([
            'name' => 'Sony',
            'is_active' => true,
        ]);
        $dirContact = PhoneDirectoryContact::create([
            'contact_name' => 'Rohan Mehta',
            'mobile_number' => '9820012345',
            'email' => 'rohan@completeparty.test',
            'designation' => 'Director',
            'is_active' => true,
        ]);

        $gemDoc = UploadedFile::fake()->image('gem_cert.jpg', 400, 300);

        $response = $this->actingAs($this->user)->post(route('masters.customers.store'), [
            'gstin' => '27AAACN0053F1ZW',
            'gst_registration_type' => 'Regular',
            'name' => 'Complete Tech Solutions Pvt Ltd',
            'trade_name' => 'Complete Tech',
            'party_type' => Customer::PARTY_TYPE_BOTH,
            'business_group_id' => $group->id,
            'customer_type_id' => $classification->id,
            'pan' => 'AAACN0053F',
            'phone' => '02240001122',
            'email' => 'accounts@completetech.in',
            'website' => 'completetech.in',
            'reference_by' => 'Channel Partner',
            'udyam_number' => 'UDYAM-MH-01-0012345',
            'opened_on' => '2026-04-01',
            'salesperson_id' => $this->user->id,
            'sales_manager_id' => $this->user->id,
            'area_id' => $area->id,
            'route_id' => $route->id,
            'credit_limit' => '500000',
            'credit_days' => '30',
            'credit_status' => 'open',
            'interest_rate' => '18',
            'target_amount' => '1200000',
            'target_start_date' => '2026-04-01',
            'target_end_date' => '2027-03-31',
            'is_active' => '1',
            'addresses' => [
                [
                    'label' => 'Head Office',
                    'type' => 'billing',
                    'address_line_1' => '101 Trade Tower',
                    'city' => 'Mumbai',
                    'state' => 'Maharashtra',
                    'pincode' => '400001',
                    'is_default_billing' => '1',
                    'is_default_delivery' => '0',
                ],
                [
                    'label' => 'Warehouse',
                    'type' => 'delivery',
                    'address_line_1' => 'Plot 45 MIDC',
                    'city' => 'Thane',
                    'state' => 'Maharashtra',
                    'pincode' => '400601',
                    'is_default_billing' => '0',
                    'is_default_delivery' => '1',
                ],
            ],
            'contacts' => [
                [
                    'phone_directory_contact_id' => $dirContact->id,
                    'name' => $dirContact->contact_name,
                    'role' => 'Director',
                    'phone' => $dirContact->mobile_number,
                    'email' => $dirContact->email,
                    'is_primary' => '1',
                ],
                [
                    'name' => 'Priya Kulkarni',
                    'role' => 'Accounts Manager',
                    'phone' => '9819098190',
                    'email' => 'priya@completetech.in',
                    'is_primary' => '0',
                ],
            ],
            'bank_accounts' => [
                [
                    'account_holder_name' => 'Complete Tech Solutions Pvt Ltd',
                    'bank_name' => 'HDFC Bank',
                    'branch_name' => 'Fort',
                    'account_number' => '50200012345678',
                    'account_type' => 'current',
                    'ifsc_code' => 'HDFC0000001',
                    'is_primary' => '1',
                ],
                [
                    'account_holder_name' => 'Complete Tech Solutions Pvt Ltd',
                    'bank_name' => 'ICICI Bank',
                    'branch_name' => 'Andheri',
                    'account_number' => '000405009876',
                    'account_type' => 'savings',
                    'ifsc_code' => 'ICIC0000004',
                    'is_primary' => '0',
                ],
            ],
            'gem_authorizations' => [
                [
                    'brand_id' => $brand->id,
                    'gem_registered' => '1',
                    'gem_authorized' => '1',
                    'authorization_number' => 'GEM-SONY-9988',
                    'category' => 'Display Systems',
                    'date_of_issue' => '2026-05-10',
                    'documents' => [$gemDoc],
                ],
            ],
        ]);

        $response->assertRedirect(route('masters.customers.index'));
        $response->assertSessionHas('status');
        $this->assertStringContainsStringIgnoringCase('party created successfully', (string) session('status'));

        $party = Customer::with([
            'addresses',
            'contacts',
            'bankAccounts',
            'gemAuthorizations.documents',
        ])->where('gstin', '27AAACN0053F1ZW')->first();

        $this->assertNotNull($party);
        $this->assertSame('https://completetech.in', $party->website);
        $this->assertSame('Regular', $party->gst_registration_type);
        $this->assertSame('AAACN0053F', $party->pan);
        $this->assertSame($group->id, $party->business_group_id);
        $this->assertSame($classification->id, $party->customer_type_id);
        $this->assertSame($area->id, $party->area_id);
        $this->assertSame($route->id, $party->route_id);
        $this->assertEquals(500000.0, (float) $party->credit_limit);
        $this->assertSame(30, $party->credit_days);
        $this->assertEquals(1200000.0, (float) $party->target_amount);

        // Child collections
        $this->assertCount(2, $party->addresses);
        $this->assertCount(2, $party->contacts);
        $this->assertCount(2, $party->bankAccounts);
        $this->assertCount(1, $party->gemAuthorizations);

        $gem = $party->gemAuthorizations->first();
        $this->assertSame('GEM-SONY-9988', $gem->authorization_number);
        $this->assertSame('Display Systems', $gem->category);
        $this->assertCount(1, $gem->documents);
        Storage::disk('public')->assertExists($gem->documents->first()->path);

        // Edit page loads all saved values
        $editRes = $this->actingAs($this->user)->get(route('masters.customers.edit', $party));
        $editRes->assertOk();
        $editRes->assertSee('27AAACN0053F1ZW');
        $editRes->assertSee('GEM-SONY-9988');
        $editRes->assertSee('50200012345678');

        // Update Party without duplicating record
        $partyCountBeforeUpdate = Customer::count();
        $updateRes = $this->actingAs($this->user)->put(route('masters.customers.update', $party), [
            'gstin' => '27AAACN0053F1ZW',
            'name' => 'Complete Tech Solutions Updated',
            'party_type' => Customer::PARTY_TYPE_BOTH,
            'credit_limit' => '750000',
            'is_active' => '1',
        ]);
        $updateRes->assertRedirect();
        $this->assertSame($partyCountBeforeUpdate, Customer::count());

        $party->refresh();
        $this->assertSame('Complete Tech Solutions Updated', $party->name);
        $this->assertEquals(750000.0, (float) $party->credit_limit);
    }
}
