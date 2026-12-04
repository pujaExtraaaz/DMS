<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('companies')) {
            return;
        }

        Schema::table('companies', function (Blueprint $table) {
            if (! Schema::hasColumn('companies', 'digital_signature_path')) {
                $table->string('digital_signature_path')->nullable()->after('logo_path');
            }
            if (! Schema::hasColumn('companies', 'company_stamp_path')) {
                $table->string('company_stamp_path')->nullable()->after('digital_signature_path');
            }
            if (! Schema::hasColumn('companies', 'print_signature_on_invoices')) {
                $table->boolean('print_signature_on_invoices')->default(false)->after('company_stamp_path');
            }
        });
    }

    public function down(): void
    {
        if (! Schema::hasTable('companies')) {
            return;
        }

        Schema::table('companies', function (Blueprint $table) {
            if (Schema::hasColumn('companies', 'print_signature_on_invoices')) {
                $table->dropColumn('print_signature_on_invoices');
            }
            if (Schema::hasColumn('companies', 'company_stamp_path')) {
                $table->dropColumn('company_stamp_path');
            }
            if (Schema::hasColumn('companies', 'digital_signature_path')) {
                $table->dropColumn('digital_signature_path');
            }
        });
    }
};
