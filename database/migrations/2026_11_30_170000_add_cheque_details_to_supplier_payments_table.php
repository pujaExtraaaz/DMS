<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('supplier_payments', function (Blueprint $table) {
            if (! Schema::hasColumn('supplier_payments', 'cheque_number')) {
                $table->string('cheque_number', 50)->nullable()->after('bank_name');
            }
            if (! Schema::hasColumn('supplier_payments', 'cheque_date')) {
                $table->date('cheque_date')->nullable()->after('cheque_number');
            }
        });
    }

    public function down(): void
    {
        Schema::table('supplier_payments', function (Blueprint $table) {
            if (Schema::hasColumn('supplier_payments', 'cheque_number')) {
                $table->dropColumn('cheque_number');
            }
            if (Schema::hasColumn('supplier_payments', 'cheque_date')) {
                $table->dropColumn('cheque_date');
            }
        });
    }
};
