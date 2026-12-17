# Dependency security resolution rehearsal — 2026-12-17 UTC

Task SEC-framework-vendor. Base develop `4cde1ce19ef3e294989008e1a53f8d4b7a10240a`; lease `9ed96d103f4936c4ac10b33d2aa654bc020e2da7`. Open application and translation work was left unchanged.

## Change and evidence

[Draft PR901](https://github.com/servernetir/server/pull/901), exact workflow head `0888bf91d537dbdb2a65093ad536d24b169e0e01`. The two commits update only the isolated resolution workflow. Seven Symfony packages are pinned at 8.1.15; Dotenv at 5.8.1 requires result-type 1.2.0 and PHP Option 1.10.0. All four prior runtime fixes, the earlier additional runtime packages and dev-only Pint pin remain within the existing strict scope check. Official upstream references: [Symfony 8.1.15](https://symfony.com/blog/symfony-8-1-15-released), [Dotenv](https://packagist.org/packages/vlucas/phpdotenv), [result-type](https://packagist.org/packages/graham-campbell/result-type), [PHP Option](https://packagist.org/packages/phpoption/phpoption).

The first [CI run](https://github.com/servernetir/server/actions/runs/50090940325) failed both isolated resolutions (exit 2) on fresh Guzzle advisory PKSA-m2sm-vwsc-j9wy, published 17 December. [Upstream](https://github.com/guzzle/guzzle/security/advisories/GHSA-jxpx-53gf-mvvw) identifies 8.8.1 as the corrected 8.x version. The next commit pins Guzzle 8.8.1 and its required PSR-7 3.6.2. No audit bypass.

[Exact-head CI 50091224263](https://github.com/servernetir/server/actions/runs/50091224263), jobs 154437640779 and 154437639814, both succeeded. Exact runtime/dev package scope, unchanged unrelated records, full locked audit (no advisories), no-dev installation, platform requirements, 18 version checks, fixture autoload, two validation cases, leap day, offline PSR-7 request, Dotenv, HTTP, routing and mail composition checks passed in each isolated scope. Pint was absent in both installations. The new artifacts are lockfiles, not deployable vendor bundles.

| Scope | Runtime count | Artifact ID | CI-reported lock SHA256 |
| --- | ---: | ---: | --- |
| Develop | 101 | 17134091608 | `6fe2f671bf39d40e3278dc261aff665417421785234b7758fe8058cfaf9e235a` |
| Production baseline | 92 | 17132279581 | `0ddbcd4cbbc7ea51fb7509605c107a363d9fcd8066787e63229c71f4bcbb09ce` |

Both artifacts observed at exact workflow head; bytes not independently downloaded/rehashed in this run.

Fresh approved read-only observation: live Laravel v13.43.0, 90 runtime packages; installed package/version/reference identity matches live lock. Live lock SHA256 remains `c9b4158a96aa38b89e3fe48434b39e681b92f869bd01b6d7dfa4397e0892899b`. Six Composer/autoload file hashes were read; this was not a locked backup. Owner-delegated inventory still covers only trusted installed profiles.

## Acceptance and rollback

Git: two isolated workflow commits, draft PR901; new lock bytes not promoted to Git. Installation and production acceptance: not performed. No production writes, database test, Google measurement, translation or financial change. No new expenditure. No claim that the whole application has passed or that the live vulnerability is fixed.

Next: independently verify both artifact bytes, promote exact develop lock, run final application CI and obtain independent review; update PR971's exact reconstruction, reconcile application classmap/static preimages, build a reviewed bounded file delta, preserve modes/ownership and locked backup/rollback, and verify runtime fence, scoped activation and HTTP acceptance before claiming installation.

Rollback: leave draft PR901 or revert its two isolated workflow commits. No production rollback applies. Private Brain Work Receipt validated and written after shortening the initial rejected envelope. The claiming lease is released in the same commit as the queue receipt.
