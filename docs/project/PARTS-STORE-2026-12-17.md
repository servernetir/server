# Parts storefront and catalog operations

The product finder accepts localized digits, generation names and part numbers. It uses a normalized index with a ten-minute lifetime. The existing catalog flush hook also drops the language index. Never cache results by arbitrary query text. Category pagination fetches a single page of cards. Generation previews load six per category. Part URLs are advertised in additional languages only when the name, summary and body are published. Recheck language links and quote URLs after changes to the site header.

The only application release is the reviewed parts-store-20261217 profile. It preserves unrelated menu changes and makes no schema or infrastructure change. The release includes the product view and catalog, search, price and navigation support. Verify the pinned checkout and profile, both pools, public price and Offer agreement, an unpriced product, filtering, pagination, missing models, a localized quote and the hardware sitemap. Site changes are reversible using the operator attempt with the existing before hashes.

## Data handling

Keep supplier rows, active catalogs, prices, manifests and receipts private. Never ship a spreadsheet, media from an unverified source, or raw supplier descriptions to the repository. The composer takes normalized model facts. An explicit platform reference links to the relevant HPE QuickSpecs. A platform family by itself is insufficient to confirm installation in every server. Retain the requested generation and any more specific model or Plus suffix when reviewing a part.

1. Reconcile products by exact identifiers and technical configuration. Keep a single page for repeated offers. Check conflicting codes against primary specifications. Validate the seven dictionaries, price units and exclusions before any writes.
2. Run the existing hardware import in plan mode, then use a new private receipt to add reviewed quote-only catalog items. Never infer availability from an external listing.
3. Independently validate owner-approved inventory and price updates using the private sales plan. Inputs use integer tomans. The local amount and rial schema must agree. Non-Persian prices use the reviewed conversion in euro cents. Items without a reference price keep their existing commercial terms. A catalog listing can be in stock with price by inquiry. The local price path is opt-in and leaves legacy EUR-only display untouched.
4. The sales tool requires an absolute app directory and private staging directory, the action, the reviewed input digest and a positive exchange rate. Apply and rollback additionally require the reviewed plan digest. Use new private directories for separate runs. Stop on input, hash or concurrent-edit conflicts. Verify after commit. Never repeat an uncertain application. Revert sales before the catalog import, then restore the application if needed. Retain both receipts.

The offline suites use synthetic records and isolated SQLite. Manual checks cover item counts, prices, language and visible offer states. Index inclusion and search position require independent evidence after crawling.

## Hardware XML after catalog expansion

The parts-speed-20261217 profile changes only the server shop controller and parts catalog service. For canonical hardware sitemap requests the public XML is kept for up to five minutes, bounded in size and compressed. A catalog flush or a site page generation change invalidates the snapshot. Query strings and other origins bypass it. The controller resolves route templates for ordinary part slugs while preserving the original URL generator for non-standard identifiers. Check XML structure, exact URL set and last-modified data against an earlier copy. Verify a conditional request with the returned ETag, a normal repeat, and a query-string bypass. Roll back this profile before rolling back parts-store-20261217 because both touch these two files.
