<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('customer_customer_type', function (Blueprint $table) {
            $table->id();
            $table->foreignId('customer_id')->constrained('customers')->cascadeOnDelete();
            $table->foreignId('customer_type_id')->constrained('customer_types')->cascadeOnDelete();
            $table->timestamps();
            $table->unique(['customer_id', 'customer_type_id']);
        });

        // Backfill existing single classification as a tag.
        if (Schema::hasColumn('customers', 'customer_type_id')) {
            DB::table('customers')
                ->whereNotNull('customer_type_id')
                ->orderBy('id')
                ->chunkById(500, function ($rows) {
                    $now = now();
                    $insert = [];
                    foreach ($rows as $row) {
                        $insert[] = [
                            'customer_id' => $row->id,
                            'customer_type_id' => $row->customer_type_id,
                            'created_at' => $now,
                            'updated_at' => $now,
                        ];
                    }
                    if ($insert !== []) {
                        DB::table('customer_customer_type')->insertOrIgnore($insert);
                    }
                });
        }

        Schema::create('invoice_salesperson', function (Blueprint $table) {
            $table->id();
            $table->foreignId('invoice_id')->constrained('invoices')->cascadeOnDelete();
            $table->foreignId('user_id')->constrained('users')->cascadeOnDelete();
            $table->unsignedSmallInteger('sort_order')->default(0);
            $table->boolean('is_primary')->default(false);
            $table->timestamps();
            $table->unique(['invoice_id', 'user_id']);
        });

        // Backfill existing primary salesperson onto the pivot.
        if (Schema::hasColumn('invoices', 'salesperson_id')) {
            DB::table('invoices')
                ->whereNotNull('salesperson_id')
                ->orderBy('id')
                ->chunkById(500, function ($rows) {
                    $now = now();
                    $insert = [];
                    foreach ($rows as $row) {
                        $insert[] = [
                            'invoice_id' => $row->id,
                            'user_id' => $row->salesperson_id,
                            'sort_order' => 0,
                            'is_primary' => true,
                            'created_at' => $now,
                            'updated_at' => $now,
                        ];
                    }
                    if ($insert !== []) {
                        DB::table('invoice_salesperson')->insertOrIgnore($insert);
                    }
                });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('invoice_salesperson');
        Schema::dropIfExists('customer_customer_type');
    }
};
