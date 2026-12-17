# Runtime-aware static localization config audit — 2026-12-17

## Baseline

- Repository: `servernetir/server`
- Reference: `develop`
- Reference SHA: `655c6388fb53a5154044168175b79f043e68653b`
- Scope: audit/reporting only; no route, rendering, price, payment, access, release or production change.
- Active-PR coordination: no open PR changed either audit implementation/test file. PR #823 changes the localization workflow, so this batch deliberately does not edit the workflow.

## Problem

The source tokenizer inventories every PHP config array that contains at least two of
`fa/en/tr`. That raw inventory is useful, but it previously labelled all absent inline
`ru/az/fr/ar` keys as missing even when the real consumer obtains reviewed copy from a
companion config or translation source. The raw total therefore mixed actionable
candidates with separately verified runtime contracts.

## Guarded classification

The audit now keeps the original `missing_by_locale` counter unchanged for compatibility
and adds:

- `raw_missing_by_locale`
- `classified_by_reason`
- `classified_files`
- `unclassified_missing_by_locale`

A file is classified only while its exact per-locale gap count matches the reviewed
contract and every evidence path exists. Any count or evidence drift marks that
classification `stale` and restores every gap in that file to the unclassified backlog.

| Source file | Reason | Guarded gaps per target locale | Evidence |
| --- | --- | ---: | --- |
| `config/lookup.php` | companion config | 26 | lookup navigation/detail configs and their localization tests |
| `config/servers.php` | companion config | 40 | hardware menu config, real controller and public menu-page test |
| `config/servernet.php` | operational locale contract | 2 | public navigation locale coverage test |
| `config/solutions.php` | controller translation source | 1 | real solution controller and transactional-email language files |

## Fresh counters from the reference SHA

For each of `ru`, `az`, `fr` and `ar`:

- raw inline candidates: **313**
- guarded classifications: **69**
- unclassified inline candidates: **244**
- remaining unclassified sources: `urmia_i18n.php` 158, `pages.php` 50,
  `webdesign.php` 36

These are static source candidates, not a claim of runtime completion. Shared dictionary
parity remains independently measured by the localization coverage suite. Runtime URL,
`lang/dir`, shared-template, mobile/desktop and no-fallback acceptance remain separate
release gates.

PR #1151 independently reduces the web-design source candidates from 36 to 2 per target
locale, but it is not included in these develop-based counters and remains unmerged while
its overall CI state is unstable.

## Test evidence

The updated offline test asserts:

1. every guarded file still has its exact reviewed gap count;
2. every evidence path exists;
3. raw = classified + unclassified for every target locale;
4. the legacy `missing_by_locale` output remains backward compatible;
5. a synthetic one-map drift makes the lookup classification stale and restores all 27
   lookup candidates to the unclassified backlog.

No config file is executed by the tokenizer, no database or provider is accessed, and no
customer data is read.


## Pull request and CI outcome

- Pull request: #1152
- Validated implementation SHA: `6bc74276bab8a8ec49d9b3a0d31c13256fca3c31`
- Localization coverage: **passed** after PHP 8.4 syntax, shared-dictionary,
  config-audit, drift-guard and existing localization contract checks.
- Reception, quota, incident, supplier, birthday and Arvan finance workflows:
  **passed**.
- Security regression: **failed only in the locked dependency audit** on the
  repository's existing Symfony advisories, including critical
  `CVE-2026-149647`. This batch does not change Composer or any dependency;
  the same repository-wide blocker also affects other current localization PRs,
  while draft PR #971 owns the security/dependency rehearsal.
- Merge: **withheld**. The protected branch and red overall CI state were not
  bypassed.
- Release/profile/production: **none**. This audit-only package has no runtime
  deployment payload.
