# Troubleshooting

## `python3` fails on Windows (`The file cannot be accessed by the system`)
Windows ships an App Execution Alias stub for `python3.exe`. Use `python` instead (Python 3.13 is detected automatically by `DesignSystemService` when `PHP_OS_FAMILY === 'Windows'`).

## `uipro init --ai antigravity` cannot fetch versions offline
Pass `--offline` to use bundled CLI templates and assets:
```powershell
uipro init --ai antigravity --offline
```

## `ModelGateway` returns "has no API key configured"
Provider rows start intentionally unconfigured. Open `/models`, enter a valid API key for OpenAI, Anthropic, or Google Gemini (or start local Ollama at `http://127.0.0.1:11434/v1`), and save. DEVFORGE AI does not fabricate AI responses when providers are unconfigured.

## PostgreSQL extension not enabled in XAMPP PHP
`php_pdo_pgsql.dll` and `php_pgsql.dll` ship inside `D:\Xampp\php\ext`. To connect XAMPP PHP to PostgreSQL, uncomment `extension=pdo_pgsql` and `extension=pgsql` in `D:\Xampp\php\php.ini`, restart PHP, and configure `DB_CONNECTION=pgsql` in `.env`.

## 3D Office shows 2D Map fallback
If WebGL is disabled or unsupported in the browser/GPU driver, DEVFORGE AI automatically opens the functional 2D Map fallback so all 12 rooms and 9 shared facilities remain clickable.
