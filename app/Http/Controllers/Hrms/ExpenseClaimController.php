<?php

namespace App\Http\Controllers\Hrms;

use App\Domains\Approval\Services\ApprovalWorkflowService;
use App\Domains\Hrms\Models\Employee;
use App\Domains\Hrms\Models\ExpenseClaim;
use App\Domains\Hrms\Models\ExpenseClaimVisit;
use App\Domains\Master\Models\Customer;
use App\Domains\Master\Models\CustomerType;
use App\Domains\Master\Services\CustomerVisitHistoryService;
use App\Http\Controllers\Controller;
use App\Support\AuditLogService;
use App\Support\Traits\SortableAndSearchable;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

class ExpenseClaimController extends Controller
{
    use SortableAndSearchable;

    public function __construct(protected AuditLogService $auditLogService) {}

    public function index(Request $request): View
    {
        $query = ExpenseClaim::query()
            ->with(['employee', 'approver', 'settler'])
            ->withCount('visits')
            ->when($request->filled('status'), fn ($q) => $q->where('status', $request->status))
            ->when($request->filled('employee_id'), fn ($q) => $q->where('employee_id', $request->employee_id));

        $this->applySearch(
            $query,
            $request->input('search'),
            ['claim_type', 'description', 'status'],
            ['employee' => ['name', 'employee_code']]
        );

        $allowedSorts = [
            'claim_date' => 'claim_date',
            'claim_type' => 'claim_type',
            'claim_amount' => 'claim_amount',
            'status' => 'status',
            'employee' => function ($q, $dir) {
                $q->join('employees', 'expense_claims.employee_id', '=', 'employees.id')
                  ->orderBy('employees.name', $dir)
                  ->select('expense_claims.*');
            },
        ];

        $sortData = $this->applySorting(
            $query,
            $request,
            $allowedSorts,
            defaultSort: 'claim_date',
            defaultDirection: 'desc'
        );

        $items = $query->paginate(15)->withQueryString();

        return view('hrms.expense-claims.index', [
            'items' => $items,
            'employees' => Employee::where('status', 'active')->orderBy('name')->get(),
            'filters' => $request->only(['search', 'status', 'employee_id']),
            'sort' => $sortData['sort'],
            'direction' => $sortData['direction'],
        ]);
    }

