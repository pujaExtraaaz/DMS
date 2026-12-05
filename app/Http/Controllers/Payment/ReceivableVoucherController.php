<?php

namespace App\Http\Controllers\Payment;

use App\Http\Controllers\Controller;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;
use Tally\Accounting\VoucherEngine;
use Tally\Accounting\VoucherNumberer;
use Tally\Accounting\VoucherStatus;
use Tally\Accounting\VoucherType;
use Tally\Context\WorkspaceContext;
use Tally\Models\Ledger;
use Tally\Models\Voucher;

class ReceivableVoucherController extends Controller
{
    private const TYPES = ['receipt', 'payment', 'contra', 'journal'];

    public function index(Request $request, string $type, WorkspaceContext $context): View|RedirectResponse
    {
        $voucherType = $this->resolveType($type);
        $scope = $this->requireScope($context);
        if ($scope instanceof RedirectResponse) {
            return $scope;
        }
        [$company, $branch, $year] = $scope;

        $search = trim((string) ($request->input('search', $request->input('q', ''))));
        $dateFrom = $request->input('date_from');
        $dateTo = $request->input('date_to');
        $ledgerId = $request->integer('ledger_id') ?: null;

        $vouchers = Voucher::query()
            ->with(['entries.ledger', 'branch'])
            ->where('company_id', $company->id)
            ->where('financial_year_id', $year->id)
            ->where('voucher_type', $voucherType->value)
            ->when($search !== '', function ($query) use ($search) {
                $like = '%'.str_replace(['%', '_'], ['\\%', '\\_'], $search).'%';
                $query->where(function ($inner) use ($like) {
                    $inner->where('voucher_number', 'like', $like)
                        ->orWhere('narration', 'like', $like)
                        ->orWhere('reference_number', 'like', $like);
                });
            })
            ->when(filled($dateFrom), fn ($q) => $q->whereDate('voucher_date', '>=', $dateFrom))
            ->when(filled($dateTo), fn ($q) => $q->whereDate('voucher_date', '<=', $dateTo))
            ->when($ledgerId, fn ($q) => $q->whereHas('entries', fn ($e) => $e->where('ledger_id', $ledgerId)))
            ->orderByDesc('voucher_date')
            ->orderByDesc('id')
            ->paginate(20)
            ->withQueryString();

        [, , $allLedgers] = $this->ledgerSets($company);

        return view('payments.vouchers.index', [
            'type' => $type,
            'voucherType' => $voucherType,
            'vouchers' => $vouchers,
            'company' => $company,
            'branch' => $branch,
            'year' => $year,
            'ledgers' => $allLedgers,
            'dateFrom' => $dateFrom,
            'dateTo' => $dateTo,
            'filters' => [
                'search' => $search,
                'date_from' => $dateFrom,
                'date_to' => $dateTo,
                'ledger_id' => $ledgerId,
            ],
        ]);
    }

    public function create(string $type, WorkspaceContext $context, VoucherNumberer $numbers): View|RedirectResponse
    {
        $voucherType = $this->resolveType($type);
        $scope = $this->requireScope($context);
        if ($scope instanceof RedirectResponse) {
            return $scope;
        }
        [$company, $branch, $year] = $scope;

        [$partyLedgers, $cashBankLedgers, $allLedgers] = $this->ledgerSets($company);

        return view('payments.vouchers.create', [
            'type' => $type,
            'voucherType' => $voucherType,
            'company' => $company,
            'branch' => $branch,
            'year' => $year,
            'partyLedgers' => $partyLedgers,
            'cashBankLedgers' => $cashBankLedgers,
            'allLedgers' => $allLedgers,
            'nextNumber' => $numbers->peek($company, $branch, $year, $voucherType),
            'defaultDate' => app(\Tally\Context\WorkingCalendar::class)->date($company, request()->user(), $year),
        ]);
    }

