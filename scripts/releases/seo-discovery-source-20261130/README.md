# SEO discovery — exact preflight and release enrollment

Source review PR #525 merged into develop at
`c602d9e3d790d88783820cddf9b10055c22a6599`; its 13 workflows passed.
The owner explicitly approved the eight destinations below on 30 November
2026, including the three precisely named destinations not in the existing
transaction scope. This document is not an enrolled manifest or a production
authorization. The general application/public-file allowlist, previous release
profiles, signature, rollback and locking rules remain unchanged. The new
trusted profile admits only this complete eight-row sequence, with exact
before/after pins for all destinations and no generic new file rule.

| Order | Exact destination below the site account | Operation |
|---:|---|---|
| 1 | `servernet_app/resources/content/tools-seo.php` | replace |
| 2 | `servernet_app/app/Http/Controllers/ToolController.php` | replace |
| 3 | `servernet_app/resources/views/pages/tool.blade.php` | replace |
| 4 | `servernet_app/resources/views/pages/domain-search.blade.php` | replace |
| 5 | `servernet_app/app/Http/Controllers/SiteController.php` | exact reversible overlay |
| 6 | `servernet_app/config/seo.php` | exact reversible overlay |
| 7 | `servernet_app/public/robots.txt` | replace |
| 8 | `public_html/robots.txt` | replace |

Both robots copies are independent files and must have the same final bytes.
The content dictionary installs before the controller and view that consume
it. Their old/new versions are sequentially compatible (the old controller
ignores the additional metadata, and the new view has the existing fallback).
Do not change any authorization, training-crawler decision, language
activation, mail transport, runtime settings, vendor, database or network.
The shared `ConsoleHost.php` middleware remains outside this release until
the separate browser push source-B deployment is accepted. Do not invalidate
its already pinned precondition or use the current Git file to overwrite it.

## Preflight history and reconciled production observation

The eight exact live preimages were freshly observed on 30 November. Six
destinations match the Git baseline. The other two contain prior production
reconciliations. The November 28 pilot manifest independently records the
current `SiteController.php` digest; its complete Git file is not a valid
production replacement. The candidate for `config/seo.php` was proven by
literal forward/reverse anchors in memory. The candidate digest for
`SiteController.php` was established by the subsequent reconciliation below;
it is not the Git blob digest. The original historical preview remains
unchanged so its exact stopped outcome is reproducible.

The data-only `seo-discovery-preview.json` and scope constants pin the exact
source commit, baseline commit, the eight preimages, the six known replacement
digests, the known config result and six literal reviewed edits (five in
SiteController, one in SEO config). CI proves these edits reproduce the merged
Git patch and reverse exactly, and checks both known compatible
InternationalMarket versions. The preflight only reads the eight target files
and one fixed dependency, acquires the existing shared locks, computes
overlays in memory and returns hashes. No production code, source snapshots,
credentials, configuration values or file contents are exported.

The responsible host operator should obtain the reviewed preview from the
approved Git checkout and install its four reviewed input files
(`transaction.py`, `seo_discovery_scope.py`, `seo_discovery_preview.py`,
`seo-discovery-preview.json`) in a new private directory outside the
application and the document root. Do not download and directly execute a
helper from a URL, or use SSH/MCP/HTTP/cron/GitHub to circumvent the local
operator policy. Run it locally as the site account:

```sh
/usr/bin/python3 -B /absolute/private/reviewed-preview/seo_discovery_preview.py
```

There are no arguments, writes to runtime source, executable payloads,
signatures or installation actions. Return the bounded JSON receipt only.
Any drift, unavailable file, incorrect account, incompatible dependency,
unavailable lock, duplicate anchor or reverse-proof mismatch stops the
preview. A failure is not permission to overwrite source or rebaseline.

The owner ran that preview on 30 November and it correctly stopped at
`preview_overlay_anchor_mismatch` with zero runtime writes. Subsequent
bounded read-only observations identified the fifth SiteController anchor:
the neighboring sitemap method's live implementation differs from the Git
baseline. The first four SiteController anchors and the SEO-config anchor
each matched exactly once. An attempt to retain the neighboring method
signature also did not match. The final anchor instead uses the exact
response and closing lines of the existing llms() method and appends
precisely the already reviewed helper. It neither refers to nor edits the
sitemap method. Tests prove the old and new anchor sets produce the same
reviewed Git source transformation and preserve independently changed sitemap
bytes.

On the actual production preimage, all five reconciled SiteController
anchors and one SEO-config anchor were unique, the candidate was reversible
byte for byte, and a fresh hash read confirmed all eight original
destinations remained unchanged. Observed candidate SHA-256:

| Overlay | Live before | Reconciled after |
|---|---|---|
| SiteController | `94cb836283c5aaf1c430d4e8eecbad039d264b660c8b249ff51b5bca8e4f5b2f` | `920ab08946e0e24a887bf0eedf35849edc42c08446f01352ae3da9fd35d147f0` |
| seo configuration | `26680053f477f8de23f61be6e780b4a15911deeb28424583b6129a516dc7aa23` | `9a2abab38b66001fee32ecc833d52df77d747efb99dae595a432558b8714bc49` |

The later bounded observations were read-only and did not hold the
transaction's full locks. They establish candidate digests, not executable
authorization or a locked preflight. Actual prepare must reacquire every
shared lock, recheck the exact preimages, recreate both candidates, prove
reverse anchors, and lint on the current production PHP/Blade stack.

## Enrolled source packet

The immutable [manifest](manifest.json) and
[reconciliation metadata](reconciliation-overlays.json) have their original
Git commit pinned in `seo-discovery-source-profile.json` and
`seo_discovery_release_scope.py`. The profile and transaction both require
the full ordered eight-row list including the exact source, destination,
operation and live before/after hashes. Only this independently signed
release admits the three named extra destinations. The source snapshot,
manifest identity, candidate bytes, signature, action, attempt, expiry,
ownership and locks are still mandatory. Previous releases' generic
transaction rules and profiles are not expanded.

The existing public-market implementation was observed at its reviewed
shared-site hash. Prepare and apply independently require one of the two
known compatible `InternationalMarket.php` digests. No dependency code or
language activation is part of this release. The signed rollout contract
explicitly preserves the live sitemap and language gates and defers mail.

The responsible host operator receives the exact reviewed operator snapshot
and eight-source data-only capsule. The snapshot must include both
`seo_discovery_scope.py` and `seo_discovery_release_scope.py` alongside
`transaction.py`, `bundle.py`, `release_operator.py`,
`lint-blade.php` and the approved profile files. Do not substitute a
mutable branch, download-and-execute helper, or call the operator through
SSH/MCP/HTTP/cron/CI. In a trusted development checkout, assemble with
the existing command and `--release seo-discovery-source-20261130`.
In a newly provisioned private host directory use the unchanged local
owner workflow: `prepare`, inspect its exact plan and time window, sign
that attempt with the owner's private key kept on the owner's device, then
local `apply`. Rollback remains independently signed and preserves newer
production edits. CI, enrollment, preparation, source installation,
activation and real HTTP acceptance remain separate states.

Production acceptance: verify the canonical host's llms and sitemaps, the
live domain tool metadata/help and domain search link, both robots digests
and the actual public robots response, current published locale paths and
unchanged checkout/mail controls. Neither search visibility nor index
submission is established merely by Git/CI. The redirect change is an
independent follow-up after browser push.
