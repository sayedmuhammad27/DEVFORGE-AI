<?php

namespace App\Services;

use App\Models\Agent;
use App\Models\DesignSketch;
use App\Models\Project;
use App\Models\Task;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Str;
use Symfony\Component\Process\Process;
use Throwable;

class WorkPreviewImageService
{
    private const ROLE_COLORS = [
        'ceo' => [234, 179, 8],
        'project-manager' => [20, 184, 166],
        'business-analyst' => [217, 119, 6],
        'system-architect' => [56, 189, 248],
        'ui-ux-designer' => [244, 114, 182],
        'frontend-developer' => [6, 182, 212],
        'backend-developer' => [249, 115, 22],
        'database-engineer' => [129, 140, 248],
        'qa-engineer' => [34, 197, 94],
        'security-engineer' => [239, 68, 68],
        'code-reviewer' => [180, 83, 9],
        'devops-engineer' => [132, 204, 22],
        'customer-relations-manager' => [245, 158, 11],
    ];

    /**
     * Produce a real PNG image representing an agent's finished work:
     * - UI/UX Designer: uses real FigCraft rendered PNG when present.
     * - Frontend Developer: captures real headless Edge/Chrome screenshot of index.html when available.
     * - All other roles (or fallbacks): renders a crisp 1200x675 Dark Obsidian summary/code PNG via PHP GD.
     *
     * @param  array<int, string>  $writtenFiles
     * @return array{path:?string, kind:string}
     */
    public function createDeliverableImage(
        Project $project,
        Agent $agent,
        ?Task $task,
        string $statusLabel,
        string $bodyText,
        string $nextTip,
        array $writtenFiles = [],
        ?DesignSketch $sketch = null,
    ): array {
        $dir = $this->previewDir($project);
        $tag = Str::slug(($task?->code ?: $project->code).'-'.$agent->slug).'-'.time();

        // 1. UI/UX Designer: real FigCraft PNG preview.
        if ($agent->slug === 'ui-ux-designer' && $sketch) {
            $pngRel = (string) data_get($sketch->canvas_data, 'figcraft_png', '');
            if ($pngRel !== '' && ! str_contains($pngRel, '..')) {
                $full = base_path($pngRel);
                if (is_file($full) && filesize($full) > 512) {
                    return ['path' => $full, 'kind' => 'figcraft_png'];
                }
            }
        }

        // 2. Frontend Developer: real headless Edge/Chrome screenshot of built web app.
        if ($agent->slug === 'frontend-developer' && ! app()->runningUnitTests()) {
            $screenshotPath = $dir.DIRECTORY_SEPARATOR.$tag.'-app.png';
            if ($this->captureAppScreenshot($project, $screenshotPath)) {
                return ['path' => $screenshotPath, 'kind' => 'app_screenshot'];
            }
        }

        // 3. Universal Dark Obsidian GD Work Card for every deliverable/code/report.
        if (! extension_loaded('gd')) {
            return ['path' => null, 'kind' => 'unavailable'];
        }

        $cardPath = $dir.DIRECTORY_SEPARATOR.$tag.'-card.png';
        $ok = $this->renderGdCard(
            outputPath: $cardPath,
            project: $project,
            agent: $agent,
            task: $task,
            statusLabel: $statusLabel,
            bodyText: $bodyText,
            nextTip: $nextTip,
            writtenFiles: $writtenFiles,
        );

        return ['path' => $ok ? $cardPath : null, 'kind' => $ok ? 'gd_card' : 'error'];
    }

