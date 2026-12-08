# MUQTARIN Store — First-Deploy & Continuous Deployment Guide

## 1. One-Command First-Deploy Bootstrap

After configuring `backend/.env` and importing the base schema (`database/muqtarin_schema.sql`) plus Laravel migrations (`php artisan migrate --force`), run:

```bash
cd backend
php artisan muqtarin:first-deploy
```

This command runs idempotently and performs:
1. Generates/verifies all **94 bilingual category visuals** under `public/assets/categories/<slug>.svg`.
2. Seeds **Store Regions** (`EG`, `SA`, `DIGITAL`).
3. Seeds **Egypt Geography** (`EgyptGeographySeeder`): all 27 governorates (AR/EN), postal codes, 6 logistics zones, and 3 fulfillment hubs (`EG-CAI-WH1`, `EG-GIZ-WH1`, `EG-ALX-WH1`).
4. Seeds **Saudi Geography** (`SaudiGeographySeeder`): 22 major cities across all 13 administrative provinces (AR/EN), national postal codes, 5 logistics zones, and 3 fulfillment hubs (`SA-RUH-WH1`, `SA-JED-WH1`, `SA-DMM-WH1`).
5. Seeds **Arabic/English Category Tree** (`ArabicCategoryTreeSeeder`): 15 parent categories + 79 subcategories = 94 total.
6. Verifies Trial/Demo mode is disabled (`DEMO_MODE=false`, `ALLOW_MODIFICATION=1`) and external license bypass is active.

## 2. Category Image Regeneration (SVG or AI)

```bash
# Regenerate all 94 brand-aligned SVGs
php artisan muqtarin:generate-category-images --force

# Regenerate a single category
php artisan muqtarin:generate-category-images --slug=electronics --force

# Optional Gemini Imagen AI generation (requires GEMINI_API_KEY in .env)
php artisan muqtarin:generate-category-images --ai --force
```

## 3. Clean Cumulative Update / Release Package Builder

Build a clean full or cumulative update ZIP excluding `.env`, `vendor/`, `node_modules/`, `.git/`, logs, caches, and tests (with embedded SHA-256 `muqtarin-release-manifest.json`):

```bash
# Full clean deployment archive
php artisan muqtarin:build-release

# Cumulative diff package since a previous tag or commit
php artisan muqtarin:build-release --since=v1.0.0 --output=/tmp/muqtarin-update.zip
```

## 4. Continuous Deployment (GitHub Actions CD)

`.github/workflows/cd-deploy.yml` automatically deploys pushes to `main` (and supports manual `workflow_dispatch`) by SSHing with a dedicated deploy key and running `scripts/deploy-server.sh`.

Required GitHub Repository Secrets:
- `VPS_HOST` — Server IP or hostname (e.g. `187.126.11.41`)
- `VPS_USER` — SSH user (e.g. `root`)
- `VPS_PORT` — SSH port (default `22`)
- `VPS_SSH_KEY` — Private `ed25519` deploy key authorized on the server
- `VPS_DEPLOY_PATH` — Server checkout path (e.g. `/www/wwwroot/store.muqtaren.com`)
- `SITE_URL` — Public HTTPS URL for post-deploy smoke test (e.g. `https://store.muqtaren.com`)
