---
name: Laravel development migrations
description: Selecting the correct Replit database when running Laravel migrations.
---

For this project, Laravel's workspace `APP_ENV` can report `production` while `DB_CONNECTION=pgsql` selects the Replit development PostgreSQL through `DATABASE_URL`.

**Why:** the runtime environment label did not match the intended development database, so the target must be confirmed explicitly before schema changes.

**How to apply:** follow `replit.md`, run `migrate:status` with `DB_CONNECTION=pgsql` before a development migration, and never infer the database target from `APP_ENV` alone. Do not print or expose connection values.
