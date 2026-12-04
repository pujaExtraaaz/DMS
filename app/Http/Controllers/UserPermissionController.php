<?php

namespace App\Http\Controllers;

use App\Models\User;
use App\Support\DmsAccess;
use App\Support\DmsPermissionCatalog;
use Illuminate\Http\Request;
use Spatie\Permission\Models\Permission;

class UserPermissionController extends Controller
{
    public function update(Request $request, User $user)
    {
        abort_unless($request->user()?->hasAnyRole(['super-admin', 'client-admin']) || DmsAccess::hasAdminAccess($request->user()), 403);
        if (! $request->user()->hasRole('super-admin') && $user->hasRole('super-admin')) {
            abort(403, 'Only a super admin can change another super admin.');
        }
        if (
            ! $request->user()->hasRole('super-admin')
            && $user->hasRole('client-admin')
            && ! $user->is($request->user())
        ) {
            abort(403, 'Only a Super Admin can change a Client Admin.');
        }

        $actorIsSuperAdmin = (bool) $request->user()->hasRole('super-admin');
        $targetHasAdmin = DmsAccess::hasAdminAccess($user);
        $adminAccessProvided = $this->adminAccessProvided($request);
        $wantsAdminAccess = $adminAccessProvided ? $this->wantsAdminAccess($request) : $targetHasAdmin;

        // Only Super Admin may grant or revoke Admin Access; others keep existing state.
        $adminAccess = null;
        if ($actorIsSuperAdmin) {
            $adminAccess = $adminAccessProvided ? $wantsAdminAccess : null;
        } elseif ($adminAccessProvided && $wantsAdminAccess !== $targetHasAdmin) {
            abort(
                403,
                $wantsAdminAccess
                    ? 'Only a Super Admin can grant Admin Access.'
                    : 'Only a Super Admin can revoke Admin Access.'
            );
        }

        $synced = self::apply(
            $user,
            $request->input('permissions', []),
            $adminAccess,
            $actorIsSuperAdmin
        );

        return response()->json([
            'success' => true,
            'message' => 'Permissions updated successfully.',
            'permissions' => $synced,
            'admin_access' => DmsAccess::hasAdminAccess($user),
        ]);
    }

    /**
     * @param  array<int, mixed>  $rawPermissions
     * @return list<string>
     */
    public static function apply(
        User $user,
        array $rawPermissions,
        ?bool $adminAccess = null,
        bool $actorIsSuperAdmin = false
    ): array {
        $permissions = array_values(array_filter($rawPermissions, 'is_string'));

        // Strip admin.access from the raw list — handled separately.
        $permissions = array_values(array_filter(
            $permissions,
            fn (string $p) => $p !== DmsPermissionCatalog::ADMIN_ACCESS
        ));

        $modules = array_values(DmsPermissionCatalog::uiModules());
        $actions = array_merge(DmsPermissionCatalog::uiActions(), ['manage']);

        $allowed = DmsPermissionCatalog::uiPermissionKeys();
        foreach ($modules as $mod) {
            $allowed[] = "{$mod}.manage";
        }

        foreach (DmsPermissionCatalog::extras() as $extra) {
            if ($extra === DmsPermissionCatalog::ADMIN_ACCESS) {
                continue;
            }
            $allowed[] = $extra;
        }

        $allowed = array_values(array_unique($allowed));
        $validPermissions = array_values(array_intersect($permissions, $allowed));

        $extraPermissions = [];
        foreach ($validPermissions as $perm) {
            $parts = explode('.', $perm);
            if (count($parts) !== 2) {
                continue;
            }

            [$mod, $act] = $parts;
            foreach (DmsPermissionCatalog::linkedPermissions($mod, $act) as $linked) {
                $extraPermissions[] = $linked;
            }
        }

        $allToSync = array_values(array_unique(array_merge($validPermissions, $extraPermissions)));

        foreach ($allToSync as $permName) {
            Permission::firstOrCreate([
                'name' => $permName,
                'guard_name' => 'web',
            ]);
        }

        // Keep any direct extras/manage grants that are not part of the
        // Edit Perms checkboxes so saving the modal does not strip them.
        $uiKeys = DmsPermissionCatalog::uiPermissionKeys();
        $preserve = $user->getDirectPermissions()
            ->pluck('name')
            ->filter(function (string $name) use ($modules, $uiKeys) {
                if ($name === DmsPermissionCatalog::ADMIN_ACCESS) {
                    return false;
                }

                if (in_array($name, $uiKeys, true)) {
                    return false;
                }

                if (in_array($name, DmsPermissionCatalog::extras(), true)) {
                    return true;
                }

                $parts = explode('.', $name);
                if (count($parts) !== 2) {
                    return true;
                }

                [$mod, $act] = $parts;
                if (! in_array($mod, $modules, true)) {
                    return true;
                }

                return $act === 'manage';
            })
            ->all();

        $allToSync = array_values(array_unique(array_merge($allToSync, $preserve)));

        if ($adminAccess === true && $actorIsSuperAdmin) {
            Permission::firstOrCreate([
                'name' => DmsPermissionCatalog::ADMIN_ACCESS,
                'guard_name' => 'web',
            ]);
            $allToSync[] = DmsPermissionCatalog::ADMIN_ACCESS;
            $allToSync = array_values(array_unique($allToSync));
        } elseif ($adminAccess === false && $actorIsSuperAdmin) {
            // Explicitly omit admin.access (already stripped).
        } elseif ($user->hasDirectPermission(DmsPermissionCatalog::ADMIN_ACCESS)) {
            // Preserve existing Admin Access when actor cannot change it / not provided.
            $allToSync[] = DmsPermissionCatalog::ADMIN_ACCESS;
            $allToSync = array_values(array_unique($allToSync));
        }

        // Super-admin role always implies Admin Access; never store a conflicting deny.
        if ($user->hasRole('super-admin')) {
            Permission::firstOrCreate([
                'name' => DmsPermissionCatalog::ADMIN_ACCESS,
                'guard_name' => 'web',
            ]);
            $allToSync[] = DmsPermissionCatalog::ADMIN_ACCESS;
            $allToSync = array_values(array_unique($allToSync));
        }

        $user->syncPermissions($allToSync);

        return $user->getAllPermissions()->pluck('name')->values()->all();
    }

    private function adminAccessProvided(Request $request): bool
    {
        if ($request->has('admin_access')) {
            return true;
        }

        $permissions = $request->input('permissions', []);

        return is_array($permissions)
            && in_array(DmsPermissionCatalog::ADMIN_ACCESS, $permissions, true);
    }

    private function wantsAdminAccess(Request $request): bool
    {
        if ($request->has('admin_access')) {
            return filter_var($request->input('admin_access'), FILTER_VALIDATE_BOOLEAN);
        }

        $permissions = $request->input('permissions', []);
        if (! is_array($permissions)) {
            return false;
        }

        return in_array(DmsPermissionCatalog::ADMIN_ACCESS, $permissions, true);
    }
}
