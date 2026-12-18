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
