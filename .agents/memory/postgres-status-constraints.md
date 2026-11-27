---
name: PostgreSQL status constraints
description: Existing PostgreSQL CHECK constraints when changing allowed status values.
---

On PostgreSQL, changing an enum-like status column to `VARCHAR` does not remove its existing `CHECK` constraint. That constraint can still reject newly supported values.

**Why:** a deposit migration widened the column type but left the old status check in place, so valid `pending` inserts failed.

**How to apply:** when allowed states change, inspect `pg_constraint` and explicitly replace the check constraint in a new migration; keep the accepted values aligned with the application workflow.