    public function buildReviewHint(string $agentSlug, bool $isId = true): string
    {
        $idHints = [
            'ceo' => 'Cek: apakah tujuan & prioritas sudah pas? Balas "ubah prioritas/scope..." jika ada koreksi.',
            'project-manager' => 'Cek: urutan kerja tim. Balas langsung jika ada fitur mendesak yang ingin didahulukan.',
            'business-analyst' => 'Cek: daftar fitur & alur pengguna. Tambah fitur yang kurang lewat balasan biasa.',
            'system-architect' => 'Cek: rancangan modul & integrasi. Balas jika ada layanan luar yang wajib terhubung.',
            'ui-ux-designer' => 'Cek: tata letak wireframe & warna. Balas catatan desain kapan saja untuk revisi sketsa.',
            'database-engineer' => 'Cek: tabel & data yang disimpan. Balas jika ada kolom tambahan (misal: diskon, cabang).',
            'backend-developer' => 'Cek: aturan bisnis & endpoint API. Balas jika ada logika hitung atau hak akses tambahan.',
            'frontend-developer' => 'Cek: tampilan & interaksi web. Buka Live Preview atau balas bagian yang ingin diubah.',
            'qa-engineer' => 'Cek: skenario tes & temuan bug. Balas jika ada alur penting lain yang wajib diuji.',
            'security-engineer' => 'Cek: audit keamanan. Balas jika ada data sensitif tambahan yang harus diproteksi.',
            'code-reviewer' => 'Cek: catatan kualitas kode (Ponytail). Semua kekurangan asli disampaikan tanpa basa-basi.',
            'devops-engineer' => 'Cek: kesiapan rilis, repo GitHub, & backup. Deploy produksi tetap menunggu persetujuan tegas Anda.',
        ];
        $enHints = [
            'ceo' => 'Check: goals and priority fit. Reply naturally to adjust scope.',
            'project-manager' => 'Check: task order. Reply if any feature should move earlier.',
            'business-analyst' => 'Check: feature list and user flows. Reply to add missing requirements.',
            'system-architect' => 'Check: modules and integrations. Reply if external services are required.',
            'ui-ux-designer' => 'Check: wireframe layout and colors. Reply with design notes to revise.',
            'database-engineer' => 'Check: tables and fields. Reply to add extra columns or constraints.',
            'backend-developer' => 'Check: business rules and endpoints. Reply to adjust logic or roles.',
            'frontend-developer' => 'Check: UI and interactions. Open Live Preview or reply with tweaks.',
            'qa-engineer' => 'Check: tested flows and bugs. Reply with extra edge cases to verify.',
            'security-engineer' => 'Check: security findings. Reply if sensitive data needs tighter guards.',
            'code-reviewer' => 'Check: Ponytail code review defects. All flaws are reported candidly.',
            'devops-engineer' => 'Check: GitHub repo, backup, and staging readiness. Production waits for your approval.',
        ];

        return ($isId ? $idHints : $enHints)[$agentSlug]
            ?? ($isId ? 'Balas dengan bahasa biasa jika ada fitur yang ingin ditambah atau diubah.' : 'Reply in plain language to add or revise anything.');
    }

    private function previewDir(Project $project): string
    {
        $slug = Str::slug($project->code.'-'.$project->name);
        $dir = app(WorkspaceManager::class)->rootPath()
            .DIRECTORY_SEPARATOR.'_previews'
            .DIRECTORY_SEPARATOR.mb_substr($slug !== '' ? $slug : strtolower($project->code), 0, 72);
        File::ensureDirectoryExists($dir);

        return $dir;
    }

    private function captureAppScreenshot(Project $project, string $outputPath): bool
    {
        $browser = $this->findHeadlessBrowser();
        if (! $browser) {
            return false;
        }

        $html = app(ProjectCodeService::class)->buildSandboxedPreviewHtml($project);
        if ($html === null || trim($html) === '') {
            return false;
        }

        $tmpHtml = sys_get_temp_dir().DIRECTORY_SEPARATOR.'devforge-shot-'.Str::random(8).'.html';
        File::put($tmpHtml, $html);

        try {
            $fileUrl = 'file:///'.ltrim(str_replace('\\', '/', $tmpHtml), '/');
            $proc = new Process([
                $browser,
                '--headless=new',
                '--disable-gpu',
                '--disable-extensions',
                '--disable-background-networking',
                '--hide-scrollbars',
                '--run-all-compositor-stages-before-draw',
                '--virtual-time-budget=2000',
                '--window-size=1280,800',
                '--screenshot='.$outputPath,
                $fileUrl,
            ]);
            $proc->setTimeout(18);
            $proc->run();

            return is_file($outputPath) && filesize($outputPath) > 2048;
        } catch (Throwable) {
            return false;
        } finally {
            @unlink($tmpHtml);
        }
    }

