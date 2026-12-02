<?php

namespace App\Http\Controllers\Purchasing;

use App\Domains\Banking\Models\OdAccount;
use App\Domains\Master\Models\Customer;
use App\Domains\Organization\Models\Company;
use App\Domains\Organization\Services\FinancialYearService;
use App\Domains\Purchasing\Models\PurchaseInvoice;
use App\Domains\Purchasing\Models\SupplierPayment;
use App\Domains\Purchasing\Services\SupplierPaymentService;
use App\Http\Controllers\Controller;
use App\Support\Traits\SortableAndSearchable;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;
use InvalidArgumentException;

class SupplierPaymentController extends Controller
{
    use SortableAndSearchable;

    public function __construct(
        protected SupplierPaymentService $supplierPaymentService,
        protected FinancialYearService $financialYearService,
    ) {}

    public function index(Request $request): View
    {
        $query = SupplierPayment::query()
            ->with(['supplier', 'purchaseInvoice'])
            ->when($request->filled('supplier_id'), fn ($q) => $q->where('supplier_id', $request->supplier_id))
            ->when($request->filled('status'), fn ($q) => $q->where('status', $request->status))
            ->when($request->filled('method'), fn ($q) => $q->where('method', $request->method))
            ->when($request->filled('date_from'), fn ($q) => $q->whereDate('payment_date', '>=', $request->date_from))
            ->when($request->filled('date_to'), fn ($q) => $q->whereDate('payment_date', '<=', $request->date_to));

        $this->applySearch(
            $query,
            $request->input('search'),
            ['payment_no', 'reference_no', 'method', 'status', 'notes'],
            ['supplier' => ['name'], 'purchaseInvoice' => ['invoice_no']]
        );

        $allowedSorts = [
            'payment_no' => 'payment_no',
            'amount' => 'amount',
            'method' => 'method',
            'status' => 'status',
            'payment_date' => 'payment_date',
            'supplier' => function ($q, $dir) {
                $q->join('customers', 'supplier_payments.supplier_id', '=', 'customers.id')
                    ->orderBy('customers.name', $dir)
                    ->select('supplier_payments.*');
            },
        ];

        $sortData = $this->applySorting(
            $query,
            $request,
            $allowedSorts,
            defaultSort: 'payment_date',
            defaultDirection: 'desc'
        );

        return view('purchasing.supplier-payments.index', [
            'items' => $query->paginate(15)->withQueryString(),
            'suppliers' => Customer::query()->suppliers()->where('is_active', true)->orderBy('name')->get(),
            'filters' => $request->only(['search', 'supplier_id', 'status', 'method', 'date_from', 'date_to']),
            'sort' => $sortData['sort'],
            'direction' => $sortData['direction'],
        ]);
    }

    public function create(Request $request): View
    {
        $companyId = $request->user()?->company_id;
        if (! $companyId && $request->filled('supplier_id')) {
            $companyId = Customer::query()->whereKey($request->integer('supplier_id'))->value('company_id');
        }
        $companyId = $companyId ?: Company::defaultCompanyId();

        return view('purchasing.supplier-payments.form', [
            'item' => new SupplierPayment([
                'payment_date' => now()->toDateString(),
                'supplier_id' => $request->input('supplier_id'),
                'purchase_invoice_id' => $request->input('purchase_invoice_id'),
                'method' => 'bank',
            ]),
            'suppliers' => Customer::query()->suppliers()->where('is_active', true)->orderBy('name')->get(),
            'invoices' => PurchaseInvoice::with('supplier')
                ->where('status', 'posted')
                ->when($companyId, fn ($q) => $q->where('company_id', $companyId))
                ->orderByDesc('invoice_date')
                ->limit(500)
                ->get(),
            'bankAccounts' => $this->resolveCompanyBankAccounts($companyId ? (int) $companyId : null),
            'bankSetupUrl' => route('organization.company-profile'),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'supplier_id' => 'required|exists:customers,id',
            'purchase_invoice_id' => 'nullable|exists:purchase_invoices,id',
            'payment_date' => 'required|date',
            'amount' => 'required|numeric|gt:0',
            'method' => 'required|in:cash,upi,bank,cheque,other',
            'bank_account_no' => 'required_if:method,bank,cheque|nullable|string|max:64',
            'upi_id' => 'required_if:method,upi|nullable|string|max:120',
            'reference_no' => 'required_if:method,bank,upi|nullable|string|max:80',
            'cheque_number' => 'required_if:method,cheque|nullable|string|max:50',
            'cheque_date' => 'required_if:method,cheque|nullable|date',
            'notes' => 'nullable|string',
        ], [
            'amount.gt' => 'Payment amount must be greater than zero.',
            'bank_account_no.required_if' => 'Please select a company bank account for this payment method.',
            'upi_id.required_if' => 'Please select a UPI ID for UPI payments.',
            'reference_no.required_if' => 'Transaction Reference / UTR Number is required for Bank and UPI payments.',
            'cheque_number.required_if' => 'Cheque Number is required for Cheque payments.',
            'cheque_date.required_if' => 'Cheque Date is required for Cheque payments.',
        ]);

        $supplierCompanyId = Customer::query()->whereKey($validated['supplier_id'])->value('company_id');
        $userCompanyId = $request->user()?->company_id;

        if ($userCompanyId && $supplierCompanyId && (int) $userCompanyId !== (int) $supplierCompanyId) {
            throw ValidationException::withMessages([
                'supplier_id' => 'Selected supplier belongs to a different company.',
            ]);
        }

        $companyId = $supplierCompanyId ?: ($userCompanyId ?: Company::defaultCompanyId());
        $validated['company_id'] = $companyId;

        $method = $validated['method'];
        $accounts = $this->resolveCompanyBankAccounts($companyId ? (int) $companyId : null);

        if (in_array($method, ['bank', 'cheque'], true)) {
            $selectedAccNo = trim((string) ($validated['bank_account_no'] ?? ''));
            $matched = $accounts->firstWhere('account_number', $selectedAccNo);

            if (! $matched) {
                throw ValidationException::withMessages([
                    'bank_account_no' => 'Selected bank account is invalid or inactive for this company.',
                ]);
            }

            $validated['od_account_id'] = $matched['od_account_id'];
            $validated['bank_account_no'] = $matched['account_number'];
            $validated['bank_name'] = $matched['bank_name'];
        } elseif ($method === 'upi') {
            $upiId = trim((string) ($validated['upi_id'] ?? ''));
            $matched = $accounts->first(fn ($acc) => strcasecmp((string) ($acc['upi_id'] ?? ''), $upiId) === 0);

            if (! $matched) {
                throw ValidationException::withMessages([
                    'upi_id' => 'Selected UPI ID is invalid or not configured for this company.',
                ]);
            }

            $validated['od_account_id'] = $matched['od_account_id'];
            $validated['bank_account_no'] = $matched['account_number'];
            $validated['bank_name'] = $matched['bank_name'];
        } else {
            $validated['od_account_id'] = null;
            $validated['bank_account_no'] = null;
            $validated['bank_name'] = null;
        }

        unset($validated['upi_id']);

        if ($method === 'cheque') {
            $validated['cheque_number'] = trim((string) ($validated['cheque_number'] ?? ''));
            $validated['reference_no'] = null;
        } elseif ($method === 'cash') {
            $validated['cheque_number'] = null;
            $validated['cheque_date'] = null;
            $validated['reference_no'] = null;
        } else {
            $validated['cheque_number'] = null;
            $validated['cheque_date'] = null;
            $validated['reference_no'] = filled($validated['reference_no'] ?? null)
                ? trim((string) $validated['reference_no'])
                : null;
        }

        try {
            $payment = $this->supplierPaymentService->create($validated, $request->user());
        } catch (InvalidArgumentException $e) {
            return $this->flashError($e->getMessage());
        }

        return $this->flashSuccess('Supplier payment recorded.', 'purchasing.supplier-payments.show', ['supplierPayment' => $payment]);
    }

