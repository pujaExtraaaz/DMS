<?php

namespace App\Support;

use App\Models\User;
use Illuminate\Support\Facades\Auth;

/**
 * Deny-by-default DMS access helpers. Admin Access overrides module checks.
 */
class DmsAccess
{
    public static function user(?User $user = null): ?User
    {
        $user ??= Auth::user();

        return $user instanceof User ? $user : null;
    }

    /** @var array<int, bool> */
    private static array $adminAccessMemo = [];

    /**
     * Super Admin role OR direct admin.access permission (Admin Access toggle).
     * Direct-only so Super Admins can grant/revoke without role-permission bleed.
     * Uses Spatie direct checks — never Gate::can — to avoid recursion.
     */
    public static function hasAdminAccess(?User $user = null): bool
    {
        $user = self::user($user);
        if (! $user) {
            return false;
        }

        $id = (int) $user->getKey();
        if (array_key_exists($id, self::$adminAccessMemo)) {
            return self::$adminAccessMemo[$id];
        }

        // Existing hierarchy: Super Admin and Client Admin are full-access roles.
        if ($user->hasAnyRole(['super-admin', 'client-admin'])) {
            return self::$adminAccessMemo[$id] = true;
        }

        try {
            // Explicit Admin Access toggle (direct permission) for other roles.
            return self::$adminAccessMemo[$id] = $user->hasDirectPermission(DmsPermissionCatalog::ADMIN_ACCESS);
        } catch (\Throwable) {
            return self::$adminAccessMemo[$id] = false;
        }
    }

    public static function clearMemo(?User $user = null): void
    {
        if (! $user) {
            self::$adminAccessMemo = [];

            return;
        }

        unset(self::$adminAccessMemo[(int) $user->getKey()]);
    }

    /**
     * Strict permission check. Deny unless Admin Access or an explicit permission.
     *
     * @param  string|list<string>  $abilities
     */
    public static function allows(string|array $abilities, ?User $user = null): bool
    {
        $user = self::user($user);
        if (! $user) {
            return false;
        }

        if (self::hasAdminAccess($user)) {
            return true;
        }

        $abilities = array_values(array_filter((array) $abilities, fn ($a) => is_string($a) && $a !== ''));
        if ($abilities === []) {
            return false;
        }

        foreach ($abilities as $ability) {
            try {
                if ($user->hasPermissionTo($ability, 'web')) {
                    return true;
                }
            } catch (\Throwable) {
                // Permission may not exist yet — treat as denied.
            }
        }

        return false;
    }

    public static function authorize(string|array $abilities, ?User $user = null): void
    {
        if (! self::allows($abilities, $user)) {
            abort(403, 'You do not have permission to perform this action.');
        }
    }

    /**
     * Resolve CRUD / approve / export / print action from the current request.
     */
    public static function resolveAction(?string $routeName = null, ?string $method = null): string
    {
        $routeName = strtolower((string) $routeName);
        $method = strtoupper((string) ($method ?: 'GET'));
        $leaf = strtolower((string) last(explode('.', $routeName)));

        if (str_contains($routeName, 'approve') || $leaf === 'approve') {
            return 'approve';
        }
        if (str_contains($routeName, 'export') || $leaf === 'export' || str_contains($routeName, 'download')) {
            return 'export';
        }
        if (
            str_contains($routeName, 'print')
            || str_contains($routeName, 'pdf')
            || str_contains($routeName, 'preview')
            || $leaf === 'print'
        ) {
            return 'print';
        }

        if (in_array($leaf, ['destroy', 'delete'], true) || $method === 'DELETE') {
            return 'delete';
        }

        if (in_array($method, ['PUT', 'PATCH'], true)
            || in_array($leaf, ['edit', 'update', 'patch', 'toggle', 'activation', 'archive', 'restore', 'cancel', 'send', 'accept'], true)) {
            return 'edit';
        }

        if (in_array($leaf, ['create', 'store', 'clone', 'duplicate', 'import', 'bulk-store', 'save', 'quick-add', 'quick-store'], true)) {
            return 'create';
        }

        // Mutating POSTs default to edit (not view) so view-only users cannot bypass.
        if ($method === 'POST') {
            return 'edit';
        }

        return 'view';
    }

    /**
     * Infer permission module from a route name using the catalog map.
     */
    public static function resolveModule(?string $routeName): ?string
    {
        $routeName = (string) $routeName;
        if ($routeName === '') {
            return null;
        }

        // Nested masters resources use their own module keys.
        $nested = [
            'masters.products' => 'products',
            'masters.customers' => 'customers',
            'masters.price-master' => 'price-master',
            'masters.designations' => 'designations',
            'purchasing.orders' => 'purchase-orders',
            'purchasing.purchase-orders' => 'purchase-orders',
            'purchasing.invoices' => 'purchases',
            'purchasing.receipt-notes' => 'receipt-notes',
            'purchasing.debit-notes' => 'debit-notes',
            'purchasing.supplier-payments' => 'supplier-payments',
            'inventory.stock-register' => 'stock',
            'inventory.stock' => 'stock',
            'sales-targets' => 'sales_targets',
        ];

        foreach ($nested as $prefix => $module) {
            if ($routeName === $prefix || str_starts_with($routeName, $prefix.'.')) {
                return $module;
            }
        }

        $map = DmsPermissionCatalog::routeModuleMap();

        // Prefer longest prefix match on dotted route names.
        $best = null;
        $bestLen = -1;
        foreach ($map as $prefix => $module) {
            if ($routeName === $prefix || str_starts_with($routeName, $prefix.'.')) {
                $len = strlen($prefix);
                if ($len > $bestLen) {
                    $best = $module;
                    $bestLen = $len;
                }
            }
        }

        if ($best !== null) {
            return $best;
        }

        $first = explode('.', $routeName)[0] ?? '';

        return $map[$first] ?? null;
    }

    /**
     * Abilities that satisfy a module action (explicit action, manage, or legacy aliases).
     *
     * @return list<string>
     */
    public static function abilitiesFor(string $module, string $action): array
    {
        $abilities = ["{$module}.{$action}", "{$module}.manage"];

        if ($action === 'delete') {
            $abilities[] = "{$module}.edit";
        }

        if ($module === 'orders' && $action === 'create') {
            $abilities[] = 'orders.book';
            $abilities[] = 'create orders';
        }

        if ($action === 'approve' && $module === 'orders') {
            $abilities[] = 'orders.approve';
        }

        if ($action === 'export' && $module === 'phone_directory') {
            $abilities[] = 'phone_directory.export';
        }

        if ($action === 'export' && $module === 'dashboard') {
            $abilities[] = 'group_dashboard.export';
        }

        if ($action === 'view' && $module === 'dashboard') {
            $abilities[] = 'group_dashboard.view';
            $abilities[] = 'group_dashboard.combined.view';
        }

        return array_values(array_unique($abilities));
    }
}
