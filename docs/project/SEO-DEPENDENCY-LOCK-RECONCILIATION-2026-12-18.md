# Independent dependency lock reconciliation — 2026-12-18 UTC

Task SEC-framework-vendor. Base develop `580d5317b067f70f4f080ceba2cc04a0fc9a1365`; lease `e63d432596b7e09fe0c0c32cd6a4393ac48c6b29`. Program lease was acquired by expected-head, non-force update; existing open translation PRs and PR901/971 were left unchanged.

## Independent artifact evidence

Both archives from [PR901 run 50091224263](https://github.com/servernetir/server/actions/runs/50091224263) were downloaded from the exact head `0888bf91d537dbdb2a65093ad536d24b169e0e01`. Local Python independently checked archive bytes, ZIP CRC and the sole composer.lock entry.

| Scope | Artifact | Archive SHA256 | Inner lock SHA256 |
| --- | --- | --- | --- |
| Develop | 17134091608 | `8ddd01636b69e9f6b93ad8e687dbea941dfb6ea1bddd8bc27abe5c2e2c099997` | `6fe2f671bf39d40e3278dc261aff665417421785234b7758fe8058cfaf9e235a` |
| Production baseline | 17132279581 | `f09530ec3b0c834a66ed2aa117bd5547072d5d37e31d5f587a8bcf31ab8ca662` | `0ddbcd4cbbc7ea51fb7509605c107a363d9fcd8066787e63229c71f4bcbb09ce` |

Canonical SHA256 comparison of complete package records with pinned Git baseline locks and current develop confirms unchanged unrelated runtime records, unrelated dev records and lock metadata. Both artifacts contain the same 18 reviewed runtime records. The production artifact remains a distinct 92-package scope, not the 101-package develop lock.

## Candidate development

Current develop already contains nine of the reviewed runtime records and newer dev-only Pint v1.32.3. It still has Guzzle 8.6.4, PSR-7 3.6.1 and seven older Symfony component records. Do not copy the historical develop artifact wholesale or downgrade Pint.

Created [draft PR1156](https://github.com/servernetir/server/pull/1156) at exact head `237dd2db954dbe7e1361556d4697136c744dba9c`, changing only website/composer.lock: Guzzle 8.8.1, PSR-7 3.6.2 and seven Symfony 8.1.15 records copied exactly from independently verified artifact. 101 runtime packages before and after; nine changed runtime records; zero dev changes; no unrelated metadata or membership changes. All 18 reviewed runtime records match the artifact; current Pint v1.32.3 preserved.

Local candidate reconstruction SHA256: `72e4872863da976e573d148e29f291eefa7e0236c9c83746145fc87d2e5a8031`. Git blob read-back: `36fbc64abe4088b1f19f681bdadde0567974c752`, identical to independent local reconstruction. Two detached transcription candidates failed the exact-byte gate and were not referenced by any branch; corrections were made before branch creation. Final record-level scope check passed.

Fresh PR CI observed queued/in progress (security run 50317084627, MCP run 50317084606); no completed new application behavior or current locked audit claimed. The previous PR901 isolated test success applies to its exact historical head, not this new candidate. Independent review remains required.

## Installation and rollback

Production: no write, no new live version or owner-delegated state observation. Fresh infrastructure inventory required interactive user input, so it was not possible to re-read live preimages or write the private Brain receipt through the approved path. No workaround was used. Last recorded live framework was v13.43.0 on 17 December, not a fresh observation. No vendor bundle installed, no activation, no rollback required. Close draft PR1156 or revert only its candidate lock commit if later merged. No new purchase or paid activity initiated; no finance, translation or Google data change.

Next: exact-head full CI and independent review; reconcile PR971 against the verified production artifact, refresh live package/metadata hashes and authorization, prepare a limited reviewed delta with locked backup, rollback and scoped activation. Do not proceed with dependent production publication until accepted.
