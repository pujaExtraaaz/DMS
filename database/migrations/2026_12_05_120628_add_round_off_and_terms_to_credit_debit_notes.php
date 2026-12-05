<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('credit_notes', function (Blueprint $table) {
            if (! Schema::hasColumn('credit_notes', 'round_off')) {
                $table->decimal('round_off', 14, 2)->default(0)->after('igst_amount');
            }
            if (! Schema::hasColumn('credit_notes', 'terms_and_conditions')) {
                $table->text('terms_and_conditions')->nullable()->after('notes');
            }
        });

        Schema::table('debit_notes', function (Blueprint $table) {
            if (! Schema::hasColumn('debit_notes', 'tax_type')) {
                $table->string('tax_type', 10)->default('intra')->after('status');
            }
            if (! Schema::hasColumn('debit_notes', 'cgst_amount')) {
                $table->decimal('cgst_amount', 14, 2)->default(0)->after('tax_amount');
            }
            if (! Schema::hasColumn('debit_notes', 'sgst_amount')) {
                $table->decimal('sgst_amount', 14, 2)->default(0)->after('cgst_amount');
            }
            if (! Schema::hasColumn('debit_notes', 'igst_amount')) {
                $table->decimal('igst_amount', 14, 2)->default(0)->after('sgst_amount');
            }
            if (! Schema::hasColumn('debit_notes', 'round_off')) {
                $table->decimal('round_off', 14, 2)->default(0)->after('igst_amount');
            }
            if (! Schema::hasColumn('debit_notes', 'terms_and_conditions')) {
                $table->text('terms_and_conditions')->nullable()->after('notes');
            }
        });
    }

    public function down(): void
    {
        Schema::table('credit_notes', function (Blueprint $table) {
            $cols = array_values(array_filter(
                ['round_off', 'terms_and_conditions'],
                fn ($c) => Schema::hasColumn('credit_notes', $c)
            ));
            if ($cols !== []) {
                $table->dropColumn($cols);
            }
        });

        Schema::table('debit_notes', function (Blueprint $table) {
            $cols = array_values(array_filter(
                ['tax_type', 'cgst_amount', 'sgst_amount', 'igst_amount', 'round_off', 'terms_and_conditions'],
                fn ($c) => Schema::hasColumn('debit_notes', $c)
            ));
            if ($cols !== []) {
                $table->dropColumn($cols);
            }
        });
    }
};
