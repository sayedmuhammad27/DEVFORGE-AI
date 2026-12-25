# Installation Guide

## Requirements

- PHP 8.2+ (`bcmath`, `curl`, `fileinfo`, `gd`, `mbstring`, `openssl`, `pdo_sqlite` or `pdo_pgsql`, `zip`, `zlib`)
- Composer 2.x
- Node.js 20+ and npm
- Python 3 (for UI UX Pro Max local scripts; `python` on Windows, `python3` on Linux/macOS)
- Optional for full production stack: PostgreSQL 16, Redis 7, Docker & Docker Compose, Nginx

## Local Quickstart (Windows / SQLite)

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

Open `http://127.0.0.1:8000`. On first launch (zero users), you are redirected to `/setup` to create the Human Director account. After setup, sign in at `/login` to land on `/office`.

## Verify UI UX Pro Max Skill

The repository includes `.agents/skills/ui-ux-pro-max`. On Windows, verify with:

```powershell
python --version
python .agents/skills/ui-ux-pro-max/scripts/search.py "minimal enterprise" --domain style -n 2
```
