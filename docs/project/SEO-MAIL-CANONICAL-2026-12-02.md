# Public mail-host canonical reconciliation — 2 December 2026

Google's canonical validation started 24 November and failed 28 November. The current
report lists 495 affected URLs (last index update 27 November), including
`https://mail.servernet.cloud/webdesign`. Live HEAD checks on 1 December UTC still
returned 200 for `/webdesign`, `/status`, `/transactional-email`, `/developers`,
`/sitemap.xml`, and `/llms.txt` on that host. Those are duplicate public sources.

## Exact change

Install only `servernet_app/app/Http/Middleware/ConsoleHost.php`, taking the already
merged source from `a09b121abe95372e5e609ffed17d29bb3cbf7afa`. No new page, translation,
pricing, migration, feature flag, tracker, or account connection is installed.

- Before: `5b8033fadeaf4c43ab7d819c508620faa8b5fd90db017a12c52825dccb938091`
- After: `eb5addc58db0f92a2a73565e1a121a557993e477bc7436ccf365a6362a6c934e`
- Manifest commit: `1947710c947ff2402e3cacbb3c6fe3a6a6308b9d`
- Fixed release: `seo-mail-canonical-20261202`

GET/HEAD for the five exact public paths and eleven discovery documents redirect
permanently to the apex, preserving language, complete path, and query string.
The discovery paths are exact unlocalized URLs. Mail protocols, webmail, robots,
API, authentication, similar prefixes and unsafe methods retain their handling.
The source also preserves two existing Git exclusions for the console push worker
and web manifest. Those route exclusions do not enable browser push or install its
pending application files.

The separate eight-file SEO discovery release from 30 November already has public
acceptance; it is not replayed. The old browser-push source-B packet pins this same
class to an older after-image. After this reconciliation, its class row must be
reconciled through a freshly reviewed fixed profile, preserving these redirects.
Do not replay its old class or overwrite the new image to make its preimage pass.

## Installation and verification contract

The standing owner authorization permits enrollment after Git review and tests.
The new immutable one-file profile adds no general enrollment or capsule authority.
The reviewed operator installer checks all 30 current files against observed live
hashes, preserves all 17 existing profiles and the delegation policy byte for byte,
then swaps a verified 32-file directory under all four shared locks, retaining the
old directory. Runtime install uses the trusted operator's preimage, backup and
journal. Its pending-activation result is not production acceptance.

The bounded activation helper verifies the plan and source hash, invalidates only
this class in both observed same-account FPM pools, and exercises synthetic public,
private and unsafe-method middleware contracts. Its temporary primary is private,
HTTP-denied, and removed after use. Public HTTP acceptance follows activation.
Rollback uses the same operator attempt, refuses concurrent source drift, restores
the backup and requires the before-phase activation and public checks.

Current analytics connectors do not provide a fresh comparison: GSC Wizard reports
`payment_required`; Windsor has two connected accounts against a free allowance of
one and reports data access paused. No account is disconnected or upgraded. The
Ahrefs browser is signed out in this session. No new traffic figures or crawler
success is inferred from old screenshots.

## Status

Implementation prepared; current CI, Git merge, installation, FPM and public HTTP
receipts will be added after execution. No current production success is claimed
by this initial document.

The operator preimages were refreshed after the concurrent final-GPU, GPU-preview and public-converter profiles were
installed: the exact catalog from develop `694b4839bd853692edf78e453b69dc0117f9c624`
now matches the observed 30-file operator. That profile is preserved; its packet
is not applied as part of this SEO release.
