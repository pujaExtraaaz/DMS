<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('customers')) {
            Schema::table('customers', function (Blueprint $table) {
                if (! Schema::hasColumn('customers', 'opening_balance')) {
                    $table->decimal('opening_balance', 14, 2)->default(0)->after('credit_notes');
                }
                if (! Schema::hasColumn('customers', 'opening_balance_type')) {
                    $table->string('opening_balance_type', 10)->default('debit')->after('opening_balance');
                }
                if (! Schema::hasColumn('customers', 'opening_balance_date')) {
                    $table->date('opening_balance_date')->nullable()->after('opening_balance_type');
                }
                if (! Schema::hasColumn('customers', 'opening_balance_remarks')) {
                    $table->text('opening_balance_remarks')->nullable()->after('opening_balance_date');
                }
            });
        }

        if (! Schema::hasTable('party_opening_balance_audits')) {
            Schema::create('party_opening_balance_audits', function (Blueprint $table) {
                $table->id();
                $table->foreignId('customer_id')->constrained('customers')->cascadeOnDelete();
                $table->foreignId('user_id')->nullable()->constrained('users')->nullOnDelete();
                $table->string('action', 30);
                $table->decimal('old_amount', 14, 2)->nullable();
                $table->string('old_type', 10)->nullable();
                $table->date('old_date')->nullable();
                $table->decimal('new_amount', 14, 2)->default(0);
                $table->string('new_type', 10)->nullable();
                $table->date('new_date')->nullable();
                $table->text('remarks')->nullable();
                $table->timestamps();

                $table->index(['customer_id', 'created_at']);
            });
        }

        if (DB::getDriverName() === 'mysql') {
            if (Schema::hasTable('outstanding_ledger')) {
                DB::statement("ALTER TABLE outstanding_ledger MODIFY COLUMN type ENUM(
                    'invoice','payment','settlement','adjustment','credit_note','opening_balance','opening_balance_reversal'
                ) NOT NULL");
            }
            if (Schema::hasTable('supplier_payables')) {
                DB::statement("ALTER TABLE supplier_payables MODIFY COLUMN type ENUM(
                    'invoice','payment','adjustment','debit_note','credit_note','payment_reversal','opening_balance','opening_balance_reversal'
                ) NOT NULL DEFAULT 'invoice'");
            }
        } else {
            // SQLite: widen enum check constraint to varchar so opening_balance entries work in tests
            if (Schema::hasTable('outstanding_ledger')) {
                Schema::table('outstanding_ledger', function (Blueprint $table) {
                    $table->string('type', 40)->change();
                });
            }
            if (Schema::hasTable('supplier_payables')) {
                Schema::table('supplier_payables', function (Blueprint $table) {
                    $table->string('type', 40)->default('invoice')->change();
                });
            }
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('party_opening_balance_audits');

        if (Schema::hasTable('customers')) {
            Schema::table('customers', function (Blueprint $table) {
                foreach (['opening_balance_remarks', 'opening_balance_date', 'opening_balance_type', 'opening_balance'] as $col) {
                    if (Schema::hasColumn('customers', $col)) {
                        $table->dropColumn($col);
                    }
                }
            });
        }
    }
};
