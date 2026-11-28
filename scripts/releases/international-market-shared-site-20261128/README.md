# Shared public RU/AZ integration — production release review

This scope integrates the already-live twelve public pages into the main
Laravel shell. It is separate from the original pilot and relay checkpoint
packages. A manifest, Git merge, CI pass, or SSH approval is not the owner's
signature for a prepared production attempt.

- Exactly ten runtime files: four absent-only dependencies (three partials and
  the new versioned CSS), then six replacements in the fixed manifest order.
  The existing pilot stylesheet stays byte-for-byte in place; already-rendered
  pages and the pre-integration rollback both keep their own CSS.
- Only the shared header and layout carry reconciled overlays, proved against
  the observed live bytes and tested both forward and backward. Every other
  file must match the recorded preimage or required absence. A later live
  mismatch is a stop, not authorization to reapply a patch or replace a file.
- Keep the existing public locale flag, checkout, sign-in, canonical paths,
  fa/en/tr routing and prices unchanged. No `.env`, database migration, service
  operation, general cache flush or automatic Google action is in the package.

## Gates

1. Verify the source and release metadata Git commits are both reachable from
   `origin/develop` and that the PHP and real Chromium acceptance workflows
   have passed on the source. Verify the exact new executor installation and
   assemble a private capsule with `--release international-market-shared-site-20261128`.
2. Coordinate an exclusive production window across web releases. Prepare
   through the reviewed executor; verify the fixed four locks, two overlays,
   all preimages and PHP/Blade lint. The owner reviews and signs the exact
   apply approval independently. The approval attests that the live RU/AZ
   URLs remain available through the staged update, rather than declaring the
   original pilot disabled.
3. Apply with the fresh signature, private backups and drift checks under the
   locks. Ensure real web PHP and compiled views serve this version. Refresh
   only the application's PageCache generation as needed, and verify all
   twelve clean URLs and representative cache-bypass requests, legacy routes,
   reciprocal metadata, versioned stylesheet, excluded routes and sitemaps.
   Only after acceptance submit the normal sitemap and allowed index requests.
4. A rollback uses separately approved state from this attempt, followed by
   the same live verification. It restores the just-before-integration pilot,
   without changing the publication flag. Do not replay the original pilot's
   signatures or journals after this release changes shared file identities.
