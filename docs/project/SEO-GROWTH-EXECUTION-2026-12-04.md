# Growth execution — 4 December 2026

Base: develop `7818b2209e6991a5da79f558601ff04a4dc7fde3`.

## Measurement release

The production analytics service emitted an ecommerce purchase for wallet funding.
Its SHA256 matched the reviewed parent of PR161, while the corrected service in develop
had not changed since that PR. The accepted one-file release installs the existing
wallet_topup separation. It changes no settlement, balance, invoice, tax or delivery code.
The later service payment remains a purchase. No historical metrics are rewritten.

The manifest pins exact before/after bytes and contains no deployment authorization.
The bounded profile, isolated contract checks, backup, shared locks and scoped
activation were verified separately. Current production evidence follows.

## Production acceptance — 4 December, 12:01 UTC

PR793 merged as `f377c2811da6fa4b2af14073e5b0faaaa642503c` after both final-head
workflows passed at `f9eaa3e23d45f1cb83b3791b33fb9dd2dc67f0ed`.
The operator enrollment preserved all 46 prior profiles and the standing policy.
The application release installed exactly one file, with four shared locks, an
exact preimage and a verified private backup. The attempt was
`analytics-wallet-separation-20261204-8cab9715c8e6bbbf137ca29e`.

- Installed source SHA256: `5632c94dc954bb250c7a3a62c60a91acbd2de9f6f207d53785167538a78f98e6`.
- Backup SHA256: `a264f4727e3708d4fed1b5d05b1cad1990d6c2ad632ac7189250af57d30844b3`.
- Both observed application FPM pools accepted unsaved wallet/service payloads.
  Only the analytics source OPcache entry was invalidated; no general cache flush.
- The temporary HTTP-denied activation primary was removed and its public path
  rechecked. Fourteen public GETs passed, covering both health hosts and GPU,
  hourly VPS, Python and n8n in fa/en/tr.
- 197 isolated Python tests, including eight new exact-scope/rollback tests, passed.
  The offline GTM tools passed 22 Node tests. The activation PHP passed lint.

Status: **one analytics source file verified in production**. This acceptance
does not claim a customer payment, Google receipt, complete monetization repair,
deployment of the separate framework vendor update, or a search-ranking change.
Rollback uses the same bounded operator and verified backup; inspect newer edits
before restoring. An operator rollback still requires scoped web activation.

PR790 merged as `cacca912dcfffa2be07cabb3f2f5ad53cbaa54bc` after all 12
applicable workflows passed at `8643c99844ceb2e041d0084b7716515a0f5a747d`.
That commit also upgrades only the Laravel package in the development lockfile
to v13.44.1, resolving the mandatory audit prerequisite without an exception.
Local PHP 8.4.27 passed 15 analytics/framework tests and 99 assertions;
the initial analytics tests also passed independently on SQLite and MariaDB.
This does not assert installation of the upgraded production vendor.

The exact operator enrollment added only analytics-wallet-separation-20261204.
All existing profiles, standing authorization and four shared locks are preserved.
Its FPM activation invalidates only the analytics PHP source and verifies unsaved,
synthetic wallet/service payloads without payment callbacks, session flashes or Google hits.

## Google workspace

The authorized GTM workspace now contains exactly 10 additions (two event tags,
two exact custom-event triggers and six data-layer variables), plus the existing
purchase tag's Data Layer source repair. The import preview reported one modification,
10 additions and zero deletions. The initial partial import failed because its purchase
tag referenced an absent trigger; the complete export-based merge resolved that error.
No live container publication or Google receipt is asserted here. Account exports remain private.

## Remaining acceptance boundaries

- IRR/IRT monetization, net value/tax, partial payments and dated FX need a separate
  analytics design; wallet funding separation alone does not solve revenue reporting.
- Public ru/az product guides and home-only fr/ar routes are distinct from complete
  translated storefronts. Activating incomplete routes is not a repair for a 404.
- Field Core Web Vitals require a later observation window; a lab change cannot
  immediately prove 28-day field improvement.
- Paid advertising, purchases and external outreach have not been performed.

## Continuing measurement and localization

The existing SEO follow-up now runs weekly for 13 occurrences from 8 December,
09:00 Asia/Tehran, retaining the original November-release evaluations. The existing
translation task prioritizes the ten missing commercial URLs and full shared GPU
pages; its acceptance requires real translated pages, not merely enabling routes.
These are confirmed schedule/task updates, not completion of their future runs.

