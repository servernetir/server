# Jalali date converter — public search quality

The public `/webtools/jalali-converter` page advertised conversion to the
lunar Hijri calendar, although the actual two date fields only convert the
Iranian Solar Hijri (Jalali) and Gregorian calendars. Its Gregorian-to-Jalali
conversion was also off by one day around the transition from a leap year,
and invalid inputs could produce normalized or stale outputs.

The revised browser-only converter calculates the day offset from the actual
start of the selected Jalali year. It validates integer components, rejects
dates that cannot round-trip in their own calendar, checks the mutually
supported year range (Jalali 1–1700, corresponding Gregorian dates within
622–2322), and clears the opposite date and output when input is incomplete
or invalid. "Today" still uses the local browser date. No user date is sent
by the converter; no new API, storage, dependency or locale activation is
introduced.

The existing config and editorial data receive seven native titles and
descriptions, a clear birth-date conversion example, four steps and four
visible FAQ answers per language. The existing public template derives
structured data from the same FAQ. These are truthful descriptions of the
available two-calendar tool, not a promise of official historical or future
calendar accuracy, richer Google search display, or AI citations.

Local regression: the initial three tests reproduced a one-day error
(Gregorian 1 January 2025 mapped to 11 instead of 12 Dey 1403), acceptance
of invalid dates, and stale output. After the fix, all five Node suites pass,
including 6,800 model boundary round-trips and 744 modern month-boundary
comparisons to the independent ICU Persian calendar. The isolated CI job
also checks all seven locale entries and the actual rendered three storefront
locale pages. Production acceptance is separate: verify the exact deployed
digests, canonical/title/description/visible FAQ, valid and invalid browser
inputs, and unchanged locale gates.

Because current live config and editorial data predate the full localization
work in Git, do not overwrite either full file with develop. The release
must preserve all unrelated live sections and replace only the exact
`jalali-converter` block in each file. The Blade view matches the earlier
reviewed Git blob; use its checked preimage and the same rollback controls.
No shared route, mail middleware, purchase/KYC, price, provider, or DB changes
are in this release.

## Production acceptance — 2 December (Tehran time)

- Runtime source PR [#601](https://github.com/servernetir/server/pull/601),
  merged `327de141e429835b05e09291fb3d3ef1c1424b64`; all nine PR workflows
  passed, including the dedicated converter render/Node job and localization.
- Immutable manifest [#603](https://github.com/servernetir/server/pull/603),
  merged `5c2795a58955101e6e0aac14a0460fd3a12e7a8a`; Administrator MCP
  security contract passed. Manifest commit `3d28690c69adb833b9de42b0de1f6b84c7361df9`.
- Independent profile enrollment [#606](https://github.com/servernetir/server/pull/606),
  merged `233324ba10d1ea8ba1dd9a381b60b082e32cd63e`; full offline owner
  release executor workflow passed. Four focused local metadata, pin
  tamper, signed-fallback and disposable-file transaction/rollback tests
  also passed using the exact historical Git blobs.
- Verified current shared operator preimages including the concurrent GPU
  preview scope, installed five reviewed operator/profile files privately
  under the existing shared locks using an atomic directory exchange, and
  retained the previous complete directory. All 17 installed profiles
  validated. Standing owner delegation and its existing key/policy were
  unchanged. No owner private key, manual upload or manual signature was
  required.
- The active operator prepared
  `jalali-converter-quality-20261202-2138eb85e10524057614c03c` as
  `prepared_automatically_authorized` with
  `requires_owner_signature:false`. Its apply returned
  `installed_pending_activation_and_http`. Independent post-install
  verification found all three exact manifest after hashes, all three
  private backup hashes and journal phase `installed`.
- Actual public GETs to the fa/en/tr converter returned 200, each with a
  single self-canonical, native revised title/description, four FAQ nodes
  and the new conversion/validation script. The real browser converted
  2025-01-01 to 1403/10/12 (Wednesday) in all three languages and rejected
  2025-02-29 with a localized error and an empty result. In Persian,
  1403/12/30 correctly converted back to 2025-03-20 (Thursday), incomplete
  input cleared the opposite date, and Today reset to the browser date.
  No global cache clear or restart was needed to see the new public output.
  `/up` on both hosts returned 200; French and Arabic home routes remained
  unpublished (404). All three converter variants remain in the
  237-location live tools sitemap; an independent read confirmed the exact
  canonical and all four visible FAQ details on each locale.
- Status: **installed and effective public behavior verified**, on the
  existing three storefront languages; four additional native copy entries
  are staged, not new locale routes. Keep the three private preimages for
  scoped rollback through the active operator with fresh drift checks.
  Search ranking/click effects are not yet established.

## Related search-discovery follow-up

The owner’s actual Search Console property was read independently; account
metrics are intentionally not committed to this public repository. Current
public checks confirmed the earlier reported server-transfer guide returns
200 and sampled old German/Russian cloud aliases return 301 to the relevant
country pages. The separate `bpms.servernet.cloud/` hostname timed out in
the bounded public check; investigate its intended service and ownership
before changing DNS or redirecting it.

The shared mail middleware remains at the exact browser-push B preimage
(`5b8033fadeaf4c43ab7d819c508620faa8b5fd90db017a12c52825dccb938091`).
Mail `/webdesign`, `/identity-api` and `/sitemap.xml` still returned 200,
with the public identity landing self-canonical on the mail host. Include
only the exact public identity landing in the subsequent safe-method
marketing redirect review, never its private account or API endpoints.
Do not replace the middleware before the independently enrolled browser-push
B step, or overwrite the shared route/site controller prereleases. The
crypto-hosting route is not yet live. English and Turkish Iran VPS guide
routes retain the observed production/Git visibility drift; solve catalog,
routes and sitemap consistency together without changing purchase eligibility.

See the [earlier eight-destination acceptance](SEO-DISCOVERY-LIVE-ACCEPTANCE-2026-11-30.md).
