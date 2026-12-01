# Hourly GPU retention and storage disclosure — production acceptance, 2 December 2026

The owner instructed publication of the approved hourly GPU retention and clear storage disclosure. All changes below were installed through the existing active owner-delegated release operator. No manual signature, change to approval policy, new scheduler, schema migration, bulk source deployment, customer impersonation, or production test purchase/power/delete was performed.

## Source and release identity

- [PR #548](https://github.com/servernetir/server/pull/548), idle retention and countdown: source `29e2b59ba3ee3a3101d5abe448a55e07260d7271`; 16 exact-head workflows passed.
- [PR #551](https://github.com/servernetir/server/pull/551) and [PR #554](https://github.com/servernetir/server/pull/554), storage FAQ and independent first registration; nine source workflows and the offline operator workflow passed.
- [PR #591](https://github.com/servernetir/server/pull/591), exact follow-up/idle manifests; [PR #593](https://github.com/servernetir/server/pull/593), fixed registration and offline CI; merge `a09b121abe95372e5e609ffed17d29bb3cbf7afa`.
- [PR #596](https://github.com/servernetir/server/pull/596), final seven-language wording and existing public pilot view: 11 exact-head workflows passed, including mobile/desktop browser and incident regressions; independent concurrent dedicated-GPU markup was preserved in the merge `8a84ed2d6de9add387aac6444db6aaf3beca61fb`.
- [PR #600](https://github.com/servernetir/server/pull/600), fixed final enrollment; offline CI passed; merge `815ca02bb8c3f04f051dea1a02047593477b1371`.

The exact private source transaction receipts are:

| Release | Applied attempt | Destinations |
| --- | --- | ---: |
| Public FAQ (fa/en/tr) | `gpu-storage-faq-source-20261130-579a70fcf22af7db1a532c9d` | 3 |
| Four more dictionaries | `gpu-storage-faq-more-locales-20261202-3fec8dbe911ae2562bc44024` | 4 |
| Idle runtime (initially both flags false) | `gpu-idle-retention-source-20261202-f6352898585b837427cb5a1a` | 19 |
| Final profile-only wording and public pilot GPU FAQ | `gpu-disclosure-final-source-20261202-bc9d2b574b16b543ed023cf7` | 8 |

Six reversible runtime overlays applied only the reviewed feature's code delta to live preimages; a missing dedicated Robot branch was not introduced. The final pilot overlay preserved the live catalog CTA. The existing operator's entire 26-file trusted directory was checked against the pinned Git commit and installed under the shared locks, retaining the previous directory privately; 15 profiles validated. The standing authorization remained unchanged.

## Production acceptance

- Final 27 distinct runtime destinations all matched the expected SHA-256 digests (the final wording replaces seven earlier idle dictionaries).
- Main site and console `/up`: HTTP 200.
- Normal public URLs [FA](https://servernet.cloud/gpu), [EN](https://servernet.cloud/en/gpu), [TR](https://servernet.cloud/tr/gpu), [AZ](https://servernet.cloud/az/gpu) and [RU](https://servernet.cloud/ru/gpu): actual HTTP 200 and newly active localized 168-hour profile-only policy found. Each shows the explicit local-file-loss FAQ. Existing AZ/RU pilot routes retain the catalog handoff and include a direct FAQ link. Arabic and French dictionaries are installed without any locale activation.
- Runtime dependencies, proof and release guard present; configuration cache absent. Enabled preview with enforcement off under shared locks, modifying only the two approved flags and keeping a private backup. The natural meter cycle at 21:30:35 UTC on 1 December proved five stopped runs, showing five independent preview deadlines, no closure claim, no errors and no pending work.
- Checked all five confirmed stopped provider receipts with read-only requests; no expired candidate, all five notice addresses present, scheduler healthy. Enabled enforcement in a separate guarded configuration change (only the enforcement flag; private backup retained).
- Natural cycle finished 21:45:33 UTC (2 December, 01:15:33 Tehran) with errors 0 and pending 0. Read-only presentation at 21:45:52 UTC: five out of five currently off hourly GPU services in countdown, five accepted notification records, zero closure claims. No GPU execution/hold debit for those five since the 21:30 preview cycle. Transport acceptance is not proof the customer read the email.
- Earliest current deadline 4 December 01:09 UTC; every current deadline is later than acceptance. No resource was deleted in this publication. Future deletion is conditional on the same verified stopped run, notification lead time and final provider identity/absence checks. Historical owner-approved cleanup was separate.

Final state: **installed, activated, public HTTP and natural worker behavior verified**. No ordinary VPS, internal infrastructure, dedicated fixed-term contract, independent storage, history, or financial balance was altered by this release. Future first expiry remains to be observed; no destructive test was performed.

## Rollback

Disable only enforcement first by the authorized configuration path with the shared locks, preserving enabled preview and existing retention guards. Reconcile any already claimed release rows before considering source rollback. Each source transaction retains its own exact preimages and journal; observe newer modifications and roll back only the applicable guarded scope. Never restore an entire older application or environment snapshot, or assume a source rollback restores removed provider files.
