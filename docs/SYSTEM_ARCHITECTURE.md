# System Architecture

DEVFORGE AI separates the **control plane** (Laravel 12) from the **execution plane** (isolated agent workspaces and optional Docker sandbox containers).

## Layers

1. **Presentation Layer:** Blade anonymous components, Livewire 4, Tailwind CSS v4, Vite 7, and a lazy-loaded Three.js WebGL isometric office (`resources/js/office/*`) with an interactive 2D fallback map.
2. **Control Plane (Laravel 12):**
   - `AuthController`, `EnsureActiveUser`, `SecurityHeaders`
   - `OfficePageController`, `OfficeStateController` (`/api/office/state`)
   - `ProjectController`, `TaskController`, `EmployeeController`, `DepartmentController`
   - `CommunicationController`, `WorkspaceController`, `ModelRegistryController`
   - `QualitySecurityController`, `OperationsController`
3. **Domain Services (`app/Services/`):**
   - `ModelGateway`: provider adapter chain with encrypted keys, fallback switching, token/cost logging, and secret redaction.
   - `OrchestratorService`: project intake, message bus (`agent_messages`), hop-limit loop protection, task creation, artifact storage, event logging.
   - `WorkspaceManager`: enforces `realpath()` confinement inside `agent-workspaces/` and measures disk usage.
   - `ApprovalEngine`: Level 2 and Level 3 approvals, role checks, expiration enforcement, immutable `approval_logs`.
   - `DeploymentService`: requires valid approval AND zero unresolved critical QA/security blockers before authorizing staging/production releases.
   - `DesignSystemService`: runs local `.agents/skills/ui-ux-pro-max/scripts/search.py` via Symfony `Process` array arguments.
   - `QualityGateService`: stores QA/security reports and auto-files bug tasks on failures.
   - `AuditService`: immutable audit trail with automatic secret redaction.
4. **Queue & Realtime:** `ExecuteAgentRunJob` executes agent invocations asynchronously through Laravel Queues (`database` locally, `redis` in Docker Compose).
5. **Data Plane:** Normalized migrations compatible with both SQLite (local quickstart) and PostgreSQL 16 (recommended production target).

## Docker Separation

`docker-compose.yml` isolates control-plane services (`app`, `queue-worker`, `nginx`, `postgres`, `redis`) from the `agent-sandbox` profile (`internal: true` network, read-only root filesystem, CPU/memory/PID caps, `no-new-privileges:true`, and zero host Docker socket exposure).
