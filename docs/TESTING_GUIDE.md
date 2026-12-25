# Testing Guide

## Automated Test Suite (PHPUnit)

Run the full unit and feature suite against an in-memory SQLite database:

```bash
php artisan test
```

Test suites cover:
- First-run setup flow and automatic lockout once a Human Director exists.
- Exact organization seed counts (6 departments, 12 AI agents, 9 shared facilities, 12 workspaces, mandatory `ui-ux-pro-max` skill).
- Authentication redirects, invalid credential errors, and inactive user blocking.
- HTTP 200 rendering across all 19 application modules.
- `/api/office/state` JSON schema and security headers (`X-Content-Type-Options`, `X-Frame-Options`).
- Project brief submission, environment creation, message dispatch, brief memory creation, and PM 10-stage task plan generation.
- Write-only encrypted API key storage and non-leakage in HTML, model serialization, and audit logs.
- `ModelGateway` honest failure reporting when unconfigured, plus token/cost accounting using `Http::fake` strictly in tests.
- `ApprovalEngine` RBAC enforcement (viewer blocked from Level 3), deployment blocking without approval, critical security finding release blocking, and approved release success.
- `DesignSystemService` live execution of the local Python UI UX Pro Max `search.py` script.
- `WorkspaceManager` path-traversal rejection and `OrchestratorService` hop-limit loop protection.

## Frontend Build Check

```bash
npm run build
```

Verify that Vite outputs `app-*.js` (lightweight shell) and a separate lazy-loaded `OfficeScene-*.js` chunk for Three.js.
