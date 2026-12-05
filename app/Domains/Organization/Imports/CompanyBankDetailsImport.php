<?php

namespace App\Domains\Organization\Imports;

use App\Domains\Master\Imports\BulkImportHelpers;
use App\Domains\Organization\Models\Company;
use Illuminate\Support\Collection;
use Maatwebsite\Excel\Concerns\Importable;
use Maatwebsite\Excel\Concerns\ToCollection;
use Maatwebsite\Excel\Concerns\WithHeadingRow;

class CompanyBankDetailsImport implements ToCollection, WithHeadingRow
{
    use BulkImportHelpers, Importable;

    public array $errors = [];

    public int $created = 0;

    public int $updated = 0;

    public int $skipped = 0;

    public function collection(Collection $rows): void
    {
        foreach ($rows as $index => $row) {
            $rowNo = $index + 2;
            $data = $this->rowData($row);

            $code = $this->str($data, 'company_code') ?: $this->str($data, 'code');
            if ($code === '') {
                $this->skip($rowNo, 'company_code', 'Company code is required');
                continue;
            }

            $company = Company::query()->whereRaw('LOWER(code) = ?', [strtolower($code)])->first();
            if (! $company) {
                $this->skip($rowNo, 'company_code', "Company '{$code}' not found");
                continue;
            }

            $payload = [
                'bank_name' => $this->nullableStr($data, 'bank_name'),
                'bank_account_no' => $this->nullableStr($data, 'bank_account_no')
                    ?: $this->nullableStr($data, 'bank_account_number'),
                'bank_ifsc' => $this->nullableStr($data, 'bank_ifsc'),
                'bank_branch' => $this->nullableStr($data, 'bank_branch'),
                'upi_id' => $this->nullableStr($data, 'upi_id'),
                'swift_code' => $this->nullableStr($data, 'swift_code'),
                'bsr_code' => $this->nullableStr($data, 'bsr_code'),
                'client_code' => $this->nullableStr($data, 'client_code'),
            ];

            // Ignore blank keys so partial uploads do not wipe existing values.
            $payload = array_filter($payload, fn ($value) => $value !== null && $value !== '');

            if ($payload === []) {
                $this->skip($rowNo, 'bank_name', 'No bank fields provided');
                continue;
            }

            $company->update($payload);
            $this->updated++;
        }
    }
}
