# Security Architecture

- **Human Authentication:** Session auth with `Auth::attempt` checking `is_active`, session regeneration on login/setup, rate limiting (`throttle:10,1` and `RateLimiter` 5 attempts per email/IP), and CSRF protection on all mutations.
- **First-Run Setup Lockout:** `/setup` responds only when `users` count is `0`. Once the Human Director exists, `/setup` redirects to `/login`.
- **RBAC & Approval Levels:** Level 1 (Autonomous), Level 2 (Approval Required: `admin` or `human_director`), Level 3 (Human Controlled: `human_director` only). Decisions are recorded with timestamps, notes, actor IDs, and IP addresses in `approval_logs`.
- **Security Headers:** Global `SecurityHeaders` middleware emits `X-Content-Type-Options: nosniff`, `X-Frame-Options: DENY`, `Referrer-Policy: strict-origin-when-cross-origin`, and restrictive `Permissions-Policy`.
- **Secrets Protection:** Provider API keys use Laravel `encrypted` casts, sit in `$hidden`, accept write-only updates, and are stripped from audit logs and exception messages.
- **Workspace Isolation:** `WorkspaceManager::resolveSafePath()` rejects `..`, null bytes, and any resolved path outside `agent-workspaces/`.
- **Safe Process Execution:** `DesignSystemService` invokes `search.py` using Symfony `Process` array arguments without shell interpolation.
- **Docker Sandbox Hardening:** `agent-sandbox` uses `internal: true` networking, read-only rootfs, CPU/memory/PID limits, `no-new-privileges:true`, non-root user, and never mounts `/var/run/docker.sock`.
