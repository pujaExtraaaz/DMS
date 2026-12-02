# DMS Module Reorganization Report

Date: 2026-12-02

## Summary

Moved Accounting/Books transaction entry points into their operational DMS modules while **keeping** existing `books.tally.*` controllers, voucher posting, inventory engines, and data tables. Added Document Vault, Visitor Register, and Warranty Status end-to-end.

## Part 1 – Moves

| Section | Old module | New module | Controller / table | Routes | Permissions |
|---|---|---|---|---|---|
| Payment Request | Accounting / Books | HR · CRM | `ParityMasterController` / payment request tables | Unchanged `books.tally.payment-requests.*` | Existing tally/accounting; HR sidebar gated by `tally.*` / `hrms.*` |
| Employee Loans | Accounting / Books Payroll | HR · CRM | Books employee loans | Unchanged `books.tally.employee-loans.*` | Same |
| Receipt / Payment / Contra | Accounting vouchers | Receivables | `VoucherController` / vouchers | Unchanged `books.tally.vouchers.*?voucher_type=` | Receivables section also accepts `tally.*` / `accounting.view` |
| Stock Transfer | Books + Inventory | Inventory | DMS `inventory.transfers.*` | Unchanged | `stock.view` / `inventory.view` |
| Rejection In / Out | Books Inventory | Inventory | Books stock rejection controllers | Unchanged `books.tally.stock.rejection_*` | Inventory section accepts `tally.*` |
| Recurring Invoice | Books transactions | Sales & Orders | `RecurringInvoiceController` | Unchanged `books.tally.recurring-invoices.*` | Sales section + tally |

### Navigation / config updated

- `resources/views/partials/sidebar-sections/hr_crm.blade.php`
- `resources/views/partials/sidebar-sections/receivables.blade.php`
- `resources/views/partials/sidebar-sections/inventory.blade.php`
- `resources/views/partials/sidebar-sections/sales_orders.blade.php`
- `resources/views/partials/sidebar-sections/setup.blade.php`
- `config/books_sidebar.php` (labels + canonical links; Payment Requests under Payroll; Recurring Invoice under Sales & Receivables)
- `config/navigation.php` (domains: hrms / receivables)

### Accounting integrity

No voucher posting code was duplicated or removed. Sidebar ownership changed only. Existing vouchers, ledgers, stock movements, and recurring schedules remain on the same tables and services.

## Part 2 – Document Vault

- Migration: `2026_12_02_113000_create_document_vault_and_visitor_register_tables.php` → `document_vault_files`
- Model: `App\Domains\Organization\Models\DocumentVaultFile`
- Controller: `App\Http\Controllers\Organization\DocumentVaultController`
- Views: `resources/views/organization/document-vault/*`
- Routes: `organization.document-vault.*` (middleware includes `document_vault.*`)
- Rules: 2 MB max, 15 docs/company, lockForUpdate on upload, local disk (non-public), grid/list UI

## Part 3 – Visitor Register

- Table: `visitor_registers` (soft deletes)
- Model / controller / views under HRMS
- Routes: `hrms.visitor-register.*` (middleware includes `visitor_register.*`)
- Filter/search query string preserved on show/edit/back

## Part 4 – Warranty Status

- Controller: `App\Http\Controllers\Sales\WarrantyStatusController`
- Route: `sales.warranty-status.index`
- Uses existing invoices, products, `ProductSerial`, `WarrantyPeriod`

## Part 5 – Permissions

Catalog modules: `document_vault`, `visitor_register`, `warranty_status` (+ extras upload/download/search/export).

`RolePermissionSeeder` grants these to super-admin (full catalog), sales roles (warranty), management/finance/accounts (vault ± warranty), and inherits for custom roles from organization/hrms/sales parents.

## Tests performed

| Test | Result |
|---|---|
| DocumentVaultTest (upload / >2MB / 15 limit / delete) | PASS |
| VisitorRegisterTest (create+timeout / invalid timeout / filter persistence) | PASS |
| WarrantyStatusLookupTest (not found / under warranty) | PASS |
| CreateSalespersonFromDirectBillingInvoiceTest (soft-deleted + active email reuse) | PASS |
| Migration already applied | Nothing to migrate |
| RolePermissionSeeder | Seeded |

## Remaining notes

- Books shell still lists moved items with `(HR · CRM)` / `(Inventory)` / `(Sales)` labels so Accounting users can find them without breaking Books search.
- Live deploy: run `php artisan migrate` (if pending), `php artisan db:seed --class=RolePermissionSeeder`, clear route/view/permission cache.
