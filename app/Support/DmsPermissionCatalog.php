<?php

namespace App\Support;

/**
 * Canonical DMS Spatie permission modules for Users & Roles and RolePermissionSeeder.
 * Keep existing permission name strings stable; only add new modules/actions.
 */
class DmsPermissionCatalog
{
    public const ADMIN_ACCESS = 'admin.access';

    /**
     * Modules that receive view/create/edit/manage (and delete where listed in deletes()).
     *
     * @return list<string>
     */
    public static function modules(): array
    {
        return [
            'dashboard',
            'organization',
            'masters',
            'products',
            'customers',
            'price-master',
            'designations',
            'orders',
            'quotations',
            'inventory',
            'stock',
            'purchases',
            'purchase-orders',
            'receipt-notes',
            'debit-notes',
            'supplier-payments',
            'sales',
            'invoices',
            'delivery-challans',
            'payments',
            'cheques',
            'credit-notes',
            'communications',
            'logistics',
            'delivery',
            'settlement',
            'deals',
            'targets',
            'sales_targets',
            'schemes',
            'interest',
            'od',
            'hrms',
            'crm',
            'service-support',
            'phone_directory',
            'document_vault',
            'visitor_register',
            'warranty_status',
            'tally',
            'reports',
            'guide',
            'ess',
        ];
    }

    /**
     * Modules that also need a .delete permission (used in route middleware / policies).
     *
     * @return list<string>
     */
    public static function deleteModules(): array
    {
        return [
            'organization',
            'masters',
            'products',
            'customers',
            'price-master',
            'designations',
            'orders',
            'quotations',
            'inventory',
            'stock',
            'purchases',
            'purchase-orders',
            'receipt-notes',
            'debit-notes',
            'supplier-payments',
            'sales',
            'invoices',
            'delivery-challans',
            'payments',
            'cheques',
            'credit-notes',
            'logistics',
            'delivery',
            'settlement',
            'deals',
            'targets',
            'sales_targets',
            'schemes',
            'od',
            'hrms',
            'crm',
            'service-support',
            'phone_directory',
            'document_vault',
            'visitor_register',
            'warranty_status',
            'ess',
        ];
    }

    /**
     * Modules that support Approve in the UI matrix / catalog.
     *
     * @return list<string>
     */
    public static function approveModules(): array
    {
        return [
            'orders',
            'purchases',
            'purchase-orders',
            'debit-notes',
            'sales',
            'invoices',
            'payments',
            'settlement',
            'hrms',
            'crm',
            'service-support',
            'ess',
        ];
    }

    /**
     * Modules that support Export in the UI matrix / catalog.
     *
     * @return list<string>
     */
    public static function exportModules(): array
    {
        return [
            'masters',
            'products',
            'customers',
            'orders',
            'quotations',
            'inventory',
            'stock',
            'purchases',
            'purchase-orders',
            'receipt-notes',
            'debit-notes',
            'sales',
            'invoices',
            'delivery-challans',
            'payments',
            'cheques',
            'credit-notes',
            'logistics',
            'delivery',
            'targets',
            'sales_targets',
            'hrms',
            'crm',
            'phone_directory',
            'visitor_register',
            'reports',
            'ess',
        ];
    }

    /**
     * Modules that support Print in the UI matrix / catalog.
     *
     * @return list<string>
     */
    public static function printModules(): array
    {
        return [
            'orders',
            'quotations',
            'purchases',
            'purchase-orders',
            'receipt-notes',
            'debit-notes',
            'sales',
            'invoices',
            'delivery-challans',
            'payments',
            'cheques',
            'credit-notes',
            'logistics',
            'delivery',
            'reports',
            'ess',
        ];
    }

