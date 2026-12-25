<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('agents', function (Blueprint $table): void {
            $table->string('activity_location', 40)->default('desk')->after('room_label');
            $table->string('activity_note', 200)->nullable()->after('activity_location');
            $table->timestamp('activity_until')->nullable()->after('activity_note');
            $table->unsignedBigInteger('meeting_id')->nullable()->after('activity_until');
            $table->index('activity_location');
        });

        Schema::create('office_meetings', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('project_id')->nullable()->constrained('projects')->nullOnDelete();
            $table->string('title', 180);
            $table->text('topic')->nullable();
            $table->json('participant_slugs');
            $table->string('status', 30)->default('active')->index();
            $table->foreignId('started_by_user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('started_at')->useCurrent();
            $table->timestamp('ended_at')->nullable();
            $table->timestamps();
        });

        Schema::create('design_sketches', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('project_id')->nullable()->constrained('projects')->nullOnDelete();
            $table->foreignId('agent_id')->nullable()->constrained('agents')->nullOnDelete();
            $table->string('title', 180);
            $table->text('summary');
            $table->json('canvas_data');
            $table->string('source_mode', 30)->default('wireframe_draft');
            $table->string('figcraft_ref', 255)->nullable();
            $table->unsignedInteger('version')->default(1);
            $table->string('status', 30)->default('draft')->index();
            $table->timestamps();
        });

        Schema::create('design_feedback', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('design_sketch_id')->constrained('design_sketches')->cascadeOnDelete();
            $table->foreignId('user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->string('author_type', 20)->default('director');
            $table->string('author_name', 120);
            $table->text('comment');
            $table->string('action_requested', 30)->default('revise');
            $table->timestamps();
        });

        Schema::create('telegram_messages', function (Blueprint $table): void {
            $table->id();
            $table->bigInteger('telegram_update_id')->nullable()->unique();
            $table->string('chat_id', 64)->index();
            $table->string('from_user_id', 64)->nullable()->index();
            $table->string('direction', 10)->default('in');
            $table->json('tagged_slugs')->nullable();
            $table->text('raw_text');
            $table->text('reply_text')->nullable();
            $table->foreignId('project_id')->nullable()->constrained('projects')->nullOnDelete();
            $table->string('status', 20)->default('processed');
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('telegram_messages');
        Schema::dropIfExists('design_feedback');
        Schema::dropIfExists('design_sketches');
        Schema::dropIfExists('office_meetings');

        Schema::table('agents', function (Blueprint $table): void {
            $table->dropIndex(['activity_location']);
            $table->dropColumn(['activity_location', 'activity_note', 'activity_until', 'meeting_id']);
        });
    }
};