    public function store(Request $request, string $type, WorkspaceContext $context, VoucherEngine $engine): RedirectResponse
    {
        $voucherType = $this->resolveType($type);
        $scope = $this->requireScope($context);
        if ($scope instanceof RedirectResponse) {
            return $scope;
        }
        [$company, $branch, $year] = $scope;

        $validated = $request->validate([
            'voucher_date' => ['required', 'date'],
            'reference_number' => ['nullable', 'string', 'max:50'],
            'narration' => ['nullable', 'string', 'max:1000'],
            'action' => ['required', Rule::in(['draft', 'post'])],
            'party_ledger_id' => ['nullable', 'integer'],
            'cash_bank_ledger_id' => ['nullable', 'integer'],
            'from_ledger_id' => ['nullable', 'integer'],
            'to_ledger_id' => ['nullable', 'integer'],
            'amount' => ['nullable', 'numeric', 'min:0.01'],
            'entries' => ['nullable', 'array', 'min:1'],
            'entries.*.ledger_id' => ['nullable', 'integer'],
            'entries.*.debit' => ['nullable', 'numeric', 'min:0'],
            'entries.*.credit' => ['nullable', 'numeric', 'min:0'],
            'entries.*.narration' => ['nullable', 'string', 'max:500'],
        ]);

        $entries = $this->buildEntries($voucherType, $validated);
        if (count($entries) < 2) {
            throw ValidationException::withMessages([
                'entries' => 'Add at least two ledger lines with amounts.',
            ]);
        }

        $input = [
            'voucher_date' => $validated['voucher_date'],
            'reference_number' => $validated['reference_number'] ?? '',
            'narration' => $validated['narration'] ?? '',
            'action' => $validated['action'],
            'entries' => $entries,
            'allocations' => [],
            'is_invoice' => false,
            'is_post_dated' => false,
            'is_optional' => false,
            'is_memo' => false,
        ];

        $post = $validated['action'] === 'post';

        try {
            $voucher = $engine->save(
                $company,
                $branch,
                $year,
                $request->user(),
                $voucherType,
                $input,
                $post,
            );
        } catch (ValidationException $e) {
            throw $e;
        }

        return redirect()
            ->route('receivables.vouchers.show', ['type' => $type, 'voucher' => $voucher])
            ->with('success', $post
                ? $voucherType->label().' posted.'
                : $voucherType->label().' saved as draft.');
    }

    public function show(string $type, Voucher $voucher, WorkspaceContext $context): View|RedirectResponse
    {
        $voucherType = $this->resolveType($type);
        $scope = $this->requireScope($context);
        if ($scope instanceof RedirectResponse) {
            return $scope;
        }
        [$company] = $scope;

        if ((int) $voucher->company_id !== (int) $company->id || $voucher->voucher_type !== $voucherType) {
            abort(404);
        }

        $voucher->load(['entries.ledger', 'creator', 'branch', 'financialYear']);

        return view('payments.vouchers.show', [
            'type' => $type,
            'voucherType' => $voucherType,
            'voucher' => $voucher,
            'company' => $company,
        ]);
    }

    public function edit(string $type, Voucher $voucher, WorkspaceContext $context, VoucherNumberer $numbers): View|RedirectResponse
    {
        $voucherType = $this->resolveType($type);
        $scope = $this->requireScope($context);
        if ($scope instanceof RedirectResponse) {
            return $scope;
        }
        [$company, $branch, $year] = $scope;

        if ((int) $voucher->company_id !== (int) $company->id || $voucher->voucher_type !== $voucherType) {
            abort(404);
        }

        if ($voucher->isCancelled()) {
            return redirect()
                ->route('receivables.vouchers.show', ['type' => $type, 'voucher' => $voucher])
                ->with('error', 'Cancelled vouchers cannot be edited.');
        }

        $voucher->load('entries.ledger');
        [$partyLedgers, $cashBankLedgers, $allLedgers] = $this->ledgerSets($company);

        $defaults = $this->formDefaultsFromVoucher($voucherType, $voucher);

        return view('payments.vouchers.edit', [
            'type' => $type,
            'voucherType' => $voucherType,
            'voucher' => $voucher,
            'company' => $company,
            'branch' => $branch,
            'year' => $year,
            'partyLedgers' => $partyLedgers,
            'cashBankLedgers' => $cashBankLedgers,
            'allLedgers' => $allLedgers,
            'defaults' => $defaults,
            'nextNumber' => $voucher->voucher_number ?: $numbers->peek($company, $branch, $year, $voucherType),
            'defaultDate' => optional($voucher->voucher_date)->format('Y-m-d')
                ?: app(\Tally\Context\WorkingCalendar::class)->date($company, request()->user(), $year),
        ]);
    }

