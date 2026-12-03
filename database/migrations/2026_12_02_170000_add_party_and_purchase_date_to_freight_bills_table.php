<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('freight_bills', function (Blueprint $table) {
            if (! Schema::hasColumn('freight_bills', 'party_id')) {
                $table->foreignId('party_id')
                    ->nullable()
                    ->after('bill_date')
                    ->constrained('customers')
                    ->nullOnDelete();
            }

            if (! Schema::hasColumn('freight_bills', 'purchase_date')) {
                $table->date('purchase_date')
                    ->nullable()
                    ->after('party_id');
            }
        });
    }

    public function down(): void
    {
        Schema::table('freight_bills', function (Blueprint $table) {
            if (Schema::hasColumn('freight_bills', 'party_id')) {
                $table->dropConstrainedForeignId('party_id');
            }

            if (Schema::hasColumn('freight_bills', 'purchase_date')) {
                $table->dropColumn('purchase_date');
            }
        });
    }
};
