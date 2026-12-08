# Cloud store: live country/city switch (6 December 2026)

Owner request: clicking a city on `/account/cloud-store` must not reload the page.
After this release the click fetches the same server-rendered URL and swaps only
`#cvb-live`. The address is updated with `history.pushState`, and back/forward
work. Any failure falls back to a normal navigation.

Rows (assets first, Blade last):

- `cloud-store-live.js` (add)
- `cloud-store-experience.js` (replace; becomes re-mountable after a swap)
- `choice-hints.js` (replace; looks up the live form each time)
- `panel.css` (overlay; appends the busy/pending styles)
- `account/cloud-store.blade.php` (overlay; wraps the page in `#cvb-live` and loads the script)

The live Blade and CSS differ from develop, so they are exact one-time string
overlays on the live preimages. Controller, routes, layout, globe and the location
partial are read-only dependencies. No data, route or cache change.

Source: PR #838.
