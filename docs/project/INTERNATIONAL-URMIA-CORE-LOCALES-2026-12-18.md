# Urmia core localization batch — 2026-12-18

## Baseline and coordination

- Repository: `servernetir/server`
- Reference branch: `develop`
- Fresh reference SHA: `580d5317b067f70f4f080ceba2cc04a0fc9a1365`
- Open pull requests at the start: 91
- No active pull request changes `website/config/urmia_i18n.php` or the Urmia tests.
- The main international-growth document is changed by active PR #1151 and old drafts
  #461/#462, so this independent receipt avoids that overlapping file.
- No analytics or Laravel dependency files from the growth/security work are changed.

## Implemented content

This batch adds reviewed native `ru`, `az`, `fr` and `ar` values to the
61 core locale maps used by the Urmia hub and shared Urmia page interface:

| Group | Maps | New values |
| --- | ---: | ---: |
| Shared Urmia UI | 41 | 164 |
| Registered-company identity | 6 | 24 |
| Shared identity paragraph | 1 | 4 |
| Main `/urmia` hub | 13 | 52 |
| **Total** | **61** | **244** |

The previous `fa`, `en` and `tr` values are unchanged. Placeholders
(`%s`, `%BRAND%`, `%COMPANY%`, `%CITY%`, `%REG%`, `%SINCE%`),
HTML, numbers, technical names and URLs remain contract-checked. Proper names,
registration number and years are not treated as untranslated English fallback.

The static inline gap inventory in `urmia_i18n.php` decreases from 158 to 97
candidate maps per target locale. The repository-wide raw config candidate count
therefore decreases from 313 to 252 per target locale on this branch. These are
static candidates, not a claim that every runtime/CMS/catalog value is complete.

## Test and publication boundary

A dedicated offline PHP 8.4 workflow lints the real config and test, then verifies
the exact 61-map inventory, seven-locale key order, 244 native values, no English
fallback, placeholder/number/HTML/URL/technical-name stability, language scripts,
and consumption by the real Urmia controller.

This batch deliberately does **not** activate `ru/az/fr/ar` Urmia routes, sitemap
entries or hreflang. The remaining service/city content must be genuinely localized
and rendered before those URLs can be released. No price, payment, access, security,
purchase, financial logic or production state is changed. No release profile is
created for this content-only Git package until CI, review and complete-page route
acceptance exist.

## Remaining work

- 97 Urmia inline candidate maps per target locale remain.
- Complete service-page sections, FAQ, city names/body/services/flow and every
  metadata field for all four target locales.
- Test real shared-template rendering, locale switcher, canonical/hreflang and
  desktop/mobile layout before route activation.
- Preserve Persian and Arabic RTL; keep English, Turkish, Russian, Azerbaijani and
  French LTR.


## CI and delivery outcome

- Corrected implementation SHA: `85dd6b8e70106dc3cac4cffae797e09b63467191`.
- The first dedicated run correctly rejected ordered placeholder comparison for
  Azerbaijani identity copy. All placeholders were present; their grammatical
  order differed. The test was corrected to compare the exact placeholder
  multiset, retaining strict missing/duplicate detection.
- Dedicated **Urmia core localization** workflow: passed.
- Repository **Localization coverage** workflow: passed.
- Reception, quota, incident, supplier, birthday and Arvan financial regression
  workflows: passed.
- Fresh full dictionary census: `ru/az/fr/ar` each **90/90 groups** and
  **8965/8965 structurally valid keys**; shared missing/invalid/type mismatch: zero.
  This batch adds no dictionary keys; it adds 61 config maps per target locale.
- Fresh static config census: **1780 candidate maps in 29 files** and **252**
  raw missing-inline candidates for each target locale.
- Security regression: failed only during the existing locked dependency audit,
  including critical `CVE-2026-149647`. This translation package does not touch
  Composer or dependencies. The audited candidate dependency locks are being
  handled separately and have not been promoted to `develop`.
- Merge: withheld while the pull request's overall CI state is red. Branch
  protection and audit gates were not bypassed.
- Release/profile/production: none; route activation remains deliberately absent.


## City-content continuation — 2026-12-19

### Fresh baseline and coordination

- Fresh `develop`: `924b4d6b6e96df3a4d55ecfda4d5461b376007b6`.
- Open pull requests at the start: 93.
- The two new `develop` commits only update the bounded dependency-audit lease
  and project documentation. They do not touch the Urmia localization files.
- Current `develop` was merged normally into this branch in
  `a120cfa1cc3db19136d8ce318868ae3e90a6b30c`; no force push or branch
  protection change was used.
