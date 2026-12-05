<?php

namespace App\Http\Controllers\Hrms;

use App\Domains\Hrms\Models\Attendance;
use App\Domains\Hrms\Models\Department;
use App\Domains\Hrms\Models\Designation;
use App\Domains\Hrms\Models\Employee;
use App\Domains\Master\Services\IfscLookupService;
use App\Domains\Organization\Models\Branch;
use App\Domains\Organization\Models\Company;
use App\Http\Controllers\Controller;
use App\Models\User;
use App\Support\AuditLogService;
use App\Support\CodeGenerator;
use App\Support\DocumentNumberService;
use App\Support\DocumentExporter;
use App\Support\ReportExporter;
use App\Support\Traits\SortableAndSearchable;
use Carbon\Carbon;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpFoundation\StreamedResponse;

class EmployeeController extends Controller
{
    use SortableAndSearchable;

    public function __construct(
        protected DocumentNumberService $documentNumbers,
        protected AuditLogService $auditLogService,
        protected IfscLookupService $ifscLookupService,
    ) {}

    public function index(Request $request): View|Response|StreamedResponse
    {
        $query = Employee::query()
            ->with(['department', 'designation', 'branch', 'manager'])
            ->forUserBranch()
            ->when($request->filled('status'), fn ($q) => $q->where('status', $request->status))
            ->when($request->filled('department_id'), fn ($q) => $q->where('department_id', $request->department_id))
            ->when($request->filled('branch_id'), fn ($q) => $q->where('branch_id', $request->branch_id));

        $this->applySearch(
            $query,
            $request->input('search'),
            ['employees.name', 'employees.employee_code', 'employees.email', 'employees.phone'],
            ['department' => ['name'], 'designation' => ['name'], 'branch' => ['name']]
        );

        $allowedSorts = [
            'name' => 'employees.name',
            'employee_code' => 'employees.employee_code',
            'status' => 'employees.status',
            'department' => function ($q, $dir) {
                $q->leftJoin('departments', 'employees.department_id', '=', 'departments.id')
                  ->orderBy('departments.name', $dir)
                  ->select('employees.*');
            },
            'designation' => function ($q, $dir) {
                $q->leftJoin('designations', 'employees.designation_id', '=', 'designations.id')
                  ->orderBy('designations.name', $dir)
                  ->select('employees.*');
            },
            'branch' => function ($q, $dir) {
                $q->leftJoin('branches', 'employees.branch_id', '=', 'branches.id')
                  ->orderBy('branches.name', $dir)
                  ->select('employees.*');
            },
        ];

        $sortData = $this->applySorting(
            $query,
            $request,
            $allowedSorts,
            defaultSort: 'employees.name',
            defaultDirection: 'asc'
        );

        if ($export = $this->exportEmployees($request, $query)) {
            return $export;
        }

        $items = $query->paginate(15)->withQueryString();

        return view('hrms.employees.index', [
            'items' => $items,
            'departments' => Department::where('is_active', true)->orderBy('name')->get(),
            'branches' => Branch::orderBy('name')->get(),
            'filters' => $request->only(['search', 'status', 'department_id', 'branch_id']),
            'sort' => $sortData['sort'],
            'direction' => $sortData['direction'],
        ]);
    }

