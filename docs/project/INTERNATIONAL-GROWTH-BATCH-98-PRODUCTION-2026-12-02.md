# International growth batch 98 — production acceptance and remaining coverage

Date: 2026-12-02 (Tehran). This receipt records actual installation and independently observed public HTTP/browser results, after [the batch 97 production acceptance](INTERNATIONAL-GROWTH-BATCH-97-PRODUCTION-2026-12-02.md).

## Installed and verified

- Source [#632](https://github.com/servernetir/server/pull/632) merged `0377f9142d5bc03b893b55434e64a6c90f5ae5c3`, tested immutable head `eda00cfeb12979742e9a7881507b03a263086a25`: 14 successful workflow runs.
- Data-only manifests [#645](https://github.com/servernetir/server/pull/645) merged `0943de6cb2b54a980dfb8edeb029ae12afc9ed77`, immutable metadata `3ad3d3658bf36a6bf281758fcbb545b9f78df742`. Administrator MCP security contract successful.
- Exact trusted profile enrollment [#646](https://github.com/servernetir/server/pull/646) merged `36132d8a87e1148d13ce2c8ddd57474e8f0a9062` after the full owner web release executor (offline) workflow succeeded. Preserved all 57 existing reviewed operator entries except the four exact updated core modules; added two profiles. All 40 profiles verified. The previous complete operator is retained privately. The standing delegated authorization policy was not changed.
- Fresh preflight matched all 89 expected live preimages and dependencies. Installed 11 copy/support files, verified their exact after hashes and 11 private preimages, and confirmed the five existing homepages and held French/Arabic routes before selecting the two new homepages. Then installed the one exact config overlay for home-only FR/AR. Final independent locked audit verified both installed journals, all 12 after hashes and 12 private preimages, and all 89 final dependencies. No environment flag, pricing, provider terms, account permissions, migration, or checkout-locale change.
- 56 native Atlas/accessibility values across seven dictionaries and 44 display-only traffic/disk match values across four new languages. The visible Persian fallback in RU/AZ traffic labels and missing Atlas AI eyebrow were corrected. Existing numeric quotas, speed, overage terms, offer rules and account guard remained unchanged.

| Release | File operations | Private preimages |
|---|---:|---:|
| localization-home-copy-qa-20261202 | 11 | 11 |
| localization-home-only-fr-ar-20261202 | 1 | 1 |
| Total | 12 | 12 |

Across the earlier 277 and these 12 verified file operations: **289** operations and **63** verified private preimages. These are deployment-operation counts, not page counts. No new AI Gateway expenditure.

## Live home acceptance

All seven anonymous public GETs returned HTTP 200, native title and language, one canonical and reciprocal alternates for the seven homes plus x-default. Every home exposes 7 hero slides, the same 8 principal sections (products, intelligence, pricing, enterprise, regions, FAQ, contact, domain form), four FAQs, and the expected native labels. No sampled raw translation keys or Persian fallback in RU/AZ/FR visible text. The new French and Arabic homes were independently opened and visually inspected in desktop Chromium: the full common header, hero, native text and plan traffic display, with Arabic RTL. Previous CI covered common home viewport cases.

| Locale | URL | Direction | Final HTTP | Unique live sitemap URLs |
|---|---|---|---:|---:|
| FA | https://servernet.cloud | RTL | 200 | 2409 |
| EN | https://servernet.cloud/en | LTR | 200 | 2379 |
| TR | https://servernet.cloud/tr | LTR | 200 | 2379 |
| RU | https://servernet.cloud/ru | LTR | 200 | 6 |
| AZ | https://servernet.cloud/az | LTR | 200 | 6 |
| FR | https://servernet.cloud/fr | LTR | 200 | 1 |
| AR | https://servernet.cloud/ar | RTL | 200 | 1 |

The actual sitemap.xml is 200, a urlset with 7181 unique URLs, including both new home URLs exactly once. Compact requested and published service pilots remain RU/AZ only; the five existing service types in each of RU/AZ returned 200. FR/AR non-home pilot and login/account URLs intentionally remain 404. FA/EN/TR GPU and Discord pages, CSS and both health endpoints all returned 200. Checkout locales remain FA/EN/TR. English handoffs are explicit where native destination pages are not yet published. Activation and production HTTP acceptance were both independently verified; no global cache clear.

## Remaining work toward complete public and customer parity

- Public sitemap baseline: EN and TR each have 2379 entries, FA has 2409; RU/AZ have 6 each, FR/AR have 1 each. Relative to the English count, the four additional locales have a *count gap* of 9502 URL entries. This is not a count of manual translations or necessarily exact missing equivalents: much content is parameterized, and Iran-local pages and market eligibility require deliberate treatment. Route census: 87 candidate English public GET definitions (26 parameterized), 62 account GET definitions and 11 authentication GET definitions, not distinct page counts.
- Highest priority: convert existing compact RU/AZ service guides and activate full shared translated VPS/cloud, regions, hourly, n8n, GPU, AI and Studio, followed by hosting, dedicated/physical, domain/email/storage, solutions and tools. Keep existing sale eligibility and transaction guards; release by verified route rather than enabling a broad set of routes.
- Largest dynamic families in the English sitemap: AI (859), parts (731), blog (277), docs (235), servers (71), webtools (49), VPS (40). Use shared templates, translated dynamic content/metadata and per-record review rather than copying pages. Verify native catalog/part/model/FAQ copy; migrate CMS/blog and documentation records with correct locale relationships.
- Localize account and auth workflows, cart/order, service management, wallet and invoices, tickets, notifications, validation and emails. Verify workflows with synthetic/non-billing fixtures before releasing; no admin localization required.
- Remaining QA/UX: discovered in the live FR/AR desktop view that the globe initially displays Iran even though the authorized selectable foreign regions exclude Iran. Its link hands off to the existing English international catalog, not an Iran sale. Adjust the initial presentation to an actually offered market in the next scope; do not broaden sales eligibility. Check all remaining inline/CMS phrases, region labels, responsive/RTL layouts, accessibility, language switcher, canonical/hreflang and sitemap coverage for every newly accepted URL.

Do not infer full-site translation completion from complete shared dictionaries or the seven fully published home layouts.
