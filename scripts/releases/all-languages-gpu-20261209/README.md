# All languages in the switcher + /gpu in seven languages (9 December 2026)

Owner request (PR 875): the top language switcher must list all seven site
languages on every shared page, like the homepage. On `/ar/vps/hourly` it showed
only fa/en/tr because pilot routes are named after their page
(`international.ar.hourly`) and `InternationalMarket::switcher()` did not map
them. `/gpu` also becomes a shared full page in ru/az/fr/ar.

Five replaced files, all reconciled live copies (live preimage + PR edits):

| file | live before | change |
|---|---|---|
| app/Support/InternationalMarket.php | 890e0dce… | switcher maps pilot route names; `gpu` in SHARED_PAGES + its key check |
| app/Http/Controllers/InternationalMarketController.php | bbdfffc4… | shared `gpu` renders GpuController |
| config/international-market.php | 2adee62c… | `shared_gpu_locales` = ru, az, fr, ar |
| resources/views/layouts/site.blade.php | d6ad775d… (CRLF kept) | hreflang for gpu/en.gpu/tr.gpu |
| resources/views/pages/gpu.blade.php | 8febc097… | ru/az/fr/ar decision-guide copy, RTL arrow |

Verified before release by a shadow render on the server (copy of the live app,
these five files swapped in, PHP 8.4, array session/cache): `/gpu` in all seven
languages 200 with correct lang/dir, 7-link switcher, 7-way hreflang, no raw
translation keys and no English-only text in the Arabic page; `/ar/vps/hourly`
and `/ru/vps/hourly` switchers list all seven. Ordering posts to `/en/gpu/order`.

Registered as an hourly-page follow-up (no overlays). Operator hourly scope
before: 84b3b513…, after: 55724b48….

    /usr/bin/python3 -B enroll_profile.py --commit <reviewed commit>
