<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('invoice_overdue_followups')) {
            Schema::create('invoice_overdue_followups', function (Blueprint $table) {
                $table->id();
                $table->foreignId('invoice_id')->constrained('invoices')->cascadeOnDelete();
                $table->foreignId('customer_id')->constrained('customers')->cascadeOnDelete();
                $table->foreignId('salesperson_id')->nullable()->constrained('users')->nullOnDelete();
                $table->decimal('invoice_amount', 15, 2)->default(0);
                $table->decimal('amount_received', 15, 2)->default(0);
                $table->decimal('outstanding_amount', 15, 2)->default(0);
                $table->date('invoice_date')->nullable();
                $table->date('due_date')->nullable();
                $table->unsignedInteger('overdue_days')->default(0);
                $table->string('escalation_level', 40)->default('sales_executive');
                $table->string('action_required', 255)->nullable();
                $table->string('status', 40)->default('open');
                $table->date('promised_payment_date')->nullable();
                $table->timestamp('last_follow_up_at')->nullable();
                $table->timestamp('next_follow_up_at')->nullable();
                $table->boolean('missed_commitment')->default(false);
                $table->timestamp('closed_at')->nullable();
                $table->timestamps();

                $table->unique('invoice_id');
                $table->index(['status', 'escalation_level']);
                $table->index(['salesperson_id', 'status']);
                $table->index('overdue_days');
            });
        }

        if (! Schema::hasTable('invoice_overdue_followup_entries')) {
            Schema::create('invoice_overdue_followup_entries', function (Blueprint $table) {
                $table->id();
                $table->unsignedBigInteger('invoice_overdue_followup_id');
                $table->string('person_spoken_to');
                $table->string('mobile_number', 30);
                $table->text('discussion');
                $table->date('promised_payment_date')->nullable();
                $table->text('remarks')->nullable();
                $table->string('follow_up_mode', 30)->default('call');
                $table->timestamp('followed_up_at');
                $table->timestamp('next_follow_up_at')->nullable();
                $table->string('escalation_level', 40)->nullable();
                $table->foreignId('recorded_by')->constrained('users')->cascadeOnDelete();
                $table->timestamps();

                $table->foreign('invoice_overdue_followup_id', 'iof_entries_followup_fk')
                    ->references('id')
                    ->on('invoice_overdue_followups')
                    ->cascadeOnDelete();
                $table->index('followed_up_at');
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('invoice_overdue_followup_entries');
        Schema::dropIfExists('invoice_overdue_followups');
    }
};
