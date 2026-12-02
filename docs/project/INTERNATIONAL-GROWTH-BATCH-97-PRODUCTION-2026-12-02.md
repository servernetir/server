# International growth batch 97 — actual shared RU/AZ homepage production acceptance

Date: 2026-12-02 (Tehran). Follow-up to [batch 94](INTERNATIONAL-GROWTH-BATCH-94-PRODUCTION-2026-12-02.md) and [exact homepage plan](INTERNATIONAL-GROWTH-BATCH-97-SHARED-HOME-PLAN-2026-12-02.md).

## Production changes actually installed

- Source: PRs #588, #626, #628 (pinned source 82517c4149581f4d44efc1f8992b194702c72763; merged #64fb2edc).
- Immutable manifests PR #630 (cdbb6cfde4490470aa425a2c76618ea52444295c; merged #3bb10df8), separately reviewed release enrollment PR #631 (merged c5731a981ad20b37aaeed86f917a189cb7455f3d).
- The existing standing delegated approval was used; no authorization policy was changed. All nine source CI workflows and the complete offline owner-executor workflow succeeded.
- Nine release transactions installed under the shared locks, with every final runtime hash, 23 private preimages and 39 preserved dependencies independently verified. 25 write operations, 20 distinct destinations, including the six sequential config phases. No environment flags, schema, pricing logic, provider rules, account permissions or checkout locale changes.
- Native menu/geographic data: all 138 public static maps in production have every language, including the independent live-only Discord menu item; the two operational WHMCS maps were left untouched. All 115 live dynamic menu maps have the seven language fields. Only the two exact menu cache keys were refreshed.

| Phase | Actual writes | Verified private backups |
|---|---:|---:|
| data-01 | 5 | 3 |
| data-02 | 1 | 1 |
| data-03 | 1 | 1 |
| data-04 | 1 | 1 |
| data-05 | 1 | 1 |
| data-06 | 1 | 1 |
| support | 6 | 6 |
| views | 8 | 8 |
| activate | 1 | 1 |
| Total | 25 | 23 |

Together with batches 93–94, there are 277 installed file operations and 51 verified private preimages in these deployment receipts. Counts are operations, not a claim of page coverage.

## Live HTTP and visual acceptance

| Page | Status | Lang/dir | Hero slides | Main sections |
|---|---:|---|---:|---:|
| / | 200 | fa/rtl | 7 | 8 |
| /en | 200 | en/ltr | 7 | 8 |
| /tr | 200 | tr/ltr | 7 | 8 |
| /ru | 200 | ru/ltr | 7 | 8 |
| /az | 200 | az/ltr | 7 | 8 |
| /fr | 404 (held) | — | — | — |
| /ar | 404 (held) | — | — | — |

Every live full homepage exposes all seven slide IDs (infrastructure, gpu, studio, n8n, hosting, email, parts), the domain form plus products, intelligence, pricing, enterprise, regions, FAQ and contact, four FAQs, and the same five reciprocal home alternate URLs and x-default. Russian and Azerbaijani have native document titles and native menu text. The new localization CSS was actually served with HTTP 200 and the pinned digest. Both health endpoints and ten existing Russian/Azerbaijani pilot service pages returned 200. Existing three-language GPU and Discord pages returned 200.

Actual desktop Chromium rendering of /az, /ru and /en was inspected: shared dark home layout, hero globe, carousel controls, domain, directory, pricing, footer. The direct visible-text audit caught two real additional defects not visible in the dictionary/reference-key count: the missing `atlas.ai_eyebrow` key, and Persian fallback in dynamically generated plan traffic labels; those are being fixed in batch 98 (not yet asserted as deployed here). The account and remaining public products still hand off to explicitly English pages where a complete localized equivalent is not ready.

## Remaining work

Do not treat dictionary parity or five complete homepage layouts as seven-language parity for every route. The five existing Russian/Azerbaijani service pilot page types still need real shared catalog templates; French and Arabic public publication remains held. Public product/country detail, tools, blog/CMS, legal/help and customer/account/checkout routes still require per-route native render and state/workflow acceptance. Admin is out of scope.

No additional AI Gateway spending.
