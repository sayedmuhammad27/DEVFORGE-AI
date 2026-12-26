<?php

namespace Tests\Feature;

use App\Enums\AuthorizationLevel;
use App\Models\Agent;
use App\Models\Approval;
use App\Models\CompanySetting;
use App\Models\DesignSketch;
use App\Models\Project;
use App\Models\User;
use App\Services\ApprovalEngine;
use App\Services\AutonomousWorkflowService;
use App\Services\OfficeActivityService;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class AutonomousWorkflowTest extends TestCase
{
    use RefreshDatabase;

    private User $director;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(DatabaseSeeder::class);
        $this->director = User::factory()->create([
            'role' => 'human_director',
            'is_active' => true,
        ]);

        CompanySetting::setSecret('telegram_bot_token', 'fake-tg-token');
        CompanySetting::setSecret('telegram_webhook_secret', 'hook-secret-auto');
        CompanySetting::setSecret('workflow_tick_secret', 'tick-secret-999');
        CompanySetting::setValue('telegram_allowed_user_ids', '8002354200');
        CompanySetting::setValue('telegram_auto_dispatch_llm', true, 'integrations', 'boolean');
    }

    public function test_full_auto_project_ceo_eval_and_pm_plan_from_telegram(): void
    {
        Http::fake([
            'https://api.telegram.org/*' => Http::response(['ok' => true], 200),
            '*/chat/completions' => Http::response([
                'choices' => [['message' => ['content' => 'Proyek layak dijalankan dengan fokus MVP kasir dan audit stok.']]],
                'usage' => ['prompt_tokens' => 40, 'completion_tokens' => 25],
            ], 200),
        ]);

        $res = $this->withHeaders(['X-Telegram-Bot-Api-Secret-Token' => 'hook-secret-auto'])
            ->postJson(route('api.telegram.webhook'), [
                'update_id' => 101,
                'message' => [
                    'chat' => ['id' => 8002354200],
                    'from' => ['id' => 8002354200],
                    'text' => "/proyek SmartPOS Mini\n\nAplikasi kasir dengan fitur keranjang, diskon, dan laporan harian.",
                ],
            ])->assertOk();

        $this->assertSame('processed', $res->json('status'));
        $project = Project::query()->firstOrFail();
        $this->assertSame('SmartPOS Mini', $project->name);
        $this->assertNotNull($project->ceo_authorized_at);
        $this->assertSame('8002354200', $project->telegram_chat_id);
        $this->assertSame('8002354200', CompanySetting::getValue('telegram_director_chat_id'));
        $this->assertDatabaseHas('artifacts', ['project_id' => $project->id, 'type' => 'executive_report']);
        $this->assertSame(11, $project->tasks()->count());
        $this->assertStringContainsString('10 task', (string) $res->json('reply'));
    }

    public function test_advance_project_generates_llm_wireframe_and_sends_backend_to_server_room(): void
    {
        $wireframeJson = json_encode([
            'summary' => 'Dark obsidian cashier layout optimized for fast keyboard checkout.',
            'palette' => [
                'bg' => '#0B0C10',
                'surface' => '#161922',
                'text' => '#F4F4F5',
                'muted' => '#A1A1AA',
                'accent' => '#FB923C',
            ],
            'typography' => ['heading' => 'Plus Jakarta Sans', 'body' => 'Plus Jakarta Sans'],
            'components' => ['Cart Table', 'Barcode Input', 'Pay CTA'],
            'blocks' => [
                ['x' => 16, 'y' => 16, 'w' => 608, 'h' => 42, 'label' => 'POS Header', 'tone' => 'dark'],
                ['x' => 16, 'y' => 72, 'w' => 380, 'h' => 272, 'label' => 'Product Grid', 'tone' => 'panel'],
                ['x' => 412, 'y' => 72, 'w' => 212, 'h' => 272, 'label' => 'Cart & Checkout', 'tone' => 'accent'],
            ],
        ]);

        Http::fake([
            'https://api.telegram.org/*' => Http::response(['ok' => true], 200),
            '*/chat/completions' => Http::sequence()
                ->push(['choices' => [['message' => ['content' => $wireframeJson]]], 'usage' => ['prompt_tokens' => 50, 'completion_tokens' => 90]], 200)
                ->push(['choices' => [['message' => ['content' => 'Backend order service and inventory deduction endpoints ready.']]], 'usage' => ['prompt_tokens' => 40, 'completion_tokens' => 30]], 200),
        ]);

        $project = Project::query()->create([
            'code' => 'DF-PRJ-A01',
            'name' => 'SmartPOS',
            'slug' => 'smartpos',
            'brief' => 'Fast cashier checkout with inventory deduction.',
            'stack' => 'laravel-livewire-tailwind',
            'phase' => 5,
            'status' => 'design',
            'auto_mode' => true,
            'telegram_chat_id' => '8002354200',
            'ceo_authorized_at' => now(),
            'created_by' => $this->director->id,
        ]);

        $uiux = Agent::query()->where('slug', 'ui-ux-designer')->firstOrFail();
        $backend = Agent::query()->where('slug', 'backend-developer')->firstOrFail();

        $t1 = $project->tasks()->create([
            'code' => 'DF-PRJ-A01-T01',
            'title' => 'Create POS UI wireframe',
            'phase' => 5,
            'status' => 'queued',
            'assigned_agent_id' => $uiux->id,
        ]);
        $t2 = $project->tasks()->create([
            'code' => 'DF-PRJ-A01-T02',
            'title' => 'Implement checkout service',
            'phase' => 6,
            'status' => 'queued',
            'assigned_agent_id' => $backend->id,
        ]);
        $t2->dependencies()->attach($t1->id, ['dependency_type' => 'blocks']);

        $workflow = app(AutonomousWorkflowService::class);
        $r1 = $workflow->advanceProject($project, '8002354200', 1, 'id');
        $this->assertSame('stepped', $r1['status']);
        $sketch = DesignSketch::query()->where('project_id', $project->id)->firstOrFail();
        $this->assertSame('llm_ui_ux_pro_max', data_get($sketch->canvas_data, 'layout_source'));
        if (is_file('D:\\Art Craft\\FigCraft\\figcraft-cli.exe')) {
            $this->assertSame('figcraft_local', $sketch->source_mode);
            $this->assertStringEndsWith('.figcraft', (string) $sketch->figcraft_ref);
        }
        $this->assertSame('#FB923C', data_get($sketch->canvas_data, 'palette.accent'));
        $this->assertSame('Plus Jakarta Sans', data_get($sketch->canvas_data, 'typography.heading'));

        $r2 = $workflow->advanceProject($project, '8002354200', 1, 'id');
        $this->assertSame('stepped', $r2['status']);
        $this->assertSame('server_room', $backend->fresh()->effectiveActivityLocation());
    }

    public function test_llm_wireframe_malformed_json_falls_back_honestly(): void
    {
        Http::fake([
            '*/chat/completions' => Http::response([
                'choices' => [['message' => ['content' => 'Not valid JSON at all.']]],
                'usage' => ['prompt_tokens' => 10, 'completion_tokens' => 10],
            ], 200),
        ]);

        $sketch = app(OfficeActivityService::class)->createDesignSketch(null, 'Fallback Test', 'Draft notes', null, $this->director, true);
        $this->assertSame('wireframe_draft', data_get($sketch->canvas_data, 'layout_source'));
        $this->assertStringContainsString('Fallback structural draft', $sketch->summary);
    }

    public function test_ai_suggestion_pauses_and_natural_reply_resumes(): void
    {
        Http::fake([
            'https://api.telegram.org/*' => Http::response(['ok' => true], 200),
            '*/chat/completions' => Http::sequence()
                ->push(['choices' => [['message' => ['content' => "Rekomendasi arsitektur monolith Laravel.\n[SARAN]: Apakah login perlu OTP WhatsApp atau cukup email dan password?"]]], 'usage' => ['prompt_tokens' => 30, 'completion_tokens' => 25]], 200)
                ->push(['choices' => [['message' => ['content' => 'Revisi diterima: autentikasi menggunakan email dan password standar tanpa OTP.']]], 'usage' => ['prompt_tokens' => 30, 'completion_tokens' => 20]], 200),
        ]);

        $headers = ['X-Telegram-Bot-Api-Secret-Token' => 'hook-secret-auto'];

        $this->withHeaders($headers)->postJson(route('api.telegram.webhook'), [
            'update_id' => 201,
            'message' => ['chat' => ['id' => 8002354200], 'from' => ['id' => 8002354200], 'text' => '/proyek Portal Klinik | Sistem booking dokter dan antrean pasien'],
        ])->assertOk();

        $project = Project::query()->firstOrFail();
        $this->assertTrue($project->awaiting_director_input);
        $this->assertStringContainsString('OTP', (string) $project->pending_question);

        $reply = $this->withHeaders($headers)->postJson(route('api.telegram.webhook'), [
            'update_id' => 202,
            'message' => ['chat' => ['id' => 8002354200], 'from' => ['id' => 8002354200], 'text' => 'ubah saja, cukup email dan password tanpa OTP'],
        ])->assertOk();

        $project->refresh();
        $this->assertFalse($project->awaiting_director_input);
        $this->assertDatabaseHas('agent_memories', ['project_id' => $project->id]);
        $this->assertStringContainsString('Arahan Anda', (string) $reply->json('reply'));
    }

    public function test_natural_language_approval_guards_level_3_strictly(): void
    {
        Http::fake([
            'https://api.telegram.org/*' => Http::response(['ok' => true], 200),
            '*/chat/completions' => Http::response([
                'choices' => [['message' => ['content' => 'Deploy produksi akan mengaktifkan rilis baru bagi pengguna.']]],
                'usage' => ['prompt_tokens' => 20, 'completion_tokens' => 20],
            ], 200),
        ]);

        $project = Project::query()->create([
            'code' => 'DF-PRJ-L03',
            'name' => 'Billing Core',
            'slug' => 'billing-core',
            'brief' => 'Invoice generation and payment tracking.',
            'auto_mode' => false,
            'created_by' => $this->director->id,
        ]);

        $approval = app(ApprovalEngine::class)->requestApproval(
            'deploy_production',
            AuthorizationLevel::HUMAN_CONTROLLED,
            'Deploy DF-PRJ-L03 to production',
            'Promote tested build to production.',
            $project,
            null,
            Agent::query()->where('slug', 'devops-engineer')->first(),
        );

        $headers = ['X-Telegram-Bot-Api-Secret-Token' => 'hook-secret-auto'];

        // Question must NOT approve Level 3.
        $resQ = $this->withHeaders($headers)->postJson(route('api.telegram.webhook'), [
            'update_id' => 301,
            'message' => ['chat' => ['id' => 8002354200], 'from' => ['id' => 8002354200], 'text' => 'hmm aman gak ya kalau deploy sekarang?'],
        ])->assertOk();
        $this->assertSame('pending', $approval->fresh()->status);
        $this->assertStringContainsString('MENUNGGU', (string) $resQ->json('reply'));

        // Hedged reply must NOT approve Level 3.
        $this->withHeaders($headers)->postJson(route('api.telegram.webhook'), [
            'update_id' => 302,
            'message' => ['chat' => ['id' => 8002354200], 'from' => ['id' => 8002354200], 'text' => 'ok mungkin nanti'],
        ])->assertOk();
        $this->assertSame('pending', $approval->fresh()->status);

        // Explicit confirmation approves Level 3.
        $resOk = $this->withHeaders($headers)->postJson(route('api.telegram.webhook'), [
            'update_id' => 303,
            'message' => ['chat' => ['id' => 8002354200], 'from' => ['id' => 8002354200], 'text' => 'setuju deploy produksi'],
        ])->assertOk();
        $this->assertSame('approved', $approval->fresh()->status);
        $this->assertStringContainsString('DISETUJUI', (string) $resOk->json('reply'));
    }

    public function test_template_active_work_tick_endpoint_and_brief_not_stolen_by_design_feedback(): void
    {
        Http::fake([
            'https://api.telegram.org/*' => Http::response(['ok' => true], 200),
            '*/chat/completions' => Http::response([
                'choices' => [['message' => ['content' => 'Evaluasi CEO otomatis selesai untuk uji workflow tick.']]],
                'usage' => ['prompt_tokens' => 20, 'completion_tokens' => 15],
            ], 200),
        ]);

        $headers = ['X-Telegram-Bot-Api-Secret-Token' => 'hook-secret-auto'];

        $tpl = $this->withHeaders($headers)->postJson(route('api.telegram.webhook'), [
            'update_id' => 401,
            'message' => ['chat' => ['id' => 8002354200], 'from' => ['id' => 8002354200], 'text' => '/template'],
        ])->assertOk();
        $this->assertStringContainsString('@reviewer', (string) $tpl->json('reply'));
        $this->assertStringContainsString('@uiux', (string) $tpl->json('reply'));

        $active = $this->withHeaders($headers)->postJson(route('api.telegram.webhook'), [
            'update_id' => 402,
            'message' => ['chat' => ['id' => 8002354200], 'from' => ['id' => 8002354200], 'text' => 'lagi ngapain sekarang?'],
        ])->assertOk();
        $this->assertStringContainsString('Aktivitas Tim DEVFORGE AI', (string) $active->json('reply'));

        // Open sketch exists, but a new project brief via /proyek mentioning "tampilan" creates a project instead of stealing as design feedback.
        app(OfficeActivityService::class)->createDesignSketch(null, 'Old Draft', 'Notes', null, $this->director, false);
        CompanySetting::setValue('telegram_auto_dispatch_llm', false, 'integrations', 'boolean');

        $this->withHeaders($headers)->postJson(route('api.telegram.webhook'), [
            'update_id' => 403,
            'message' => ['chat' => ['id' => 8002354200], 'from' => ['id' => 8002354200], 'text' => '/proyek Toko Kue | Aplikasi toko kue dengan tampilan dark modern dan checkout cepat'],
        ])->assertOk();
        $this->assertSame(1, Project::query()->count());

        // Workflow tick endpoint validates secret.
        $this->postJson(route('api.workflow.tick'))->assertStatus(403);
        $this->withHeaders(['X-Workflow-Secret' => 'wrong'])->postJson(route('api.workflow.tick'))->assertStatus(403);
        $this->withHeaders(['X-Workflow-Secret' => 'tick-secret-999'])->postJson(route('api.workflow.tick'))->assertOk();
    }

    public function test_model_gateway_walks_multihop_fallback_chain_and_lanjut_retries_failed_task(): void
    {
        $provider = \App\Models\ModelProvider::query()->where('slug', 'ollama')->firstOrFail();

        $m3 = \App\Models\ModelConfig::query()->create([
            'provider_id' => $provider->id,
            'name' => 'Fallback Hop 3',
            'slug' => 'hop-3',
            'model_name' => 'hop-3:latest',
            'max_tokens' => 512,
            'status' => 'active',
        ]);
        $m2 = \App\Models\ModelConfig::query()->create([
            'provider_id' => $provider->id,
            'name' => 'Fallback Hop 2',
            'slug' => 'hop-2',
            'model_name' => 'hop-2:latest',
            'max_tokens' => 512,
            'fallback_model_config_id' => $m3->id,
            'status' => 'active',
        ]);
        $m1 = \App\Models\ModelConfig::query()->create([
            'provider_id' => $provider->id,
            'name' => 'Primary Hop 1',
            'slug' => 'hop-1',
            'model_name' => 'hop-1:latest',
            'max_tokens' => 512,
            'fallback_model_config_id' => $m2->id,
            'status' => 'active',
        ]);

        $ba = Agent::query()->where('slug', 'business-analyst')->firstOrFail();
        $ba->forceFill(['model_config_id' => $m1->id, 'fallback_model_config_id' => null])->save();

        Http::fake([
            'https://api.telegram.org/*' => Http::response(['ok' => true], 200),
            '*/chat/completions' => Http::sequence()
                ->push(['error' => ['message' => 'rate limited']], 429)
                ->push(['error' => ['message' => 'upstream overloaded']], 503)
                ->push([
                    'choices' => [['message' => ['content' => 'BRD & SRS lengkap berhasil dibuat melalui fallback hop 3.']]],
                    'usage' => ['prompt_tokens' => 25, 'completion_tokens' => 20],
                ], 200),
        ]);

        $project = Project::query()->create([
            'code' => 'DF-PRJ-FB1',
            'name' => 'Retry Test',
            'slug' => 'retry-test',
            'brief' => 'Verify multi-hop fallback and failed task retry.',
            'auto_mode' => true,
            'ceo_authorized_at' => now(),
            'telegram_chat_id' => '8002354200',
            'created_by' => $this->director->id,
        ]);

        $task = $project->tasks()->create([
            'code' => 'DF-PRJ-FB1-T02',
            'title' => 'Author BRD and SRS',
            'phase' => 3,
            'status' => 'failed',
            'assigned_agent_id' => $ba->id,
        ]);

        $res = $this->withHeaders(['X-Telegram-Bot-Api-Secret-Token' => 'hook-secret-auto'])
            ->postJson(route('api.telegram.webhook'), [
                'update_id' => 501,
                'message' => ['chat' => ['id' => 8002354200], 'from' => ['id' => 8002354200], 'text' => '/lanjut'],
            ])->assertOk();

        $this->assertSame('completed', $task->fresh()->status);
        $this->assertStringContainsString('hop-3:latest', (string) $res->json('reply'));
    }

    public function test_duplicate_already_answered_escalation_question_is_suppressed_and_stripped_from_downstream_context(): void
    {
        $question = 'Apakah sistem POS web ini harus diintegrasikan dengan sistem e-commerce?';

        Http::fake([
            'https://api.telegram.org/*' => Http::response(['ok' => true], 200),
            '*/chat/completions' => Http::sequence()
                ->push(['choices' => [['message' => ['content' => "[PERLU KEPUTUSAN]: {$question}"]]], 'usage' => ['prompt_tokens' => 20, 'completion_tokens' => 15]], 200)
                ->push(['choices' => [['message' => ['content' => 'Schema users, products, orders siap dan tidak memakai integrasi e-commerce.']]], 'usage' => ['prompt_tokens' => 25, 'completion_tokens' => 20]], 200),
        ]);

        $project = Project::query()->create([
            'code' => 'DF-PRJ-DUP',
            'name' => 'SMARTPOS Dup Guard',
            'slug' => 'smartpos-dup-guard',
            'brief' => 'Standalone web POS system.',
            'auto_mode' => true,
            'ceo_authorized_at' => now(),
            'telegram_chat_id' => '8002354200',
            'created_by' => $this->director->id,
        ]);

        \App\Models\AgentMemory::query()->create([
            'project_id' => $project->id,
            'scope' => 'project',
            'memory_key' => 'director_answer:1',
            'content' => "Question: {$question}\nDirector reply: Tidak perlu integrasi e-commerce dulu.",
            'source_type' => 'user',
            'source_id' => $this->director->id,
        ]);

        $db = Agent::query()->where('slug', 'database-engineer')->firstOrFail();
        $be = Agent::query()->where('slug', 'backend-developer')->firstOrFail();

        $t1 = $project->tasks()->create(['code' => 'DF-PRJ-DUP-T05', 'title' => 'Schema design', 'phase' => 6, 'status' => 'queued', 'assigned_agent_id' => $db->id]);
        $t2 = $project->tasks()->create(['code' => 'DF-PRJ-DUP-T06', 'title' => 'Backend endpoints', 'phase' => 6, 'status' => 'queued', 'assigned_agent_id' => $be->id]);
        $t2->dependencies()->attach($t1->id, ['dependency_type' => 'blocks']);

        $workflow = app(AutonomousWorkflowService::class);
        $r1 = $workflow->advanceProject($project, '8002354200', 1, 'id');
        $this->assertSame('stepped', $r1['status']);
        $this->assertFalse($project->fresh()->awaiting_director_input);
        $this->assertSame('completed', $t1->fresh()->status);
        $this->assertDatabaseHas('artifacts', ['project_id' => $project->id, 'type' => 'clarification_request']);

        $r2 = $workflow->advanceProject($project, '8002354200', 1, 'id');
        $this->assertSame('stepped', $r2['status']);
        $this->assertSame('completed', $t2->fresh()->status);
    }
}
