# Fresh vendor preimage and audit gate — 2026-12-16 UTC

Task SEC-framework-vendor. Base develop `39c581e8ee30bb1829b024e2553627de538b5dbc`; lease `0425c6110c73e3185fc375cf215cc370602c36eb`. Reconciled the expired read-only reservation from 15 December, preserving its original fields. Open translation, application, and billing work was left unchanged.

## Executed change

[PR971](https://github.com/servernetir/server/pull/971), draft, exact head [ba8f1ab7c9b4d9e05d4b531a95209f6272152cd0](https://github.com/servernetir/server/commit/ba8f1ab7c9b4d9e05d4b531a95209f6272152cd0). One isolated workflow file changed. Added bounded probes of three pinned whole Git application snapshots (29 November baseline, previous application source, current develop source). A candidate can be selected only if it reproduces all 12 observed file hashes, full application and vendor mapping digests and 11 aggregate application mapping groups. The original exact preimage, lock, audit, package scope and rollback gates remain mandatory. No mixing of source trees or copying production classmaps.

## Evidence

- Prior exact-head [CI 49603488594](https://github.com/servernetir/server/actions/runs/49603488594): isolated locked audit, builds and byte rollback passed; real application metadata reconciliation failed, with 10 of 12 observed hashes matching and classmap/static mismatch. This did not establish the live preimage.
- Fresh approved read-only observation: 90 runtime packages; framework v13.43.0; runtime package name/version/reference identity matches installed lock. All 12 observed autoload/Composer metadata files and all eight package-group observations remain unchanged, including the two absent package directories. The autoload map contains 1,001 application classes and 5,834 vendor classes; every mapped application file exists. Existing regular-file modes vary between private nonexecutable and executable modes, with a single current file owner within each populated observed group. Preserve these in an eventual reviewed transaction. This is not a shared-lock snapshot or backup.
- New exact-head [CI 49848441567](https://github.com/servernetir/server/actions/runs/49848441567), job 153600758948: exact candidate lock reconstruction passed. The mandatory full locked Composer audit failed with 32 advisories in eight packages: symfony/error-handler, symfony/http-foundation, symfony/http-kernel, symfony/mailer, symfony/mime, symfony/psr-http-message-bridge, symfony/routing, vlucas/phpdotenv. The new source probes, isolated vendor delta and rollback steps did not run. No new tests are claimed as passed beyond lock reconstruction. Prior successful audit is not current acceptance.

Upstream [Symfony 8.1.15 release notes](https://symfony.com/blog/symfony-8-1-15-released), published 16 December, describe relevant fixes; candidate versions and references, including phpdotenv, still require exact independent dependency resolution and current locked audit. The direct upstream phpdotenv release page was unavailable during verification. Do not ignore or suppress any advisory. PR901 exact-head final application CI and independent approval not observed.

## Status and next action

Git: isolated draft workflow commit only. Installation and production acceptance: not performed. No package uploaded, no profile enrolled, no production Composer/PHP test, no runtime activation, no database, translation, policy or financial change. No Google receipt or growth claim. Owner-delegated release inventory is active only for trusted installed profiles, not authorization of this unreviewed candidate.

Rollback: leave draft PR971 or revert the isolated workflow commit. No production rollback applies. First construct and audit new bounded candidate locks for the eight newly flagged packages in both scopes. Then rerun whole-source exact preimage probes, prove mode and ownership preservation, and require independent review, fixed artifact, approved profile, locked backup, runtime drain, scoped activation and HTTP acceptance before production installation. Brain Work Receipt validated and written using the installed private launcher. No new expenditure or paid activity initiated.
