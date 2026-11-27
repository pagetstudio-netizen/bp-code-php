---
name: FCFA storage decision
description: The platform's selected currency model and how future money changes should respect it.
---

The user chose internal FCFA storage for the platform rather than converting only at display time.

**Why:** This was the user's explicit choice when asked how the platform should adopt FCFA.

**How to apply:** Keep application-owned balances, prices, settings, and transaction amounts in FCFA directly. Do not reintroduce an internal exchange-rate layer. Preserve any minor-unit conversions only where an external payment API requires them.
