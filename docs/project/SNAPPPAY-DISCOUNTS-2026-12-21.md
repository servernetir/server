# SnappPay cart reductions and VAT

This replaces the discount mapping of the October demo. Existing orders retain
their submitted amounts. No payment is started by installation. Keep access
restricted to the existing test audience on staging.

- A product markdown stays on its item. Amount is the tax-inclusive price net of
  that markdown. An item promotion by itself is not a cart code.
- A reserved or committed marketing code uses the frozen pre-code lines. Earlier
  item promotions stay in those prices. The difference to the invoice is the
  effective coupon, including VAT relief. An unallocated invoice code scales
  with the retained subtotal. Use integer toman in billing and rial on the wire.
- Token and update omit taxAmount and set isTaxIncluded to true. Unit prices
  round upwards to whole rial. The remainder on indivisible units is reconciled
  in discountAmount so amount always equals ten times the invoice total.
- Quantity reductions preserve the frozen tax and allocated line discounts
  proportionally, rounded to the nearest toman. Stale or rejected updates must
  not create refunds. Admin update events no longer copy the payment token.

Check with PHP 8.4 in a clean SQLite test checkout using SnappPay*Test,
InvoiceDiscountTest and MarketingCampaignEngineTest. The invoice coupon test
expects amounts 990000, 594000 and 396000 rial at 10% off. Verify against the
provider separately with a service-free test invoice, two reductions more
than 30 seconds apart, cancellation and a refund sum equal to the initial
payment. Never publish checkout URLs, contact details or tokens.

Roll back the two service files together with the release operator. Reconcile
any in-flight test before changing a version. Code rollback does not reverse
provider actions or invoice entries.
