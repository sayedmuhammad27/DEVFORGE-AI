<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('crm_conversations', function (Blueprint $table): void {
            $table->id();
            $table->string('channel', 20)->default('telegram');
            $table->string('external_chat_id', 80)->index();
            $table->foreignId('user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('project_id')->nullable()->constrained('projects')->nullOnDelete();
            $table->string('customer_name', 120)->nullable();
            $table->string('language', 5)->default('id');
            $table->string('status', 32)->default('discovery');
            $table->json('collected_requirements')->nullable();
            $table->text('draft_brief')->nullable();
            $table->string('last_question_key', 60)->nullable();
            $table->timestamp('last_message_at')->nullable();
            $table->timestamps();
        });

        Schema::create('crm_messages', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('conversation_id')->constrained('crm_conversations')->cascadeOnDelete();
            $table->string('sender_type', 20);
            $table->text('body');
            $table->json('metadata')->nullable();
            $table->timestamp('created_at')->useCurrent();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('crm_messages');
        Schema::dropIfExists('crm_conversations');
    }
};
