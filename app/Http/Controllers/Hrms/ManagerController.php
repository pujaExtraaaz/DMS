<?php

namespace App\Http\Controllers\Hrms;

use App\Domains\Hrms\Models\Department;
use App\Domains\Hrms\Models\Designation;
use App\Domains\Hrms\Models\Employee;
use App\Domains\Organization\Models\Branch;
use App\Domains\Organization\Models\Company;
use App\Http\Controllers\Controller;
use App\Models\User;
use App\Support\CodeGenerator;
use App\Support\Traits\SortableAndSearchable;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class ManagerController extends Controller
{
    use SortableAndSearchable;

    public function index(Request $request): View
    {
        $query = Employee::query()
            ->with(['department', 'designation', 'company', 'branch'])
            ->withCount('directReports')
            ->where('is_manager', true)
            ->where(function ($q) {
                $q->where('status', 'active')->orWhereNull('status');
            })
            ->when($request->filled('department_id'), fn ($q) => $q->where('department_id', $request->integer('department_id')))
            ->when($request->filled('branch_id'), fn ($q) => $q->where('branch_id', $request->integer('branch_id')))
            ->when($request->filled('joining_from'), fn ($q) => $q->whereDate('joining_date', '>=', $request->input('joining_from')))
            ->when($request->filled('joining_to'), fn ($q) => $q->whereDate('joining_date', '<=', $request->input('joining_to')));

        $this->applySearch(
            $query,
            $request->input('search'),
            ['name', 'employee_code', 'email', 'phone'],
            ['department' => ['name'], 'designation' => ['name'], 'branch' => ['name']]
        );

        $sortData = $this->applySorting(
            $query,
            $request,
            [
                'name' => 'name',
                'employee_code' => 'employee_code',
                'code' => 'employee_code',
                'phone' => 'phone',
                'joining_date' => 'joining_date',
                'branch' => function ($q, $dir) {
                    $q->leftJoin('branches', 'employees.branch_id', '=', 'branches.id')
                        ->orderByRaw('LOWER(TRIM(branches.name)) '.$dir)
                        ->select('employees.*');
                },
                'department' => function ($q, $dir) {
                    $q->leftJoin('departments', 'employees.department_id', '=', 'departments.id')
                        ->orderByRaw('LOWER(TRIM(departments.name)) '.$dir)
                        ->select('employees.*');
                },
                'designation' => function ($q, $dir) {
                    $q->leftJoin('designations', 'employees.designation_id', '=', 'designations.id')
                        ->orderByRaw('LOWER(TRIM(designations.name)) '.$dir)
                        ->select('employees.*');
                },
                'direct_reports_count' => 'direct_reports_count',
                'reports' => 'direct_reports_count',
            ],
            defaultSort: 'name',
            defaultDirection: 'asc'
        );

        $items = $query->paginate(20)->withQueryString();

        return view('hrms.managers.index', [
            'items' => $items,
            'departments' => Department::query()->where('is_active', true)->orderBy('name')->get(['id', 'name']),
            'branches' => Branch::query()->orderBy('name')->get(['id', 'name']),
            'sort' => $sortData['sort'],
            'direction' => $sortData['direction'],
        ]);
    }

    public function create(): View
    {
        $companyId = auth()->user()?->company_id ?? Company::defaultCompanyId();

        return view('hrms.employees.form', [
            'item' => new Employee([
                'company_id' => $companyId,
                'status' => 'active',
                'is_manager' => true,
                'employee_code' => CodeGenerator::forManager($companyId),
            ]),
            'companies' => Company::orderBy('name')->get(),
            'branches' => Branch::orderBy('name')->get(),
            'departments' => Department::where('is_active', true)->orderBy('name')->get(),
            'designations' => Designation::where('is_active', true)->orderBy('name')->get(),
            'managers' => Employee::query()->where('is_manager', true)->where('status', 'active')->orderBy('name')->get(),
            'users' => User::orderBy('name')->get(),
            'asManager' => true,
            'returnTo' => null,
            'returnUrl' => null,
            'invoiceId' => null,
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $request->merge(['is_manager' => true]);

        return app(EmployeeController::class)->store($request);
    }

    public function destroy(Employee $employee): RedirectResponse
    {
        abort_unless((bool) $employee->is_manager, 404);

        $employee->delete();

        return redirect()
            ->route('hrms.managers.index')
            ->with('success', 'Manager deleted.');
    }
}
