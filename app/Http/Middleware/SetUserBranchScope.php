<?php

namespace App\Http\Middleware;

use App\Domains\Organization\Models\Company;
use App\Domains\Organization\Models\FinancialYear;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Symfony\Component\HttpFoundation\Response;

class SetUserBranchScope
{
    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();

        if ($user) {
            // Warm Spatie relations once so sidebar / middleware don't re-query.
            $user->loadMissing(['roles', 'permissions', 'branches']);
        }

        $branchIds = $user ? $user->allowedBranchIds() : [];

        view()->share('allowedBranchIds', $branchIds);
        $request->attributes->set('allowed_branch_ids', $branchIds);
        app()->instance('allowed_branch_ids', $branchIds);

        // Share layout data once per request (avoid sidebar + period-switcher re-queries).
        if ($user) {
            $companyId = $user->company_id ? (int) $user->company_id : null;
            $activeCompany = $companyId
                ? Cache::remember("layout.company.{$companyId}", 300, fn () => Company::query()->find($companyId))
                : null;

            $periodYears = $companyId
                ? Cache::remember("layout.fy.{$companyId}", 60, function () use ($companyId) {
                    return FinancialYear::query()
                        ->where('company_id', $companyId)
                        ->orderByDesc('starts_on')
                        ->get(['id', 'name', 'starts_on', 'ends_on', 'is_current', 'is_closed']);
                })
                : collect();

            view()->share('activeCompany', $activeCompany);
            view()->share('periodYears', $periodYears);
            view()->share('currentFy', $periodYears->firstWhere('is_current', true) ?? $periodYears->first());
        } else {
            view()->share('activeCompany', null);
            view()->share('periodYears', collect());
            view()->share('currentFy', null);
        }

        return $next($request);
    }
}
