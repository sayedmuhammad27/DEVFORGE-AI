<?php

namespace App\Services;

use App\Models\Agent;
use App\Models\CompanySetting;
use App\Models\Project;
use App\Models\ProjectRepository;
use App\Models\User;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Str;
use Symfony\Component\Process\Process;
use Throwable;

class GitHubService
{
    public function __construct(
        private readonly ProjectCodeService $code,
        private readonly AuditService $audit,
        private readonly OrchestratorService $orchestrator,
    ) {}

    /** @return array{configured:bool, owner:string, visibility:string, auto_push:bool, enable_pages:bool} */
    public function config(): array
    {
        $owner = trim((string) CompanySetting::getValue('github_owner', ''));
        $hasToken = CompanySetting::hasSecret('github_token');

        return [
            'configured' => $hasToken && $owner !== '',
            'owner' => $owner,
            'visibility' => (string) CompanySetting::getValue('github_visibility', 'private') === 'public' ? 'public' : 'private',
            'auto_push' => (bool) CompanySetting::getValue('github_auto_push', true),
            'enable_pages' => (bool) CompanySetting::getValue('github_enable_pages', false),
        ];
    }

    /**
     * Commit generated project files to a real local Git repository, and push directly to GitHub
     * when a GitHub Personal Access Token and owner/org are configured in Settings.
     * Token is NEVER persisted inside .git/config or logged.
     *
     * @return array{ok:bool, status:string, repo:ProjectRepository, remote_url:?string, pages_url:?string, commit_sha:?string, message:string}
     */
    public function syncAndPush(Project $project, ?User $actor = null, ?string $commitMessage = null): array
    {
        $this->code->syncDocsAndDesigns($project);
        $dir = $this->code->projectDir($project);
        $relDir = $this->code->relativeProjectDir($project);
        $repoName = $this->repoSlug($project);
        $cfg = $this->config();
        $token = CompanySetting::getSecret('github_token');
        $owner = $cfg['owner'];
        $branch = 'main';
        $message = $commitMessage ?: "chore({$project->code}): sync generated code & deliverables from DEVFORGE AI";

        $repo = ProjectRepository::query()->firstOrCreate(
            ['project_id' => $project->id],
            [
                'provider' => 'github',
                'repo_name' => $owner !== '' ? "{$owner}/{$repoName}" : $repoName,
                'default_branch' => $branch,
                'protected_branches' => ['main'],
                'local_path' => $relDir,
                'status' => 'local_only',
            ]
        );

        try {
            if (! is_file($dir.DIRECTORY_SEPARATOR.'.git'.DIRECTORY_SEPARATOR.'HEAD')) {
                $this->runGit($dir, ['init', '-b', $branch]);
            }
            $topLevel = str_replace('\\', '/', trim($this->runGit($dir, ['rev-parse', '--show-toplevel'])));
            $expectedDir = str_replace('\\', '/', (string) realpath($dir));
            if ($expectedDir === '' || strcasecmp(rtrim($topLevel, '/'), rtrim($expectedDir, '/')) !== 0) {
                throw new \RuntimeException("Refusing Git operation: repository top-level ({$topLevel}) does not match project directory ({$expectedDir}).");
            }

            $this->runGit($dir, ['config', 'user.name', 'DEVFORGE AI Bot']);
            $this->runGit($dir, ['config', 'user.email', 'bot@devforge.local']);
            $this->runGit($dir, ['add', '-A']);

            $statusOut = $this->runGit($dir, ['status', '--porcelain']);
            if (trim($statusOut) !== '') {
                $this->runGit($dir, ['commit', '-m', $message]);
            }

            $sha = trim($this->runGit($dir, ['rev-parse', 'HEAD']));
        } catch (Throwable $e) {
            $err = mb_substr($this->scrubSecret($e->getMessage(), $token), 0, 300);
            $repo->forceFill(['status' => 'error', 'local_path' => $relDir])->save();

            return [
                'ok' => false,
                'status' => 'git_error',
                'repo' => $repo,
                'remote_url' => $repo->remote_url,
                'pages_url' => $project->target_url,
                'commit_sha' => null,
                'message' => "Local Git commit failed: {$err}",
            ];
        }

        $repo->forceFill([
            'local_path' => $relDir,
            'last_commit_sha' => $sha !== '' ? mb_substr($sha, 0, 40) : null,
            'repo_name' => $owner !== '' ? "{$owner}/{$repoName}" : $repoName,
        ])->save();

        if (! $cfg['configured'] || ! $token) {
            $repo->forceFill(['status' => 'local_only'])->save();
            $msg = "Committed locally to {$relDir} ({$sha}). Add GitHub Token & Owner in Settings -> GitHub Integration to push online automatically.";

            return [
                'ok' => true,
                'status' => 'local_only',
                'repo' => $repo->fresh(),
                'remote_url' => $repo->remote_url,
                'pages_url' => $project->target_url,
                'commit_sha' => $sha,
                'message' => $msg,
            ];
        }

        try {
            $remoteInfo = $this->ensureGitHubRepo($token, $owner, $repoName, $project, $cfg['visibility']);
            $cloneUrl = $remoteInfo['clone_url'];
            $htmlUrl = $remoteInfo['html_url'];
            $fullName = $remoteInfo['full_name'];

            $basic = base64_encode('x-access-token:'.$token);
            $pushProc = new Process([
                'git',
                '-c',
                "http.https://github.com/.extraheader=AUTHORIZATION: basic {$basic}",
                'push',
                $cloneUrl,
                "HEAD:refs/heads/{$branch}",
            ], $dir);
            $pushProc->setTimeout(45);
            $pushProc->run();

            if (! $pushProc->isSuccessful()) {
                throw new \RuntimeException(trim($pushProc->getErrorOutput() ?: $pushProc->getOutput()));
            }

            $pagesUrl = null;
            if ($cfg['enable_pages'] && $cfg['visibility'] === 'public' && $this->code->entryHtmlPath($project) !== null) {
                $pagesUrl = $this->enablePages($token, $fullName, $branch);
                if ($pagesUrl) {
                    $project->forceFill(['target_url' => $pagesUrl])->save();
                }
            }

            $repo->forceFill([
                'repo_name' => $fullName,
                'remote_url' => $htmlUrl,
                'default_branch' => $branch,
                'status' => 'pushed',
            ])->save();

            $devops = Agent::query()->where('slug', 'devops-engineer')->first();
            $this->orchestrator->logEvent(
                $project,
                $project->phase,
                'repo.pushed',
                'info',
                "Pushed {$project->code} to GitHub ({$fullName} @ ".mb_substr($sha, 0, 7).')',
                $devops,
                $actor,
                null,
                ['remote_url' => $htmlUrl, 'pages_url' => $pagesUrl, 'commit_sha' => $sha],
            );
            $this->audit->recordUserAction(
                $actor,
                'github.repo_pushed',
                'project_repository',
                $repo->id,
                'info',
                ['repo' => $fullName, 'commit_sha' => $sha, 'pages_url' => $pagesUrl],
                $project->id,
            );

            $summary = "Pushed to GitHub: {$htmlUrl} (".mb_substr($sha, 0, 7).')'
                .($pagesUrl ? " | Live URL (GitHub Pages): {$pagesUrl}" : '');

            return [
                'ok' => true,
                'status' => 'pushed',
                'repo' => $repo->fresh(),
                'remote_url' => $htmlUrl,
                'pages_url' => $pagesUrl,
                'commit_sha' => $sha,
                'message' => $summary,
            ];
        } catch (Throwable $e) {
            $safeErr = mb_substr($this->scrubSecret($e->getMessage(), $token), 0, 300);
            $repo->forceFill(['status' => 'push_failed'])->save();

            return [
                'ok' => false,
                'status' => 'push_failed',
                'repo' => $repo->fresh(),
                'remote_url' => $repo->remote_url,
                'pages_url' => $project->target_url,
                'commit_sha' => $sha,
                'message' => "Local commit succeeded ({$sha}), but GitHub push failed: {$safeErr}",
            ];
        }
    }