    public function update(Request $request, string $type, Voucher $voucher, WorkspaceContext $context, VoucherEngine $engine): RedirectResponse
    {
        $voucherType = $this->resolveType($type);
        $scope = $this->requireScope($context);
        if ($scope instanceof RedirectResponse) {
            return $scope;
        }
        [$company, $branch, $year] = $scope;

        if ((int) $voucher->company_id !== (int) $company->id || $voucher->voucher_type !== $voucherType) {
            abort(404);
        }

        if ($voucher->isCancelled()) {
            return redirect()
                ->route('receivables.vouchers.show', ['type' => $type, 'voucher' => $voucher])
                ->with('error', 'Cancelled vouchers cannot be edited.');
        }

        $validated = $request->validate([
            'voucher_date' => ['required', 'date'],
            'reference_number' => ['nullable', 'string', 'max:50'],
            'narration' => ['nullable', 'string', 'max:1000'],
            'action' => ['required', Rule::in(['draft', 'post'])],
            'party_ledger_id' => ['nullable', 'integer'],
            'cash_bank_ledger_id' => ['nullable', 'integer'],
            'from_ledger_id' => ['nullable', 'integer'],
            'to_ledger_id' => ['nullable', 'integer'],
            'amount' => ['nullable', 'numeric', 'min:0.01'],
            'entries' => ['nullable', 'array', 'min:1'],
            'entries.*.ledger_id' => ['nullable', 'integer'],
            'entries.*.debit' => ['nullable', 'numeric', 'min:0'],
            'entries.*.credit' => ['nullable', 'numeric', 'min:0'],
            'entries.*.narration' => ['nullable', 'string', 'max:500'],
        ]);

        $entries = $this->buildEntries($voucherType, $validated);
        if (count($entries) < 2) {
            throw ValidationException::withMessages([
                'entries' => 'Add at least two ledger lines with amounts.',
            ]);
        }

        $input = [
            'voucher_date' => $validated['voucher_date'],
            'reference_number' => $validated['reference_number'] ?? '',
            'narration' => $validated['narration'] ?? '',
            'action' => $validated['action'],
            'entries' => $entries,
            'allocations' => [],
            'is_invoice' => false,
            'is_post_dated' => false,
            'is_optional' => false,
            'is_memo' => false,
        ];

        $wasPosted = $voucher->isPosted();
        $post = $wasPosted || $validated['action'] === 'post';

        if ($wasPosted) {
            $voucher = $engine->alter(
                $company,
                $voucher->branch ?? $branch,
                $voucher->financialYear ?? $year,
                $request->user(),
                $input,
                $voucher,
            );
        } else {
            $voucher = $engine->save(
                $company,
                $voucher->branch ?? $branch,
                $voucher->financialYear ?? $year,
                $request->user(),
                $voucherType,
                $input,
                $post,
                $voucher,
            );
        }

        return redirect()
            ->route('receivables.vouchers.show', ['type' => $type, 'voucher' => $voucher])
            ->with('success', $post
                ? $voucherType->label().' updated and posted.'
                : $voucherType->label().' updated.');
    }

    public function destroy(string $type, Voucher $voucher, WorkspaceContext $context, VoucherEngine $engine): RedirectResponse
    {
        $voucherType = $this->resolveType($type);
        $scope = $this->requireScope($context);
        if ($scope instanceof RedirectResponse) {
            return $scope;
        }
        [$company] = $scope;

        if ((int) $voucher->company_id !== (int) $company->id || $voucher->voucher_type !== $voucherType) {
            abort(404);
        }

        if ($voucher->isCancelled()) {
            return redirect()
                ->route('receivables.vouchers.show', ['type' => $type, 'voucher' => $voucher])
                ->with('error', 'Voucher is already cancelled.');
        }

        if ($voucher->isDraft()) {
            $engine->deleteDraft($voucher);

            return redirect()
                ->route('receivables.vouchers.index', $type)
                ->with('success', $voucherType->label().' deleted.');
        }

        $engine->cancel($voucher);

        return redirect()
            ->route('receivables.vouchers.index', $type)
            ->with('success', $voucherType->label().' cancelled.');
    }

