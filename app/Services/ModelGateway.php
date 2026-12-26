<?php

namespace App\Services;

use App\Enums\AgentStatus;
use App\Models\Agent;
use App\Models\AgentRun;
use App\Models\AgentUsage;
use App\Models\ModelConfig;
use App\Models\ModelUsage;
use App\Models\Project;
use App\Models\Task;
use Illuminate\Http\Client\Response;
use Illuminate\Support\Facades\Http;
use RuntimeException;
use Throwable;

class ModelGateway
{
    public function __construct(
        private readonly AuditService $audit,
    ) {}

    /**
     * Execute a real model request using the agent's configured provider and fallback chain.
     *
     * @return array{ok:bool, content:?string, model:?string, prompt_tokens:int, completion_tokens:int, error:?string, run:AgentRun}
     */
    public function invoke(
        Agent $agent,
        string $userPrompt,
        ?Project $project = null,
        ?Task $task = null,
        array $context = [],
    ): array {
        $primary = $agent->modelConfig()->with('provider')->first();
        if (! $primary) {
            throw new RuntimeException("Agent {$agent->name} has no assigned model configuration.");
        }

        $candidates = $this->resolveCandidateChain($agent, $primary);

        $run = AgentRun::query()->create([
            'agent_id' => $agent->id,
            'project_id' => $project?->id,
            'task_id' => $task?->id,
            'model_config_id' => $primary->id,
            'status' => 'running',
            'input_summary' => mb_substr($userPrompt, 0, 1000),
            'started_at' => now(),
        ]);

        $agent->forceFill([
            'status' => AgentStatus::THINKING,
            'is_online' => true,
            'last_heartbeat_at' => now(),
            'active_task_id' => $task?->id,
        ])->save();

        $lastError = 'No configured provider available.';
        $startedAt = microtime(true);
        $hasCloud = collect($candidates)->contains(fn (ModelConfig $c): bool => $c->provider && ! $c->provider->is_local);
        $deadline = $startedAt + ($hasCloud ? 52.0 : 180.0);

        foreach ($candidates as $config) {
            $provider = $config->provider;
            if (! $provider) {
                $lastError = "Model {$config->name} is missing a provider record.";
                continue;
            }

            if (! $provider->is_local && ! $provider->hasApiKey()) {
                $lastError = "Provider '{$provider->name}' has no API key configured in Model Registry.";
                continue;
            }

            $remaining = (int) floor($deadline - microtime(true));
            if (! $provider->is_local && $remaining < 5) {
                $lastError .= ' (Remaining serverless time budget exhausted before trying '.$config->model_name.'.)';
                break;
            }
            $attemptTimeout = $provider->is_local ? 180 : min(25, max(8, $remaining));

            try {
                $webDisabledByContext = (bool) ($context['disable_web_tools'] ?? false);
                $webEnabled = ! $webDisabledByContext && (bool) \App\Models\CompanySetting::getValue('enable_agent_web_browser', true);
                $canSearch = $webEnabled && $agent->canUseTool('web_search');
                $canBrowse = $webEnabled && $agent->canUseTool('web_browse');
                $toolHint = '';
                if ($canSearch || $canBrowse) {
                    $allowed = array_filter([
                        $canSearch ? '`[WEB_SEARCH]: <short query>`' : null,
                        $canBrowse ? '`[WEB_FETCH]: <https://url>`' : null,
                    ]);
                    $toolHint = "\n\n[Optional web tools: only if you genuinely need live external facts, reply with a single line starting with ".implode(' or ', $allowed).' and wait for the result.]';
                }

                $basePrompt = $userPrompt;
                $workingPrompt = $basePrompt.$toolHint;
                $totalPromptTokens = 0;
                $totalCompletionTokens = 0;
                $result = ['content' => '', 'prompt_tokens' => 0, 'completion_tokens' => 0];
                $web = app(WebResearchService::class);
                $toolContext = '';

                for ($hop = 0; $hop < 3; $hop++) {
                    $lastFlush = 0.0;
                    $onChunk = static function (string $partial) use ($run, &$lastFlush): void {
                        $now = microtime(true);
                        if ($now - $lastFlush < 0.65) {
                            return;
                        }
                        $lastFlush = $now;
                        $safe = mb_scrub($partial, 'UTF-8');
                        $run->forceFill([
                            'output_summary' => mb_substr($safe, 0, 120000),
                        ])->save();
                    };

                    $step = $this->dispatchToProvider($config, (string) $agent->system_prompt, $workingPrompt, $context, $attemptTimeout, $onChunk);
                    $totalPromptTokens += $step['prompt_tokens'];
                    $totalCompletionTokens += $step['completion_tokens'];
                    $result = $step;

                    $contentText = (string) $step['content'];
                    $isBareSearch = $canSearch && (bool) preg_match('/^\[WEB_SEARCH\]\s*:\s*(.+)$/im', $contentText, $wm);
                    $isBareFetch = ! $isBareSearch && $canBrowse && (bool) preg_match('/^\[WEB_FETCH\]\s*:\s*(https?:\/\/\S+)$/im', $contentText, $fm);

                    if (! $isBareSearch && ! $isBareFetch) {
                        break;
                    }

                    if ($hop >= 2) {
                        break;
                    }

                    if ($isBareSearch) {
                        $query = trim($wm[1]);
                        $sr = $web->search($query, 5);
                        $this->audit->recordAgentAction($agent, 'web.search', 'agent_run', $run->id, 'info', ['query' => mb_substr($query, 0, 120), 'ok' => $sr['ok']], $project?->id);
                        $toolContext .= "\n\nTool result ({$query}):\n".$web->formatSearchSummary($sr);
                        $workingPrompt = $basePrompt.$toolContext."\n\nIMPORTANT: Web lookup is complete. DO NOT emit [WEB_SEARCH] or [WEB_FETCH] again. Produce your complete final deliverable now using only real facts above.";
                        continue;
                    }

                    $targetUrl = trim($fm[1]);
                    $pr = $web->fetchPage($targetUrl);
                    $this->audit->recordAgentAction($agent, 'web.fetch', 'agent_run', $run->id, 'info', ['url' => mb_substr($targetUrl, 0, 180), 'ok' => $pr['ok']], $project?->id);
                    $excerpt = $pr['ok']
                        ? "Page title: {$pr['title']}\nURL: {$pr['url']}\nExcerpt:\n{$pr['text']}"
                        : "Web fetch blocked/failed honestly: {$pr['error']}";
                    $toolContext .= "\n\nTool result:\n{$excerpt}";
                    $workingPrompt = $basePrompt.$toolContext."\n\nIMPORTANT: Web lookup is complete. DO NOT emit [WEB_SEARCH] or [WEB_FETCH] again. Produce your complete final deliverable now.";
                }

                // Final safety net: if a small model still emitted a bare [WEB_SEARCH]/[WEB_FETCH] marker, retry once with tools removed.
                $strippedFinal = trim((string) preg_replace('/^\[(?:WEB_SEARCH|WEB_FETCH)\]\s*:\s*.*$/im', '', (string) $result['content']));
                if ($strippedFinal === '' || (mb_strlen($strippedFinal) < 35 && preg_match('/^\[(?:WEB_SEARCH|WEB_FETCH)\]/im', (string) $result['content']))) {
                    $retryPrompt = $basePrompt.$toolContext."\n\nDO NOT call any web tools. Output your complete final deliverable directly now.";
                    $retryStep = $this->dispatchToProvider($config, (string) $agent->system_prompt, $retryPrompt, $context, $attemptTimeout, null);
                    $totalPromptTokens += $retryStep['prompt_tokens'];
                    $totalCompletionTokens += $retryStep['completion_tokens'];
                    $result = $retryStep;
                    $cleanRetry = trim((string) preg_replace('/^\[(?:WEB_SEARCH|WEB_FETCH)\]\s*:\s*.*$/im', '', (string) $result['content']));
                    if ($cleanRetry === '' || (mb_strlen($cleanRetry) < 20 && preg_match('/^\[(?:WEB_SEARCH|WEB_FETCH)\]/im', (string) $result['content']))) {
                        throw new RuntimeException('Model repeatedly emitted web-tool directive instead of a deliverable.');
                    }
                    $result['content'] = $cleanRetry;
                }

                $result['content'] = mb_scrub((string) $result['content'], 'UTF-8');
                $result['prompt_tokens'] = $totalPromptTokens;
                $result['completion_tokens'] = $totalCompletionTokens;
                $latencyMs = (int) round((microtime(true) - $startedAt) * 1000);
                $totalTokens = $result['prompt_tokens'] + $result['completion_tokens'];
                $cost = $config->estimateCost($result['prompt_tokens'], $result['completion_tokens']);

                ModelUsage::query()->create([
                    'model_config_id' => $config->id,
                    'agent_id' => $agent->id,
                    'project_id' => $project?->id,
                    'task_id' => $task?->id,
                    'agent_run_id' => $run->id,
                    'prompt_tokens' => $result['prompt_tokens'],
                    'completion_tokens' => $result['completion_tokens'],
                    'total_tokens' => $totalTokens,
                    'estimated_cost_usd' => $cost,
                    'latency_ms' => $latencyMs,
                    'status' => 'succeeded',
                ]);

                $this->rollUpDailyUsage($agent, $project, true, $totalTokens, $cost);

                $run->forceFill([
                    'model_config_id' => $config->id,
                    'status' => 'completed',
                    'output_summary' => $result['content'],
                    'duration_ms' => $latencyMs,
                    'tokens_used' => $totalTokens,
                    'estimated_cost_usd' => $cost,
                    'finished_at' => now(),
                ])->save();

                $agent->forceFill([
                    'status' => AgentStatus::IDLE,
                    'last_heartbeat_at' => now(),
                ])->save();

                return [
                    'ok' => true,
                    'content' => $result['content'],
                    'model' => $config->model_name,
                    'prompt_tokens' => $result['prompt_tokens'],
                    'completion_tokens' => $result['completion_tokens'],
                    'error' => null,
                    'run' => $run,
                ];
            } catch (Throwable $e) {
                $safeError = $this->sanitizeError($e->getMessage(), $provider->encrypted_api_key);
                $lastError = "{$provider->name} ({$config->model_name}): {$safeError}";

                ModelUsage::query()->create([
                    'model_config_id' => $config->id,
                    'agent_id' => $agent->id,
                    'project_id' => $project?->id,
                    'task_id' => $task?->id,
                    'agent_run_id' => $run->id,
                    'status' => 'failed',
                    'error_message' => $safeError,
                ]);
            }
        }

        $latencyMs = (int) round((microtime(true) - $startedAt) * 1000);
        $this->rollUpDailyUsage($agent, $project, false, 0, 0.0);

        $run->forceFill([
            'status' => 'failed',
            'error_message' => $lastError,
            'duration_ms' => $latencyMs,
            'finished_at' => now(),
        ])->save();

        $agent->forceFill([
            'status' => AgentStatus::ERROR,
            'last_heartbeat_at' => now(),
        ])->save();

        $this->audit->recordAgentAction($agent, 'model.invoke_failed', 'agent_run', $run->id, 'warning', ['error' => $lastError], $project?->id);

        return [
            'ok' => false,
            'content' => null,
            'model' => $primary->model_name,
            'prompt_tokens' => 0,
            'completion_tokens' => 0,
            'error' => $lastError,
            'run' => $run,
        ];
    }