    /**
     * Extra named permissions that are not module.action.
     *
     * @return list<string>
     */
    public static function extras(): array
    {
        return [
            self::ADMIN_ACCESS,
            'orders.approve',
            'orders.book',
            'orders.convert',
            'orders.override-credit',
            'orders.back-order',
            'orders.delete',
            'orders.export',
            'orders.print',
            'payments.reconcile',
            'payments.export',
            'payments.print',
            'payments.approve',
            'settlement.entry',
            'settlement.approve',
            'create orders',
            'manage settlements',
            'quotations.view-profit',
            'quotations.export',
            'quotations.print',
            'cheques.unfreeze',
            'cheques.export',
            'cheques.print',
            'accounting.view',
            'phone_directory.archive',
            'phone_directory.import',
            'phone_directory.export',
            'phone_directory.manage_departments',
            'document_vault.upload',
            'document_vault.download',
            'visitor_register.export',
            'warranty_status.search',
            'receipt-notes.confirm',
            'receipt-notes.cancel',
            'receipt-notes.return',
            'receipt-notes.export',
            'receipt-notes.print',
            'debit-notes.approve',
            'debit-notes.post',
            'debit-notes.cancel',
            'debit-notes.export',
            'debit-notes.print',
            'supplier-payments.cancel',
            'supplier-payments.export',
            'delivery-challans.dispatch',
            'delivery-challans.deliver',
            'delivery-challans.cancel',
            'delivery-challans.export',
            'delivery-challans.print',
            'products.view-hidden',
            'products.hide',
            'products.unhide',
            'products.export',
            'customers.export',
            'masters.export',
            'inventory.export',
            'stock.export',
            'purchases.approve',
            'purchases.export',
            'purchases.print',
            'purchase-orders.approve',
            'purchase-orders.export',
            'purchase-orders.print',
            'sales.approve',
            'sales.export',
            'sales.print',
            'invoices.approve',
            'invoices.export',
            'invoices.print',
            'credit-notes.export',
            'credit-notes.print',
            'logistics.export',
            'logistics.print',
            'delivery.export',
            'delivery.print',
            'targets.export',
            'sales_targets.export',
            'hrms.approve',
            'hrms.export',
            'crm.approve',
            'crm.export',
            'reports.export',
            'reports.print',
            'designations.activate',
            'designations.deactivate',
            'group_dashboard.view',
            'group_dashboard.combined.view',
            'group_dashboard.profit_loss.view',
            'group_dashboard.inter_company.view',
            'group_dashboard.export',
            'service-support.assign',
            'service-support.close',
            'service-support.approve-charges',
            'service-support.oem',
            'service-support.approve',
            'ess.approve',
            'ess.export',
            'ess.print',
        ];
    }

    /**
     * Edit Perms modal rows: label => permission module key.
     *
     * @return array<string, string>
     */
    public static function uiModules(): array
    {
        return [
            'Dashboard' => 'dashboard',
            'Organization' => 'organization',
            'Masters' => 'masters',
            'Products' => 'products',
            'Customers' => 'customers',
            'Price Master' => 'price-master',
            'Designations' => 'designations',
            'Orders' => 'orders',
            'Quotations' => 'quotations',
            'Inventory' => 'inventory',
            'Stock' => 'stock',
            'Purchases' => 'purchases',
            'Purchase Orders' => 'purchase-orders',
            'Receipt Notes' => 'receipt-notes',
            'Debit Notes' => 'debit-notes',
            'Supplier Payments' => 'supplier-payments',
            'Sales' => 'sales',
            'Invoices' => 'invoices',
            'Delivery Challans' => 'delivery-challans',
            'Payments' => 'payments',
            'Cheques' => 'cheques',
            'Credit Notes' => 'credit-notes',
            'Communications' => 'communications',
            'Logistics' => 'logistics',
            'Delivery' => 'delivery',
            'Settlement' => 'settlement',
            'Deals' => 'deals',
            'Targets' => 'targets',
            'Sales Targets' => 'sales_targets',
            'Schemes' => 'schemes',
            'Interest' => 'interest',
            'OD Banking' => 'od',
            'HRMS' => 'hrms',
            'CRM' => 'crm',
            'Service & Support' => 'service-support',
            'Phone Directory' => 'phone_directory',
            'Document Vault' => 'document_vault',
            'Visitor Register' => 'visitor_register',
            'Warranty Status' => 'warranty_status',
            'Accounting / Tally' => 'tally',
            'Reports' => 'reports',
            'Guide' => 'guide',
            'ESS Portal' => 'ess',
        ];
    }

    /**
     * Actions assignable from the Users Edit Perms modal.
     *
     * @return list<string>
     */
    public static function uiActions(): array
    {
        return ['view', 'create', 'edit', 'delete', 'approve', 'export', 'print'];
    }

