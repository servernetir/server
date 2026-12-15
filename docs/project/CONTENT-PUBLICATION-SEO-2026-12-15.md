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

## Production acceptance

PR1127 merged as `aaa163003f67282f3106606eb1fafff0f37b4c71`. Reviewed head: `347e8aeb7037851e30c441757c5a4e27c5595be3`. All nine PR workflows succeeded, including localization coverage with 245 real-template tests and 53428 assertions. The commercial suite again completed 190 tests without failures, with one existing skip; the publication suite passed 94 tests, and the fixed CMS operation passed two tests with 62 assertions. The other commercial verification suites also passed.

The batch reuses the existing reviewed four-language overlay rather than replacing that review with parallel copy. Its source fingerprint and one corrected webhook paragraph were reconciled with the primary source. Commands, complete HTML structure, technology tags, historical qualifications and native product links remain intact. The corrected primary and overlay resource files are registered in Git; this CMS operation does not replace runtime source files.

Three CLI-only files were staged privately outside the application and public webroot under the deployment-backup area, with SHA-256 verification before execution. Runtime PHP/Blade files were unchanged, so no FPM activation or OPcache reset was required. Private stage: `content-n8n-translations-20261215-r2`.

- Batch.php: `4ac2b8fa9215759efcb9ed0673599478aa4675205fff56aa4246e9fe9a93aefa`
- copy.json: `3add20344f91234e2d8cf06203994bc7c4c437bf51469eb2840660e9ca4c4237`
- run.php: `bc73ae151bc944cdbc344cc770a0bb89cab4198148627aa2f2bd91cf3fbc95f1`

Fresh CMS before-snapshot: `50f3b5bba9e76abe86656f721d3662ee06e94a785c79cffe0c0a216c3b49a64a`; after-snapshot: `608bab8dc7284d281f0e6d02e746cf20d5a68a4ef17a90baae6da3a099faf937`. The locked transaction inserted four translations and corrected one paragraph in each primary language. The private receipt includes the three original source rows. Readback reproduced the entire original article metadata with the original translation rows and verified the after-snapshot, all reviewed fields and seven-language completeness. Publication remains 25 October 2026; no author or publication date was rewritten.

Before publication the four added article URLs returned 404. After publication all seven article URLs returned 200, with one H1, the native HTML language, a self-canonical URL, seven hreflang alternatives, BlogPosting schema, copyable export commands and indexable robots directives. All seven URLs appear in the live blog sitemap. The four localized n8n product pages return 200 and link back to the new native guide; each guide links to its corresponding product.

Real Chrome acceptance displayed the Arabic article in RTL with both command blocks in LTR. Following the article's managed-n8n link reached the Arabic product; the backup-checklist link returned to the article. Its language switch reached the French version with the reviewed native title. The shared category labels still display some English terms in the Arabic template; this observation was not silently treated as a full-site localization-completion claim.

The existing Tuesday SEO evaluation was updated with the repaired-test status and the new language publication date. Its schedule, Tehran timezone, read-only scope and 29 December / 12 January checkpoints remain unchanged. Sitemap discovery and indexability do not establish Google indexing or a measured traffic improvement.

Rollback uses the same fixed private runner with `rollback` and the recorded exact after-snapshot. It refuses intervening edits, removes only the four inserted rows and restores the three original source rows from its private receipt. Exact rollback was exercised against the isolated database, not against live content after successful acceptance.
