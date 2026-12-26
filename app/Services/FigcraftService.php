<?php

namespace App\Services;

use App\Models\CompanySetting;
use App\Models\DesignSketch;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Str;
use Symfony\Component\Process\Process;
use Throwable;

class FigcraftService
{
    public function cliBinaryPath(): ?string
    {
        $configured = trim((string) CompanySetting::getValue('figcraft_cli_path', ''));
        if ($configured !== '' && is_file($configured)) {
            return $configured;
        }

        $candidates = PHP_OS_FAMILY === 'Windows'
            ? ['D:\\Art Craft\\FigCraft\\figcraft-cli.exe']
            : ['/usr/local/bin/figcraft-cli', '/usr/bin/figcraft-cli'];

        foreach ($candidates as $path) {
            if (is_file($path)) {
                return $path;
            }
        }

        $found = trim((string) shell_exec(PHP_OS_FAMILY === 'Windows' ? 'where figcraft-cli 2>NUL' : 'command -v figcraft-cli 2>/dev/null'));

        return $found !== '' ? strtok($found, "\r\n") ?: null : null;
    }

    public function isLiveRpcAvailable(string $host = '127.0.0.1', int $port = 8765): bool
    {
        $errno = 0;
        $errstr = '';
        $fp = @fsockopen($host, $port, $errno, $errstr, 0.3);
        if (is_resource($fp)) {
            fclose($fp);

            return true;
        }

        return false;
    }

    /** @return array{cli_path:?string, cli_ready:bool, rpc_live:bool, mcp_url:string} */
    public function status(): array
    {
        $cli = $this->cliBinaryPath();

        return [
            'cli_path' => $cli,
            'cli_ready' => $cli !== null,
            'rpc_live' => $this->isLiveRpcAvailable(),
            'mcp_url' => (string) CompanySetting::getValue('figcraft_mcp_url', ''),
        ];
    }

    /**
     * Build a real local .figcraft file and PNG preview from a DesignSketch via figcraft-cli.exe.
     *
     * @return array{ok:bool, figcraft_path:?string, png_rel:?string, mode:string, error:?string}
     */
    public function renderSketch(DesignSketch $sketch): array
    {
        $cli = $this->cliBinaryPath();
        if (! $cli) {
            return ['ok' => false, 'figcraft_path' => null, 'png_rel' => null, 'mode' => 'unavailable', 'error' => 'figcraft-cli binary not found locally.'];
        }

        $outDir = base_path('agent-workspaces/ui-ux-designer/figcraft');
        File::ensureDirectoryExists($outDir);

        $baseName = Str::slug($sketch->title).'-v'.$sketch->version.'-s'.$sketch->id;
        $scriptPath = $outDir.DIRECTORY_SEPARATOR.$baseName.'.script.json';
        $figPath = $outDir.DIRECTORY_SEPARATOR.$baseName.'.figcraft';
        $pngPath = $outDir.DIRECTORY_SEPARATOR.$baseName.'.png';

        $canvas = $sketch->canvas_data ?? [];
        $cw = max(320, (int) data_get($canvas, 'canvas.w', 640));
        $ch = max(240, (int) data_get($canvas, 'canvas.h', 360));
        $pal = (array) data_get($canvas, 'palette', []);
        $bg = $this->safeHex($pal['bg'] ?? null, '#0B0C10');
        $surface = $this->safeHex($pal['surface'] ?? null, '#161922');
        $text = $this->safeHex($pal['text'] ?? null, '#F4F4F5');
        $accent = $this->safeHex($pal['accent'] ?? null, '#FB923C');

        $scale = 2;
        $fw = $cw * $scale;
        $fh = $ch * $scale;

        $steps = [
            [
                'command' => 'frame.create',
                'params' => [
                    'name' => mb_substr($sketch->title, 0, 60),
                    'x' => 0,
                    'y' => 0,
                    'width' => $fw,
                    'height' => $fh,
                    'props' => ['fill' => $bg, 'clip' => true],
                ],
            ],
        ];

        foreach ((array) data_get($canvas, 'blocks', []) as $idx => $b) {
            $bx = (int) ($b['x'] ?? 0) * $scale;
            $by = (int) ($b['y'] ?? 0) * $scale;
            $bw = max(80, (int) ($b['w'] ?? 120) * $scale);
            $bh = max(48, (int) ($b['h'] ?? 40) * $scale);
            $tone = (string) ($b['tone'] ?? 'panel');
            $fill = $tone === 'accent' ? '#1E1B2E' : ($tone === 'dark' ? '#121318' : $surface);
            $stroke = $tone === 'accent' ? $accent : '#343846';
            $label = mb_substr(trim((string) ($b['label'] ?? 'Region')), 0, 48);

            $steps[] = [
                'command' => 'shape.rectangle',
                'params' => [
                    'name' => 'region-'.($idx + 1),
                    'x' => $bx,
                    'y' => $by,
                    'width' => $bw,
                    'height' => $bh,
                    'props' => [
                        'fill' => $fill,
                        'stroke' => $stroke,
                        'strokeWeight' => 2,
                        'cornerRadius' => 14,
                    ],
                ],
            ];
            $steps[] = [
                'command' => 'text.create',
                'params' => [
                    'name' => 'label-'.($idx + 1),
                    'text' => $label,
                    'x' => $bx + 24,
                    'y' => $by + 20,
                    'width' => max(60, $bw - 48),
                    'props' => [
                        'fontFamily' => 'Inter',
                        'fontStyle' => 'SemiBold',
                        'fontSize' => 22,
                        'fill' => $text,
                    ],
                ],
            ];
        }

        File::put($scriptPath, json_encode($steps, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES));

        try {
            $proc = new Process([
                $cli,
                'run',
                $scriptPath,
                '--out',
                $figPath,
                '--automation-write-root',
                $outDir,
                '--no-system-fonts',
            ], base_path());
            $proc->setTimeout(25);
            $proc->run();

            if (! $proc->isSuccessful() || ! File::isFile($figPath)) {
                return [
                    'ok' => false,
                    'figcraft_path' => null,
                    'png_rel' => null,
                    'mode' => 'cli_error',
                    'error' => mb_substr(trim($proc->getErrorOutput() ?: $proc->getOutput()), 0, 260),
                ];
            }

            $renderProc = new Process([
                $cli,
                'render',
                '--out',
                $pngPath,
                '--automation-write-root',
                $outDir,
                '--no-system-fonts',
                $figPath,
            ], base_path());
            $renderProc->setTimeout(20);
            $renderProc->run();

            $relFig = 'agent-workspaces/ui-ux-designer/figcraft/'.basename($figPath);
            $pngRel = File::isFile($pngPath) ? 'agent-workspaces/ui-ux-designer/figcraft/'.basename($pngPath) : null;

            return [
                'ok' => true,
                'figcraft_path' => $relFig,
                'png_rel' => $pngRel,
                'mode' => 'figcraft_local',
                'error' => null,
            ];
        } catch (Throwable $e) {
            return ['ok' => false, 'figcraft_path' => null, 'png_rel' => null, 'mode' => 'cli_error', 'error' => mb_substr($e->getMessage(), 0, 260)];
        }
    }

    private function safeHex(mixed $val, string $fallback): string
    {
        return is_string($val) && preg_match('/^#[0-9a-fA-F]{6}$/', trim($val)) ? strtoupper(trim($val)) : $fallback;
    }
}
