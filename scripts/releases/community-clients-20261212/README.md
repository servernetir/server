# Community client and short-hostname release — 12 December 2026

This release publishes official Fluxer client download links, a responsive single-plan banner, explicit customer entry points, and the monotonic `dcN.servernet.cloud` hostname allocator for new managed instances.

## Exact production scope

The signed manifest contains nine destinations:
- Two public copies of the community CSS asset.
- One new `CommunityHostnameAllocator` PHP class.
- Exact overlays for the live DNS client, Nginx Proxy Manager client, provisioning delivery service, community config and customer cloud-server view.
- One replacement of the public Persian community page.

There are no migrations, new routes, billing changes, customer data changes, or changes to existing service hostnames. Existing VPS and community hostnames remain untouched. The allocator uses the existing settings table with a database-locked monotonic counter, a distributed allocation lock, and exact Cloudflare/NPM collision checks. Provider unavailability does not consume a hostname number.

## Source and live reconciliation

Source commit: `e2ba7b39bb49ecfa86c78884111577e435183761`.

Five production-only files are updated through single exact overlays. Each overlay has a pinned live preimage, a single unique anchor, and a verified proposed hash. The NPM and Cloudflare files are not wholesale replaced because their live copies contain unrelated production changes. The customer cloud-server view is also updated with one narrow overlay to preserve unrelated live fixes.

The public community page and stylesheet were compared against the live copies. The only changes in those files are the intended client-download and starter-banner additions. The CSS is installed to both the Laravel public asset path and the effective cPanel webroot.

## Validation

- Application CI covers the official client links, the single-plan banner, hostname collision skipping, monotonic sequence and idempotent retry.
- The release operator validates all nine rows, all five overlay anchors and every live preimage while holding its existing shared locks.
- The allocator does not expose customer credentials in hostnames. Existing services keep their existing public addresses.

## Installation

1. Merge this release profile and operator integration through the normal PR to `develop`.
2. Run `enroll_profile.py --commit OPERATOR_COMMIT` in the owner-delegated release channel. It must preserve every existing operator file, profile and owner-policy module.
3. Run the exact release operator `prepare` and `apply` operations for `community-clients-20261212`.
4. Verify all nine destination hashes, Blade activation, CSS delivery, the public page, customer-panel links, and a test provisioning reservation without creating a paid order.

Do not change existing DNS records or rename service 1236 as part of this release. A later migration can add a short alias after the Fluxer canonical-domain and compatibility behavior has been separately verified.

## Rollback

Use the installed release operator and this release's private backup. Rollback restores only the exact preimages and removes only the newly added allocator file if its after-image still matches. The owner-policy files, other services, DNS records, paid orders and existing customer hostnames are outside this release's rollback scope.
