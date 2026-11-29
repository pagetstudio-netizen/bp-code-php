---
name: Laravel development migrations
description: Selecting the correct Replit database when running Laravel migrations.
---

For this project, the workspace preview can report `APP_ENV=production`; Laravel uses only `SUPABASE_DATABASE_URL` for application queries, while Replit's `DATABASE_URL` remains the original development source and must not be a silent fallback.

**Why:** the runtime environment label does not identify the actual database target, and the Replit source and Supabase destination must not be confused during future schema or recovery work.

**How to apply:** follow `replit.md`; verify the active connection before migrations, use `SUPABASE_DATABASE_URL` for normal app work, and access `DATABASE_URL` only when deliberately inspecting the Replit source. Fail explicitly if Supabase is unconfigured; never infer the target from `APP_ENV` or print connection values.
