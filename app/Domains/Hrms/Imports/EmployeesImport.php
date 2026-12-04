<?php

namespace App\Domains\Hrms\Imports;

use App\Domains\Hrms\Models\Department;
use App\Domains\Hrms\Models\Designation;
use App\Domains\Hrms\Models\Employee;
use App\Domains\Master\Imports\BulkImportHelpers;
use App\Domains\Organization\Models\Branch;
use App\Domains\Organization\Models\Company;
use App\Support\CodeGenerator;
use Illuminate\Support\Collection;
use Maatwebsite\Excel\Concerns\Importable;
use Maatwebsite\Excel\Concerns\ToCollection;
use Maatwebsite\Excel\Concerns\WithHeadingRow;

class EmployeesImport implements ToCollection, WithHeadingRow
{
    use BulkImportHelpers, Importable;

    public array $errors = [];

    public int $created = 0;

    public int $updated = 0;

    public int $skipped = 0;

    public function __construct(protected ?int $companyId = null) {}

    public function collection(Collection $rows): void
    {
        $defaultCompanyId = $this->companyId ?? Company::query()->value('id');
        $companies = Company::query()->get()->keyBy(fn ($c) => strtolower((string) $c->code));
        $branches = Branch::query()->get();
        $departments = Department::query()->get();
        $designations = Designation::query()->get();

        foreach ($rows as $index => $row) {
            $rowNo = $index + 2;
            $data = $this->rowData($row);

            $name = $this->str($data, 'name');
            if ($name === '') {
                $this->skip($rowNo, 'name', 'Employee name is required');
                continue;
            }

            $companyId = $defaultCompanyId;
            $companyCode = $this->str($data, 'company_code');
            if ($companyCode !== '') {
                $company = $companies[strtolower($companyCode)] ?? null;
                if (! $company) {
                    $this->skip($rowNo, 'company_code', "Company '{$companyCode}' not found");
                    continue;
                }
                $companyId = $company->id;
            }

            if (! $companyId) {
                $this->skip($rowNo, 'company_code', 'Company is required');
                continue;
            }

            $branchId = null;
            $branchCode = $this->str($data, 'branch_code');
            if ($branchCode !== '') {
                $branch = $branches->first(function ($b) use ($branchCode, $companyId) {
                    return strcasecmp((string) $b->code, $branchCode) === 0
                        && (int) $b->company_id === (int) $companyId;
                });
                if (! $branch) {
                    $this->skip($rowNo, 'branch_code', "Branch '{$branchCode}' not found for company");
                    continue;
                }
                $branchId = $branch->id;
            }

            $departmentId = null;
            $departmentName = $this->str($data, 'department');
            if ($departmentName !== '') {
                $department = $departments->first(fn ($d) => strcasecmp((string) $d->name, $departmentName) === 0);
                if (! $department) {
                    $this->skip($rowNo, 'department', "Department '{$departmentName}' not found");
                    continue;
                }
                $departmentId = $department->id;
            }

            $designationId = null;
            $designationName = $this->str($data, 'designation');
            if ($designationName !== '') {
                $designation = $designations->first(fn ($d) => strcasecmp((string) $d->name, $designationName) === 0);
                if (! $designation) {
                    $this->skip($rowNo, 'designation', "Designation '{$designationName}' not found");
                    continue;
                }
                $designationId = $designation->id;
            }

            $employeeCode = strtoupper($this->str($data, 'employee_code'));
            $email = $this->nullableStr($data, 'email');
            if ($email !== null && ! filter_var($email, FILTER_VALIDATE_EMAIL)) {
                $this->skip($rowNo, 'email', "Invalid email format: {$email}");
                continue;
            }

            $status = strtolower($this->str($data, 'status') ?: 'active');
            if (! in_array($status, ['active', 'inactive', 'on_notice', 'exited'], true)) {
                $status = 'active';
            }

            $payload = [
                'company_id' => $companyId,
                'branch_id' => $branchId,
                'department_id' => $departmentId,
                'designation_id' => $designationId,
                'name' => $name,
                'email' => $email,
                'personal_email' => $this->nullableStr($data, 'personal_email'),
                'phone' => $this->nullableStr($data, 'phone'),
                'contact_number' => $this->nullableStr($data, 'contact_number'),
                'alternate_contact_number' => $this->nullableStr($data, 'alternate_contact_number'),
                'joining_date' => $this->nullableStr($data, 'joining_date'),
                'date_of_birth' => $this->nullableStr($data, 'date_of_birth'),
                'father_name' => $this->nullableStr($data, 'father_name'),
                'blood_group' => $this->nullableStr($data, 'blood_group'),
                'aadhaar_number' => $this->nullableStr($data, 'aadhaar_number'),
                'pan_number' => $this->nullableStr($data, 'pan_number'),
                'biometric_code' => $this->nullableStr($data, 'biometric_code'),
                'is_salesperson' => $this->boolOrDefault($data, 'is_salesperson', false),
                'status' => $status,
                'address' => $this->nullableStr($data, 'address'),
                'present_address' => $this->nullableStr($data, 'present_address'),
                'permanent_address' => $this->nullableStr($data, 'permanent_address'),
                'emergency_contact_number' => $this->nullableStr($data, 'emergency_contact_number'),
                'emergency_contact_relationship' => $this->nullableStr($data, 'emergency_contact_relationship'),
                'bank_account_holder' => $this->nullableStr($data, 'bank_account_holder'),
                'bank_name' => $this->nullableStr($data, 'bank_name'),
                'bank_branch' => $this->nullableStr($data, 'bank_branch'),
                'bank_account_number' => $this->nullableStr($data, 'bank_account_number'),
                'bank_account_type' => $this->nullableStr($data, 'bank_account_type'),
                'bank_ifsc' => $this->nullableStr($data, 'bank_ifsc'),
            ];

            $existing = null;
            if ($employeeCode !== '') {
                $existing = Employee::query()->whereRaw('UPPER(employee_code) = ?', [$employeeCode])->first();
            }
            if (! $existing && $email) {
                $existing = Employee::query()
                    ->where('company_id', $companyId)
                    ->whereRaw('LOWER(email) = ?', [strtolower($email)])
                    ->first();
            }

            if ($existing) {
                if ($employeeCode !== '') {
                    $payload['employee_code'] = $employeeCode;
                }
                $existing->update($payload);
                $this->updated++;
                continue;
            }

            if ($employeeCode === '') {
                do {
                    $employeeCode = CodeGenerator::forEmployee($companyId);
                } while (Employee::query()->where('employee_code', $employeeCode)->exists());
            } elseif (Employee::query()->whereRaw('UPPER(employee_code) = ?', [$employeeCode])->exists()) {
                $this->skip($rowNo, 'employee_code', "Employee code '{$employeeCode}' already exists");
                continue;
            }

            $payload['employee_code'] = $employeeCode;
            Employee::create($payload);
            $this->created++;
        }
    }
}
