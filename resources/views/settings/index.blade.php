<x-layouts.app title="Company Settings">
    <x-page-header
        title="Company Settings & Governance"
        description="Operational defaults, loop guards, encrypted Telegram Bot control, FigCraft MCP link, and security gates."
    />

    @php
        $map = $settings->keyBy('setting_key');
    @endphp

    <div class="grid gap-6 lg:grid-cols-2">
        <x-panel :accent="true" class="p-6">
            <h2 class="text-sm font-bold text-[#F4F4F5]">Core Governance &amp; Integrations</h2>
            <div class="mt-3"><x-error-summary :errors="$errors" /></div>

            <form method="POST" action="{{ route('settings.update') }}" class="mt-4 space-y-4">
                @csrf
                @method('PUT')

                <div>
                    <label for="company_name" class="block text-sm font-medium text-[#F4F4F5]">Company name</label>
                    <input id="company_name" name="company_name" type="text" required value="{{ old('company_name', $map->get('company_name')?->value ?? 'DEVFORGE AI') }}" class="mt-1 block min-h-[42px] w-full rounded-lg border border-[#343846] bg-[#181A22] px-3 text-sm text-[#F4F4F5]">
                </div>

                <div class="grid gap-4 sm:grid-cols-2">
                    <div>
                        <label for="max_agent_hops" class="block text-sm font-medium text-[#F4F4F5]">Max agent message hops</label>
                        <input id="max_agent_hops" name="max_agent_hops" type="number" min="1" max="30" required value="{{ old('max_agent_hops', $map->get('max_agent_hops')?->value ?? 8) }}" class="mt-1 block min-h-[42px] w-full rounded-lg border border-[#343846] bg-[#181A22] px-3 text-sm text-[#F4F4F5]">
                    </div>
                    <div>
                        <label for="max_daily_budget_usd" class="block text-sm font-medium text-[#F4F4F5]">Daily AI budget ceiling (USD)</label>
                        <input id="max_daily_budget_usd" name="max_daily_budget_usd" type="number" step="0.01" min="1" required value="{{ old('max_daily_budget_usd', $map->get('max_daily_budget_usd')?->value ?? 25.00) }}" class="mt-1 block min-h-[42px] w-full rounded-lg border border-[#343846] bg-[#181A22] px-3 text-sm text-[#F4F4F5]">
                    </div>
                    <div>
                        <label for="approval_ttl_hours" class="block text-sm font-medium text-[#F4F4F5]">Approval TTL (hours)</label>
                        <input id="approval_ttl_hours" name="approval_ttl_hours" type="number" min="1" max="168" required value="{{ old('approval_ttl_hours', $map->get('approval_ttl_hours')?->value ?? 48) }}" class="mt-1 block min-h-[42px] w-full rounded-lg border border-[#343846] bg-[#181A22] px-3 text-sm text-[#F4F4F5]">
                    </div>
                    <div>
                        <label for="docker_network_policy" class="block text-sm font-medium text-[#F4F4F5]">Sandbox network policy</label>
                        <select id="docker_network_policy" name="docker_network_policy" class="mt-1 block min-h-[42px] w-full rounded-lg border border-[#343846] bg-[#181A22] px-3 text-sm text-[#F4F4F5]">
                            @foreach (['none', 'restricted', 'allowlist'] as $pol)
                                <option value="{{ $pol }}" @selected(($map->get('docker_network_policy')?->value ?? 'restricted') === $pol)>{{ $pol }}</option>
                            @endforeach
                        </select>
                    </div>
                </div>

                <div class="space-y-3 border-t border-[#272A34] pt-4">
                    <h3 class="text-xs font-bold uppercase tracking-wide text-[#FB923C]">Telegram Bot Control (Encrypted Write-Only)</h3>
                    <div>
                        <label for="telegram_bot_token" class="flex items-center justify-between text-xs font-medium text-[#F4F4F5]">
                            <span>Telegram Bot Token</span>
                            <span class="font-mono text-[11px] text-[#A1A1AA]">{{ $telegramTokenSet ? 'Configured' : 'Not configured' }}</span>
                        </label>
                        <input id="telegram_bot_token" name="telegram_bot_token" type="password" autocomplete="new-password" placeholder="Leave blank to keep existing token" class="mt-1 block min-h-[42px] w-full rounded-lg border border-[#343846] bg-[#181A22] px-3 font-mono text-xs text-[#F4F4F5] placeholder:text-[#71717A]">
                    </div>
                    <div>
                        <label for="telegram_webhook_secret" class="flex items-center justify-between text-xs font-medium text-[#F4F4F5]">
                            <span>Webhook Secret Token</span>
                            <span class="font-mono text-[11px] text-[#A1A1AA]">{{ $telegramSecretSet ? 'Configured' : 'Not configured' }}</span>
                        </label>
                        <input id="telegram_webhook_secret" name="telegram_webhook_secret" type="password" autocomplete="new-password" placeholder="Random secret for X-Telegram-Bot-Api-Secret-Token" class="mt-1 block min-h-[42px] w-full rounded-lg border border-[#343846] bg-[#181A22] px-3 font-mono text-xs text-[#F4F4F5] placeholder:text-[#71717A]">
                    </div>
                    <div>
                        <label for="workflow_tick_secret" class="flex items-center justify-between text-xs font-medium text-[#F4F4F5]">
                            <span>Auto-Workflow Tick Secret (optional external cron)</span>
                            <span class="font-mono text-[11px] text-[#A1A1AA]">{{ $workflowSecretSet ? 'Configured' : 'Not configured' }}</span>
                        </label>
                        <input id="workflow_tick_secret" name="workflow_tick_secret" type="password" autocomplete="new-password" placeholder="Random secret for X-Workflow-Secret on POST /api/workflow/tick" class="mt-1 block min-h-[42px] w-full rounded-lg border border-[#343846] bg-[#181A22] px-3 font-mono text-xs text-[#F4F4F5] placeholder:text-[#71717A]">
                    </div>
                    <div>
                        <label for="telegram_allowed_user_ids" class="block text-xs font-medium text-[#F4F4F5]">Allowed Telegram User IDs (comma-separated)</label>
                        <input id="telegram_allowed_user_ids" name="telegram_allowed_user_ids" type="text" value="{{ old('telegram_allowed_user_ids', $map->get('telegram_allowed_user_ids')?->value ?? '') }}" placeholder="123456789" class="mt-1 block min-h-[42px] w-full rounded-lg border border-[#343846] bg-[#181A22] px-3 font-mono text-xs text-[#F4F4F5] placeholder:text-[#71717A]">
                    </div>
                    <label for="telegram_auto_dispatch_llm" class="flex min-h-[36px] items-center gap-2 text-xs text-[#F4F4F5]">
                        <input id="telegram_auto_dispatch_llm" name="telegram_auto_dispatch_llm" type="checkbox" value="1" @checked(($map->get('telegram_auto_dispatch_llm')?->value ?? '0') === '1') class="h-4 w-4 accent-[#FB923C]">
                        <span>Invoke tagged agent LLM immediately on Telegram @tag messages</span>
                    </label>
                </div>

                <div class="space-y-3 border-t border-[#272A34] pt-4">
                    <h3 class="text-xs font-bold uppercase tracking-wide text-[#FB923C]">GitHub Auto-Push Integration (Encrypted Write-Only)</h3>
                    <div class="grid gap-3 sm:grid-cols-2">
                        <div>
                            <label for="github_owner" class="block text-xs font-medium text-[#F4F4F5]">GitHub Username / Org</label>
                            <input id="github_owner" name="github_owner" type="text" value="{{ old('github_owner', $map->get('github_owner')?->value ?? '') }}" placeholder="your-github-username" class="mt-1 block min-h-[42px] w-full rounded-lg border border-[#343846] bg-[#181A22] px-3 font-mono text-xs text-[#F4F4F5] placeholder:text-[#71717A]">
                        </div>
                        <div>
                            <label for="github_visibility" class="block text-xs font-medium text-[#F4F4F5]">Default Repo Visibility</label>
                            <select id="github_visibility" name="github_visibility" class="mt-1 block min-h-[42px] w-full rounded-lg border border-[#343846] bg-[#181A22] px-3 text-xs text-[#F4F4F5]">
                                <option value="private" @selected(($map->get('github_visibility')?->value ?? 'private') === 'private')>private</option>
                                <option value="public" @selected(($map->get('github_visibility')?->value ?? 'private') === 'public')>public (allows free GitHub Pages)</option>
                            </select>
                        </div>
                    </div>
                    <div>
                        <label for="github_token" class="flex items-center justify-between text-xs font-medium text-[#F4F4F5]">
                            <span>GitHub Personal Access Token (scope: repo)</span>
                            <span class="font-mono text-[11px] text-[#A1A1AA]">{{ $githubTokenSet ? 'Configured' : 'Not configured' }}</span>
                        </label>
                        <input id="github_token" name="github_token" type="password" autocomplete="new-password" placeholder="ghp_... (leave blank to keep existing token)" class="mt-1 block min-h-[42px] w-full rounded-lg border border-[#343846] bg-[#181A22] px-3 font-mono text-xs text-[#F4F4F5] placeholder:text-[#71717A]">
                    </div>
                    <label for="github_auto_push" class="flex min-h-[34px] items-center gap-2 text-xs text-[#F4F4F5]">
                        <input id="github_auto_push" name="github_auto_push" type="checkbox" value="1" @checked(($map->get('github_auto_push')?->value ?? '1') === '1') class="h-4 w-4 accent-[#FB923C]">
                        <span>Auto-commit and push generated apps to GitHub after coding tasks finish</span>
                    </label>
                    <label for="github_enable_pages" class="flex min-h-[34px] items-center gap-2 text-xs text-[#F4F4F5]">
                        <input id="github_enable_pages" name="github_enable_pages" type="checkbox" value="1" @checked(($map->get('github_enable_pages')?->value ?? '0') === '1') class="h-4 w-4 accent-[#FB923C]">
                        <span>Auto-enable GitHub Pages for public repos with index.html (live online URL)</span>
                    </label>
                </div>

                <div class="space-y-2 border-t border-[#272A34] pt-4">
                    <h3 class="text-xs font-bold uppercase tracking-wide text-[#CBD5E1]">Local FigCraft &amp; Agent Web Browser</h3>
                    <label for="figcraft_cli_path" class="block text-xs font-medium text-[#F4F4F5]">FigCraft CLI Path (local .figcraft &amp; PNG generation)</label>
                    <input id="figcraft_cli_path" name="figcraft_cli_path" type="text" value="{{ old('figcraft_cli_path', $map->get('figcraft_cli_path')?->value ?? '') }}" placeholder="D:\Art Craft\FigCraft\figcraft-cli.exe" class="mt-1 block min-h-[42px] w-full rounded-lg border border-[#343846] bg-[#181A22] px-3 font-mono text-xs text-[#F4F4F5] placeholder:text-[#71717A]">
                    <label for="figcraft_mcp_url" class="block text-xs font-medium text-[#F4F4F5]">FigCraft MCP Server URL (optional)</label>
                    <input id="figcraft_mcp_url" name="figcraft_mcp_url" type="url" value="{{ old('figcraft_mcp_url', $map->get('figcraft_mcp_url')?->value ?? '') }}" placeholder="http://127.0.0.1:4141/mcp" class="mt-1 block min-h-[42px] w-full rounded-lg border border-[#343846] bg-[#181A22] px-3 font-mono text-xs text-[#F4F4F5] placeholder:text-[#71717A]">
                    <label for="enable_agent_web_browser" class="flex min-h-[36px] items-center gap-2 text-xs text-[#F4F4F5]">
                        <input id="enable_agent_web_browser" name="enable_agent_web_browser" type="checkbox" value="1" @checked(($map->get('enable_agent_web_browser')?->value ?? '1') === '1') class="h-4 w-4 accent-[#FB923C]">
                        <span>Enable SSRF-guarded Web Browser/Search access for all 13 agents</span>
                    </label>
                </div>

                <div class="space-y-2 border-t border-[#272A34] pt-4">
                    <label for="require_approval_for_prod" class="flex min-h-[36px] items-center gap-2 text-sm text-[#F4F4F5]">
                        <input id="require_approval_for_prod" name="require_approval_for_prod" type="checkbox" value="1" @checked(($map->get('require_approval_for_prod')?->value ?? '1') === '1') class="h-4 w-4 accent-[#FB923C]">
                        <span>Require explicit Level 3 Human Director approval for production deploys</span>
                    </label>
                    <label for="block_release_on_critical" class="flex min-h-[36px] items-center gap-2 text-sm text-[#F4F4F5]">
                        <input id="block_release_on_critical" name="block_release_on_critical" type="checkbox" value="1" @checked(($map->get('block_release_on_critical')?->value ?? '1') === '1') class="h-4 w-4 accent-[#FB923C]">
                        <span>Block release promotions when unresolved critical QA or security findings exist</span>
                    </label>
                </div>

                <x-button type="submit" size="touch">Save Settings</x-button>
            </form>
        </x-panel>

        <x-panel class="p-6 space-y-4">
            <h2 class="text-sm font-bold text-[#F4F4F5]">Register Telegram Webhook (Vercel / HTTPS)</h2>
            <p class="text-xs text-[#A1A1AA]">
                After deploying online (or running HTTPS tunnel), register <span class="font-mono text-[#CBD5E1]">https://your-domain/api/telegram/webhook</span> below.
                For local testing without HTTPS, run <span class="font-mono text-[#FB923C]">php artisan telegram:poll</span> in a terminal.
            </p>

            <form method="POST" action="{{ route('settings.telegram.webhook') }}" class="space-y-3">
                @csrf
                <div>
                    <label for="webhook_url" class="block text-xs font-medium text-[#F4F4F5]">HTTPS Webhook URL</label>
                    <input id="webhook_url" name="webhook_url" type="url" required placeholder="https://devforge-ai.vercel.app/api/telegram/webhook" class="mt-1 block min-h-[42px] w-full rounded-lg border border-[#343846] bg-[#181A22] px-3 font-mono text-xs text-[#F4F4F5] placeholder:text-[#71717A]">
                </div>
                <x-button type="submit" variant="secondary" size="touch">Register Webhook</x-button>
            </form>

            <div class="rounded-lg border border-[#272A34] bg-[#0D0E12] p-4 text-xs text-[#CBD5E1] space-y-2">
                <p class="font-semibold text-[#F4F4F5]">Available Telegram Commands &amp; Agent Tags (ID / EN)</p>
                <p class="font-mono text-[11px] text-[#A1A1AA]">/template (12-agent brief template)<br>/proyek Nama | Brief (or /project Name | Brief)<br>/aktif or /kerja or /active (live agent work)<br>/lanjut or /auto or /continue (run next step)<br>/laporan or /report or /status<br>/rapat @pm @backend Topik | /selesairapat<br>Plain replies: approve/setuju, reject/tolak, answer AI suggestions, design notes<br>@ceo @pm/@manajer @ba/@analis @architect/@arsitek @uiux/@desainer @frontend/@tampilan @backend/@server @database/@basisdata @qa/@penguji @security/@keamanan @reviewer/@peninjau @devops @all/@semua</p>
                <p class="text-[11px] text-[#A1A1AA]">Optional 24/7 closed-browser stepping on Vercel Hobby: call <span class="font-mono text-[#FB923C]">POST /api/workflow/tick</span> every 1 minute (e.g. cron-job.org) with header <span class="font-mono text-[#CBD5E1]">X-Workflow-Secret</span>.</p>
            </div>
        </x-panel>
    </div>
</x-layouts.app>
