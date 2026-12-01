# Public Jalali converter quality — exact source capsule

Source: `c00e14bd310a7c88f1615f73f0e365a89b66fe82` (merged PR #601). Three destinations, in order:
the converter Blade view (single exact replacement), the public editorial
data and the public catalog config (each a single uniquely reversible
`jalali-converter` block overlay). All other live entries are preserved.

The two historical preimages are regular public repository blobs
`9f23213c4ab6b4e7872505b7bfac021e379ae81b` (editorial data) and
`59cfc0726bb7de4a92ba8c2c9da989a9df161c07` (catalog); the checked
Blade preimage is blob `d4cd1f3b3e731297e2d64b62b2bf6764d1e4879b`.
No production source snapshots, customer data or executable payloads are
included in this capsule. It does not activate any staged language or
change routing, payments, provider, feature flags, the DB or global caching.

Use the current trusted shared operator and its exact enrolled profile,
fresh preflight, existing owner-delegated/signed authorization, locks,
private preimage backup and journal. Verify both scoped JSON/PHP sources
and the compiled Blade source before install. After installation, check
the three live storefront locale pages: one canonical, the truthful
localized title/description, four visible FAQs and matching JSON-LD,
valid dates in both directions, invalid dates rejected and no stale result.
Keep unchanged gates. A source receipt alone is not public acceptance.

See [quality change](../../../docs/project/JALALI-CONVERTER-SEARCH-QUALITY-2026-12-02.md).
