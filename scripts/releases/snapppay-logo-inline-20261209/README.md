# SnappPay official logo, inlined in the invoice card (9 December 2026)

Replaces `snapppay-logo-20261209`, which could not be prepared: the executor
only installs `.css`/`.js` under `public_html/assets/`, so the new `.svg` asset
row was refused (`invalid_transaction_scope`) before anything was written.

One row: an exact overlay edit of the live invoice template that swaps the
SnappPay `<img>` (old wide logotype) for the owner-supplied official square mark,
inlined as SVG with a white background and padding. Other live template
differences are untouched. No asset, route, data or payment change.
Rollback restores the exact preimage.
