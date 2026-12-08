# Hourly VPS page in every site language (8 December 2026)

Owner request: show /vps/hourly correctly in all site languages, as it already
is in English and Turkish.

- `/ru`, `/az`, `/fr`, `/ar` + `/vps/hourly` render the real hourly page
  (international market "shared full page"), replacing the compact pilot guide
  for ru/az and the 404 for fr/ar. Links, menus and sign-in hand off to English
  exactly like the shared homepages.
- All seven hourly pages list each other in hreflang; sitemap and published
  path checks include them.
- Inline page copy (Linux/SSH guide, cost estimate, anchors, growth guides) and
  `config/growth.php` link titles gain ru/az/fr/ar text. The live growth.php
  differed from develop only by those translations (checked on the server).

Ten replaced files. Live-drift files (InternationalMarket without the crypto
page, AppServiceProvider with the IranSalesVisibility fallback, the CRLF site
layout, the live config with fr/ar home-only, the reconciled page Blade) come
from `reconciled/`, each reconstructed byte-exact from production first.

No overlays. Only `hourly_vps_page_scope.py` changes in the operator, plus one
new profile. After this release the hourly scope DEPENDENCIES entries for
growth-guides, hourly-linux-guide and seo-hourly-estimate are stale: a later
hourly follow-up must update them to this release's hashes.

    /usr/bin/python3 -B enroll_profile.py --commit <reviewed commit>
