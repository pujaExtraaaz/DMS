<?php

namespace App\Domains\Payment\Services;

use App\Domains\Payment\Models\InvoiceOverdueFollowup;
use App\Domains\Payment\Models\InvoiceOverdueFollowupEntry;
use App\Domains\Sales\Models\Invoice;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class OverdueFollowupService
{
    /**
     * Sync overdue follow-up rows from open unpaid invoices. Idempotent.
     *
     * @return array{opened:int, updated:int, closed:int}
     */
    public function sync(?Carbon $asOf = null): array
    {
        $asOf = ($asOf ?? Carbon::today())->copy()->startOfDay();
        $opened = 0;
        $updated = 0;
        $closed = 0;

        $openInvoiceIds = [];

        $this->overdueInvoiceQuery($asOf)->chunkById(100, function ($invoices) use ($asOf, &$opened, &$updated, &$openInvoiceIds) {
            foreach ($invoices as $invoice) {
                $openInvoiceIds[] = $invoice->id;
                $result = $this->upsertForInvoice($invoice, $asOf);
                if ($result === 'opened') {
                    $opened++;
                } elseif ($result === 'updated') {
                    $updated++;
                }
            }
        });

        $closedQuery = InvoiceOverdueFollowup::query()
            ->where('status', '!=', InvoiceOverdueFollowup::STATUS_CLOSED)
            ->when($openInvoiceIds !== [], fn ($q) => $q->whereNotIn('invoice_id', $openInvoiceIds));

        $closedQuery->each(function (InvoiceOverdueFollowup $followup) use (&$closed) {
            $followup->update([
                'status' => InvoiceOverdueFollowup::STATUS_CLOSED,
                'outstanding_amount' => 0,
                'closed_at' => now(),
                'missed_commitment' => false,
            ]);
            $closed++;
        });

        // Flag missed promises on still-open cycles.
        InvoiceOverdueFollowup::query()
            ->where('status', '!=', InvoiceOverdueFollowup::STATUS_CLOSED)
            ->whereNotNull('promised_payment_date')
            ->whereDate('promised_payment_date', '<', $asOf->toDateString())
            ->where('outstanding_amount', '>', 0)
            ->update([
                'status' => InvoiceOverdueFollowup::STATUS_MISSED_PROMISE,
                'missed_commitment' => true,
            ]);

        return compact('opened', 'updated', 'closed');
    }

    public function upsertForInvoice(Invoice $invoice, ?Carbon $asOf = null): string
    {
        $asOf = ($asOf ?? Carbon::today())->copy()->startOfDay();
        $due = $this->resolveDueDate($invoice);
        $outstanding = round((float) $invoice->grand_total - (float) $invoice->paid_amount, 2);
        $daysPastDue = (int) $due->copy()->startOfDay()->diffInDays($asOf, false);

        if ($outstanding <= 0.009 || $daysPastDue <= 0) {
            $existing = InvoiceOverdueFollowup::query()->where('invoice_id', $invoice->id)->first();
            if ($existing && $existing->status !== InvoiceOverdueFollowup::STATUS_CLOSED) {
                $existing->update([
                    'status' => InvoiceOverdueFollowup::STATUS_CLOSED,
                    'outstanding_amount' => max(0, $outstanding),
                    'amount_received' => (float) $invoice->paid_amount,
                    'closed_at' => now(),
                ]);

                return 'updated';
            }

            return 'skipped';
        }

        $escalation = InvoiceOverdueFollowup::escalationForDays($daysPastDue);
        $salespersonId = $invoice->salesperson_id ?: $invoice->customer?->salesperson_id;

        $followup = InvoiceOverdueFollowup::query()->firstOrNew(['invoice_id' => $invoice->id]);
        $isNew = ! $followup->exists;

        $status = $followup->status ?: InvoiceOverdueFollowup::STATUS_OPEN;
        if ($status === InvoiceOverdueFollowup::STATUS_CLOSED) {
            $status = InvoiceOverdueFollowup::STATUS_OPEN;
        }

        if ($followup->promised_payment_date
            && $followup->promised_payment_date->lt($asOf)
            && $outstanding > 0.009
        ) {
            $status = InvoiceOverdueFollowup::STATUS_MISSED_PROMISE;
        }

        $followup->fill([
            'customer_id' => $invoice->customer_id,
            'salesperson_id' => $salespersonId,
            'invoice_amount' => (float) $invoice->grand_total,
            'amount_received' => (float) $invoice->paid_amount,
            'outstanding_amount' => $outstanding,
            'invoice_date' => $invoice->invoice_date,
            'due_date' => $due,
            'overdue_days' => $daysPastDue,
            'escalation_level' => $escalation['level'],
            'action_required' => $escalation['action'],
            'status' => $status,
            'missed_commitment' => $status === InvoiceOverdueFollowup::STATUS_MISSED_PROMISE,
            'closed_at' => null,
        ]);
        $followup->save();

        return $isNew ? 'opened' : 'updated';
    }

    /**
     * @param  array<string, mixed>  $data
     */
    public function recordEntry(InvoiceOverdueFollowup $followup, array $data, User $actor): InvoiceOverdueFollowupEntry
    {
        return DB::transaction(function () use ($followup, $data, $actor) {
            $followedUpAt = ! empty($data['followed_up_at'])
                ? Carbon::parse($data['followed_up_at'])
                : now();

            $promised = filled($data['promised_payment_date'] ?? null)
                ? Carbon::parse($data['promised_payment_date'])->startOfDay()
                : null;

            if ($promised && $promised->lt($followedUpAt->copy()->startOfDay())) {
                throw ValidationException::withMessages([
                    'promised_payment_date' => 'Committed payment date cannot be earlier than the follow-up date.',
                ]);
            }

            $next = filled($data['next_follow_up_at'] ?? null)
                ? Carbon::parse($data['next_follow_up_at'])
                : null;

            if ($next && $next->lt($followedUpAt)) {
                throw ValidationException::withMessages([
                    'next_follow_up_at' => 'Next follow-up date must be on or after the follow-up date.',
                ]);
            }

            $entry = InvoiceOverdueFollowupEntry::create([
                'invoice_overdue_followup_id' => $followup->id,
                'person_spoken_to' => trim((string) $data['person_spoken_to']),
                'mobile_number' => trim((string) $data['mobile_number']),
                'discussion' => trim((string) $data['discussion']),
                'promised_payment_date' => $promised,
                'remarks' => filled($data['remarks'] ?? null) ? trim((string) $data['remarks']) : null,
                'follow_up_mode' => $data['follow_up_mode'] ?? 'call',
                'followed_up_at' => $followedUpAt,
                'next_follow_up_at' => $next,
                'escalation_level' => $followup->escalation_level,
                'recorded_by' => $actor->id,
            ]);

            $status = $promised
                ? InvoiceOverdueFollowup::STATUS_PROMISED
                : InvoiceOverdueFollowup::STATUS_IN_FOLLOWUP;

            $followup->update([
                'status' => $status,
                'promised_payment_date' => $promised?->toDateString() ?? $followup->promised_payment_date,
                'last_follow_up_at' => $followedUpAt,
                'next_follow_up_at' => $next,
                'missed_commitment' => false,
            ]);

            return $entry;
        });
    }

    public function resolveDueDate(Invoice $invoice): Carbon
    {
        if ($invoice->due_date) {
            return Carbon::parse($invoice->due_date)->startOfDay();
        }

        $creditDays = (int) ($invoice->credit_days
            ?? $invoice->customer?->credit_days
            ?? 0);

        $base = $invoice->invoice_date
            ? Carbon::parse($invoice->invoice_date)->startOfDay()
            : Carbon::today();

        return $base->copy()->addDays(max(0, $creditDays));
    }

    /**
     * @return Builder<Invoice>
     */
    public function overdueInvoiceQuery(Carbon $asOf): Builder
    {
        $today = $asOf->toDateString();
        $driver = DB::connection()->getDriverName();
        $impliedDueExpr = $driver === 'sqlite'
            ? "date(invoice_date, '+' || COALESCE(credit_days, 0) || ' days')"
            : 'DATE_ADD(invoice_date, INTERVAL COALESCE(credit_days, 0) DAY)';

        return Invoice::query()
            ->with(['customer'])
            ->whereNotIn('status', ['cancelled', 'canceled', 'draft', 'paid'])
            ->whereRaw('grand_total > paid_amount')
            ->where(function ($q) use ($today, $impliedDueExpr) {
                $q->where(function ($d) use ($today) {
                    $d->whereNotNull('due_date')->whereDate('due_date', '<', $today);
                })->orWhere(function ($d) use ($today, $impliedDueExpr) {
                    $d->whereNull('due_date')
                        ->whereNotNull('invoice_date')
                        ->whereRaw("{$impliedDueExpr} < ?", [$today]);
                });
            });
    }
}