    /** @return array<int, ModelConfig> */
    private function resolveCandidateChain(Agent $agent, ModelConfig $primary): array
    {
        $chain = [];
        $seen = [];

        $push = static function (?ModelConfig $cfg) use (&$chain, &$seen): void {
            if (! $cfg || isset($seen[$cfg->id]) || count($chain) >= 4) {
                return;
            }
            $seen[$cfg->id] = true;
            $chain[] = $cfg;
        };

        $push($primary);
        $agentFallback = $agent->fallbackModelConfig()->with('provider')->first();
        $push($agentFallback);

        $cursor = $primary;
        while (count($chain) < 4) {
            $next = $cursor->fallbackModel()->with('provider')->first();
            if (! $next || isset($seen[$next->id])) {
                break;
            }
            $push($next);
            $cursor = $next;
        }

        if ($agentFallback && count($chain) < 4) {
            $cursor = $agentFallback;
            while (count($chain) < 4) {
                $next = $cursor->fallbackModel()->with('provider')->first();
                if (! $next || isset($seen[$next->id])) {
                    break;
                }
                $push($next);
                $cursor = $next;
            }
        }

        return $chain;
    }

    /** @return array{content:string, prompt_tokens:int, completion_tokens:int} */
    private function dispatchToProvider(ModelConfig $config, string $systemPrompt, string $userPrompt, array $context, int $timeoutSeconds = 25, ?callable $onChunk = null): array
    {
        $provider = $config->provider;
        $baseUrl = rtrim($config->endpoint_override ?: ($provider->base_url ?? ''), '/');
        if ($baseUrl === '') {
            throw new RuntimeException('No API endpoint configured.');
        }

        $apiKey = $provider->encrypted_api_key;
        $driver = $provider->driver;

        if ($driver === 'anthropic') {
            $response = Http::connectTimeout(8)->timeout($timeoutSeconds)
                ->withHeaders([
                    'x-api-key' => (string) $apiKey,
                    'anthropic-version' => '2023-06-01',
                ])
                ->post($baseUrl.'/messages', [
                    'model' => $config->model_name,
                    'max_tokens' => $config->max_tokens,
                    'system' => $systemPrompt,
                    'messages' => [['role' => 'user', 'content' => $this->formatPrompt($userPrompt, $context)]],
                ]);

            return $this->parseAnthropic($response);
        }

        if ($driver === 'google') {
            $response = Http::connectTimeout(8)->timeout($timeoutSeconds)
                ->withHeaders([
                    'x-goog-api-key' => (string) $apiKey,
                    'Api-Revision' => '2026-05-20',
                ])
                ->post($baseUrl.'/interactions', [
                    'model' => $config->model_name,
                    'system_instruction' => $systemPrompt,
                    'input' => $this->formatPrompt($userPrompt, $context),
                    'generation_config' => [
                        'max_output_tokens' => $config->max_tokens,
                    ],
                ]);

            return $this->parseGoogle($response);
        }

        $request = Http::connectTimeout($provider->is_local ? 15 : 8)->timeout($timeoutSeconds);
        if (filled($apiKey)) {
            $request = $request->withToken((string) $apiKey);
        }
        if (str_contains($baseUrl, 'openrouter.ai')) {
            $request = $request->withHeaders([
                'HTTP-Referer' => (string) config('app.url', 'http://localhost:8000'),
                'X-Title' => 'DEVFORGE AI',
            ]);
        }

        $useStream = $provider->is_local && $onChunk !== null && ! app()->runningUnitTests();
        $payload = [
            'model' => $config->model_name,
            'temperature' => (float) ($config->temperature ?? 0.2),
            'max_tokens' => $config->max_tokens,
            'messages' => [
                ['role' => 'system', 'content' => $systemPrompt],
                ['role' => 'user', 'content' => $this->formatPrompt($userPrompt, $context)],
            ],
        ];

        if ($useStream) {
            $payload['stream'] = true;
            $payload['stream_options'] = ['include_usage' => true];
            $streamRes = $request->withOptions(['stream' => true])->post($baseUrl.'/chat/completions', $payload);
            if ($streamRes->failed()) {
                throw new RuntimeException('HTTP '.$streamRes->status().': '.mb_substr($streamRes->body(), 0, 300));
            }

            $contentType = strtolower($streamRes->header('Content-Type'));
            if (! str_contains($contentType, 'event-stream')) {
                return $this->parseOpenAi($streamRes);
            }

            $body = $streamRes->toPsrResponse()->getBody();
            $buffer = '';
            $content = '';
            $reasoning = '';
            $promptTokens = 0;
            $completionTokens = 0;

            while (! $body->eof()) {
                $chunk = $body->read(2048);
                if ($chunk === '') {
                    continue;
                }
                $buffer .= $chunk;
                while (($pos = strpos($buffer, "\n")) !== false) {
                    $line = trim(substr($buffer, 0, $pos));
                    $buffer = substr($buffer, $pos + 1);
                    if (! str_starts_with($line, 'data:')) {
                        continue;
                    }
                    $rawJson = trim(substr($line, 5));
                    if ($rawJson === '' || $rawJson === '[DONE]') {
                        continue;
                    }
                    $decoded = json_decode($rawJson, true);
                    if (! is_array($decoded)) {
                        continue;
                    }
                    $delta = (string) data_get($decoded, 'choices.0.delta.content', '');
                    $deltaReason = (string) data_get($decoded, 'choices.0.delta.reasoning', '');
                    if ($delta !== '') {
                        $content .= $delta;
                        $onChunk($content);
                    } elseif ($deltaReason !== '') {
                        $reasoning .= $deltaReason;
                        if ($content === '') {
                            $onChunk("[Thinking...]\n".$reasoning);
                        }
                    }
                    if (isset($decoded['usage']['prompt_tokens'])) {
                        $promptTokens = (int) $decoded['usage']['prompt_tokens'];
                    }
                    if (isset($decoded['usage']['completion_tokens'])) {
                        $completionTokens = (int) $decoded['usage']['completion_tokens'];
                    }
                }
            }

            if ($content === '' && $reasoning !== '') {
                $content = "[Incomplete output: model stopped inside reasoning phase. Increase max_tokens or retry.]\n\n".$reasoning;
            }
            if ($content !== '') {
                $onChunk($content);
            }

            return [
                'content' => $content,
                'prompt_tokens' => $promptTokens,
                'completion_tokens' => $completionTokens,
            ];
        }

        $response = $request->post($baseUrl.'/chat/completions', $payload);

        return $this->parseOpenAi($response);
    }

