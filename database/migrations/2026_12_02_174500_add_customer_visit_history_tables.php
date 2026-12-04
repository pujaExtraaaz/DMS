<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('customers', function (Blueprint $table) {
            if (! Schema::hasColumn('customers', 'last_visit_date')) {
                $table->date('last_visit_date')->nullable()->after('is_active');
            }
            if (! Schema::hasColumn('customers', 'last_visit_contact_person')) {
                $table->string('last_visit_contact_person', 120)->nullable()->after('last_visit_date');
            }
            if (! Schema::hasColumn('customers', 'last_visit_remarks')) {
                $table->text('last_visit_remarks')->nullable()->after('last_visit_contact_person');
            }
            if (! Schema::hasColumn('customers', 'next_follow_up_date')) {
                $table->date('next_follow_up_date')->nullable()->after('last_visit_remarks');
            }
            if (! Schema::hasColumn('customers', 'last_visited_by_employee_id')) {
                $table->foreignId('last_visited_by_employee_id')->nullable()->after('next_follow_up_date')
                    ->constrained('employees')->nullOnDelete();
            }
            if (! Schema::hasColumn('customers', 'last_visited_by_employee_name')) {
                $table->string('last_visited_by_employee_name', 150)->nullable()->after('last_visited_by_employee_id');
            }
        });

        if (! Schema::hasTable('customer_visit_histories')) {
            Schema::create('customer_visit_histories', function (Blueprint $table) {
                $table->id();
                $table->foreignId('customer_id')->constrained('customers')->cascadeOnDelete();
                $table->foreignId('expense_claim_id')->nullable()->constrained('expense_claims')->nullOnDelete();
                $table->foreignId('expense_claim_visit_id')->nullable()->constrained('expense_claim_visits')->nullOnDelete();
                $table->date('visit_date')->nullable();
                $table->string('contact_person', 120)->nullable();
                $table->text('meeting_remarks')->nullable();
                $table->date('next_follow_up_date')->nullable();
                $table->foreignId('employee_id')->nullable()->constrained('employees')->nullOnDelete();
                $table->string('employee_name', 150)->nullable();
                $table->string('visit_purpose', 500)->nullable();
                $table->string('source', 40)->default('expense_claim');
                $table->timestamps();

                $table->index(['customer_id', 'visit_date']);
            });
        }

        Schema::table('expense_claim_visits', function (Blueprint $table) {
            if (! Schema::hasColumn('expense_claim_visits', 'next_follow_up_date')) {
                $table->date('next_follow_up_date')->nullable()->after('remarks');
            }
        });
    }

    public function down(): void
    {
        Schema::table('expense_claim_visits', function (Blueprint $table) {
            if (Schema::hasColumn('expense_claim_visits', 'next_follow_up_date')) {
                $table->dropColumn('next_follow_up_date');
            }
        });

        Schema::dropIfExists('customer_visit_histories');

        Schema::table('customers', function (Blueprint $table) {
            if (Schema::hasColumn('customers', 'last_visited_by_employee_id')) {
                $table->dropConstrainedForeignId('last_visited_by_employee_id');
            }
            foreach ([
                'last_visited_by_employee_name',
                'next_follow_up_date',
                'last_visit_remarks',
                'last_visit_contact_person',
                'last_visit_date',
            ] as $column) {
                if (Schema::hasColumn('customers', $column)) {
                    $table->dropColumn($column);
                }
            }
        });
    }
};
