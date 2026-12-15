# Content publication regression repair and n8n language coverage

Base: `342d0a4af9d88aa58c65466adabed93b5363990f`. PR1126 merged as `930b800ef2511b81670eb6c1b380012298288071`.

Two SearchGrowthExperience tests expected content:apply-growth to publish after creating only fa/en/tr rows. The current reviewed publication policy holds new blog posts until seven distinct nonempty translations exist. The tests now verify hidden drafts, complete synthetic translations and invoke the real scheduled publisher before checking every guide card, product link, schema and sitemap. Publication dates remain unchanged. No production policy was relaxed.

On head `8c25ecbf894f0532442a2a1662d2fab49f20ea1f`, all nine PR workflows succeeded. The commercial suite ran 190 tests with 14837 assertions, no failures and one skipped test. The additional publication/translation suite passed 94 tests and 3791 assertions. Other commercial workflow suites passed 25, 30 and one test respectively. A separate isolated comparison verified the original two failures on pinned baseline and zero candidate failures. The historical comparison now requires candidate success; it no longer accepts matching known failures.

A live read-only check found the ComfyUI, Jupyter and Python reviewed guides published with all seven languages. The n8n backup/migration guide remained published with only fa/en/tr. The next batch adds complete ru/az/fr/ar versions with matching command blocks, historical test qualifications and native links to managed n8n and hourly VPS. Existing route eligibility, canonical generation and sitemap inclusion remain controlled by the live editorial services.

The current official webhook documentation uses N8N_WEBHOOK_URL and identifies WEBHOOK_URL as its older name. The previous article's exact 2.30 cutoff was not supported by the current documentation. One paragraph in each primary language is corrected to request installed-version compatibility checks rather than asserting that cutoff. The documented synthetic restoration test on 25 October using 2.30.0 remains historical evidence and is not represented as a new test. References:

- https://docs.n8n.io/hosting/configuration/configuration-examples/webhook-url/
- https://docs.n8n.io/hosting/cli-commands/
- https://docs.n8n.io/hosting/configuration/configuration-examples/encryption-key/

The fixed private CLI batch has no web route and makes no model/provider call. It acquires the existing translation queue lock, locks the article and rows, checks the reviewed source hashes and an exact fresh CMS snapshot, saves a private before-image and inserts missing translations only. It preserves publication status/date, author, existing titles, excerpts and tags. Rollback requires the exact after-snapshot and restores only this batch's rows, refusing concurrent edits. Tests exercise preview, source drift, target conflicts, command/link preservation and exact restore.

Production publication and acceptance will be appended after execution. No new schedule, resource purchase, indexing guarantee or measured traffic uplift is implied by content publication.
