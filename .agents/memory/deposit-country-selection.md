---
name: Deposit country selection
description: Customer country-selection behavior on the deposit page.
---

Never preselect or disable payment-country choices on the deposit page. Let customers choose, then validate that choice against the country on their account and show the existing mismatch message when they choose another country.

**Why:** the user explicitly asked for manual country selection and the existing mismatch warning.

**How to apply:** keep every country radio unselected and selectable; enforce account-country matching on the server.
