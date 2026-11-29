---
name: Product availability
description: How administrators close and reopen catalog products.
---

An administrator can close a product to new purchases without removing it from the customer catalog. Customers see “Épuisé” while it is closed. Reopening makes it purchasable again, with no purchase-count limit.

“Revenus de produits H” starts closed in a fresh catalog, but an administrator can reopen it; reseeding must preserve that saved choice.

**Why:** the user specified that closing must preserve the product on the platform and reopening must restore buying without limits.

**How to apply:** treat closure as a reversible availability state, block purchases server-side while closed, and preserve existing purchase history.
