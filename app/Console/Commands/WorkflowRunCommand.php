<?php

namespace App\Console\Commands;

use App\Models\Project;
use App\Services\AutonomousWorkflowService;
use Illuminate\Console\Command;

class WorkflowRunCommand extends Command
{
    protected $signature = 'workflow:run {code? : Project code like DF-PRJ-004} {--steps=12 : Maximum workflow steps to execute} {--lang=id : Notification language id|en} {--retry-failed : Retry failed tasks}';

    protected $description = 'Execute pending autonomous workflow steps for a project end-to-end';

    public function handle(AutonomousWorkflowService $workflow): int
    {
        $code = $this->argument('code');
        $project = $code
            ? Project::query()->where('code', $code)->first()
            : Project::query()->where('auto_mode', true)->whereNotIn('status', ['delivered', 'archived'])->latest('updated_at')->first();

        if (! $project) {
            $this->error('No matching active project found.');

            return self::FAILURE;
        }

        $max = max(1, min(20, (int) $this->option('steps')));
        $lang = $this->option('lang') === 'en' ? 'en' : 'id';
        $retry = (bool) $this->option('retry-failed');

        $this->info("Running {$project->code} ({$project->name}) up to {$max} step(s)...");

        for ($i = 1; $i <= $max; $i++) {
            $res = $workflow->advanceProject($project->fresh(), $project->telegram_chat_id, 1, $lang, $retry);
            $this->line("[step {$i}] {$res['status']}: ".mb_substr(str_replace("\n", ' ', $res['message']), 0, 140));

            if (! $res['ok'] || in_array($res['status'], ['awaiting_input', 'awaiting_approval', 'delivered', 'blocked', 'waiting', 'idle'], true)) {
                break;
            }
        }

        return self::SUCCESS;
    }
}
