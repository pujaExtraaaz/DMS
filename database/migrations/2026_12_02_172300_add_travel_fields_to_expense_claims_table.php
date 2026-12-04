<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('expense_claims', function (Blueprint $table) {
            if (! Schema::hasColumn('expense_claims', 'is_travel_related')) {
                $table->boolean('is_travel_related')->default(false)->after('claim_type');
            }
            if (! Schema::hasColumn('expense_claims', 'travel_date')) {
                $table->date('travel_date')->nullable()->after('is_travel_related');
            }
            if (! Schema::hasColumn('expense_claims', 'travel_from_to')) {
                $table->string('travel_from_to', 255)->nullable()->after('travel_date');
            }
            if (! Schema::hasColumn('expense_claims', 'travel_mode')) {
                $table->string('travel_mode', 40)->nullable()->after('travel_from_to');
            }
            if (! Schema::hasColumn('expense_claims', 'travel_purpose')) {
                $table->string('travel_purpose', 500)->nullable()->after('travel_mode');
            }
        });
    }

    public function down(): void
    {
        Schema::table('expense_claims', function (Blueprint $table) {
            foreach (['travel_purpose', 'travel_mode', 'travel_from_to', 'travel_date', 'is_travel_related'] as $column) {
                if (Schema::hasColumn('expense_claims', $column)) {
                    $table->dropColumn($column);
                }
            }
        });
    }
};
