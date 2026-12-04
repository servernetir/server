# Laravel framework security delta — 4 December 2026

## Outcome

Build-only PR [809](https://github.com/servernetir/server/pull/809) is merged into develop as `677c6a16ba31aecdfc1e76839190715aca89ef16`. Reviewed/tested head: `97da824a950da40cda1a169d9a909026df2df76f`. Fresh develop at start: `ea4cdfb9248237588014b15743988c0178955237`. The two independent Actions runs [47377058744](https://github.com/servernetir/server/actions/runs/47377058744) and [47377070673](https://github.com/servernetir/server/actions/runs/47377070673) succeeded; Codex automated review of the exact head reported no findings. The intervening develop changes had no file overlap with the four build-only files.

Production currently remains Laravel **v13.43.0**, PHP 8.4.28, 90 installed production packages. The development lock has 97 packages, so full lock/vendor copying would introduce unrelated dependencies. The isolated candidate replaces exactly one package record with the reviewed v13.44.1 framework from PR790, keeps the 90-package graph, and passes mandatory candidate Composer audit without exception, platform compatibility and four ordinary validation fixtures. All 1,953 framework file hashes match the fresh live preimage digest. No app, customer, financial, migration, translation or analytics runtime file was changed.

## New defect and correction

The generated synthetic Composer classmap and static map in the original isolated artifact have different bytes from live. Raw replacement would discard existing optimized application class mappings. The two maps have 6,835 live entries, including 992 application entries; the verified framework subset is 1,661 entries and equals the candidate subset minus exactly two new framework mappings.

Added `scripts/framework-security-delta/reconcile_autoload.py` and focused tests, with CI exercising the real isolated before/after maps plus a synthetic application mapping. Reconciliation requires exact two-map hashes, matching framework mapping digests, no duplicates, and ordinary/static semantic equality. It adds only two verified rows while retaining existing row bytes, class name, prefixes and non-classmap sections. Eight tests passed, including PHP lint/load of the synthetic output, hash conflict, mapping drift, duplicate and mismatch rejection. The downloaded final CI artifact's ZIP digest, inner tar digest, exact 50-path inventory and all payload SHA256 values were checked independently. Its payload reproduced the prior CI build. There are two new paths and no deletions. The fixture forward transition, exact rollback and forward/rollback conflict tests also passed.

Fresh authorized **read-only in-memory** host preflight checked both live map hashes, preserved all 6,835 mappings and calculated 6,837-entry candidate postimages; PHP 8.4.28 lint passed for both using stdin, with no application database. The live classmaps themselves were not exported to Git.

| File | Live SHA256 | Computed reconciled SHA256 |
| --- | --- | --- |
| autoload_classmap.php | 8766eabf70169cc158484bb99a27a803ca519eb644d1d73a7b4a20936b6ef19d | e4cbdc39db5a1f23389c3ef9c2b23d8113d2c96b8374965c52734f162903a798 |
| autoload_static.php | 81ae23693f97f63cd4bdf2876db907df00dd1c6da623c757089f88822a97ba88 | 222f9de0f35174ea13079bfef805996eef832382359ac3033103ae6d14104116 |

Final isolated artifact [15861996907](https://github.com/servernetir/server/actions/runs/47377058744) ZIP SHA256 `c1bb076bf0be8818bf55471dadc1d2af0305f396611b3f36c0abfa72d83c6b69`, inner tar SHA256 `4dc94e12ea68ea17326628b1ec429c5d6f036e6a2f229fc88503611faa726d96`. The two **raw CI maps must not be used as live replacement bytes**. This artifact and computed postimage receipt are evidence, not an enrolled deployable production bundle.

## Remaining gate and rollback

Standing owner-delegated automation is active, but the live installed operator's supported release list has no framework/vendor profile. Its documented scope does not automatically authorize vendor install. A new exact profile, independent review/tests, verified private staging and shared release lock, exact current preimages (including absence of new files), scoped backups, coherent runtime transition, target PHP lint, FPM and worker activation, and actual HTTP/business acceptance are required. No composer update on production, no full vendor copy, no audit exception, no broad cache clear. Rollback must restore only this delta and remove only its newly added files if current hashes still match this release; a production backup/rollback has not been executed. Any subsequent live drift must stop preparation. No dependent publication was performed. No Google data or paid service was accessed.

**Git merged; candidate audit and in-memory preflight verified; production vendor not installed; production not accepted.** The private Brain work receipt returned `brain_knowledge=written`. The program lease is released in the accompanying queue update.
