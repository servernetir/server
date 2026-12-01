# Seven-language dictionary release — 2 December 2026 (Tehran)

Scope only, not an installed release or a change to any enabled locale.

- Source PR [#608](https://github.com/servernetir/server/pull/608) passed all ten PR workflows (including exact localization coverage, security and the public market browser renderer) and merged as `6fd5c124ad16c512fc6b3974e77655653e51e06d`. Pinned tested source: `69768914fe8c631dabbb106717a989d43d6e5689`.
- The 494 source dictionary blobs were compared byte-for-byte to the pinned Git tree. All seven locales have 8,312 shared leaves in 70 groups. The four locale-specific pilot files are deliberately outside the shared reference.
- Against the live four additional-language directories: 63 files already match exactly, 212 destinations are absent and 5 present preimages differ in reviewed home translation groups. Seven disjoint 31-file manifests cover the latter 217.
- Manifest 08 contains eight exact existing-language replacements (previously reviewed), plus three narrowly reversible UI overlays (English 3 edits, Persian 8 edits, Turkish 6 edits). The known live preimages were freshly rechecked and each full reverse reconstruction was verified without a live write. These retain all unrelated live text, including independently installed corrections. The intended new values are in the pinned source.
- Every manifest is data only: fixed source, destination, operation, before and after SHA-256, with `deployment_authorized:false`. No routes, config, DB, flags, admin, billing logic, eligibility, or prices change. The 212 additions require existing owned parent directories, rechecked by the operator; no creation of runtime directories is requested.
- Independent enrollment in the trusted executor with its full offline CI, fresh exact live preimages, locks, PHP lint, private backup and journal are mandatory before install. The standing delegated owner policy is unchanged.
- Verify every installed destination and the unchanged language route gates independently. Source dictionary availability is not equivalent to full public/customer page, dynamic content or route coverage. The existing RU/AZ pilot URLs must remain available, and FR/AR must remain unpublished until the shared templates, routes and every dependency pass their own acceptance.

See [batch 92 coverage](INTERNATIONAL-GROWTH-BATCH-92-UI-COMPLETION-2026-12-02.md).