- PR #1151 remains the owner of web-design pricing; PR #1152 remains the owner
  of the runtime-aware config audit; PR #1156 remains the dependency-lock
  reconciliation. This continuation does not change their files or PR #790
  analytics/Laravel dependency scope.

### Implemented maps

This continuation adds native Russian, Azerbaijani, French and Arabic content
to 31 more Urmia locale maps:

| Group | Maps | New target-locale values |
| --- | ---: | ---: |
| 17 published city names | 17 | 68 |
| Shared two-paragraph city body | 1 | 4 |
| Six service titles and descriptions | 12 | 48 |
| Shared two-paragraph cooperation flow | 1 | 4 |
| **Continuation total** | **31** | **124** |
| **Cumulative PR total** | **92** | **368** |

The real city controller consumes all four groups. The new isolated contract
verifies the exact inventories, native scripts, no English body/service
fallback, two-paragraph structure and the `%CITY%` placeholder multiset.
Persian city bodies remain byte-for-byte in `config/urmia.php`; the overlay
continues to preserve the established Persian route and content.

### Fresh remaining inventory

The Urmia inline candidate count falls from 97 to 66 per target locale. The
repository-wide raw config candidate count correspondingly falls from 252 to
221 per target locale. The exact Urmia remainder is:

- `pages.{web-design,web-design-price,software-company,office-automation,
  app-development,erp,seo,corporate-website,ecommerce-website,portfolio,
  support}.{title,desc,h1,lead,sections,faq}`
- 11 pages × 6 maps = 66 maps for each of `ru`, `az`, `fr` and `ar`.

These counters remain a static source inventory, not proof of CMS/catalog or
runtime publication. Routes, sitemap and hreflang are still intentionally
unchanged until all 66 full-page maps are native and real shared-template
rendering passes for every target locale.

### Delivery boundary

This continuation changes only localization copy, the isolated city test and
its path-scoped workflow. It does not change pricing, payment, access, purchase,
financial logic, dependencies, analytics, route activation or production.
Merge, release profile, installation and live acceptance remain separate and
must wait for current CI and review evidence.


### CI evidence for the city continuation

- Corrected implementation SHA:
  `710cfe1606c61797f8e77341cd0f150356b4fb12`.
- The first city-contract run linted the config and both tests successfully,
  and the original 61-map contract passed. It then failed before assertions
  because PHP 8.4 does not allow a cast expression to be passed to
  `array_walk_recursive()` by reference.
- The fixture now assigns that cast to a local array first. No localization
  value or acceptance rule was weakened.
- Corrected **Urmia core localization** workflow: passed, including the new
  31-map city contract.
- Repository **Localization coverage** workflow: passed.
- Fresh shared dictionary census: each of `ru`, `az`, `fr` and `ar`
  has 90/90 complete groups and 8965/8965 structurally valid keys.
- Fresh config census: 1780 candidate locale maps in 29 config files; each
  target locale has 221 raw missing-inline candidates.
- Frontend static census: 242 templates, 225 with all observed literal keys,
  167 requiring dynamic/data review and zero render/publication assertions
  from that static audit.
- Quota, reception, incident, supplier and birthday regression workflows
  passed on the corrected implementation SHA.
- Security regression remains red only at the existing Composer locked
  dependency audit (Symfony routing advisories including CVE-2026-149619,
  CVE-2026-149620 and CVE-2026-149621). Its social and both payment-concurrency
  jobs passed. This localization PR does not change Composer or dependencies.
- Merge, release profile, installation and production remain withheld. No
  security, branch-protection or publication gate was bypassed.

## 20 December 2026 — full SEO service-page overlay

### Fresh coordination

- Fresh reference head: `f7c2e9c681dbf0477636002c6b633b4ec03b8c4b`
  on `develop`; 93 pull requests were open at the start of this continuation.
- The PR branch was 61 commits behind. The complete current `develop` tree and
  the five existing localization files were combined in the normal merge commit
  `ea5635be056101e9fde0380c983c869f8b416318`; the protected branch, history
  and other contributors' changes were preserved and no force push was used.
- The compared tree showed no overlap outside this PR's existing five files.
  PR #1151 remains responsible for web-design pricing, PR #1152 for the
  runtime-aware config audit, and PR #790 for its analytics/dependency scope.

### Implemented content parity

This continuation completes the `pages.seo` overlay rather than merely adding
four short fallbacks:

- `title`, `desc`, `h1`, `lead`, `sections` and `faq` now contain
  native `ru`, `az`, `fr` and `ar` entries: 6 maps and 24 reviewed
  target-locale values.
- The existing English and Turkish overlays were expanded from three shortened
  sections and three FAQs to the same four-section, four-FAQ structure as the
  established Persian source. All six non-Persian overlays now preserve the
  Persian section/list/paragraph/question shape.
