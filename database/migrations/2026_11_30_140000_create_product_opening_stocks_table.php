<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('product_opening_stocks')) {
            Schema::create('product_opening_stocks', function (Blueprint $table) {
                $table->id();
                $table->foreignId('product_id')->constrained('products')->cascadeOnDelete();
                $table->foreignId('warehouse_id')->constrained('warehouses')->cascadeOnDelete();
                $table->foreignId('uom_id')->constrained('uoms');
                $table->decimal('quantity', 14, 4)->default(0);
                $table->decimal('unit_cost', 14, 4)->default(0);
                $table->decimal('total_value', 14, 2)->default(0);
                $table->date('opening_date');
                $table->string('batch_no', 80)->nullable();
                $table->date('expiry_date')->nullable();
                $table->json('serial_numbers')->nullable();
                $table->text('remarks')->nullable();
                $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
                $table->foreignId('updated_by')->nullable()->constrained('users')->nullOnDelete();
                $table->timestamps();

                $table->unique(['product_id', 'warehouse_id'], 'prod_open_stock_prod_wh_unique');
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('product_opening_stocks');
    }
};
