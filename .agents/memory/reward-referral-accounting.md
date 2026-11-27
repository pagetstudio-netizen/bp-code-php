---
name: Reward and referral accounting
description: Configuration and precision rules for signup rewards and referral payouts.
---

Signup bonuses are entered in FCFA but stored and credited using the app's internal conversion rate. Values such as 800 FCFA cannot be represented accurately with two decimal places at the current 600 FCFA conversion rate, so reward settings, user balances, and reward ledgers need four decimal places.

Referral payout rates must come from the persisted `Rebate` settings, not constants in the purchase flow. The payout ledger also records the source user in `get_balance_from_user_id`; keep that field in sync with the distributor.

Referral commissions are paid only for a user's first paid product purchase. Free admin gifts do not count as purchases; serialize the buyer's transaction before checking purchase history to prevent duplicate first-purchase payouts.

The user's total product revenue is the sum of each purchase's cycle-income snapshot (daily earnings across its cycle), never the purchase price. Exclude revoked gifts; for legacy purchases without a snapshot, use daily income multiplied by the stored cycle count or product duration.

The first product earning is due exactly 24 hours after the purchase timestamp; later due times advance from the previous due time so the purchase hour is preserved.

**Why:** two-decimal storage changed an 800 FCFA signup bonus to 798 FCFA, referral commission writes already depended on a source-user ledger column missing from the base schema, commissions are a one-time first-purchase reward, purchase principal is not earned revenue, and users expect a fixed daily credit hour.

**How to apply:** expose editable defaults in administrator settings, preserve persisted rates, pay the referral tree once on the first paid purchase, anchor earning schedules to one timestamp, and test registration, multi-level payouts, cycle totals, and exact payout timing with isolated SQLite migrations.
