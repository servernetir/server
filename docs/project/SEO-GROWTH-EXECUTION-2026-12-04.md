# Growth execution — 4 December 2026

Base: develop `7818b2209e6991a5da79f558601ff04a4dc7fde3`.

## Measurement release

The production analytics service emitted an ecommerce purchase for wallet funding.
Its SHA256 matched the reviewed parent of PR161, while the corrected service in develop
had not changed since that PR. The accepted one-file release installs the existing
wallet_topup separation. It changes no settlement, balance, invoice, tax or delivery code.
The later service payment remains a purchase. No historical metrics are rewritten.

The manifest pins exact before/after bytes and contains no deployment authorization.
The bounded profile, isolated contract checks, backup, shared locks and scoped
activation were verified separately. Current production evidence follows.

## Production acceptance — 4 December, 12:01 UTC

PR793 merged as `f377c2811da6fa4b2af14073e5b0faaaa642503c` after both final-head
workflows passed at `f9eaa3e23d45f1cb83b3791b33fb9dd2dc67f0ed`.
The operator enrollment preserved all 46 prior profiles and the standing policy.
The application release installed exactly one file, with four shared locks, an
exact preimage and a verified private backup. The attempt was
`analytics-wallet-separation-20261204-8cab9715c8e6bbbf137ca29e`.

- Installed source SHA256: `5632c94dc954bb250c7a3a62c60a91acbd2de9f6f207d53785167538a78f98e6`.
- Backup SHA256: `a264f4727e3708d4fed1b5d05b1cad1990d6c2ad632ac7189250af57d30844b3`.
- Both observed application FPM pools accepted unsaved wallet/service payloads.
  Only the analytics source OPcache entry was invalidated; no general cache flush.
- The temporary HTTP-denied activation primary was removed and its public path
  rechecked. Fourteen public GETs passed, covering both health hosts and GPU,
  hourly VPS, Python and n8n in fa/en/tr.
- 197 isolated Python tests, including eight new exact-scope/rollback tests, passed.
  The offline GTM tools passed 22 Node tests. The activation PHP passed lint.

Status: **one analytics source file verified in production**. This acceptance
does not claim a customer payment, Google receipt, complete monetization repair,
deployment of the separate framework vendor update, or a search-ranking change.
Rollback uses the same bounded operator and verified backup; inspect newer edits
before restoring. An operator rollback still requires scoped web activation.

PR790 merged as `cacca912dcfffa2be07cabb3f2f5ad53cbaa54bc` after all 12
applicable workflows passed at `8643c99844ceb2e041d0084b7716515a0f5a747d`.
That commit also upgrades only the Laravel package in the development lockfile
to v13.44.1, resolving the mandatory audit prerequisite without an exception.
Local PHP 8.4.27 passed 15 analytics/framework tests and 99 assertions;
the initial analytics tests also passed independently on SQLite and MariaDB.
This does not assert installation of the upgraded production vendor.

The exact operator enrollment added only analytics-wallet-separation-20261204.
All existing profiles, standing authorization and four shared locks are preserved.
Its FPM activation invalidates only the analytics PHP source and verifies unsaved,
synthetic wallet/service payloads without payment callbacks, session flashes or Google hits.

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

## Continuing measurement and localization

The existing SEO follow-up now runs weekly for 13 occurrences from 8 December,
09:00 Asia/Tehran, retaining the original November-release evaluations. The existing
translation task prioritizes the ten missing commercial URLs and full shared GPU
pages; its acceptance requires real translated pages, not merely enabling routes.
These are confirmed schedule/task updates, not completion of their future runs.

The keyless PageSpeed request returned HTTP429 on 4 December. No repeated quota
requests or paid quota purchase were made; a fresh before/after lab score is unavailable.
