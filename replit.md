# Mining Site

Laravel mining-platform app imported from the provided archive. The original Blade pages, CSS, JavaScript, and images are kept intact.

## Run & Operate

- Preview: managed workflow `artifacts/mining-site: web`
- `pnpm --filter @workspace/mining-site run dev` — run the Laravel preview server
- `pnpm --filter @workspace/mining-laravel run build` — build the original Vite assets
- `cd laravel-app && php artisan migrate` — apply Laravel migrations to the configured PostgreSQL database
- `pnpm run typecheck` — check the workspace TypeScript packages
- Plesk hosting: see `docs/DEPLOIEMENT-PLESK.md`; Git deployment runs `bash scripts/deploy-plesk.sh`. Application root is `laravel-app`, document root is `laravel-app/public`. No automatic migrations.
- Post-merge setup only restores dependencies, clears generated caches and rebuilds assets. Database migrations, Drizzle schema pushes and seeders require a separate, explicit operation.
- Database: Laravel uses the Replit Secret `SUPABASE_DATABASE_URL` for application queries. The Replit `DATABASE_URL` remains only as the original source/rollback copy and is not an application fallback.

## Stack

- Laravel 12, PHP 8.2, Composer, Blade templates
- Supabase PostgreSQL for application data; Replit's development database is retained as the original source and rollback copy
- Existing Vite 7 / Tailwind pipeline for Laravel's bundled assets
- The surrounding workspace also contains the API and Canvas artifacts

## Where things live

- `laravel-app/resources/views/` — original Blade interface
- `laravel-app/public/` — original static assets
- `laravel-app/app/` and `laravel-app/routes/` — application logic and routes
- `laravel-app/database/migrations/` — database schema source of truth
- `artifacts/mining-site/` — Replit preview and web service configuration

## Architecture decisions

- Keep the imported Blade design unchanged unless the user requests visual changes.
- Laravel connects to Supabase through `SUPABASE_DATABASE_URL` when configured. Never print or commit the connection string.
- The preview router preserves the imported site's `/public/...` and older static asset URLs.
- The archive's `.env`, runtime logs, bundled `vendor/`, and SQL data dumps were not imported.
- Some image and font files referenced by the original CSS are absent from the archive; keep the original design references rather than inventing replacements.

## Product

User registration/login, mining packages, account balances, deposits/withdrawals, referrals, and admin management as implemented by the imported Laravel app.

## User preferences

- Do not change the imported design.

## Gotchas

- Create `storage/framework/views`, `sessions`, and `cache/data` before starting in a fresh environment.
- Replit's `SESSION_SECRET` provides a stable fallback for Laravel encryption; use an explicit `APP_KEY` when hosting outside Replit.

## Pointers

- See the `pnpm-workspace` skill for workspace structure, TypeScript setup, and package details
- Plesk/GitHub hosting: `docs/DEPLOIEMENT-PLESK.md`. Deploy the repository to `httpdocs`, use `httpdocs/laravel-app/public` as Document root, and run `bash scripts/deploy-plesk.sh` with the hosting PHP/Node paths.
- `bash scripts/build-plesk.sh` builds and verifies the Laravel Vite assets only. The Plesk deploy script requires a private server `.env` and never migrates the database unless `RUN_MIGRATIONS=1` is explicitly set.
