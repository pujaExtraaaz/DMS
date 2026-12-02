<?php

namespace App\Domains\Master\Imports;

use App\Domains\Master\Models\Area;
use App\Domains\Master\Models\Customer;
use App\Domains\Master\Models\CustomerType;
use App\Domains\Master\Models\PartyAddress;
use App\Domains\Master\Models\PartyBankAccount;
use App\Domains\Master\Models\PartyContact;
use App\Domains\Master\Models\Route;
use App\Domains\Organization\Models\Company;
use App\Support\CodeGenerator;
use Illuminate\Support\Collection;
use Illuminate\Support\Str;
use Maatwebsite\Excel\Concerns\Importable;
use Maatwebsite\Excel\Concerns\ToCollection;
use Maatwebsite\Excel\Concerns\WithHeadingRow;

/**
 * Bulk import Parties (Customers / Suppliers).
 *
 * Canonical columns: see BulkImportCatalog::get('parties')
 * (includes contact level; defaults to party).
 *
 * Legacy aliases: customer_type → classification; address → address_line_1.
 * Match on code; if blank, GSTIN; if blank, name (case-insensitive).
 * tags (comma/pipe/semicolon) and/or classification / customer_type auto-created by name.
 * area / route auto-created by name.
 */
class PartiesImport implements ToCollection, WithHeadingRow
{
    use BulkImportHelpers, Importable;

    public array $errors = [];

    public int $created = 0;

    public int $updated = 0;

    public int $skipped = 0;

    public function __construct(protected ?int $companyId = null) {}