    private function formatPrompt(string $prompt, array $context): string
    {
        if ($context === []) {
            return $prompt;
        }

        return $prompt."\n\nContext:\n".json_encode($context, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES);
    }

    /** @return array{content:string, prompt_tokens:int, completion_tokens:int} */
    private function parseOpenAi(Response $response): array
    {
        if ($response->failed()) {
            throw new RuntimeException('HTTP '.$response->status().': '.mb_substr($response->body(), 0, 300));
        }

        $data = $response->json();
        $content = (string) data_get($data, 'choices.0.message.content', '');
        if ($content === '') {
            $reasoning = (string) data_get($data, 'choices.0.message.reasoning', '');
            if ($reasoning !== '') {
                $content = "[Incomplete output: model stopped inside reasoning phase. Increase max_tokens or retry.]\n\n".$reasoning;
            }
        }

        return [
            'content' => $content,
            'prompt_tokens' => (int) data_get($data, 'usage.prompt_tokens', 0),
            'completion_tokens' => (int) data_get($data, 'usage.completion_tokens', 0),
        ];
    }

    /** @return array{content:string, prompt_tokens:int, completion_tokens:int} */
    private function parseAnthropic(Response $response): array
    {
        if ($response->failed()) {
            throw new RuntimeException('HTTP '.$response->status().': '.mb_substr($response->body(), 0, 300));
        }

        $data = $response->json();

        return [
            'content' => (string) data_get($data, 'content.0.text', ''),
            'prompt_tokens' => (int) data_get($data, 'usage.input_tokens', 0),
            'completion_tokens' => (int) data_get($data, 'usage.output_tokens', 0),
        ];
    }

