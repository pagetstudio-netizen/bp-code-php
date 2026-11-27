---
name: Laravel SQLite test isolation
description: Prevent local Laravel database tests from inheriting the hosted PostgreSQL URL.
---

When testing Laravel against an in-memory SQLite database, setting `DB_CONNECTION=sqlite` alone is not sufficient if `DATABASE_URL` is configured: the SQLite connection also reads that URL and can connect to PostgreSQL instead.

New migrations should also provide a safe SQLite test path when production uses PostgreSQL-specific schema changes; otherwise the project's isolated feature tests cannot exercise the application.

**Why:** A local schema check attempted to create a table in the configured PostgreSQL database and stopped because the table already existed.

**How to apply:** Before creating any test schema, set `database.default` to `sqlite`, set `database.connections.sqlite.url` to `null`, set its database to `:memory:`, purge the SQLite connection, and assert `getDriverName() === 'sqlite'`. Add a SQLite migration branch for any production-only schema operation and never run migrations against a production connection during local verification.
