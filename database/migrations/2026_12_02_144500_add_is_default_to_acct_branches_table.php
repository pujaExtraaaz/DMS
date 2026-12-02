<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('acct_branches') && ! Schema::hasColumn('acct_branches', 'is_default')) {
            Schema::table('acct_branches', function (Blueprint $table) {
                $table->boolean('is_default')->default(false)->after('is_active');
                $table->index(['company_id', 'is_default']);
            });
        }
    }

    public function down(): void
    {
        if (Schema::hasTable('acct_branches') && Schema::hasColumn('acct_branches', 'is_default')) {
            Schema::table('acct_branches', function (Blueprint $table) {
                $table->dropIndex(['company_id', 'is_default']);
                $table->dropColumn('is_default');
            });
        }
    }
};
