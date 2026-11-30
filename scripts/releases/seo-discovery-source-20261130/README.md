# SEO discovery — exact preflight and release enrollment

Source review PR #525 merged into develop at
`c602d9e3d790d88783820cddf9b10055c22a6599`; its 13 workflows passed.
The owner explicitly approved the eight destinations below on 30 November
2026, including the three precisely named destinations not in the existing
transaction scope. This document is not an enrolled manifest or a production
authorization. The general application/public-file allowlist, previous release
profiles, signature, rollback and locking rules are unchanged at this stage.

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

## Why a read-only receipt comes first

The eight exact live preimages were freshly observed on 30 November. Six
destinations match the Git baseline. The other two contain prior production
reconciliations. The November 28 pilot manifest independently records the
current `SiteController.php` digest; its complete Git file is not a valid
production replacement. The candidate for `config/seo.php` was proven by
literal forward/reverse anchors in memory. The candidate digest for
`SiteController.php` still needs to be established under the same release
locks; it must not be guessed or treated as the Git blob digest.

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

## Next stage, after the verified receipt

Record the exact resulting SHA-256 values in a canonical immutable manifest
and reconciliation metadata committed to develop. Add the independent fixed
owner release profile and a narrowly constrained transaction registration,
with negative tests for other release identifiers and paths and with the
same per-attempt Ed25519 approval, locks, backup and rollback. Do not expand
the generic allowlist, admit wildcards or use this preview as a deploy tool.
The owner host operator then follows the existing assemble/prepare/sign/apply
workflow for that exact release. CI, enrollment, preparation, source
installation, activation and real HTTP acceptance remain separate states.

Production acceptance: verify the canonical host's llms and sitemaps, the
live domain tool metadata/help and domain search link, both robots digests
and the actual public robots response, current published locale paths and
unchanged checkout/mail controls. Neither search visibility nor index
submission is established merely by Git/CI. The redirect change is an
independent follow-up after browser push.
