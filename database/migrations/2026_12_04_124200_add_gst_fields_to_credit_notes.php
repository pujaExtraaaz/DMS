<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('credit_notes', function (Blueprint $table) {
            if (! Schema::hasColumn('credit_notes', 'tax_type')) {
                $table->string('tax_type', 10)->default('intra')->after('status');
            }
            if (! Schema::hasColumn('credit_notes', 'cgst_amount')) {
                $table->decimal('cgst_amount', 14, 2)->default(0)->after('tax_amount');
            }
            if (! Schema::hasColumn('credit_notes', 'sgst_amount')) {
                $table->decimal('sgst_amount', 14, 2)->default(0)->after('cgst_amount');
            }
            if (! Schema::hasColumn('credit_notes', 'igst_amount')) {
                $table->decimal('igst_amount', 14, 2)->default(0)->after('sgst_amount');
            }
        });

        Schema::table('credit_note_items', function (Blueprint $table) {
            if (! Schema::hasColumn('credit_note_items', 'hsn_code')) {
                $table->string('hsn_code', 20)->nullable()->after('uom_id');
            }
            if (! Schema::hasColumn('credit_note_items', 'taxable_amount')) {
                $table->decimal('taxable_amount', 14, 2)->default(0)->after('unit_price');
            }
            if (! Schema::hasColumn('credit_note_items', 'tax_rate')) {
                $table->decimal('tax_rate', 5, 2)->default(0)->after('taxable_amount');
            }
            if (! Schema::hasColumn('credit_note_items', 'cgst_rate')) {
                $table->decimal('cgst_rate', 5, 2)->default(0)->after('tax_rate');
            }
            if (! Schema::hasColumn('credit_note_items', 'sgst_rate')) {
                $table->decimal('sgst_rate', 5, 2)->default(0)->after('cgst_rate');
            }
            if (! Schema::hasColumn('credit_note_items', 'igst_rate')) {
                $table->decimal('igst_rate', 5, 2)->default(0)->after('sgst_rate');
            }
            if (! Schema::hasColumn('credit_note_items', 'cgst_amount')) {
                $table->decimal('cgst_amount', 12, 2)->default(0)->after('tax_amount');
            }
            if (! Schema::hasColumn('credit_note_items', 'sgst_amount')) {
                $table->decimal('sgst_amount', 12, 2)->default(0)->after('cgst_amount');
            }
            if (! Schema::hasColumn('credit_note_items', 'igst_amount')) {
                $table->decimal('igst_amount', 12, 2)->default(0)->after('sgst_amount');
            }
        });
    }

    public function down(): void
    {
        Schema::table('credit_note_items', function (Blueprint $table) {
            $cols = array_filter([
                'hsn_code', 'taxable_amount', 'tax_rate',
                'cgst_rate', 'sgst_rate', 'igst_rate',
                'cgst_amount', 'sgst_amount', 'igst_amount',
            ], fn ($c) => Schema::hasColumn('credit_note_items', $c));
            if ($cols !== []) {
                $table->dropColumn($cols);
            }
        });

        Schema::table('credit_notes', function (Blueprint $table) {
            $cols = array_filter([
                'tax_type', 'cgst_amount', 'sgst_amount', 'igst_amount',
            ], fn ($c) => Schema::hasColumn('credit_notes', $c));
            if ($cols !== []) {
                $table->dropColumn($cols);
            }
        });
    }
};