    public function collection(Collection $rows): void
    {
        $types = CustomerType::query()->get()->keyBy(fn ($t) => strtolower((string) $t->name));
        $areas = Area::query()->get()->keyBy(fn ($a) => strtolower((string) $a->name));
        $routes = Route::query()->get()->keyBy(fn ($r) => strtolower((string) $r->name));
        $companyId = $this->companyId ?? Company::query()->value('id');
        $branchId = auth()->user()?->branch_id;

        foreach ($rows as $index => $row) {
            $rowNo = $index + 2;
            $data = collect($row)->mapWithKeys(fn ($v, $k) => [strtolower((string) $k) => $v])->toArray();

            $name = \App\Support\NameCase::format((string) ($data['name'] ?? ''));
            if ($name === '') {
                $this->skipped++;
                $this->errors[] = ['row' => $rowNo, 'field' => 'name', 'message' => 'Name is required'];
                continue;
            }

            $tagNames = $this->parseTagNames(
                (string) ($data['tags'] ?? $data['tag'] ?? ''),
                (string) ($data['classification'] ?? $data['customer_type'] ?? '')
            );
            if ($tagNames === []) {
                $tagNames = ['Retail'];
            }

            $resolvedTypes = [];
            foreach ($tagNames as $typeName) {
                $type = $types[strtolower($typeName)] ?? null;
                if (! $type) {
                    $baseCode = strtoupper(substr(preg_replace('/[^A-Za-z0-9]/', '', Str::slug($typeName, '_')), 0, 15)) ?: 'TYPE';
                    $typeCode = $baseCode;
                    $counter = 1;
                    while (CustomerType::where('code', $typeCode)->exists()) {
                        $suffix = (string) $counter;
                        $typeCode = substr($baseCode, 0, 20 - strlen($suffix)) . $suffix;
                        $counter++;
                    }

                    $type = CustomerType::firstOrCreate(
                        ['name' => $typeName],
                        [
                            'code' => $typeCode,
                            'is_active' => true,
                        ]
                    );
                    $types->put(strtolower($type->name), $type);
                }
                $resolvedTypes[] = $type;
            }
            $type = $resolvedTypes[0];

            $providedCode = trim((string) ($data['code'] ?? ''));
            $gstin = trim((string) ($data['gstin'] ?? '')) ?: null;
            $existing = null;

            if ($providedCode !== '') {
                $existing = Customer::query()->whereRaw('LOWER(code) = ?', [strtolower($providedCode)])->first();
            }

            if (! $existing && $gstin) {
                $existing = Customer::query()->whereRaw('LOWER(gstin) = ?', [strtolower($gstin)])->first();
            }

            if (! $existing) {
                $existing = Customer::query()->whereRaw('LOWER(name) = ?', [strtolower($name)])->first();
            }

            $code = $existing?->code ?: ($providedCode !== '' ? $providedCode : CodeGenerator::forCustomer($companyId));

            $area = null;
            if (filled($data['area'] ?? null)) {
                $areaName = trim((string) $data['area']);
                $area = $areas[strtolower($areaName)] ?? Area::firstOrCreate(
                    ['name' => $areaName],
                    [
                        'code' => strtoupper(Str::slug($areaName, '_')),
                        'is_active' => true,
                    ]
                );
                $areas->put(strtolower($area->name), $area);
            }

            $route = null;
            if (filled($data['route'] ?? null)) {
                $routeName = trim((string) $data['route']);
                $route = $routes[strtolower($routeName)] ?? Route::firstOrCreate(
                    ['name' => $routeName],
                    [
                        'code' => strtoupper(Str::slug($routeName, '_')),
                        'area_id' => $area?->id,
                        'is_active' => true,
                    ]
                );
                $routes->put(strtolower($route->name), $route);
            }

            $addressLine1 = trim((string) ($data['address_line_1'] ?? $data['address'] ?? '')) ?: null;
            $addressLine2 = trim((string) ($data['address_line_2'] ?? '')) ?: null;
            $city = trim((string) ($data['city'] ?? '')) ?: null;
            $state = trim((string) ($data['state'] ?? '')) ?: null;
            $pincode = trim((string) ($data['pincode'] ?? '')) ?: null;

            $flatAddress = $addressLine1;
            if ($addressLine2) {
                $flatAddress = trim(($flatAddress ? $flatAddress.', ' : '').$addressLine2);
            }

            $creditStatus = strtolower(trim((string) ($data['credit_status'] ?? 'open')));
            if (! in_array($creditStatus, ['open', 'hold', 'blocked', 'restricted', 'frozen', 'active'], true)) {
                $creditStatus = 'open';
            }

            $creditBasis = strtolower(trim((string) ($data['credit_period_basis'] ?? 'cumulative')));
            if (! in_array($creditBasis, ['cumulative', 'invoice_date', 'inward_date', 'receipt_date', 'monthly', 'quarterly', 'yearly'], true)) {
                $creditBasis = 'cumulative';
            }

            $isActive = array_key_exists('is_active', $data) && $data['is_active'] !== null && $data['is_active'] !== ''
                ? $this->isTruthy($data['is_active'])
                : true;

            $openedOn = trim((string) ($data['opened_on'] ?? '')) ?: null;
            if ($openedOn !== null) {
                try {
                    $openedOn = \Carbon\Carbon::parse($openedOn)->toDateString();
                } catch (\Throwable) {
                    $this->skipped++;
                    $this->errors[] = ['row' => $rowNo, 'field' => 'opened_on', 'message' => "Invalid date '{$data['opened_on']}'"];
                    continue;
                }
            }

            $phoneNumbers = $this->extractPhoneNumbers($data['phone'] ?? null);
            $primaryPhone = $phoneNumbers[0] ?? null;
            $extraPhones = array_slice($phoneNumbers, 1);

            $payload = [
                'company_id' => $companyId,
                'branch_id' => $branchId,
                'name' => $name,
                'trade_name' => trim((string) ($data['trade_name'] ?? '')) ?: null,
                'code' => $code,
                'party_type' => match (strtolower(trim(str_replace([' ', '-'], '_', (string) ($data['party_type'] ?? ''))))) {
                    'sundry_creditors', 'creditors', 'creditor', 'supplier' => Customer::PARTY_TYPE_SUNDRY_CREDITORS,
                    'both' => Customer::PARTY_TYPE_BOTH,
                    default => Customer::PARTY_TYPE_SUNDRY_DEBTORS,
                },
                'customer_type_id' => $type->id,
                'area_id' => $area?->id,
                'route_id' => $route?->id,
                'phone' => $primaryPhone,
                'email' => trim((string) ($data['email'] ?? '')) ?: null,
                'opened_on' => $openedOn,
                'reference_by' => trim((string) ($data['reference_by'] ?? '')) ?: null,
                'udyam_number' => trim((string) ($data['udyam_number'] ?? '')) ?: null,
                'website' => trim((string) ($data['website'] ?? '')) ?: null,
                'location_link' => trim((string) ($data['location_link'] ?? '')) ?: null,
                'address' => $flatAddress,
                'state' => $state,
                'pincode' => $pincode,
                'gstin' => $gstin,
                'credit_limit' => (float) ($data['credit_limit'] ?? 0),
                'credit_days' => (int) ($data['credit_days'] ?? 0),
                'interest_rate' => (float) ($data['interest_rate'] ?? 18),
                'credit_period_basis' => $creditBasis,
                'credit_status' => $creditStatus,
                'is_active' => $isActive,
            ];

            if ($existing) {
                $compareKeys = array_keys($payload);
                $current = $existing->only($compareKeys);
                if (! $this->payloadChanged($current, $payload, $compareKeys)) {
                    $customer = $existing;
                    $this->skipped++;
                } else {
                    $existing->update($payload);
                    $customer = $existing;
                    $this->updated++;
                }
            } else {
                $customer = Customer::create($payload);
                $this->created++;
            }

            $customer->customerTypes()->sync(
                collect($resolvedTypes)->pluck('id')->unique()->values()->all()
            );

            $contactPhones = $this->extractPhoneNumbers($data['contact_phone'] ?? null);
            $contactPhone = $contactPhones[0] ?? '';
            if (count($contactPhones) > 1) {
                $extraPhones = array_values(array_unique([...$extraPhones, ...array_slice($contactPhones, 1)]));
            }

            if (filled($data['contact_name'] ?? null) || $contactPhone !== '') {
                $contactName = \App\Support\NameCase::format((string) ($data['contact_name'] ?? ''));
                PartyContact::updateOrCreate(
                    [
                        'customer_id' => $customer->id,
                        'phone' => $contactPhone,
                        'name' => $contactName,
                    ],
                    [
                        'level' => match (strtolower(trim((string) ($data['level'] ?? 'party')))) {
                            'primary', 'party' => 'party',
                            'branch' => 'branch',
                            'site' => 'site',
                            'warehouse' => 'warehouse',
                            'transporter' => 'transporter',
                            'driver' => 'driver',
                            'site_incharge', 'site incharge' => 'site_incharge',
                            default => 'party',
                        },
                        'role' => trim((string) ($data['contact_role'] ?? '')) ?: null,
                        'email' => trim((string) ($data['contact_email'] ?? '')) ?: null,
                        'is_primary' => true,
                        'is_active' => true,
                    ]
                );
            }

            foreach ($extraPhones as $extraPhone) {
                if ($extraPhone === '' || $extraPhone === $contactPhone) {
                    continue;
                }

                PartyContact::updateOrCreate(
                    [
                        'customer_id' => $customer->id,
                        'phone' => $extraPhone,
                        'name' => 'Alternate',
                    ],
                    [
                        'level' => 'party',
                        'role' => null,
                        'email' => null,
                        'is_primary' => false,
                        'is_active' => true,
                    ]
                );
            }

            if ($addressLine1 || $city || $state || $pincode) {
                PartyAddress::updateOrCreate(
                    ['customer_id' => $customer->id, 'type' => 'billing', 'label' => 'Head Office'],
                    [
                        'name' => $name,
                        'address_line_1' => $addressLine1,
                        'address_line_2' => $addressLine2,
                        'city' => $city,
                        'address' => $flatAddress,
                        'state' => $state,
                        'pincode' => $pincode,
                        'gstin' => $gstin,
                        'is_default' => true,
                        'is_default_billing' => true,
                        'is_active' => true,
                    ]
                );
            }

            $hasBank = filled($data['bank_account_number'] ?? null)
                || filled($data['bank_ifsc'] ?? null)
                || filled($data['bank_name'] ?? null);
            if ($hasBank) {
                $accountNumber = trim((string) ($data['bank_account_number'] ?? ''));
                PartyBankAccount::updateOrCreate(
                    [
                        'customer_id' => $customer->id,
                        'account_number' => $accountNumber !== '' ? $accountNumber : 'PRIMARY',
                    ],
                    [
                        'account_holder_name' => trim((string) ($data['bank_account_holder'] ?? $name)) ?: $name,
                        'bank_name' => trim((string) ($data['bank_name'] ?? '')) ?: null,
                        'branch_name' => trim((string) ($data['bank_branch'] ?? '')) ?: null,
                        'account_type' => trim((string) ($data['bank_account_type'] ?? 'Current')) ?: 'Current',
                        'ifsc_code' => strtoupper(trim((string) ($data['bank_ifsc'] ?? ''))) ?: null,
                        'is_primary' => true,
                        'is_active' => true,
                    ]
                );
            }
        }
    }

