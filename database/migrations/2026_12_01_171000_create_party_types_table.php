<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('party_types')) {
            Schema::create('party_types', function (Blueprint $table) {
                $table->id();
                $table->string('code', 60)->unique();
                $table->string('name', 150);
                $table->boolean('is_system')->default(false);
                $table->boolean('is_active')->default(true);
                $table->unsignedSmallInteger('sort_order')->default(100);
                $table->timestamps();
            });
        }

        $defaults = [
            ['code' => 'supplier', 'name' => 'Supplier', 'sort_order' => 10],
            ['code' => 'distributor', 'name' => 'Distributor', 'sort_order' => 20],
            ['code' => 'customer', 'name' => 'Customer', 'sort_order' => 30],
            ['code' => 'other', 'name' => 'Other', 'sort_order' => 90],
        ];

        foreach ($defaults as $row) {
            $exists = DB::table('party_types')
                ->where('code', $row['code'])
                ->exists();

            if (! $exists) {
                DB::table('party_types')->insert([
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
        Schema::dropIfExists('party_types');
    }
};
