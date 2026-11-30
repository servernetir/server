# Search opportunities — 28 November 2026

Base: develop `72c1878e254f4c18f02789d99549a5830a5f8cf1`. The private Search Console report was reviewed for real search demand and Google generative-feature impressions; private query and traffic metrics stay outside this public repository. Site Explorer and the third-party analytics reads were refused by their plan limits. Rankings are not estimated from those tools.

## Implementation

- Preserve the successful Persian hourly VPS and GPU snippets. English hourly VPS emphasizes its actual cost calculator and pay-as-you-go billing, Turkish GPU emphasizes cloud GPU/graphics-card rental (with the existing dynamic price and compatible applications). No price or billing policy is changed.
- Domain ideas: localized landing titles, examples of useful descriptions, answer-first questions on free suggestions versus paid registration, trademark/availability and renewal checks. Document local fallback honestly; no claim that every suggestion is available or every run is unique.
- Persian image crop and SVG conversion titles name the actual tool and export choices. The speed test identifies the international endpoint. TCP ping wording accurately describes connection setup and unsuccessful attempts rather than claiming an ICMP packet-loss measurement. The ping tools gain localized links to the hourly VPS calculator; the existing conversion event remains, with the actual tool slug.
- Curated links from PHP upgrade, WordPress performance and Discord community articles to appropriate services; distinguish hosting one's own bot from joining a community. Existing editorial bodies, titles and dates are untouched. Hourly planning links to the hourly/monthly guide.
- Three exact legacy URLs receive 301 to verified content equivalents. Historical unknown paths, removed locale variants (410), panel/checkout and unrelated hosts are not redirected or reopened. Recent sample mail-host duplicate redirects are already correct; two historical main-site 5xx URLs currently respond 200. The separate BPMS hostname timed out and requires independent service-owner verification.
- Product snippet warnings for missing review and aggregate rating are not errors; no invented rating, review, inventory or Offer. Foreign Iran catalogue visibility remains unchanged. The indexed/known-page counts include intentional exclusions; do not remove robots protections wholesale.

## Release and acceptance

Scope: 10 exact app destinations, including four independently changed production files (three language dictionaries and routes), patched using uniquely matched old/new bytes with exact pre/post SHA-256. Read-only on-host simulation confirmed every anchor once; no independent live code was exported. All other inputs must match reviewed Git bytes. The pinned earlier release engine verifies hashes, lint and Blade compilation, private backup, shared lock, both FPM pools, and scoped page-cache refresh. No migration, data writes, general cache flush, account/financial/provider or access changes.

Tests: focused PHP page/route/metadata/CTA tests, existing commercial SEO regression checks and disposable release-manifest tests. CI, installation and live acceptance are separate dispositions. After release, assess Google clicks, rank, CTR at comparable positions and true referral/conversion data for the same pages over a settled 28-day window. Search result appearance, index inclusion and assistant recommendations are not guaranteed by code.

### Historical CI verification (30 November 2026)

The reviewed release payload is the immutable commit
**c3371f40f7b8f0519151a157e150a3b578cf1736**, the commit which introduced
the original manifest, edits, verifier and source. It is an ancestor of
the current develop branch. The existing historical test checks hashes and
overlay anchors from that release, not the source of a later feature PR.
Comparing November 28 payload hashes against a moving HEAD incorrectly
rejects normal subsequent source changes even when the historical package
is intact.

Commercial SEO CI checks out the original commit separately, checks its
exact identity, verifies byte equality of all historical metadata, verifier
and release helpers against the current checkout, and runs the unchanged two
historical tests against the pinned tree. The original ten-file scope,
four overlays, exact SHA-256/anchor guards and helper/engine hashes remain
unchanged. Today's PHP and source regression tests still run against the
actual PR/develop checkout. This change neither authorizes production
installation nor changes the signed release process. The pinned 19-file
source snapshot was independently materialized with Git blob verification;
both historical tests passed before submitting this CI-only correction.

## Security release prerequisite

`composer audit --locked` rejected five advisories across the existing Symfony HTTP Kernel, Mailer and Routing versions. The owner approved the minimal compatible four-package patch: HTTP Kernel, Mailer and Routing 8.1.12, HTTP Foundation 8.1.13 (a dependency of the patched HTTP Kernel). No Laravel/php platform, Composer configuration or development dependencies change. `composer audit --locked` after resolution reported no advisories. Do not publish SEO until the CI security workflow passes.

Production uses a private copy of the existing vendor tree and `composer install --no-dev` from the exact reviewed lock, with scripts/plugins disabled. Confirm identical package identities, fail on any unrelated vendor byte or mode difference, audit and check platform requirements before applying. Exchange the two complete directories using same-filesystem Linux `RENAME_EXCHANGE`, checksummed lock replacement, shared release lock, and scoped OPcache activation and version checks in both existing PHP-FPM pools. Preserve the old vendor tree and lock privately, with guarded automatic rollback on activation failure. Do not update dependencies in place, flush caches globally, run migrations, restart jobs, send email, make orders or change access.

## Next evidence-driven priorities

Rank-limited country VPS pages, Python hosting, bare-metal and API pages require useful workload guidance and earned relevant links rather than repeated title edits or doorway pages. Confirm actual provider availability, content freshness, and conversion instrumentation first. Continue to sample discovered/crawled-but-not-indexed URLs and prioritize genuine public pages; keep historical aliases and private/auth exclusions intact. Google generative impressions are not assistant referral sessions; measure the latter independently in first-party GA4 once data access is available.
