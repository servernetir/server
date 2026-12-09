# Hourly VPS one-hour start + top-up page (9 December 2026)

Owner request (PR 872): an hourly VPS starts with one hour of credit (GPU keeps
24 hours), the console top-up page is redesigned with a 200,000 toman minimum,
and after paying the customer is sent back to the pending cloud-store order.

Production drifts from develop on most of these files, so the release is an
hourly-page follow-up with exact string overlays on the live preimages:

- 17 overlays: CloudPlan, HourlyStartCredit, CloudStoreController,
  HourlyVpsController, PaymentController (keeps live Arvan traffic funding),
  cloud-store, community-store, payment-result and vps-hourly Blades,
  ui.php in seven languages, n8n-seo (live has fa/en/tr sections only).
- 1 replace: account/topup.blade.php (already carries the live traffic
  funding block; that path keeps its 1,000 toman floor).
- 7 adds: lang/{fa,en,tr,ru,az,fr,ar}/topup.php.

Overlay anchors are minimal (metadata cap is 32 KB) and were checked on the
server against every live preimage, including the reverse proof. The hourly
scope module gains optional per-follow-up overlay counts; earlier follow-ups
keep `{}`.

    /usr/bin/python3 -B enroll_profile.py --commit <reviewed commit>

Not applied: prepare refused n8n-seo.php (outside the transaction scope). Use release b.
