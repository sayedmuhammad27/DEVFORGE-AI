<?php

namespace Tests\Feature;

use App\Models\Agent;
use App\Models\CompanySetting;
use App\Models\DesignSketch;
use App\Models\OfficeMeeting;
use App\Models\Project;
use App\Models\TelegramMessage;
use App\Models\User;
use App\Services\OfficeActivityService;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class WorkflowExpansionTest extends TestCase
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
    }

    public function test_ponytail_skill_and_honesty_rules_are_assigned(): void
    {
        $reviewer = Agent::query()->where('slug', 'code-reviewer')->with('skills')->firstOrFail();
        $this->assertTrue($reviewer->skills->contains('slug', 'ponytail'));
        $this->assertStringContainsString('PONYTAIL REVIEW SKILL', (string) $reviewer->system_prompt);
        $this->assertStringContainsString('ANTI-SYCOPHANCY', (string) $reviewer->system_prompt);

        $designer = Agent::query()->where('slug', 'ui-ux-designer')->with('skills')->firstOrFail();
        $this->assertTrue($designer->skills->contains('slug', 'figcraft'));
        $this->assertStringContainsString('FIGCRAFT', (string) $designer->system_prompt);

        $pm = Agent::query()->where('slug', 'project-manager')->firstOrFail();
        $this->assertStringContainsString('project management and reporting', strtolower((string) $pm->responsibilities));
    }

    public function test_meeting_room_and_server_room_activity_reflect_in_office_api(): void
    {
        $this->actingAs($this->director)->post(route('meetings.start'), [
            'title' => 'Kickoff Sync',
            'participants' => ['ceo', 'project-manager', 'backend-developer'],
        ])->assertRedirect();

        $this->assertSame(1, OfficeMeeting::query()->where('status', 'active')->count());
        $res = $this->actingAs($this->director)->getJson(route('api.office.state'))->assertOk();
        $res->assertJsonPath('active_meeting.title', 'Kickoff Sync');

        $ceo = collect($res->json('agents'))->firstWhere('slug', 'ceo');
        $this->assertSame('meeting_room', $ceo['activity_location']);

        $this->actingAs($this->director)->post(route('meetings.end'))->assertRedirect();
        $this->assertSame('desk', Agent::query()->where('slug', 'ceo')->first()->effectiveActivityLocation());

        // Backend completing a task sends the robot to the Server Room.
        $project = Project::query()->create([
            'code' => 'DF-PRJ-T01',
            'name' => 'API Service',
            'slug' => 'api-service',
            'brief' => 'Build REST API endpoints with PostgreSQL storage.',
            'created_by' => $this->director->id,
        ]);
        $backend = Agent::query()->where('slug', 'backend-developer')->firstOrFail();
        $task = $project->tasks()->create([
            'code' => 'DF-PRJ-T01-T01',
            'title' => 'Implement auth API',
            'phase' => 6,
            'status' => 'in_progress',
            'assigned_agent_id' => $backend->id,
        ]);

        $this->actingAs($this->director)->patch(route('tasks.status', $task), ['status' => 'completed'])->assertRedirect();
        $this->assertSame('server_room', $backend->fresh()->effectiveActivityLocation());
    }

    public function test_design_board_sketch_and_director_feedback_loop(): void
    {
        $project = Project::query()->create([
            'code' => 'DF-PRJ-D01',
            'name' => 'POS App',
            'slug' => 'pos-app',
            'brief' => 'Cashier interface with fast checkout.',
            'created_by' => $this->director->id,
        ]);

        $this->actingAs($this->director)->post(route('design-board.sketches.store'), [
            'project_id' => $project->id,
            'title' => 'Checkout Screen',
            'figcraft_ref' => 'designs/checkout.figcraft',
        ])->assertRedirect();

        $sketch = DesignSketch::query()->firstOrFail();
        $this->assertSame('draft', $sketch->status);
        $this->assertSame('design_board', Agent::query()->where('slug', 'ui-ux-designer')->first()->effectiveActivityLocation());

        $this->actingAs($this->director)->post(route('design-board.sketches.feedback', $sketch), [
            'comment' => 'Make total price larger and add keyboard shortcuts.',
            'action_requested' => 'revise',
        ])->assertRedirect();

        $sketch->refresh();
        $this->assertSame('revision_requested', $sketch->status);
        $this->assertSame(2, $sketch->version);
        $this->assertDatabaseHas('design_feedback', ['design_sketch_id' => $sketch->id, 'action_requested' => 'revise']);
        $this->assertSame(1, $project->tasks()->where('assigned_agent_id', Agent::query()->where('slug', 'ui-ux-designer')->value('id'))->count());
    }

    public function test_telegram_webhook_validates_secret_allowlist_project_creation_and_tags(): void
    {
        Http::fake(['https://api.telegram.org/*' => Http::response(['ok' => true], 200)]);

        CompanySetting::setSecret('telegram_bot_token', 'fake-token-123');
        CompanySetting::setSecret('telegram_webhook_secret', 'hook-secret-xyz');
        CompanySetting::setValue('telegram_allowed_user_ids', '777888');

        // Missing/wrong secret must be rejected with 403.
        $this->postJson(route('api.telegram.webhook'), ['update_id' => 1])
            ->assertStatus(403);

        // Unauthorized Telegram sender ID must be rejected cleanly.
        $this->withHeaders(['X-Telegram-Bot-Api-Secret-Token' => 'hook-secret-xyz'])
            ->postJson(route('api.telegram.webhook'), [
                'update_id' => 10,
                'message' => ['chat' => ['id' => 99], 'from' => ['id' => 111], 'text' => '/help'],
            ])
            ->assertOk()
            ->assertJsonPath('status', 'rejected');

        // Authorized owner submits project via chat.
        $this->withHeaders(['X-Telegram-Bot-Api-Secret-Token' => 'hook-secret-xyz'])
            ->postJson(route('api.telegram.webhook'), [
                'update_id' => 11,
                'message' => ['chat' => ['id' => 777888], 'from' => ['id' => 777888], 'text' => '/project Inventory App | Track stock, SKUs, and low-stock alerts'],
            ])
            ->assertOk()
            ->assertJsonPath('status', 'processed');

        $this->assertDatabaseHas('projects', ['name' => 'Inventory App']);

        // Authorized owner tags @reviewer and @backend.
        $this->withHeaders(['X-Telegram-Bot-Api-Secret-Token' => 'hook-secret-xyz'])
            ->postJson(route('api.telegram.webhook'), [
                'update_id' => 12,
                'message' => ['chat' => ['id' => 777888], 'from' => ['id' => 777888], 'text' => '@reviewer @backend inspect auth middleware and remove bloat'],
            ])
            ->assertOk()
            ->assertJsonPath('status', 'processed');

        $msg = TelegramMessage::query()->where('telegram_update_id', 12)->firstOrFail();
        $this->assertEqualsCanonicalizing(['code-reviewer', 'backend-developer'], $msg->tagged_slugs);

        // Duplicate update_id is ignored safely.
        $this->withHeaders(['X-Telegram-Bot-Api-Secret-Token' => 'hook-secret-xyz'])
            ->postJson(route('api.telegram.webhook'), [
                'update_id' => 12,
                'message' => ['chat' => ['id' => 777888], 'from' => ['id' => 777888], 'text' => 'repeat'],
            ])
            ->assertOk()
            ->assertJsonPath('status', 'duplicate');

        // Authorized owner calls meeting via Telegram.
        $this->withHeaders(['X-Telegram-Bot-Api-Secret-Token' => 'hook-secret-xyz'])
            ->postJson(route('api.telegram.webhook'), [
                'update_id' => 13,
                'message' => ['chat' => ['id' => 777888], 'from' => ['id' => 777888], 'text' => '/meeting @pm @uiux Review Checkout'],
            ])
            ->assertOk();

        $this->assertSame('meeting_room', Agent::query()->where('slug', 'ui-ux-designer')->first()->effectiveActivityLocation());

        // Secrets never leak in Settings HTML.
        $html = $this->actingAs($this->director)->get(route('settings.index'))->assertOk()->getContent();
        $this->assertStringNotContainsString('fake-token-123', $html);
        $this->assertStringNotContainsString('hook-secret-xyz', $html);
    }

    public function test_pm_report_summarizes_real_database_state(): void
    {
        $service = app(OfficeActivityService::class);
        $project = Project::query()->create([
            'code' => 'DF-PRJ-R01',
            'name' => 'Clinic Booking',
            'slug' => 'clinic-booking',
            'brief' => 'Online appointment scheduling.',
            'created_by' => $this->director->id,
        ]);

        $report = $service->generateProjectReport($project);
        $this->assertStringContainsString('DF-PRJ-R01', $report);
        $this->assertStringContainsString('total 0', $report);

        $reportId = $service->generateProjectReport($project, 'id');
        $this->assertStringContainsString('Laporan PM: DF-PRJ-R01', $reportId);
    }

    public function test_telegram_supports_indonesian_and_english_commands_and_tags(): void
    {
        Http::fake(['https://api.telegram.org/*' => Http::response(['ok' => true], 200)]);

        CompanySetting::setSecret('telegram_bot_token', 'fake-token-123');
        CompanySetting::setSecret('telegram_webhook_secret', 'hook-secret-xyz');
        CompanySetting::setValue('telegram_allowed_user_ids', '777888');

        $headers = ['X-Telegram-Bot-Api-Secret-Token' => 'hook-secret-xyz'];

        $this->withHeaders($headers)->postJson(route('api.telegram.webhook'), [
            'update_id' => 21,
            'message' => ['chat' => ['id' => 777888], 'from' => ['id' => 777888], 'text' => '/proyek Aplikasi Kasir | Kelola stok barang dan laporan harian'],
        ])->assertOk()->assertJsonPath('status', 'processed');
        $this->assertDatabaseHas('projects', ['name' => 'Aplikasi Kasir']);

        $resReport = $this->withHeaders($headers)->postJson(route('api.telegram.webhook'), [
            'update_id' => 22,
            'message' => ['chat' => ['id' => 777888], 'from' => ['id' => 777888], 'text' => '/laporan'],
        ])->assertOk();
        $this->assertStringContainsString('Laporan PM:', (string) $resReport->json('reply'));

        $resTag = $this->withHeaders($headers)->postJson(route('api.telegram.webhook'), [
            'update_id' => 23,
            'message' => ['chat' => ['id' => 777888], 'from' => ['id' => 777888], 'text' => '@desainer buat sketsa awal halaman kasir'],
        ])->assertOk();
        $this->assertStringContainsString('sketsa Design Board', (string) $resTag->json('reply'));

        $this->withHeaders($headers)->postJson(route('api.telegram.webhook'), [
            'update_id' => 24,
            'message' => ['chat' => ['id' => 777888], 'from' => ['id' => 777888], 'text' => '/rapat @manajer @peninjau Review Kasir'],
        ])->assertOk();
        $this->assertSame('meeting_room', Agent::query()->where('slug', 'code-reviewer')->first()->effectiveActivityLocation());

        $resEnd = $this->withHeaders($headers)->postJson(route('api.telegram.webhook'), [
            'update_id' => 25,
            'message' => ['chat' => ['id' => 777888], 'from' => ['id' => 777888], 'text' => '/selesairapat'],
        ])->assertOk();
        $this->assertStringContainsString('Rapat selesai:', (string) $resEnd->json('reply'));
    }
}
