# Page Override: Executive Dashboard (`/dashboard`)

Inherits all tokens, typography, and accessibility rules from `../MASTER.md`.

## Primary Job
Let the Human Director assess live company operations at a glance and act immediately on pending approvals or blocked tasks.

## Layout Hierarchy (Avoiding Cookie-Cutter 4-Card Symmetry)
1. **Top Action Banner (conditional)**: shown only when real Level 2/3 approvals or critical security/QA blockers are waiting for Human Director action, with direct links to Approval Center.
2. **Primary Asymmetric Grid (`2fr / 1fr` on desktop, stacked on mobile)**:
   - Left: Live Active Projects table (deciding columns first: Project, Phase, Blocking Gate, Updated, Action) + Recent Company Events timeline backed by `project_events` / `audit_logs`.
   - Right: Concise Operational Summary rail (real counts: Total/Online Employees, Active Projects, Completed/Failed Tasks, API Tokens & Estimated Cost, Pending Approvals) + Live Agent Activity breakdown by state.
3. **Zero fabricated charts**: when no `agent_usage` rows exist yet, render an honest empty state explaining how usage appears once an agent run executes.