The keyless PageSpeed request returned HTTP429 on 4 December. No repeated quota
requests or paid quota purchase were made; a fresh before/after lab score is unavailable.

## 23 December — exact production-scope CommonMark candidate (offline only)

- Base develop `260221b407c624e937803feea33a1d398ac30a2e`; lease `d8147c1ab0eb2707edd92cb403ce6cf00ea8d205`. Fresh inventory reports owner-delegated reviewed web profiles only. Read-only live check: Laravel 13.48.0, CommonMark 2.10.15; 93 installed runtime records match live lock identities, and 33 development records remain in lock. Live lock SHA256 `6b254e8321955938adf7b4785eb304d641b23bd36ebeced4d56938718fdf42f2`. Both 309-file CommonMark tree digests were compared independently; no production writes.
- The [official advisory](https://github.com/thephpleague/commonmark/security/advisories/GHSA-3jp3-hwvj-8g9p) confirms the affected range and fix in 2.11.1. Independent production-scope workflow in [draft PR971](https://github.com/servernetir/server/pull/971), final SHA `8f2d1d5f1f9011e55bff798194db7a1834927816`. The open develop-only PR1241 was not modified and its failed Security regression remains separate.
- Initial [CI](https://github.com/servernetir/server/actions/runs/51298397462) passed locked audit and isolated fixtures but failed the exact lock gate. Comparison identified only 35 publication timestamps absent in the observed lock (three runtime, 32 dev); reconstruction after reconciliation matched the expected SHA256 exactly: `95fac8bfacb43b4965647a4b4920e513d553272b6ded2661cb247aef644dac51`. Second [CI](https://github.com/servernetir/server/actions/runs/51298881541) passed exact lock, audit and fixtures but failed package-tree hash comparison; path-component ordering and lexical ordering were separately measured on live and both required. [Third CI](https://github.com/servernetir/server/actions/runs/51299114796) passed.
- [Final CI](https://github.com/servernetir/server/actions/runs/51299428269), job 158470390247, **success**: 126 lock identities; fresh complete audit with no advisories; 93 runtime isolated install, platform check and offline autoload, validation, date, request and Markdown fixtures. Exact 309-file preimage matched under both ordering schemes; 310 files after, 13 changed paths. Scoped public package payload, candidate lock and hash manifest tested forward and rollback directly from ZIP in disposable fixture. Artifact 17648786309 independently downloaded, both archive CRCs, lock SHA and each included file hash checked. Artifact SHA256 `dc96d8b96746b7441d642af5981a75fd6dc304064148cc93cac877575fa6aafd`; inner bundle SHA256 `913e586129392160e0aab048f5b976364db983ffc66b21716b02ed6e2cccc37c`.
- Git: draft updated; installation: none; production acceptance: none. This is a **non-deployable fixture bundle**, not authorization to install vendor. Full application compatibility and exact Composer generated metadata, reviewed vendor profile, locked durable backup, runtime drain/activation and HTTP acceptance remain required. No gate exceptions, live Composer update, database tests, financial/translation changes, Google actions or new spend. No production rollback necessary; preserve prior attempts and revert only the scoped workflow commits if required. Brain receipt not written: no specific authorized Brain target surfaced. Lease released with this record.

## 24 December — fresh dependency gate and observed metadata reconciliation

- Current develop base `2e14ac2cce272a79239bbdf2941781c32112fb19`; program lease `3534fc7b7a09e91b192cec5cf43b328678eb2deb`. Open translation and product PRs left unchanged; PR1241 remains a separate develop-lock candidate with failed Security regression (run 51284454729).
- Read-only live check: Laravel 13.48.0, CommonMark 2.10.15, serializable-closure 2.0.13 (installed and locked source identity agree); 93 runtime records; observed lock digest unchanged from 23 December. Twelve generated Composer/autoload files hashed. Classmap partition: 1112 application, 5589 other vendor, 304 CommonMark, zero unrecognized entries. No private map contents exported. Current develop and observed root manifests differ semantically in exactly one requirement: develop adds minishlink/web-push ^11.0. A source-only map rehearsal does not prove full current application compatibility.
- [Draft PR971](https://github.com/servernetir/server/pull/971) updated at `8286238aace035aa46ac82b875e2626b3096e6c0`: adds a pinned current-source checkout, an offline framework Markdown integration check, and isolated Composer metadata/classmap reconciliation with fail-closed checks. The existing resolver, mandatory audit, lock, delta and rollback gates remain unchanged.
- [Fresh CI](https://github.com/servernetir/server/actions/runs/51547397303), job 159310812243: failed in dependency resolution with a new Composer advisory `PKSA-tncg-n8t3-8p29` against laravel/serializable-closure; locked audit, isolated install, package rollback and new integration/metadata checks skipped. No confirmed compatible patched version located in the public sources checked. The previously audited fixture is not a current release candidate.
- Git: draft updated, not merged. Installation: none. Production acceptance: none. Current operator lists no reviewed vendor-specific profile. No deployment, no Composer update on production, no exceptions, no financial/translation changes, no Google actions or new spend. Rollback: no production changes; revert the isolated workflow commit if necessary. Private Brain receipt not written because no specific authorized target appeared in inventory. Lease released with this record.

## 25 December — isolated two-package candidate audit passes

- Fresh develop base `f5e750f9a3b9c2d290139adced1bea42b2dc477b`; lease `6edcd6df2e714a71398e84a3d5ceae28f0ab993c`. Read-only production reconciliation: Laravel 13.48.0, CommonMark 2.10.15, serializable-closure 2.0.13; all 93 installed runtime package identities match lock. Observed lock, manifest and two generated autoload hashes recorded in the backlog. No production writes.
- [Packagist release metadata](https://packagist.org/packages/laravel/serializable-closure) supports testing 2.2.0 (source reference 2bfb44e8af009b553ed2c060c94b0bc3c67b4769); public advisory range not independently retrieved. Fresh resolver and locked audit are mandatory. [Draft PR971](https://github.com/servernetir/server/pull/971), SHA `fbdf9f69c2d12f94cde497d4b902515ed8cea51f`: added exactly one independent workflow, keeping earlier exact-byte and installation gates unchanged; no changes to shared application or translation files.
- [CI run 51747523891](https://github.com/servernetir/server/actions/runs/51747523891), job 159972587202: **success**. Candidate CommonMark 2.11.1 and serializable-closure 2.2.0, 126 pinned identities, mandatory fresh locked audit no advisories, isolated install of 93 runtime packages, platform check, offline autoload/validation/date/request/Markdown fixtures and signed synthetic closure roundtrip passed. Candidate lock SHA256 `8f8e1e9f3db2d81a42989dc1f8b214093c3e87834930d84ff0e6c750d11123ca`; uploaded CI artifact 17832454023 SHA256 `daabbd94b6e6ee85b957ffe13c6543f9a20fd43ea0ec6d376c267602fdea2c86` (CI-reported, not independently rehashed).
- Git: draft updated, not merged. Installation and production acceptance: none. This is a new audit candidate, not an exact live preimage-verified deployable bundle. Exact two-package record and generated metadata reconciliation, full current application compatibility, package delta/rollback, reviewed vendor profile, locked backup, activation and HTTP acceptance still required. No gate exceptions, live Composer update, financial changes or new purchases. No production rollback applies. Private Brain receipt not written: no specific authorized target in inventory. Lease released with this record.

## 26 December — already-installed patch reconciled against independent exact-lock CI

- Fresh develop base `ea524a5dee7656f02a369a3b24427c5a83ca99c8`, lease `fceeef82b0ef2a5b67a0ffc6a77758b7af2bb57d`. Read-only live inspection found Laravel 13.48.0, CommonMark 2.11.1 and Serializable Closure 2.2.0 **already present on disk**. All 93 runtime installed identities agree with lock; runtime and dev identity digests match all 126 candidate identities. Live lock SHA256 `16069775a059fe423c1731b39db352d7a1b98b4666d71e6202a65e8605d94c53`. Independently downloaded December 25 artifact 17832454023; archive SHA256 and CRC and inner lock hash passed. Removing only the same 35 public publication-time fields reproduced the exact observed lock bytes.
- Separate security [PR1256](https://github.com/servernetir/server/pull/1256) is merged (`500a88b5a5f636eb6228860773d8f25214769bdb`); it is source evidence, not a release activation/backup receipt. Current develop still contains 101 runtime records, including Web Push, compared with 93 in production. No reinstallation or live composer update was justified.
- [Draft PR971](https://github.com/servernetir/server/pull/971), SHA `e5edb3e653ff7be064d54e558d0b0760d8c5852d`: new isolated workflow preserves prior gates. [CI 51910171319](https://github.com/servernetir/server/actions/runs/51910171319), job 160493391212: **success**, exact observed lock reconstructed, fresh locked audit no advisories, isolated install/platform check, all 310 CommonMark and 16 Closure file hashes matched the live read-only package-tree digests. Synthetic validation, dates, request, Markdown, signed closure and framework Markdown integration passed. Artifact 17896722905 archive SHA256 `40cb879445e46f8339bc456e744fd020eefc0960cb64ebd1756ef4a1f2f37ecd`; independent download, CRC and both inner lock hashes passed. No live application PHP tests executed.
- Three public GET samples (home, English VPS and GPU) returned 200; this is reachability, not full activation or CWV acceptance. Git: draft updated; installation: already observed, none performed by this run; production acceptance: not claimed. Exact generated Composer metadata, full current application compatibility, release provenance, locked rollback backup and actual FPM activation remain unverified; no reviewed vendor-specific profile listed. No gates weakened, no new spend or financial changes, no production rollback applies to this run. Brain receipt not written because no specific authorized target was found. Lease released with this record.

## 27 December — independent installed-metadata and retained preimage reconciliation

- Fresh develop base `ba072836a122d1461c33523eb9faeed4ebcb0531`, lease `d5799df4d45da329807458cf4a4c4d53a9d4b9c5`. Approved read-only checks: observed lock SHA256 unchanged (`16069775a059fe423c1731b39db352d7a1b98b4666d71e6202a65e8605d94c53`); 93 installed runtime identities equal lock. Laravel 13.48.0, CommonMark 2.11.1, Closure 2.2.0. No new installation.
- Located the existing private December 25 security release record and retained rollback material (directory mode 0700). Both retained old lock copies match the December 24 observed lock digest `6b254e8321955938adf7b4785eb304d641b23bd36ebeced4d56938718fdf42f2`; old installed identities match that lock. The retained old CommonMark 309-file tree matches both previously independently audited path-order and string-order digests. The retained old Closure has 16 files; no prior full tree digest independently confirmed for it. No rollback was executed.
- The retained isolated release lock matches the live lock byte-for-byte; all 12 inspected Composer metadata files match the retained isolated candidate byte-for-byte, including both generated classmaps and both installed records. Recomputed complete CommonMark and Closure path/hash trees in both live and isolated locations; 310 + 16 files match the independent December 26 CI digests exactly, no symlinks. These are fresh file verification checks, not a new independent full application build.
- Retained release source marker resolves to commit `60b7afb4c877a17b776d2b1bebfdee96c56eeb59` and merged marker `ff378f2cc299752fad00fd13201708aa1b85fff9` (PR1255). PR1256 exact head `6cd1b4c0dd32f1bc985b5469f0cc5c3394aba8f9` has 10 completed successful PR workflows including [Security regression](https://github.com/servernetir/server/actions/runs/51749518671) and browser push. PR971 remains an unmerged draft, not an installer. Prior [independent exact-lock CI](https://github.com/servernetir/server/actions/runs/51910171319) corroborates the package bytes; no new application CI was run today.
- Scope: read-only reconciliation; public home and VPS pages were retrieved via web search. FPM process observation is not proof of pool activation (some processes predate the patch), and the retained release scripts/record do not independently establish a reviewed vendor profile, all shared locks, full rollback rehearsal or actual FPM acceptance. Keep the prerequisite open for these residual conditions; do not reinstall verified bytes. No production writes, changes to financial/translation files, Google actions, or new paid activity. No production rollback applies to this run. Brain receipt not written: authorized inventory does not expose a specific Brain target.

## 28 December — independent application rehearsal halted by fresh Carbon gate

- Fresh develop base `8b07bc2560cc233246b1edeb885d7b9695088add`; program lease `2f0e99ce6500fab2ad59bd398e438e64f7a55477`. Open translation and product PRs left unchanged; no shared source changes. Fresh owner-delegated inventory still limits publication to trusted installed profiles.
- Approved read-only inspection: exact live lock SHA256 unchanged (`16069775a059fe423c1731b39db352d7a1b98b4666d71e6202a65e8605d94c53`), 93 runtime source identities match the installed records. CommonMark (310 files) and Closure (16 files) tree digests match the independent December 26 CI with no symlinks. Carbon 3.16.0 is present in both lock and installed records with matching source reference. The current develop manifest and both retained Git release markers require Web Push ^11.0, absent from the observed production manifest/runtime. Fresh process start timestamps alone still do not establish both pools' activation.
- [Draft PR971](https://github.com/servernetir/server/pull/971), SHA `5f2f774befc3dbeb69fd8e8e5827370c63c20865`: added one isolated application compatibility workflow, preserving earlier gates. It checks out fixed Git source, reconstructs the exact observed lock, requires a fresh locked audit, and is designed to reject the mismatched current manifest and exercise actual historical application regression tests with network sockets blocked. No live files or data are used for testing. A pass of the historical tests would not imply current application compatibility.
- [CI run 52225188510](https://github.com/servernetir/server/actions/runs/52225188510), job 161500068965: **failed** at dependency resolution. Composer now blocks the pinned Carbon version under advisories `PKSA-b3p7-s4gx-q5h5` and `PKSA-nd2j-dhbc-377c`. Subsequent audit, install, exact tree and application test steps were skipped; only a failure receipt artifact was retained. No compatible patched Carbon release independently confirmed in this run; do not infer exploitability of the live application from the resolver. The current develop [Security regression run](https://github.com/servernetir/server/actions/runs/52107456482) had four successful jobs, but predates this fresh audit and uses a different lock.
- Git: draft workflow committed, not merged. Installation: none, previously installed bytes freshly observed. Production acceptance: not established. No production writes, rollback, migrations, Google activity, translation/financial changes or new purchases. Do not reinstall already verified bytes or restore vulnerable preimages; reconcile a new narrowly scoped audit candidate when a compatible fixed Carbon release is confirmed. Brain receipt not written because no specific authorized target was found. Lease released with the associated queue receipt.

## 28 December 2026 — G18 hosting plan selection and quotes

The baseline was `a24d73f5d25fdde5890edad658a5cdcb391c6176`. [Source PR 1333](https://github.com/servernetir/server/pull/1333) was merged into develop at `b55fd2d2d5194bf99d473ea780738e8bf879fcff`. The changed paths are listed in the PR. The release covers the summary controller, the quote helper, four templates and seven language files. Workflow and test files stay outside the application capsule.

On the existing site, visitors could lose both their selected billing term and product upon requesting a quote. Four languages also switched to English for the summary. The tested change keeps the selected offer, term and visitor language in the editable inquiry. The Python page and its description use eligible monthly plan pricing. The Django and Flask badge identifies WSGI. The existing comparison explains the ASGI bridge and links workloads needing persistent workers to hourly VPS. The quote action is separate from checkout measurement. Existing sales restrictions, direct Persian checkout and payment calculations are unchanged.

- Source verification at `52d7fbadbb799b6c4bf08654f69fa5853a04f0ca` passed all 15 workflows, including [15 hosting tests with 652 assertions](https://github.com/servernetir/server/actions/runs/52266331621).
- [Draft release PR 1334](https://github.com/servernetir/server/pull/1334) at `2ee9c4d21c8daaddd8f67eca58e2a6f261d0a616` passed all three workflows, including [542 offline operator tests](https://github.com/servernetir/server/actions/runs/52267868067). An isolated candidate check verified 13 files including three reversible overlays for existing runtime differences. All four templates compiled and parsed with PHP 8.4. A separate JavaScript simulation passed 28 language and term interactions. No order or contact submission was made.
- Existing production observation only. The seven python hosting URLs had reciprocal language links, correct canonical tags and one sitemap entry each. All 21 links from the runtime comparison to hourly VPS, GPU and domains reached the expected language and canonical. Existing public crawler rules permit product discovery. These observations predate any new installation.
- Installation and production acceptance are pending. The standing policy covers installed profiles. This package still needs specific approval for enrollment and publication. No policy changes, application installation or activation occurred. No live rollback is needed. Use the reviewed attempt-specific backup and before-state activation if a later deployment fails acceptance.
- Use the existing daily monitoring for outstanding language variants. After deployment, check actual product and quote pages again, then compare equal complete periods after recrawl. Distinguish impressions, clicks, requests actually submitted and confirmed paid services. A clicked quote is not a sale. No private analytics are stored here.

## 29 December 2026 — G18 verified on the storefront

[Release PR 1334](https://github.com/servernetir/server/pull/1334) reconciles the approved hosting scope with develop `db341e2d98fdcb11f4ac8ae93dea04276289f74f`. It preserves the trading template, current sales restrictions and all 247 existing profiles. The reviewed head `f41ba21f83aefb0535a0d133900274f99ab99a12` passed all three workflows including [560 offline operator tests](https://github.com/servernetir/server/actions/runs/52487027047). The merge is `46309295a26d8a7ceac813052ee38c7c1b624ed4`. The fixed manifest is `f5852f42a17cb3671141c07df2a4a05c541df55c`. The 13 application paths are listed in the [release manifest](../../scripts/releases/hosting-quotes-20261228/manifest.json).

The installed operator prepared and installed the bounded release. Activation succeeded on both pools with four compiled views. All 13 live digests and all five replacement backups matched. The eight additions have absent preimages. Temporary test copies were removed after acceptance. Keep the private attempt and backups. To reverse, use that attempt with the installed operator and guarded before-state activation, then repeat HTTP verification.

Production checks covered 42 hosting pages and 196 plan links. All seven Python pages exposed their own canonical, reciprocal language links and a monthly price matching the first card. All 24 international Python plan and term combinations retained the requested language, SKU and period in editable, noindex drafts. The four Persian checkout links preserved the original payment handoff. Unavailable SKUs and invalid terms produced no draft. The existing trading page retained its plan cards. A browser check at desktop and mobile width confirmed the monthly selection and prefilled English inquiry. No message, order or payment was submitted.

The product sitemap contained each language once and no prefilled drafts. A slow response was observed and is tracked independently in [PR 1352](https://github.com/servernetir/server/pull/1352). Keep using scheduled inspection to distinguish pre-existing index coverage from recrawl and compare complete periods for clicks, submitted inquiries and paid orders. Private account data is excluded. The private knowledge target was unavailable.

## 29 December 2026 — G18 hosting checkout in seven languages

[PR 1358](https://github.com/servernetir/server/pull/1358) moved eligible hosting orders from inquiries to the signed checkout and the existing paid provisioning queue. The coordination base was `1952a4c46a47c31ba642758194fdf8ed87c5771a`. The code base was `a9c742e10be62697de43ffc569dece97ceb86ab7`, the reviewed head was `9783aa9348bd55fde4ce219ffff160409475cc45` and the source merge was `d84b55669f1b74883c2e5c039cdac3e3ce6f621f`. [All changed files](https://github.com/servernetir/server/pull/1358/files) include the hosting and order views, three new partials, seven language files, product eligibility, checkout and handoff helpers, order controllers, test fixtures, browser tests and the offline workflow. The existing country, authentication, pricing, payment and settlement controls remain authoritative. Historical contact URLs remain supported.

All 16 source workflows passed. [The hosting suite](https://github.com/servernetir/server/actions/runs/52493824499) passed 37 tests and 1,012 assertions. Seven isolated checkout cases kept the selected term in the console, waited for settlement, ran the scheduled provisioner against a simulated WHM and created one account even on replay. Chromium exercised the product and summary screens in seven languages at 320, 390, 1024, 1280 and 1920 pixels. Tests also covered unavailable capacity and the absence of a WHM fallback for backup or DirectAdmin. No customer order, charge, server creation or message was made.

[Draft release 1360](https://github.com/servernetir/server/pull/1360) pins [the 18 application paths](https://github.com/servernetir/server/blob/9bce0e89e042022c1d9b78a0b891c0747988ebe0/scripts/releases/hosting-store-20261229/manifest.json) in `9bce0e89e042022c1d9b78a0b891c0747988ebe0` and the operator review in `122e55211851f3b95f7243814a05d8a23b31d748`. All three release workflows passed including [570 offline operator tests](https://github.com/servernetir/server/actions/runs/52494767280). Candidate hashes matched, five overlays reversed cleanly and five views compiled privately. The installed-catalogue simulation retained all 251 existing profiles.

Read-only private rendering against the current catalogue showed 36 internationally available plans across eight hosting families. Nine further offers require eligible Iran placement. Four DirectAdmin reseller plans lack a compatible automatic pool. The separate download family has no active plans. The 63 tested landing pages across nine families had their own canonicals, seven language alternates and no noindex directive. All 252 eligible plan links and 56 sample order views matched the selection and language. These findings describe staged rendering, not public HTTP acceptance or new search traffic.

**Source merged. Production installation and acceptance pending.** The standing authority covers trusted installed profiles. Wait for authorization to enroll this new profile, then verify operator and application preimages again, back up, install under the shared lock, activate and check live pages and checkout URLs without submitting an order. The isolated test files were removed. No live rollback is needed for this run. For a later installation retain its attempt, roll back only that attempt, activate the before phase and repeat HTTP checks if needed. The private Brain target was unavailable. Measure paid orders and search clicks separately after release.

## Hosting store and guest login in production · 29 December 2026

**Installed and verified on public HTTP.** This supersedes the pending installation above. G18 run `growth-20261229-1054-hosting-publication` started from `87f4734cdde9d43d7f106f158b1a797fb5d06744`. The owner approved release of the seven-language hosting purchase path with rollback protection. [Release 1360](https://github.com/servernetir/server/pull/1360) used the refreshed [manifest](https://github.com/servernetir/server/blob/577b8e978ee365bc1ef9ded91dba23527399c86d/scripts/releases/hosting-store-20261229/manifest.json) and head `c417e9dc5d28f7a11de30d608ad7c2ca488b8892`, merged as `ffa920d558126c29dcb1e2bf759c848d920829b4`. The five overlays preserve the concurrent dedicated auction work. The three release workflows passed, including [582 operator tests](https://github.com/servernetir/server/actions/runs/52505655003). The installed operator kept all 254 previous profiles and its owner policy. The 18 verified application files comprise seven backed-up paths and eleven additions. Both FPM pools activated and five Blade views compiled without a general cache purge or restart.

Live checks covered 63 localized landing pages, 252 eligible plan links, all 252 corresponding order summaries and 1,008 billing links across four terms. The 21 public dedicated, Germany and budget checks passed. Five Python cards aligned at desktop width. The 390px mobile row advanced without page overflow and the billing switch retained the selected term. The catalogue had 36 internationally orderable plans, nine additional Iran-only plans subject to eligibility and four DirectAdmin reseller plans with no compatible automatic pool. The separate download family had no active plans. Keep unsupported offers closed. The provisioner was scheduled each minute.

The signed handoff passed for all seven languages. Following it as a new guest exposed a Persian login on the six other languages. [Follow-up 1366](https://github.com/servernetir/server/pull/1366) pins [one middleware file](https://github.com/servernetir/server/blob/57086a19482aa4f61e4a4c924c39b1cfc62c2b44/scripts/releases/hosting-login-20261229/manifest.json) on the installed dedicated login revision. It uses the existing local login redirect allowlist and leaves the guard, saved order, billing and eligibility checks in place. The reviewed head was `83845de4910fe0cf4372473b643a9ffb24f82e52`, merged as `5477148554989d5b5a92e6ac51ec0005aa87860d`. All 17 workflows passed, including [590 operator tests](https://github.com/servernetir/server/actions/runs/52508954511) and [37 hosting tests with 1,068 assertions](https://github.com/servernetir/server/actions/runs/52508954741). Offline Chromium checked two screens in seven languages at five widths. Each guest checkout fixture resumed its saved order, provisioned only after a simulated settlement and created one simulated WHM account on repeated confirmation. The installed operator retained 256 existing profiles. The middleware preimage was backed up, both pools activated and all seven public annual Python handoffs reached the correct localized login page. A further 56 anonymous GET checks across eight families and seven locales verified local login destinations and noindex headers. Each of the seven public Python pages also returned HTTP 200, the correct HTML language, its own canonical, seven localized alternates plus x-default and five distinct plan links.

Both sitemap checks covered all 63 pages once and excluded checkout pages. Search Console reported seven existing indexed Python URLs. The inspected English crawl predated this release. Measure clicks after recrawl and confirmed paid delivery separately. No production purchase, charge, customer message or account creation was performed for verification. The live checks ended at login. No search uplift or paid conversion has been attributed to this release.

Keep both private attempts, application backups and operator preimages. For a required rollback recheck hashes, roll back the exact hosting-login attempt with the installed operator and activate its before phase. If necessary repeat for hosting-store, then repeat HTTP checks. Private staging was removed after verification. The approved private Brain destination was unavailable, so no Brain receipt was written.
