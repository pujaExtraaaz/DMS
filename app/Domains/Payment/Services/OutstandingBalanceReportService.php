<?php

namespace App\Domains\Payment\Services;

use App\Domains\Master\Models\Customer;
use App\Domains\Purchasing\Models\PurchaseInvoice;
use App\Domains\Sales\Models\Invoice;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;

class OutstandingBalanceReportService
{
    public const BUCKET_NOT_DUE = 'Not Due';

    public const BUCKET_1_30 = '1–30 days';

    public const BUCKET_31_60 = '31–60 days';

    public const BUCKET_61_90 = '61–90 days';

    public const BUCKET_90_PLUS = '90+ days';

    public const BUCKETS = [
        self::BUCKET_NOT_DUE,
        self::BUCKET_1_30,
        self::BUCKET_31_60,
        self::BUCKET_61_90,
        self::BUCKET_90_PLUS,
    ];

    public const STATUS_NOT_DUE = 'not_due';

    public const STATUS_DUE_TODAY = 'due_today';

    public const STATUS_PARTIAL = 'partial';

    public const STATUS_OVERDUE = 'overdue';

    public const STATUSES = [
        self::STATUS_NOT_DUE => 'Not Due',
        self::STATUS_DUE_TODAY => 'Due Today',
        self::STATUS_PARTIAL => 'Partial',
        self::STATUS_OVERDUE => 'Overdue',
    ];

    /**
     * @return array{rows: Collection<int, array<string, mixed>>, totals: array<string, float>, grand_total: float}
     */
    public function build(Request $request, string $viewMode = 'receivables'): array
    {
        $rows = $viewMode === 'payables'
            ? $this->receivableStylePayables($request)
            : $this->receivables($request);

        $rows = $this->applyRowFilters($rows, $request);

        $totals = $this->emptyTotals();
        foreach ($rows as $row) {
            $totals[$row['bucket']] = ($totals[$row['bucket']] ?? 0) + (float) $row['outstanding'];
        }

        return [
            'rows' => $rows->values(),
            'totals' => $totals,
            'grand_total' => (float) $rows->sum('outstanding'),
        ];
    }

    /**
     * @return Collection<int, array<string, mixed>>
     */
    protected function receivables(Request $request): Collection
    {
        $today = Carbon::today();

        $invoices = Invoice::query()
            ->with([
                'customer.area',
                'customer.salesperson',
                'customer.branch',
                'customer.company',
                'customer.addresses',
                'salesperson',
                'billingAddress',
                'company',
            ])
            ->whereRaw('grand_total > paid_amount')
            ->whereNotIn('status', ['cancelled', 'canceled', 'draft'])
            ->when($request->filled('company_id'), fn ($q) => $q->where('company_id', $request->company_id))
            ->when($request->filled('branch_id'), function ($q) use ($request) {
                $q->whereHas('customer', fn ($c) => $c->where('branch_id', $request->branch_id));
            })
            ->when($request->filled('salesperson_id'), function ($q) use ($request) {
                $q->where(function ($inner) use ($request) {
                    $inner->where('salesperson_id', $request->salesperson_id)
                        ->orWhereHas('customer', fn ($c) => $c->where('salesperson_id', $request->salesperson_id));
                });
            })
            ->when($request->filled('area_id'), function ($q) use ($request) {
                $q->whereHas('customer', fn ($c) => $c->where('area_id', $request->area_id));
            })
            ->when($request->filled('customer_id') || $request->filled('party_id'), function ($q) use ($request) {
                $q->where('customer_id', $request->input('customer_id', $request->input('party_id')));
            })
            ->when($request->filled('due_from'), fn ($q) => $q->whereDate('due_date', '>=', $request->due_from))
            ->when($request->filled('due_to'), fn ($q) => $q->whereDate('due_date', '<=', $request->due_to))
            ->orderBy('due_date')
            ->orderBy('invoice_date')
            ->get();

        return $invoices->map(function (Invoice $invoice) use ($today) {
            $party = $invoice->customer;
            $outstanding = round((float) $invoice->grand_total - (float) $invoice->paid_amount, 2);
            $due = $this->resolveDueDate(
                $invoice->due_date,
                $invoice->invoice_date,
                (int) ($invoice->credit_days ?? $party?->credit_days ?? 0)
            );
            $daysPastDue = $this->daysPastDue($due, $today);
            $paid = (float) $invoice->paid_amount;
            $statusKey = $this->collectionStatusKey($daysPastDue, $paid, $outstanding);
            $salesperson = $invoice->salesperson ?: $party?->salesperson;

            return [
                'side' => 'receivable',
                'document' => $invoice,
                'document_no' => $invoice->invoice_no,
                'document_url' => route('invoices.show', $invoice),
                'party' => $party,
                'party_name' => $party?->name ?? '—',
                'party_url' => $party ? route('masters.customers.show', $party) : null,
                'city' => $this->resolveCity($party, $invoice->billingAddress),
                'salesperson' => $salesperson?->name ?: '—',
                'salesperson_id' => $salesperson?->id,
                'outstanding' => $outstanding,
                'due_date' => $due,
                'days_past_due' => $daysPastDue,
                'ageing_days' => max(0, $daysPastDue),
                'bucket' => $this->bucketFor($daysPastDue),
                'status_key' => $statusKey,
                'status_label' => self::STATUSES[$statusKey] ?? ucfirst(str_replace('_', ' ', $statusKey)),
                'company_id' => $invoice->company_id ?? $party?->company_id,
                'branch_id' => $party?->branch_id,
                'area_id' => $party?->area_id,
            ];
        })->filter(fn (array $row) => $row['outstanding'] > 0.009)->values();
    }

