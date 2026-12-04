<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('expense_claim_visits')) {
            return;
        }

        Schema::create('expense_claim_visits', function (Blueprint $table) {
            $table->id();
            $table->foreignId('expense_claim_id')->constrained('expense_claims')->cascadeOnDelete();
            $table->foreignId('customer_id')->nullable()->constrained('customers')->nullOnDelete();
            $table->string('outlet_name', 255)->nullable();
            $table->string('customer_type', 120)->nullable();
            $table->string('contact_person', 120)->nullable();
            $table->string('mobile', 30)->nullable();
            $table->time('visit_in_time')->nullable();
            $table->time('visit_out_time')->nullable();
            $table->string('visit_purpose', 500)->nullable();
            $table->text('remarks')->nullable();
            $table->string('photo_path')->nullable();
            $table->unsignedSmallInteger('sort_order')->default(0);
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('expense_claim_visits');
    }
};
