# Production dependency reconciliation — 21 December 2026 UTC

Task SEC-framework-vendor. Base develop `73efc1825d443af1748303eceadd071b7de91e73`. Lease commit `2ab08cadba8b20bb0e50603bb1b9c00d596e2af1`.

## Fresh evidence and decision

The production baseline materially changed since the 20 December rehearsal. The authorized read-only inventory reports 93 runtime packages rather than 90; production composer.lock SHA256 is `6b254e8321955938adf7b4785eb304d641b23bd36ebeced4d56938718fdf42f2`. Installed.json and lock match all 93 package names, versions and source references. Laravel's source VERSION constant is 13.48.0 and both package records pin upstream `f0d2a18ff7f856fc4b7a3a902af1829aa1b5c29f`. Develop's 101-runtime-package lock is still Laravel 13.46.0 (blob `36fbc64abe4088b1f19f681bdadde0567974c752`).

Independent upstream Git blob comparison at the immutable v13.48.0 release reference matched all three sampled source files: Application.php (`522415e73e0ae3f28acc7cf561556e2cf3b289ce`), TrustProxies.php (`716792809760f376d854e5576ce3e7a0a760a558`), and ValidatesAttributes.php (`9d0ea81cbb0c56607443c4f68d0a290ec5b0fc3e`). See [official Laravel releases](https://github.com/laravel/framework/releases) (13.48.0, 16 December) and [9 December advisory](https://github.com/laravel/framework/security/advisories/GHSA-mgcq-m6gm-6rf9) (patched 13.x version >=13.46.0). This establishes sampled source provenance, not a full package audit or complete activation receipt.

Fresh observed SHA256:
- vendor/composer/installed.json: `9607673d03153befb1fcda544586958f8a2b02f6298042f2dc85454e8a7fda2a`
- vendor/composer/autoload_classmap.php: `d99dea48302ff9f08f6e9bcd390ef183ac9830ebf682051ea98e1b29ee57d6df`
- vendor/composer/autoload_static.php: `1398754fcdd7fff1bcfa8a710095c7c89a21f717ca792908a55eb6a36739b467`
- vendor/autoload.php: `f7bdb06b0380cec2cb5b051b15c31f60beb4768d325a4a81fc509a8ac63f4439`
- Laravel Application.php: `50274c83a54f9af56ba2d6618d3cc25374dc88591776977b25fba79f957d05fd`

All four read-only public HTTP checks returned 200: website /up, console /up, /en/vps/hourly and /fr/gpu. This is reachability, not proof of purchase, worker activation or full behavioral acceptance.

## Stop the stale candidate, retain the evidence

[PR971](https://github.com/servernetir/server/pull/971) remains open/draft at `970ef6dad68ddf1234668ce03ce0667a31a17088`. Its 92-package 13.46.0 artifact and 90-package preimage are superseded by the observed 93-package 13.48.0 production state. Do not prepare/apply that artifact, downgrade the framework, retry the former preimage gate or reinterpret prior CI as acceptance of the newer lock. The old PR and receipts are preserved for provenance. No production modification, rollback or new build was attempted in this run.

Next: obtain the exact authorized release provenance/receipt and approved exact-lock artifact for the observed 93-package production state; reconcile its records with the 101-package development scope in isolation. Fresh full locked audit, platform requirements, complete package/preimage and autoload checks, compatibility/behavior CI, reviewed profile and any necessary activation/HTTP acceptance remain required before dependent deployments. Do not rebuild on production or copy live vendor back blindly. No production installation or acceptance attributed to this run. No new spend, financial mutations, translation overlap or Google data operations. Rollback: no production change to reverse; superseding this reconciliation requires fresh evidence, not restoring an obsolete vendor.

Private Brain: not written because the current authorized inventory did not identify a specific Brain target.
