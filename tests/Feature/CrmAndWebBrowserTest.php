<?php

namespace Tests\Feature;

use App\Models\Agent;
use App\Models\CompanySetting;
use App\Models\CrmConversation;
use App\Models\Project;
use App\Models\User;
use App\Services\FigcraftService;
use App\Services\ModelGateway;
use App\Services\WebResearchService;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class CrmAndWebBrowserTest extends TestCase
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

        CompanySetting::setSecret('telegram_bot_token', 'fake-local-tg-token');
        CompanySetting::setSecret('telegram_webhook_secret', 'hook-secret-crm');
        CompanySetting::setValue('telegram_allowed_user_ids', '8002354200');
        CompanySetting::setValue('telegram_auto_dispatch_llm', true, 'integrations', 'boolean');
    }

    public function test_crm_agent_exists_with_least_privilege_and_all_agents_have_web_browser_tools(): void
    {
        $crm = Agent::query()->where('slug', 'customer-relations-manager')->firstOrFail();
        $this->assertSame('DF-13', $crm->code);
        $this->assertSame('front-office', $crm->office_zone);
        $this->assertTrue($crm->canUseTool('read_file'));
        $this->assertTrue($crm->canUseTool('send_message'));
        $this->assertTrue($crm->canUseTool('web_search'));
        $this->assertTrue($crm->canUseTool('web_browse'));
        $this->assertFalse($crm->canUseTool('write_file'));
        $this->assertFalse($crm->canUseTool('deploy_production'));
        $this->assertFalse($crm->canUseTool('create_task'));

        $allHaveWeb = Agent::query()->get()->every(
            fn (Agent $a): bool => $a->canUseTool('web_search') && $a->canUseTool('web_browse')
        );
        $this->assertTrue($allHaveWeb, 'All 13 agents must have web_search and web_browse permissions.');
    }

    public function test_telegram_natural_chat_routes_to_crm_with_memory_and_never_creates_accidental_project(): void
    {
        $crmTurn1 = '<think>Customer is greeting and asking about process.</think>' . json_encode([
            'reply' => 'Halo! Selamat datang di DEVFORGE AI. Boleh ceritakan tujuan utama proyek yang ingin Anda buat?',
            'language' => 'id',
            'intent' => 'gather_requirements',
            'requirements_update' => ['goal' => ''],
            'ready_to_submit' => false,
            'draft_brief' => '',
            'last_question_key' => 'goal',
            'meeting_topic' => '',
        ]);

        $crmTurn2 = json_encode([
            'reply' => 'Siap, untuk sistem klinik dengan booking online, saya sudah merangkum briefnya. Saya kirimkan ke CEO sekarang ya.',
            'language' => 'id',
            'intent' => 'submit_brief',
            'requirements_update' => [
                'project_name' => 'Portal Klinik Sehat',
                'goal' => 'Mempermudah pasien booking jadwal dokter online',
                'features' => 'Booking dokter, antrean pasien, notifikasi',
                'target_users' => 'Pasien dan admin klinik',
                'priority' => 'high',
            ],
            'ready_to_submit' => true,
            'draft_brief' => 'Portal Klinik Sehat: aplikasi Laravel untuk booking jadwal dokter, antrean pasien, dan notifikasi otomatis.',
            'last_question_key' => '',
            'meeting_topic' => '',
        ]);

        $ceoEval = 'Brief layak dilanjutkan ke perencanaan oleh Project Manager.';

        Http::fake([
            'https://api.telegram.org/*' => Http::response(['ok' => true], 200),
            '*/chat/completions' => Http::sequence()
                ->push(['choices' => [['message' => ['content' => $crmTurn1]]], 'usage' => ['prompt_tokens' => 40, 'completion_tokens' => 30]], 200)
                ->push(['choices' => [['message' => ['content' => $crmTurn2]]], 'usage' => ['prompt_tokens' => 50, 'completion_tokens' => 40]], 200)
                ->push(['choices' => [['message' => ['content' => $ceoEval]]], 'usage' => ['prompt_tokens' => 30, 'completion_tokens' => 20]], 200),
        ]);

        $headers = ['X-Telegram-Bot-Api-Secret-Token' => 'hook-secret-crm'];

        // Turn 1: casual Indonesian question MUST NOT create a fake project.
        $r1 = $this->withHeaders($headers)->postJson(route('api.telegram.webhook'), [
            'update_id' => 701,
            'message' => ['chat' => ['id' => 8002354200], 'from' => ['id' => 8002354200, 'first_name' => 'Sayed'], 'text' => 'Halo, saya mau tanya dulu gimana alur pengerjaan proyek di sini?'],
        ])->assertOk();

        $this->assertSame(0, Project::query()->count());
        $this->assertStringNotContainsString('<think>', (string) $r1->json('reply'));
        $this->assertStringContainsString('tujuan utama', (string) $r1->json('reply'));

        // Turn 2: customer shares details & confirms submit -> CRM submits strictly to CEO.
        $r2 = $this->withHeaders($headers)->postJson(route('api.telegram.webhook'), [
            'update_id' => 702,
            'message' => ['chat' => ['id' => 8002354200], 'from' => ['id' => 8002354200, 'first_name' => 'Sayed'], 'text' => 'Buatkan Portal Klinik Sehat untuk booking dokter dan kirim ke CEO sekarang.'],
        ])->assertOk();

        $this->assertSame(1, Project::query()->count());
        $project = Project::query()->firstOrFail();
        $this->assertSame('Portal Klinik Sehat', $project->name);
        $this->assertDatabaseHas('agent_messages', ['project_id' => $project->id, 'event_type' => 'crm_brief_submission']);

        $conv = CrmConversation::query()->firstOrFail();
        $this->assertSame($project->id, $conv->project_id);
        $this->assertSame('active_project', $conv->status);
        $this->assertCount(4, $conv->messages);
        $this->assertStringContainsString($project->code, (string) $r2->json('reply'));
    }

    public function test_crm_web_inbox_renders_and_handles_plain_prose_fallback(): void
    {
        Http::fake([
            '*/chat/completions' => Http::response([
                'choices' => [['message' => ['content' => '<think>internal note</think>Halo, senang bertemu Anda! Fitur utama apa yang paling dibutuhkan?']]],
                'usage' => ['prompt_tokens' => 25, 'completion_tokens' => 20],
            ], 200),
        ]);

        $this->actingAs($this->director)->get(route('crm.index'))->assertOk();
        $conv = CrmConversation::query()->firstOrFail();

        $this->actingAs($this->director)->post(route('crm.send', $conv), [
            'message' => 'Halo, saya butuh bantuan merancang web company profile.',
        ])->assertRedirect();

        $latest = $conv->fresh()->messages()->reorder('id', 'desc')->firstOrFail();
        $this->assertSame('crm', $latest->sender_type);
        $this->assertStringNotContainsString('<think>', $latest->body);
        $this->assertStringContainsString('Fitur utama apa', $latest->body);
    }

    public function test_question_never_creates_project_even_if_small_model_guesses_submit_intent(): void
    {
        $hallucinatedSubmit = json_encode([
            'reply' => 'Baik, apakah Anda ingin fitur laporan PDF juga?',
            'language' => 'id',
            'intent' => 'submit_brief',
            'requirements_update' => ['goal' => 'Aplikasi kasir sederhana'],
            'ready_to_submit' => true,
            'draft_brief' => 'Draft brief aplikasi kasir sederhana.',
        ]);

        Http::fake([
            'https://api.telegram.org/*' => Http::response(['ok' => true], 200),
            '*/chat/completions' => Http::response([
                'choices' => [['message' => ['content' => $hallucinatedSubmit]]],
                'usage' => ['prompt_tokens' => 20, 'completion_tokens' => 15],
            ], 200),
        ]);

        $this->withHeaders(['X-Telegram-Bot-Api-Secret-Token' => 'hook-secret-crm'])
            ->postJson(route('api.telegram.webhook'), [
                'update_id' => 799,
                'message' => ['chat' => ['id' => 8002354200], 'from' => ['id' => 8002354200, 'first_name' => 'Sayed'], 'text' => 'Kalau buat aplikasi kasir biasa kira-kira butuh fitur apa saja ya?'],
            ])->assertOk();

        $this->assertSame(0, Project::query()->count());
        $this->assertSame('brief_ready', CrmConversation::query()->firstOrFail()->status);
    }

    public function test_web_research_service_blocks_ssrf_and_model_gateway_runs_search_tool_loop(): void
    {
        $web = app(WebResearchService::class);
        $this->assertFalse($web->fetchPage('http://127.0.0.1:8000/secret')['ok']);
        $this->assertFalse($web->fetchPage('http://localhost/admin')['ok']);
        $this->assertFalse($web->fetchPage('http://169.254.169.254/latest/meta-data/')['ok']);
        $this->assertFalse($web->fetchPage('file:///etc/passwd')['ok']);

        Http::fake([
            'https://html.duckduckgo.com/html/' => Http::response(
                '<div class="result"><a class="result__a" href="https://laravel.com/docs/12.x">Laravel 12 Docs</a><div class="result__snippet">Official Laravel 12 documentation.</div></div>',
                200
            ),
            '*/chat/completions' => Http::sequence()
                ->push(['choices' => [['message' => ['content' => '[WEB_SEARCH]: Laravel 12 release docs']]], 'usage' => ['prompt_tokens' => 20, 'completion_tokens' => 10]], 200)
                ->push(['choices' => [['message' => ['content' => 'According to Laravel 12 Docs (laravel.com/docs/12.x), it is the official documentation.']]], 'usage' => ['prompt_tokens' => 45, 'completion_tokens' => 22]], 200),
        ]);

        $ba = Agent::query()->where('slug', 'business-analyst')->firstOrFail();
        $res = app(ModelGateway::class)->invoke($ba, 'Find official Laravel 12 docs URL.');

        $this->assertTrue($res['ok']);
        $this->assertStringContainsString('laravel.com/docs/12.x', (string) $res['content']);
        $this->assertDatabaseHas('audit_logs', ['action' => 'web.search', 'agent_id' => $ba->id]);
    }

    public function test_figcraft_service_reports_honest_local_cli_status(): void
    {
        $status = app(FigcraftService::class)->status();
        $expected = is_file('D:\\Art Craft\\FigCraft\\figcraft-cli.exe');
        $this->assertSame($expected, $status['cli_ready']);
    }
}
