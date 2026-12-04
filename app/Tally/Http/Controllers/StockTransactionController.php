<?php

namespace Tally\Http\Controllers;

use App\Domains\Master\Models\Customer;
use Illuminate\Contracts\View\View;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Tally\Accounting\VoucherStatus;
use Tally\Context\WorkspaceContext;
use Tally\Http\Requests\StockTransactionRequest;
use Tally\Inventory\StockMovementService;
use Tally\Inventory\StockTransactionService;
use Tally\Inventory\StockTransactionType;
use Tally\Models\Branch;
use Tally\Models\Company;
use Tally\Models\FinancialYear;
use Tally\Models\Godown;
use Tally\Models\Product;
use Tally\Models\StockTransaction;

class StockTransactionController extends Controller
{
    public function index(Request $request, WorkspaceContext $context): View
    {
        $type = $this->type($request);
        $scope = $this->scope($context, $type);

        if ($scope instanceof View) {
            return $scope;
        }

        [$company, $branch, $year] = $scope;
        $search = trim($request->string('q')->toString());
        $like = '%'.addcslashes($search, '%_\\').'%';

        $isRejection = in_array($type, [StockTransactionType::RejectionIn, StockTransactionType::RejectionOut], true);

        $transactions = StockTransaction::query()
            ->with(['branch'])
            ->where('company_id', $company->id)
            ->where('financial_year_id', $year->id)
            ->where('branch_id', $branch->id)
            ->where('type', $type)
            ->when($search !== '', function ($query) use ($like, $isRejection) {
                $query->where(function ($query) use ($like, $isRejection) {
                    $query->where('number', 'like', $like)->orWhere('narration', 'like', $like);
                    if ($isRejection) {
                        $query->orWhere('party_name', 'like', $like)
                            ->orWhere('rejection_reason', 'like', $like);
                    }
                });
            })
            ->orderByDesc('transaction_date')
            ->orderByDesc('id')
            ->paginate(25)
            ->withQueryString();

        $view = $isRejection ? 'inventory.rejections.index' : 'tally::stock.index';

        return view($view, [
            'type' => $type,
            'company' => $company,
            'branch' => $branch,
            'year' => $year,
            'transactions' => $transactions,
            'filters' => ['q' => $search],
        ]);
    }

    public function create(Request $request, WorkspaceContext $context): View
    {
        $type = $this->type($request);
        $scope = $this->scope($context, $type);

        if ($scope instanceof View) {
            return $scope;
        }

        [$company, $branch, $year] = $scope;
        $date = $this->defaultDate($year);
        $isRejection = in_array($type, [StockTransactionType::RejectionIn, StockTransactionType::RejectionOut], true);

        $parties = collect();
        if ($isRejection) {
            $parties = Customer::query()
                ->where('is_active', true)
                ->when($type === StockTransactionType::RejectionOut, function ($q) {
                    $q->whereIn('party_type', [
                        Customer::PARTY_TYPE_SUNDRY_CREDITORS,
                        Customer::PARTY_TYPE_BOTH,
                        'supplier',
                    ]);
                })
                ->when($type === StockTransactionType::RejectionIn, function ($q) {
                    $q->whereIn('party_type', [
                        Customer::PARTY_TYPE_SUNDRY_DEBTORS,
                        Customer::PARTY_TYPE_BOTH,
                        'customer',
                        'dealer',
                    ]);
                })
                ->orderBy('name')
                ->limit(800)
                ->get(['id', 'name', 'code']);
        }

        $view = $isRejection ? 'inventory.rejections.create' : 'tally::stock.create';

        return view($view, [
            'type' => $type,
            'company' => $company,
            'branch' => $branch,
            'year' => $year,
            'products' => $company->products()->with('primaryUnit')->where('is_active', true)->orderBy('name')->get(),
            'godowns' => $company->godowns()->where('is_active', true)->orderBy('name')->get(),
            'parties' => $parties,
            'date' => $date,
            'previewNumber' => app(StockTransactionService::class)->peekNumber($company, $branch, $year, $type, $date),
            'rejectedQtyUrl' => $isRejection ? tally_route('stock.rejected-qty') : null,
        ]);
    }

