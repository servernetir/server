# Public search discovery — production acceptance, 30 November 2026

## Scope and installation

The owner locally prepared, signed and installed the eight-destination release
`seo-discovery-source-20261130`. Source: `c602d9e3d790d88783820cddf9b10055c22a6599`.
Manifest: `2fedc8f5575b34926b90f2f765487e6a4be8f899`. Enrolled operator:
[PR #532](https://github.com/servernetir/server/pull/532),
merge `66ab0d4c19762a89f84dfa3b1fd2de69689c964b`.

The initial apply stopped at the private mode guard; after the owner's
correction the same signed attempt returned
`installed_pending_activation_and_http` for eight files. An independent
read-only post-install check observed transaction phase `installed`,
all 8 installed SHA-256 values matching the immutable manifest and all 8
private preimages matching their before digests. No second install,
cache reset, migration or other production write was made by the acceptance
checks. The operator's source-only receipt is retained; the public checks
below establish effective output, not a separate activation command.

## Verified public output

Every observation below is from a new read-only HTTPS request to the live
host on 30 November, not from CI or a source prediction.

- `/robots.txt` returned HTTP 200 and the exact enrolled SHA-256
  `ce6310d388b694c0dc7876228965cca825e8356396716ae81a86ca793c425e2b`.
  Both installed robots file copies matched. The six search rules
  (Googlebot, Bingbot, OAI-SearchBot, PerplexityBot, Claude-SearchBot and *)
  allow public crawling and contain the specified private-path and filtered
  hardware exclusions for ru, az, fr and ar. The listed public locale pages
  are not blocked by these new exclusions.
- `/llms.txt` returned HTTP 200. Its new sections are visible: six public
  tool links across fa/en/tr (three domain-name and three speed-test links),
  twelve actual Russian/Azerbaijani service introductions, and fifteen
  curated translated-guide links. No unpublished French or Arabic market
  introduction is advertised.
- All three localized `/tools/domain-ideas` pages returned HTTP 200, with
  the reviewed native meta title and description, correct self-canonical
  and language. All three corresponding `/domains` pages returned 200 and
  each contained exactly one correctly localized domain-ideas link.
- The canonical homepage, Russian/Azerbaijani home and GPU introductions,
  English hourly VPS, Turkish GPU, and sampled published English/Persian/
  Turkish guides returned HTTP 200 with their expected canonical host.
  French and Arabic home routes still returned 404, as intentionally gated
  for this source-only release.

### Live XML

All ten tested XML documents returned 200, parsed successfully, and listed
only HTTPS URLs on the canonical host. Counts are public XML locations
observed in these requests, not numbers of Google-indexed pages.

| Document | Locations |
|---|---:|
| /sitemap.xml | 7170 |
| /sitemap-index.xml | 7 child maps |
| /sitemaps/products.xml | 320 |
| /sitemaps/tools.xml | 237 |
| /sitemaps/blog.xml | 822 |
| /sitemaps/docs.xml | 696 |
| /sitemaps/hardware.xml | 2406 |
| /sitemaps/ai.xml | 2600 |
| /sitemaps/pages.xml | 89 |
| /hardware-sitemap.xml | 2406 |

The seven child counts sum to the full sitemap count. All three domain
generator variants are in the full and tools sitemaps. The full map still
contains six published Russian and six Azerbaijani introductions and no
unpublished French/Arabic routes. Search Console was independently checked
via the owner's official property; private account data and metrics remain
outside this repository. No sitemap re-submission or indexing request was
made. Effective discovery is not a guarantee of indexing, rankings, or AI
recommendations.

## Deferred and independently observed differences

- The shared ConsoleHost change remains deferred behind the browser push
  source-B release, per the signed scope. Live mail-host `/webdesign` and
  `/sitemap.xml` still answered 200; `/aup` retained its existing 301 to
  the canonical host. Do not record the deferred redirect work as installed.
- The direct English and Turkish `/vps/iran` URLs answered 200 with
  identity-verification/selection-guide titles, self-canonicals and no
  Offer nodes in their JSON-LD. Both remain listed in the live full/product
  maps. This differs from the current develop foreign-catalog route
  expectation. The installed CountryVpsController Git blob
  `501af4e019c5735b8b0289eb1cbbc6301688b81a` exactly matches the
  November 8 source `ca4ef0829189d29c9f45e04dfa7f6fb8372df5ff`.
  The installed PublicVpsCatalog also matches a separate October 31 version.
  Neither file is in this release, and the existing live sitemap
  implementation was preserved. Investigate the existing informational
  landing contract versus the November 21 visibility policy in a separate
  scoped reconciliation. These GET/markup observations do not prove
  purchase eligibility; no order, provider purchase, API write or AI usage
  was attempted.
- No blanket assertion is made about unrelated PHP workers, private console
  routes or all downstream conversions. The reviewed 8-file public-output
  scope passed the independent live checks. Keep the verified private
  preimages available; any subsequent rollback requires the existing
  independently signed rollback workflow and exact drift checks.

Next measurement: compare settled 28-day Search Console clicks, impressions,
CTR and the confirmed analytics referral/conversion metrics for these pages
after sufficient crawl and data processing time.
