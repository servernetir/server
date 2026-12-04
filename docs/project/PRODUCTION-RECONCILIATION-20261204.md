# Production release reconciliation — 4 December 2026

Merged source: #795, #796, #797, #798; pinned aggregate commit
`52ac8aca4fc8443a330444e2d48f24892dd08203`. All 36 applicable pre-merge workflows
passed on their respective reviewed heads. This is a review-only proposal;
there are no operator changes or installed profiles in this PR.

## Five exact-match templates

Read-only production SHA256 checks on 4 December match the five previous Git
blobs from `a56fd0fcef69581c50381a741399023f15a75b6e`. The manifest pins each
approved candidate and exact original preimage. No overlay, config, route,
payment, schema, feature flag, host configuration, or policy change is included.

Admission requires the normal independent trusted-profile enrollment and
review, exact fresh hash recheck under release locks, private backup, Blade
lint/render verification, exact scoped activation, and normal HTTP smoke tests.
No existing production file has been changed. No deployment authorization is
asserted by this manifest.

## Separate work required

- The live homepage Blade and speed-report pages config have different hashes
  from the previous reviewed Git source. Preserve existing live drift; do not
  copy the full development file. Review a narrowly scoped reversible
  reconciliation against the live baseline and verify the full seven-language
  homepage; publishing the speed config alone will not enable missing routes.
- The cPanel-managed public .htaccess matches the independently recorded
  production hash in #665, not the tracked Git file. It requires its own
  reviewed host configuration change and rollback path, not this web release.
- Browser Push stage B still requires the separate reconciled dependency,
  migration, activation and pilot-delivery acceptance. Studio Ads remains
  independent of the above four commits.

The standing owner-delegated release policy is active, limited to trusted
installed profiles. The proposed release is not among those profiles and this
PR does not change that boundary.