    /**
     * @return Collection<int, array<string, mixed>>
     */
    protected function receivableStylePayables(Request $request): Collection
    {
        $today = Carbon::today();

        $invoices = PurchaseInvoice::query()
            ->with([
                'supplier.area',
                'supplier.salesperson',
                'supplier.branch',
                'supplier.company',
                'supplier.addresses',
                'billingAddress',
                'company',
                'branch',
            ])
            ->withSum([
                'supplierPayments as paid_amount' => fn ($q) => $q->where('status', 'posted'),
            ], 'amount')
            ->whereNotIn('status', ['draft', 'cancelled', 'canceled'])
            ->when($request->filled('company_id'), fn ($q) => $q->where('company_id', $request->company_id))
            ->when($request->filled('branch_id'), function ($q) use ($request) {
                $q->where(function ($inner) use ($request) {
                    $inner->where('branch_id', $request->branch_id)
                        ->orWhereHas('supplier', fn ($s) => $s->where('branch_id', $request->branch_id));
                });
            })
            ->when($request->filled('salesperson_id'), function ($q) use ($request) {
                $q->whereHas('supplier', fn ($s) => $s->where('salesperson_id', $request->salesperson_id));
            })
            ->when($request->filled('area_id'), function ($q) use ($request) {
                $q->whereHas('supplier', fn ($s) => $s->where('area_id', $request->area_id));
            })
            ->when($request->filled('customer_id') || $request->filled('party_id') || $request->filled('supplier_id'), function ($q) use ($request) {
                $partyId = $request->input('supplier_id', $request->input('customer_id', $request->input('party_id')));
                $q->where('supplier_id', $partyId);
            })
            ->when($request->filled('due_from'), fn ($q) => $q->whereDate('due_date', '>=', $request->due_from))
            ->when($request->filled('due_to'), fn ($q) => $q->whereDate('due_date', '<=', $request->due_to))
            ->orderBy('due_date')
            ->orderBy('invoice_date')
            ->get();

        return $invoices->map(function (PurchaseInvoice $invoice) use ($today) {
            $party = $invoice->supplier;
            $paid = (float) ($invoice->paid_amount ?? 0);
            $outstanding = round((float) $invoice->grand_total - $paid, 2);
            if ($invoice->status === 'paid') {
                $outstanding = 0;
            }

            $due = $this->resolveDueDate(
                $invoice->due_date,
                $invoice->invoice_date,
                (int) ($invoice->credit_days ?? $party?->credit_days ?? 0)
            );
            $daysPastDue = $this->daysPastDue($due, $today);
            $statusKey = $this->collectionStatusKey($daysPastDue, $paid, $outstanding);
            $salesperson = $party?->salesperson;

            return [
                'side' => 'payable',
                'document' => $invoice,
                'document_no' => $invoice->invoice_no,
                'document_url' => route('purchasing.invoices.show', $invoice),
                'party' => $party,
                'party_name' => $party?->name ?? '—',
                'party_url' => $party ? route('masters.customers.show', $party) : null,
                'city' => $this->resolveCity($party, $invoice->billingAddress),
                'salesperson' => $salesperson?->name ?: '—',
                'salesperson_id' => $salesperson?->id,
                'outstanding' => $outstanding,
                'due_date' => $due,
                'days_past_due' => $daysPastDue,
                'ageing_days' => max(0, $daysPastDue),
                'bucket' => $this->bucketFor($daysPastDue),
                'status_key' => $statusKey,
                'status_label' => self::STATUSES[$statusKey] ?? ucfirst(str_replace('_', ' ', $statusKey)),
                'company_id' => $invoice->company_id ?? $party?->company_id,
                'branch_id' => $invoice->branch_id ?? $party?->branch_id,
                'area_id' => $party?->area_id,
            ];
        })->filter(fn (array $row) => $row['outstanding'] > 0.009)->values();
    }

