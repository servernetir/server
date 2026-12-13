# Browser push source B — exact reconciliation proposal, 2 December 2026

This directory contains **data only**, not a trusted enrolled profile or an
executable release. It does not authorize applying source, Composer/vendor
installation, migration, configuration, customer notifications, or activation.
The new release ID is `browser-push-source-b-20261202`. The existing
`browser-push-source-b-20261129` manifests, profile, historical attempt state,
and all unrelated trusted profiles remain unchanged; do not replay old attempts.

## Evidence and scope

The eight ordered write rows preserve seven previous B preimages and the
original immutable source SHA `a357ea78290620ba311a202908f9ca97c11020fc`
(PR [473](https://github.com/servernetir/server/pull/473)). Retained source
hashes, exact destinations, ordering and the two other overlays are unchanged
from the November 29 manifest pin `f476f345163dce6f688d6b159e76828464b04d8f`.

- The accepted one-file SEO publication
  [#602](https://github.com/servernetir/server/pull/602) /
  [#622](https://github.com/servernetir/server/pull/622) already installed
  `ConsoleHost.php` with both `servernet-push-sw.js` and
  `console.webmanifest` in the console exclusions. Its verified current
  SHA-256 is `6b976d25d37c83e2aafd13776585ab8ea875a47395cfc4f003617af283760cb8`.
  It is an independent **read-only prerequisite** and must not be overwritten
  or reinstalled by B. Any new drift stops the rollout pending reconciliation.
- Scheduler before SHA-256 is
  `e2c742f6d5d8439f1b9ddfc61b518e3e71c90c03640c102df0d83744a7d18bae`
  (the accepted dedicated-GPU catalog overlay). Its exact reviewed push anchor
  occurs once. The proposed after SHA-256 is
  `14372102f331ad1151220f682a9cf7695fee697f9b293fcd654fcaf360c94f56`.
  A locked read-only proof found that reverse substitution restores every
  current byte and the dedicated-GPU refresh is preserved. No live source bytes
  or credentials were exported.
- All other B preimages were matched in the read-only check. Five exact
  replacements and three single/multiple uniquely anchored reversible overlays
  are retained. The source A/B split stays in place.

The canonical manifest SHA-256 is
`221ed75c0dd291be98b7a772ffb49116d87aef3bac1a3331d52d2a4c05c9a4d7` and the overlay SHA-256 is
`cc79970e35a6a5eac2588e62cf5fd91cd05a4c94e105d7db256333b0bbb85b4f`. `candidate-pins.json` deliberately has no
`manifest_commit` self-reference: a subsequent reviewed enrollment must pin
the actual immutable metadata commit and exact content. It is not a trusted
profile. The eight source blobs were individually verified against Git; all three
overlay entries were reversed and replayed over the immutable Git B bytes with
exact anchor counts and byte-identical result. Production reconstruction evidence
for the scheduler records only the locked before/after hashes and booleans.

## Independent prerequisites before any B preparation

1. Confirm the valid existing standing owner-delegated release authorization,
   install a separately reviewed/CI-tested operator profile for precisely
   these eight write rows with the accepted ConsoleHost dependency independently
   checked under the common locks at prepare/apply, and preserve all existing
   guards, profiles, journals and the separate A contract. This proposal does
   not alter enrollment or the policy. Never reuse old B preparation or signature.
2. Reverify A's 31 immutable hashes and both feature flags OFF. The already
   HTTP-200 manifest returned an empty Content-Type; it is **not accepted**
   until the correct manifest MIME and live HTTPS/asset/scope checks pass.
3. Build from the reviewed pinned Composer lock in an isolated development
   environment at PHP 8.4 / matching platform extensions, with no production
   credentials. Check exact before/after Composer file hashes in
   `preflight.json`; lock adds exactly seven packages, upgrades/removes none,
   and does not change dev dependencies. The previous successful feature and
   lock CI runs contained no downloadable vendor artifacts. Produce a reviewed
   private vendor artifact and hashes, check the target platform and exact
   production preimages, retain controlled backups, and install through the
   approved independent process. No Composer update or ad hoc live dependency
   build on production.
4. Only after backup and fresh verification of both additive table absences,
   migration registry state, and customers FK readiness, install the exact
   migration source recorded in `preflight.json` and run the separately approved
   single migration path. Verify table shapes, constraints and initial empty
   records. Do not execute unrelated migrations, seeds or destructive rollback.
5. Under the existing authorized operator workflow, prepare a **fresh** exact
   B capsule in a development checkout; it must validate immutable ancestry,
   Git regular-file objects, source/manifest/overlay hashes and the current
   runtime preimages. Only the installed trusted profile may accept/apply it in
   a fresh policy-bound exclusive window. Any drift stops the attempt; never
   bypass the existing hash, lock, owner, cache, journal or rollback checks.
   Until these prerequisites are separately met, there is no executable B release.
6. Source installation is not activation. Before enabling the feature, complete
   private VAPID configuration without exposing private keys; check both FPM
   pools, HTTPS/MIME, schema and vendor, verify no customer enrollment/send while
   flags are off. Enable only the explicitly approved test account with the
   public flag still OFF; confirm authentic observed delivery on the device
   after a genuine test reply with the tab closed, correct link, opt-in and
   revocation. No actual customer broadcast or public rollout before successful
   private-pilot acceptance. Record production receipts separately.

No runtime source, operator policy, executable profile, dependency, DB schema,
or feature flag is changed by this PR. No GitHub CI execution has been claimed
for this metadata-only proposal. Old CI evidence applies to the original
reviewed feature commit, not this new proposal.
