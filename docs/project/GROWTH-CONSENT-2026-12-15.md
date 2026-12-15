# Product context in additional storefront languages

Follow-up to SEARCH-CTA-2026-12-15.md. Base develop: `3c999111e4a5c213a9355a03ef7d878e421ad9b4`.

Live acceptance of the earlier release explicitly excluded full context attribution on Russian, Azerbaijani, French and Arabic storefronts: their existing consent UI loaded CTA tracking after acceptance but did not include the context helper. Include the same local helper inside that existing guarded consent block. Primary storefronts keep their existing head inclusion. No extra GTM container, consent category or visitor identifier is added.

The helper now checks the existing tab-scoped affirmative preference at each read, write and account-link decoration for those four public storefronts. Unknown choice, decline, GPC, DNT and query-bearing public routes do not persist or forward product context. The same-origin local helper itself makes no analytics requests. Accepted consent enables the existing public path/action/placement context. Revocation clears only this helper's acquisition record, and a later click removes its three previously decorated parameters while preserving plan and other order parameters. The existing analytics consent withdrawal and reload remain in place.

The shared checkout and purchase semantics are unchanged. Public product CTAs are not purchases; a GPU request is not a fabricated checkout. No billing, authentication, provider, schema or Google account configuration is changed.

Tests run both real JavaScript files together with synthetic DOM and storage. They cover all four languages from unknown choice through decline, acceptance, a single GTM loader, forwarding, withdrawal and reuse of the formerly decorated link. Saved acceptance, blocked privacy signals, query privacy and the existing seven-language journeys are covered separately. Live acceptance must verify the helper on the four storefronts and a consented route into the console without submitting an order.

The existing authorized Google reporting connection returned recent product CTA counts through the Realtime API. Realtime event-name counts are aggregate evidence; they cannot prove the identity of a test click or the event-scoped source-page parameters. Google does not expose event-scoped custom dimensions through Realtime. Use processed event reports for those fields, and do not infer a complete conversion funnel from aggregate counts. Reference: https://developers.google.com/analytics/devguides/reporting/data/v1/realtime-api-schema

Publication uses three exact replacements, verified live preimages, the trusted release executor, backups and bounded activation of the one changed Blade partial. Register source, manifest, CI, activation, HTTP and browser results separately after execution.
