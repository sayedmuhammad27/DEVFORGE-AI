<?php

namespace Tests\Feature;

use App\Enums\AgentStatus;
use App\Enums\AuthorizationLevel;
use App\Models\Agent;
use App\Models\Approval;
use App\Models\Department;
use App\Models\ModelConfig;
use App\Models\ModelProvider;
use App\Models\Project;
use App\Models\SharedFacility;
use App\Models\User;
use App\Services\ApprovalEngine;
use App\Services\DeploymentService;
use App\Services\DesignSystemService;
use App\Services\ModelGateway;
use App\Services\OrchestratorService;
use App\Services\QualityGateService;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use RuntimeException;
use Tests\TestCase;

class DevForgePlatformTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(DatabaseSeeder::class);
    }

    private function createDirector(string $email = 'director@example.com'): User
    {
        return User::factory()->create([
            'name' => 'Human Director',
            'email' => $email,
            'role' => 'human_director',
            'title' => 'Human Director & Owner',
            'is_active' => true,
            'password' => 'StrongPass123!',
        ]);
    }

    public function test_first_run_setup_redirects_and_locks_out_after_director_exists(): void
    {
        $this->get('/')->assertRedirect('/setup');
        $this->get('/login')->assertRedirect('/setup');

        $response = $this->post('/setup', [
            'name' => 'Owner Director',
            'email' => 'owner@example.com',
            'password' => 'DirectorPass123!',
            'password_confirmation' => 'DirectorPass123!',
        ]);

        $response->assertRedirect('/office');
        $this->assertDatabaseHas('users', [
            'email' => 'owner@example.com',
            'role' => 'human_director',
        ]);

        $this->post('/logout')->assertRedirect('/login');
        $this->get('/setup')->assertRedirect('/login');
    }

    public function test_seeded_organization_has_exact_12_agents_and_9_facilities(): void
    {
        $this->assertSame(7, Department::query()->count());
        $this->assertSame(13, Agent::query()->count());
        $this->assertSame(9, SharedFacility::query()->count());
        $this->assertSame(13, Agent::query()->whereNotNull('workspace_id')->count());
        $this->assertDatabaseHas('agent_skills', ['slug' => 'ui-ux-pro-max', 'is_mandatory' => true]);
        $this->assertDatabaseHas('agents', ['slug' => 'customer-relations-manager', 'office_zone' => 'front-office']);
    }

    public function test_authentication_redirects_to_office_and_blocks_inactive_users(): void
    {
        $user = $this->createDirector();
        $this->get('/office')->assertRedirect('/login');

        $this->post('/login', ['email' => $user->email, 'password' => 'WrongPassword'])
            ->assertSessionHasErrors('email');

        $this->post('/login', ['email' => $user->email, 'password' => 'StrongPass123!'])
            ->assertRedirect('/office');

        $user->forceFill(['is_active' => false])->save();
        $this->get('/office')->assertRedirect('/login');
    }

    public function test_all_primary_application_modules_render_cleanly(): void
    {
        $director = $this->createDirector();
        $ceo = Agent::query()->where('slug', 'ceo')->firstOrFail();

        $routes = [
            '/office',
            '/crm',
            '/dashboard',
            '/employees',
            '/employees/'.$ceo->slug,
            '/departments',
            '/projects',
            '/tasks',
            '/communication',
            '/workspaces',
            '/design-board',
            '/knowledge',
            '/skills',
            '/testing',
            '/security',
            '/deployments',
            '/approvals',
            '/analytics',
            '/audit-logs',
            '/models',
            '/settings',
        ];

        foreach ($routes as $uri) {
            $this->actingAs($director)->get($uri)->assertOk();
        }
    }

    public function test_office_state_api_returns_real_agents_facilities_and_security_headers(): void
    {
        $director = $this->createDirector();
        $res = $this->actingAs($director)->getJson('/api/office/state');

        $res->assertOk()
            ->assertHeader('X-Content-Type-Options', 'nosniff')
            ->assertHeader('X-Frame-Options', 'DENY')
            ->assertJsonCount(13, 'agents')
            ->assertJsonCount(9, 'facilities')
            ->assertJsonStructure(['timestamp', 'agents', 'departments', 'facilities', 'status_counts']);
    }

    public function test_project_brief_submission_and_pm_task_plan_generation(): void
    {
        $director = $this->createDirector();

        $res = $this->actingAs($director)->post('/projects', [
            'name' => 'Clinic Booking Portal',
            'brief' => 'Build a Laravel appointment scheduling platform with role-based access and patient notifications.',
            'priority' => 'high',
            'stack' => 'laravel-livewire-tailwind',
        ]);

        $project = Project::query()->firstOrFail();
        $res->assertRedirect('/projects/'.$project->id);
        $this->assertSame(3, $project->environments()->count());
        $this->assertDatabaseHas('agent_messages', ['project_id' => $project->id, 'event_type' => 'project_intake']);
        $this->assertDatabaseHas('agent_memories', ['project_id' => $project->id, 'memory_key' => 'project_brief']);

        $this->actingAs($director)->post('/projects/'.$project->id.'/generate-plan')->assertRedirect();
        $this->assertSame(11, $project->tasks()->count());
        $this->assertSame(2, $project->fresh()->phase);
    }

    public function test_provider_api_keys_are_encrypted_and_never_serialized(): void
    {
        $director = $this->createDirector();
        $provider = ModelProvider::query()->where('slug', 'openai')->firstOrFail();

        $this->actingAs($director)->patch('/models/providers/'.$provider->id, [
            'base_url' => 'https://api.openai.com/v1',
            'api_key' => 'sk-test-secret-value-9999',
            'status' => 'active',
        ])->assertRedirect();

        $fresh = $provider->fresh();
        $this->assertTrue($fresh->hasApiKey());
        $this->assertNotSame('sk-test-secret-value-9999', $fresh->getRawOriginal('encrypted_api_key'));
        $this->assertArrayNotHasKey('encrypted_api_key', $fresh->toArray());

        $html = $this->actingAs($director)->get('/models')->getContent();
        $this->assertStringNotContainsString('sk-test-secret-value-9999', (string) $html);

        $auditHtml = $this->actingAs($director)->get('/audit-logs')->getContent();
        $this->assertStringNotContainsString('sk-test-secret-value-9999', (string) $auditHtml);
    }

    public function test_model_gateway_handles_success_usage_and_unconfigured_failure_honestly(): void
    {
        $ceo = Agent::query()->where('slug', 'ceo')->firstOrFail();
        $gateway = app(ModelGateway::class);

        $allOllama = Agent::query()->with('modelConfig.provider')->get()
            ->every(fn (Agent $a): bool => $a->modelConfig?->provider?->slug === 'ollama');
        $this->assertTrue($allOllama, 'All 13 agents must default to local Ollama DeepSeek/Hermes models.');

        $openrouterCfg = ModelConfig::query()->where('slug', 'openrouter-nemotron-reasoning-free')->firstOrFail();
        $ceo->forceFill(['model_config_id' => $openrouterCfg->id, 'fallback_model_config_id' => null])->save();
        $unconfigured = $gateway->invoke($ceo, 'Evaluate project brief.');
        $this->assertFalse($unconfigured['ok']);
        $this->assertNull($unconfigured['content']);
        $this->assertSame(AgentStatus::ERROR, $ceo->fresh()->status);

        $ollamaCfg = ModelConfig::query()->where('slug', 'ollama-deepseek-r1-1-5b')->firstOrFail();
        $ceo->forceFill(['model_config_id' => $ollamaCfg->id, 'fallback_model_config_id' => null])->save();

        Http::fake([
            '127.0.0.1:11434/v1/chat/completions' => function ($request) {
                $this->assertSame('deepseek-r1:1.5b', $request['model']);

                return Http::response([
                    'choices' => [['message' => ['content' => 'Approved for planning phase.']]],
                    'usage' => ['prompt_tokens' => 120, 'completion_tokens' => 45],
                ], 200);
            },
        ]);

        $ok = $gateway->invoke($ceo, 'Evaluate project brief.');
        $this->assertTrue($ok['ok']);
        $this->assertSame('Approved for planning phase.', $ok['content']);
        $this->assertSame(165, $ok['run']->tokens_used);
        $this->assertDatabaseHas('model_usage', ['agent_id' => $ceo->id, 'total_tokens' => 165, 'status' => 'succeeded']);
    }

    public function test_model_gateway_supports_google_gemini_interactions_api(): void
    {
        $ceo = Agent::query()->where('slug', 'ceo')->firstOrFail();
        $google = ModelProvider::query()->where('slug', 'google')->firstOrFail();
        $google->forceFill(['encrypted_api_key' => 'AIza-mock-test-key', 'status' => 'active'])->save();
        $gemini = ModelConfig::query()->where('slug', 'gemini-3-8-flash')->firstOrFail();
        $ceo->forceFill(['model_config_id' => $gemini->id, 'fallback_model_config_id' => null])->save();

        Http::fake([
            'generativelanguage.googleapis.com/v1beta/interactions' => function ($request) {
                $this->assertSame('AIza-mock-test-key', $request->header('x-goog-api-key')[0] ?? null);
                $this->assertSame('2026-05-20', $request->header('Api-Revision')[0] ?? null);
                $this->assertArrayNotHasKey('temperature', $request['generation_config'] ?? []);

                return Http::response([
                    'steps' => [
                        ['type' => 'model_output', 'content' => [['type' => 'text', 'text' => 'Gemini ready.']]],
                    ],
                    'usage' => ['total_input_tokens' => 40, 'total_output_tokens' => 12, 'total_thought_tokens' => 5],
                ], 200);
            },
        ]);

        $res = app(ModelGateway::class)->invoke($ceo, 'Health check.');
        $this->assertTrue($res['ok']);
        $this->assertSame('Gemini ready.', $res['content']);
        $this->assertSame(57, $res['run']->tokens_used);
    }

    public function test_approval_engine_enforces_rbac_and_deployment_gates(): void
    {
        $director = $this->createDirector();
        $viewer = User::factory()->create(['role' => 'viewer', 'is_active' => true]);
        $orchestrator = app(OrchestratorService::class);
        $approvals = app(ApprovalEngine::class);
        $deployments = app(DeploymentService::class);
        $quality = app(QualityGateService::class);

        $project = $orchestrator->createProjectFromBrief($director, 'Billing App', 'Build a billing platform with strict approval gating for production releases.');
        $prod = $project->environments()->where('name', 'production')->firstOrFail();

        // Production deploy must fail without Level 3 approval.
        try {
            $deployments->deploy($project, $prod, $director, 'main');
            $this->fail('Expected RuntimeException when deploying without approval.');
        } catch (RuntimeException $e) {
            $this->assertStringContainsString('Level 3', $e->getMessage());
        }

        $approval = $approvals->requestApproval(
            'deploy_production',
            AuthorizationLevel::HUMAN_CONTROLLED,
            'Deploy Billing App to production',
            'Production release check',
            $project,
            null,
            Agent::query()->where('slug', 'devops-engineer')->first(),
            $prod,
        );

        // Non-director cannot decide Level 3 approval.
        try {
            $approvals->decide($approval, $viewer, 'approved', 'Attempting unauthorized override');
            $this->fail('Expected RuntimeException for viewer deciding Level 3 approval.');
        } catch (RuntimeException $e) {
            $this->assertStringContainsString('not authorized', $e->getMessage());
        }

        $approvals->decide($approval, $director, 'approved', 'Reviewed staging checks and approved release.');
        $this->assertSame('approved', $approval->fresh()->status);

        // Critical security finding blocks even an approved release.
        $quality->recordSecurityReport($project, 'OWASP Audit', 1, 0, 0, 0);
        $this->assertTrue($project->fresh()->hasCriticalReleaseBlocker());

        try {
            $deployments->deploy($project->fresh(), $prod, $director, 'main');
            $this->fail('Expected RuntimeException when critical blocker exists.');
        } catch (RuntimeException $e) {
            $this->assertStringContainsString('critical', strtolower($e->getMessage()));
        }

        // Clear critical blocker and verify authorized deployment succeeds.
        $project->securityReports()->delete();
        $log = $deployments->deploy($project->fresh(), $prod, $director, 'v1.0.0');
        $this->assertSame('approved', $log->status);
        $this->assertDatabaseHas('approval_logs', ['approval_id' => $approval->id, 'event' => 'approved']);
    }

    public function test_design_system_service_detects_installed_uipro_skill(): void
    {
        $service = app(DesignSystemService::class);
        $this->assertTrue($service->isInstalled());
        $output = $service->search('keyboard focus modal', 'ux', null, 2);
        $this->assertStringContainsString('Focus', $output);
    }

    public function test_employee_status_update_persists_to_database_and_office_api(): void
    {
        $director = $this->createDirector();
        $agent = Agent::query()->where('slug', 'backend-developer')->firstOrFail();

        $this->actingAs($director)->patch('/employees/'.$agent->slug.'/status', [
            'status' => AgentStatus::WORKING->value,
        ])->assertRedirect();

        $this->assertSame(AgentStatus::WORKING, $agent->fresh()->status);
        $this->assertTrue($agent->fresh()->is_online);

        $res = $this->actingAs($director)->getJson('/api/office/state');
        $this->assertSame(1, $res->json('status_counts.WORKING'));
    }
}
