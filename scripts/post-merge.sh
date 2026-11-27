#!/bin/bash
set -e
pnpm install --frozen-lockfile
pnpm --filter db push

cd laravel-app
php artisan migrate --force --path=database/migrations/2026_11_27_000008_create_admin_audit_logs_table.php
php artisan migrate --force --path=database/migrations/2026_11_27_000009_add_admin_console_fields.php
php artisan db:seed --class='Database\Seeders\PrimaryAdminSeeder' --force
