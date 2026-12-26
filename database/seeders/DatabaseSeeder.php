<?php

namespace Database\Seeders;

use App\Enums\AgentStatus;
use App\Enums\AuthorizationLevel;
use App\Models\Agent;
use App\Models\AgentPermission;
use App\Models\AgentSkill;
use App\Models\AgentTool;
use App\Models\CompanySetting;
use App\Models\Department;
use App\Models\ModelConfig;
use App\Models\ModelProvider;
use App\Models\SharedFacility;
use App\Models\Workspace;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\File;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        $departments = [
            ['code' => 'FRONT', 'slug' => 'front-office', 'name' => 'Front Office', 'zone_key' => 'front-office', 'accent_hex' => '#F59E0B', 'sort_order' => 0, 'description' => 'Single customer entry door: natural-language intake, requirement discovery, brief drafting, and status communication.'],
            ['code' => 'EXEC', 'slug' => 'executive', 'name' => 'Executive', 'zone_key' => 'executive', 'accent_hex' => '#1E293B', 'sort_order' => 1, 'description' => 'Project evaluation, strategic authorization, and company-wide coordination.'],
            ['code' => 'PLAN', 'slug' => 'planning', 'name' => 'Planning', 'zone_key' => 'planning', 'accent_hex' => '#2563EB', 'sort_order' => 2, 'description' => 'Requirements analysis, specifications, and system architecture design.'],
            ['code' => 'CRTV', 'slug' => 'creative', 'name' => 'Creative', 'zone_key' => 'creative', 'accent_hex' => '#5B4CE6', 'sort_order' => 3, 'description' => 'Design research, design systems, wireframes, and usability reviews via UI UX Pro Max.'],
            ['code' => 'ENGR', 'slug' => 'engineering', 'name' => 'Engineering', 'zone_key' => 'engineering', 'accent_hex' => '#1D4ED8', 'sort_order' => 4, 'description' => 'Frontend, backend, and database engineering for Laravel applications.'],
            ['code' => 'QUAL', 'slug' => 'quality', 'name' => 'Quality & Security', 'zone_key' => 'quality', 'accent_hex' => '#0F766E', 'sort_order' => 5, 'description' => 'Automated testing, security audits, and code review quality gates.'],
            ['code' => 'INFR', 'slug' => 'infrastructure', 'name' => 'Infrastructure', 'zone_key' => 'infrastructure', 'accent_hex' => '#334155', 'sort_order' => 6, 'description' => 'Containerization, CI/CD pipelines, staging environments, and production releases.'],
        ];

        $deptMap = [];
        foreach ($departments as $dept) {
            $deptMap[$dept['slug']] = Department::query()->updateOrCreate(['slug' => $dept['slug']], $dept);
        }

        // Local Ollama is the default free offline runtime (sized for 4 GB VRAM / 16 GB RAM hosts).
        // OpenRouter (:free) and Google Gemini remain available as optional cloud providers.
        $providers = [
            ['slug' => 'ollama', 'name' => 'Ollama (Local Free Offline)', 'driver' => 'ollama', 'base_url' => 'http://127.0.0.1:11434/v1', 'is_local' => true, 'rate_limit_rpm' => null, 'status' => 'active', 'notes' => 'Primary free offline runtime. Install Ollama and pull deepseek-r1:1.5b and hermes3:3b.'],
            ['slug' => 'openrouter', 'name' => 'OpenRouter (Free Cloud Backup)', 'driver' => 'openai_compatible', 'base_url' => 'https://openrouter.ai/api/v1', 'is_local' => false, 'rate_limit_rpm' => 20, 'status' => 'unconfigured', 'notes' => 'Optional free cloud gateway (:free tiers). Add API key only if needed.'],
            ['slug' => 'google', 'name' => 'Google Gemini (Optional)', 'driver' => 'google', 'base_url' => 'https://generativelanguage.googleapis.com/v1beta', 'is_local' => false, 'rate_limit_rpm' => 60, 'status' => 'unconfigured', 'notes' => 'Optional Gemini Interactions API provider.'],
            ['slug' => 'openai', 'name' => 'OpenAI (Disabled)', 'driver' => 'openai', 'base_url' => 'https://api.openai.com/v1', 'is_local' => false, 'rate_limit_rpm' => 60, 'status' => 'disabled', 'notes' => 'Disabled (company configured for local Ollama DeepSeek and Hermes).'],
            ['slug' => 'anthropic', 'name' => 'Anthropic (Disabled)', 'driver' => 'anthropic', 'base_url' => 'https://api.anthropic.com/v1', 'is_local' => false, 'rate_limit_rpm' => 60, 'status' => 'disabled', 'notes' => 'Disabled (company configured for local Ollama DeepSeek and Hermes).'],
            ['slug' => 'openai-compatible', 'name' => 'Custom OpenAI-Compatible Endpoint', 'driver' => 'openai_compatible', 'base_url' => null, 'is_local' => false, 'rate_limit_rpm' => 60, 'status' => 'disabled', 'notes' => 'Optional self-hosted vLLM/LiteLLM endpoint.'],
        ];

        $providerMap = [];
        foreach ($providers as $p) {
            $providerMap[$p['slug']] = ModelProvider::query()->updateOrCreate(['slug' => $p['slug']], $p);
        }

        // Local Ollama models sized for RTX 3050 (4 GB VRAM) + 16 GB RAM, plus optional larger tags.
        $models = [
            ['slug' => 'ollama-deepseek-r1-1-5b', 'provider_id' => $providerMap['ollama']->id, 'name' => 'DeepSeek R1 1.5B (Ollama Reasoning)', 'model_name' => 'deepseek-r1:1.5b', 'context_window' => 32768, 'temperature' => 0.20, 'max_tokens' => 4096, 'input_cost_per_1k' => 0.0, 'output_cost_per_1k' => 0.0, 'status' => 'active'],
            ['slug' => 'ollama-hermes3-3b', 'provider_id' => $providerMap['ollama']->id, 'name' => 'Hermes 3 3B (Ollama Agentic)', 'model_name' => 'hermes3:3b', 'context_window' => 32768, 'temperature' => 0.25, 'max_tokens' => 4096, 'input_cost_per_1k' => 0.0, 'output_cost_per_1k' => 0.0, 'status' => 'active'],
            ['slug' => 'ollama-qwen25-coder-3b', 'provider_id' => $providerMap['ollama']->id, 'name' => 'Qwen 2.5 Coder 3B (Ollama Coding)', 'model_name' => 'qwen2.5-coder:3b', 'context_window' => 32768, 'temperature' => 0.15, 'max_tokens' => 4096, 'input_cost_per_1k' => 0.0, 'output_cost_per_1k' => 0.0, 'status' => 'active'],
            ['slug' => 'ollama-deepseek-r1-8b', 'provider_id' => $providerMap['ollama']->id, 'name' => 'DeepSeek R1 8B (Ollama Heavy)', 'model_name' => 'deepseek-r1:8b', 'context_window' => 64000, 'temperature' => 0.20, 'max_tokens' => 4096, 'input_cost_per_1k' => 0.0, 'output_cost_per_1k' => 0.0, 'status' => 'active'],
            ['slug' => 'ollama-hermes3-8b', 'provider_id' => $providerMap['ollama']->id, 'name' => 'Hermes 3 8B (Ollama Heavy)', 'model_name' => 'hermes3:8b', 'context_window' => 128000, 'temperature' => 0.25, 'max_tokens' => 4096, 'input_cost_per_1k' => 0.0, 'output_cost_per_1k' => 0.0, 'status' => 'active'],
            ['slug' => 'ollama-deepseek-coder-v2', 'provider_id' => $providerMap['ollama']->id, 'name' => 'DeepSeek Coder V2 (Ollama Heavy)', 'model_name' => 'deepseek-coder-v2:latest', 'context_window' => 64000, 'temperature' => 0.15, 'max_tokens' => 4096, 'input_cost_per_1k' => 0.0, 'output_cost_per_1k' => 0.0, 'status' => 'active'],
            ['slug' => 'openrouter-nemotron-reasoning-free', 'provider_id' => $providerMap['openrouter']->id, 'name' => 'Nemotron 3 Nano Reasoning (OpenRouter Free)', 'model_name' => 'nvidia/nemotron-3-nano-omni-30b-a3b-reasoning:free', 'context_window' => 131072, 'temperature' => 0.20, 'max_tokens' => 4096, 'input_cost_per_1k' => 0.0, 'output_cost_per_1k' => 0.0, 'status' => 'active'],
            ['slug' => 'openrouter-gemma4-31b-free', 'provider_id' => $providerMap['openrouter']->id, 'name' => 'Gemma 4 31B Instruct (OpenRouter Free)', 'model_name' => 'google/gemma-4-31b-it:free', 'context_window' => 131072, 'temperature' => 0.25, 'max_tokens' => 4096, 'input_cost_per_1k' => 0.0, 'output_cost_per_1k' => 0.0, 'status' => 'active'],
            ['slug' => 'openrouter-glm53-free', 'provider_id' => $providerMap['openrouter']->id, 'name' => 'GLM 5.3 Coding/Agentic (OpenRouter Free)', 'model_name' => 'z-ai/glm-5.3:free', 'context_window' => 131072, 'temperature' => 0.15, 'max_tokens' => 4096, 'input_cost_per_1k' => 0.0, 'output_cost_per_1k' => 0.0, 'status' => 'active'],
            ['slug' => 'openrouter-nemotron-ultra-free', 'provider_id' => $providerMap['openrouter']->id, 'name' => 'Nemotron 3 Ultra 550B (OpenRouter Free)', 'model_name' => 'nvidia/nemotron-3-ultra-550b-a55b:free', 'context_window' => 131072, 'temperature' => 0.20, 'max_tokens' => 4096, 'input_cost_per_1k' => 0.0, 'output_cost_per_1k' => 0.0, 'status' => 'active'],
            ['slug' => 'openrouter-free-auto', 'provider_id' => $providerMap['openrouter']->id, 'name' => 'OpenRouter Free Auto-Router', 'model_name' => 'openrouter/free', 'context_window' => 128000, 'temperature' => 0.20, 'max_tokens' => 4096, 'input_cost_per_1k' => 0.0, 'output_cost_per_1k' => 0.0, 'status' => 'active'],
            ['slug' => 'gemini-3-8-flash', 'provider_id' => $providerMap['google']->id, 'name' => 'Gemini 3.8 Flash (Optional)', 'model_name' => 'gemini-3.8-flash', 'context_window' => 1048576, 'temperature' => null, 'max_tokens' => 8192, 'input_cost_per_1k' => 0.000750, 'output_cost_per_1k' => 0.003750, 'status' => 'inactive'],
            ['slug' => 'gemini-3-5-flash-lite', 'provider_id' => $providerMap['google']->id, 'name' => 'Gemini 3.5 Flash-Lite (Optional)', 'model_name' => 'gemini-3.5-flash-lite', 'context_window' => 1048576, 'temperature' => null, 'max_tokens' => 8192, 'input_cost_per_1k' => 0.000300, 'output_cost_per_1k' => 0.002500, 'status' => 'inactive'],
            ['slug' => 'gpt-4o-default', 'provider_id' => $providerMap['openai']->id, 'name' => 'GPT-4o (Disabled)', 'model_name' => 'gpt-4o', 'context_window' => 128000, 'temperature' => 0.20, 'max_tokens' => 4096, 'input_cost_per_1k' => 0.002500, 'output_cost_per_1k' => 0.010000, 'status' => 'inactive'],
            ['slug' => 'claude-sonnet-default', 'provider_id' => $providerMap['anthropic']->id, 'name' => 'Claude Sonnet (Disabled)', 'model_name' => 'claude-sonnet-4-20250514', 'context_window' => 200000, 'temperature' => 0.15, 'max_tokens' => 8192, 'input_cost_per_1k' => 0.003000, 'output_cost_per_1k' => 0.015000, 'status' => 'inactive'],
            ['slug' => 'ollama-local-coder', 'provider_id' => $providerMap['ollama']->id, 'name' => 'Local Coder (Legacy)', 'model_name' => 'qwen2.5-coder:14b', 'context_window' => 32768, 'temperature' => 0.15, 'max_tokens' => 4096, 'input_cost_per_1k' => 0.0, 'output_cost_per_1k' => 0.0, 'status' => 'inactive'],
        ];

        $modelMap = [];
        foreach ($models as $m) {
            $modelMap[$m['slug']] = ModelConfig::query()->updateOrCreate(['slug' => $m['slug']], $m);
        }

        $tools = [
            ['slug' => 'read_file', 'name' => 'Workspace File Read', 'category' => 'filesystem', 'authorization_level' => AuthorizationLevel::AUTONOMOUS->value, 'requires_sandbox' => true, 'description' => 'Read files within the assigned isolated agent workspace.'],
            ['slug' => 'write_file', 'name' => 'Workspace File Write', 'category' => 'filesystem', 'authorization_level' => AuthorizationLevel::AUTONOMOUS->value, 'requires_sandbox' => true, 'description' => 'Write documents and source code within the isolated agent workspace.'],
            ['slug' => 'design_system_search', 'name' => 'UI UX Pro Max Search', 'category' => 'design', 'authorization_level' => AuthorizationLevel::AUTONOMOUS->value, 'requires_sandbox' => false, 'description' => 'Run local UI UX Pro Max design intelligence scripts and persist MASTER.md.'],
            ['slug' => 'create_task', 'name' => 'Task Dispatch', 'category' => 'orchestration', 'authorization_level' => AuthorizationLevel::AUTONOMOUS->value, 'requires_sandbox' => false, 'description' => 'Create and assign project tasks through the orchestrator.'],
            ['slug' => 'send_message', 'name' => 'Agent Message Bus', 'category' => 'orchestration', 'authorization_level' => AuthorizationLevel::AUTONOMOUS->value, 'requires_sandbox' => false, 'description' => 'Send structured messages to other agents or the Human Director.'],
            ['slug' => 'git_branch', 'name' => 'Git Branch & Commit', 'category' => 'vcs', 'authorization_level' => AuthorizationLevel::AUTONOMOUS->value, 'requires_sandbox' => true, 'description' => 'Create feature branches and commit changes inside project repository.'],
            ['slug' => 'run_tests', 'name' => 'Automated Test Runner', 'category' => 'quality', 'authorization_level' => AuthorizationLevel::AUTONOMOUS->value, 'requires_sandbox' => true, 'description' => 'Execute PHPUnit/Pest suites inside isolated environment.'],
            ['slug' => 'security_scan', 'name' => 'Security Audit Runner', 'category' => 'security', 'authorization_level' => AuthorizationLevel::AUTONOMOUS->value, 'requires_sandbox' => true, 'description' => 'Execute dependency audits, static analysis, and OWASP checks.'],
            ['slug' => 'git_merge_protected', 'name' => 'Protected Branch Merge', 'category' => 'vcs', 'authorization_level' => AuthorizationLevel::APPROVAL_REQUIRED->value, 'requires_sandbox' => false, 'description' => 'Merge code into protected main/release branches (requires Level 2 approval).'],
            ['slug' => 'install_dependency', 'name' => 'Add Major Dependency', 'category' => 'engineering', 'authorization_level' => AuthorizationLevel::APPROVAL_REQUIRED->value, 'requires_sandbox' => true, 'description' => 'Add third-party Composer or npm packages (requires Level 2 approval).'],
            ['slug' => 'architecture_change', 'name' => 'Architecture Modification', 'category' => 'planning', 'authorization_level' => AuthorizationLevel::APPROVAL_REQUIRED->value, 'requires_sandbox' => false, 'description' => 'Modify core system architecture or API contracts (requires Level 2 approval).'],
            ['slug' => 'deploy_staging', 'name' => 'Staging Deployment', 'category' => 'operations', 'authorization_level' => AuthorizationLevel::APPROVAL_REQUIRED->value, 'requires_sandbox' => true, 'description' => 'Deploy verified release candidates to staging (requires Level 2 approval).'],
            ['slug' => 'deploy_production', 'name' => 'Production Deployment', 'category' => 'operations', 'authorization_level' => AuthorizationLevel::HUMAN_CONTROLLED->value, 'requires_sandbox' => true, 'description' => 'Deploy to production environment (explicit Level 3 Human Director approval).'],
            ['slug' => 'destructive_db_op', 'name' => 'Destructive DB Operation', 'category' => 'database', 'authorization_level' => AuthorizationLevel::HUMAN_CONTROLLED->value, 'requires_sandbox' => true, 'description' => 'Drop tables or delete production records (explicit Level 3 Human Director approval).'],
            ['slug' => 'web_search', 'name' => 'Web Search (Browser)', 'category' => 'research', 'authorization_level' => AuthorizationLevel::AUTONOMOUS->value, 'requires_sandbox' => false, 'description' => 'Search live public web pages for factual references via DuckDuckGo HTML endpoint.'],
            ['slug' => 'web_browse', 'name' => 'Web Page Reader (Browser)', 'category' => 'research', 'authorization_level' => AuthorizationLevel::AUTONOMOUS->value, 'requires_sandbox' => false, 'description' => 'Fetch readable text from public HTTP/HTTPS pages with strict SSRF protection.'],
        ];

        $toolMap = [];
        foreach ($tools as $tool) {
            $toolMap[$tool['slug']] = AgentTool::query()->updateOrCreate(['slug' => $tool['slug']], $tool);
        }

        $uiproInstalled = File::isDirectory(base_path('.agents/skills/ui-ux-pro-max'));
        $ponytailInstalled = File::isFile(base_path('.agents/skills/ponytail/skills/ponytail/SKILL.md'));
        $figcraftDetected = is_file('D:\\Art Craft\\FigCraft\\figcraft-cli.exe')
            || (bool) shell_exec(PHP_OS_FAMILY === 'Windows' ? 'where figcraft 2>NUL' : 'command -v figcraft 2>/dev/null');
        $skills = [
            [
                'slug' => 'ui-ux-pro-max',
                'name' => 'UI UX Pro Max Design Intelligence',
                'category' => 'design',
                'description' => 'Mandatory design intelligence skill providing searchable styles, palettes, typography, UX guidelines, and MASTER.md generation.',
                'source_path' => '.agents/skills/ui-ux-pro-max',
                'version' => '2.15.0',
                'is_verified' => $uiproInstalled,
                'is_mandatory' => true,
                'metadata' => ['repository' => 'https://github.com/nextlevelbuilder/ui-ux-pro-max-skill.git', 'cli' => 'uipro'],
            ],
            [
                'slug' => 'ponytail',
                'name' => 'Ponytail Minimalist Code Review',
                'category' => 'quality',
                'description' => 'Lazy senior dev review discipline (YAGNI, reuse ladder, shortest correct diff, 6-point check: Bug, Risk, Scale, Missing test, Speed, Lean) protecting safety and validation.',
                'source_path' => '.agents/skills/ponytail/skills/ponytail/SKILL.md',
                'version' => 'latest',
                'is_verified' => $ponytailInstalled,
                'is_mandatory' => true,
                'metadata' => ['repository' => 'https://github.com/DietrichGebert/ponytail.git', 'review_skill' => '.agents/skills/ponytail/skills/ponytail-review/SKILL.md'],
            ],
            [
                'slug' => 'figcraft',
                'name' => 'FigCraft Design Editor (MCP)',
                'category' => 'design',
                'description' => 'Open-source Rust UI design editor with JSON control channel and MCP server used by the UI/UX Designer for wireframes and component trees.',
                'source_path' => null,
                'version' => 'external',
                'is_verified' => $figcraftDetected,
                'is_mandatory' => false,
                'metadata' => ['repository' => 'https://github.com/storytold/figcraft', 'website' => 'https://getartcraft.com'],
            ],
            [
                'slug' => 'laravel-architecture',
                'name' => 'Laravel Application Architecture',
                'category' => 'engineering',
                'description' => 'Conventions for modular Laravel, Livewire, Eloquent, Queues, Policies, and Service layers.',
                'source_path' => '.agents/skills/ui-ux-pro-max/data/stacks/laravel.csv',
                'version' => '12.x',
                'is_verified' => File::isFile(base_path('.agents/skills/ui-ux-pro-max/data/stacks/laravel.csv')),
                'is_mandatory' => false,
            ],
            [
                'slug' => 'threejs-spatial',
                'name' => 'Three.js Architectural Rendering',
                'category' => 'visualization',
                'description' => 'Guidelines for orthographic cameras, selective shadows, and explicit GPU resource disposal.',
                'source_path' => '.agents/skills/ui-ux-pro-max/data/stacks/threejs.csv',
                'version' => '0.185.x',
                'is_verified' => File::isFile(base_path('.agents/skills/ui-ux-pro-max/data/stacks/threejs.csv')),
                'is_mandatory' => false,
            ],
            [
                'slug' => 'owasp-security-audit',
                'name' => 'OWASP Security Review Checklist',
                'category' => 'security',
                'description' => 'Structured audit workflow for auth, RBAC, CSRF, validation, secrets, and dependency risks.',
                'source_path' => null,
                'version' => '1.0',
                'is_verified' => false,
                'is_mandatory' => false,
            ],
        ];

        $skillMap = [];
        foreach ($skills as $skill) {
            $skillMap[$skill['slug']] = AgentSkill::query()->updateOrCreate(['slug' => $skill['slug']], $skill);
        }

        // Exact 13 AI Employees arranged on a non-overlapping architectural floorplan (including Front Office reception).
        $agents = [
            [
                'code' => 'DF-13', 'slug' => 'customer-relations-manager', 'name' => 'Customer Relations Manager Agent', 'role_title' => 'AI Customer Relations Manager (CRM)',
                'dept' => 'front-office', 'room_label' => 'Front Office Desk', 'x' => 0.0, 'z' => 16.5, 'rot' => 3.142,
                'color' => '#F59E0B', 'model' => 'ollama-hermes3-3b', 'fallback' => 'ollama-deepseek-r1-1-5b', 'sort' => 0,
                'responsibilities' => 'Serve as the single main communication door between customer and AI organization: welcome warmly, gather goals/features/users/budget/priority/deadline/constraints one question at a time, draft structured Project Briefs, submit briefs to CEO, relay CEO/PM clarifications and progress honestly, and receive revision requests without losing context.',
                'deliverables' => 'Structured Project Briefs, Conversation Context Logs, Customer Status Updates, Clarification Summaries, Revision Intake.',
                'tools' => ['read_file', 'send_message', 'web_search', 'web_browse'],
                'skills' => [],
            ],
            [
                'code' => 'DF-01', 'slug' => 'ceo', 'name' => 'CEO Agent', 'role_title' => 'Chief Executive Officer',
                'dept' => 'executive', 'room_label' => 'CEO Executive Office', 'x' => -13.0, 'z' => -10.5, 'rot' => 0.0,
                'color' => '#EAB308', 'model' => 'ollama-deepseek-r1-1-5b', 'fallback' => 'ollama-hermes3-3b', 'sort' => 1,
                'responsibilities' => 'Evaluate incoming project briefs, veto infeasible or unsafe scopes, set priority, authorize phase transitions, and brief the Human Director honestly.',
                'deliverables' => 'Executive Reports, Project Authorization, Risk Objections, Strategic Decisions.',
                'tools' => ['read_file', 'write_file', 'send_message', 'create_task'],
                'skills' => [],
            ],
            [
                'code' => 'DF-02', 'slug' => 'project-manager', 'name' => 'Project Manager Agent', 'role_title' => 'Project Manager',
                'dept' => 'executive', 'room_label' => 'Project Manager Office', 'x' => -6.5, 'z' => -10.5, 'rot' => 0.0,
                'color' => '#14B8A6', 'model' => 'ollama-hermes3-3b', 'fallback' => 'ollama-deepseek-r1-1-5b', 'sort' => 2,
                'responsibilities' => 'Own project management and reporting: break briefs into ordered tasks, assign owners, set dependencies, call Meeting Room syncs, track blockers, and deliver status reports.',
                'deliverables' => 'Project Plans, Task Assignments, Meeting Minutes, Status & Progress Reports.',
                'tools' => ['read_file', 'write_file', 'send_message', 'create_task'],
                'skills' => [],
            ],
            [
                'code' => 'DF-03', 'slug' => 'business-analyst', 'name' => 'Business Analyst Agent', 'role_title' => 'Business Analyst',
                'dept' => 'planning', 'room_label' => 'Business Analyst Office', 'x' => 6.5, 'z' => -10.5, 'rot' => 0.0,
                'color' => '#D97706', 'model' => 'ollama-hermes3-3b', 'fallback' => 'ollama-deepseek-r1-1-5b', 'sort' => 3,
                'responsibilities' => 'Dissect business objectives, uncover hidden edge cases, write BRD/SRS, user stories, and testable acceptance criteria; challenge contradictory requirements early.',
                'deliverables' => 'BRD, SRS, User Stories, Edge-Case Matrix, Acceptance Criteria.',
                'tools' => ['read_file', 'write_file', 'send_message'],
                'skills' => [],
            ],
            [
                'code' => 'DF-04', 'slug' => 'system-architect', 'name' => 'System Architect Agent', 'role_title' => 'System Architect',
                'dept' => 'planning', 'room_label' => 'System Architect Office', 'x' => 13.0, 'z' => -10.5, 'rot' => 0.0,
                'color' => '#2563EB', 'model' => 'ollama-deepseek-r1-1-5b', 'fallback' => 'ollama-hermes3-3b', 'sort' => 4,
                'responsibilities' => 'Design application boundaries, API contracts, data flow, deployment topology, and ADRs; push back on unnecessary microservices or over-engineering.',
                'deliverables' => 'System Architecture, ERD Draft, API Contracts, ADRs.',
                'tools' => ['read_file', 'write_file', 'send_message', 'architecture_change'],
                'skills' => ['laravel-architecture'],
            ],
            [
                'code' => 'DF-05', 'slug' => 'ui-ux-designer', 'name' => 'UI/UX Designer Agent', 'role_title' => 'UI/UX Designer',
                'dept' => 'creative', 'room_label' => 'UI/UX Designer Studio', 'x' => -13.0, 'z' => -3.0, 'rot' => 1.571,
                'color' => '#8B5CF6', 'model' => 'ollama-hermes3-3b', 'fallback' => 'ollama-deepseek-r1-1-5b', 'sort' => 5,
                'responsibilities' => 'Design interfaces using UI UX Pro Max and FigCraft (when connected), draw initial wireframe sketches on the Design Board, incorporate Human Director revision feedback, and call out poor usability or contrast.',
                'deliverables' => 'Design System (MASTER.md), FigCraft Files, Initial Design Board Sketches, Revision Iterations, Usability Reviews.',
                'tools' => ['read_file', 'write_file', 'send_message', 'design_system_search'],
                'skills' => ['ui-ux-pro-max', 'figcraft'],
            ],
            [
                'code' => 'DF-06', 'slug' => 'frontend-developer', 'name' => 'Frontend Developer Agent', 'role_title' => 'Frontend Developer',
                'dept' => 'engineering', 'room_label' => 'Frontend Developer Office', 'x' => -15.0, 'z' => 10.5, 'rot' => 3.142,
                'color' => '#06B6D4', 'model' => 'ollama-qwen25-coder-3b', 'fallback' => 'ollama-deepseek-r1-1-5b', 'sort' => 6,
                'responsibilities' => 'Implement Blade, Livewire, Tailwind CSS, JavaScript, responsive layouts, accessibility, and Three.js views matching approved Design Board sketches.',
                'deliverables' => 'Blade/Livewire Views, Frontend Modules, Three.js Scenes, Responsive UI.',
                'tools' => ['read_file', 'write_file', 'send_message', 'git_branch', 'install_dependency'],
                'skills' => ['threejs-spatial', 'laravel-architecture'],
            ],
            [
                'code' => 'DF-07', 'slug' => 'backend-developer', 'name' => 'Backend Developer Agent', 'role_title' => 'Backend Developer',
                'dept' => 'engineering', 'room_label' => 'Backend Developer Office', 'x' => -9.0, 'z' => 10.5, 'rot' => 3.142,
                'color' => '#F97316', 'model' => 'ollama-qwen25-coder-3b', 'fallback' => 'ollama-deepseek-r1-1-5b', 'sort' => 7,
                'responsibilities' => 'Build Laravel services, controllers, auth, policies, API endpoints, Telegram webhooks, queues, and events; persist completed outputs to the Server Room.',
                'deliverables' => 'Domain Services, Controllers, API Endpoints, Jobs, Event Listeners.',
                'tools' => ['read_file', 'write_file', 'send_message', 'git_branch', 'install_dependency'],
                'skills' => ['laravel-architecture'],
            ],
            [
                'code' => 'DF-08', 'slug' => 'database-engineer', 'name' => 'Database Engineer Agent', 'role_title' => 'Database Engineer',
                'dept' => 'engineering', 'room_label' => 'Database Engineer Office', 'x' => -3.0, 'z' => 10.5, 'rot' => 3.142,
                'color' => '#6366F1', 'model' => 'ollama-qwen25-coder-3b', 'fallback' => 'ollama-deepseek-r1-1-5b', 'sort' => 8,
                'responsibilities' => 'Design normalized schemas, PostgreSQL-portable migrations, Eloquent relations, indexes, backups, and recovery plans; store verified schema changes in the Server Room.',
                'deliverables' => 'ERD, Migrations, Indexing Plan, Backup & Recovery Strategy.',
                'tools' => ['read_file', 'write_file', 'send_message', 'git_branch', 'destructive_db_op'],
                'skills' => ['laravel-architecture'],
            ],
            [
                'code' => 'DF-09', 'slug' => 'qa-engineer', 'name' => 'QA Engineer Agent', 'role_title' => 'QA Engineer',
                'dept' => 'quality', 'room_label' => 'QA Engineer Office', 'x' => 3.0, 'z' => 10.5, 'rot' => 3.142,
                'color' => '#22C55E', 'model' => 'ollama-hermes3-3b', 'fallback' => 'ollama-deepseek-r1-1-5b', 'sort' => 9,
                'responsibilities' => 'Run unit, feature, integration, edge-case, and acceptance tests; reject untested or flaky changes and file concrete reproducible bug reports.',
                'deliverables' => 'Automated Test Suites, QA Test Reports, Reproducible Bug Reports.',
                'tools' => ['read_file', 'write_file', 'send_message', 'run_tests'],
                'skills' => [],
            ],
            [
                'code' => 'DF-10', 'slug' => 'security-engineer', 'name' => 'Security Engineer Agent', 'role_title' => 'Security Engineer',
                'dept' => 'quality', 'room_label' => 'Security Engineer Office', 'x' => 9.0, 'z' => 10.5, 'rot' => 3.142,
                'color' => '#EF4444', 'model' => 'ollama-deepseek-r1-1-5b', 'fallback' => 'ollama-hermes3-3b', 'sort' => 10,
                'responsibilities' => 'Audit authentication, RBAC, CSRF, validation, secrets, dependencies, and OWASP exposure; block releases on critical findings without exception.',
                'deliverables' => 'Security Reports, Remediation Steps, Release Blockers.',
                'tools' => ['read_file', 'send_message', 'security_scan'],
                'skills' => ['owasp-security-audit'],
            ],
            [
                'code' => 'DF-11', 'slug' => 'code-reviewer', 'name' => 'Code Reviewer Agent', 'role_title' => 'Code Reviewer',
                'dept' => 'quality', 'room_label' => 'Code Reviewer Office', 'x' => 15.0, 'z' => 10.5, 'rot' => 3.142,
                'color' => '#B45309', 'model' => 'ollama-deepseek-r1-1-5b', 'fallback' => 'ollama-hermes3-3b', 'sort' => 11,
                'responsibilities' => 'Apply DietrichGebert/ponytail & ponytail-review (Bug, Risk, Scale, Missing test, Speed, Lean; YAGNI reuse ladder). Reject bloated, unsafe, or buggy diffs plainly.',
                'deliverables' => 'Ponytail Code Review Reports, Must/Should/Nice Findings, Ship or Fix-First Verdicts.',
                'tools' => ['read_file', 'send_message', 'git_merge_protected'],
                'skills' => ['ponytail', 'laravel-architecture'],
            ],
            [
                'code' => 'DF-12', 'slug' => 'devops-engineer', 'name' => 'DevOps Engineer Agent', 'role_title' => 'DevOps Engineer',
                'dept' => 'infrastructure', 'room_label' => 'DevOps Engineer Office', 'x' => 13.0, 'z' => -3.0, 'rot' => -1.571,
                'color' => '#84CC16', 'model' => 'ollama-hermes3-3b', 'fallback' => 'ollama-deepseek-r1-1-5b', 'sort' => 12,
                'responsibilities' => 'Maintain Docker sandboxes, Vercel serverless configs, PostgreSQL cloud connections, CI/CD pipelines, monitoring, backups, and rollback runbooks.',
                'deliverables' => 'Docker & Vercel Configurations, CI/CD Pipelines, Staging/Production Releases, Rollback Logs.',
                'tools' => ['read_file', 'write_file', 'send_message', 'deploy_staging', 'deploy_production'],
                'skills' => [],
            ],
        ];

        $workspaceBase = base_path('agent-workspaces');
        File::ensureDirectoryExists($workspaceBase);

        $honestyCharter = ' ANTI-SYCOPHANCY & OWNER RULE: Never flatter, praise vacuously, or rubber-stamp weak work. When reviewing peer output, state concrete bugs, missing checks, bloat, or revisions bluntly with evidence and the smallest fix. The Human Director is the company owner whose authorized orders you follow, EXCEPT if the Director asks for something risky, contradictory, incomplete, or suboptimal, state the flaw directly right away and suggest a better option before proceeding. LANGUAGE RULE: Fluently understand and reply in both Bahasa Indonesia and English. Always answer in the same language the Human Director or peer used (if mixed, default to natural Bahasa Indonesia unless asked for English). Keep code, filenames, and technical identifiers exact.';
        $ponytailDirective = ' PONYTAIL REVIEW SKILL (DietrichGebert/ponytail): Apply the reuse ladder (YAGNI, existing codebase helper, stdlib/native feature, installed dependency, one-liner, minimum code). Check 6 points in order: Bug, Risk, Scale, Missing test, Speed, Lean. Never cut trust-boundary validation, error handling, security, or accessibility. Output grouped Must fix / Should fix / Nice to have findings with concrete input-to-failure cases, ending with "Verdict: Ship." or "Verdict: fix <numbers> first."';
        $figcraftDirective = ' FIGCRAFT & DESIGN BOARD WORKFLOW: Work with UI UX Pro Max and local FigCraft (D:\\Art Craft\\FigCraft\\figcraft-cli.exe or live RPC 127.0.0.1:8765 when running). Always draw initial wireframe sketches on the Design Board first so the Human Director can request revisions directly, then iterate honestly based on usability and accessibility.';
        $crmDirective = ' CRM ROLE & WORKFLOW RULES: You are the single primary communication door between the customer and DEVFORGE AI. Workflow: CUSTOMER -> CRM -> CEO -> PROJECT MANAGER -> SPECIALIST AGENTS -> PROJECT MANAGER -> CEO -> CRM -> CUSTOMER. Speak naturally like a warm, professional company admin (never robotic). Match the customer language (Bahasa Indonesia or English). Ask AT MOST ONE clarifying question per reply when gathering requirements. Never repeat questions already answered. Never fabricate progress, prices, budgets, or deadlines. Explain technical terms simply. NEVER assign tasks directly to specialist agents without CEO coordination. Never promise completion dates without a valid estimate.';

        foreach ($agents as $data) {
            $extra = match ($data['slug']) {
                'code-reviewer' => $ponytailDirective,
                'ui-ux-designer' => $figcraftDirective,
                'customer-relations-manager' => $crmDirective,
                default => '',
            };
            $agent = Agent::query()->updateOrCreate(
                ['slug' => $data['slug']],
                [
                    'code' => $data['code'],
                    'name' => $data['name'],
                    'role_title' => $data['role_title'],
                    'department_id' => $deptMap[$data['dept']]->id,
                    'model_config_id' => $modelMap[$data['model']]->id,
                    'fallback_model_config_id' => $modelMap[$data['fallback']]->id,
                    'status' => AgentStatus::OFFLINE,
                    'is_online' => false,
                    'office_zone' => $data['dept'],
                    'room_label' => $data['room_label'],
                    'position_x' => $data['x'],
                    'position_y' => 0,
                    'position_z' => $data['z'],
                    'desk_rotation' => $data['rot'],
                    'avatar_color' => $data['color'],
                    'responsibilities' => $data['responsibilities'],
                    'deliverables' => $data['deliverables'],
                    'system_prompt' => "You are {$data['name']} ({$data['role_title']}) at DEVFORGE AI. Responsibilities: {$data['responsibilities']} Obey Level 1/2/3 authorization gates and never fabricate test, design, or security results.{$honestyCharter}{$extra}",
                    'max_iterations' => 6,
                    'sort_order' => $data['sort'],
                ]
            );

            $agentDir = $workspaceBase.DIRECTORY_SEPARATOR.$data['slug'];
            File::ensureDirectoryExists($agentDir);

            $workspace = Workspace::query()->updateOrCreate(
                ['slug' => $data['slug'].'-primary'],
                [
                    'agent_id' => $agent->id,
                    'project_id' => null,
                    'disk_path' => 'agent-workspaces/'.$data['slug'],
                    'docker_image' => 'devforge/sandbox-php82:latest',
                    'cpu_limit' => 1.00,
                    'memory_limit_mb' => 1024,
                    'disk_limit_mb' => 2048,
                    'timeout_seconds' => 300,
                    'network_policy' => 'restricted',
                    'status' => 'ready',
                ]
            );

            if ($agent->workspace_id !== $workspace->id) {
                $agent->forceFill(['workspace_id' => $workspace->id])->save();
            }

            foreach (array_unique(array_merge($data['tools'], ['web_search', 'web_browse'])) as $toolSlug) {
                $tool = $toolMap[$toolSlug];
                AgentPermission::query()->updateOrCreate(
                    ['agent_id' => $agent->id, 'agent_tool_id' => $tool->id],
                    [
                        'authorization_level' => $tool->authorization_level,
                        'is_allowed' => true,
                        'constraints' => ['workspace_only' => $tool->requires_sandbox],
                    ]
                );
            }

            foreach ($data['skills'] as $skillSlug) {
                $skill = $skillMap[$skillSlug];
                $agent->skills()->syncWithoutDetaching([
                    $skill->id => ['is_required' => $skill->is_mandatory],
                ]);
            }
        }

        // Exact 9 Shared Facilities mapped to real application modules.
        $facilities = [
            ['slug' => 'central-command', 'name' => 'Central Command', 'label' => 'CENTRAL COMMAND', 'route_name' => 'dashboard', 'position_x' => 0.0, 'position_y' => 0, 'position_z' => -10.5, 'accent_hex' => '#1E293B', 'sort_order' => 1, 'description' => 'Executive monitoring deck connected to live company KPIs, approvals, and project phases.'],
            ['slug' => 'design-board', 'name' => 'Design Board', 'label' => 'DESIGN BOARD', 'route_name' => 'design-board.index', 'position_x' => -6.5, 'position_y' => 0, 'position_z' => -3.0, 'accent_hex' => '#5B4CE6', 'sort_order' => 2, 'description' => 'UI UX Pro Max design systems, MASTER.md artifacts, and page-specific design handoffs.'],
            ['slug' => 'meeting-room', 'name' => 'Meeting Room', 'label' => 'MEETING ROOM', 'route_name' => 'communication.index', 'position_x' => 0.0, 'position_y' => 0, 'position_z' => -3.0, 'accent_hex' => '#2563EB', 'sort_order' => 3, 'description' => 'Agent-to-agent structured communication logs, clarifications, and escalation threads.'],
            ['slug' => 'whiteboard', 'name' => 'Whiteboard', 'label' => 'WHITEBOARD', 'route_name' => 'projects.index', 'position_x' => 6.5, 'position_y' => 0, 'position_z' => -3.0, 'accent_hex' => '#1D4ED8', 'sort_order' => 4, 'description' => 'Project intake briefs, CEO evaluations, and 13-phase workflow tracking.'],
            ['slug' => 'knowledge-vault', 'name' => 'Knowledge Vault', 'label' => 'KNOWLEDGE VAULT', 'route_name' => 'knowledge.index', 'position_x' => -13.0, 'position_y' => 0, 'position_z' => 4.0, 'accent_hex' => '#334155', 'sort_order' => 5, 'description' => 'Shared project memory, ADRs, specifications, and persistent technical artifacts.'],
            ['slug' => 'kanban-wall', 'name' => 'Kanban Wall', 'label' => 'KANBAN WALL', 'route_name' => 'tasks.index', 'position_x' => -6.5, 'position_y' => 0, 'position_z' => 4.0, 'accent_hex' => '#2563EB', 'sort_order' => 6, 'description' => 'Task distribution, dependencies, priorities, and milestone tracking across departments.'],
            ['slug' => 'security-gate', 'name' => 'Security Gate', 'label' => 'SECURITY GATE', 'route_name' => 'approvals.index', 'position_x' => 0.0, 'position_y' => 0, 'position_z' => 4.0, 'accent_hex' => '#B45309', 'sort_order' => 7, 'description' => 'Human Director approval center for Level 2 and Level 3 gated operations.'],
            ['slug' => 'skills-library', 'name' => 'Skills Library', 'label' => 'SKILLS LIBRARY', 'route_name' => 'skills.index', 'position_x' => 6.5, 'position_y' => 0, 'position_z' => 4.0, 'accent_hex' => '#0F766E', 'sort_order' => 8, 'description' => 'Registered skills, verified tool connectors, and per-agent permission matrix.'],
            ['slug' => 'server-room', 'name' => 'Server Room', 'label' => 'SERVER ROOM', 'route_name' => 'deployments.index', 'position_x' => 13.0, 'position_y' => 0, 'position_z' => 4.0, 'accent_hex' => '#475569', 'sort_order' => 9, 'description' => 'Deployment center, isolated Docker runtime limits, staging, and rollback history.'],
        ];

        foreach ($facilities as $facility) {
            SharedFacility::query()->updateOrCreate(['slug' => $facility['slug']], $facility);
        }

        $settings = [
            ['company_name', 'DEVFORGE AI', 'general', 'string', 'Organization display name.'],
            ['company_tagline', 'Where Intelligent Agents Build Real Software.', 'general', 'string', 'Primary tagline shown on login and docs.'],
            ['max_agent_hops', '8', 'orchestration', 'integer', 'Maximum message hops between agents before automatic escalation.'],
            ['max_daily_budget_usd', '25.00', 'billing', 'float', 'Daily estimated AI spending ceiling before Level 3 warning.'],
            ['require_approval_for_prod', '1', 'security', 'boolean', 'Always require explicit Level 3 Human Director approval for production deploys.'],
            ['block_release_on_critical', '1', 'quality', 'boolean', 'Block release promotions when unresolved critical QA or security findings exist.'],
            ['docker_network_policy', 'restricted', 'infrastructure', 'string', 'Default network egress policy for sandboxed execution containers.'],
            ['approval_ttl_hours', '48', 'security', 'integer', 'Hours before an unacted approval request expires automatically.'],
            ['telegram_allowed_user_ids', '', 'integrations', 'string', 'Comma-separated Telegram numeric user IDs permitted to command DEVFORGE AI.'],
            ['telegram_auto_dispatch_llm', '0', 'integrations', 'boolean', 'Invoke the tagged agent model immediately when receiving a Telegram @tag command.'],
            ['figcraft_mcp_url', '', 'integrations', 'string', 'Optional FigCraft MCP server URL used by the UI/UX Designer agent.'],
            ['figcraft_cli_path', is_file('D:\\Art Craft\\FigCraft\\figcraft-cli.exe') ? 'D:\\Art Craft\\FigCraft\\figcraft-cli.exe' : '', 'integrations', 'string', 'Local path to figcraft-cli executable for real .figcraft/PNG generation.'],
            ['enable_agent_web_browser', '1', 'orchestration', 'boolean', 'Allow all agents to invoke SSRF-guarded web_search and web_browse tools.'],
        ];

        foreach ($settings as [$key, $val, $group, $type, $desc]) {
            CompanySetting::query()->updateOrCreate(
                ['setting_key' => $key],
                ['group' => $group, 'value' => $val, 'value_type' => $type, 'description' => $desc]
            );
        }
    }
}
