#!/bin/bash
set -e
pnpm install --frozen-lockfile
pnpm --filter db push

cd laravel-app
php artisan migrate --force --path=database/migrations/2026_11_27_000008_create_admin_audit_logs_table.php
php artisan migrate --force --path=database/migrations/2026_11_27_000009_add_admin_console_fields.php
php artisan migrate --force --path=database/migrations/2026_11_27_000010_add_missing_settings_fields.php
php artisan migrate --force --path=database/migrations/2026_11_27_000011_add_purchase_payout_snapshots.php
php artisan migrate --force --path=database/migrations/2026_11_27_000012_add_withdrawal_invite_requirement.php
php artisan migrate --force --path=database/migrations/2026_11_27_000013_update_product_images_to_white_background.php
php artisan migrate --force --path=database/migrations/2026_11_27_000014_normalize_deposit_status_values.php
php artisan db:seed --class='Database\Seeders\PrimaryAdminSeeder' --force
