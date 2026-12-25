# Deployment Guide

## Production Target (Docker Compose + PostgreSQL + Redis + Nginx)

1. Copy `.env.example` to `.env`, set `APP_ENV=production`, `APP_DEBUG=false`, `APP_URL`, a strong `POSTGRES_PASSWORD`, and run `php artisan key:generate`.
2. Build and start the control plane:
   ```bash
   docker compose up -d --build
   ```
3. Run database migrations and seed the organization structure:
   ```bash
   docker compose exec app php artisan migrate --force
   docker compose exec app php artisan db:seed --force
   ```
4. Create the Human Director account via CLI (or visit `/setup` before any user exists):
   ```bash
   docker compose exec app php artisan devforge:create-director
   ```
5. Build production frontend assets:
   ```bash
   npm ci && npm run build
   ```
6. Optional isolated agent sandbox profile (no Docker socket exposed):
   ```bash
   docker compose --profile sandbox up -d agent-sandbox
   ```

## Production Target 2: Vercel Serverless (`vercel.json` + `api/index.php`)

DEVFORGE AI includes `vercel.json`, `api/index.php`, and `.vercelignore` using the `vercel-php@0.7.4` runtime.

### Honest Serverless Constraints (Read Before Deploying)

1. **Database:** Vercel serverless has a read-only filesystem outside `/tmp`. SQLite (`database/database.sqlite`) will NOT persist writes on Vercel. You MUST connect a hosted **PostgreSQL** database (for example Neon or Supabase) using `DB_CONNECTION=pgsql` and `DB_URL`.
2. **AI Models (Ollama vs Cloud):** Vercel cloud servers cannot reach `http://127.0.0.1:11434` on your laptop. Choose one:
   - Recommended: configure a cloud API provider in **Model Registry** (`/models`), such as **OpenRouter (`:free` models)** or **Google Gemini API**.
   - Alternative (while your laptop stays powered on): expose local Ollama through `ngrok` (`ngrok http 11434`) and set that public HTTPS URL as the provider `base_url` in `/models`.
3. **Filesystem Artifacts:** `design-system/` and `agent-workspaces/` are ephemeral on Vercel. Design sketches, Director feedback, meetings, and Telegram logs are stored in the database so they persist normally.

### Deploy Steps

1. Initialize Git in `d:\DEVFORGE-AI` and push to a private GitHub repository (never commit `.env` or `database/database.sqlite`).
2. Import the repository in Vercel and set Environment Variables:
   - `APP_KEY` (output of `php artisan key:generate --show`)
   - `APP_URL` (`https://<your-project>.vercel.app`)
   - `DB_CONNECTION=pgsql` and `DB_URL=<postgres-connection-string>`
   - `APP_ENV=production`, `APP_DEBUG=false`, `LOG_CHANNEL=stderr`, `SESSION_DRIVER=cookie`
3. Run migrations and seed once from your terminal pointed at the cloud Postgres `DB_URL`:
   ```bash
   php artisan migrate --force
   php artisan db:seed --force
   php artisan devforge:create-director
   ```
4. Configure Telegram Bot Token, Webhook Secret, and Allowed Telegram User IDs in `/settings`, then register `https://<your-project>.vercel.app/api/telegram/webhook`.

## Governance Gate

Production releases triggered in `/deployments` require both:
- Zero unresolved critical QA or security findings on the project.
- An unexpired, explicitly approved Level 3 request recorded in `approvals` and `approval_logs` by the `human_director` role.
