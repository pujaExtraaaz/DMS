<?php

namespace App\Domains\Master\Services;

use App\Domains\Master\Models\Customer;
use App\Domains\Master\Models\PartyOpeningBalanceAudit;
use App\Domains\Organization\Models\FinancialYear;
use App\Domains\Payment\Models\OutstandingLedger;
use App\Domains\Purchasing\Models\SupplierPayable;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class PartyOpeningBalanceService
{
    /**
     * Automatically determine Balance Type ('debit' for Debtors/Both, 'credit' for Creditors).
     */
    public static function resolveBalanceType(string $partyType): string
    {
        return match ($partyType) {
            Customer::PARTY_TYPE_SUNDRY_CREDITORS, 'supplier' => 'credit',
            default => 'debit',
        };
    }

    /**
     * Validate financial year lock and synchronize Party opening balance across
     * Customer master, OutstandingLedger / SupplierPayable subledgers, and audit trail.
     */
    public function sync(
        Customer $customer,
        float $amount,
        ?string $asOnDate,
        ?string $remarks,
        ?User $actor = null
    ): void {
        $newAmount = round(max(0.0, $amount), 2);
        $newType = self::resolveBalanceType((string) $customer->party_type);
        $newDate = $newAmount > 0
            ? ($asOnDate ? Carbon::parse($asOnDate)->toDateString() : ($customer->opening_balance_date?->toDateString() ?? now()->toDateString()))
            : ($asOnDate ? Carbon::parse($asOnDate)->toDateString() : null);
        $newRemarks = filled($remarks) ? trim((string) $remarks) : null;

        $oldAmount = round((float) ($customer->opening_balance ?? 0), 2);
        $oldType = $customer->opening_balance_type ?: self::resolveBalanceType((string) $customer->party_type);
        $oldDate = $customer->opening_balance_date?->toDateString();
        $oldRemarks = $customer->opening_balance_remarks;

        // Enforce financial year locking if modifying or posting non-zero opening balance
        if ($newAmount > 0 || $oldAmount > 0) {
            $dateToCheck = $newDate ?? $oldDate;
            if ($dateToCheck) {
                $this->assertDateNotInClosedFinancialYear($dateToCheck, $customer->company_id);
            }
        }

        DB::transaction(function () use (
            $customer,
            $newAmount,
            $newType,
            $newDate,
            $newRemarks,
            $oldAmount,
            $oldType,
            $oldDate,
            $oldRemarks,
            $actor
        ) {
            $customer->updateQuietly([
                'opening_balance' => $newAmount,
                'opening_balance_type' => $newType,
                'opening_balance_date' => $newDate,
                'opening_balance_remarks' => $newRemarks,
            ]);

            $noteText = $newRemarks ?: 'Opening Balance';

            // 1. Reconcile OutstandingLedger (Sundry Debtors / Receivable)
            $activeReceivableNet = round((float) OutstandingLedger::query()
                ->where('customer_id', $customer->id)
                ->whereIn('type', ['opening_balance', 'opening_balance_reversal'])
                ->lockForUpdate()
                ->selectRaw('COALESCE(SUM(debit - credit), 0) as net')
                ->value('net'), 2);

            $targetReceivable = $newType === 'debit' ? $newAmount : 0.0;

            if (abs($activeReceivableNet - $targetReceivable) > 0.001) {
                if (abs($activeReceivableNet) > 0.001) {
                    $this->appendOutstandingEntry(
                        customerId: $customer->id,
                        type: 'opening_balance_reversal',
                        reference: $customer,
                        debit: $activeReceivableNet < 0 ? abs($activeReceivableNet) : 0.0,
                        credit: $activeReceivableNet > 0 ? $activeReceivableNet : 0.0,
                        notes: 'Opening balance reversed / adjusted',
                    );
                }

                if ($targetReceivable > 0) {
                    $this->appendOutstandingEntry(
                        customerId: $customer->id,
                        type: 'opening_balance',
                        reference: $customer,
                        debit: $targetReceivable,
                        credit: 0.0,
                        notes: $noteText,
                    );
                }
            }

            // 2. Reconcile SupplierPayable (Sundry Creditors / Payable)
            $activePayableNet = round((float) SupplierPayable::query()
                ->where('supplier_id', $customer->id)
                ->whereIn('type', ['opening_balance', 'opening_balance_reversal'])
                ->lockForUpdate()
                ->selectRaw('COALESCE(SUM(credit - debit), 0) as net')
                ->value('net'), 2);

            $targetPayable = $newType === 'credit' ? $newAmount : 0.0;

            if (abs($activePayableNet - $targetPayable) > 0.001) {
                if (abs($activePayableNet) > 0.001) {
                    $this->appendSupplierPayableEntry(
                        supplierId: $customer->id,
                        type: 'opening_balance_reversal',
                        reference: $customer,
                        debit: $activePayableNet > 0 ? $activePayableNet : 0.0,
                        credit: $activePayableNet < 0 ? abs($activePayableNet) : 0.0,
                        notes: 'Opening balance reversed / adjusted',
                    );
                }

                if ($targetPayable > 0) {
                    $this->appendSupplierPayableEntry(
                        supplierId: $customer->id,
                        type: 'opening_balance',
                        reference: $customer,
                        debit: 0.0,
                        credit: $targetPayable,
                        notes: $noteText,
                    );
                }
            }

            // 3. Record Audit Trail if changed
            $changed = abs($oldAmount - $newAmount) > 0.001
                || ($oldAmount > 0 && $oldType !== $newType)
                || ($oldAmount > 0 && $oldDate !== $newDate)
                || ($oldAmount > 0 && $oldRemarks !== $newRemarks);

            if ($changed && ($oldAmount > 0 || $newAmount > 0)) {
                $action = match (true) {
                    $oldAmount <= 0 && $newAmount > 0 => 'created',
                    $oldAmount > 0 && $newAmount <= 0 => 'reversed',
                    default => 'updated',
                };

                PartyOpeningBalanceAudit::create([
                    'customer_id' => $customer->id,
                    'user_id' => $actor?->id,
                    'action' => $action,
                    'old_amount' => $oldAmount > 0 ? $oldAmount : null,
                    'old_type' => $oldAmount > 0 ? $oldType : null,
                    'old_date' => $oldDate,
                    'new_amount' => $newAmount,
                    'new_type' => $newAmount > 0 ? $newType : null,
                    'new_date' => $newDate,
                    'remarks' => $newRemarks,
                ]);
            }
        });
    }

    protected function assertDateNotInClosedFinancialYear(string $date, ?int $companyId): void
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
                'opening_balance_date' => "Financial year {$closedFy->name} is closed. Opening balance changes are not allowed for {$parsed}.",
            ]);
        }
    }

    protected function appendOutstandingEntry(
        int $customerId,
        string $type,
        Customer $reference,
        float $debit,
        float $credit,
        string $notes
    ): OutstandingLedger {
        $previousBalance = (float) (OutstandingLedger::query()
            ->where('customer_id', $customerId)
            ->lockForUpdate()
            ->orderByDesc('id')
            ->value('balance') ?? 0);

        $newBalance = round($previousBalance + $debit - $credit, 2);

        return OutstandingLedger::create([
            'customer_id' => $customerId,
            'type' => $type,
            'reference_type' => $reference->getMorphClass(),
            'reference_id' => $reference->id,
            'debit' => $debit,
            'credit' => $credit,
            'balance' => $newBalance,
            'notes' => $notes,
        ]);
    }

    protected function appendSupplierPayableEntry(
        int $supplierId,
        string $type,
        Customer $reference,
        float $debit,
        float $credit,
        string $notes
    ): SupplierPayable {
        $previousBalance = (float) (SupplierPayable::query()
            ->where('supplier_id', $supplierId)
            ->lockForUpdate()
            ->orderByDesc('id')
            ->value('balance') ?? 0);

        $newBalance = round($previousBalance + $credit - $debit, 2);

        return SupplierPayable::create([
            'supplier_id' => $supplierId,
            'type' => $type,
            'reference_type' => $reference->getMorphClass(),
            'reference_id' => $reference->id,
            'debit' => $debit,
            'credit' => $credit,
            'balance' => $newBalance,
            'notes' => $notes,
        ]);
    }
}
