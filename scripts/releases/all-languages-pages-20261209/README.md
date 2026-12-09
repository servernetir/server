# All languages, phase 2: /cloud and /ai as full pages (9 December 2026)

Owner request (after PR 875 went live): publish what is done, commit it, and
fix the rest of the site so every page works in all seven languages.

- `InternationalMarket::SHARED_PAGES` now holds hourly, gpu, vps (`/cloud`) and
  ai. A generic `SHARED_RENDERERS` map renders the real page controller for a
  pilot locale (ru/az/fr/ar) instead of the compact pilot guide.
- `layouts/site.blade.php` gives every shared page its seven-way hreflang via
  `sharedPageForRoute()`.
- `/cloud` copy for ru/az/fr/ar: `lang/<loc>/cloud-catalog.php` (page strings,
  continents, "good for", country notes, the "why this city" text). The
  controller reads it with `Lang::hasForLocale`, so fa/en/tr are unchanged.
  Location and catalogue links in a pilot locale go through `lroute()` (English
  location pages); buy links stay on `/<loc>/account/cloud-store`.
- Live config enables `shared_vps_locales` and `shared_ai_locales` for
  ru,az,fr,ar; develop keeps them empty.

9 rows: 5 replaces from reconciled live copies (live preimage + PR edits; the
live CloudCatalogController differs from develop, see the PR) and 4 adds. Live
preimages checked on the server before pinning.

Shadow render on the server (copy of the live app with these files, PHP 8.4,
array session/cache): `/cloud` and `/ai` return 200 in all seven languages with
the right lang, a 7-link switcher, 8 hreflang links and no raw keys or English
copy in ru/az/ar.

Registered as an hourly-page follow-up (no overlays). Operator hourly scope
before: a22bd28c…, after: c4acf759….

    /usr/bin/python3 -B enroll_profile.py --commit <reviewed commit>
