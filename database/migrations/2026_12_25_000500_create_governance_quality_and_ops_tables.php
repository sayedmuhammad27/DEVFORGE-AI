<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('artifacts', function (Blueprint $table) {
            $table->id();
            $table->foreignId('project_id')->constrained('projects')->cascadeOnDelete();
            $table->foreignId('task_id')->nullable()->constrained('tasks')->nullOnDelete();
            $table->foreignId('agent_id')->nullable()->constrained('agents')->nullOnDelete();
            $table->string('type', 48)->index();
            $table->string('title', 200);
            $table->string('file_path', 255);
            $table->string('mime_type', 100)->default('text/markdown');
            $table->string('checksum_sha256', 64)->nullable();
            $table->unsignedInteger('version')->default(1);
            $table->unsignedBigInteger('size_bytes')->default(0);
            $table->text('summary')->nullable();
            $table->string('status', 32)->default('draft')->index();
            $table->timestamps();
            $table->softDeletes();
        });

        Schema::create('approvals', function (Blueprint $table) {
            $table->id();
            $table->foreignId('project_id')->nullable()->constrained('projects')->cascadeOnDelete();
            $table->foreignId('task_id')->nullable()->constrained('tasks')->nullOnDelete();
            $table->foreignId('requested_by_agent_id')->nullable()->constrained('agents')->nullOnDelete();
            $table->foreignId('environment_id')->nullable()->constrained('project_environments')->nullOnDelete();
            $table->string('action_type', 64)->index();
            $table->unsignedTinyInteger('authorization_level')->index();
            $table->string('title', 200);
            $table->text('description')->nullable();
            $table->json('payload')->nullable();
            $table->string('status', 32)->default('pending')->index();
            $table->timestamp('expires_at')->nullable()->index();
            $table->foreignId('decided_by_user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('decided_at')->nullable();
            $table->text('decision_note')->nullable();
            $table->timestamps();
        });

        Schema::create('approval_logs', function (Blueprint $table) {
            $table->id();
            $table->foreignId('approval_id')->constrained('approvals')->cascadeOnDelete();
            $table->string('actor_type', 16);
            $table->foreignId('actor_user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('actor_agent_id')->nullable()->constrained('agents')->nullOnDelete();
            $table->string('event', 48)->index();
            $table->json('details')->nullable();
            $table->string('ip_address', 45)->nullable();
            $table->timestamp('created_at')->useCurrent();
        });

        Schema::create('project_events', function (Blueprint $table) {
            $table->id();
            $table->foreignId('project_id')->nullable()->constrained('projects')->cascadeOnDelete();
            $table->foreignId('agent_id')->nullable()->constrained('agents')->nullOnDelete();
            $table->foreignId('user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('task_id')->nullable()->constrained('tasks')->nullOnDelete();
            $table->unsignedTinyInteger('phase')->nullable();
            $table->string('event_type', 64)->index();
            $table->string('severity', 24)->default('info')->index();
            $table->string('title', 220);
            $table->json('metadata')->nullable();
            $table->timestamps();

            $table->index(['created_at', 'severity']);
        });

        Schema::create('test_reports', function (Blueprint $table) {
            $table->id();
            $table->foreignId('project_id')->constrained('projects')->cascadeOnDelete();
            $table->foreignId('task_id')->nullable()->constrained('tasks')->nullOnDelete();
            $table->foreignId('agent_id')->nullable()->constrained('agents')->nullOnDelete();
            $table->foreignId('artifact_id')->nullable()->constrained('artifacts')->nullOnDelete();
            $table->string('suite_name', 120);
            $table->string('command_run', 255)->nullable();
            $table->string('status', 32)->index();
            $table->unsignedInteger('passed_count')->default(0);
            $table->unsignedInteger('failed_count')->default(0);
            $table->unsignedInteger('skipped_count')->default(0);
            $table->unsignedInteger('duration_ms')->nullable();
            $table->unsignedInteger('critical_failures')->default(0);
            $table->longText('output_excerpt')->nullable();
            $table->timestamp('executed_at')->useCurrent();
            $table->timestamps();
        });

        Schema::create('security_reports', function (Blueprint $table) {
            $table->id();
            $table->foreignId('project_id')->constrained('projects')->cascadeOnDelete();
            $table->foreignId('task_id')->nullable()->constrained('tasks')->nullOnDelete();
            $table->foreignId('agent_id')->nullable()->constrained('agents')->nullOnDelete();
            $table->foreignId('artifact_id')->nullable()->constrained('artifacts')->nullOnDelete();
            $table->string('scan_type', 80);
            $table->string('status', 32)->index();
            $table->unsignedInteger('critical_count')->default(0);
            $table->unsignedInteger('high_count')->default(0);
            $table->unsignedInteger('medium_count')->default(0);
            $table->unsignedInteger('low_count')->default(0);
            $table->json('findings')->nullable();
            $table->text('summary')->nullable();
            $table->text('remediation')->nullable();
            $table->timestamp('executed_at')->useCurrent();
            $table->timestamps();
        });

        Schema::create('deployment_logs', function (Blueprint $table) {
            $table->id();
            $table->foreignId('project_id')->constrained('projects')->cascadeOnDelete();
            $table->foreignId('environment_id')->constrained('project_environments')->cascadeOnDelete();
            $table->foreignId('approval_id')->nullable()->constrained('approvals')->nullOnDelete();
            $table->foreignId('triggered_by_agent_id')->nullable()->constrained('agents')->nullOnDelete();
            $table->foreignId('authorized_by_user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->string('git_ref', 120)->nullable();
            $table->string('action', 32)->default('deploy')->index();
            $table->string('status', 32)->default('pending')->index();
            $table->longText('log_output')->nullable();
            $table->timestamp('started_at')->nullable();
            $table->timestamp('finished_at')->nullable();
            $table->timestamps();
        });

        Schema::create('audit_logs', function (Blueprint $table) {
            $table->id();
            $table->string('actor_type', 16)->index();
            $table->foreignId('user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('agent_id')->nullable()->constrained('agents')->nullOnDelete();
            $table->foreignId('project_id')->nullable()->constrained('projects')->nullOnDelete();
            $table->string('action', 96)->index();
            $table->string('resource_type', 96)->nullable();
            $table->unsignedBigInteger('resource_id')->nullable();
            $table->string('severity', 24)->default('info')->index();
            $table->string('ip_address', 45)->nullable();
            $table->string('user_agent', 255)->nullable();
            $table->json('changes')->nullable();
            $table->timestamp('created_at')->useCurrent()->index();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('audit_logs');
        Schema::dropIfExists('deployment_logs');
        Schema::dropIfExists('security_reports');
        Schema::dropIfExists('test_reports');
        Schema::dropIfExists('project_events');
        Schema::dropIfExists('approval_logs');
        Schema::dropIfExists('approvals');
        Schema::dropIfExists('artifacts');
    }
};
