<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('invoice_packing_slips')) {
            Schema::create('invoice_packing_slips', function (Blueprint $table) {
                $table->id();
                $table->foreignId('invoice_id')->constrained('invoices')->cascadeOnDelete();
                $table->unsignedSmallInteger('box_count')->default(1);
                $table->timestamps();

                $table->unique('invoice_id');
            });
        }

        if (! Schema::hasTable('invoice_packing_slip_boxes')) {
            Schema::create('invoice_packing_slip_boxes', function (Blueprint $table) {
                $table->id();
                $table->foreignId('packing_slip_id')->constrained('invoice_packing_slips')->cascadeOnDelete();
                $table->unsignedSmallInteger('box_no');
                $table->timestamps();

                $table->unique(['packing_slip_id', 'box_no']);
            });
        }

        if (! Schema::hasTable('invoice_packing_slip_box_items')) {
            Schema::create('invoice_packing_slip_box_items', function (Blueprint $table) {
                $table->id();
                $table->foreignId('packing_slip_box_id')->constrained('invoice_packing_slip_boxes')->cascadeOnDelete();
                $table->foreignId('invoice_item_id')->nullable()->constrained('invoice_items')->nullOnDelete();
                $table->foreignId('product_id')->nullable()->constrained('products')->nullOnDelete();
                $table->string('product_name');
                $table->decimal('quantity', 16, 4)->nullable();
                $table->unsignedInteger('line_index')->nullable();
                $table->timestamps();
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('invoice_packing_slip_box_items');
        Schema::dropIfExists('invoice_packing_slip_boxes');
        Schema::dropIfExists('invoice_packing_slips');
    }
};
