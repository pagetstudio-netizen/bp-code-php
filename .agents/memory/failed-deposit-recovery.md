---
name: Failed deposit recovery
description: Admin controls and safety checks for pending, timed-out, and provider-rejected deposits.
---

Keep provider deposits checkable when pending, processing, locally timed out, or in an unknown state. Administrators may manually approve or cancel those deposits, including API-originated deposits, but manual approval must credit only once. Never manually approve or cancel a deposit after the provider reports a terminal failure (`failed`, `cancelled`, `refunded`, or `closed`); when the provider reports `paid`, use status verification rather than a manual action.

**Why:** the user requested manual controls for nonterminal API deposits, while provider-confirmed rejection must remain authoritative and duplicate credits must be prevented.

**How to apply:** show verify, approve, and cancel controls for nonterminal provider deposits; enforce the same state rules in the server actions and credit inside a locked transaction.
