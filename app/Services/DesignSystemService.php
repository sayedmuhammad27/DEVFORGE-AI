<?php

namespace App\Services;

use App\Models\Agent;
use App\Models\Project;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Str;
use RuntimeException;
use Symfony\Component\Process\Process;

class DesignSystemService
{
    public function __construct(
        private readonly OrchestratorService $orchestrator,
    ) {}

    public function scriptPath(): string
    {
        return base_path('.agents/skills/ui-ux-pro-max/scripts/search.py');
    }

    public function isInstalled(): bool
    {
        return File::isFile($this->scriptPath());
    }

    public function search(string $query, ?string $domain = null, ?string $stack = null, int $maxResults = 5): string
    {
        if (! $this->isInstalled()) {
            throw new RuntimeException('UI UX Pro Max skill script not found under .agents/skills/ui-ux-pro-max/scripts/search.py.');
        }

        $python = $this->resolvePythonBinary();
        $args = [$python, $this->scriptPath(), $query, '-n', (string) max(1, min(10, $maxResults))];

        if ($domain) {
            $args[] = '--domain';
            $args[] = $domain;
        }
        if ($stack) {
            $args[] = '--stack';
            $args[] = $stack;
        }

        $process = new Process($args, base_path());
        $process->setTimeout(25);
        $process->run();

        if (! $process->isSuccessful()) {
            throw new RuntimeException('UI UX Pro Max search failed: '.trim($process->getErrorOutput() ?: $process->getOutput()));
        }

        return trim($process->getOutput());
    }

    public function generateProjectMaster(Project $project, string $query): string
    {
        if (! $this->isInstalled()) {
            throw new RuntimeException('UI UX Pro Max skill is not installed in this project.');
        }

        $python = $this->resolvePythonBinary();
        $process = new Process([
            $python,
            $this->scriptPath(),
            $query,
            '--design-system',
            '-p',
            $project->name,
            '--variance',
            '5',
            '--motion',
            '3',
            '--density',
            '7',
            '-f',
            'markdown',
        ], base_path());
        $process->setTimeout(30);
        $process->run();

        if (! $process->isSuccessful()) {
            throw new RuntimeException('Design system generation failed: '.trim($process->getErrorOutput() ?: $process->getOutput()));
        }

        $markdown = trim($process->getOutput());
        $slug = Str::slug($project->slug ?: $project->name);
        $targetDir = base_path('design-system/'.$slug);
        File::ensureDirectoryExists($targetDir.'/pages');
        $masterPath = $targetDir.'/MASTER.md';
        File::put($masterPath, $markdown."\n");

        $project->forceFill(['design_system_path' => 'design-system/'.$slug.'/MASTER.md'])->save();

        $designer = Agent::query()->where('slug', 'ui-ux-designer')->first();
        if ($designer) {
            $this->orchestrator->submitArtifact(
                $project,
                $designer,
                'design_system',
                $project->name.' Design System (MASTER.md)',
                $markdown,
                null,
                'MASTER.md',
            );
        }

        return 'design-system/'.$slug.'/MASTER.md';
    }

    private function resolvePythonBinary(): string
    {
        return PHP_OS_FAMILY === 'Windows' ? 'python' : 'python3';
    }
}