- Product names, Google/SEO terminology, URLs, numeric `2–3` and `4–6`
  ranges and the existing price meaning were preserved. No HTML, route,
  product, payment, access, purchase or financial behavior changed.
- Cumulative PR scope is now 98 maps and 392 native target-locale values:
  98 maps for each of `ru`, `az`, `fr` and `ar`.

The isolated service-page contract verifies exact locale sets, non-empty native
copy, no equality with English fallback, recursive structure against Persian,
placeholder/number/URL multisets, no introduced HTML, four sections, four FAQ
entries, native scripts and the real controller consumer.

### Fresh remaining inventory and CI evidence

- Exact Urmia remainder:
  `pages.{web-design,web-design-price,software-company,office-automation,
  app-development,erp,corporate-website,ecommerce-website,portfolio,support}.
  {title,desc,h1,lead,sections,faq}`.
- That is 10 pages × 6 maps = 60 maps for each target locale, down from 66.
- Repository static config candidates fell from 221 to 215 per target locale.
- Shared dictionaries remain 90/90 groups and 8965/8965 structurally valid
  keys for each target; missing, invalid and type-mismatch counts remain zero.
- Static frontend inventory is 243 templates, 225 with all observed literal
  keys and 168 requiring dynamic/data review. This static audit verifies zero
  runtime render or publication cases.
- The first service-page run passed syntax plus the existing 61-map and 31-map
  contracts, then stopped because the standalone Persian fixture had no
  Laravel `env()` helper. A neutral optional-env fixture was added; no content
  or acceptance rule was weakened.
- Corrected Urmia localization and repository Localization coverage workflows
  passed on `0ff2a4521a48e378a645657768b3141db90d9dae`. The security
  regression workflow also passed after the branch received current
  `develop` locks.
- Merge, release profile, installation and live acceptance remain separate.
  The final head must retain all required green checks before merge; no
  production, sitemap, hreflang or route activation is part of this package.

## 21 December 2026 — full software-company service-page overlay

### Fresh coordination

- Fresh reference head: `332f8dd73c32100bab100108bc4aa12c2e384d34`
  on `develop`; 94 pull requests were open at the start of this continuation.
- No active focused PR owned `website/config/urmia_i18n.php`,
  `website/lang/ar/customer-flow.php` or either corrected market test.
  PR #1151 remains responsible for web-design pricing, PR #1152 for the
  runtime-aware audit and PR #790 for analytics/dependency work; none of those
  scopes was modified.
- The package was built from the exact fresh reference head. No force push,
  branch-protection change, production mutation or unrelated contributor
  change was used.

### Implemented content parity

This continuation completes the full `pages.software-company` overlay:

- `title`, `desc`, `h1`, `lead`, `sections` and `faq` now contain
  native `ru`, `az`, `fr` and `ar` entries: 6 maps and 24 reviewed
  target-locale values.
- English and Turkish were expanded from three shortened sections and three
  FAQs to the established Persian four-section, four-FAQ structure. The legal
  company record, products, software/infrastructure scope, collaboration
  workflow, tender eligibility, legacy-system work, coverage and pricing
  approach are now structurally aligned in all seven languages.
- Registration number `19523`, year `2009`, five-year accountability,
  fifteen-year city presence and the two-year final-delivery comparison were
  preserved. No route, sitemap, hreflang, price, purchase, payment, access,
  financial, analytics or dependency behavior changed.
- Cumulative Urmia overlay scope is now 104 maps for each target locale and
  416 reviewed target-locale values in total.

The isolated Urmia contract now applies its exact-locale, non-fallback,
placeholder/number/URL, HTML, recursive-structure, native-script and real
controller-consumption assertions to both `seo` and `software-company`.

### Defects found and corrected by the gates

- The repository localization gate exposed an Arabic validation message where
  `:max` immediately followed an Arabic letter. A single space was added in
  `ar/customer-flow.php`, preserving the required `:min` and `:max`
  placeholders while making both independently parseable.
- The approved auth-language release already sends international users to
  `/en/login?panel_lang=<locale>`. The PHP and Chromium international-market
  tests still expected bare `/en/login`; both stale assertions were updated
  to verify the existing locale handoff. Product behavior was not changed.

### Fresh inventory and acceptance evidence

- Shared dictionaries: each of `ru`, `az`, `fr` and `ar` has 91/91
  complete groups and 9016/9016 structurally valid keys; missing groups,
  missing keys, invalid entries and type mismatches are zero.
- Raw config inventory: 1780 candidate locale maps in 29 config files; 209
  static missing-inline candidates remain for each target locale.
