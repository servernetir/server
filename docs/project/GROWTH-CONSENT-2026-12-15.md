# Product context in additional storefront languages

Follow-up to SEARCH-CTA-2026-12-15.md. Base develop: `3c999111e4a5c213a9355a03ef7d878e421ad9b4`.

Live acceptance of the earlier release explicitly excluded full context attribution on Russian, Azerbaijani, French and Arabic storefronts: their existing consent UI loaded CTA tracking after acceptance but did not include the context helper. Include the same local helper inside that existing guarded consent block. Primary storefronts keep their existing head inclusion. No extra GTM container, consent category or visitor identifier is added.

The helper now checks the existing tab-scoped affirmative preference at each read, write and account-link decoration for those four public storefronts. Unknown choice, decline, GPC, DNT and query-bearing public routes do not persist or forward product context. The same-origin local helper itself makes no analytics requests. Accepted consent enables the existing public path/action/placement context. Revocation clears only this helper's acquisition record, and a later click removes its three previously decorated parameters while preserving plan and other order parameters. The existing analytics consent withdrawal and reload remain in place.

The shared checkout and purchase semantics are unchanged. Public product CTAs are not purchases; a GPU request is not a fabricated checkout. No billing, authentication, provider, schema or Google account configuration is changed.

Tests run both real JavaScript files together with synthetic DOM and storage. They cover all four languages from unknown choice through decline, acceptance, a single GTM loader, forwarding, withdrawal and reuse of the formerly decorated link. Saved acceptance, blocked privacy signals, query privacy and the existing seven-language journeys are covered separately. Live acceptance must verify the helper on the four storefronts and a consented route into the console without submitting an order.

The existing authorized Google reporting connection returned recent product CTA counts through the Realtime API. Realtime event-name counts are aggregate evidence; they cannot prove the identity of a test click or the event-scoped source-page parameters. Google does not expose event-scoped custom dimensions through Realtime. Use processed event reports for those fields, and do not infer a complete conversion funnel from aggregate counts. Reference: https://developers.google.com/analytics/devguides/reporting/data/v1/realtime-api-schema

Publication uses three exact replacements, verified live preimages, the trusted release executor, backups and bounded activation of the one changed Blade partial. Register source, manifest, CI, activation, HTTP and browser results separately after execution.

## Verified publication

PR1123 merged as `8588c962a86541a5e23277d4dad42e9d7d152fe9`. Source: `32e95cafddc63fdc6a2c7e08557dc1bbf45a4452`; manifest: `e3825f8cd5c54eabdb3f32d7ea659a7498eeaa38`; reviewed profile and operator: `60115e4cb8f82f0c646aba094255be0023b9430d`; baseline-comparison head: `cc2a61ac924a36a268d787b3c0c3f53a8c006dbe`.

The three-file attempt `growth-consent-20261215-f9d2094f25ff7986d89c02a9` was installed with preimage checks and backup. Bounded activation verified all three file hashes and compiled the one changed partial in both observed application FPM pools. General cache was not flushed. The twelve public AI, GPU and hourly VPS routes in ru, az, fr and ar returned 200 with the helper, CTA script and existing consent controls. Served JavaScript digests matched the manifest.

Real browser acceptance on the French hourly VPS page observed zero GTM scripts before acceptance and one after acceptance. An order-link navigation reached the existing English console fallback with the French source path, order action and store placement intact. No order was submitted. Returning to the product page and withdrawing consent reloaded it with zero GTM scripts. Browser auto-translation changed visible button labels during testing; source route and emitted context retained French.

Local executor verification: 440 tests successful, plus the paired consent/context tests for four locales, existing seven-language journeys and existing consent/CTA cases. The commercial SEO suite has two existing content-publication failures. The dedicated baseline comparison ran the same full suite against the unchanged PR base `2a916be1ca787aa5830599bca70b31def91729c7` and candidate, verified identical failure names and normalized failure text, and succeeded. The original failing SEO check remains visible; it is not reported as passing. The two failures concern practical-guide article counts and the synthetic Python article publication route and require a separate fixture/publication-policy follow-up.

The native Google connection returned recent product CTA counts and confirmed registration of source_page, content_language, cta_action and cta_placement. A processed report for 12–14 December returned populated fields for existing public CTA events. This verifies the established collection mapping, not processed reception of the newly published four-language events. That last check remains in the existing scheduled evaluation after data processing.

Rollback this three-file attempt before rolling back either earlier search-CTA attempt, with each attempt's own current-hash guard and backup. The Google account, billing, provider resources, customer data and application schedule were unchanged.
