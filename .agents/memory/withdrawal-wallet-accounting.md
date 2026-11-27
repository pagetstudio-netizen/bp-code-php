---
name: Withdrawal wallet accounting
description: Which account field represents available funds for withdrawal requests and refunds.
---

Withdrawal requests must debit `balance`, and manual or provider failure refunds must credit that same field. `income` is separate from the spendable wallet balance.

**Why:** the account shows `balance` as its available funds; reading or refunding `income` made withdrawals show zero or return funds to the wrong total.

**How to apply:** keep the wallet debit, refund, provider-failure recovery, and available-balance display on `balance`; use `income` only for its separate accounting purpose.
