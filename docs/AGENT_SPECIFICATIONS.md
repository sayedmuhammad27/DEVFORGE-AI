# Agent Specifications

Each AI employee is stored in `agents` with an independent identity, role title, department, office coordinates, room label, system instructions, tool permission records (`agent_permissions`), skill assignments (`agent_skill_assignments`), primary and fallback model configs, and an isolated directory under `agent-workspaces/<slug>/`.

## Mandatory UI/UX Designer Rule

`DF-05` (`ui-ux-designer`) is bound to the mandatory skill `ui-ux-pro-max` (`.agents/skills/ui-ux-pro-max`, v2.15.0). Before producing design specs, it runs the local `scripts/search.py` script via `DesignSystemService` and persists `design-system/<project-slug>/MASTER.md` and `pages/*.md`.

## Tool Authorization Matrix

- Level 1 (Autonomous): `read_file`, `write_file`, `design_system_search`, `create_task`, `send_message`, `git_branch`, `run_tests`, `security_scan`.
- Level 2 (Approval Required): `git_merge_protected`, `install_dependency`, `architecture_change`, `deploy_staging`.
- Level 3 (Human Controlled): `deploy_production`, `destructive_db_op`.

## Supported Runtime Statuses

`IDLE`, `WORKING`, `THINKING`, `COMMUNICATING`, `REVIEWING`, `ERROR`, `OFFLINE`. Statuses are stored in the database and reflected directly inside the 3D office and 2D fallback map.
