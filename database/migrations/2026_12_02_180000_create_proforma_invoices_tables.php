<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('proforma_invoices')) {
            Schema::create('proforma_invoices', function (Blueprint $table) {
                $table->id();
                $table->foreignId('company_id')->nullable()->constrained('companies')->nullOnDelete();
                $table->string('proforma_no', 40)->unique();
                $table->foreignId('customer_id')->constrained('customers')->cascadeOnDelete();
                $table->foreignId('salesperson_id')->nullable()->constrained('users')->nullOnDelete();
                $table->date('invoice_date');
                $table->date('valid_until')->nullable();
                $table->string('price_type', 30)->default('exclusive');
                $table->string('tax_type', 20)->default('intra');
                $table->enum('status', ['draft', 'issued', 'converted', 'cancelled'])->default('draft');

                $table->decimal('subtotal', 14, 2)->default(0);
                $table->decimal('taxable_amount', 14, 2)->default(0);
                $table->decimal('discount_amount', 14, 2)->default(0);
                $table->string('universal_discount_type', 20)->nullable();
                $table->decimal('universal_discount_value', 14, 2)->default(0);
                $table->decimal('item_discount_total', 14, 2)->default(0);
                $table->decimal('tax_amount', 14, 2)->default(0);
                $table->decimal('cgst_amount', 14, 2)->default(0);
                $table->decimal('sgst_amount', 14, 2)->default(0);
                $table->decimal('igst_amount', 14, 2)->default(0);
                $table->decimal('round_off', 10, 2)->default(0);
                $table->decimal('grand_total', 14, 2)->default(0);

                $table->string('customer_gstin', 30)->nullable();
                $table->string('customer_pan', 20)->nullable();
                $table->string('place_of_supply_state', 100)->nullable();
                $table->string('delivery_state', 100)->nullable();
                $table->unsignedBigInteger('billing_address_id')->nullable();
                $table->unsignedBigInteger('shipping_address_id')->nullable();
                $table->text('billing_address')->nullable();
                $table->text('shipping_address')->nullable();

                $table->string('reference_no', 100)->nullable();
                $table->string('order_no', 100)->nullable();
                $table->string('other_references', 150)->nullable();
                $table->string('payment_terms', 150)->nullable();
                $table->integer('credit_days')->nullable();
                $table->text('terms_of_delivery')->nullable();
                $table->text('terms_and_conditions')->nullable();
                $table->text('notes')->nullable();

                $table->foreignId('converted_invoice_id')->nullable()->constrained('invoices')->nullOnDelete();
                $table->timestamp('converted_at')->nullable();
                $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
                $table->foreignId('updated_by')->nullable()->constrained('users')->nullOnDelete();
                $table->timestamps();

                $table->index(['company_id', 'status']);
                $table->index(['customer_id', 'invoice_date']);
            });
        }

        if (! Schema::hasTable('proforma_invoice_items')) {
            Schema::create('proforma_invoice_items', function (Blueprint $table) {
                $table->id();
                $table->foreignId('proforma_invoice_id')->constrained('proforma_invoices')->cascadeOnDelete();
                $table->foreignId('product_id')->nullable()->constrained('products')->nullOnDelete();
                $table->boolean('is_general')->default(false);
                $table->string('description', 500)->nullable();
                $table->foreignId('uom_id')->nullable()->constrained('uoms')->nullOnDelete();
                $table->decimal('quantity', 14, 4)->default(1);
                $table->string('price_type', 30)->default('exclusive');
                $table->decimal('entered_unit_price', 14, 2)->default(0);
                $table->decimal('unit_price', 14, 2)->default(0);
                $table->string('discount_type', 20)->default('percent');
                $table->decimal('discount_value', 14, 2)->default(0);
                $table->decimal('discount_amount', 14, 2)->default(0);
                $table->decimal('taxable_amount', 14, 2)->default(0);
                $table->decimal('tax_rate', 8, 2)->default(0);
                $table->decimal('cgst_rate', 8, 2)->default(0);
                $table->decimal('sgst_rate', 8, 2)->default(0);
                $table->decimal('igst_rate', 8, 2)->default(0);
                $table->string('hsn_code', 30)->nullable();
                $table->string('batch_no', 80)->nullable();
                $table->decimal('tax_amount', 14, 2)->default(0);
                $table->decimal('cgst_amount', 14, 2)->default(0);
                $table->decimal('sgst_amount', 14, 2)->default(0);
                $table->decimal('igst_amount', 14, 2)->default(0);
                $table->decimal('line_total', 14, 2)->default(0);
                $table->timestamps();
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('proforma_invoice_items');
        Schema::dropIfExists('proforma_invoices');
    }
};
