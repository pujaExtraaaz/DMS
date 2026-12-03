<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('service_tickets')) {
            $driver = Schema::getConnection()->getDriverName();
            if ($driver === 'mysql') {
                DB::statement("ALTER TABLE service_tickets MODIFY request_type ENUM('complaint','installation','service','pm') NOT NULL");
            } elseif ($driver === 'sqlite' && ! Schema::hasColumn('service_tickets', 'request_type_flexible')) {
                // SQLite ENUM is a CHECK constraint; convert to free string so `pm` is allowed.
                Schema::table('service_tickets', function (Blueprint $table) {
                    $table->string('request_type_flexible', 40)->nullable();
                });
                DB::table('service_tickets')->update(['request_type_flexible' => DB::raw('request_type')]);
                Schema::table('service_tickets', function (Blueprint $table) {
                    $table->dropColumn('request_type');
                });
                Schema::table('service_tickets', function (Blueprint $table) {
                    $table->string('request_type', 40)->default('complaint');
                });
                DB::table('service_tickets')->update(['request_type' => DB::raw("COALESCE(request_type_flexible, 'complaint')")]);
                Schema::table('service_tickets', function (Blueprint $table) {
                    $table->dropColumn('request_type_flexible');
                });
            }
        }

        if (! Schema::hasTable('service_replacements')) {
            Schema::create('service_replacements', function (Blueprint $table) {
                $table->id();
                $table->foreignId('service_ticket_id')->constrained('service_tickets')->cascadeOnDelete();
                $table->string('replacement_no', 40)->nullable()->index();
                $table->foreignId('product_id')->nullable()->constrained('products')->nullOnDelete();
                $table->string('serial_no')->nullable();
                $table->foreignId('replacement_product_id')->nullable()->constrained('products')->nullOnDelete();
                $table->string('replacement_serial_no')->nullable();
                $table->text('reason')->nullable();
                $table->string('status', 40)->default('draft');
                $table->foreignId('requested_by')->nullable()->constrained('users')->nullOnDelete();
                $table->timestamp('submitted_at')->nullable();
                $table->timestamps();
            });
        }

        if (! Schema::hasTable('service_material_returns')) {
            Schema::create('service_material_returns', function (Blueprint $table) {
                $table->id();
                $table->foreignId('service_ticket_id')->constrained('service_tickets')->cascadeOnDelete();
                $table->string('mrn_no', 40)->nullable()->index();
                $table->foreignId('product_id')->nullable()->constrained('products')->nullOnDelete();
                $table->string('serial_no')->nullable();
                $table->decimal('quantity', 12, 3)->default(1);
                $table->foreignId('uom_id')->nullable()->constrained('uoms')->nullOnDelete();
                $table->text('reason')->nullable();
                $table->string('status', 40)->default('draft');
                $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
                $table->timestamps();
            });
        }

        if (! Schema::hasTable('service_pm_checklists')) {
            Schema::create('service_pm_checklists', function (Blueprint $table) {
                $table->id();
                $table->foreignId('service_ticket_id')->constrained('service_tickets')->cascadeOnDelete();
                $table->string('checklist_item');
                $table->boolean('is_ok')->default(false);
                $table->text('remarks')->nullable();
                $table->unsignedInteger('sort_order')->default(0);
                $table->timestamps();
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('service_pm_checklists');
        Schema::dropIfExists('service_material_returns');
        Schema::dropIfExists('service_replacements');

        if (Schema::hasTable('service_tickets') && Schema::getConnection()->getDriverName() === 'mysql') {
            DB::statement("ALTER TABLE service_tickets MODIFY request_type ENUM('complaint','installation','service') NOT NULL");
        }
    }
};