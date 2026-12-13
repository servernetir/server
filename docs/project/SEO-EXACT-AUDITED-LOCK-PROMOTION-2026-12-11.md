# Exact audited dependency lock promotion — 2026-12-11 UTC

Task SEC-framework-vendor. Base develop f069c13cd5defff6ed816e1b869f2ee303ec643f. Lease 5f0be7992158d23588e5c874eda99bb0a3d0665f. Expired offline-only predecessor was reconciled with all original lease fields retained in the archive; no active translation or other PR changed.

The exact [PR901](https://github.com/servernetir/server/pull/901) predecessor df298c3fc35317d594cb17a59a37ff42a1bf9a09 had seven successful and two failing mandatory PR workflows. The security boundaries and administrator MCP jobs stopped at the locked Composer audit for three CommonMark advisories. This was the old lock, not the successful isolated two-scope rehearsal.

Downloaded both archives from the successful [rehearsal run](https://github.com/servernetir/server/actions/runs/48663453970) into an isolated local container. Python zipfile.testzip passed both; both archives contain exactly composer.lock. Independently computed SHA256 for the two archives and both lock contents, all four equal to GitHub CI/artifact metadata:

| Scope | Archive SHA256 | Inner lock SHA256 | Packages |
|---|---|---|---:|
| Develop | d54e92d6fdccd595b766b4c9b0ae41a27c26a11202b2bde5a802906e1dbc1355 | 325007a449eabceaf6c5c45340f456aa26ff045958c7153b46f46a1265cada1f | 101 |
| Production baseline | ad76d63ffeb775c3e64c64a4a03ab379cd3dc47544df89ab4c4a879181444e4c | 654f7de8b1fef87d2c492da31f83e530e8d37453b18e1a2d0c0afbdee166161d | 92 |

The verified develop artifact's Git blob SHA computed locally is eb3eb5a741caa92c24fd0e0043a59e56cd368b08. Reconstructed only the three remaining package records on the existing PR lock (MCP, CommonMark, YAML); mismatched intermediate blobs were rejected without updating a branch. Compared package contents and retained the exact verified bytes. The tree-SHA connector response was unavailable, so the standard contents API with the observed prior file blob SHA was used without force. Commit [0d777e5180d6f478841c0b306f9f5bb11d236e6e](https://github.com/servernetir/server/commit/0d777e5180d6f478841c0b306f9f5bb11d236e6e) updates only website/composer.lock. The returned and subsequently fetched file blob SHA equals the artifact's independently calculated Git SHA. PR remains draft. No other dependency, application, translation, policy or production edit. Local verification was isolated archive/JSON/hash checking, not a local full application checkout or fresh Composer audit; previous isolated CI performed the actual Composer install, audit and synthetic smoke checks. Exact new head application CI snapshot:

- [Arvan traffic financial regressions](https://github.com/servernetir/server/actions/runs/48738394857): in_progress, not yet concluded
- [Offline targeted Arvan finance inspection](https://github.com/servernetir/server/actions/runs/48738394820): completed, success
- [Route source integrity](https://github.com/servernetir/server/actions/runs/48738394811): completed, success
- [Browser push notification checks](https://github.com/servernetir/server/actions/runs/48738394986): completed, success
- [Administrator MCP security contract](https://github.com/servernetir/server/actions/runs/48738394837): completed, success
- [Security regression](https://github.com/servernetir/server/actions/runs/48738394861): completed, success
- [Email preference consent checks](https://github.com/servernetir/server/actions/runs/48738394821): completed, success
- [Cloud account quota regressions](https://github.com/servernetir/server/actions/runs/48738394808): completed, success
- [Incident reliability regressions](https://github.com/servernetir/server/actions/runs/48738394817): completed, success

Fresh authorized read-only live check returned 90 installed packages, Laravel v13.43.0, MCP v1.2.1, Guzzle 8.5.4, CommonMark 2.10.7, Carbon 3.13.1. Six file hashes read; production lock SHA256 c9b4158a96aa38b89e3fe48434b39e681b92f869bd01b6d7dfa4397e0892899b remains unchanged. This is not a locked backup. Inventory confirmed trusted installed owner-delegated profiles only. No installation, prepare/apply, migration, production acceptance or fresh expenditure. Brain Work Receipt dry-run validated and actual launcher returned brain_knowledge=written. 

Next: verify all mandatory exact-head CI and independent review, resolve superseded PRs safely, reconcile live Composer metadata and exact bounded production artifact from the verified 92-package lock; approved transaction/profile, shared locks, durable backup/rollback, runtime fence/drain and activation plus HTTP acceptance still required. Rollback: revert this single PR commit if necessary or retain draft; no production rollback applies. No Google receipt or growth outcome claimed.
