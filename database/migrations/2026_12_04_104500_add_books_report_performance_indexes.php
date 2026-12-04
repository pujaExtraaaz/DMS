<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('acct_vouchers', function (Blueprint $table) {
            $table->index(
                ['company_id', 'financial_year_id', 'status', 'voucher_date'],
                'vouchers_fy_status_date_index'
            );
        });

        Schema::table('acct_voucher_entries', function (Blueprint $table) {
            $table->index(['ledger_id', 'voucher_id'], 'voucher_entries_ledger_voucher_index');
        });

        Schema::table('acct_bill_allocations', function (Blueprint $table) {
            $table->index(['company_id', 'bill_id'], 'bill_allocations_company_bill_index');
        });
    }

    public function down(): void
    {
        Schema::table('acct_vouchers', function (Blueprint $table) {
            $table->dropIndex('vouchers_fy_status_date_index');
        });

        Schema::table('acct_voucher_entries', function (Blueprint $table) {
            $table->dropIndex('voucher_entries_ledger_voucher_index');
        });

        Schema::table('acct_bill_allocations', function (Blueprint $table) {
            $table->dropIndex('bill_allocations_company_bill_index');
        });
    }
};