    public function create(Request $request): View
    {
        $companyId = auth()->user()?->company_id ?? Company::defaultCompanyId();
        $isSalesperson = $request->boolean('is_salesperson')
            || in_array($request->query('return_to'), ['invoices.create', 'sales-targets.create'], true);

        return view('hrms.employees.form', [
            'item' => new Employee([
                'company_id' => $companyId,
                'status' => 'active',
                'is_salesperson' => $isSalesperson,
                'employee_code' => CodeGenerator::forEmployee($companyId),
            ]),
            'companies' => Company::orderBy('name')->get(),
            'branches' => Branch::orderBy('name')->get(),
            'departments' => Department::where('is_active', true)->orderBy('name')->get(),
            'designations' => Designation::where('is_active', true)->orderBy('name')->get(),
            'managers' => Employee::query()->where('is_manager', true)->where('status', 'active')->orderBy('name')->get(),
            'users' => User::orderBy('name')->get(),
            'returnTo' => $request->query('return_to', old('return_to')),
            'returnUrl' => $request->query('return_url', old('return_url')),
            'invoiceId' => $request->query('invoice_id', old('invoice_id')),
            'asManager' => $request->boolean('as_manager') || $request->boolean('is_manager'),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $this->validated($request);
        $data['is_manager'] = $request->boolean('is_manager') || (bool) ($data['is_manager'] ?? false);
        if (empty($data['employee_code'])) {
            $data['employee_code'] = CodeGenerator::forEmployee($data['company_id'] ?? null);
            while (Employee::where('employee_code', $data['employee_code'])->exists()) {
                $data['employee_code'] = CodeGenerator::forEmployee($data['company_id'] ?? null);
            }
        }

        try {
            $data = $this->ensureSalespersonUserLinkage($data);
        } catch (\Illuminate\Database\UniqueConstraintViolationException $e) {
            report($e);
            $data['user_id'] = $this->findUserByEmailIncludingTrashed($data['email'] ?? null)?->id;
        }

        $employee = Employee::create($data);
        $this->storeEmployeeFiles($request, $employee);
        $this->auditLogService->record($employee, 'created');

        $returnTo = $request->input('return_to');
        if (in_array($returnTo, ['expense-claims.create', 'hrms.expense-claims.create'], true)) {
            return redirect()->route('hrms.expense-claims.create', [
                'employee_id' => $employee->id,
                'returned_from' => 'employee_create',
            ])
                ->with('status', "Employee '{$employee->name}' created. Continue with the expense claim.")
                ->with('success', "Employee '{$employee->name}' created. Continue with the expense claim.");
        }

        if (in_array($returnTo, ['invoices.create', 'sales.invoices.create', 'invoices.edit', 'sales.invoices.edit'], true)) {
            $salespersonUserId = $employee->user_id;
            $invoiceId = $request->input('invoice_id');
            if (in_array($returnTo, ['invoices.edit', 'sales.invoices.edit'], true) && filled($invoiceId)) {
                return redirect()->route('invoices.edit', [
                    'invoice' => $invoiceId,
                    'salesperson_id' => $salespersonUserId,
                    'new_salesperson_id' => $salespersonUserId,
                    'returned_from' => 'salesperson_create',
                ])
                    ->with('status', "Salesperson '{$employee->name}' created successfully. Continue with the tax invoice.")
                    ->with('success', "Salesperson '{$employee->name}' created successfully.");
            }

            return redirect()->route('invoices.create', [
                'salesperson_id' => $salespersonUserId,
                'new_salesperson_id' => $salespersonUserId,
                'returned_from' => 'salesperson_create',
            ])
                ->with('status', "Salesperson '{$employee->name}' created successfully. Continue with the tax invoice.")
                ->with('success', "Salesperson '{$employee->name}' created successfully.");
        }

        if (in_array($returnTo, ['sales-targets.create', 'sales-targets.edit'], true)) {
            $salespersonUserId = $employee->user_id;
            $params = [
                'salesperson_id' => $salespersonUserId,
                'new_salesperson_id' => $salespersonUserId,
                'returned_from' => 'salesperson_create',
            ];
            if ($returnTo === 'sales-targets.edit' && filled($request->input('sales_target_id'))) {
                return redirect()->route('sales-targets.edit', array_merge($params, [
                    'sales_target' => $request->input('sales_target_id'),
                ]))
                    ->with('status', "Salesperson '{$employee->name}' created. Continue assigning the target.")
                    ->with('success', "Salesperson '{$employee->name}' created. Continue assigning the target.");
            }

            return redirect()->route('sales-targets.create', $params)
                ->with('status', "Salesperson '{$employee->name}' created. Continue assigning the target.")
                ->with('success', "Salesperson '{$employee->name}' created. Continue assigning the target.");
        }

        $returnUrl = $this->safeInternalReturnUrl($request->input('return_url'));
        if ($returnUrl) {
            $separator = str_contains($returnUrl, '?') ? '&' : '?';
            $queryParams = [];

            if (str_contains($returnUrl, 'expense-claims')) {
                if (! str_contains($returnUrl, 'employee_id=')) {
                    $queryParams[] = 'employee_id='.$employee->id;
                }
                if (! str_contains($returnUrl, 'returned_from=')) {
                    $queryParams[] = 'returned_from=employee_create';
                }
                $target = ! empty($queryParams) ? $returnUrl.$separator.implode('&', $queryParams) : $returnUrl;

                return redirect()->to($target)
                    ->with('status', "Employee '{$employee->name}' created. Continue with the expense claim.")
                    ->with('success', "Employee '{$employee->name}' created. Continue with the expense claim.");
            }

            $salespersonUserId = $employee->user_id;
            if (! str_contains($returnUrl, 'salesperson_id=')) {
                $queryParams[] = 'salesperson_id='.$salespersonUserId;
            }
            if (! str_contains($returnUrl, 'new_salesperson_id=')) {
                $queryParams[] = 'new_salesperson_id='.$salespersonUserId;
            }
            if (! str_contains($returnUrl, 'returned_from=')) {
                $queryParams[] = 'returned_from=salesperson_create';
            }
            $target = ! empty($queryParams) ? $returnUrl.$separator.implode('&', $queryParams) : $returnUrl;

            return redirect()->to($target)
                ->with('status', "Salesperson '{$employee->name}' created successfully. Continue with the tax invoice.")
                ->with('success', "Salesperson '{$employee->name}' created successfully.");
        }

        if ($returnTo === 'managers.index' || $request->boolean('is_manager')) {
            return $this->flashSuccess('Manager created.', 'hrms.managers.index');
        }

        return $this->flashSuccess('Employee created.', 'hrms.employees.index');
    }

    /**
     * When an employee is marked salesperson, always ensure a linked User exists
     * with the salesperson role so they appear on tax invoice dropdowns.
     *
     * @param  array<string, mixed>  $data
     * @return array<string, mixed>
     */
    public function ensureSalespersonUserLinkage(array $data, ?Employee $employee = null): array
    {
        if (empty($data['is_salesperson'])) {
            return $data;
        }

        $userId = $data['user_id'] ?? $employee?->user_id;
        if (! empty($userId)) {
            $user = User::find($userId);
            if ($user) {
                \Spatie\Permission\Models\Role::firstOrCreate(['name' => 'salesperson', 'guard_name' => 'web']);
                if (! $user->hasRole('salesperson')) {
                    $user->assignRole('salesperson');
                }
                $data['user_id'] = $user->id;

                return $data;
            }
        }

        $user = $this->findOrCreateSalespersonUser(array_merge([
            'name' => $data['name'] ?? $employee?->name,
            'email' => $data['email'] ?? $employee?->email,
            'phone' => $data['phone'] ?? $employee?->phone,
            'company_id' => $data['company_id'] ?? $employee?->company_id,
            'branch_id' => $data['branch_id'] ?? $employee?->branch_id,
        ], $data));
        $data['user_id'] = $user->id;

        return $data;
    }

    public function findOrCreateSalespersonUser(array $data): User
    {
        \Spatie\Permission\Models\Role::firstOrCreate(['name' => 'salesperson', 'guard_name' => 'web']);

        $email = ! empty($data['email']) ? strtolower(trim((string) $data['email'])) : null;
        $companyId = $data['company_id'] ?? auth()->user()?->company_id ?? Company::defaultCompanyId() ?? 1;
        $branchId = $data['branch_id'] ?? auth()->user()?->branch_id;
        $name = (string) ($data['name'] ?? 'Salesperson');
        $phone = $data['phone'] ?? null;
        $created = false;

        $user = $this->findUserByEmailIncludingTrashed($email);

        if (! $user) {
            $generatedEmail = $email
                ?: \Illuminate\Support\Str::slug($name).'.'.uniqid('', false).'@salesperson.local';
            $generatedEmail = strtolower(trim($generatedEmail));

            // Unique index still covers soft-deleted rows — always re-check before insert.
            $user = $this->findUserByEmailIncludingTrashed($generatedEmail);

            if (! $user) {
                try {
                    $user = User::create([
                        'name' => $name,
                        'email' => $generatedEmail,
                        'password' => bcrypt(\Illuminate\Support\Str::random(16)),
                        'company_id' => $companyId,
                        'branch_id' => $branchId,
                        'phone' => $phone,
                    ]);
                    $created = true;
                } catch (\Throwable $e) {
                    if (! $this->isDuplicateEmailException($e)) {
                        throw $e;
                    }

                    // Race / soft-deleted / collation miss: reuse existing account — never 500.
                    $user = $this->findUserByEmailIncludingTrashed($generatedEmail)
                        ?? $this->findUserByEmailExact($generatedEmail);

                    if (! $user) {
                        // Shared mailbox already owned under a slightly different stored email —
                        // create a unique local login so salesperson linkage still succeeds.
                        $fallbackEmail = \Illuminate\Support\Str::slug($name).'.'.uniqid('', false).'@salesperson.local';
                        $user = User::create([
                            'name' => $name,
                            'email' => $fallbackEmail,
                            'password' => bcrypt(\Illuminate\Support\Str::random(16)),
                            'company_id' => $companyId,
                            'branch_id' => $branchId,
                            'phone' => $phone,
                        ]);
                        $created = true;
                    }
                }
            }
        }

        $wasRestored = false;
        if (method_exists($user, 'trashed') && $user->trashed()) {
            $user->restore();
            $wasRestored = true;
        }

        $updates = [];
        // Refresh identity when creating or restoring a soft-deleted login.
        // Active shared mailboxes (e.g. sales@…) keep their existing name.
        if (($created || $wasRestored) && filled($name) && $user->name !== $name) {
            $updates['name'] = $name;
        }
        if ($phone !== null && $phone !== '' && blank($user->phone)) {
            $updates['phone'] = $phone;
        }
        if ($companyId && blank($user->company_id)) {
            $updates['company_id'] = $companyId;
        }
        if ($branchId && blank($user->branch_id)) {
            $updates['branch_id'] = $branchId;
        }
        if ($updates !== []) {
            $user->fill($updates)->save();
        }

        if (! $user->hasRole('salesperson')) {
            $user->assignRole('salesperson');
        }

        return $user->fresh() ?? $user;
    }

    protected function findUserByEmailIncludingTrashed(?string $email): ?User
    {
        if (! filled($email)) {
            return null;
        }

        $normalized = strtolower(trim($email));

        $user = User::withTrashed()
            ->where('email', $normalized)
            ->orderByRaw('CASE WHEN deleted_at IS NULL THEN 0 ELSE 1 END')
            ->orderBy('id')
            ->first();

        if ($user) {
            return $user;
        }

        $user = User::withTrashed()
            ->whereRaw('LOWER(TRIM(email)) = ?', [$normalized])
            ->orderByRaw('CASE WHEN deleted_at IS NULL THEN 0 ELSE 1 END')
            ->orderBy('id')
            ->first();

        if ($user) {
            return $user;
        }

        // Bypass Eloquent scopes / collation edge cases for the unique index lookup.
        $id = \Illuminate\Support\Facades\DB::table('users')
            ->where('email', $normalized)
            ->orderByRaw('CASE WHEN deleted_at IS NULL THEN 0 ELSE 1 END')
            ->orderBy('id')
            ->value('id');

        if (! $id) {
            $id = \Illuminate\Support\Facades\DB::table('users')
                ->whereRaw('LOWER(TRIM(email)) = ?', [$normalized])
                ->orderByRaw('CASE WHEN deleted_at IS NULL THEN 0 ELSE 1 END')
                ->orderBy('id')
                ->value('id');
        }

        return $id ? User::withTrashed()->find($id) : null;
    }

    protected function findUserByEmailExact(string $email): ?User
    {
        $id = \Illuminate\Support\Facades\DB::table('users')
            ->where('email', $email)
            ->orWhereRaw('LOWER(email) = ?', [strtolower($email)])
            ->orderBy('id')
            ->value('id');

        return $id ? User::withTrashed()->find($id) : null;
    }

    protected function isDuplicateEmailException(\Throwable $e): bool
    {
        if ($e instanceof \Illuminate\Database\UniqueConstraintViolationException) {
            return true;
        }

        if ($e instanceof \Illuminate\Database\QueryException) {
            $message = $e->getMessage();

            return str_contains($message, 'users_email_unique')
                || str_contains($message, 'Duplicate entry')
                || (string) $e->getCode() === '23000'
                || (int) ($e->errorInfo[1] ?? 0) === 1062;
        }

        $message = $e->getMessage();

        return str_contains($message, 'users_email_unique')
            || str_contains($message, 'Duplicate entry');
    }

    /**
     * Backfill linked users for salesperson employees that were saved without a user.
     */
    public static function syncMissingSalespersonUsers(): void
    {
        try {
            $controller = app(self::class);

            Employee::query()
                ->where('is_salesperson', true)
                ->whereNull('user_id')
                ->whereIn('status', ['active', 'on_leave'])
                ->orderBy('id')
                ->each(function (Employee $employee) use ($controller) {
                    try {
                        $user = $controller->findOrCreateSalespersonUser([
                            'name' => $employee->name,
                            'email' => $employee->email,
                            'phone' => $employee->phone,
                            'company_id' => $employee->company_id,
                            'branch_id' => $employee->branch_id,
                        ]);
                        $employee->forceFill(['user_id' => $user->id])->saveQuietly();
                    } catch (\Throwable $e) {
                        // Never break reports / tax invoice screens on one conflicted employee email.
                        report($e);
                    }
                });
        } catch (\Throwable $e) {
            report($e);
        }
    }

    protected function safeInternalReturnUrl(mixed $url): ?string
    {
        if (! is_string($url)) {
            return null;
        }

        $url = trim($url);
        if ($url === '' || str_starts_with($url, '//')) {
            return null;
        }

        if (str_starts_with($url, '/')) {
            return $url;
        }

        $appUrl = config('app.url');
        if ($appUrl && str_starts_with($url, $appUrl)) {
            return $url;
        }

        $parsed = parse_url($url);
        if (! isset($parsed['host'])) {
            return null;
        }

        $currentHost = request()->getHost();
        if (strcasecmp($parsed['host'], $currentHost) === 0) {
            return $url;
        }

        return null;
    }

    public function show(Request $request, Employee $employee): View
    {
        $hoursPeriod = $request->input('hours_period', 'all');
        $allowedPeriods = ['this_week', 'this_month', 'last_month', 'this_year', 'all'];
        if (! in_array($hoursPeriod, $allowedPeriods, true)) {
            $hoursPeriod = 'all';
        }

        [$periodStart, $periodEnd, $periodLabel] = $this->resolveAttendanceHoursPeriod($hoursPeriod);

        $attendanceQuery = Attendance::query()
            ->where('employee_id', $employee->id)
            ->when($periodStart !== null, fn ($q) => $q->whereDate('attendance_date', '>=', $periodStart))
            ->when($periodEnd !== null, fn ($q) => $q->whereDate('attendance_date', '<=', $periodEnd));

        $records = (clone $attendanceQuery)
            ->orderByDesc('attendance_date')
            ->orderByDesc('id')
            ->get();

        $attendanceHours = [
            'period' => $hoursPeriod,
            'label' => $periodLabel,
            'start' => $periodStart,
            'end' => $periodEnd,
            'total_hours' => (float) $records->sum('hours_worked'),
            'days_present' => (int) $records->whereIn('status', ['present', 'late', 'half_day'])->count(),
            'days_absent' => (int) $records->where('status', 'absent')->count(),
            'days_count' => $records->count(),
            'records' => $records,
        ];

        $employee->load([
            'department',
            'designation',
            'branch',
            'manager',
            'directReports',
            'user',
            'documents',
            'leaveBalances.leaveType',
            'expenseClaims' => fn ($q) => $q->latest('claim_date')->limit(5),
        ]);

        return view('hrms.employees.show', [
            'employee' => $employee,
            'attendanceHours' => $attendanceHours,
        ]);
    }

    /**
     * @return array{0: ?string, 1: ?string, 2: string}
     */
    protected function resolveAttendanceHoursPeriod(string $period): array
    {
        $today = now()->startOfDay();

        return match ($period) {
            'this_week' => [
                $today->copy()->startOfWeek(Carbon::MONDAY)->toDateString(),
                $today->copy()->endOfWeek(Carbon::SUNDAY)->toDateString(),
                'This Week',
            ],
            'this_month' => [
                $today->copy()->startOfMonth()->toDateString(),
                $today->copy()->endOfMonth()->toDateString(),
                'This Month',
            ],
            'last_month' => [
                $today->copy()->subMonthNoOverflow()->startOfMonth()->toDateString(),
                $today->copy()->subMonthNoOverflow()->endOfMonth()->toDateString(),
                'Last Month',
            ],
            'this_year' => [
                $today->copy()->startOfYear()->toDateString(),
                $today->copy()->endOfYear()->toDateString(),
                'This Year',
            ],
            default => [null, null, 'All Days'],
        };
    }

    public function edit(Request $request, Employee $employee): View
    {
        $employee->load(['documents' => fn ($q) => $q->latest()]);

        return view('hrms.employees.form', [
            'item' => $employee,
            'companies' => Company::orderBy('name')->get(),
            'branches' => Branch::orderBy('name')->get(),
            'departments' => Department::where('is_active', true)->orderBy('name')->get(),
            'designations' => Designation::where('is_active', true)->orderBy('name')->get(),
            'managers' => Employee::query()->where('is_manager', true)->where('status', 'active')->where('id', '!=', $employee->id)->orderBy('name')->get(),
            'users' => User::orderBy('name')->get(),
            'asManager' => $request->boolean('as_manager') || (bool) $employee->is_manager,
        ]);
    }

    public function update(Request $request, Employee $employee): RedirectResponse
    {
        try {
            $data = $this->ensureSalespersonUserLinkage($this->validated($request, $employee), $employee);
        } catch (\Illuminate\Database\UniqueConstraintViolationException $e) {
            // Shared mailbox already exists — never 500 on employee save.
            report($e);
            $validated = $this->validated($request, $employee);
            $validated['user_id'] = $this->findUserByEmailIncludingTrashed($validated['email'] ?? null)?->id
                ?? $employee->user_id;
            $data = $validated;
        }

        if ($request->has('is_manager') || $request->boolean('as_manager') || $employee->is_manager) {
            $data['is_manager'] = $request->boolean('is_manager')
                || $request->boolean('as_manager')
                || (bool) $employee->is_manager;
        }

        $employee->update($data);
        $this->storeEmployeeFiles($request, $employee);
        $this->auditLogService->record($employee, 'updated');

        if ($request->boolean('as_manager') || $employee->is_manager) {
            return $this->flashSuccess('Manager updated.', 'hrms.managers.index');
        }

        return $this->flashSuccess('Employee updated.', 'hrms.employees.show', ['employee' => $employee]);
    }

    public function downloadPhoto(Employee $employee): StreamedResponse
    {
        $this->authorizeEmployeeFileAccess($employee);
        abort_unless($employee->photo_path && Storage::disk('local')->exists($employee->photo_path), 404);

        return Storage::disk('local')->response($employee->photo_path);
    }

    public function downloadCancelledCheque(Employee $employee): StreamedResponse
    {
        $this->authorizeEmployeeFileAccess($employee);
        abort_unless($employee->cancelled_cheque_path && Storage::disk('local')->exists($employee->cancelled_cheque_path), 404);

        $ext = pathinfo($employee->cancelled_cheque_path, PATHINFO_EXTENSION) ?: 'pdf';

        return Storage::disk('local')->download(
            $employee->cancelled_cheque_path,
            str($employee->name.'_cancelled_cheque')->slug('_')->append('.'.$ext)->toString()
        );
    }

    public function destroy(Employee $employee): RedirectResponse
    {
        $employee->delete();

        return $this->flashSuccess('Employee deleted.', 'hrms.employees.index');
    }

    public function ifscLookup(Request $request): JsonResponse
    {
        $ifsc = $request->input('ifsc', $request->query('ifsc'));

        if (! $ifsc) {
            return response()->json([
                'success' => false,
                'message' => 'IFSC parameter is required.',
            ], 422);
        }

        $result = $this->ifscLookupService->lookup((string) $ifsc);
        $status = ! empty($result['success']) ? 200 : ($result['status_code'] ?? 422);

        return response()->json($result, $status);
    }

    protected function validated(Request $request, ?Employee $employee = null): array
    {
        $data = $request->validate([
            'company_id' => 'nullable|exists:companies,id',
            'branch_id' => 'nullable|exists:branches,id',
            'user_id' => 'nullable|exists:users,id|unique:employees,user_id,'.($employee?->id ?? 'NULL'),
            'department_id' => 'nullable|exists:departments,id',
            'designation_id' => 'nullable|exists:designations,id',
            'manager_id' => 'nullable|exists:employees,id',
            'employee_code' => 'nullable|string|max:40|unique:employees,employee_code,'.($employee?->id ?? 'NULL'),
            'biometric_code' => 'nullable|string|max:50',
            'name' => 'required|string|max:255',
            'email' => 'nullable|email|max:255',
            'personal_email' => 'nullable|email|max:255',
            'phone' => 'nullable|string|max:20',
            'contact_number' => 'nullable|string|max:20',
            'alternate_contact_number' => 'nullable|string|max:20',
            'joining_date' => 'nullable|date',
            'date_of_birth' => 'nullable|date|before:today',
            'father_name' => 'nullable|string|max:255',
            'blood_group' => 'nullable|string|max:10',
            'aadhaar_number' => 'nullable|string|max:20',
            'pan_number' => 'nullable|string|max:20',
            'is_salesperson' => 'boolean',
            'is_manager' => 'boolean',
            'status' => 'required|string|max:30',
            'address' => 'nullable|string',
            'present_address' => 'nullable|string',
            'permanent_address' => 'nullable|string',
            'same_as_present_address' => 'nullable|boolean',
            'emergency_contact_number' => 'nullable|string|max:20',
            'emergency_contact_relationship' => 'nullable|string|max:80',
            'bank_account_holder' => 'nullable|string|max:255',
            'bank_name' => 'nullable|string|max:255',
            'bank_branch' => 'nullable|string|max:255',
            'bank_account_number' => 'nullable|string|max:40',
            'bank_account_type' => 'nullable|string|max:40',
            'bank_ifsc' => 'nullable|string|max:20',
            'photo' => 'nullable|image|mimes:jpg,jpeg,png,webp|max:4096',
            'cancelled_cheque' => 'nullable|file|mimes:jpg,jpeg,png,webp,pdf|max:8192',
            'aadhaar_card' => 'nullable|file|mimes:jpg,jpeg,png,webp,pdf|max:8192',
            'pan_card' => 'nullable|file|mimes:jpg,jpeg,png,webp,pdf|max:8192',
            'driving_license' => 'nullable|file|mimes:jpg,jpeg,png,webp,pdf|max:8192',
            'education_certificates' => 'nullable|array',
            'education_certificates.*' => 'file|mimes:pdf,jpg,jpeg,png,doc,docx|max:10240',
        ], [
            'user_id.unique' => 'This user account is already linked to another employee profile.',
        ]);

        if ($employee && ! empty($data['manager_id'])) {
            $managerId = (int) $data['manager_id'];
            if ($managerId === (int) $employee->id) {
                throw ValidationException::withMessages([
                    'manager_id' => 'An employee cannot be their own reporting manager.',
                ]);
            }

            $visited = [(int) $employee->id];
            $current = Employee::find($managerId);
            while ($current && $current->manager_id) {
                if (in_array((int) $current->manager_id, $visited, true)) {
                    throw ValidationException::withMessages([
                        'manager_id' => 'Circular reporting hierarchy detected. The selected manager is already in this employee\'s direct reporting line.',
                    ]);
                }
                $visited[] = (int) $current->id;
                $current = Employee::find($current->manager_id);
            }
        }

        $data['is_salesperson'] = $request->boolean('is_salesperson');
        $data['company_id'] = $data['company_id'] ?? auth()->user()?->company_id;
        $data['branch_id'] = $data['branch_id'] ?? auth()->user()?->branch_id;

        if ($request->boolean('same_as_present_address') && filled($data['present_address'] ?? null)) {
            $data['permanent_address'] = $data['present_address'];
        }

        if (filled($data['present_address'] ?? null) && blank($data['address'] ?? null)) {
            $data['address'] = $data['present_address'];
        }

        if (filled($data['contact_number'] ?? null) && blank($data['phone'] ?? null)) {
            $data['phone'] = $data['contact_number'];
        }

        if (filled($data['pan_number'] ?? null)) {
            $data['pan_number'] = strtoupper(preg_replace('/\s+/', '', (string) $data['pan_number']));
        }
        if (filled($data['bank_ifsc'] ?? null)) {
            $data['bank_ifsc'] = strtoupper(preg_replace('/\s+/', '', (string) $data['bank_ifsc']));
        }
        if (filled($data['aadhaar_number'] ?? null)) {
            $data['aadhaar_number'] = preg_replace('/\s+/', '', (string) $data['aadhaar_number']);
        }

        unset(
            $data['same_as_present_address'],
            $data['photo'],
            $data['cancelled_cheque'],
            $data['aadhaar_card'],
            $data['pan_card'],
            $data['driving_license'],
            $data['education_certificates']
        );

        return $data;
    }

    protected function storeEmployeeFiles(Request $request, Employee $employee): void
    {
        $disk = Storage::disk('local');
        $base = 'employee_documents/'.$employee->id;
        $updates = [];

        if ($request->hasFile('photo')) {
            if ($employee->photo_path && $disk->exists($employee->photo_path)) {
                $disk->delete($employee->photo_path);
            }
            $updates['photo_path'] = $request->file('photo')->store($base.'/photo', 'local');
        }

        if ($request->hasFile('cancelled_cheque')) {
            if ($employee->cancelled_cheque_path && $disk->exists($employee->cancelled_cheque_path)) {
                $disk->delete($employee->cancelled_cheque_path);
            }
            $updates['cancelled_cheque_path'] = $request->file('cancelled_cheque')->store($base.'/cheque', 'local');

            $this->storeIdentityDocument($employee, 'Cancelled Cheque', $updates['cancelled_cheque_path'], 'Uploaded with employee profile');
        }

        if (! empty($updates)) {
            $employee->forceFill($updates)->save();
        }

        $singleDocs = [
            'aadhaar_card' => 'Aadhaar Card',
            'pan_card' => 'PAN Card',
            'driving_license' => 'Driving License',
        ];

        foreach ($singleDocs as $field => $documentType) {
            if (! $request->hasFile($field)) {
                continue;
            }
            $file = $request->file($field);
            $folder = match ($field) {
                'aadhaar_card' => 'aadhaar',
                'pan_card' => 'pan',
                'driving_license' => 'driving-license',
                default => 'misc',
            };
            $path = $file->store($base.'/'.$folder, 'local');
            $this->storeIdentityDocument(
                $employee,
                $documentType,
                $path,
                $file->getClientOriginalName(),
                replaceExisting: true
            );
        }

        foreach ($request->file('education_certificates', []) as $file) {
            if (! $file) {
                continue;
            }
            $path = $file->store($base.'/education', 'local');
            \App\Domains\Hrms\Models\EmployeeDocument::create([
                'employee_id' => $employee->id,
                'document_type' => 'Education Certificate',
                'file_path' => $path,
                'notes' => $file->getClientOriginalName(),
            ]);
        }
    }

    protected function storeIdentityDocument(
        Employee $employee,
        string $documentType,
        string $path,
        ?string $notes = null,
        bool $replaceExisting = false
    ): void {
        if ($replaceExisting) {
            $existing = \App\Domains\Hrms\Models\EmployeeDocument::query()
                ->where('employee_id', $employee->id)
                ->where('document_type', $documentType)
                ->get();

            foreach ($existing as $doc) {
                if ($doc->file_path && Storage::disk('local')->exists($doc->file_path)) {
                    Storage::disk('local')->delete($doc->file_path);
                }
                $doc->delete();
            }
        }

        \App\Domains\Hrms\Models\EmployeeDocument::create([
            'employee_id' => $employee->id,
            'document_type' => $documentType,
            'file_path' => $path,
            'notes' => $notes,
        ]);
    }

    protected function authorizeEmployeeFileAccess(Employee $employee): void
    {
        $user = auth()->user();
        $isOwner = $user && (int) $employee->user_id === (int) $user->id;
        $hasPermission = $user && ($user->hasRole('super-admin') || $user->can('hrms.view') || $user->can('hrms.manage'));

        abort_unless($isOwner || $hasPermission, 403, 'Unauthorized access to employee file.');
    }

    protected function exportEmployees(Request $request, $query): Response|StreamedResponse|null
    {
        $format = strtolower((string) ($request->input('export') ?: $request->input('format') ?: ''));
        if (! in_array($format, ['xlsx', 'csv', 'pdf'], true)) {
            return null;
        }

        $records = (clone $query)
            ->with(['department', 'designation', 'branch', 'manager'])
            ->get();

        $headers = [
            'Emp Code', 'Name', 'Department', 'Designation', 'Branch', 'Manager',
            'Official Email', 'Personal Email', 'Phone', 'Joining Date', 'Date of Birth',
            'Father Name', 'Blood Group', 'Aadhaar No', 'PAN No', 'Salesperson',
            'Status', 'Present Address', 'Permanent Address', 'Bank Name', 'Account No',
            'Account Type', 'IFSC Code', 'Emergency Contact', 'Created At'
        ];

        $rows = $records->map(function (Employee $emp) {
            return [
                'Emp Code' => $emp->employee_code,
                'Name' => $emp->name,
                'Department' => $emp->department?->name ?? '',
                'Designation' => $emp->designation?->name ?? '',
                'Branch' => $emp->branch?->name ?? '',
                'Manager' => $emp->manager?->name ?? '',
                'Official Email' => $emp->email ?? '',
                'Personal Email' => $emp->personal_email ?? '',
                'Phone' => $emp->phone ?: $emp->contact_number ?? '',
                'Joining Date' => optional($emp->joining_date)->format('Y-m-d'),
                'Date of Birth' => optional($emp->date_of_birth)->format('Y-m-d'),
                'Father Name' => $emp->father_name ?? '',
                'Blood Group' => $emp->blood_group ?? '',
                'Aadhaar No' => $emp->aadhaar_number ?? '',
                'PAN No' => $emp->pan_number ?? '',
                'Salesperson' => $emp->is_salesperson ? 'Yes' : 'No',
                'Status' => ucfirst((string) $emp->status),
                'Present Address' => $emp->present_address ?: $emp->address ?? '',
                'Permanent Address' => $emp->permanent_address ?? '',
                'Bank Name' => $emp->bank_name ?? '',
                'Account No' => $emp->bank_account_number ?? '',
                'Account Type' => $emp->bank_account_type ?? '',
                'IFSC Code' => $emp->bank_ifsc ?? '',
                'Emergency Contact' => $emp->emergency_contact_number ?? '',
                'Created At' => optional($emp->created_at)->format('Y-m-d H:i:s'),
            ];
        })->all();

        if ($format === 'xlsx') {
            return DocumentExporter::exportTabular('employees-master-' . now()->format('Y-m-d'), 'Employees Master', $headers, array_map(fn ($r) => array_values($r), $rows), 'xlsx');
        }

        if ($format === 'csv') {
            return ReportExporter::csv($rows, $headers, 'employees-' . now()->format('Y-m-d') . '.csv');
        }

        return ReportExporter::pdf($rows, array_combine($headers, $headers), 'Employees Master Report', 'employees-' . now()->format('Y-m-d') . '.pdf');
    }
}
