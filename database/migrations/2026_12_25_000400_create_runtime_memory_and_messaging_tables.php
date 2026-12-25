<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('agent_runs', function (Blueprint $table) {
            $table->id();
            $table->foreignId('agent_id')->constrained('agents')->cascadeOnDelete();
            $table->foreignId('project_id')->nullable()->constrained('projects')->nullOnDelete();
            $table->foreignId('task_id')->nullable()->constrained('tasks')->nullOnDelete();
            $table->foreignId('model_config_id')->nullable()->constrained('model_configs')->nullOnDelete();
            $table->string('status', 32)->default('queued')->index();
            $table->text('input_summary')->nullable();
            $table->longText('output_summary')->nullable();
            $table->text('error_message')->nullable();
            $table->unsignedInteger('iterations')->default(1);
            $table->unsignedInteger('duration_ms')->nullable();
            $table->unsignedInteger('tokens_used')->default(0);
            $table->decimal('estimated_cost_usd', 12, 6)->default(0);
            $table->timestamp('started_at')->nullable();
            $table->timestamp('finished_at')->nullable();
            $table->timestamps();

            $table->index(['agent_id', 'created_at']);
        });

        Schema::create('agent_messages', function (Blueprint $table) {
            $table->id();
            $table->uuid('message_uuid')->unique();
            $table->foreignId('project_id')->nullable()->constrained('projects')->nullOnDelete();
            $table->foreignId('task_id')->nullable()->constrained('tasks')->nullOnDelete();
            $table->string('sender_type', 16)->default('agent');
            $table->foreignId('sender_agent_id')->nullable()->constrained('agents')->nullOnDelete();
            $table->foreignId('sender_user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->string('recipient_type', 16)->default('agent');
            $table->foreignId('recipient_agent_id')->nullable()->constrained('agents')->nullOnDelete();
            $table->foreignId('recipient_user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->string('event_type', 48)->index();
            $table->string('priority', 24)->default('normal')->index();
            $table->json('payload')->nullable();
            $table->string('status', 32)->default('pending')->index();
            $table->unsignedTinyInteger('retry_count')->default(0);
            $table->unsignedTinyInteger('max_retries')->default(3);
            $table->unsignedTinyInteger('hop_count')->default(0);
            $table->uuid('correlation_id')->nullable()->index();
            $table->text('error_message')->nullable();
            $table->timestamp('processed_at')->nullable();
            $table->timestamps();

            $table->index(['project_id', 'created_at']);
        });

        Schema::create('agent_memories', function (Blueprint $table) {
            $table->id();
            $table->foreignId('agent_id')->nullable()->constrained('agents')->cascadeOnDelete();
            $table->foreignId('project_id')->nullable()->constrained('projects')->cascadeOnDelete();
            $table->string('scope', 24)->default('project')->index();
            $table->string('memory_key', 120)->index();
            $table->longText('content');
            $table->string('source_type', 64)->nullable();
            $table->unsignedBigInteger('source_id')->nullable();
            $table->timestamps();
        });

        Schema::create('model_usage', function (Blueprint $table) {
            $table->id();
            $table->foreignId('model_config_id')->constrained('model_configs')->cascadeOnDelete();
            $table->foreignId('agent_id')->constrained('agents')->cascadeOnDelete();
            $table->foreignId('project_id')->nullable()->constrained('projects')->nullOnDelete();
            $table->foreignId('task_id')->nullable()->constrained('tasks')->nullOnDelete();
            $table->foreignId('agent_run_id')->nullable()->constrained('agent_runs')->nullOnDelete();
            $table->unsignedInteger('prompt_tokens')->default(0);
            $table->unsignedInteger('completion_tokens')->default(0);
            $table->unsignedInteger('total_tokens')->default(0);
            $table->decimal('estimated_cost_usd', 12, 6)->default(0);
            $table->unsignedInteger('latency_ms')->nullable();
            $table->string('status', 32)->default('succeeded')->index();
            $table->text('error_message')->nullable();
            $table->timestamps();

            $table->index(['agent_id', 'created_at']);
        });

        Schema::create('agent_usage', function (Blueprint $table) {
            $table->id();
            $table->foreignId('agent_id')->constrained('agents')->cascadeOnDelete();
            $table->foreignId('project_id')->nullable()->constrained('projects')->nullOnDelete();
            $table->date('usage_date')->index();
            $table->unsignedInteger('runs_count')->default(0);
            $table->unsignedInteger('success_count')->default(0);
            $table->unsignedInteger('failed_count')->default(0);
            $table->unsignedBigInteger('tokens_total')->default(0);
            $table->decimal('estimated_cost_usd', 12, 6)->default(0);
            $table->timestamps();

            $table->unique(['agent_id', 'project_id', 'usage_date']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('agent_usage');
        Schema::dropIfExists('model_usage');
        Schema::dropIfExists('agent_memories');
        Schema::dropIfExists('agent_messages');
        Schema::dropIfExists('agent_runs');
    }
};
