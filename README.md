# DEVFORGE AI

**Where Intelligent Agents Build Real Software.**

DEVFORGE AI is a Laravel 12 + Livewire + Tailwind CSS + Three.js multi-agent software house control plane with a 3D isometric virtual office, 12 specialized AI employees across 6 departments, 9 interactive shared facilities, UI UX Pro Max design intelligence integration, encrypted AI Model Registry, isolated agent workspaces, and explicit Human Director approval gates.

## Quick Start

```powershell
composer install
npm install
Copy-Item .env.example .env
php artisan key:generate
New-Item -ItemType File -Path database/database.sqlite -Force
php artisan migrate --seed
npm run build
php artisan serve
```

Visit `http://127.0.0.1:8000` to create the Human Director account at `/setup`, then sign in to open `/office`.

## Verification

```powershell
php artisan test
npm run build
```

## Documentation

See `docs/` for the full documentation set (`PROJECT_OVERVIEW.md`, `SYSTEM_ARCHITECTURE.md`, `ORGANIZATION.md`, `AGENT_SPECIFICATIONS.md`, `AI_MODEL_CONFIGURATION.md`, `UI_UX_DESIGN_SYSTEM.md`, `VIRTUAL_OFFICE.md`, `DATABASE_SCHEMA.md`, `COMMUNICATION_PROTOCOL.md`, `SECURITY_ARCHITECTURE.md`, `DEVELOPMENT_WORKFLOW.md`, `DEPLOYMENT_GUIDE.md`, `INSTALLATION_GUIDE.md`, `TESTING_GUIDE.md`, `TROUBLESHOOTING.md`).

Never commit `.env` files, API keys, or production credentials.
