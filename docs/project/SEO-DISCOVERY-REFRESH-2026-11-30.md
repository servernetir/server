# Public search discovery refresh — 30 November 2026

Scope: technical SEO, accurate public discovery documents, and the domain-name tool. Private Search Console and analytics data are deliberately omitted from this public repository.

## Evidence and changes

- Public HTTP observations before this change confirmed that the mail hostname returned duplicate marketing pages, including webdesign, status, transactional email and developers, and also served the main site's discovery documents. The previous allowlist already handled other public paths such as AUP. Add exact marketing and discovery paths to that allowlist; GET and HEAD preserve the path and query in a single permanent redirect to the main HTTPS host. Do not change mail DNS, webmail, autodiscover, authentication, API, account, order or non-safe-method behavior.
- Keep the established public languages and the separately gated market introductions distinct. The machine-readable service directory lists only actually published market introductions, and adds the domain name generator, browser speed test and a curated selection of published guide translations. It never advertises a draft, a missing translation, or an unpublished market locale. The file is a supplementary reference, not an indexing or AI citation guarantee.
- Improve the domain-name tool's native search titles and descriptions and make its help content available in seven languages. Only already registered and published routes are served; this change does not activate any new locale or change the generator's AI, registry or payment logic. The domain search page has a crawlable, localized link to the free generator.
- Preserve the existing independent search and training crawler decisions. Extend private-path and duplicate-filter rules to the four new locale prefixes, without blocking their public service introductions or introducing new access rules.

## Acceptance and release boundary

The focused regression tests are in SearchOpportunityNovemberTest, included in the existing commercial SEO CI. The tests cover precise mail redirects and negative controls with a synthetic next handler, published guides and market flags, native domain-tool content, the domain search link, and deterministic robots output. PHP/application tests must run in the isolated CI checkout before merge. No provider purchases or real AI requests are part of acceptance.

Source changes contain no migration, service, pricing, network, cache-policy or authorization change. Source review and merge are not production publication. Use the approved signed web-release workflow with a new exact manifest, the current live preimages, an exclusive release window, a private backup and the correct public document root for robots.txt. Do not copy a whole directory or overwrite a newer locale release. Verify representative localized pages, exact 301 targets, the canonical host's XML and llms output, the live tool link and metadata, and unchanged mail and checkout controls. Restore only the manifest-scoped preimages if acceptance fails.

The previously reported server-transfer guide and Mexico country landing page responded as ordinary public pages on the live check; do not remove them from discovery solely because of historical coverage reports. A cold versus repeated GPU request differed substantially, and prior inline-style changes had caused layout shifts; profile cold rendering and front-end LCP independently before changing the GPU design or caching eligibility.

The source PR was merged at `c602d9e3d790d88783820cddf9b10055c22a6599`
after all 13 of its workflows passed. The owner subsequently approved the
[exact eight-destination first-stage scope and hash-only preflight](../../scripts/releases/seo-discovery-source-20261130/README.md),
including both independent robots copies. The shared mail middleware is
deferred until the browser push source-B release completes. The first-stage
production manifest is not yet enrolled: it requires the actual overlay
candidate digest, the independent fixed-scope review and a fresh signed
operation. No production source installation has been performed by this
preflight change.

### Reconciled eight-destination release

The original production preview stopped without writing source because its
last SiteController anchor included an independently maintained sitemap
method. The corrected metadata uses llms()'s own response boundary and
preserves the live sitemap. Both production overlays were proven uniquely
reversible in memory, and all eight live preimage hashes were observed again.
The immutable manifest and separate fixed owner profile now pin those
observed values; neither the historical preview nor the approved source
snapshot is rewritten. The three additional transaction destinations are
permitted only in that exact independently signed eight-row release.
Details, history and production handoff are in the
[enrolled SEO packet](../../scripts/releases/seo-discovery-source-20261130/README.md).
This is a source-only enrollment; preparation, separate per-attempt
authorization, actual installation, activation and live acceptance are
outstanding.

### Production observation — 30 November 2026

The owner completed the independently signed eight-file installation. The
[production acceptance receipt](SEO-DISCOVERY-LIVE-ACCEPTANCE-2026-11-30.md)
records the fresh 8/8 installed and backup hash checks, successful actual
public output, and independently observed outstanding mail-host and legacy
country-guide work. Publication of the eight-file source scope is verified;
indexing and business impact remain to be measured.
