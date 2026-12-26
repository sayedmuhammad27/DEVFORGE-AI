<?php

namespace App\Services;

use App\Models\Project;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Str;
use RuntimeException;
use ZipArchive;

class ProjectCodeService
{
    private const ALLOWED_EXTENSIONS = [
        'html', 'htm', 'css', 'js', 'mjs', 'json', 'php', 'sql', 'md',
        'txt', 'svg', 'xml', 'csv', 'yaml', 'yml', 'toml', 'example',
    ];

    public function projectsRoot(): string
    {
        $base = app(WorkspaceManager::class)->rootPath();
        $root = $base.DIRECTORY_SEPARATOR.'_projects';
        File::ensureDirectoryExists($root);

        return $root;
    }

    public function projectDir(Project $project): string
    {
        $slug = Str::slug($project->code.'-'.$project->name);
        $slug = mb_substr($slug !== '' ? $slug : strtolower($project->code), 0, 72);
        $dir = $this->projectsRoot().DIRECTORY_SEPARATOR.$slug;
        File::ensureDirectoryExists($dir);

        return $dir;
    }

    public function relativeProjectDir(Project $project): string
    {
        $slug = basename($this->projectDir($project));

        return 'agent-workspaces/_projects/'.$slug;
    }

    public function resolveSafeFile(Project $project, string $relativePath): string
    {
        $dir = realpath($this->projectDir($project));
        if ($dir === false) {
            throw new RuntimeException('Project directory could not be resolved.');
        }

        $clean = ltrim(str_replace(['\\', "\0"], ['/', ''], $relativePath), '/');
        if ($clean === '' || str_contains($clean, '..')) {
            throw new RuntimeException('Invalid project file path.');
        }

        foreach (explode('/', $clean) as $segment) {
            if ($segment === '' || $segment === '.git' || str_starts_with($segment, '.env')) {
                throw new RuntimeException('Access to restricted path segment is blocked.');
            }
        }

        $target = $dir.DIRECTORY_SEPARATOR.str_replace('/', DIRECTORY_SEPARATOR, $clean);
        $parent = realpath(dirname($target));
        if ($parent !== false && $parent !== $dir && ! str_starts_with($parent, $dir.DIRECTORY_SEPARATOR)) {
            throw new RuntimeException('Resolved file path escaped project directory.');
        }

        return $target;
    }

    /**
     * Extract real code files from fenced LLM markdown blocks and write them safely into the project repo.
     * Supports:
     *   ```html:index.html
     *   ```php:app/Http/Controllers/PosController.php
     *   ```css\n/* FILE: styles.css * /\n...
     *   ```html\n<!-- FILE: index.html -->\n...
     *   ```sql\n-- FILE: database/schema.sql\n...
     *
     * @return array<int, string>
     */
    public function extractAndWriteFiles(Project $project, string $markdown, ?string $defaultFallbackFile = null): array
    {
        $written = [];
        $pattern = '/```([a-zA-Z0-9_.\-\/]*)(?:[:\s]+([a-zA-Z0-9_.\-\/]+))?\r?\n([\s\S]*?)```/';

        if (preg_match_all($pattern, $markdown, $matches, PREG_SET_ORDER)) {
            foreach ($matches as $m) {
                $lang = strtolower(trim($m[1]));
                $headerPath = trim((string) ($m[2] ?? ''));
                $body = $m[3];

                if ($headerPath === '' && str_contains($lang, ':')) {
                    [$lang, $headerPath] = explode(':', $lang, 2);
                }

                $path = $this->cleanCandidatePath($headerPath);
                if ($path === null) {
                    $path = $this->extractPathFromBodyHeader($body);
                }
                if ($path === null && str_contains($lang, '/')) {
                    $path = $this->cleanCandidatePath($lang);
                }
                if ($path === null && $defaultFallbackFile !== null && $this->looksLikeFileContent($lang, $body)) {
                    $path = $this->cleanCandidatePath($defaultFallbackFile);
                    $defaultFallbackFile = null;
                }
                if ($path === null || ! $this->isAllowedFile($path)) {
                    continue;
                }

                $trimmedBody = trim($body);
                if ($trimmedBody === '') {
                    continue;
                }

                $full = $this->resolveSafeFile($project, $path);
                File::ensureDirectoryExists(dirname($full));
                File::put($full, rtrim($body)."\n");
                $written[] = $path;
            }
        }

        if ($written === [] && $defaultFallbackFile !== null && $this->looksLikeRawHtml($markdown)) {
            $path = $this->cleanCandidatePath($defaultFallbackFile);
            if ($path !== null && $this->isAllowedFile($path)) {
                $full = $this->resolveSafeFile($project, $path);
                File::ensureDirectoryExists(dirname($full));
                File::put($full, trim($markdown)."\n");
                $written[] = $path;
            }
        }

        return array_values(array_unique($written));
    }

