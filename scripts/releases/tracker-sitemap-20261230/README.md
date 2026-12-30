# Persian sitemap coverage

The bounded site check exposed two missing canonical product pages. Publish the Persian storage and CDN routes exactly once and keep account pages and translated aliases out of the index. The same product section must cover both URLs. No changes to checkout or provisioning.

This supplement to #1422 uses the reviewed source and production file digests in the manifest. The only application destination is SiteController.php. The isolated sitemap and cache suites passed 13 tests and 2,763 assertions. The live candidate passed PHP syntax validation. Keep the existing gate rules. Verify the complete sitemap, product partition and a limited gate after activation. For rollback use the shared operator's retained preimage for this attempt and the matching before-phase activation.
