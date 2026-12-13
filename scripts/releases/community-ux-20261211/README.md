# Community UI release — 11 December 2026

This folder prepares a limited release of three Blade views, one CSS asset, one
JavaScript asset and three real product screenshots. The assets are installed in
both `servernet_app/public` and the effective `public_html` webroot. Thirteen
destinations are allowed; dependencies precede the views. No controller,
route, customer record, billing rule, locale gate or infrastructure template is
part of this capsule.

The operator must keep its existing owner delegation, shared locks, exact live
preimages, private backup and after-image validation. Git publication and operator
installation do not prove browser acceptance.

## Fresh observations

The read-only production observation on 11 December found the current
`community.blade.php` and `account/community-store.blade.php` identical to the
base commit `84c8e1f676fc85c7db832cf939822003640b4757`. The three operator modules
listed in `build_metadata.py:BEFORE` also matched that commit. There were 135
operator files and 87 profiles. These counts are historical observations, not
permission to overwrite a newer catalogue; enrollment verifies every current
file while holding the existing shared locks.

The customer server view differs from develop. Its live hash is
`5391b1ff61ad47b72c6da815def8afe77fcff51f46c462ced5e4a2633b631b3e`.
The capsule applies one exact overlay to its wait paragraph. Only Persian
community services get the truthful multistage description; the existing
generic branch, all other products and other locales stay byte-for-byte in
place. Read-only application of that edit in memory produced
`86db56f3bf4a03c02d138df5d7b245eb997c3cd6a0b2cf6c1db3660ebaf06c1d`.

All ten asset destinations were absent. Both `assets/images` parents were also
absent. The exact-directory helper creates only `assets/images/community` and
its `images` parent under the two existing asset roots. It rejects symlinks,
other owners and group/world-writable directories. Existing directories and
their modes are preserved.

## Pinning sequence in the development checkout

1. Commit the reviewed three views and five assets to the feature branch using
   the real Git commit SHA returned by GitHub.
2. Run `python3 -B scripts/releases/community-ux-20261211/build_metadata.py manifest --source-commit SOURCE_SHA`.
3. Commit `manifest.json` and `reconciliation-overlays.json`; obtain the actual
   GitHub manifest commit SHA.
4. Run `python3 -B scripts/releases/community-ux-20261211/build_metadata.py enroll --source-commit SOURCE_SHA --manifest-commit MANIFEST_SHA`.
5. Review the generated exact scope, profile, three small operator integrations,
   enrollment helper and tests. Run the relevant operator suite. Commit and
   merge through the normal PR to `develop`; do not force-push. Both pinned
   commits must be ancestors of `origin/develop` before assembly.

The builder has no production access. It refuses to generate a profile from
unrelated manifest bytes, missing/binary-invalid screenshot sources or edited
operator anchors. It does not widen the generic file-extension allowlist.

## Production sequence

Use the fresh infrastructure inventory and approved SSH channel. Stage the
reviewed immutable helpers privately, verify their SHA-256, and execute the
enrollment helper with the final operator commit. It changes exactly three
operator modules and adds only this profile and its immutable scope; all previous
profiles, helpers and owner-policy modules are preserved. An unknown or partial
enrollment result must be inspected before retrying.

Run the pinned exact-directory helper, then assemble the capsule from the
reviewed Git objects. Use the installed operator at
`/home/servernetcloud/deploy-backups/web-release-executor/operator/release_operator.py`
for `prepare` and `apply`. The owner-delegated mode supplies authorization;
do not introduce a manual signing step or change the delegation policy.

After apply, verify all thirteen hashes, the effective public asset URLs, normal
and uncached page rendering, the plan-specific checkout anchors, the Persian
locale gate, desktop/mobile layout, image viewer behavior, reduced motion,
keyboard operation and absence of horizontal body overflow. Blade recompilation
and any required activation must be observed; no general cache flush is implied.
The service purchase and application acceptance are separate from this capsule.

## Rollback

Use the same installed operator and the private backup of this attempt. It
restores the three previous views and removes only newly added files whose exact
after-images still match. Newly created empty directories may remain. Newer
changes or customer files are preserved by stopping on drift. A code rollback
does not undo a paid service, the added plans or infrastructure resources.

Status: production installation and desktop/browser acceptance verified.
See `docs/project/COMMUNITY-UX-PUBLICATION-2026-12-11.md` for immutable Git pins,
CI results, reconciliation of the existing installed attempt, rollback scope,
and the distinction between mobile replay and live viewport verification.
Do not rerun this release: its absent-file preconditions no longer hold.