    public function syncDocsAndDesigns(Project $project): void
    {
        $project->loadMissing(['artifacts', 'designSketches']);

        foreach ($project->artifacts as $art) {
            if ($art->type === 'clarification_request' || ! $art->file_path) {
                continue;
            }
            $src = base_path($art->file_path);
            $allowedRoot = realpath(app(WorkspaceManager::class)->rootPath());
            $realSrc = realpath($src);
            if (! $allowedRoot || ! $realSrc || ! str_starts_with($realSrc, $allowedRoot.DIRECTORY_SEPARATOR) || ! is_file($realSrc)) {
                continue;
            }

            $destRel = 'docs/'.basename($realSrc);
            $dest = $this->resolveSafeFile($project, $destRel);
            File::ensureDirectoryExists(dirname($dest));
            File::copy($realSrc, $dest);
        }

        foreach ($project->designSketches as $sketch) {
            $pngRel = (string) data_get($sketch->canvas_data, 'figcraft_png', '');
            if ($pngRel !== '' && ! str_contains($pngRel, '..')) {
                $src = base_path($pngRel);
                if (is_file($src)) {
                    $dest = $this->resolveSafeFile($project, 'design/'.basename($src));
                    File::ensureDirectoryExists(dirname($dest));
                    File::copy($src, $dest);
                }
            }
        }

        $readmePath = $this->resolveSafeFile($project, 'README.md');
        if (! File::isFile($readmePath)) {
            $lines = [
                "# {$project->name} ({$project->code})",
                '',
                $project->brief,
                '',
                '## Generated by DEVFORGE AI',
                '- Stack: '.$project->stack,
                '- Phase: '.$project->phase.'/13 ('.$project->phaseLabel().')',
                '- Preview: open `index.html` in any browser (or use Live Preview inside DEVFORGE AI).',
            ];
            File::put($readmePath, implode("\n", $lines)."\n");
        }

        $gitignore = $this->resolveSafeFile($project, '.gitignore');
        if (! File::isFile($gitignore)) {
            File::put($gitignore, ".env\nvendor/\nnode_modules/\n.DS_Store\nThumbs.db\n");
        }
    }

    /** @return array<int, array{path:string, size_bytes:int, extension:string, modified_at:string, is_previewable:bool}> */
    public function listFiles(Project $project): array
    {
        $dir = realpath($this->projectDir($project));
        if ($dir === false || ! File::isDirectory($dir)) {
            return [];
        }

        $items = [];
        foreach (File::allFiles($dir) as $file) {
            $rel = str_replace('\\', '/', $file->getRelativePathname());
            if (str_starts_with($rel, '.git/') || str_contains($rel, '/.git/')) {
                continue;
            }
            $ext = strtolower($file->getExtension());
            $items[] = [
                'path' => $rel,
                'size_bytes' => $file->getSize(),
                'extension' => $ext,
                'modified_at' => date('Y-m-d H:i', $file->getMTime()),
                'is_previewable' => in_array($rel, ['index.html', 'public/index.html'], true),
            ];
        }

        usort($items, fn (array $a, array $b): int => strcmp($a['path'], $b['path']));

        return $items;
    }

    public function readFile(Project $project, string $relativePath, int $maxBytes = 262144): string
    {
        $full = $this->resolveSafeFile($project, $relativePath);
        if (! File::isFile($full)) {
            throw new RuntimeException("File not found: {$relativePath}");
        }

        $content = File::get($full);

        return mb_strlen($content) > $maxBytes
            ? mb_substr($content, 0, $maxBytes)."\n\n/* ... truncated at 256KB ... */"
            : $content;
    }

    public function entryHtmlPath(Project $project): ?string
    {
        foreach (['index.html', 'public/index.html'] as $candidate) {
            try {
                $full = $this->resolveSafeFile($project, $candidate);
                if (File::isFile($full)) {
                    return $candidate;
                }
            } catch (RuntimeException) {
                continue;
            }
        }

        return null;
    }

