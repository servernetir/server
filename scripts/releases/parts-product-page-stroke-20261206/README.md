# Parts product page: uniform card stroke (6 December 2026)

This is an owner-requested follow-up to `parts-product-page-20261206`. The
owner reported that the glow cards lit up only at the corners. In this release
they get a complete, uniform, hue-matched stroke instead.

It contains exactly two replaced files:

- `part-v2.css`
- `part-detail.blade.php` (only the CSS cache key changes, to `-2`)

Both live preimages equal what the first release installed.

Source: 788bd255b6982a7788b8290fd2520ca65fe9aad7, [PR #835](https://github.com/servernetir/server/pull/835).
Base: 5293b98f07cb6328c8988b6d3e4ccf233ba7e084.

The release uses the same read-only dependency checks and the same rollout
contract as the first release. It makes no route, controller, data or cache
change. Rollback restores the two exact preimages.
