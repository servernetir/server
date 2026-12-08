# SnappPay certification fixes (8 December 2026)

SnappPay's technical review asked for `isShipmentIncluded`/`isTaxIncluded` always
`true`, a Persian `category`, and a move to the new staging host
`https://api.snapppay.dev`. Source: PR #840.

Three exact replaces of files whose live preimages equal develop before #840:

- `config/snapppay.php` (default page hosts include `*.snapppay.dev`)
- `SnappPayClient.php` (access-token cache key scoped to base URL + username)
- `SnappPayCart.php` (tax folded into item amounts; Persian category)

Read-only dependencies: `SnappPayGateway.php`, `SnappPayAdmin.php`, the admin
controller and order view. No route, data or migration change. The base URL
itself is an `.env` value, switched separately with a config refresh.
Rollback restores the exact preimages.
