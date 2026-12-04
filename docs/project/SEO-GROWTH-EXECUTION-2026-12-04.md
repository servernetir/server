# Growth execution — 4 December 2026

Base: develop `7818b2209e6991a5da79f558601ff04a4dc7fde3`.

## Measurement release

The production analytics service still emits an ecommerce purchase for wallet funding.
Its SHA256 matches the reviewed parent of PR161, while the corrected service in develop
has not changed since that PR. The proposed one-file release installs the existing
wallet_topup separation. It changes no settlement, balance, invoice, tax or delivery code.
The later service payment remains a purchase. No historical metrics are rewritten.

The manifest pins exact before/after bytes and contains no deployment authorization.
An independently enrolled bounded operator profile, isolated contract checks, backup,
shared locks, scoped activation and production verification remain required.
This document is not a production acceptance receipt.

## Google workspace

The authorized GTM workspace now contains exactly 10 additions (two event tags,
two exact custom-event triggers and six data-layer variables), plus the existing
purchase tag's Data Layer source repair. The import preview reported one modification,
10 additions and zero deletions. The initial partial import failed because its purchase
tag referenced an absent trigger; the complete export-based merge resolved that error.
No live container publication or Google receipt is asserted here. Account exports remain private.

## Remaining acceptance boundaries

- IRR/IRT monetization, net value/tax, partial payments and dated FX need a separate
  analytics design; wallet funding separation alone does not solve revenue reporting.
- Public ru/az product guides and home-only fr/ar routes are distinct from complete
  translated storefronts. Activating incomplete routes is not a repair for a 404.
- Field Core Web Vitals require a later observation window; a lab change cannot
  immediately prove 28-day field improvement.
- Paid advertising, purchases and external outreach have not been performed.
