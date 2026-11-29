# RU/AZ staged localization — metadata review only

Pinned, tested source: `2a7e0f10246831d72e2bc91ef0dd0aacffc9045c` (`develop`).
This proposal lists exactly 31 runtime files: 28 absent-only translation
dictionaries for ru and az, the new InternationalMarket class, a one-anchor
reversible overlay for the shared live header, and the market header. The
class is deliberately compatible with old compiled views and installed before
both dependent headers. It does not activate new checkout routes or alter
locale eligibility, prices, configuration, data, schema or provider state.

A read-only preflight on 29 November 2026 observed the 28 files absent, both
language directories present, and all three preimage hashes matching the
preceding shared-site rollout. The proposed header hash was computed on the
host in memory, using the exact observed unique anchor and verifying reverse
reconstruction; no live file was written. The established release locks,
fresh preimage and absence checks, lint, backup, independent signature and
HTTP acceptance are still required. Observation does not guarantee the state
has not changed since the preflight.

This metadata alone does not enroll the release. Its separately reviewed
`localization-ru-az-stage-profile.json` is an exact enrollment in the source
of the owner-operated executor; the trusted executor version still has to be
installed independently by the production operator.
`deployment_authorized` is false; no Git merge, metadata review or SSH command
approval substitutes for scope review and the owner's per-attempt signature.
No runtime files may be installed through an alternative transport because an
enrollment is not yet installed. Use only the reviewed executor to assemble
and prepare the immutable capsule.

After any authorized installation and activation, verify all twelve RU/AZ
pilot pages, fa/en/tr paths, exact product-context switcher links in both
directions, unavailable route absence, canonical/hreflang, and localized page
cache freshness. Neither full seven-language page parity nor purchase
activation follows from this staged package. Roll back only this release's
exact files under a separately signed rollback plan if required.
