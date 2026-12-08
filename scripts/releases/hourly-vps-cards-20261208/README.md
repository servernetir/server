# Hourly VPS page: slider value and compact cards (8 December 2026)

Owner follow-up to `hourly-vps-store-20261208` (PR 846, approved by the owner).

- The separate "duration" number box is gone. The hour count rides on the range
  slider as a bubble and grows while dragging.
- Cheapest-per-country cards show the plan name beside the location, a small
  "compare" pill under it, no CPU-kind line, and a centered price.

Ten replaced files, each preimage being exactly what the first release
installed (verified on the server before pinning): `hourly-explorer.js`, the
calculator partial, seven `lang/*/hourly.php` dictionaries, and the page Blade.
The Blade source is `reconciled/vps-hourly.blade.php`, the first release's
reconciled copy (live drift kept: IranSalesVisibility cross link, no
crypto-hosting include) with the PR 846 diff applied.

No overlays, same read-only dependencies and rollout contract. Only
`hourly_vps_page_scope.py` changes in the operator, plus one new profile.

    /usr/bin/python3 -B enroll_profile.py --commit <reviewed commit>
