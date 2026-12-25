<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('shared_facilities', function (Blueprint $table) {
            $table->id();
            $table->string('slug', 64)->unique();
            $table->string('name', 100);
            $table->string('label', 64);
            $table->string('route_name', 100);
            $table->text('description')->nullable();
            $table->decimal('position_x', 6, 2)->default(0);
            $table->decimal('position_y', 6, 2)->default(0);
            $table->decimal('position_z', 6, 2)->default(0);
            $table->string('accent_hex', 7)->default('#1E293B');
            $table->unsignedInteger('sort_order')->default(0);
            $table->timestamps();
        });

        Schema::create('company_settings', function (Blueprint $table) {
            $table->id();
            $table->string('setting_key', 100)->unique();
            $table->string('group', 48)->default('general')->index();
            $table->text('value')->nullable();
            $table->string('value_type', 24)->default('string');
            $table->boolean('is_secret')->default(false);
            $table->text('description')->nullable();
            $table->timestamps();
        });

        Schema::table('agents', function (Blueprint $table) {
            $table->foreign('active_task_id')->references('id')->on('tasks')->nullOnDelete();
            $table->foreign('workspace_id')->references('id')->on('workspaces')->nullOnDelete();
        });
    }

    public function down(): void
    {
        Schema::table('agents', function (Blueprint $table) {
            $table->dropForeign(['active_task_id']);
            $table->dropForeign(['workspace_id']);
        });
        Schema::dropIfExists('company_settings');
        Schema::dropIfExists('shared_facilities');
    }
};
