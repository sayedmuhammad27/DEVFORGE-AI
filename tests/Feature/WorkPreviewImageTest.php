<?php

namespace Tests\Feature;

use App\Models\Agent;
use App\Models\CompanySetting;
use App\Models\Project;
use App\Models\User;
use App\Services\AutonomousWorkflowService;
use App\Services\OrchestratorService;
use App\Services\TelegramMessenger;
use App\Services\WorkPreviewImageService;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class WorkPreviewImageTest extends TestCase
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
            'Kopi Preview Test',
            'Simple coffee shop app with menu, orders, and daily sales report.',
            'normal',
            'html-css-js',
        );
        CompanySetting::setSecret('telegram_bot_token', 'fake-photo-token');
        CompanySetting::setValue('telegram_director_chat_id', '8002354200');
    }

    public function test_work_preview_service_renders_real_png_and_telegram_sends_photo(): void
    {
        $backend = Agent::query()->where('slug', 'backend-developer')->firstOrFail();
        $svc = app(WorkPreviewImageService::class);

        $img = $svc->createDeliverableImage(
            $this->project,
            $backend,
            null,
            'COMPLETED',
            "```php:routes/web.php\nRoute::get('/orders', [OrderController::class, 'index']);\n```",
            $svc->buildReviewHint('backend-developer', true),
            ['routes/web.php', 'app/Http/Controllers/OrderController.php'],
        );

        $this->assertSame('gd_card', $img['kind']);
        $this->assertNotNull($img['path']);
        $this->assertFileExists($img['path']);

        $size = getimagesize($img['path']);
        $this->assertSame(1200, $size[0]);
        $this->assertSame(675, $size[1]);
        $this->assertSame('image/png', $size['mime']);

        Http::fake(['https://api.telegram.org/*' => Http::response(['ok' => true], 200)]);
        $sent = app(TelegramMessenger::class)->sendPhoto('8002354200', $img['path'], 'Backend finished!');
        $this->assertTrue($sent);
        Http::assertSent(fn ($req) => str_contains($req->url(), '/sendPhoto'));

        @unlink($img['path']);
        $previewDir = dirname($img['path']);
        if (File::isDirectory($previewDir)) {
            File::deleteDirectory($previewDir);
        }
    }

    public function test_autonomous_workflow_sends_photo_on_task_completion(): void
    {
        Http::fake([
            'https://api.telegram.org/*' => Http::response(['ok' => true], 200),
            '*/chat/completions' => Http::response([
                'choices' => [['message' => ['content' => 'Evaluasi CEO selesai. Proyek disetujui untuk masuk perencanaan.']]],
                'usage' => ['prompt_tokens' => 20, 'completion_tokens' => 20],
            ], 200),
        ]);

        $res = app(AutonomousWorkflowService::class)->startAutonomousProject($this->project, '8002354200', 'id');
        $this->assertTrue($res['ok']);
        Http::assertSent(fn ($req) => str_contains($req->url(), '/sendPhoto'));
    }
}
