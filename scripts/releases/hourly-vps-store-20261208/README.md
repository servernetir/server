# Hourly VPS store page — 8 December 2026

The owner approved the new `/vps/hourly` page (preview rounds 1 to 4) and asked
for it to go live. Source: [PR #837](https://github.com/servernetir/server/pull/837).

The page gets an hourly store at the top (searchable country list, globe, live
slip with hourly price, 24h/7d meter, hourly and monthly order buttons, mobile
order bar). All earlier SEO content stays below it. Cards show the cheapest
plan in every country, the calculator gets a searchable plan picker, and the
FAQ grows to 13 questions.

29 rows, assets first and the page Blade last:

- 23 exact replaces whose live preimages equal the PR base;
- `HourlyVpsController.php` and `vps-hourly.blade.php` are replaces from
  `reconciled/`. Production differs from Git there (customer-eligibility
  filter on locations, Iran cross link behind `IranSalesVisibility`, no crypto
  hosting include). Each reconciled file was checked on the server: applying
  the PR's own edits to the live file gives exactly these bytes;
- `CloudPlan.php` and `lang/{en,fa,tr}/ui.php` are one-time string overlays on
  their live preimages (production has its own OVH and Iran copy changes).

No route, migration, config, price, order or cache change. Partials, CSS,
globe and location classes the page uses are read-only dependencies that
prepare and apply recheck. Rollback restores all 29 preimages.

The manifest does not authorize deployment. After installation verify the
journal, every digest, and HTTP 200 for `/vps/hourly` in fa and en with
`#store`, the FAQ JSON-LD and the country links.
