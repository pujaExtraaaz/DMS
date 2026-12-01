<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('receipt_types')) {
            Schema::create('receipt_types', function (Blueprint $table) {
                $table->id();
                $table->string('code', 60)->unique();
                $table->string('name', 150);
                $table->boolean('is_system')->default(false);
                $table->boolean('is_active')->default(true);
                $table->unsignedSmallInteger('sort_order')->default(100);
                $table->timestamps();
            });
        }

        if (! Schema::hasTable('challan_types')) {
            Schema::create('challan_types', function (Blueprint $table) {
                $table->id();
                $table->string('code', 60)->unique();
                $table->string('name', 150);
                $table->boolean('is_system')->default(false);
                $table->boolean('is_active')->default(true);
                $table->unsignedSmallInteger('sort_order')->default(100);
                $table->timestamps();
            });
        }

        $receiptDefaults = [
            ['code' => 'purchase', 'name' => 'Purchase Receipt', 'sort_order' => 10],
            ['code' => 'demo', 'name' => 'Demo / Testing Stock', 'sort_order' => 20],
            ['code' => 'sample', 'name' => 'Sample Stock', 'sort_order' => 30],
            ['code' => 'temporary', 'name' => 'Temporary Stock', 'sort_order' => 40],
            ['code' => 'customer_return', 'name' => 'Customer Return', 'sort_order' => 50],
            ['code' => 'other', 'name' => 'Other', 'sort_order' => 90],
        ];

        foreach ($receiptDefaults as $row) {
            $exists = DB::table('receipt_types')
                ->where('code', $row['code'])
                ->exists();

            if (! $exists) {
                DB::table('receipt_types')->insert([
                    'code' => $row['code'],
                    'name' => $row['name'],
                    'is_system' => true,
                    'is_active' => true,
                    'sort_order' => $row['sort_order'],
                    'created_at' => now(),
                    'updated_at' => now(),
                ]);
            }
        }

        $challanDefaults = [
            ['code' => 'demo', 'name' => 'Demo / Testing Issue', 'sort_order' => 10],
            ['code' => 'sample', 'name' => 'Sample Issue', 'sort_order' => 20],
            ['code' => 'temporary', 'name' => 'Temporary Issue', 'sort_order' => 30],
            ['code' => 'return_to_distributor', 'name' => 'Return to Distributor / Supplier', 'sort_order' => 40],
            ['code' => 'other', 'name' => 'Other', 'sort_order' => 90],
        ];

        foreach ($challanDefaults as $row) {
            $exists = DB::table('challan_types')
                ->where('code', $row['code'])
                ->exists();

            if (! $exists) {
                DB::table('challan_types')->insert([
                    'code' => $row['code'],
                    'name' => $row['name'],
                    'is_system' => true,
                    'is_active' => true,
                    'sort_order' => $row['sort_order'],
                    'created_at' => now(),
                    'updated_at' => now(),
                ]);
            }
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('challan_types');
        Schema::dropIfExists('receipt_types');
    }
};