    /**
     * Split multi-value phone cells (comma / slash / semicolon / whitespace / NBSP)
     * and keep each number within the customers.phone varchar(20) limit.
     *
     * @return list<string>
     */
    protected function extractPhoneNumbers(mixed $value): array
    {
        $raw = trim((string) ($value ?? ''));
        if ($raw === '') {
            return [];
        }

        // Normalize NBSP / thin spaces and common separators to commas.
        $raw = str_replace(["\u{00A0}", "\u{202F}", "\u{2009}"], ' ', $raw);
        $parts = preg_split('/[,;\/|]+|\s{2,}|\s+\/\s+/u', $raw) ?: [];

        $phones = [];
        foreach ($parts as $part) {
            $phone = trim(preg_replace('/[^\d+\-\s()]/', '', (string) $part) ?? '');
            $phone = preg_replace('/\s+/', ' ', $phone) ?? '';
            $phone = trim($phone);
            if ($phone === '') {
                continue;
            }

            // Keep digits-focused value within column length.
            $phones[] = mb_substr($phone, 0, 20);
        }

        // Fallback: if separators did not split (e.g. "8458960000 9826142662"),
        // pull distinct digit runs of length >= 8.
        if (count($phones) <= 1) {
            preg_match_all('/\+?\d[\d\-\s()]{6,}\d/', $raw, $matches);
            $fromRuns = [];
            foreach ($matches[0] ?? [] as $match) {
                $phone = trim(preg_replace('/\s+/', ' ', (string) $match) ?? '');
                if ($phone !== '') {
                    $fromRuns[] = mb_substr($phone, 0, 20);
                }
            }
            if (count($fromRuns) > count($phones)) {
                $phones = $fromRuns;
            }
        }

        return array_values(array_unique($phones));
    }

    /**
     * @return list<string>
     */
    protected function parseTagNames(string $tagsRaw, string $classificationRaw = ''): array
    {
        $chunks = [];
        foreach ([$tagsRaw, $classificationRaw] as $raw) {
            $raw = trim($raw);
            if ($raw === '') {
                continue;
            }
            $parts = preg_split('/[,;|]+/', $raw) ?: [];
            foreach ($parts as $part) {
                $name = \App\Support\NameCase::format(trim((string) $part));
                if ($name !== '') {
                    $chunks[] = $name;
                }
            }
        }

        $unique = [];
        foreach ($chunks as $name) {
            $key = mb_strtolower($name);
            if (! isset($unique[$key])) {
                $unique[$key] = $name;
            }
        }

        return array_values($unique);
    }
}