    public function cancel(string $type, Voucher $voucher, WorkspaceContext $context, VoucherEngine $engine): RedirectResponse
    {
        $voucherType = $this->resolveType($type);
        $scope = $this->requireScope($context);
        if ($scope instanceof RedirectResponse) {
            return $scope;
        }
        [$company] = $scope;

        if ((int) $voucher->company_id !== (int) $company->id || $voucher->voucher_type !== $voucherType) {
            abort(404);
        }

        if ($voucher->isCancelled()) {
            return redirect()
                ->route('receivables.vouchers.show', ['type' => $type, 'voucher' => $voucher])
                ->with('error', 'Voucher is already cancelled.');
        }

        if ($voucher->isDraft()) {
            $engine->deleteDraft($voucher);

            return redirect()
                ->route('receivables.vouchers.index', $type)
                ->with('success', $voucherType->label().' draft deleted.');
        }

        $engine->cancel($voucher);

        return redirect()
            ->route('receivables.vouchers.show', ['type' => $type, 'voucher' => $voucher])
            ->with('success', $voucherType->label().' cancelled.');
    }

    /**
     * @return array<string, mixed>
     */
    private function formDefaultsFromVoucher(VoucherType $type, Voucher $voucher): array
    {
        $entries = $voucher->entries;
        $debitEntry = $entries->first(fn ($e) => (float) $e->debit > 0);
        $creditEntry = $entries->first(fn ($e) => (float) $e->credit > 0);
        $amount = (float) ($debitEntry?->debit ?: $creditEntry?->credit ?: $voucher->total_debit ?: 0);

        if ($type === VoucherType::Contra) {
            return [
                'from_ledger_id' => (string) ($creditEntry?->ledger_id ?? ''),
                'to_ledger_id' => (string) ($debitEntry?->ledger_id ?? ''),
                'amount' => $amount > 0 ? number_format($amount, 2, '.', '') : '',
                'entries' => [],
            ];
        }

        if ($type === VoucherType::Journal) {
            return [
                'from_ledger_id' => '',
                'to_ledger_id' => '',
                'amount' => '',
                'party_ledger_id' => '',
                'cash_bank_ledger_id' => '',
                'entries' => $entries->map(fn ($e) => [
                    'ledger_id' => (string) $e->ledger_id,
                    'debit' => (float) $e->debit > 0 ? number_format((float) $e->debit, 2, '.', '') : '',
                    'credit' => (float) $e->credit > 0 ? number_format((float) $e->credit, 2, '.', '') : '',
                    'narration' => $e->narration ?? '',
                ])->values()->all(),
            ];
        }

        if ($type === VoucherType::Receipt) {
            return [
                'party_ledger_id' => (string) ($creditEntry?->ledger_id ?? ''),
                'cash_bank_ledger_id' => (string) ($debitEntry?->ledger_id ?? ''),
                'amount' => $amount > 0 ? number_format($amount, 2, '.', '') : '',
                'entries' => [],
            ];
        }

        // Payment
        return [
            'party_ledger_id' => (string) ($debitEntry?->ledger_id ?? ''),
            'cash_bank_ledger_id' => (string) ($creditEntry?->ledger_id ?? ''),
            'amount' => $amount > 0 ? number_format($amount, 2, '.', '') : '',
            'entries' => [],
        ];
    }

    private function resolveType(string $type): VoucherType
    {
        if (! in_array($type, self::TYPES, true)) {
            abort(404);
        }

        return match ($type) {
            'receipt' => VoucherType::Receipt,
            'payment' => VoucherType::Payment,
            'contra' => VoucherType::Contra,
            default => VoucherType::Journal,
        };
    }

