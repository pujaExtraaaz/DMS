<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('document_vault_files')) {
            Schema::create('document_vault_files', function (Blueprint $table) {
                $table->id();
                $table->foreignId('company_id')->nullable()->constrained('companies')->nullOnDelete();
                $table->string('document_name');
                $table->string('original_file_name');
                $table->string('stored_path');
                $table->string('disk')->default('local');
                $table->string('mime_type', 120)->nullable();
                $table->string('extension', 20)->nullable();
                $table->unsignedBigInteger('file_size')->default(0);
                $table->foreignId('uploaded_by')->nullable()->constrained('users')->nullOnDelete();
                $table->timestamps();

                $table->index(['company_id', 'created_at']);
                $table->index('document_name');
            });
        }

        if (! Schema::hasTable('visitor_registers')) {
            Schema::create('visitor_registers', function (Blueprint $table) {
                $table->id();
                $table->foreignId('company_id')->nullable()->constrained('companies')->nullOnDelete();
                $table->foreignId('branch_id')->nullable()->constrained('branches')->nullOnDelete();
                $table->string('visitor_number', 40)->unique();
                $table->string('visitor_name');
                $table->string('mobile', 20);
                $table->date('visit_date');
                $table->time('time_in');
                $table->time('time_out')->nullable();
                $table->string('reason');
                $table->string('person_to_meet')->nullable();
                $table->foreignId('department_id')->nullable()->constrained('departments')->nullOnDelete();
                $table->text('remarks')->nullable();
                $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
                $table->foreignId('updated_by')->nullable()->constrained('users')->nullOnDelete();
                $table->timestamps();
                $table->softDeletes();

                $table->index(['visit_date', 'time_in']);
                $table->index('mobile');
                $table->index('visitor_name');
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('visitor_registers');
        Schema::dropIfExists('document_vault_files');
    }
};