    public function create(Request $request): View
    {
        $selectedEmployeeId = old('employee_id', $request->query('employee_id'));

        $customers = Customer::query()
            ->where('is_active', true)
            ->debtors()
            ->with('customerType:id,name')
            ->orderBy('name')
            ->limit(1500)
            ->get(['id', 'name', 'code', 'phone', 'customer_type_id']);

        return view('hrms.expense-claims.form', [
            'item' => new ExpenseClaim(['claim_date' => now()->toDateString()]),
            'employees' => Employee::where('status', 'active')->orderBy('name')->get(),
            'selectedEmployeeId' => $selectedEmployeeId,
            'travelModes' => ExpenseClaim::TRAVEL_MODES,
            'returnedFromEmployee' => $request->query('returned_from') === 'employee_create',
            'customers' => $customers,
            'customerTypes' => CustomerType::query()->where('is_active', true)->orderBy('name')->get(['id', 'name']),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $isTravel = $request->boolean('is_travel_related');

        $data = $request->validate([
            'employee_id' => 'required|exists:employees,id',
            'claim_date' => 'required|date',
            'claim_type' => 'required|string|max:80',
            'amount' => 'required|numeric|min:0.01',
            'description' => 'nullable|string',
            'receipt_file' => 'nullable|file|mimes:pdf,jpg,jpeg,png|max:10240',
            'is_travel_related' => 'nullable|boolean',
            'travel_date' => [$isTravel ? 'required' : 'nullable', 'date'],
            'travel_from_to' => [$isTravel ? 'required' : 'nullable', 'string', 'max:255'],
            'travel_mode' => [$isTravel ? 'required' : 'nullable', 'string', 'in:'.implode(',', ExpenseClaim::TRAVEL_MODES)],
            'travel_purpose' => [$isTravel ? 'required' : 'nullable', 'string', 'max:500'],
            'visits' => 'nullable|array',
            'visits.*.customer_id' => 'nullable|exists:customers,id',
            'visits.*.outlet_name' => 'nullable|string|max:255',
            'visits.*.customer_type' => 'nullable|string|max:120',
            'visits.*.contact_person' => 'nullable|string|max:120',
            'visits.*.mobile' => 'nullable|string|max:30',
            'visits.*.visit_in_time' => ['nullable', 'regex:/^\d{2}:\d{2}(:\d{2})?$/'],
            'visits.*.visit_out_time' => ['nullable', 'regex:/^\d{2}:\d{2}(:\d{2})?$/'],
            'visits.*.visit_purpose' => 'nullable|string|max:500',
            'visits.*.remarks' => 'nullable|string|max:2000',
            'visits.*.next_follow_up_date' => 'nullable|date',
            'visits.*.photo' => 'nullable|file|mimes:jpg,jpeg,png,webp|max:5120',
        ]);

        $receiptPath = null;
        if ($request->hasFile('receipt_file')) {
            $receiptPath = $request->file('receipt_file')->store('expense_receipts/' . $data['employee_id'], 'local');
        }

        $data['is_travel_related'] = $isTravel;
        if (! $isTravel) {
            $data['travel_date'] = null;
            $data['travel_from_to'] = null;
            $data['travel_mode'] = null;
            $data['travel_purpose'] = null;
        }

        $data['receipt_path'] = $receiptPath;
        $data['status'] = 'pending';
        unset($data['receipt_file'], $data['visits']);

        $claim = ExpenseClaim::create($data);
        $this->auditLogService->record($claim, 'created');

        if ($isTravel) {
            $this->storeVisits($request, $claim);
        }

        if ($request->user()) {
            $claim->loadMissing('employee');
            app(ApprovalWorkflowService::class)->submitIfConfigured(
                $claim,
                'expense_claim',
                $request->user(),
                'Expense Claim #'.$claim->id,
                $claim->employee?->company_id
            );
        }

        return $this->flashSuccess('Expense claim submitted.', 'hrms.expense-claims.index');
    }

    public function show(ExpenseClaim $expense_claim): View
    {
        $expense_claim->load([
            'employee',
            'approver',
            'settler',
            'visits.customer',
        ]);

        return view('hrms.expense-claims.show', [
            'item' => $expense_claim,
        ]);
    }

    protected function storeVisits(Request $request, ExpenseClaim $claim): void
    {
        $visits = $request->input('visits', []);
        if (! is_array($visits) || $visits === []) {
            return;
        }

        $claim->loadMissing('employee');
        $historyService = app(CustomerVisitHistoryService::class);

        $sort = 0;
        foreach ($visits as $index => $visit) {
            if (! is_array($visit)) {
                continue;
            }

            $outlet = trim((string) ($visit['outlet_name'] ?? ''));
            $customerId = filled($visit['customer_id'] ?? null) ? (int) $visit['customer_id'] : null;
            $hasContent = $customerId
                || $outlet !== ''
                || filled($visit['contact_person'] ?? null)
                || filled($visit['mobile'] ?? null)
                || filled($visit['visit_purpose'] ?? null)
                || filled($visit['remarks'] ?? null)
                || filled($visit['next_follow_up_date'] ?? null)
                || $request->hasFile("visits.$index.photo");

            if (! $hasContent) {
                continue;
            }

            if ($customerId && $outlet === '') {
                $outlet = (string) (Customer::query()->whereKey($customerId)->value('name') ?? '');
            }

            $photoPath = null;
            if ($request->hasFile("visits.$index.photo")) {
                $photoPath = $request->file("visits.$index.photo")
                    ->store('expense_claim_visits/'.$claim->id, 'local');
            }

            $savedVisit = ExpenseClaimVisit::create([
                'expense_claim_id' => $claim->id,
                'customer_id' => $customerId,
                'outlet_name' => $outlet !== '' ? $outlet : null,
                'customer_type' => filled($visit['customer_type'] ?? null) ? trim((string) $visit['customer_type']) : null,
                'contact_person' => filled($visit['contact_person'] ?? null) ? trim((string) $visit['contact_person']) : null,
                'mobile' => filled($visit['mobile'] ?? null) ? trim((string) $visit['mobile']) : null,
                'visit_in_time' => filled($visit['visit_in_time'] ?? null) ? $visit['visit_in_time'] : null,
                'visit_out_time' => filled($visit['visit_out_time'] ?? null) ? $visit['visit_out_time'] : null,
                'visit_purpose' => filled($visit['visit_purpose'] ?? null) ? trim((string) $visit['visit_purpose']) : null,
                'remarks' => filled($visit['remarks'] ?? null) ? trim((string) $visit['remarks']) : null,
                'next_follow_up_date' => filled($visit['next_follow_up_date'] ?? null) ? $visit['next_follow_up_date'] : null,
                'photo_path' => $photoPath,
                'sort_order' => $sort++,
            ]);

            $historyService->recordFromExpenseVisit($claim, $savedVisit);
        }
    }

    public function approve(Request $request, ExpenseClaim $expense_claim): RedirectResponse
    {
        if ($expense_claim->status !== 'pending') {
            return $this->flashError('Only pending claims can be approved.');
        }

        $expense_claim->update([
            'status' => 'approved',
            'approved_by' => auth()->id(),
            'approved_at' => now(),
            'approval_notes' => $request->input('approval_notes'),
        ]);
        $this->auditLogService->record($expense_claim, 'approved');

        return $this->flashSuccess('Expense claim approved.', 'hrms.expense-claims.index');
    }

    public function reject(Request $request, ExpenseClaim $expense_claim): RedirectResponse
    {
        if ($expense_claim->status !== 'pending') {
            return $this->flashError('Only pending claims can be rejected.');
        }

        $expense_claim->update([
            'status' => 'rejected',
            'approved_by' => auth()->id(),
            'approved_at' => now(),
            'approval_notes' => $request->input('approval_notes'),
        ]);
        $this->auditLogService->record($expense_claim, 'rejected');

        return $this->flashSuccess('Expense claim rejected.', 'hrms.expense-claims.index');
    }

    public function settle(Request $request, ExpenseClaim $expense_claim): RedirectResponse
    {
        if ($expense_claim->status !== 'approved') {
            return $this->flashError('Only approved claims can be marked as settled.');
        }

        $data = $request->validate([
            'settlement_amount' => 'required|numeric|min:0.01',
            'settlement_reference' => 'nullable|string|max:100',
            'settlement_notes' => 'nullable|string',
        ]);

        $expense_claim->update([
            'status' => 'settled',
            'settlement_amount' => $data['settlement_amount'],
            'settlement_reference' => $data['settlement_reference'] ?? null,
            'settlement_notes' => $data['settlement_notes'] ?? null,
            'settled_by' => auth()->id(),
            'settled_at' => now(),
        ]);

        $this->auditLogService->record($expense_claim, 'settled');

        return $this->flashSuccess('Expense claim settled successfully.', 'hrms.expense-claims.index');
    }

    public function downloadReceipt(ExpenseClaim $expense_claim): StreamedResponse|RedirectResponse
    {
        $user = auth()->user();
        $isOwner = $user && $expense_claim->employee?->user_id === $user->id;
        $hasPermission = $user && ($user->hasRole('super-admin') || $user->can('hrms.view') || $user->can('hrms.manage'));

        if (! $isOwner && ! $hasPermission) {
            abort(403, 'Unauthorized access to receipt file.');
        }

        if (! $expense_claim->receipt_path || ! Storage::disk('local')->exists($expense_claim->receipt_path)) {
            return $this->flashError('Receipt file not found.');
        }

        $extension = pathinfo($expense_claim->receipt_path, PATHINFO_EXTENSION);
        $fileName = 'receipt_claim_' . $expense_claim->id . '.' . $extension;

        return Storage::disk('local')->download($expense_claim->receipt_path, $fileName);
    }

    public function downloadVisitPhoto(ExpenseClaim $expense_claim, ExpenseClaimVisit $visit): StreamedResponse|RedirectResponse
    {
        abort_unless((int) $visit->expense_claim_id === (int) $expense_claim->id, 404);

        $user = auth()->user();
        $isOwner = $user && $expense_claim->employee?->user_id === $user->id;
        $hasPermission = $user && ($user->hasRole('super-admin') || $user->can('hrms.view') || $user->can('hrms.manage'));

        if (! $isOwner && ! $hasPermission) {
            abort(403, 'Unauthorized access to visit photo.');
        }

        if (! $visit->photo_path || ! Storage::disk('local')->exists($visit->photo_path)) {
            return $this->flashError('Visit photo not found.');
        }

        $extension = pathinfo($visit->photo_path, PATHINFO_EXTENSION);
        $fileName = 'visit_photo_claim_'.$expense_claim->id.'_'.$visit->id.'.'.$extension;

        return Storage::disk('local')->download($visit->photo_path, $fileName);
    }
}