    /**
     * @return array{0: \Tally\Models\Company, 1: \Tally\Models\Branch, 2: \Tally\Models\FinancialYear}|RedirectResponse
     */
    private function requireScope(WorkspaceContext $context): array|RedirectResponse
    {
        $context->resolve();
        $company = $context->company();
        $branch = $context->branch();
        $year = $context->financialYear();

        if (! $company || ! $branch || ! $year) {
            return redirect()
                ->route('books.tally.dashboard')
                ->with('error', 'Select company, branch, and financial year before recording vouchers.');
        }

        return [$company, $branch, $year];
    }

    /**
     * @return array{0: \Illuminate\Support\Collection, 1: \Illuminate\Support\Collection, 2: \Illuminate\Support\Collection}
     */
    private function ledgerSets(\Tally\Models\Company $company): array
    {
        $ledgers = $company->ledgers()
            ->with('accountGroup.parent')
            ->where('is_active', true)
            ->orderBy('name')
            ->get();

        $cashBank = $ledgers->filter(fn (Ledger $ledger) => $ledger->isCashOrBank())->values();
        $party = $ledgers->filter(fn (Ledger $ledger) => $ledger->isCustomer() || $ledger->isSupplier())->values();

        return [$party, $cashBank, $ledgers->values()];
    }

    /**
     * @param  array<string, mixed>  $data
     * @return list<array<string, mixed>>
     */
    private function buildEntries(VoucherType $type, array $data): array
    {
        if ($type === VoucherType::Journal) {
            $rows = [];
            foreach ($data['entries'] ?? [] as $entry) {
                $ledgerId = (int) ($entry['ledger_id'] ?? 0);
                $debit = (float) ($entry['debit'] ?? 0);
                $credit = (float) ($entry['credit'] ?? 0);
                if ($ledgerId <= 0 || ($debit <= 0 && $credit <= 0)) {
                    continue;
                }
                $rows[] = [
                    'ledger_id' => $ledgerId,
                    'debit' => $debit > 0 ? number_format($debit, 2, '.', '') : '0',
                    'credit' => $credit > 0 ? number_format($credit, 2, '.', '') : '0',
                    'narration' => $entry['narration'] ?? null,
                    'reference' => null,
                ];
            }

            return $rows;
        }

        $amount = round((float) ($data['amount'] ?? 0), 2);
        if ($amount <= 0) {
            throw ValidationException::withMessages([
                'amount' => 'Enter a valid amount.',
            ]);
        }
        $amountStr = number_format($amount, 2, '.', '');

        if ($type === VoucherType::Contra) {
            $from = (int) ($data['from_ledger_id'] ?? 0);
            $to = (int) ($data['to_ledger_id'] ?? 0);
            if ($from <= 0 || $to <= 0 || $from === $to) {
                throw ValidationException::withMessages([
                    'from_ledger_id' => 'Select different From and To cash/bank ledgers.',
                ]);
            }

            return [
                ['ledger_id' => $to, 'debit' => $amountStr, 'credit' => '0', 'narration' => null, 'reference' => null],
                ['ledger_id' => $from, 'debit' => '0', 'credit' => $amountStr, 'narration' => null, 'reference' => null],
            ];
        }

        $party = (int) ($data['party_ledger_id'] ?? 0);
        $cashBank = (int) ($data['cash_bank_ledger_id'] ?? 0);
        if ($party <= 0 || $cashBank <= 0) {
            throw ValidationException::withMessages([
                'party_ledger_id' => 'Select both party ledger and cash/bank ledger.',
            ]);
        }

        if ($type === VoucherType::Receipt) {
            // Debit cash/bank, credit party (debtor)
            return [
                ['ledger_id' => $cashBank, 'debit' => $amountStr, 'credit' => '0', 'narration' => null, 'reference' => null],
                ['ledger_id' => $party, 'debit' => '0', 'credit' => $amountStr, 'narration' => null, 'reference' => null],
            ];
        }

        // Payment: debit party (or expense/creditor), credit cash/bank
        return [
            ['ledger_id' => $party, 'debit' => $amountStr, 'credit' => '0', 'narration' => null, 'reference' => null],
            ['ledger_id' => $cashBank, 'debit' => '0', 'credit' => $amountStr, 'narration' => null, 'reference' => null],
        ];
    }
}
