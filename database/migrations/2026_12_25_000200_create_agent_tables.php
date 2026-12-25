<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('agents', function (Blueprint $table) {
            $table->id();
            $table->string('code', 16)->unique();
            $table->string('slug', 64)->unique();
            $table->string('name', 120);
            $table->string('role_title', 120);
            $table->foreignId('department_id')->constrained('departments')->restrictOnDelete();
            $table->foreignId('model_config_id')->nullable()->constrained('model_configs')->nullOnDelete();
            $table->foreignId('fallback_model_config_id')->nullable()->constrained('model_configs')->nullOnDelete();
            $table->unsignedBigInteger('active_task_id')->nullable()->index();
            $table->unsignedBigInteger('workspace_id')->nullable()->index();
            $table->string('status', 32)->default('OFFLINE')->index();
            $table->boolean('is_online')->default(false)->index();
            $table->string('office_zone', 64)->index();
            $table->string('room_label', 100);
            $table->decimal('position_x', 6, 2)->default(0);
            $table->decimal('position_y', 6, 2)->default(0);
            $table->decimal('position_z', 6, 2)->default(0);
            $table->decimal('desk_rotation', 6, 3)->default(0);
            $table->string('avatar_color', 7)->default('#2563EB');
            $table->text('responsibilities')->nullable();
            $table->text('deliverables')->nullable();
            $table->longText('system_prompt')->nullable();
            $table->unsignedInteger('max_iterations')->default(6);
            $table->timestamp('last_heartbeat_at')->nullable();
            $table->unsignedInteger('sort_order')->default(0);
            $table->timestamps();
            $table->softDeletes();
        });

        Schema::create('agent_skills', function (Blueprint $table) {
            $table->id();
            $table->string('slug', 80)->unique();
            $table->string('name', 120);
            $table->string('category', 64)->index();
            $table->text('description')->nullable();
            $table->string('source_path', 255)->nullable();
            $table->string('version', 40)->nullable();
            $table->boolean('is_verified')->default(false);
            $table->boolean('is_mandatory')->default(false);
            $table->json('metadata')->nullable();
            $table->timestamps();
        });

        Schema::create('agent_skill_assignments', function (Blueprint $table) {
            $table->id();
            $table->foreignId('agent_id')->constrained('agents')->cascadeOnDelete();
            $table->foreignId('agent_skill_id')->constrained('agent_skills')->cascadeOnDelete();
            $table->boolean('is_required')->default(false);
            $table->timestamps();

            $table->unique(['agent_id', 'agent_skill_id']);
        });

        Schema::create('agent_tools', function (Blueprint $table) {
            $table->id();
            $table->string('slug', 80)->unique();
            $table->string('name', 120);
            $table->string('category', 64)->index();
            $table->text('description')->nullable();
            $table->unsignedTinyInteger('authorization_level')->default(1)->index();
            $table->boolean('requires_sandbox')->default(true);
            $table->boolean('is_enabled')->default(true);
            $table->json('config_schema')->nullable();
            $table->timestamps();
        });

        Schema::create('agent_permissions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('agent_id')->constrained('agents')->cascadeOnDelete();
            $table->foreignId('agent_tool_id')->constrained('agent_tools')->cascadeOnDelete();
            $table->unsignedTinyInteger('authorization_level')->default(1);
            $table->boolean('is_allowed')->default(true);
            $table->json('constraints')->nullable();
            $table->timestamps();

            $table->unique(['agent_id', 'agent_tool_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('agent_permissions');
        Schema::dropIfExists('agent_tools');
        Schema::dropIfExists('agent_skill_assignments');
        Schema::dropIfExists('agent_skills');
        Schema::dropIfExists('agents');
    }
};
