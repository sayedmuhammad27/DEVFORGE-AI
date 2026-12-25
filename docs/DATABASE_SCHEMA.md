# Database Schema

All migrations use portable Laravel Blueprint definitions verified on SQLite and designed for PostgreSQL 16 compatibility.

## Table Groups

1. **Human & Organization:** `users` (with `role`, `title`, `is_active`, `last_login_at`), `departments`, `shared_facilities`, `company_settings`.
2. **Model Registry:** `model_providers` (`encrypted_api_key`), `model_configs` (self-referencing fallback FK), `model_usage`.
3. **Agents & Capabilities:** `agents` (separated from `users`), `agent_skills`, `agent_skill_assignments`, `agent_tools`, `agent_permissions`.
4. **Projects & Workspaces:** `projects`, `project_repositories`, `project_environments`, `workspaces`, `tasks`, `task_dependencies`, `task_comments`.
5. **Runtime, Memory & Messaging:** `agent_runs`, `agent_messages`, `agent_memories`, `agent_usage`.
6. **Governance, Quality & Operations:** `artifacts`, `approvals`, `approval_logs`, `project_events`, `test_reports`, `security_reports`, `deployment_logs`, `audit_logs`.
7. **Laravel Framework:** `sessions`, `cache`, `cache_locks`, `jobs`, `job_batches`, `failed_jobs`, `password_reset_tokens`.

Circular foreign keys (`agents.active_task_id`, `agents.workspace_id`) are applied in `2026_12_25_000600_create_office_settings_and_link_fks.php` after base tables exist.
