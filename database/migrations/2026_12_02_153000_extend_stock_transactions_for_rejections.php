<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('acct_stock_transactions', function (Blueprint $table) {
            if (! Schema::hasColumn('acct_stock_transactions', 'party_id')) {
                $table->unsignedBigInteger('party_id')->nullable()->after('destination_godown_id');
                $table->index('party_id');
            }
            if (! Schema::hasColumn('acct_stock_transactions', 'party_name')) {
                $table->string('party_name', 255)->nullable()->after('party_id');
            }
            if (! Schema::hasColumn('acct_stock_transactions', 'original_sales_invoice_no')) {
                $table->string('original_sales_invoice_no', 80)->nullable();
            }
            if (! Schema::hasColumn('acct_stock_transactions', 'original_delivery_challan_no')) {
                $table->string('original_delivery_challan_no', 80)->nullable();
            }
            if (! Schema::hasColumn('acct_stock_transactions', 'original_purchase_invoice_no')) {
                $table->string('original_purchase_invoice_no', 80)->nullable();
            }
            if (! Schema::hasColumn('acct_stock_transactions', 'original_receipt_note_no')) {
                $table->string('original_receipt_note_no', 80)->nullable();
            }
            if (! Schema::hasColumn('acct_stock_transactions', 'original_rejection_in_no')) {
                $table->string('original_rejection_in_no', 80)->nullable();
            }
            if (! Schema::hasColumn('acct_stock_transactions', 'return_reference_no')) {
                $table->string('return_reference_no', 80)->nullable();
            }
            if (! Schema::hasColumn('acct_stock_transactions', 'rejection_reason')) {
                $table->string('rejection_reason', 255)->nullable();
            }
            if (! Schema::hasColumn('acct_stock_transactions', 'attachment_path')) {
                $table->string('attachment_path', 500)->nullable();
            }
        });

        Schema::table('acct_stock_transaction_lines', function (Blueprint $table) {
            if (! Schema::hasColumn('acct_stock_transaction_lines', 'uom_id')) {
                $table->unsignedBigInteger('uom_id')->nullable()->after('godown_id');
            }
            if (! Schema::hasColumn('acct_stock_transaction_lines', 'return_quantity')) {
                $table->decimal('return_quantity', 18, 4)->nullable()->after('quantity');
            }
            if (! Schema::hasColumn('acct_stock_transaction_lines', 'accepted_quantity')) {
                $table->decimal('accepted_quantity', 18, 4)->nullable()->after('return_quantity');
            }
            if (! Schema::hasColumn('acct_stock_transaction_lines', 'damaged_quantity')) {
                $table->decimal('damaged_quantity', 18, 4)->nullable()->after('accepted_quantity');
            }
            if (! Schema::hasColumn('acct_stock_transaction_lines', 'item_condition')) {
                $table->string('item_condition', 40)->nullable()->after('damaged_quantity');
            }
            if (! Schema::hasColumn('acct_stock_transaction_lines', 'stock_disposition')) {
                $table->string('stock_disposition', 40)->nullable()->after('item_condition');
            }
            if (! Schema::hasColumn('acct_stock_transaction_lines', 'remarks')) {
                $table->string('remarks', 500)->nullable()->after('serial_number');
            }
        });

        Schema::table('acct_stock_movements', function (Blueprint $table) {
            if (! Schema::hasColumn('acct_stock_movements', 'stock_quality')) {
                $table->string('stock_quality', 20)->default('saleable')->after('movement_type');
                $table->index(['product_id', 'godown_id', 'stock_quality'], 'acct_stock_movements_quality_idx');
            }
        });
    }

    public function down(): void
    {
        Schema::table('acct_stock_movements', function (Blueprint $table) {
            if (Schema::hasColumn('acct_stock_movements', 'stock_quality')) {
                $table->dropIndex('acct_stock_movements_quality_idx');
                $table->dropColumn('stock_quality');
            }
        });

        Schema::table('acct_stock_transaction_lines', function (Blueprint $table) {
            foreach ([
                'uom_id', 'return_quantity', 'accepted_quantity', 'damaged_quantity',
                'item_condition', 'stock_disposition', 'remarks',
            ] as $col) {
                if (Schema::hasColumn('acct_stock_transaction_lines', $col)) {
                    $table->dropColumn($col);
                }
            }
        });

        Schema::table('acct_stock_transactions', function (Blueprint $table) {
            foreach ([
                'party_id', 'party_name', 'original_sales_invoice_no', 'original_delivery_challan_no',
                'original_purchase_invoice_no', 'original_receipt_note_no', 'original_rejection_in_no',
                'return_reference_no', 'rejection_reason', 'attachment_path',
            ] as $col) {
                if (Schema::hasColumn('acct_stock_transactions', $col)) {
                    $table->dropColumn($col);
                }
            }
        });
    }
};
