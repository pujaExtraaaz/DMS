<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('employees', function (Blueprint $table) {
            if (! Schema::hasColumn('employees', 'is_manager')) {
                $table->boolean('is_manager')->default(false)->after('is_salesperson');
            }
        });

        // Anyone already assigned as a manager becomes visible on the Managers page.
        $managerIds = DB::table('employees')
            ->whereNotNull('manager_id')
            ->distinct()
            ->pluck('manager_id')
            ->filter()
            ->all();

        if ($managerIds !== []) {
            DB::table('employees')->whereIn('id', $managerIds)->update(['is_manager' => true]);
        }
    }

    public function down(): void
    {
        Schema::table('employees', function (Blueprint $table) {
            if (Schema::hasColumn('employees', 'is_manager')) {
                $table->dropColumn('is_manager');
            }
        });
    }
};
