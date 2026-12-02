<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('receipt_notes')) {
            Schema::table('receipt_notes', function (Blueprint $table) {
                if (! Schema::hasColumn('receipt_notes', 'receipt_type')) {
                    $table->string('receipt_type', 40)->default('purchase')->after('status');
                }
                if (! Schema::hasColumn('receipt_notes', 'party_type')) {
                    $table->string('party_type', 40)->default('supplier')->after('receipt_type');
                }
                if (! Schema::hasColumn('receipt_notes', 'purpose')) {
                    $table->text('purpose')->nullable()->after('party_type');
                }
                if (! Schema::hasColumn('receipt_notes', 'customer_id')) {
                    $table->foreignId('customer_id')->nullable()->after('supplier_id')->constrained('customers')->nullOnDelete();
                }
                if (! Schema::hasColumn('receipt_notes', 'reference_delivery_challan_id')) {
                    $table->foreignId('reference_delivery_challan_id')->nullable()->after('purchase_order_id')->constrained('delivery_challans')->nullOnDelete();
                }
                if (! Schema::hasColumn('receipt_notes', 'contact_person')) {
                    $table->string('contact_person', 150)->nullable()->after('received_by');
                }
                if (! Schema::hasColumn('receipt_notes', 'contact_mobile')) {
                    $table->string('contact_mobile', 40)->nullable()->after('contact_person');
                }
                if (! Schema::hasColumn('receipt_notes', 'party_address')) {
                    $table->text('party_address')->nullable()->after('contact_mobile');
                }
            });

            // Allow customer-return RNs without supplier
            if (DB::getDriverName() === 'mysql') {
                try {
                    DB::statement('ALTER TABLE receipt_notes MODIFY supplier_id BIGINT UNSIGNED NULL');
                } catch (\Throwable) {
                    // ignore if already nullable / different driver dialect
                }
            } else {
                Schema::table('receipt_notes', function (Blueprint $table) {
                    $table->foreignId('supplier_id')->nullable()->change();
                });
            }
        }

        if (Schema::hasTable('receipt_note_items')) {
            Schema::table('receipt_note_items', function (Blueprint $table) {
                if (! Schema::hasColumn('receipt_note_items', 'condition')) {
                    $table->string('condition', 40)->default('good')->after('remarks');
                }
                if (! Schema::hasColumn('receipt_note_items', 'line_remarks')) {
                    $table->string('line_remarks', 255)->nullable()->after('condition');
                }
                if (! Schema::hasColumn('receipt_note_items', 'serial_numbers')) {
                    $table->json('serial_numbers')->nullable()->after('line_remarks');
                }
                if (! Schema::hasColumn('receipt_note_items', 'delivery_challan_item_id')) {
                    $table->foreignId('delivery_challan_item_id')->nullable()->after('purchase_order_item_id')->constrained('delivery_challan_items')->nullOnDelete();
                }
            });
        }

        if (Schema::hasTable('delivery_challans')) {
            Schema::table('delivery_challans', function (Blueprint $table) {
                if (! Schema::hasColumn('delivery_challans', 'challan_type')) {
                    $table->string('challan_type', 40)->default('other')->after('status');
                }
                if (! Schema::hasColumn('delivery_challans', 'party_type')) {
                    $table->string('party_type', 40)->default('customer')->after('challan_type');
                }
                if (! Schema::hasColumn('delivery_challans', 'purpose')) {
                    $table->text('purpose')->nullable()->after('party_type');
                }
                if (! Schema::hasColumn('delivery_challans', 'expected_return_date')) {
                    $table->date('expected_return_date')->nullable()->after('purpose');
                }
                if (! Schema::hasColumn('delivery_challans', 'reference_receipt_note_id')) {
                    $table->foreignId('reference_receipt_note_id')->nullable()->after('invoice_id')->constrained('receipt_notes')->nullOnDelete();
                }
                if (! Schema::hasColumn('delivery_challans', 'reference_ticket')) {
                    $table->string('reference_ticket', 100)->nullable()->after('reference_receipt_note_id');
                }
                if (! Schema::hasColumn('delivery_challans', 'supplier_id')) {
                    $table->foreignId('supplier_id')->nullable()->after('customer_id')->constrained('customers')->nullOnDelete();
                }
                if (! Schema::hasColumn('delivery_challans', 'issued_by')) {
                    $table->string('issued_by', 150)->nullable()->after('notes');
                }
                if (! Schema::hasColumn('delivery_challans', 'acknowledged_by')) {
                    $table->string('acknowledged_by', 150)->nullable()->after('issued_by');
                }
                if (! Schema::hasColumn('delivery_challans', 'contact_person')) {
                    $table->string('contact_person', 150)->nullable()->after('acknowledged_by');
                }
                if (! Schema::hasColumn('delivery_challans', 'contact_mobile')) {
                    $table->string('contact_mobile', 40)->nullable()->after('contact_person');
                }
            });

            // Expand status enum to include return states
            if (DB::getDriverName() === 'mysql') {
                DB::statement("ALTER TABLE delivery_challans MODIFY COLUMN status ENUM(
                    'draft','dispatched','delivered','partially_returned','returned','cancelled'
                ) NOT NULL DEFAULT 'draft'");
            }

            // Allow distributor-return DCs without customer
            if (DB::getDriverName() === 'mysql') {
                try {
                    DB::statement('ALTER TABLE delivery_challans MODIFY customer_id BIGINT UNSIGNED NULL');
                } catch (\Throwable) {
                }
            }
        }

        if (Schema::hasTable('delivery_challan_items')) {
            Schema::table('delivery_challan_items', function (Blueprint $table) {
                if (! Schema::hasColumn('delivery_challan_items', 'serial_numbers')) {
                    $table->json('serial_numbers')->nullable()->after('description');
                }
                if (! Schema::hasColumn('delivery_challan_items', 'condition')) {
                    $table->string('condition', 40)->default('good')->after('serial_numbers');
                }
                if (! Schema::hasColumn('delivery_challan_items', 'line_remarks')) {
                    $table->string('line_remarks', 255)->nullable()->after('condition');
                }
                if (! Schema::hasColumn('delivery_challan_items', 'qty_returned')) {
                    $table->decimal('qty_returned', 12, 4)->default(0)->after('quantity');
                }
                if (! Schema::hasColumn('delivery_challan_items', 'sku')) {
                    $table->string('sku', 80)->nullable()->after('product_id');
                }
                if (! Schema::hasColumn('delivery_challan_items', 'receipt_note_item_id')) {
                    $table->foreignId('receipt_note_item_id')->nullable()->after('sku')->constrained('receipt_note_items')->nullOnDelete();
                }
            });
        }

        if (DB::getDriverName() === 'mysql' && Schema::hasTable('stock_movements')) {
            DB::statement("ALTER TABLE stock_movements MODIFY COLUMN type ENUM(
                'purchase','sale','adjustment','return','delivery_short',
                'transfer_in','transfer_out','opening','inward','reclassification',
                'purchase_invoice','consumption','manufacture','scrap',
                'receipt_note','receipt_note_return','purchase_return',
                'delivery_challan','delivery_challan_return'
            ) NOT NULL");
        }
    }

    public function down(): void
    {
        if (DB::getDriverName() === 'mysql' && Schema::hasTable('stock_movements')) {
            DB::statement("ALTER TABLE stock_movements MODIFY COLUMN type ENUM(
                'purchase','sale','adjustment','return','delivery_short',
                'transfer_in','transfer_out','opening','inward','reclassification',
                'purchase_invoice','consumption','manufacture','scrap',
                'receipt_note','receipt_note_return','purchase_return'
            ) NOT NULL");
        }

        if (Schema::hasTable('delivery_challan_items')) {
            Schema::table('delivery_challan_items', function (Blueprint $table) {
                foreach (['receipt_note_item_id', 'sku', 'qty_returned', 'line_remarks', 'condition', 'serial_numbers'] as $col) {
                    if (Schema::hasColumn('delivery_challan_items', $col)) {
                        if (in_array($col, ['receipt_note_item_id'], true)) {
                            $table->dropConstrainedForeignId($col);
                        } else {
                            $table->dropColumn($col);
                        }
                    }
                }
            });
        }

        if (Schema::hasTable('delivery_challans')) {
            if (DB::getDriverName() === 'mysql') {
                DB::statement("ALTER TABLE delivery_challans MODIFY COLUMN status ENUM(
                    'draft','dispatched','delivered','cancelled'
                ) NOT NULL DEFAULT 'draft'");
            }
            Schema::table('delivery_challans', function (Blueprint $table) {
                foreach ([
                    'contact_mobile', 'contact_person', 'acknowledged_by', 'issued_by',
                    'supplier_id', 'reference_ticket', 'reference_receipt_note_id',
                    'expected_return_date', 'purpose', 'party_type', 'challan_type',
                ] as $col) {
                    if (Schema::hasColumn('delivery_challans', $col)) {
                        if (in_array($col, ['supplier_id', 'reference_receipt_note_id'], true)) {
                            $table->dropConstrainedForeignId($col);
                        } else {
                            $table->dropColumn($col);
                        }
                    }
                }
            });
        }

        if (Schema::hasTable('receipt_note_items')) {
            Schema::table('receipt_note_items', function (Blueprint $table) {
                foreach (['delivery_challan_item_id', 'serial_numbers', 'line_remarks', 'condition'] as $col) {
                    if (Schema::hasColumn('receipt_note_items', $col)) {
                        if ($col === 'delivery_challan_item_id') {
                            $table->dropConstrainedForeignId($col);
                        } else {
                            $table->dropColumn($col);
                        }
                    }
                }
            });
        }

        if (Schema::hasTable('receipt_notes')) {
            Schema::table('receipt_notes', function (Blueprint $table) {
                foreach ([
                    'party_address', 'contact_mobile', 'contact_person',
                    'reference_delivery_challan_id', 'customer_id', 'purpose', 'party_type', 'receipt_type',
                ] as $col) {
                    if (Schema::hasColumn('receipt_notes', $col)) {
                        if (in_array($col, ['reference_delivery_challan_id', 'customer_id'], true)) {
                            $table->dropConstrainedForeignId($col);
                        } else {
                            $table->dropColumn($col);
                        }
                    }
                }
            });
        }
    }
};
