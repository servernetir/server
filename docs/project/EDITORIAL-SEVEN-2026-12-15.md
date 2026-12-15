# Seven-language publication, 15 December 2026

The public site supports fa, en, tr, az, ar, ru and fr. This applies to public pages and controls in future changes, including every scheduled blog and knowledge-base article. Preserve a manual translation and the requested publication time. A language fallback is not coverage.

## Running the editorial queue

The five-minute scheduler fills missing rows for published or scheduled blog and KB items. The current 701 articles and drafts were explicitly authorized as an archive. Unscheduled new private drafts stay outside the automatic queue. A new request to publish waits for the hourly publisher, which locks the post, checks seven distinct non-empty language bodies and titles, and respects the due time. News continues to use its original daily source receipt and three original editorial jobs. Their verification is unchanged. The additional four language rows are checked before the final daily publication. Unscheduled drafts do not go live.

Use php artisan content:translate-missing --all-locales --dry-run to count missing rows. A real translation run is metered. Read the private meter for attempted, completed and uncertain requests. The ledger at storage/app/private/editorial-seven/meter.db and the adjacent per-language receipts must be retained across releases. The archive uses a ten USD lifetime limit through post ID 701. New translations share three USD per Tehran calendar month. Direct manual editor previews use the monthly bucket. Existing article authorship and cover budgets are independent. There is no top-up or customer debit.

The primary is DeepSeek V4 Flash 0731 on the active ServerNet provider. Gemma 3 27B assists with failed segments. Price changes, missing usage, stale models and provider pauses are blocking conditions. A send without a final response keeps its full reservation. Never clear a sent request to retry an unknown expense. A private paused file stops new paid calls. Inspect incomplete segments, code, units and links before manual intervention. Technical text tags and hyperlinks stay in the local DOM. Model text is inserted only as text. Finished language rows become visible automatically for published posts.

## Audit and rollback

Source 46948610f4e4daf219c6b033224bfaa18a1b086f and manifest f9edfc35edd7acac27e5ff6b2191fbf5186d9efd. Run the isolated test in scripts/releases/editorial-seven-20261215 with the PHP CLI and the staged directory. Check public canonical, locale, heading, body, hreflang, schema and sitemap. Release through the pinned shared operator. Use its recorded attempt for rollback only after checking the preimages and concurrent changes. A code rollback does not remove published translations. For a content reversal, review only the created receipts, compare the exact row ID, post ID, locale, auto flag and saved revision under lock, preserve any user changes, and invalidate the affected views. Keep the metering records intact.