    /**
     * Whether a module exposes a given UI action column.
     */
    public static function moduleSupportsAction(string $module, string $action): bool
    {
        return match ($action) {
            'view', 'create', 'edit' => in_array($module, self::modules(), true),
            'delete' => in_array($module, self::deleteModules(), true),
            'approve' => in_array($module, self::approveModules(), true),
            'export' => in_array($module, self::exportModules(), true),
            'print' => in_array($module, self::printModules(), true),
            default => false,
        };
    }

    /**
     * UI matrix cells for one module (action => permission name|null when unsupported).
     *
     * @return array<string, string|null>
     */
    public static function uiMatrixFor(string $module): array
    {
        $cells = [];
        foreach (self::uiActions() as $action) {
            $cells[$action] = self::moduleSupportsAction($module, $action)
                ? "{$module}.{$action}"
                : null;
        }

        return $cells;
    }

    /**
     * Permission names shown as checkboxes in the Users matrix (excludes admin.access).
     *
     * @return list<string>
     */
    public static function uiPermissionKeys(): array
    {
        $keys = [];
        foreach (self::uiModules() as $module) {
            foreach (self::uiActions() as $action) {
                if (self::moduleSupportsAction($module, $action)) {
                    $keys[] = "{$module}.{$action}";
                }
            }
        }

        return array_values(array_unique($keys));
    }

    /**
     * All Spatie permission names for DMS modules (before Books catalog merge).
     *
     * @return list<string>
     */
    public static function names(): array
    {
        $permissions = [];

        foreach (self::modules() as $module) {
            foreach (['view', 'create', 'edit', 'manage'] as $action) {
                $permissions[] = "{$module}.{$action}";
            }
        }

        foreach (self::deleteModules() as $module) {
            $permissions[] = "{$module}.delete";
        }

        foreach (self::approveModules() as $module) {
            $permissions[] = "{$module}.approve";
        }

        foreach (self::exportModules() as $module) {
            $permissions[] = "{$module}.export";
        }

        foreach (self::printModules() as $module) {
            $permissions[] = "{$module}.print";
        }

        return array_values(array_unique(array_merge($permissions, self::extras())));
    }

    /**
     * When a UI module action is granted, also grant related module actions used by middleware.
     *
     * @return list<string>
     */
    public static function linkedPermissions(string $module, string $action): array
    {
        $linked = [];

        if (in_array($module, ['products', 'customers', 'price-master', 'designations'], true)) {
            $linked[] = "masters.{$action}";
        }

        if (in_array($module, ['stock', 'purchases'], true)) {
            $linked[] = "inventory.{$action}";
        }

        if ($module === 'purchase-orders') {
            $linked[] = "purchases.{$action}";
        }

        if (in_array($module, ['invoices', 'quotations'], true)) {
            $linked[] = "sales.{$action}";
        }

        if (in_array($module, ['cheques', 'credit-notes'], true)) {
            $linked[] = "payments.{$action}";
        }

        if ($module === 'sales_targets') {
            $linked[] = "targets.{$action}";
        }

        if ($module === 'tally' && $action === 'view') {
            $linked[] = 'accounting.view';
        }

        return $linked;
    }

    /**
     * Route-name prefixes → permission module key for action middleware.
     *
     * @return array<string, string>
     */
    public static function routeModuleMap(): array
    {
        return [
            'dashboard' => 'dashboard',
            'group-dashboard' => 'dashboard',
            'organization' => 'organization',
            'masters' => 'masters',
            'orders' => 'orders',
            'quotations' => 'quotations',
            'inventory' => 'inventory',
            'purchasing' => 'purchases',
            'invoices' => 'invoices',
            'delivery-challans' => 'delivery-challans',
            'sales' => 'sales',
            'payments' => 'payments',
            'cheques' => 'cheques',
            'credit-notes' => 'credit-notes',
            'communications' => 'communications',
            'logistics' => 'logistics',
            'delivery' => 'delivery',
            'settlement' => 'settlement',
            'deals' => 'deals',
            'targets' => 'targets',
            'sales-targets' => 'sales_targets',
            'schemes' => 'schemes',
            'interest' => 'interest',
            'od' => 'od',
            'hrms' => 'hrms',
            'crm' => 'crm',
            'service' => 'service-support',
            'phone-directory' => 'phone_directory',
            'reports' => 'reports',
            'guide' => 'guide',
            'region-policies' => 'sales',
        ];
    }
}
