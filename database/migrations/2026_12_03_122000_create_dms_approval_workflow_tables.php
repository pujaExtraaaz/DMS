<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('approval_route_templates')) {
            Schema::create('approval_route_templates', function (Blueprint $table) {
                $table->id();
                $table->string('name');
                $table->string('form_type', 80)->index();
                $table->foreignId('company_id')->nullable()->constrained('companies')->nullOnDelete();
                $table->foreignId('department_id')->nullable()->constrained('departments')->nullOnDelete();
                $table->boolean('allow_self_approve')->default(false);
                $table->boolean('is_active')->default(true);
                $table->timestamps();
            });
        }

        if (! Schema::hasTable('approval_route_stages')) {
            Schema::create('approval_route_stages', function (Blueprint $table) {
                $table->id();
                $table->foreignId('approval_route_template_id')->constrained('approval_route_templates')->cascadeOnDelete();
                $table->unsignedInteger('sequence')->default(1);
                $table->string('stage_key', 40);
                $table->string('stage_label')->nullable();
                $table->string('approver_role')->nullable();
                $table->foreignId('approver_user_id')->nullable()->constrained('users')->nullOnDelete();
                $table->timestamps();
                $table->unique(['approval_route_template_id', 'sequence'], 'approval_stages_template_seq_uq');
            });
        }

        if (! Schema::hasTable('approval_instances')) {
            Schema::create('approval_instances', function (Blueprint $table) {
                $table->id();
                $table->foreignId('approval_route_template_id')->nullable()->constrained('approval_route_templates')->nullOnDelete();
                $table->morphs('approvable');
                $table->string('form_type', 80)->index();
                $table->string('title')->nullable();
                $table->string('status', 40)->default('draft')->index();
                $table->unsignedInteger('current_stage_sequence')->default(0);
                $table->foreignId('submitted_by')->nullable()->constrained('users')->nullOnDelete();
                $table->timestamp('submitted_at')->nullable();
                $table->foreignId('pending_approver_user_id')->nullable()->constrained('users')->nullOnDelete();
                $table->string('pending_approver_role')->nullable();
                $table->timestamp('finalized_at')->nullable();
                $table->timestamps();
            });
        }

        if (! Schema::hasTable('approval_instance_events')) {
            Schema::create('approval_instance_events', function (Blueprint $table) {
                $table->id();
                $table->foreignId('approval_instance_id')->constrained('approval_instances')->cascadeOnDelete();
                $table->string('stage_key', 40)->nullable();
                $table->unsignedInteger('stage_sequence')->nullable();
                $table->string('action', 40);
                $table->text('remarks')->nullable();
                $table->foreignId('user_id')->nullable()->constrained('users')->nullOnDelete();
                $table->timestamp('acted_at');
                $table->timestamps();
            });
        }

        if (! Schema::hasTable('approval_signatures')) {
            Schema::create('approval_signatures', function (Blueprint $table) {
                $table->id();
                $table->foreignId('approval_instance_event_id')->constrained('approval_instance_events')->cascadeOnDelete();
                $table->foreignId('user_id')->constrained('users')->cascadeOnDelete();
                $table->string('signature_path')->nullable();
                $table->string('confirmation_hash', 64);
                $table->string('ip_address', 45)->nullable();
                $table->text('user_agent')->nullable();
                $table->timestamps();
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('approval_signatures');
        Schema::dropIfExists('approval_instance_events');
        Schema::dropIfExists('approval_instances');
        Schema::dropIfExists('approval_route_stages');
        Schema::dropIfExists('approval_route_templates');
    }
};
