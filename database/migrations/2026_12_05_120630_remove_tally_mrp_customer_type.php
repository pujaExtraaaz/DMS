<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('customer_types')) {
            return;
        }

        $tagId = DB::table('customer_types')
            ->whereRaw('LOWER(TRIM(name)) = ?', ['tally mrp'])
            ->value('id');

        if (! $tagId) {
            return;
        }

        if (Schema::hasTable('customer_customer_type')) {
            DB::table('customer_customer_type')->where('customer_type_id', $tagId)->delete();
        }

        if (Schema::hasTable('customers') && Schema::hasColumn('customers', 'customer_type_id')) {
            DB::table('customers')->where('customer_type_id', $tagId)->update(['customer_type_id' => null]);
        }

        if (Schema::hasTable('phone_directory_contacts') && Schema::hasColumn('phone_directory_contacts', 'customer_type_id')) {
            DB::table('phone_directory_contacts')->where('customer_type_id', $tagId)->update(['customer_type_id' => null]);
        }

        if (Schema::hasTable('price_masters') && Schema::hasColumn('price_masters', 'customer_type_id')) {
            DB::table('price_masters')->where('customer_type_id', $tagId)->delete();
        }

        DB::table('customer_types')->where('id', $tagId)->delete();
    }

    public function down(): void
    {
        // Irreversible data cleanup.
    }
};
