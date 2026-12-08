# Cloud store: instant city pick (8 December 2026)

Owner follow-up to `cloud-store-live-city-20261206`. The live swap worked, but the
page's own script re-opened the plan step and scrolled to the wizard top after
each swap, which looked like a reload. Clicking a country also only opened its
list.

One replaced file, `cloud-store-live.js`. Its live preimage is what the first
release installed. After this release:

- the clicked city is shown as selected at once; data arrives in the background;
- the user's open step and scroll position stay as they were;
- only plans, images and the summary dim while data arrives;
- clicking a country opens its city list and picks its first sellable city.

Same read-only dependencies and rollout contract as the first release. No route,
data or cache change. Rollback restores the exact preimage.
