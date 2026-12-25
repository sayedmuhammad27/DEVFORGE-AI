<?php

namespace Tests\Unit;

use App\Models\Agent;
use App\Models\Workspace;
use App\Services\OrchestratorService;
use App\Services\WorkspaceManager;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use RuntimeException;
use Tests\TestCase;

class CoreServicesTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(DatabaseSeeder::class);
    }

    public function test_workspace_manager_blocks_path_traversal(): void
    {
        $workspace = Workspace::query()->where('slug', 'ceo-primary')->firstOrFail();
        $manager = app(WorkspaceManager::class);

        $this->expectException(RuntimeException::class);
        $manager->resolveSafePath($workspace, '../../.env');
    }

    public function test_orchestrator_enforces_message_hop_limit(): void
    {
        $ceo = Agent::query()->where('slug', 'ceo')->firstOrFail();
        $pm = Agent::query()->where('slug', 'project-manager')->firstOrFail();
        $orchestrator = app(OrchestratorService::class);

        $this->expectException(RuntimeException::class);
        $orchestrator->sendMessage(
            senderType: 'agent',
            senderUser: null,
            senderAgent: $ceo,
            recipientType: 'agent',
            recipientAgent: $pm,
            eventType: 'ping',
            payload: ['text' => 'loop check'],
            hopCount: 99,
        );
    }
}