    private function findHeadlessBrowser(): ?string
    {
        $candidates = PHP_OS_FAMILY === 'Windows'
            ? [
                'C:\\Program Files (x86)\\Microsoft\\Edge\\Application\\msedge.exe',
                'C:\\Program Files\\Microsoft\\Edge\\Application\\msedge.exe',
                'C:\\Program Files\\Google\\Chrome\\Application\\chrome.exe',
                'C:\\Program Files (x86)\\Google\\Chrome\\Application\\chrome.exe',
            ]
            : ['/usr/bin/chromium', '/usr/bin/chromium-browser', '/usr/bin/google-chrome'];

        foreach ($candidates as $path) {
            if (is_file($path)) {
                return $path;
            }
        }

        return null;
    }

    /** @param array<int, string> $writtenFiles */
    private function renderGdCard(
        string $outputPath,
        Project $project,
        Agent $agent,
        ?Task $task,
        string $statusLabel,
        string $bodyText,
        string $nextTip,
        array $writtenFiles,
    ): bool {
        $w = 1200;
        $h = 675;
        $im = imagecreatetruecolor($w, $h);
        if (! $im) {
            return false;
        }

        $bg = imagecolorallocate($im, 9, 9, 11);
        $panel = imagecolorallocate($im, 18, 19, 24);
        $elevated = imagecolorallocate($im, 24, 26, 34);
        $border = imagecolorallocate($im, 39, 42, 52);
        $ink = imagecolorallocate($im, 244, 244, 245);
        $muted = imagecolorallocate($im, 161, 161, 170);
        $codeInk = imagecolorallocate($im, 228, 228, 231);
        [$ar, $ag, $ab] = self::ROLE_COLORS[$agent->slug] ?? [251, 146, 60];
        $accent = imagecolorallocate($im, $ar, $ag, $ab);
        $amberBg = imagecolorallocate($im, 39, 23, 5);
        $amberTxt = imagecolorallocate($im, 251, 191, 36);
        $green = imagecolorallocate($im, 74, 222, 128);
        $red = imagecolorallocate($im, 248, 113, 113);

        $statusUpper = strtoupper($statusLabel);
        $statusColor = str_contains($statusUpper, 'FAIL') || str_contains($statusUpper, 'BLOCK')
            ? $red
            : (str_contains($statusUpper, 'INPUT') || str_contains($statusUpper, 'WAIT') ? $amberTxt : $green);

        imagefilledrectangle($im, 0, 0, $w, $h, $bg);
        imagefilledrectangle($im, 28, 28, $w - 28, $h - 28, $panel);
        imagerectangle($im, 28, 28, $w - 28, $h - 28, $border);
        // Accent top rail.
        imagefilledrectangle($im, 28, 28, $w - 28, 36, $accent);

        $fontSans = $this->findFont(['C:\\Windows\\Fonts\\segoeui.ttf', 'C:\\Windows\\Fonts\\arial.ttf', '/usr/share/fonts/truetype/dejavu/DejaVuSans.ttf']);
        $fontBold = $this->findFont(['C:\\Windows\\Fonts\\segoeuib.ttf', 'C:\\Windows\\Fonts\\arialbd.ttf', '/usr/share/fonts/truetype/dejavu/DejaVuSans-Bold.ttf']) ?: $fontSans;
        $fontMono = $this->findFont(['C:\\Windows\\Fonts\\consola.ttf', 'C:\\Windows\\Fonts\\cour.ttf', '/usr/share/fonts/truetype/dejavu/DejaVuSansMono.ttf']) ?: $fontSans;
        $useTtf = function_exists('imagettftext') && $fontSans !== null;

        $drawText = static function (int $size, int $x, int $y, int $color, string $text, ?string $font) use ($im, $useTtf): void {
            $safe = preg_replace('/[^\x20-\x7E\xA0-\xFF]/u', '', $text) ?? $text;
            if ($useTtf && $font !== null) {
                @imagettftext($im, $size, 0, $x, $y, $color, $font, $safe);
            } else {
                imagestring($im, 4, $x, max(4, $y - 14), $safe, $color);
            }
        };

        // Header line.
        $drawText(11, 56, 74, $accent, strtoupper("DEVFORGE AI  |  {$project->code}  |  ".($task?->code ?: 'PHASE '.$project->phase)), $fontBold);
        $drawText(22, 56, 114, $ink, mb_substr($agent->name, 0, 42), $fontBold);
        $drawText(12, 56, 140, $muted, mb_substr($task?->title ?: $project->name, 0, 88), $fontSans);

        // Status badge right.
        imagefilledrectangle($im, $w - 230, 62, $w - 56, 100, $elevated);
        imagerectangle($im, $w - 230, 62, $w - 56, 100, $statusColor);
        $drawText(12, $w - 210, 87, $statusColor, mb_substr($statusUpper, 0, 18), $fontBold);

        // Written files chip bar (if any).
        $codeTop = 160;
        if ($writtenFiles !== []) {
            imagefilledrectangle($im, 56, $codeTop, $w - 56, $codeTop + 34, $elevated);
            imagerectangle($im, 56, $codeTop, $w - 56, $codeTop + 34, $border);
            $drawText(11, 70, $codeTop + 22, $accent, 'FILES: '.mb_substr(implode(', ', $writtenFiles), 0, 96), $fontMono);
            $codeTop += 46;
        }

        // Main output box.
        $codeBottom = $h - 118;
        imagefilledrectangle($im, 56, $codeTop, $w - 56, $codeBottom, $bg);
        imagerectangle($im, 56, $codeTop, $w - 56, $codeBottom, $border);

        $lines = $this->wrapTextLines($bodyText, 102, 16);
        $lineY = $codeTop + 30;
        foreach ($lines as $ln) {
            if ($lineY > $codeBottom - 16) {
                break;
            }
            $drawText(11, 72, $lineY, $codeInk, $ln, $fontMono);
            $lineY += 23;
        }

        // Actionable bottom review bar ("What to check / add next").
        imagefilledrectangle($im, 56, $h - 102, $w - 56, $h - 48, $amberBg);
        imagerectangle($im, 56, $h - 102, $w - 56, $h - 48, $accent);
        $tipLines = $this->wrapTextLines($nextTip, 108, 2);
        $drawText(11, 72, $h - 78, $amberTxt, $tipLines[0] ?? 'Balas di Telegram jika ada revisi atau fitur tambahan.', $fontBold);
        if (isset($tipLines[1])) {
            $drawText(10, 72, $h - 58, $ink, $tipLines[1], $fontSans);
        }

        $ok = imagepng($im, $outputPath, 6);
        imagedestroy($im);

        return $ok && is_file($outputPath);
    }

    /** @return array<int, string> */
    private function wrapTextLines(string $text, int $maxChars, int $maxLines): array
    {
        $clean = str_replace(["\r\n", "\r"], "\n", trim($text));
        $rawLines = explode("\n", $clean);
        $out = [];

        foreach ($rawLines as $raw) {
            $line = rtrim($raw);
            if ($line === '') {
                $out[] = '';
            } else {
                foreach (explode("\n", wordwrap($line, $maxChars, "\n", true)) as $part) {
                    $out[] = $part;
                }
            }
            if (count($out) >= $maxLines) {
                break;
            }
        }

        if (count($out) > $maxLines) {
            $out = array_slice($out, 0, $maxLines);
            $out[$maxLines - 1] = mb_substr($out[$maxLines - 1], 0, max(10, $maxChars - 4)).' ...';
        }

        return $out;
    }

    /** @param array<int, string> $candidates */
    private function findFont(array $candidates): ?string
    {
        foreach ($candidates as $path) {
            if (is_file($path)) {
                return $path;
            }
        }

        return null;
    }
}
