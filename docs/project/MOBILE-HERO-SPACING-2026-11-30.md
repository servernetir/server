# Mobile homepage and cloud introduction spacing — 30 November 2026

Base: `f807f39fd56c8b69f55e0d102b060ab8711293d3`, branch `develop`.

The homepage carousel stretches every overlapping slide to the tallest slide.
Infrastructure alone retained the generic hero's `align-items:center` below
1000px. Live Chromium at 454 CSS pixels measured 83.30px between its normal
top padding and its content container; the other six slides measured zero.
Use the existing narrow-layout top alignment for every carousel slide. The
shared height, fade, controls and desktop presentation retain their behavior.

The cloud catalogue and location pages place JSON-LD scripts before their
first section, so the shared `.section:first-child` offset rule misses them.
They add 96px of mobile top padding after `#main` already reserves the header.
Use 24px of decorative padding for those two named cloud wrappers below
1000px. Keep the existing fixed-header reservation. At 454px the live cloud
catalogue showed its first section at y=112 with 96px top padding and its
breadcrumb below the empty band. IP, GPU and parts did not show that large gap.

Scope: three CSS sources/artifacts, four production destinations listed in
`scripts/releases/mobile-hero-spacing-20261130/manifest.json`. The public
Atlas minified file is rebuilt with clean-css 5, level 1, rebase disabled;
its previous bytes remain an exact prefix. The carousel asset exists in both
application and public roots; the two Atlas assets exist in the public root.
No template, text, locale dictionary, schema or purchase behavior changes.

Validation: clean-css completed without warnings or errors; JavaScript syntax
and `git diff --check` passed. The existing hardware viewport browser suite
now also measures the start of every slide below 1000px in fa/en/tr. Local
headless execution was unavailable because the browser binary is absent and
its download returned HTTP 403; the isolated CI browser matrix is pending.
Live browser observations above describe the pre-release state.

Release state: prepared in Git; production installation and post-release
visual acceptance are pending. Back up the exact four preimages privately,
hold all four shared web release locks, reject any changed hash, and replace
only the manifest destinations. Public HTML inlines Atlas CSS, so acceptance
must inspect fresh HTML and later an ordinary cached response. No general
cache flush is needed; page-cache TTL can expire naturally. Rollback must
check every destination still equals its after hash before restoring that
release's backups; then repeat public-page acceptance.
