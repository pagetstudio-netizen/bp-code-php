#!/bin/bash
set -e
pnpm install --frozen-lockfile
pnpm --filter db push

cd laravel-app
php artisan migrate --force --path=database/migrations/2026_11_27_000005_add_ppaypros_fields_to_deposits_and_withdrawals.php
php artisan migrate --force --path=database/migrations/2026_11_27_000008_create_admin_audit_logs_table.php
php artisan migrate --force --path=database/migrations/2026_11_27_000009_add_admin_console_fields.php
php artisan migrate --force --path=database/migrations/2026_11_27_000010_add_missing_settings_fields.php
php artisan migrate --force --path=database/migrations/2026_11_27_000010_create_payment_countries_table.php
php artisan migrate --force --path=database/migrations/2026_11_27_000011_add_deposit_amount_snapshots.php
php artisan migrate --force --path=database/migrations/2026_11_27_000011_add_purchase_payout_snapshots.php
php artisan migrate --force --path=database/migrations/2026_11_27_000012_add_unique_deposit_transaction_indexes.php
php artisan migrate --force --path=database/migrations/2026_11_27_000012_add_withdrawal_invite_requirement.php
php artisan migrate --force --path=database/migrations/2026_11_27_000013_update_product_images_to_white_background.php
php artisan migrate --force --path=database/migrations/2026_11_27_000014_normalize_deposit_status_values.php
php artisan migrate --force --path=database/migrations/2026_11_27_000015_configure_signup_and_referral_defaults.php
php artisan migrate --force --path=database/migrations/2026_11_27_000016_add_referral_source_to_user_ledgers.php
php artisan migrate --force --path=database/migrations/2026_11_27_000017_apply_signup_bonus_default.php
php artisan migrate --force --path=database/migrations/2026_11_27_000022_create_admin_ppaypros_payouts_table.php
php artisan migrate --force --path=database/migrations/2026_11_27_000023_add_withdrawal_operators_to_payment_countries.php
php artisan migrate --force --path=database/migrations/2026_11_27_000024_preserve_fcfa_setting_precision.php
php artisan migrate --force --path=database/migrations/2026_11_27_000025_convert_legacy_money_to_fcfa.php
php artisan db:seed --class='Database\Seeders\PrimaryAdminSeeder' --force
