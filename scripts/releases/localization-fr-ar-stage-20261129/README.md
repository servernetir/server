# FR/AR staged localization — metadata review only

Pinned, tested source: `2a7e0f10246831d72e2bc91ef0dd0aacffc9045c` (`develop`).
Exactly 28 absent-only Laravel dictionaries, 14 each for fr/ar. A read-only
preflight on 29 November 2026 observed both destination locale directories
absent. Their explicit owner-operated provisioning and normal permissions
must be confirmed separately before preparation. The existing release
executor does not create missing destination directories.

This metadata proposal cannot enroll the release by itself. Its separately
reviewed `localization-fr-ar-stage-profile.json` is an exact enrollment in the
executor source; the production operator must install that trusted version.
The metadata cannot authorize installation,
and it does not activate French or Arabic routes, switcher, hreflang, sitemap,
checkout, customer eligibility, currency, configuration or payment. A
separately reviewed release-specific enrollment, immutable capsule,
preflight under locks, independent owner signature, installation, and
separate acceptance are mandatory. Never overwrite an unexpected existing
file or modify a release profile in production to bypass the review.