    public function store(StockTransactionRequest $request, WorkspaceContext $context, StockTransactionService $stock): RedirectResponse
    {
        $type = $this->type($request);
        $payload = $request->validated();
        $payload['action'] = $request->input('action', 'post');
        $payload['attachment'] = $request->file('attachment');

        $transaction = $stock->save(
            $context->company(),
            $context->branch(),
            $context->financialYear(),
            $request->user(),
            $type,
            $payload,
        );

        $verb = ($payload['action'] ?? 'post') === 'draft' ? 'saved as draft' : 'posted';

        return tally_redirect($type->routeName('show'), $transaction)
            ->with('status', $type->label().' '.$verb.'.');
    }

    public function rejectedQty(Request $request, WorkspaceContext $context, StockMovementService $movements): JsonResponse
    {
        $company = $context->company();
        abort_unless($company, 404);

        $product = Product::query()
            ->where('company_id', $company->id)
            ->whereKey((int) $request->input('product_id'))
            ->firstOrFail();
        $godown = Godown::query()
            ->where('company_id', $company->id)
            ->whereKey((int) $request->input('godown_id'))
            ->firstOrFail();

        return response()->json([
            'quantity' => $movements->rejectedQuantity($product, $godown),
        ]);
    }

    public function show(Request $request, StockTransaction $stockTransaction): View
    {
        $this->guard($request, $stockTransaction);
        $stockTransaction->load(['lines.product', 'lines.godown', 'sourceGodown', 'destinationGodown', 'creator', 'branch']);

        $isRejection = in_array($stockTransaction->type, [StockTransactionType::RejectionIn, StockTransactionType::RejectionOut], true);
        $view = $isRejection ? 'inventory.rejections.show' : 'tally::stock.show';

        return view($view, [
            'type' => $stockTransaction->type,
            'transaction' => $stockTransaction,
        ]);
    }

    public function cancel(Request $request, StockTransactionService $stock, StockTransaction $stockTransaction): RedirectResponse
    {
        $this->guard($request, $stockTransaction);
        $stock->cancel($stockTransaction);

        return tally_redirect($stockTransaction->type->routeName('show'), $stockTransaction)
            ->with('status', $stockTransaction->type->label().' cancelled.');
    }

    private function type(Request $request): StockTransactionType
    {
        $name = (string) $request->route()?->getName();

        foreach (StockTransactionType::cases() as $type) {
            if (preg_match('/(?:^|\.)stock\.'.preg_quote($type->value, '/').'\./', $name) === 1) {
                return $type;
            }
        }

        abort(404);
    }

    private function guard(Request $request, StockTransaction $transaction): void
    {
        abort_unless($transaction->type === $this->type($request), 404);
    }

    /**
     * @return array{0: Company, 1: Branch, 2: FinancialYear}|View
     */
    private function scope(WorkspaceContext $context, StockTransactionType $type): array|View
    {
        $company = $context->company();

        if (! $company) {
            return view('tally::workspace.needs-company', [
                'title' => $type->label(),
                'message' => 'Select or create a company before recording '.$type->label().'.',
            ]);
        }

        if (! $context->branch() && ! $context->financialYear()) {
            return view('tally::workspace.needs-company', [
                'title' => $type->label(),
                'message' => 'Select a branch and a financial year before recording '.$type->label().'.',
            ]);
        }

        if (! $context->branch()) {
            return view('tally::workspace.needs-company', [
                'title' => $type->label(),
                'message' => 'Select a branch (or set a default branch under Setup → Branches) before recording '.$type->label().'.',
            ]);
        }

        if (! $context->financialYear()) {
            return view('tally::workspace.needs-company', [
                'title' => $type->label(),
                'message' => 'Select a financial year before recording '.$type->label().'.',
            ]);
        }

        return [$company, $context->branch(), $context->financialYear()];
    }

    private function defaultDate(FinancialYear $year): string
    {
        $today = now()->toDateString();

        if ($today >= $year->start_date->toDateString() && $today <= $year->end_date->toDateString()) {
            return $today;
        }

        return $year->start_date->toDateString();
    }
}
