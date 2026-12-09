# All languages: switcher, /gpu and the console cloud store (9 December 2026)

Owner request (PR 875): the top language switcher must list all seven site
languages like the homepage. First priority: `/gpu` and the console cloud store
(`/account/cloud-store`) in all seven languages; the rest of the site later.

- Switcher: pilot routes are named after their page (`international.ar.hourly`),
  so `InternationalMarket::switcher()` missed them and `/ar/vps/hourly` showed
  only fa/en/tr. They are now mapped to their page.
- `/gpu` is a shared full page in ru/az/fr/ar (`shared_gpu_locales`).
- Console store: `/{ru,az,fr,ar}/account/cloud-store` (`console_store_locales`),
  browse page in that language; ordering, sign-in and other links use English.
  New dictionaries `cloud-store.php` and `gpu-alternatives.php` for ru/az/fr/ar.

17 rows: 9 replaces from reconciled live copies (live preimage + PR edits) and
8 adds. Live preimages checked on the server before pinning.

Verified before release by a shadow render on the server (copy of the live app,
these files swapped in, PHP 8.4, array session/cache): `/gpu` in all seven
languages, `/ar/vps/hourly`, and the console store in all seven languages
(guest) return 200 with the right lang/dir, a 7-link switcher, no raw
translation keys and no English-only text on the Arabic pages. Country links
stay on `/ar/account/cloud-store?location=…`; the order form posts to
`/en/account/cloud-store/continue`. `servernet.cloud/ru/account/cloud-store`
redirects 301 to the console.

Registered as an hourly-page follow-up (no overlays). Operator hourly scope
before: 84b3b513…, after: a1e7f9ca….

    /usr/bin/python3 -B enroll_profile.py --commit <reviewed commit>
