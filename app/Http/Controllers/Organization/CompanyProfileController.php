<?php

namespace App\Http\Controllers\Organization;

use App\Domains\Organization\Models\BusinessGroup;
use App\Domains\Organization\Models\Company;
use App\Http\Controllers\Controller;
use App\Support\CodeGenerator;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\View\View;

class CompanyProfileController extends Controller
{
    public function show(Request $request): View
    {
        $user = $request->user();
        $company = Company::find($user?->company_id) ?? Company::defaultCompany() ?? Company::first();

        if (! $company) {
            $company = new Company;
        }

        return view('organization.company-profile', [
            'item' => $company,
            'businessGroups' => BusinessGroup::where('is_active', true)->orderBy('name')->get(),
        ]);
    }

    public function update(Request $request): RedirectResponse
    {
        $user = $request->user();
        $company = Company::find($user?->company_id) ?? Company::defaultCompany() ?? Company::first();

        if (! $company) {
            $company = new Company;
        }

        $data = $request->validate([
            'business_group_id' => 'nullable|exists:business_groups,id',
            'name' => 'required|string|max:255',
            'code' => 'nullable|string|max:30|unique:companies,code'.($company->exists ? ','.$company->id : ''),
            'legal_name' => 'nullable|string|max:255',
            'gstin' => 'nullable|string|max:20',
            'pan' => 'nullable|string|max:20',
            'tan' => 'nullable|string|max:20',
            'cin' => 'nullable|string|max:30',
            'udyam_registration_no' => 'nullable|string|max:30',
            'msme_category' => 'nullable|in:none,micro,small,medium',
            'msme_registration_no' => 'nullable|string|max:30',
            'contacts' => 'nullable|array',
            'contacts.*.phone' => 'nullable|string|max:20',
            'contacts.*.email' => 'nullable|email|max:255',
            'contacts.*.website' => 'nullable|string|max:255',
            'contacts.*.state' => 'nullable|string|max:100',
            'contacts.*.pincode' => 'nullable|string|max:12',
            'contacts.*.address' => 'nullable|string',
            'phone' => 'nullable|string|max:20',
            'email' => 'nullable|email|max:255',
            'website' => 'nullable|string|max:255',
            'state' => 'nullable|string|max:100',
            'pincode' => 'nullable|string|max:12',
            'address' => 'nullable|string',
            'bank_accounts' => 'nullable|array',
            'bank_accounts.*.bank_name' => 'nullable|string|max:255',
            'bank_accounts.*.bank_account_no' => 'nullable|string|max:50',
            'bank_accounts.*.bank_ifsc' => 'nullable|string|max:20',
            'bank_accounts.*.upi_id' => 'nullable|string|max:100',
            'bank_accounts.*.swift_code' => ['nullable', 'string', 'min:8', 'max:11', 'regex:/^[A-Za-z]{4}[A-Za-z]{2}[0-9A-Za-z]{2}([0-9A-Za-z]{3})?$/'],
            'bank_accounts.*.branch' => 'nullable|string|max:255',
            'bank_accounts.*.bank_branch' => 'nullable|string|max:255',
            'bank_accounts.*.bsr_code' => 'nullable|string|max:50',
            'bank_accounts.*.client_code' => 'nullable|string|max:50',
            'bank_accounts.*.od_limit' => 'nullable|numeric|min:0',
            'bank_accounts.*.interest_rate' => 'nullable|numeric|min:0|max:100',
            'bank_name' => 'nullable|string|max:255',
            'bank_account_no' => 'nullable|string|max:50',
            'bank_ifsc' => 'nullable|string|max:20',
            'upi_id' => 'nullable|string|max:100',
            'swift_code' => ['nullable', 'string', 'min:8', 'max:11', 'regex:/^[A-Za-z]{4}[A-Za-z]{2}[0-9A-Za-z]{2}([0-9A-Za-z]{3})?$/'],
            'branch' => 'nullable|string|max:255',
            'bank_branch' => 'nullable|string|max:255',
            'bsr_code' => 'nullable|string|max:50',
            'client_code' => 'nullable|string|max:50',
            'od_limit' => 'nullable|numeric|min:0',
            'interest_rate' => 'nullable|numeric|min:0|max:100',
            'purchase_terms_and_conditions' => 'nullable|string',
            'selling_terms_and_conditions' => 'nullable|string',
            'due_date_basis' => 'nullable|in:invoice_date,inward_date',
            'logo' => ['nullable', 'file', 'mimes:jpeg,png,jpg,webp,svg', 'max:2048'],
            'remove_logo' => 'nullable|boolean',
            'digital_signature' => ['nullable', 'file', 'mimes:jpeg,png,jpg,webp', 'max:2048'],
            'remove_digital_signature' => 'nullable|boolean',
            'company_stamp' => ['nullable', 'file', 'mimes:jpeg,png,jpg,webp', 'max:2048'],
            'remove_company_stamp' => 'nullable|boolean',
            'print_signature_on_invoices' => 'nullable|boolean',
            'is_active' => 'boolean',
        ], [
            'logo.file' => 'The uploaded logo must be a valid file.',
            'logo.mimes' => 'The company logo must be a file of type: PNG, JPG, JPEG, WEBP, or SVG.',
            'logo.max' => 'The company logo size must not exceed 2 MB.',
            'digital_signature.mimes' => 'The digital signature must be a PNG, JPG, or WEBP image.',
            'digital_signature.max' => 'The digital signature size must not exceed 2 MB.',
            'company_stamp.mimes' => 'The company stamp must be a PNG, JPG, or WEBP image.',
            'company_stamp.max' => 'The company stamp size must not exceed 2 MB.',
            'bank_accounts.*.swift_code.regex' => 'The SWIFT Code must be a valid 8 or 11 character BIC/SWIFT code (e.g. HDFCINBB or HDFCINBBXXX).',
            'swift_code.regex' => 'The SWIFT Code must be a valid 8 or 11 character BIC/SWIFT code (e.g. HDFCINBB or HDFCINBBXXX).',
            'contacts.*.email.email' => 'Each contact email must be a valid email address.',
            'contacts.*.phone.max' => 'Each contact phone number must not exceed 20 characters.',
            'contacts.*.pincode.max' => 'Each contact pincode must not exceed 12 characters.',
        ]);

        $data['is_active'] = $request->boolean('is_active', true);
        $data['print_signature_on_invoices'] = $request->boolean('print_signature_on_invoices');
        $data['due_date_basis'] = $data['due_date_basis'] ?? ($company->due_date_basis ?? 'invoice_date');
        $data['msme_category'] = $data['msme_category'] ?? 'none';

        if ($request->hasFile('logo')) {
            $file = $request->file('logo');
            Storage::disk('public')->makeDirectory('companies/logos');
            $path = $file->store('companies/logos', 'public');

            if ($path === false) {
                \Illuminate\Support\Facades\Log::error('Failed to store company logo to public disk', [
                    'company_id' => $company->id ?? null,
                    'original_name' => $file->getClientOriginalName(),
                ]);

                return back()->withInput()->withErrors([
                    'logo' => 'Failed to save the uploaded logo to server storage. Please check disk permissions.',
                ]);
            }

            if ($company->logo_path && $company->logo_path !== $path) {
                $oldClean = $company->getCleanLogoPath();
                if ($oldClean && Storage::disk('public')->exists($oldClean)) {
                    Storage::disk('public')->delete($oldClean);
                }
            }
            $data['logo_path'] = $path;
        } elseif ($request->boolean('remove_logo')) {
            if ($company->logo_path) {
                $oldClean = $company->getCleanLogoPath();
                if ($oldClean && Storage::disk('public')->exists($oldClean)) {
                    Storage::disk('public')->delete($oldClean);
                }
            }
            $data['logo_path'] = null;
        }

        if ($request->hasFile('digital_signature')) {
            $path = \App\Domains\Organization\Support\CompanyBrandingUpload::store(
                $request->file('digital_signature'),
                'companies/signatures'
            );
            if ($path === false) {
                return back()->withInput()->withErrors([
                    'digital_signature' => 'Failed to save the uploaded digital signature.',
                ]);
            }
            if ($company->digital_signature_path && $company->digital_signature_path !== $path) {
                \App\Domains\Organization\Support\CompanyBrandingUpload::delete($company->digital_signature_path);
            }
            $data['digital_signature_path'] = $path;
        } elseif ($request->boolean('remove_digital_signature')) {
            if ($company->digital_signature_path) {
                \App\Domains\Organization\Support\CompanyBrandingUpload::delete($company->digital_signature_path);
            }
            $data['digital_signature_path'] = null;
        }

        if ($request->hasFile('company_stamp')) {
            $path = \App\Domains\Organization\Support\CompanyBrandingUpload::store(
                $request->file('company_stamp'),
                'companies/stamps'
            );
            if ($path === false) {
                return back()->withInput()->withErrors([
                    'company_stamp' => 'Failed to save the uploaded company stamp.',
                ]);
            }
            if ($company->company_stamp_path && $company->company_stamp_path !== $path) {
                \App\Domains\Organization\Support\CompanyBrandingUpload::delete($company->company_stamp_path);
            }
            $data['company_stamp_path'] = $path;
        } elseif ($request->boolean('remove_company_stamp')) {
            if ($company->company_stamp_path) {
                \App\Domains\Organization\Support\CompanyBrandingUpload::delete($company->company_stamp_path);
            }
            $data['company_stamp_path'] = null;
        }

        if (! $company->exists && ! isset($data['logo_path'])) {
            $data['logo_path'] = null;
        }

        if (blank($data['code'] ?? null)) {
            $data['code'] = $company->code ?: CodeGenerator::forCompany();
        }

        $rawDetails = $company->additional_details ?? [];
        if (is_string($rawDetails)) {
            $sanitizedJson = preg_replace('/:\s*Null\b/', ':null', $rawDetails);
            $decoded = json_decode($sanitizedJson, true);
            $rawDetails = is_array($decoded) ? $decoded : [];
        } elseif (! is_array($rawDetails)) {
            $rawDetails = [];
        }

        $additionalDetails = $rawDetails;
        unset(
            $additionalDetails['Contacts'],
            $additionalDetails['contacts'],
            $additionalDetails['Bank_Accounts'],
            $additionalDetails['bank_accounts']
        );

        $contacts = collect($request->input('contacts', []))
            ->filter(fn ($c) => is_array($c) && count(array_filter($c, fn ($val) => ! is_null($val) && $val !== '')) > 0)
            ->values();

        if ($contacts->isNotEmpty()) {
            $primaryContact = $contacts->first();
            $data['phone'] = filled($primaryContact['phone'] ?? null) ? trim((string) $primaryContact['phone']) : null;
            $data['email'] = filled($primaryContact['email'] ?? null) ? trim((string) $primaryContact['email']) : null;
            $data['website'] = filled($primaryContact['website'] ?? null) ? trim((string) $primaryContact['website']) : null;
            $data['state'] = filled($primaryContact['state'] ?? null) ? trim((string) $primaryContact['state']) : null;
            $data['pincode'] = filled($primaryContact['pincode'] ?? null) ? trim((string) $primaryContact['pincode']) : null;
            $data['address'] = filled($primaryContact['address'] ?? null) ? trim((string) $primaryContact['address']) : null;

            $additionalDetails['contacts'] = $contacts->slice(1)->values()->map(function ($c) {
                return [
                    'phone' => filled($c['phone'] ?? null) ? trim((string) $c['phone']) : null,
                    'email' => filled($c['email'] ?? null) ? trim((string) $c['email']) : null,
                    'website' => filled($c['website'] ?? null) ? trim((string) $c['website']) : null,
                    'state' => filled($c['state'] ?? null) ? trim((string) $c['state']) : null,
                    'pincode' => filled($c['pincode'] ?? null) ? trim((string) $c['pincode']) : null,
                    'address' => filled($c['address'] ?? null) ? trim((string) $c['address']) : null,
                ];
            })->all();
        } else {
            $additionalDetails['contacts'] = [];
        }

        $bankAccounts = collect($request->input('bank_accounts', []))
            ->filter(fn ($b) => is_array($b) && count(array_filter($b, fn ($val) => ! is_null($val) && $val !== '')) > 0)
            ->values();

        if ($bankAccounts->isNotEmpty()) {
            $primaryBank = $bankAccounts->first();
            $data['bank_name'] = filled($primaryBank['bank_name'] ?? null) ? trim((string) $primaryBank['bank_name']) : null;
            $data['bank_account_no'] = filled($primaryBank['bank_account_no'] ?? null) ? trim((string) $primaryBank['bank_account_no']) : null;
            $data['bank_ifsc'] = filled($primaryBank['bank_ifsc'] ?? null) ? trim((string) $primaryBank['bank_ifsc']) : null;
            $data['upi_id'] = filled($primaryBank['upi_id'] ?? null) ? trim((string) $primaryBank['upi_id']) : null;
            $data['swift_code'] = filled($primaryBank['swift_code'] ?? null) ? strtoupper(trim((string) $primaryBank['swift_code'])) : null;
            $primaryBranch = filled($primaryBank['branch'] ?? null) ? trim((string) $primaryBank['branch']) : (filled($primaryBank['bank_branch'] ?? null) ? trim((string) $primaryBank['bank_branch']) : null);
            $data['bank_branch'] = $primaryBranch;
            $data['branch'] = $primaryBranch;
            $data['bsr_code'] = filled($primaryBank['bsr_code'] ?? null) ? trim((string) $primaryBank['bsr_code']) : null;
            $data['client_code'] = filled($primaryBank['client_code'] ?? null) ? trim((string) $primaryBank['client_code']) : null;
            $data['od_limit'] = isset($primaryBank['od_limit']) && is_numeric($primaryBank['od_limit'])
                ? max(0, (float) $primaryBank['od_limit'])
                : (isset($data['od_limit']) ? (float) $data['od_limit'] : 0.0);
            $data['interest_rate'] = isset($primaryBank['interest_rate']) && is_numeric($primaryBank['interest_rate'])
                ? max(0, min(100, (float) $primaryBank['interest_rate']))
                : (isset($data['interest_rate']) ? (float) $data['interest_rate'] : 0.0);

            $additionalDetails['bank_accounts'] = $bankAccounts->slice(1)->values()->map(function ($b) {
                $branch = filled($b['branch'] ?? null) ? trim((string) $b['branch']) : (filled($b['bank_branch'] ?? null) ? trim((string) $b['bank_branch']) : null);
                return [
                    'bank_name' => filled($b['bank_name'] ?? null) ? trim((string) $b['bank_name']) : null,
                    'bank_account_no' => filled($b['bank_account_no'] ?? null) ? trim((string) $b['bank_account_no']) : null,
                    'bank_ifsc' => filled($b['bank_ifsc'] ?? null) ? trim((string) $b['bank_ifsc']) : null,
                    'upi_id' => filled($b['upi_id'] ?? null) ? trim((string) $b['upi_id']) : null,
                    'swift_code' => filled($b['swift_code'] ?? null) ? strtoupper(trim((string) $b['swift_code'])) : null,
                    'branch' => $branch,
                    'bank_branch' => $branch,
                    'bsr_code' => filled($b['bsr_code'] ?? null) ? trim((string) $b['bsr_code']) : null,
                    'client_code' => filled($b['client_code'] ?? null) ? trim((string) $b['client_code']) : null,
                    'od_limit' => isset($b['od_limit']) && is_numeric($b['od_limit'])
                        ? max(0, (float) $b['od_limit'])
                        : 0.0,
                    'interest_rate' => isset($b['interest_rate']) && is_numeric($b['interest_rate'])
                        ? max(0, min(100, (float) $b['interest_rate']))
                        : 0.0,
                ];
            })->all();
        } else {
            $additionalDetails['bank_accounts'] = [];
        }

        $data['additional_details'] = $additionalDetails;

        unset($data['contacts'], $data['bank_accounts'], $data['logo'], $data['remove_logo']);

        DB::transaction(function () use (&$company, $data, $user, $bankAccounts) {
            if ($company->exists) {
                $company->update($data);
            } else {
                $company = Company::create($data);
                if ($user) {
                    $user->update(['company_id' => $company->id]);
                }
            }

            // Synchronize OD configurations per bank account with OdAccount model
            foreach ($bankAccounts as $bank) {
                $accNo = trim((string) ($bank['bank_account_no'] ?? ''));
                if (empty($accNo)) {
                    continue;
                }

                $odLimit = isset($bank['od_limit']) && is_numeric($bank['od_limit'])
                    ? max(0, (float) $bank['od_limit'])
                    : 0.0;
                $interestRate = isset($bank['interest_rate']) && is_numeric($bank['interest_rate'])
                    ? max(0, min(100, (float) $bank['interest_rate']))
                    : 0.0;

                $existingOd = \App\Domains\Banking\Models\OdAccount::where('company_id', $company->id)
                    ->where('account_number', $accNo)
                    ->first();

                if ($existingOd || $odLimit > 0 || $interestRate > 0) {
                    \App\Domains\Banking\Models\OdAccount::updateOrCreate(
                        [
                            'company_id' => $company->id,
                            'account_number' => $accNo,
                        ],
                        [
                            'bank_name' => $bank['bank_name'] ?? ($existingOd->bank_name ?? 'Bank Account'),
                            'ifsc_code' => $bank['bank_ifsc'] ?? ($existingOd->ifsc_code ?? null),
                            'od_limit' => $odLimit,
                            'interest_rate' => $interestRate,
                            'interest_calculation_method' => $existingOd->interest_calculation_method ?? 'daily_simple',
                            'effective_from' => $existingOd->effective_from ?? now()->startOfMonth()->toDateString(),
                            'status' => 'active',
                            'updated_by' => $user?->id,
                        ]
                    );
                }
            }
        });

        return $this->flashSuccess('Company profile updated successfully.', 'organization.company-profile');
    }

    public function logo(Request $request): \Symfony\Component\HttpFoundation\Response
    {
        $user = $request->user();
        $company = Company::find($user?->company_id) ?? Company::defaultCompany() ?? Company::first();

        $cleanPath = $company?->getCleanLogoPath();

        if (! $company || ! $cleanPath || ! Storage::disk('public')->exists($cleanPath)) {
            abort(404);
        }

        $extension = strtolower(pathinfo($cleanPath, PATHINFO_EXTENSION));
        $headers = [
            'Cache-Control' => 'public, max-age=86400, must-revalidate',
        ];
        if ($extension === 'svg') {
            $headers['Content-Type'] = 'image/svg+xml';
        }

        return Storage::disk('public')->response($cleanPath, null, $headers);
    }
}