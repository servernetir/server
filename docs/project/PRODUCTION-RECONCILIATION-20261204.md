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

## Additional read-only homepage proof

The exact reviewed #796 hunk matches once in the current live homepage. An
in-memory replacement only (no write) changed SHA256
`3fc9c964eb2e92801edd20bbc6d8f9f4b28f779470775a79969fb30533c8043d` to
`a54c82c249cf5b2b61083d85be1010fd406e62825132a6679f48a1330934c180`.
Replacing the new hunk with the old one recovered the complete original bytes.
This supports a separate exact-overlay review, not a production action. The
speed-report complete hunk exceeded the authorized SSH request size limit;
no attempt to work around that limit or write that file was made.
