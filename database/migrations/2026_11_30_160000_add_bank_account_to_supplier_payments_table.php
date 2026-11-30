<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('supplier_payments', function (Blueprint $table) {
            if (! Schema::hasColumn('supplier_payments', 'od_account_id')) {
                $table->foreignId('od_account_id')->nullable()->after('method')->constrained('od_accounts')->nullOnDelete();
            }
            if (! Schema::hasColumn('supplier_payments', 'bank_account_no')) {
                $table->string('bank_account_no', 64)->nullable()->after('od_account_id');
            }
            if (! Schema::hasColumn('supplier_payments', 'bank_name')) {
                $table->string('bank_name', 120)->nullable()->after('bank_account_no');
            }
        });
    }

    public function down(): void
    {
        Schema::table('supplier_payments', function (Blueprint $table) {
            if (Schema::hasColumn('supplier_payments', 'od_account_id')) {
                $table->dropConstrainedForeignId('od_account_id');
            }
            if (Schema::hasColumn('supplier_payments', 'bank_account_no')) {
                $table->dropColumn('bank_account_no');
            }
            if (Schema::hasColumn('supplier_payments', 'bank_name')) {
                $table->dropColumn('bank_name');
            }
        });
    }
};
