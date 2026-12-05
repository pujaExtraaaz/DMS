<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('designations')) {
            return;
        }

        Schema::table('designations', function (Blueprint $table) {
            if (! Schema::hasColumn('designations', 'department_id')) {
                $table->foreignId('department_id')
                    ->nullable()
                    ->after('company_id')
                    ->constrained('departments')
                    ->nullOnDelete();
            }
        });
    }

    public function down(): void
    {
        if (! Schema::hasTable('designations') || ! Schema::hasColumn('designations', 'department_id')) {
            return;
        }

        Schema::table('designations', function (Blueprint $table) {
            $table->dropConstrainedForeignId('department_id');
        });
    }
};
