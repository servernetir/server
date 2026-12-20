# Production dependency delta rehearsal — 20 December 2026 UTC

Task SEC-framework-vendor. Base develop `bb5c7ecabd6489f3ffb193159a5fc0637571705e`. Lease commit `8928c1f5d06a5a41d074faf3a77e0e135cfaaa82`.

## Git and observed production
PR1156 is merged as `5118f7e5ed3690030468a995b156b7846bf1a7c3`; all ten observed exact-head PR workflows passed. No independent review record was returned. Fresh production read-only inventory confirms PHP 8.4.29, Laravel 13.43.0 and 90 runtime records. The live lock SHA256 remains `c9b4158a96aa38b89e3fe48434b39e681b92f869bd01b6d7dfa4397e0892899b`. All 18 package group observations and the generated metadata hashes were refreshed; this is not a locked backup.

The official 9 December advisory [GHSA-4829-mfp9-g3rr](https://github.com/laravel/framework/security/advisories/GHSA-4829-mfp9-g3rr) identifies 13.46.0 as the patched 13.x version. Do not install the older 13.44.1 candidate.

## Independent candidate and CI
Reconstructed the 92-package production lock from the pinned 90-package baseline, exact 18 merged runtime records and previously reviewed dev-only Pint record. Independent SHA256 matched the 17 December audited production artifact exactly: `0ddbcd4cbbc7ea51fb7509605c107a363d9fcd8066787e63229c71f4bcbb09ce`. The develop lock remains a separate 101-package scope; no production manifest change or Composer resolution.

Updated only the workflow on [draft PR971](https://github.com/servernetir/server/pull/971), exact head `970ef6dad68ddf1234668ce03ce0667a31a17088`. [CI run 50625428282](https://github.com/servernetir/server/actions/runs/50625428282) successfully reconstructed the byte-identical lock, passed mandatory fresh locked audit (no advisories), no-dev installation, platform requirements, 18 package version checks, synthetic autoload, validation, leap day, offline HTTP, Dotenv, routing and mail composition. All 18 package group preimages matched the live read-only observations. Isolated delta comprises 1,230 changed paths including 48 additions and zero removals; four rollback checks and five YAML proxy scope checks passed. Only test receipts retained; no deployable artifact claimed.

Final job conclusion: failure at the exact live application metadata gate. Four immutable source snapshots (including current develop) matched 10/12 metadata hashes but none reproduced the live classmap/static files. The six-file Composer metadata scope and application mapping preservation passed only in the isolated fixture. Do not relax the gate or replace the live classmap with current develop's mapping.

## Boundaries and next step
No production mutation, vendor installation, activation, rollback, migration, finance, translation or Google data change. Current approved operator inventory does not expose a reviewed vendor profile; no durable locked backup or runtime drain/HTTP acceptance performed. Keep PR971 draft; reconcile the exact live application autoload source provenance before any package enrollment and installation. Private Brain receipt not written because fresh inventory did not identify a specific approved Brain target. No paid activity initiated.
