---
name: Payment payer number
description: User-approved source of the payer number for mobile deposits.
---

Use the account's existing phone number for the payer number required by the provider, including Côte d’Ivoire's `extParam`. Do not add another number field to the recharge form.

**Why:** The user explicitly confirmed that the account number should be sent automatically; the provider has its own payment page.

**How to apply:** Preserve the local number's leading zero and derive the provider payload from the account, not an extra submitted payer-number field.