    /**
     * Active company bank accounts formatted for supplier payment selection.
     */
    protected function resolveCompanyBankAccounts(?int $companyId): Collection
    {
        if (! $companyId) {
            return collect();
        }

        $company = Company::query()->with('odAccounts')->find($companyId);
        if (! $company) {
            return collect();
        }

        $odByAcc = $company->odAccounts->keyBy('account_number');

        $accounts = $company->getCompanyBankAccounts()
            ->filter(function (array $acc) use ($odByAcc) {
                $od = $odByAcc->get($acc['account_number']);

                return ! $od || strtolower((string) $od->status) === 'active';
            })
            ->map(function (array $acc) use ($odByAcc, $company) {
                $od = $odByAcc->get($acc['account_number']);

                return [
                    'account_number' => $acc['account_number'],
                    'bank_name' => $acc['bank_name'],
                    'account_holder_name' => $company->name,
                    'masked_account' => $acc['masked_account'],
                    'ifsc' => $acc['ifsc'] ?? '',
                    'branch' => $acc['branch'] ?? ($acc['bank_branch'] ?? ''),
                    'bank_branch' => $acc['bank_branch'] ?? ($acc['branch'] ?? ''),
                    'upi_id' => $acc['upi_id'] ?? '',
                    'od_account_id' => $od?->id,
                    'label' => "{$acc['bank_name']} · {$company->name} · {$acc['masked_account']}",
                ];
            });

        $existingNumbers = $accounts->pluck('account_number')->all();

        $extraOd = $company->odAccounts
            ->filter(fn (OdAccount $od) => strtolower((string) $od->status) === 'active'
                && filled($od->account_number)
                && ! in_array($od->account_number, $existingNumbers, true))
            ->map(function (OdAccount $od) use ($company) {
                $accNo = trim((string) $od->account_number);
                $masked = strlen($accNo) > 4
                    ? str_repeat('•', max(4, strlen($accNo) - 4)).substr($accNo, -4)
                    : $accNo;
                $bankName = trim((string) ($od->bank_name ?: 'Bank Account'));

                return [
                    'account_number' => $accNo,
                    'bank_name' => $bankName,
                    'account_holder_name' => $company->name,
                    'masked_account' => $masked,
                    'ifsc' => (string) ($od->ifsc ?? ''),
                    'branch' => (string) ($od->branch ?? ''),
                    'bank_branch' => (string) ($od->branch ?? ''),
                    'upi_id' => '',
                    'od_account_id' => $od->id,
                    'label' => "{$bankName} · {$company->name} · {$masked}",
                ];
            });

        return $accounts->concat($extraOd)->values();
    }

    public function show(SupplierPayment $supplierPayment): View
    {
        $supplierPayment->load(['supplier', 'purchaseInvoice', 'recorder']);

        return view('purchasing.supplier-payments.show', ['item' => $supplierPayment]);
    }

    public function cancel(SupplierPayment $supplierPayment): RedirectResponse
    {
        try {
            $this->supplierPaymentService->cancel($supplierPayment, request()->user());
        } catch (InvalidArgumentException $e) {
            return $this->flashError($e->getMessage());
        }

        return $this->flashSuccess('Supplier payment cancelled.');
    }
}
