<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('projects', function (Blueprint $table): void {
            $table->boolean('auto_mode')->default(true)->after('priority');
            $table->string('telegram_chat_id', 64)->nullable()->after('auto_mode');
            $table->boolean('awaiting_director_input')->default(false)->after('telegram_chat_id');
            $table->text('pending_question')->nullable()->after('awaiting_director_input');
            $table->foreignId('pending_question_agent_id')->nullable()->after('pending_question')->constrained('agents')->nullOnDelete();
        });
    }

    public function down(): void
    {
        Schema::table('projects', function (Blueprint $table): void {
            $table->dropConstrainedForeignId('pending_question_agent_id');
            $table->dropColumn([
                'auto_mode',
                'telegram_chat_id',
                'awaiting_director_input',
                'pending_question',
            ]);
        });
    }
};