    /** @return array{full_name:string, clone_url:string, html_url:string} */
    private function ensureGitHubRepo(string $token, string $owner, string $repoName, Project $project, string $visibility): array
    {
        $headers = [
            'Accept' => 'application/vnd.github+json',
            'X-GitHub-Api-Version' => '2022-11-28',
        ];

        $check = Http::withToken($token)->withHeaders($headers)->timeout(15)
            ->get("https://api.github.com/repos/{$owner}/{$repoName}");

        if ($check->successful()) {
            return [
                'full_name' => (string) $check->json('full_name'),
                'clone_url' => (string) $check->json('clone_url'),
                'html_url' => (string) $check->json('html_url'),
            ];
        }

        if ($check->status() !== 404) {
            throw new \RuntimeException('GitHub API lookup failed HTTP '.$check->status().': '.mb_substr($check->body(), 0, 200));
        }

        $me = Http::withToken($token)->withHeaders($headers)->timeout(10)->get('https://api.github.com/user');
        $login = strtolower((string) $me->json('login', ''));
        $createUrl = ($login !== '' && $login === strtolower($owner))
            ? 'https://api.github.com/user/repos'
            : "https://api.github.com/orgs/{$owner}/repos";

        $created = Http::withToken($token)->withHeaders($headers)->timeout(20)->post($createUrl, [
            'name' => $repoName,
            'description' => mb_substr("{$project->code}: {$project->name} (generated by DEVFORGE AI)", 0, 240),
            'private' => $visibility !== 'public',
            'auto_init' => false,
        ]);

        if ($created->failed()) {
            throw new \RuntimeException('GitHub repo create failed HTTP '.$created->status().': '.mb_substr($created->body(), 0, 220));
        }

        return [
            'full_name' => (string) $created->json('full_name'),
            'clone_url' => (string) $created->json('clone_url'),
            'html_url' => (string) $created->json('html_url'),
        ];
    }

