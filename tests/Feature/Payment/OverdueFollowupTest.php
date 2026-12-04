<?php

namespace Tests\Feature\Payment;

use App\Domains\Master\Models\Customer;
use App\Domains\Master\Models\CustomerType;
use App\Domains\Organization\Models\Company;
use App\Domains\Payment\Models\InvoiceOverdueFollowup;
use App\Domains\Payment\Models\InvoiceOverdueFollowupEntry;
use App\Domains\Payment\Services\OverdueFollowupService;
use App\Domains\Sales\Models\Invoice;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;
use LogicException;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class OverdueFollowupTest extends TestCase
{
    use RefreshDatabase;

    protected User $user;

    protected Company $company;

    protected Customer $customer;

    protected function setUp(): void
    {
        parent::setUp();

        foreach (['payments.view', 'payments.manage'] as $perm) {
            Permission::firstOrCreate(['name' => $perm, 'guard_name' => 'web']);
        }

        $role = Role::firstOrCreate(['name' => 'super-admin', 'guard_name' => 'web']);
        $role->givePermissionTo(['payments.view', 'payments.manage']);

        $this->company = Company::create([
            'name' => 'Overdue Co',
            'code' => 'OVD',
            'is_active' => true,
        ]);

        $this->user = User::factory()->create(['company_id' => $this->company->id]);
        $this->user->assignRole($role);

        $type = CustomerType::create(['name' => 'Retail', 'code' => 'RET', 'is_active' => true]);
        $this->customer = Customer::create([
            'company_id' => $this->company->id,
            'customer_type_id' => $type->id,
            'name' => 'Late Payer Traders',
            'code' => 'LPT-01',
            'party_type' => Customer::PARTY_TYPE_SUNDRY_DEBTORS,
            'is_active' => true,
        ]);
    }

    public function test_escalation_buckets_for_day_ranges(): void
    {
        $this->assertSame(InvoiceOverdueFollowup::LEVEL_SALES_EXECUTIVE, InvoiceOverdueFollowup::escalationForDays(3)['level']);
        $this->assertSame(InvoiceOverdueFollowup::LEVEL_SALES_EXEC_MANAGER, InvoiceOverdueFollowup::escalationForDays(10)['level']);
        $this->assertSame(InvoiceOverdueFollowup::LEVEL_ACCOUNTS_HEAD, InvoiceOverdueFollowup::escalationForDays(20)['level']);
        $this->assertSame(InvoiceOverdueFollowup::LEVEL_DIRECTOR, InvoiceOverdueFollowup::escalationForDays(35)['level']);
    }

    public function test_sync_opens_updates_closes_without_duplicate_open_cycles(): void
    {
        $asOf = Carbon::parse('2026-06-01');
        Carbon::setTestNow($asOf);

        $inv3 = $this->makeInvoice('INV-OD-3', '2026-05-20', '2026-05-29', 10000, 0);
        $inv10 = $this->makeInvoice('INV-OD-10', '2026-05-01', '2026-05-22', 20000, 5000);

        $service = app(OverdueFollowupService::class);
        $first = $service->sync($asOf);

        $this->assertSame(2, $first['opened']);
        $this->assertDatabaseCount('invoice_overdue_followups', 2);

        $row3 = InvoiceOverdueFollowup::query()->where('invoice_id', $inv3->id)->first();
        $row10 = InvoiceOverdueFollowup::query()->where('invoice_id', $inv10->id)->first();
        $this->assertSame(InvoiceOverdueFollowup::LEVEL_SALES_EXECUTIVE, $row3->escalation_level);
        $this->assertSame(3, $row3->overdue_days);
        $this->assertSame(InvoiceOverdueFollowup::LEVEL_SALES_EXEC_MANAGER, $row10->escalation_level);
        $this->assertEquals(15000.0, (float) $row10->outstanding_amount);

        $second = $service->sync($asOf);
        $this->assertSame(0, $second['opened']);
        $this->assertDatabaseCount('invoice_overdue_followups', 2);

        $openThenPay = $this->makeInvoice('INV-OD-CLOSE', '2026-04-01', '2026-04-10', 5000, 0);
        $service->sync($asOf);
        $this->assertDatabaseHas('invoice_overdue_followups', [
            'invoice_id' => $openThenPay->id,
            'status' => InvoiceOverdueFollowup::STATUS_OPEN,
        ]);

        $openThenPay->update(['paid_amount' => 5000, 'status' => 'paid']);
        $closed = $service->sync($asOf);
        $this->assertGreaterThanOrEqual(1, $closed['closed']);
        $this->assertDatabaseHas('invoice_overdue_followups', [
            'invoice_id' => $openThenPay->id,
            'status' => InvoiceOverdueFollowup::STATUS_CLOSED,
        ]);

        Carbon::setTestNow();
    }

    public function test_missed_promise_and_immutable_history(): void
    {
        Carbon::setTestNow(Carbon::parse('2026-06-10'));

        $invoice = $this->makeInvoice('INV-OD-PROMISE', '2026-05-01', '2026-05-15', 12000, 0);
        $service = app(OverdueFollowupService::class);
        $service->sync(Carbon::parse('2026-06-10'));

        $followup = InvoiceOverdueFollowup::query()->where('invoice_id', $invoice->id)->firstOrFail();

        $entry = $service->recordEntry($followup, [
            'person_spoken_to' => 'Accounts Desk',
            'mobile_number' => '9999999999',
            'discussion' => 'Promised payment tomorrow',
            'promised_payment_date' => '2026-06-11',
            'follow_up_mode' => 'call',
            'followed_up_at' => '2026-06-10 10:00:00',
            'next_follow_up_at' => '2026-06-12 10:00:00',
        ], $this->user);

        $this->assertSame(InvoiceOverdueFollowup::STATUS_PROMISED, $followup->fresh()->status);

        try {
            $entry->update(['discussion' => 'tamper']);
            $this->fail('History entry update should be blocked');
        } catch (LogicException) {
            // expected
        }

        try {
            $entry->delete();
            $this->fail('History entry delete should be blocked');
        } catch (LogicException) {
            // expected
        }

        Carbon::setTestNow(Carbon::parse('2026-06-13'));
        $service->sync(Carbon::parse('2026-06-13'));
        $this->assertSame(InvoiceOverdueFollowup::STATUS_MISSED_PROMISE, $followup->fresh()->status);
        $this->assertTrue((bool) $followup->fresh()->missed_commitment);

        Carbon::setTestNow();
    }

    public function test_receivables_index_and_entry_store(): void
    {
        Carbon::setTestNow(Carbon::parse('2026-06-01'));
        $invoice = $this->makeInvoice('INV-OD-UI', '2026-05-01', '2026-05-10', 9000, 0);
        app(OverdueFollowupService::class)->sync(Carbon::parse('2026-06-01'));
        $followup = InvoiceOverdueFollowup::query()->where('invoice_id', $invoice->id)->firstOrFail();

        $this->actingAs($this->user)
            ->get(route('overdue-followups.index'))
            ->assertOk()
            ->assertSee('Overdue Follow-ups')
            ->assertSee('INV-OD-UI');

        $this->actingAs($this->user)
            ->from(route('overdue-followups.show', $followup))
            ->post(route('overdue-followups.entries.store', $followup), [
                'person_spoken_to' => 'Buyer',
                'mobile_number' => '8888888888',
                'discussion' => 'Will pay next week',
                'promised_payment_date' => '2026-06-08',
                'follow_up_mode' => 'whatsapp',
                'followed_up_at' => '2026-06-01 12:00:00',
                'next_follow_up_at' => '2026-06-08 12:00:00',
            ])
            ->assertSessionHasNoErrors()
            ->assertRedirect(route('overdue-followups.show', $followup));

        $this->assertDatabaseHas('invoice_overdue_followup_entries', [
            'invoice_overdue_followup_id' => $followup->id,
            'person_spoken_to' => 'Buyer',
        ]);
        $this->assertSame(1, InvoiceOverdueFollowupEntry::query()->count());

        Carbon::setTestNow();
    }

    protected function makeInvoice(string $no, string $invoiceDate, string $dueDate, float $total, float $paid): Invoice
    {
        return Invoice::create([
            'company_id' => $this->company->id,
            'customer_id' => $this->customer->id,
            'invoice_no' => $no,
            'invoice_date' => $invoiceDate,
            'due_date' => $dueDate,
            'grand_total' => $total,
            'paid_amount' => $paid,
            'status' => $paid >= $total ? 'paid' : 'issued',
        ]);
    }
}
