# Public mail-host canonical routing — production acceptance, 2 December 2026

Public pages on the mail hostname still served duplicate content, including the
web-design page that failed Google's previous canonical validation. The complete
one-file reconciliation is installed and verified in production.

## Published scope

Only `servernet_app/app/Http/Middleware/ConsoleHost.php` was installed.
GET/HEAD for the public page families, seven exact public paths and eleven
discovery documents permanently redirect to the apex while preserving language,
path and query. The two identity exceptions are exactly `identity-api/docs`
and `identity-api/terms`; generic API paths, deeper paths, unsafe methods, mail
protocols, authentication and private orders retain their handling. The source
also retains the two existing Git exclusions for the console push assets; it
does not enable browser push.

| Pin | Value |
|---|---|
| Before SHA-256 | `5b8033fadeaf4c43ab7d819c508620faa8b5fd90db017a12c52825dccb938091` |
| Installed SHA-256 | `6b976d25d37c83e2aafd13776585ab8ea875a47395cfc4f003617af283760cb8` |
| Runtime source commit | `be7fbdb892cc3cd0211e7db91010ee8f60fc1f2c` |
| Immutable manifest commit | `7adc1483a2744ef93211b327cca33363c429c7fa` |
| Tested head | `651d862ccc00f2957fbc48365143449dab0a4438` |
| Production merge | `d570c32f0805f0edbcb3e5fad63ace03c1b32a1f` |

PRs [602](https://github.com/servernetir/server/pull/602) and
[611](https://github.com/servernetir/server/pull/611) record the registration and
complete source. The first registration was completed before its first host
enrollment or prepare; no old prepared attempt was rewritten or replayed.

## Verification

- All 13 final-head workflows completed successfully. The operator suite passed
  135 Python tests; routing, session and SEO tests passed 38 PHP tests with
  1,271 assertions in an isolated checkout.
- The reviewed operator was enrolled under the four shared locks, preserving all
  17 current profiles and the owner delegation policy. It now has 32 files and
  18 profiles, with the old operator directory retained as a private backup.
- One runtime class was installed using the delegated operator's exact preimage,
  backup and journal guards. Both observed same-account FPM pools loaded the
  installed hash and passed 64 public, 18 private and 15 synthetic unsafe-method
  contracts each. The HTTP-denied temporary primary was removed.
- The full Google table had 495 examples: 478 public mail URLs, 15 legacy apex
  plan URLs, one www URL and one private order URL. All 494 public examples
  returned the expected permanent redirects. The order returned 200 with
  `noindex,follow`. Another 34 GET/HEAD and query-preservation checks passed.
  The bounded HTTPS audit ran from the application-host network in two batches,
  continuing only unchecked or failed inputs. One copied UI icon suffix was
  removed from the audit input before its actual URL was checked.
- Independent destination checks returned 200 for four public HTML pages with
  correct apex canonicals, plus the sitemap, sitemap index and llms document.
  Both primary and console health endpoints returned 200.

Private acceptance is recorded as `production-acceptance.json` in attempt
`seo-mail-canonical-20261202-e19dbbba2c2da8ee661eee0b`, accepted at
`2026-12-01T22:36:25Z` (2 December, 02:06 Tehran).
`http-acceptance-direct-complete.json` contains the bounded HTTP evidence.
The operator journal remains a source-transaction record; production acceptance
is recorded separately rather than fabricating an owner signature or changing
the original pending-activation output.

## Search services and measurement

Google accepted a fresh validation on 2 December: **Validation started**, with
495 pending and zero failed at the observed initial state. Full Google validation
is still pending; the old index report is not an immediate traffic measurement.

The Ahrefs UI now shows a completed crawl on 25 November, Health Score 100 and
a 1,000-page maximum. That snapshot is incomplete for the whole site. Its existing
weekly schedule is Wednesday, 08:00–08:59 Tehran. The Site Audit API returned
`Insufficient plan`; no manual new crawl, subscription purchase, analytics
connection, tracker or feature flag was added. No fresh search-traffic comparison
was calculated in this release.

A sanitized Work Receipt with the decision, verified counts and next measurement
was written to the private Brain journal.

## Compatibility and rollback

Do not replay the older browser-push source-B class row: its before/after pins
predate these redirects. Reconcile that packet through a newly reviewed fixed
profile while preserving this installed class. The already accepted eight-file
SEO discovery packet is not replayed.

Rollback only this class through the same trusted operator attempt while the
installed hash still matches. Then run the staged activation helper with
`--phase before` and repeat the corresponding public checks. Concurrent source
drift must stop rollback. Purchases, migrations, locale activation, global cache
flushes and financial changes are outside this release.
