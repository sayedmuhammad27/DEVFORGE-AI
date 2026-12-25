<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('departments', function (Blueprint $table) {
            $table->id();
            $table->string('code', 32)->unique();
            $table->string('slug', 64)->unique();
            $table->string('name', 100);
            $table->text('description')->nullable();
            $table->string('zone_key', 64)->index();
            $table->string('accent_hex', 7)->default('#2563EB');
            $table->unsignedInteger('sort_order')->default(0);
            $table->timestamps();
        });

        Schema::create('model_providers', function (Blueprint $table) {
            $table->id();
            $table->string('slug', 64)->unique();
            $table->string('name', 100);
            $table->string('driver', 40)->index();
            $table->string('base_url', 255)->nullable();
            // Stored with Laravel encrypted cast; never serialized to views or logs.
            $table->text('encrypted_api_key')->nullable();
            $table->boolean('is_local')->default(false);
            $table->unsignedInteger('rate_limit_rpm')->nullable();
            $table->string('status', 32)->default('unconfigured')->index();
            $table->timestamp('last_checked_at')->nullable();
            $table->text('notes')->nullable();
            $table->timestamps();
            $table->softDeletes();
        });

        Schema::create('model_configs', function (Blueprint $table) {
            $table->id();
            $table->foreignId('provider_id')->constrained('model_providers')->cascadeOnDelete();
            $table->string('slug', 80)->unique();
            $table->string('name', 120);
            $table->string('model_name', 120);
            $table->string('endpoint_override', 255)->nullable();
            $table->unsignedInteger('context_window')->default(128000);
            $table->decimal('temperature', 3, 2)->nullable()->default(0.20);
            $table->unsignedInteger('max_tokens')->default(4096);
            $table->decimal('input_cost_per_1k', 10, 6)->default(0);
            $table->decimal('output_cost_per_1k', 10, 6)->default(0);
            $table->decimal('monthly_budget_usd', 10, 2)->nullable();
            $table->foreignId('fallback_model_config_id')->nullable()->constrained('model_configs')->nullOnDelete();
            $table->string('status', 32)->default('active')->index();
            $table->timestamps();
            $table->softDeletes();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('model_configs');
        Schema::dropIfExists('model_providers');
        Schema::dropIfExists('departments');
    }
};
