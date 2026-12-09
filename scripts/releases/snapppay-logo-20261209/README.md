# SnappPay official logo on the invoice payment card (9 December 2026)

Owner-supplied official SnappPay mark (square "Snapp! Pay"), wrapped in a white
background with padding, replaces the wide homepage logotype that looked broken
in the 40px badge. Rows (asset first):

- `assets/img/snapppay-mark.svg` (add; new versioned name so cached copies of the
  old logotype are not reused)
- `account/invoice.blade.php` (overlay; one exact edit of the live template's
  SnappPay `<img>` src). Other live template differences are untouched.

No route, data or payment change. Rollback restores the exact preimage.
