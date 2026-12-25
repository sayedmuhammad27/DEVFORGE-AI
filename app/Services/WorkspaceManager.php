<?php

namespace App\Services;

use App\Models\Agent;
use App\Models\Project;
use App\Models\Workspace;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Str;
use RuntimeException;

class WorkspaceManager
{
    public function rootPath(): string
    {
        return base_path('agent-workspaces');
    }

    public function resolveSafePath(Workspace $workspace, string $relativePath): string
    {
        $base = realpath(base_path($workspace->disk_path));
        if ($base === false) {
            File::ensureDirectoryExists(base_path($workspace->disk_path));
            $base = realpath(base_path($workspace->disk_path));
        }

        $root = realpath($this->rootPath());
        if ($base === false || $root === false || ! str_starts_with($base, $root)) {
            throw new RuntimeException('Workspace path escaped agent-workspaces boundary.');
        }

        $clean = ltrim(str_replace(['\\', "\0"], ['/', ''], $relativePath), '/');
        if (str_contains($clean, '..')) {
            throw new RuntimeException('Path traversal segments are forbidden inside agent workspaces.');
        }

        return $base.DIRECTORY_SEPARATOR.str_replace('/', DIRECTORY_SEPARATOR, $clean);
    }

    public function writeFile(Workspace $workspace, string $relativePath, string $contents): string
    {
        $fullPath = $this->resolveSafePath($workspace, $relativePath);
        File::ensureDirectoryExists(dirname($fullPath));
        File::put($fullPath, $contents);

        $workspace->forceFill([
            'last_activity_at' => now(),
            'disk_used_mb' => $this->measureDiskUsageMb($workspace),
        ])->save();

        return $fullPath;
    }

    public function readFile(Workspace $workspace, string $relativePath): string
    {
        $fullPath = $this->resolveSafePath($workspace, $relativePath);
        if (! File::isFile($fullPath)) {
            throw new RuntimeException("File not found in workspace: {$relativePath}");
        }

        return File::get($fullPath);
    }

    public function ensureProjectWorkspace(Agent $agent, Project $project): Workspace
    {
        $slug = $agent->slug.'-'.Str::slug($project->code);
        $relPath = 'agent-workspaces/'.$agent->slug.'/projects/'.Str::slug($project->code);

        File::ensureDirectoryExists(base_path($relPath));

        return Workspace::query()->firstOrCreate(
            ['slug' => $slug],
            [
                'agent_id' => $agent->id,
                'project_id' => $project->id,
                'disk_path' => $relPath,
                'docker_image' => 'devforge/sandbox-php82:latest',
                'cpu_limit' => 1.00,
                'memory_limit_mb' => 1024,
                'disk_limit_mb' => 2048,
                'timeout_seconds' => 300,
                'network_policy' => 'restricted',
                'status' => 'ready',
                'last_activity_at' => now(),
            ]
        );
    }

    public function measureDiskUsageMb(Workspace $workspace): float
    {
        $abs = base_path($workspace->disk_path);
        if (! File::isDirectory($abs)) {
            return 0.0;
        }

        $bytes = 0;
        foreach (File::allFiles($abs) as $file) {
            $bytes += $file->getSize();
        }

        return round($bytes / 1048576, 3);
    }

    public function listFiles(Workspace $workspace): array
    {
        $abs = base_path($workspace->disk_path);
        if (! File::isDirectory($abs)) {
            return [];
        }

        return collect(File::allFiles($abs))
            ->map(fn ($file): array => [
                'path' => str_replace('\\', '/', $file->getRelativePathname()),
                'size_bytes' => $file->getSize(),
                'modified_at' => date('c', $file->getMTime()),
            ])
            ->sortBy('path')
            ->values()
            ->all();
    }
}
