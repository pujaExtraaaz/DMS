<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('expense_claims', function (Blueprint $table) {
            if (! Schema::hasColumn('expense_claims', 'distance_km')) {
                $table->decimal('distance_km', 10, 2)->nullable()->after('travel_from_to');
            }
            if (! Schema::hasColumn('expense_claims', 'petrol_cost_per_km')) {
                $table->decimal('petrol_cost_per_km', 10, 2)->nullable()->after('distance_km');
            }
        });
    }

    public function down(): void
    {
        Schema::table('expense_claims', function (Blueprint $table) {
            foreach (['petrol_cost_per_km', 'distance_km'] as $column) {
                if (Schema::hasColumn('expense_claims', $column)) {
                    $table->dropColumn($column);
                }
            }
        });
    }
};