    /**
     * @param  Collection<int, array<string, mixed>>  $rows
     * @return Collection<int, array<string, mixed>>
     */
    protected function applyRowFilters(Collection $rows, Request $request): Collection
    {
        if ($request->filled('collection_status')) {
            $rows = $rows->where('status_key', $request->collection_status);
        }

        if ($request->filled('ageing') || $request->filled('ageing_bucket')) {
            $wanted = $this->normalizeAgeingFilter((string) $request->input('ageing', $request->input('ageing_bucket')));
            $rows = $rows->filter(fn (array $row) => $row['bucket'] === $wanted);
        }

        if ($request->filled('search')) {
            $tokens = preg_split('/\s+/', mb_strtolower(trim((string) $request->search))) ?: [];
            $rows = $rows->filter(function (array $row) use ($tokens) {
                $hay = mb_strtolower(implode(' ', array_filter([
                    $row['party_name'] ?? '',
                    $row['city'] ?? '',
                    $row['salesperson'] ?? '',
                    $row['document_no'] ?? '',
                    $row['bucket'] ?? '',
                    $row['status_label'] ?? '',
                ])));

                foreach ($tokens as $token) {
                    if ($token !== '' && ! str_contains($hay, $token)) {
                        return false;
                    }
                }

                return true;
            });
        }

        return $rows->values();
    }

    protected function resolveDueDate(mixed $dueDate, mixed $docDate, int $creditDays): Carbon
    {
        if ($dueDate) {
            return Carbon::parse($dueDate)->startOfDay();
        }

        $base = $docDate ? Carbon::parse($docDate)->startOfDay() : Carbon::today();

        return $base->copy()->addDays(max(0, $creditDays));
    }

    protected function daysPastDue(Carbon $due, Carbon $today): int
    {
        return (int) $due->copy()->startOfDay()->diffInDays($today->copy()->startOfDay(), false);
    }

    public function bucketFor(int $daysPastDue): string
    {
        if ($daysPastDue <= 0) {
            return self::BUCKET_NOT_DUE;
        }
        if ($daysPastDue <= 30) {
            return self::BUCKET_1_30;
        }
        if ($daysPastDue <= 60) {
            return self::BUCKET_31_60;
        }
        if ($daysPastDue <= 90) {
            return self::BUCKET_61_90;
        }

        return self::BUCKET_90_PLUS;
    }

    protected function collectionStatusKey(int $daysPastDue, float $paid, float $outstanding): string
    {
        if ($daysPastDue > 0) {
            return self::STATUS_OVERDUE;
        }
        if ($daysPastDue === 0) {
            return self::STATUS_DUE_TODAY;
        }
        if ($paid > 0.009 && $outstanding > 0.009) {
            return self::STATUS_PARTIAL;
        }

        return self::STATUS_NOT_DUE;
    }

    protected function resolveCity(?Customer $party, mixed $billingAddress = null): string
    {
        if ($billingAddress && filled($billingAddress->city ?? null)) {
            return (string) $billingAddress->city;
        }

        if (! $party) {
            return '—';
        }

        $addresses = $party->relationLoaded('addresses')
            ? $party->addresses
            : collect();

        $preferred = $addresses->first(function ($addr) {
            return $addr->is_active
                && filled($addr->city)
                && in_array($addr->type, ['billing', 'both', null, ''], true);
        }) ?? $addresses->first(fn ($addr) => filled($addr->city));

        return filled($preferred?->city) ? (string) $preferred->city : '—';
    }

    protected function normalizeAgeingFilter(string $value): string
    {
        $normalized = strtolower(str_replace([' ', '–', '—'], ['', '-', '-'], $value));

        return match ($normalized) {
            'notdue', 'current', 'not_due' => self::BUCKET_NOT_DUE,
            '1-30', '1-30days', 'b1_30' => self::BUCKET_1_30,
            '31-60', '31-60days', 'b31_60' => self::BUCKET_31_60,
            '61-90', '61-90days', 'b61_90' => self::BUCKET_61_90,
            '90+', '90+days', '90plus', 'b90_plus' => self::BUCKET_90_PLUS,
            default => in_array($value, self::BUCKETS, true) ? $value : $value,
        };
    }

    /**
     * @return array<string, float>
     */
    public function emptyTotals(): array
    {
        return array_fill_keys(self::BUCKETS, 0.0);
    }
}
