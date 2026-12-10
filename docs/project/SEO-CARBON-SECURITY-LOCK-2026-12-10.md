# Carbon security lock candidate — 10 December 2026

- Base develop 549de70c34fb59983a92db200bb34f735535bc99; lease b5430e5997a35f594d3afc171ef5637dd5c8e066. PR [883](https://github.com/servernetir/server/pull/883), head d245ba20f6670fab7b1796d914a635382de2835c; only website/composer.lock changed. Official advisories [GHSA-2v85-79j8-g549](https://github.com/advisories/GHSA-2v85-79j8-g549) and [GHSA-5m4p-gmwq-gpww](https://github.com/advisories/GHSA-5m4p-gmwq-gpww) identify Carbon 3.15.2 as fixed. Both were published on December 2 and updated December 10. Packagist confirms version and required time polyfill.
- Initial isolated CI [48473091279](https://github.com/servernetir/server/actions/runs/48473091279) stopped at exact scope guard (nine updates plus one new dependency). Minimal partial solve [48473167312](https://github.com/servernetir/server/actions/runs/48473167312) changed only Carbon 3.13.1 to 3.15.2 and added symfony/polyfill-time v1.42.0; no removals or dev package changes. COMPOSER_NO_AUDIT was explicitly unset; validation, full locked audit (no advisories), no-dev install, platform check, two package version checks and three date fixtures passed. Candidate lock reconstructed from CI records matched exact SHA256 7f1d9e84cb119765766023a5be593583d741c453257e27d1fb25a81d152c9156. Local checkout unavailable due to DNS; isolated CI used instead. No production database tests.
- PR CI at observation:
  - Security regression: completed, success (48473297449)
  - Incident reliability regressions: in_progress, pending (48473296472)
  - Browser push notification checks: completed, success (48473296496)
  - Email preference consent checks: completed, success (48473296487)
  - Arvan traffic financial regressions: in_progress, pending (48473296570)
  - Offline targeted Arvan finance inspection: completed, success (48473296471)
  - Route source integrity: completed, success (48473296468)
  - Administrator MCP security contract: completed, success (48473296444)
  - Cloud account quota regressions: completed, success (48473296459)
- Fresh read-only host observation: Laravel 13.43.0 and Carbon 3.13.1, 90 packages; six metadata hashes read. First read-only probe used an incorrect app directory and failed; corrected to documented path. Development lock has 100 production-section entries after change and 33 dev entries; not equivalent to installed production. No package staging or locked backup performed. PR831 fixed framework-only scope needs new audited package scope, review and runtime fencing; do not install it as-is. No live write or activation.
- Brain: authorized guest launcher exists, dry run returned guest exit 1 without diagnostic; no receipt written. Git rollback: close PR or revert isolated lock commit if required; no production rollback. No spending, financial changes, migration, production mutation or outreach.
