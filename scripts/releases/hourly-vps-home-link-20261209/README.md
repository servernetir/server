# Homepage hero hourly button to /vps/hourly (9 December 2026)

Owner request (PR 852): in the homepage first hero (VPS slide) the "hourly VPS"
button opens the hourly landing page `/vps/hourly` in the visitor's language
instead of `console.servernet.cloud/account/cloud-store?billing_mode=hourly`.

One replaced file: `pages/home.blade.php`. The live file differs from develop
(older drift kept), so the source is `reconciled/home.blade.php`: the live file
byte for byte (sha 3fc9c964…) with only the button line changed.

Registered as an hourly-page follow-up (no overlays, same rollout contract).
The hourly scope DEPENDENCIES for growth-guides, hourly-linux-guide and
seo-hourly-estimate are updated to the hashes the all-locales release installed
(checked on the server before pinning).

    /usr/bin/python3 -B enroll_profile.py --commit <reviewed commit>
