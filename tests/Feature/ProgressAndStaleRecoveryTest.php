<?php

namespace Tests\Feature;

use App\Enums\AgentStatus;
use App\Models\Agent;
use App\Models\AgentRun;
use App\Models\CompanySetting;
use App\Models\Project;
use App\Models\User;
use App\Services\AutonomousWorkflowService;
use App\Services\OrchestratorService;
use App\Services\ProgressEstimator;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class ProgressAndStaleRecoveryTest extends TestCase
{
    use RefreshDatabase;

    private User $director;

    private Project $project;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(DatabaseSeeder::class);
        $this->director = User::factory()->create(['role' => 'human_director', 'is_active' => true]);
        $this->project = app(OrchestratorService::class)->createProjectFromBrief(
            $this->director,
            'Tracker Test App',
            'Simple project brief for progress, ETA, and stale task recovery testing.',
            'normal',
            'laravel-livewire-tailwind',
        );
        CompanySetting::setSecret('telegram_bot_token', 'fake-tg');
        CompanySetting::setSecret('telegram_webhook_secret', 'prog-secret');
        CompanySetting::setValue('telegram_allowed_user_ids', '8002354200');
        CompanySetting::setValue('telegram_auto_dispatch_llm', true, 'integrations', 'boolean');
    }

    public function test_progres_question_routes_deterministically_without_llm_hallucination(): void
    {
        Http::fake(['https://api.telegram.org/*' => Http::response(['ok' => true], 200)]);

        $res = $this->withHeaders(['X-Telegram-Bot-Api-Secret-Token' => 'prog-secret'])
            ->postJson(route('api.telegram.webhook'), [
                'update_id' => 950,
                'message' => [
                    'chat' => ['id' => 8002354200],
                    'from' => ['id' => 8002354200, 'first_name' => 'Sayed'],
                    'text' => 'Progres?',
                ],
            ])->assertOk();

        $reply = (string) $res->json('reply');
        $this->assertStringContainsString('Live DB', $reply);
        $this->assertStringContainsString($this->project->code, $reply);
        $this->assertStringNotContainsString('CUSTOMER:', $reply);
        Http::assertNotSent(fn ($req) => str_contains($req->url(), '/chat/completions'));
    }

    public function test_stale_in_progress_task_auto_recovers_and_advances(): void
    {
        $ceo = Agent::query()->where('slug', 'ceo')->firstOrFail();
        $task = $this->project->tasks()->firstOrFail();
        $task->forceFill(['status' => 'in_progress', 'started_at' => now()->subMinutes(15)])->save();

        Http::fake([
            'https://api.telegram.org/*' => Http::response(['ok' => true], 200),
            '*/chat/completions' => Http::response([
                'choices' => [['message' => ['content' => 'Evaluasi CEO selesai setelah pemulihan otomatis.']]],
                'usage' => ['prompt_tokens' => 15, 'completion_tokens' => 15],
            ], 200),
        ]);

        $res = app(AutonomousWorkflowService::class)->advanceProject($this->project, '8002354200', 1, 'id');
        $this->assertTrue($res['ok']);
        $this->assertSame('stepped', $res['status']);
        $this->assertSame('completed', $task->fresh()->status);
        $this->assertDatabaseHas('project_events', [
            'project_id' => $this->project->id,
            'event_type' => 'task.stale_recovered',
        ]);
    }

    public function test_office_state_exposes_real_eta_progress_and_conversation_messages(): void
    {
        $backend = Agent::query()->where('slug', 'backend-developer')->firstOrFail();
        $frontend = Agent::query()->where('slug', 'frontend-developer')->firstOrFail();

        AgentRun::query()->create([
            'agent_id' => $backend->id,
            'project_id' => $this->project->id,
            'model_config_id' => $backend->model_config_id,
            'status' => 'completed',
            'duration_ms' => 20000,
            'finished_at' => now(),
        ]);

        $backend->forceFill(['status' => AgentStatus::WORKING, 'is_online' => true])->save();
        app(OrchestratorService::class)->sendMessage(
            senderType: 'agent',
            senderUser: null,
            senderAgent: $backend,
            recipientType: 'agent',
            recipientAgent: $frontend,
            eventType: 'task_handoff',
            payload: ['summary' => 'API orders endpoint siap diintegrasikan'],
            project: $this->project,
        );

        $state = $this->actingAs($this->director)->getJson(route('api.office.state'))->assertOk()->json();
        $be = collect($state['agents'])->firstWhere('slug', 'backend-developer');
        $this->assertSame(20, $be['estimated_total_seconds']);
        $this->assertArrayHasKey('eta_remaining_seconds', $be);
        $this->assertArrayHasKey('progress_pct', $state['projects'][0]);

        $handoff = collect($state['recent_handoffs'])->firstWhere('from_slug', 'backend-developer');
        $this->assertNotNull($handoff);
        $this->assertSame('garden', $handoff['location']);
        $this->assertStringContainsString('API orders endpoint', $handoff['message']);

        $this->assertSame('1m 5s', ProgressEstimator::formatDuration(65));
    }
}