- Exact Urmia remainder:
  `pages.{web-design,web-design-price,office-automation,app-development,erp,
  corporate-website,ecommerce-website,portfolio,support}.
  {title,desc,h1,lead,sections,faq}`.
  That is 9 pages × 6 maps = 54 maps for each target locale.
- Frontend static inventory: 244 templates, 226 with all observed literal
  keys, 168 requiring dynamic/data review and zero render/publication
  assertions from that static audit.
- On the package head, Urmia localization, repository Localization coverage
  and PHP international-market contracts passed. The two stale login-link
  assertions were found sequentially and corrected without weakening locale
  preservation; the final documentation head must rerun all required checks.
- A fresh public crawl found localized content and seven-language switches on
  all ten December priority paths: French/Arabic GPU, hourly VPS and n8n plus
  Russian/Azerbaijani/French/Arabic Python hosting. Russian and Azerbaijani GPU
  now expose the complete shared product page rather than the former short
  guide. This is live-state evidence for those paths, not a release claim for
  the new Urmia overlay.
- The infrastructure inventory reports `owner_delegated` release automation
  for trusted installed profiles, but no reviewed installed profile for this
  Urmia source package and no Brain documentation target. Therefore this
  package changes neither production nor private Brain state. Git merge,
  release preparation, installation and live Urmia acceptance remain separate.



## 22 December 2026 — full office-automation service-page overlay

### Fresh coordination

- Fresh reference head: `d78e634139e6b1bc335c31e950d526ddad79f91c`
  on `develop`; 95 pull requests were open at the start of this continuation.
- Searches across active pull requests found no owner for
  `pages.office-automation`, `website/config/urmia_i18n.php` or the
  isolated Urmia service-page contract. PR #1151 remains responsible for
  web-design pricing, PR #1152 for the runtime-aware localization audit and
  PR #790 for analytics/dependency work; none of those scopes is modified.
- The package was created from the exact fresh reference head. No force push,
  branch-protection change, production mutation or unrelated contributor
  change is part of this continuation.

### Implemented content parity

This continuation completes the full `pages.office-automation` overlay:

- `title`, `desc`, `h1`, `lead`, `sections` and `faq` now contain
  native `ru`, `az`, `fr` and `ar` entries: 6 maps and 24 reviewed
  target-locale values.
- English and Turkish were expanded from two shortened sections and three
  FAQs to the established Persian four-section, four-FAQ structure. All six
  overlays now cover correspondence intake and audit history, electronic
  internal forms, local/on-premises deployment, the five-step adoption path,
  suitable organisations, data location, accounting integration and staff
  adoption.
- The deployment duration `2–6`, role counts and established data-hosting
  meaning are preserved. No route, sitemap, hreflang, price, purchase,
  payment, access, financial, analytics or dependency behavior changes.
- Cumulative Urmia overlay scope is now 110 maps for each target locale and
  440 reviewed target-locale values in total.

The isolated Urmia contract now applies its exact-locale, non-fallback,
placeholder/number/URL, HTML, recursive-structure, native-script and real
controller-consumption assertions to `seo`, `software-company` and
`office-automation`.

### Remaining scope and release boundary

- Exact Urmia remainder:
  `pages.{web-design,web-design-price,app-development,erp,corporate-website,
  ecommerce-website,portfolio,support}.{title,desc,h1,lead,sections,faq}`.
  That is 8 pages × 6 maps = 48 maps for each target locale.
- Implementation head `d61c03ca599e7f0c9b5987ff92d00758d9b004b2`
  passed all 9 triggered pull-request workflows. This includes the isolated
  Urmia contract, repository Localization coverage, Security regression and
  the unrelated protected financial/reception/quota/incident regressions.
- The Urmia workflow linted the config and three contracts, then passed
  61 core maps, 31 city maps and the expanded 18-map service-page contract.
  The service-page contract validates 72 reviewed ru/az/fr/ar values for the
  three completed pages.
- Fresh shared dictionaries: each of `ru`, `az`, `fr` and `ar` has
  92/92 complete groups and 9109/9109 structurally valid keys; missing groups,
  missing keys, invalid entries and type mismatches are zero.
- Fresh static config inventory: 1780 candidate locale maps in 29 config
  files; 203 static missing-inline candidates remain for each target locale,
  down by six in this package.
- Fresh frontend inventory: 244 templates, 226 with all observed literal
  keys, 168 requiring dynamic/data review and zero render/publication
  assertions from that static audit.
- Codex review completed on the implementation head with no findings.
- Git merge, release profile, installation and live acceptance are separate.
  No production, sitemap, hreflang or route activation is part of this
  source-only translation package without a matching reviewed installed
  release profile.
