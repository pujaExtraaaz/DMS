<?php

namespace App\Http\Controllers\Payment;

use App\Domains\Master\Models\Area;
use App\Domains\Master\Models\Customer;
use App\Domains\Organization\Models\Branch;
use App\Domains\Organization\Models\Company;
use App\Domains\Payment\Models\OutstandingLedger;
use App\Domains\Payment\Services\OutstandingBalanceReportService;
use App\Domains\Payment\Services\OutstandingLedgerService;
use App\Domains\Sales\Models\Invoice;
use App\Http\Controllers\Controller;
use App\Http\Controllers\Sales\InvoiceController;
use App\Models\User;
use App\Support\Traits\SortableAndSearchable;
use Illuminate\Http\Request;
use Illuminate\View\View;

class OutstandingController extends Controller
{
    use SortableAndSearchable;

    public function __construct(
        protected OutstandingLedgerService $outstandingLedgerService,
        protected OutstandingBalanceReportService $outstandingBalanceReportService,
    ) {}

    public function index(Request $request): View
    {
        $viewMode = in_array($request->input('tab'), ['receivables', 'payables', 'ledger'], true)
            ? $request->input('tab')
            : 'receivables';

        if ($viewMode === 'ledger') {
            return $this->ledgerView($request, $viewMode);
        }

        $report = $this->outstandingBalanceReportService->build($request, $viewMode);

        return view('payments.outstanding', array_merge([
            'viewMode' => $viewMode,
            'rows' => $report['rows'],
            'ageingTotals' => $report['totals'],
            'grandTotal' => $report['grand_total'],
            'ledger' => null,
            'customerBalances' => collect(),
            'filters' => $request->only([
                'search', 'company_id', 'branch_id', 'salesperson_id', 'area_id',
                'customer_id', 'party_id', 'supplier_id', 'collection_status',
                'due_from', 'due_to', 'ageing', 'tab',
            ]),
            'sort' => null,
            'direction' => null,
            'collectionStatuses' => OutstandingBalanceReportService::STATUSES,
            'ageingBuckets' => OutstandingBalanceReportService::BUCKETS,
        ], $this->filterOptions($viewMode)));
    }

    protected function ledgerView(Request $request, string $viewMode): View
    {
        $customerId = $request->integer('customer_id') ?: null;

        $query = OutstandingLedger::query()
            ->with('customer')
            ->when($customerId, fn ($q) => $q->where('customer_id', $customerId))
            ->when($request->filled('date_from'), fn ($q) => $q->whereDate('created_at', '>=', $request->date_from))
            ->when($request->filled('date_to'), fn ($q) => $q->whereDate('created_at', '<=', $request->date_to));

        $this->applySearch(
            $query,
            $request->input('search'),
            ['type', 'notes'],
            ['customer' => ['name']]
        );

        $allowedSorts = [
            'created_at' => 'created_at',
            'type' => 'type',
            'debit' => 'debit',
            'credit' => 'credit',
            'balance' => 'balance',
            'customer' => function ($q, $dir) {
                $q->join('customers', 'outstanding_ledger.customer_id', '=', 'customers.id')
                    ->orderBy('customers.name', $dir)
                    ->select('outstanding_ledger.*');
            },
        ];

        $sortData = $this->applySorting(
            $query,
            $request,
            $allowedSorts,
            defaultSort: 'created_at',
            defaultDirection: 'desc'
        );

        $ledger = $query->paginate(25)->withQueryString();

        $customerBalances = Customer::query()
            ->where('is_active', true)
            ->orderBy('name')
            ->get()
            ->map(fn ($c) => [
                'customer' => $c,
                'balance' => $this->outstandingLedgerService->getCurrentBalance($c->id),
            ])
            ->filter(fn ($row) => $row['balance'] != 0)
            ->values();

        return view('payments.outstanding', [
            'viewMode' => $viewMode,
            'rows' => collect(),
            'ageingTotals' => $this->outstandingBalanceReportService->emptyTotals(),
            'grandTotal' => 0,
            'ledger' => $ledger,
            'customerBalances' => $customerBalances,
            'customers' => Customer::where('is_active', true)->orderBy('name')->get(),
            'companies' => collect(),
            'branches' => collect(),
            'areas' => collect(),
            'salespeople' => collect(),
            'filters' => $request->only(['search', 'customer_id', 'date_from', 'date_to', 'tab']),
            'sort' => $sortData['sort'],
            'direction' => $sortData['direction'],
            'collectionStatuses' => OutstandingBalanceReportService::STATUSES,
            'ageingBuckets' => OutstandingBalanceReportService::BUCKETS,
        ]);
    }

    /**
     * @return array<string, mixed>
     */
    protected function filterOptions(string $viewMode): array
    {
        $salespeople = InvoiceController::getSalespersons();
        $existingSalespersonIds = Invoice::whereNotNull('salesperson_id')->distinct()->pluck('salesperson_id');
        $missing = User::whereIn('id', $existingSalespersonIds)->whereNotIn('id', $salespeople->pluck('id'))->get();
        if ($missing->isNotEmpty()) {
            $salespeople = $salespeople->concat($missing)->sortBy('name')->values();
        }

        $parties = $viewMode === 'payables'
            ? Customer::query()
                ->where('is_active', true)
                ->suppliers()
                ->orderBy('name')
                ->get()
            : Customer::query()
                ->where('is_active', true)
                ->debtors()
                ->orderBy('name')
                ->get();

        return [
            'customers' => $parties,
            'companies' => Company::query()->where('is_active', true)->orderBy('name')->get(),
            'branches' => Branch::query()->where('is_active', true)->orderBy('name')->get(),
            'areas' => Area::query()->where('is_active', true)->orderBy('name')->get(),
            'salespeople' => $salespeople,
        ];
    }
}
