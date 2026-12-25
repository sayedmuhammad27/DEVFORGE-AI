<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('projects', function (Blueprint $table) {
            $table->id();
            $table->string('code', 32)->unique();
            $table->string('name', 150);
            $table->string('slug', 160)->unique();
            $table->text('brief');
            $table->string('stack', 80)->default('laravel-livewire-tailwind');
            $table->unsignedTinyInteger('phase')->default(1)->index();
            $table->string('status', 32)->default('intake')->index();
            $table->string('priority', 24)->default('normal');
            $table->foreignId('created_by')->constrained('users')->restrictOnDelete();
            $table->timestamp('ceo_authorized_at')->nullable();
            $table->string('design_system_path', 255)->nullable();
            $table->string('target_url', 255)->nullable();
            $table->text('executive_summary')->nullable();
            $table->timestamps();
            $table->softDeletes();
        });

        Schema::create('project_repositories', function (Blueprint $table) {
            $table->id();
            $table->foreignId('project_id')->constrained('projects')->cascadeOnDelete();
            $table->string('provider', 40)->default('github');
            $table->string('repo_name', 160);
            $table->string('remote_url', 255)->nullable();
            $table->string('default_branch', 80)->default('main');
            $table->json('protected_branches')->nullable();
            $table->string('local_path', 255)->nullable();
            $table->string('last_commit_sha', 64)->nullable();
            $table->string('status', 32)->default('initialized')->index();
            $table->timestamps();
        });

        Schema::create('project_environments', function (Blueprint $table) {
            $table->id();
            $table->foreignId('project_id')->constrained('projects')->cascadeOnDelete();
            $table->string('name', 40);
            $table->string('url', 255)->nullable();
            $table->string('driver', 40)->default('docker');
            $table->json('config_json')->nullable();
            $table->decimal('cpu_limit', 4, 2)->default(1.00);
            $table->unsignedInteger('memory_limit_mb')->default(1024);
            $table->unsignedInteger('disk_limit_mb')->default(4096);
            $table->string('status', 32)->default('unprovisioned')->index();
            $table->timestamp('last_deployed_at')->nullable();
            $table->timestamps();

            $table->unique(['project_id', 'name']);
        });

        Schema::create('workspaces', function (Blueprint $table) {
            $table->id();
            $table->foreignId('agent_id')->constrained('agents')->cascadeOnDelete();
            $table->foreignId('project_id')->nullable()->constrained('projects')->nullOnDelete();
            $table->string('slug', 120)->unique();
            $table->string('disk_path', 255);
            $table->string('docker_image', 120)->default('devforge/sandbox-php82:latest');
            $table->decimal('cpu_limit', 4, 2)->default(1.00);
            $table->unsignedInteger('memory_limit_mb')->default(1024);
            $table->unsignedInteger('disk_limit_mb')->default(2048);
            $table->unsignedInteger('timeout_seconds')->default(300);
            $table->string('network_policy', 40)->default('restricted');
            $table->string('status', 32)->default('ready')->index();
            $table->decimal('disk_used_mb', 10, 2)->default(0);
            $table->timestamp('last_activity_at')->nullable();
            $table->timestamps();
            $table->softDeletes();
        });

        Schema::create('tasks', function (Blueprint $table) {
            $table->id();
            $table->foreignId('project_id')->constrained('projects')->cascadeOnDelete();
            $table->string('code', 40)->unique();
            $table->string('title', 200);
            $table->text('description')->nullable();
            $table->unsignedTinyInteger('phase')->default(1)->index();
            $table->string('priority', 24)->default('normal')->index();
            $table->string('status', 32)->default('pending')->index();
            $table->foreignId('assigned_agent_id')->nullable()->constrained('agents')->nullOnDelete();
            $table->foreignId('created_by_agent_id')->nullable()->constrained('agents')->nullOnDelete();
            $table->foreignId('created_by_user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->string('branch_name', 120)->nullable();
            $table->text('acceptance_criteria')->nullable();
            $table->unsignedInteger('iteration_count')->default(0);
            $table->unsignedInteger('max_iterations')->default(5);
            $table->timestamp('due_at')->nullable();
            $table->timestamp('started_at')->nullable();
            $table->timestamp('completed_at')->nullable();
            $table->timestamps();
            $table->softDeletes();

            $table->index(['project_id', 'status']);
        });

        Schema::create('task_dependencies', function (Blueprint $table) {
            $table->id();
            $table->foreignId('task_id')->constrained('tasks')->cascadeOnDelete();
            $table->foreignId('depends_on_task_id')->constrained('tasks')->cascadeOnDelete();
            $table->string('dependency_type', 32)->default('blocks');
            $table->timestamps();

            $table->unique(['task_id', 'depends_on_task_id']);
        });

        Schema::create('task_comments', function (Blueprint $table) {
            $table->id();
            $table->foreignId('task_id')->constrained('tasks')->cascadeOnDelete();
            $table->string('author_type', 16)->default('user');
            $table->foreignId('user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('agent_id')->nullable()->constrained('agents')->nullOnDelete();
            $table->string('comment_type', 32)->default('note');
            $table->text('body');
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('task_comments');
        Schema::dropIfExists('task_dependencies');
        Schema::dropIfExists('tasks');
        Schema::dropIfExists('workspaces');
        Schema::dropIfExists('project_environments');
        Schema::dropIfExists('project_repositories');
        Schema::dropIfExists('projects');
    }
};
