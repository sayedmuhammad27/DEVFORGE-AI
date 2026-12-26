<?php

namespace Tests\Feature;

use App\Models\Agent;
use App\Models\AgentRun;
use App\Models\AuditLog;
use App\Models\CompanySetting;
use App\Models\DesignSketch;
use App\Models\Project;
use App\Models\User;
use App\Services\GitHubService;
use App\Services\OrchestratorService;
use App\Services\ProjectCodeService;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class LiveWorkAndGitHubTest extends TestCase
{
    use RefreshDatabase;

    private User $director;

    private Project $project;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(DatabaseSeeder::class);
        $this->director = User::factory()->create([
            'role' => 'human_director',
            'is_active' => true,
        ]);
        $this->project = app(OrchestratorService::class)->createProjectFromBrief(
            $this->director,
            'Kopi Kita Cashier Test',
            'Simple coffee shop cashier web app with menu, cart total, and daily sales summary.',
            'high',
            'html-css-js',
        );
    }

    protected function tearDown(): void
    {
        $dir = app(ProjectCodeService::class)->projectDir($this->project);
        if (File::isDirectory($dir)) {
            if (PHP_OS_FAMILY === 'Windows') {
                (new \Symfony\Component\Process\Process(['cmd', '/c', 'rmdir', '/s', '/q', $dir]))->run();
            } else {
                File::deleteDirectory($dir);
            }
        }
        parent::tearDown();
    }

    public function test_project_code_service_writes_safe_files_blocks_traversal_and_inlines_preview(): void
    {
        $code = app(ProjectCodeService::class);
        $markdown = implode("\n\n", [
            "Here is your app:\n```html:index.html\n<!DOCTYPE html><html><head><link rel=\"stylesheet\" href=\"./styles.css\"></head><body><h1>Kopi Kita</h1><script src=\"./app.js\"></script></body></html>\n```",
            "```css\n/* FILE: styles.css */\nbody { background: #111; color: #fff; }\n```",
            "```js:app.js\nconsole.log('ready');\n```",
            "```sql:database/schema.sql\nCREATE TABLE orders (id INT PRIMARY KEY, total INT);\n```",
            "```php:../evil.php\n<?php echo 'nope';\n```",
            "```env:.env\nSECRET=boom\n```",
        ]);

        $written = $code->extractAndWriteFiles($this->project, $markdown);
        sort($written);

        $this->assertSame(['app.js', 'database/schema.sql', 'index.html', 'styles.css'], $written);

        $preview = $code->buildSandboxedPreviewHtml($this->project);
        $this->assertNotNull($preview);
        $this->assertStringContainsString('background: #111;', $preview);
        $this->assertStringContainsString("console.log('ready');", $preview);

        $zipPath = $code->buildZip($this->project);
        $this->assertFileExists($zipPath);
        @unlink($zipPath);
    }

    public function test_live_work_endpoints_and_sandboxed_preview_headers_are_safe(): void
    {
        $code = app(ProjectCodeService::class);
        $code->extractAndWriteFiles(
            $this->project,
            "```html:index.html\n<!DOCTYPE html><html><body><h1>Live Test</h1></body></html>\n```"
        );

        $designer = Agent::query()->where('slug', 'ui-ux-designer')->firstOrFail();
        DesignSketch::query()->create([
            'project_id' => $this->project->id,
            'agent_id' => $designer->id,
            'title' => 'Kopi Kita Layout',
            'summary' => 'Clean coffee cashier wireframe',
            'canvas_data' => ['canvas' => ['w' => 640, 'h' => 360], 'blocks' => [['x' => 10, 'y' => 10, 'w' => 200, 'h' => 50, 'label' => 'Menu', 'tone' => 'panel']]],
            'source_mode' => 'wireframe_draft',
            'version' => 1,
            'status' => 'draft',
        ]);
        AgentRun::query()->create([
            'agent_id' => $designer->id,
            'project_id' => $this->project->id,
            'model_config_id' => $designer->model_config_id,
            'status' => 'running',
            'input_summary' => 'Design checkout screen',
            'output_summary' => 'Drafting layout blocks...',
            'started_at' => now(),
        ]);

        $live = $this->actingAs($this->director)->getJson(route('api.employees.live', 'ui-ux-designer'))->assertOk();
        $this->assertTrue((bool) $live->json('latest_run.is_streaming'));
        $this->assertSame('Drafting layout blocks...', $live->json('latest_run.output'));
        $this->assertSame('Kopi Kita Layout', $live->json('latest_sketch.title'));

        $this->actingAs($this->director)->get(route('employees.show', 'ui-ux-designer'))
            ->assertOk()
            ->assertSee('Live Work View');

        $this->actingAs($this->director)->get(route('projects.show', $this->project))
            ->assertOk()
            ->assertSee('Open Live Preview')
            ->assertSee('index.html');

        $previewRes = $this->actingAs($this->director)->get(route('projects.preview', $this->project))->assertOk();
        $previewRes->assertSee('sandbox="allow-scripts allow-forms allow-modals"', false);
        $previewRes->assertDontSee('allow-same-origin', false);

        $this->actingAs($this->director)->getJson(route('api.projects.files.content', [$this->project, 'path' => '.env']))
            ->assertStatus(404);
        $this->actingAs($this->director)->getJson(route('api.projects.files.content', [$this->project, 'path' => '../composer.json']))
            ->assertStatus(404);
    }

    public function test_github_service_commits_locally_without_token_and_never_logs_secret(): void
    {
        $code = app(ProjectCodeService::class);
        $code->extractAndWriteFiles(
            $this->project,
            "```html:index.html\n<!DOCTYPE html><html><body>Hi</body></html>\n```"
        );

        $res = app(GitHubService::class)->syncAndPush($this->project, $this->director);
        $this->assertTrue($res['ok']);
        $this->assertSame('local_only', $res['status']);
        $this->assertNotEmpty($res['commit_sha']);
        $this->assertFileExists(app(ProjectCodeService::class)->projectDir($this->project).'/.git/HEAD');
        $this->assertStringContainsString('Settings -> GitHub Integration', $res['message']);

        $this->actingAs($this->director)->put(route('settings.update'), [
            'company_name' => 'DEVFORGE AI',
            'max_agent_hops' => 8,
            'max_daily_budget_usd' => 25,
            'approval_ttl_hours' => 48,
            'docker_network_policy' => 'restricted',
            'github_owner' => 'demo-owner',
            'github_visibility' => 'public',
            'github_token' => 'ghp_super_secret_never_log_123456',
            'github_auto_push' => '1',
        ])->assertRedirect();

        $this->assertTrue(CompanySetting::hasSecret('github_token'));
        $auditText = json_encode(AuditLog::query()->latest('id')->first()?->details ?? []);
        $this->assertStringNotContainsString('ghp_super_secret_never_log_123456', (string) $auditText);
    }

    public function test_non_coder_single_message_on_telegram_starts_project_automatically(): void
    {
        CompanySetting::setSecret('telegram_bot_token', 'fake-tg');
        CompanySetting::setSecret('telegram_webhook_secret', 'noncoder-secret');
        CompanySetting::setValue('telegram_allowed_user_ids', '8002354200');
        CompanySetting::setValue('telegram_auto_dispatch_llm', true, 'integrations', 'boolean');

        $crmReply = json_encode([
            'reply' => 'Siap! Saya catat permintaan web kasir toko rotinya dan langsung teruskan ke CEO.',
            'language' => 'id',
            'intent' => 'chat',
            'requirements_update' => [
                'project_name' => 'Kasir Toko Roti',
                'goal' => 'Mencatat pesanan dan menghitung kembalian kasir',
                'features' => 'Menu roti, keranjang, hitung kembalian, laporan harian',
            ],
            'ready_to_submit' => true,
            'draft_brief' => 'Web kasir toko roti sederhana untuk mencatat pesanan, hitung kembalian, dan lihat laporan penjualan harian.',
        ]);

        Http::fake([
            'https://api.telegram.org/*' => Http::response(['ok' => true], 200),
            '*/chat/completions' => Http::sequence()
                ->push(['choices' => [['message' => ['content' => $crmReply]]], 'usage' => ['prompt_tokens' => 20, 'completion_tokens' => 20]], 200)
                ->push(['choices' => [['message' => ['content' => 'Proyek disetujui untuk langsung masuk perencanaan.']]], 'usage' => ['prompt_tokens' => 20, 'completion_tokens' => 20]], 200),
        ]);

        $beforeCount = Project::query()->count();
        $res = $this->withHeaders(['X-Telegram-Bot-Api-Secret-Token' => 'noncoder-secret'])
            ->postJson(route('api.telegram.webhook'), [
                'update_id' => 910,
                'message' => [
                    'chat' => ['id' => 8002354200],
                    'from' => ['id' => 8002354200, 'first_name' => 'Budi'],
                    'text' => 'Tolong buatin web kasir buat toko roti kecil yang bisa catat pesanan dan hitung kembalian ya',
                ],
            ])->assertOk();

        $this->assertSame($beforeCount + 1, Project::query()->count());
        $created = Project::query()->latest('id')->firstOrFail();
        $this->assertSame('Kasir Toko Roti', $created->name);
        $this->assertTrue($created->auto_mode);
        $this->assertStringContainsString($created->code, (string) $res->json('reply'));
    }

    public function test_model_gateway_recovers_from_repeated_web_search_directive(): void
    {
        Http::fake([
            'https://html.duckduckgo.com/html/' => Http::response(
                '<div class="result"><a class="result__a" href="https://laravel.com/docs/12.x">Laravel Docs</a><div class="result__snippet">Migrations guide.</div></div>',
                200
            ),
            '*/chat/completions' => Http::sequence()
                ->push(['choices' => [['message' => ['content' => '[WEB_SEARCH]: laravel migration generator']]], 'usage' => ['prompt_tokens' => 10, 'completion_tokens' => 8]], 200)
                ->push(['choices' => [['message' => ['content' => '[WEB_SEARCH]: laravel migration generator']]], 'usage' => ['prompt_tokens' => 10, 'completion_tokens' => 8]], 200)
                ->push(['choices' => [['message' => ['content' => '[WEB_SEARCH]: laravel migration generator']]], 'usage' => ['prompt_tokens' => 10, 'completion_tokens' => 8]], 200)
                ->push(['choices' => [['message' => ['content' => '<?php // Real controller code returned after tool hint stripped']]], 'usage' => ['prompt_tokens' => 25, 'completion_tokens' => 18]], 200),
        ]);

        $backend = Agent::query()->where('slug', 'backend-developer')->firstOrFail();
        $res = app(\App\Services\ModelGateway::class)->invoke($backend, 'Write a Laravel controller for orders.');

        $this->assertTrue($res['ok']);
        $this->assertStringNotContainsString('[WEB_SEARCH]', (string) $res['content']);
        $this->assertStringContainsString('Real controller code', (string) $res['content']);
    }
}