    private function enablePages(string $token, string $fullName, string $branch): ?string
    {
        $headers = [
            'Accept' => 'application/vnd.github+json',
            'X-GitHub-Api-Version' => '2022-11-28',
        ];
        $res = Http::withToken($token)->withHeaders($headers)->timeout(15)
            ->post("https://api.github.com/repos/{$fullName}/pages", [
                'source' => ['branch' => $branch, 'path' => '/'],
            ]);

        if ($res->successful() && filled($res->json('html_url'))) {
            return (string) $res->json('html_url');
        }
        if ($res->status() === 409) {
            $get = Http::withToken($token)->withHeaders($headers)->timeout(10)
                ->get("https://api.github.com/repos/{$fullName}/pages");
            if ($get->successful() && filled($get->json('html_url'))) {
                return (string) $get->json('html_url');
            }
        }

        return null;
    }

    private function repoSlug(Project $project): string
    {
        $base = Str::slug($project->code.'-'.$project->name);

        return mb_substr($base !== '' ? $base : strtolower($project->code), 0, 80);
    }

    /** @param array<int, string> $args */
    private function runGit(string $dir, array $args): string
    {
        $ceiling = dirname((string) realpath($dir));
        $proc = new Process(array_merge(['git'], $args), $dir, [
            'GIT_CEILING_DIRECTORIES' => $ceiling,
            'GIT_DISCOVERY_ACROSS_FILESYSTEM' => '0',
        ]);
        $proc->setTimeout(25);
        $proc->run();

        if (! $proc->isSuccessful()) {
            throw new \RuntimeException(trim($proc->getErrorOutput() ?: $proc->getOutput()));
        }

        return $proc->getOutput();
    }

    private function scrubSecret(string $text, ?string $secret): string
    {
        if (filled($secret)) {
            $text = str_replace((string) $secret, '[REDACTED]', $text);
            $text = str_replace(base64_encode('x-access-token:'.$secret), '[REDACTED]', $text);
        }

        return $text;
    }
}