    /** @return array{content:string, prompt_tokens:int, completion_tokens:int} */
    private function parseGoogle(Response $response): array
    {
        if ($response->failed()) {
            throw new RuntimeException('HTTP '.$response->status().': '.mb_substr($response->body(), 0, 300));
        }

        $data = $response->json();
        $parts = [];

        foreach ((array) data_get($data, 'steps', []) as $step) {
            if (($step['type'] ?? null) !== 'model_output') {
                continue;
            }
            foreach ((array) ($step['content'] ?? []) as $content) {
                if (($content['type'] ?? null) === 'text' && isset($content['text'])) {
                    $parts[] = (string) $content['text'];
                }
            }
        }

        $text = implode('', $parts);
        if ($text === '' && filled(data_get($data, 'output_text'))) {
            $text = (string) data_get($data, 'output_text');
        }

        $inputTokens = (int) data_get($data, 'usage.total_input_tokens', 0);
        $outputTokens = (int) data_get($data, 'usage.total_output_tokens', 0)
            + (int) data_get($data, 'usage.total_thought_tokens', 0);

        return [
            'content' => $text,
            'prompt_tokens' => $inputTokens,
            'completion_tokens' => $outputTokens,
        ];
    }

    private function rollUpDailyUsage(Agent $agent, ?Project $project, bool $success, int $tokens, float $cost): void
    {
        $today = now()->toDateString();
        $row = AgentUsage::query()
            ->where('agent_id', $agent->id)
            ->when($project, fn ($q) => $q->where('project_id', $project->id), fn ($q) => $q->whereNull('project_id'))
            ->whereDate('usage_date', $today)
            ->first();

        if (! $row) {
            $row = AgentUsage::query()->create([
                'agent_id' => $agent->id,
                'project_id' => $project?->id,
                'usage_date' => $today,
                'runs_count' => 0,
                'success_count' => 0,
                'failed_count' => 0,
                'tokens_total' => 0,
                'estimated_cost_usd' => 0,
            ]);
        }

        $row->increment('runs_count');
        $row->increment($success ? 'success_count' : 'failed_count');
        if ($tokens > 0) {
            $row->increment('tokens_total', $tokens);
        }
        if ($cost > 0) {
            $row->forceFill(['estimated_cost_usd' => (float) $row->estimated_cost_usd + $cost])->save();
        }
    }

    private function sanitizeError(string $message, ?string $secret): string
    {
        if (filled($secret)) {
            $message = str_replace((string) $secret, '[REDACTED]', $message);
        }

        return mb_substr($message, 0, 400);
    }
}
