---
name: check-refund
description: Decides whether an order may be refunded and who approves it.
  Use when somebody wants money back, cancels a paid order or reports a
  lost parcel, even without the word "refund".
compatibility: Needs PHP 8.2 or newer on the command line
---

# Check a refund

1. Take the order id from the request, like A-1042. Ask if it is missing.
2. Run `php scripts/check.php <order id>`, one order at a time.
3. `allowed`: call `refund_order` and tell the customer the amount.
4. `ask`: hand the case to a member of staff. Promise nothing.
5. `refused`: read `references/refund-rules.md` and name the rule.