    /**
     * Build a single self-contained HTML string by inlining relative local CSS/JS files
     * so the preview runs cleanly inside an opaque-origin iframe (`sandbox="allow-scripts allow-forms allow-modals"`).
     */
    public function buildSandboxedPreviewHtml(Project $project): ?string
    {
        $entry = $this->entryHtmlPath($project);
        if ($entry === null) {
            return null;
        }

        $html = $this->readFile($project, $entry, 524288);
        $baseDir = dirname($entry) === '.' ? '' : dirname($entry).'/';

        $html = preg_replace_callback(
            '/<link\b[^>]*href=["\']([^"\':]+)["\'][^>]*>/i',
            function (array $m) use ($project, $baseDir): string {
                if (! preg_match('/rel=["\']stylesheet["\']/i', $m[0])) {
                    return $m[0];
                }
                $rel = ltrim(preg_replace('/^\.\//', '', $m[1]) ?? $m[1], '/');
                $candidate = str_starts_with($rel, $baseDir) ? $rel : $baseDir.$rel;
                try {
                    $css = $this->readFile($project, $candidate, 262144);

                    return "<style>\n".$css."\n</style>";
                } catch (RuntimeException) {
                    return $m[0];
                }
            },
            $html
        ) ?? $html;

        $html = preg_replace_callback(
            '/<script\b[^>]*src=["\']([^"\':]+)["\'][^>]*>\s*<\/script>/i',
            function (array $m) use ($project, $baseDir): string {
                $rel = ltrim(preg_replace('/^\.\//', '', $m[1]) ?? $m[1], '/');
                $candidate = str_starts_with($rel, $baseDir) ? $rel : $baseDir.$rel;
                try {
                    $js = $this->readFile($project, $candidate, 262144);

                    return "<script>\n".$js."\n</script>";
                } catch (RuntimeException) {
                    return $m[0];
                }
            },
            $html
        ) ?? $html;

        $storageShim = "<script>(function(){try{var k='__df_test';window.localStorage.setItem(k,'1');window.localStorage.removeItem(k);}catch(e){var m={};var s={getItem:function(k){return Object.prototype.hasOwnProperty.call(m,k)?m[k]:null;},setItem:function(k,v){m[String(k)]=String(v);},removeItem:function(k){delete m[String(k)];},clear:function(){m={};},key:function(i){return Object.keys(m)[i]||null;},get length(){return Object.keys(m).length;}};try{Object.defineProperty(window,'localStorage',{value:s,configurable:true});}catch(e2){}}})();</script>";
        if (stripos($html, '<head>') !== false) {
            $html = preg_replace('/<head>/i', "<head>\n".$storageShim, $html, 1) ?? ($storageShim.$html);
        } else {
            $html = $storageShim."\n".$html;
        }

        return $html;
    }

    public function buildZip(Project $project): string
    {
        if (! class_exists(ZipArchive::class)) {
            throw new RuntimeException('PHP ZipArchive extension is not enabled.');
        }

        $this->syncDocsAndDesigns($project);
        $dir = realpath($this->projectDir($project));
        if ($dir === false) {
            throw new RuntimeException('Project directory not found.');
        }

        $zipPath = sys_get_temp_dir().DIRECTORY_SEPARATOR.Str::slug($project->code.'-'.$project->name).'-'.time().'.zip';
        $zip = new ZipArchive();
        if ($zip->open($zipPath, ZipArchive::CREATE | ZipArchive::OVERWRITE) !== true) {
            throw new RuntimeException('Could not create ZIP archive.');
        }

        foreach (File::allFiles($dir) as $file) {
            $rel = str_replace('\\', '/', $file->getRelativePathname());
            if (str_starts_with($rel, '.git/') || str_contains($rel, '/.git/')) {
                continue;
            }
            $zip->addFile($file->getRealPath(), $rel);
        }

        $zip->close();

        return $zipPath;
    }

    private function extractPathFromBodyHeader(string $body): ?string
    {
        $firstLine = strtok(ltrim($body), "\r\n") ?: '';
        if (preg_match('/^(?:\/\/|#|\/\*|<!--|--)\s*(?:FILE|PATH|FILENAME)\s*[:=]\s*([a-zA-Z0-9_.\-\/]+)/i', trim($firstLine), $m)) {
            return $this->cleanCandidatePath($m[1]);
        }

        return null;
    }

    private function cleanCandidatePath(string $raw): ?string
    {
        $clean = trim($raw, " \t\n\r\0\x0B\"'`");
        $clean = str_replace('\\', '/', $clean);
        if ($clean === '' || str_contains($clean, '..') || str_contains($clean, ':') || strlen($clean) > 160) {
            return null;
        }
        $clean = ltrim((string) preg_replace('#^(?:\./)+#', '', $clean), '/');
        if ($clean === '' || ! preg_match('/^[a-zA-Z0-9_.\-\/]+$/', $clean)) {
            return null;
        }

        return $clean;
    }

    private function isAllowedFile(string $path): bool
    {
        $base = basename($path);
        if (str_starts_with($base, '.env') || $base === '.htaccess') {
            return false;
        }
        if ($base === '.gitignore' || $base === 'Dockerfile') {
            return true;
        }
        $ext = strtolower(pathinfo($path, PATHINFO_EXTENSION));

        return $ext !== '' && in_array($ext, self::ALLOWED_EXTENSIONS, true);
    }

    private function looksLikeFileContent(string $lang, string $body): bool
    {
        return in_array($lang, ['html', 'htm'], true) && str_contains(strtolower($body), '<html');
    }

    private function looksLikeRawHtml(string $text): bool
    {
        return str_contains(strtolower($text), '<!doctype html') && str_contains(strtolower($text), '</html>');
    }
}
