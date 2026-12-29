# ServerNet dedicated CPU catalogue and auction

The application snapshot is 09b91cedf3cd6e83d5f9b3e4b7aabcd1c35ff831, based on develop at 2c59d9c601e9270d36d4b9056518d621bd169cfc. This directory contains a candidate release with nine additions, eleven replacements and twelve reconciled overlays. It grants no production authority. Recheck all before hashes at enrollment and again before installation. If any drift, rebuild the affected source reconciliation and retest. Use the existing locked release operator with backups and the corresponding rollback plan. No schema change is required.

## Catalogue and sales

The dedicated menu and country pages use the existing URLs. The budget and provider pages link to those country pages and preview the auction. The new route is /dedicated/auction with seven languages. It has a read-only JSON view at ?feed=1. The existing /gpu#gpu-dedicated entry retains the independent GPU contract and visibility checks.

The background catalogue job is cloud:robot-auction. Refreshes are serialized and rate-limited across visitors. Auction offers expire after 90 seconds, standard quotes after 360 seconds. Watch lists, comparisons and observed price alerts are local to the browser. The open page is required for alerts.

Pricing reads the existing Hetzner remittance fee and cloud markup, the primary IPv4 cost and the current EUR rate. Use the greater of the monthly cost and 745 hours of cost as the rolling rental reserve, as in the existing dedicated GPU catalogue. Use the greater of the supplier gross and the net plus the configured remittance fee. There is one markup and one first-invoice setup fee. Invoice tax is separately calculated by the store. A changed pricing proof invalidates the displayed offer.

The CPU order setting robot_cpu_orders_enabled is off by default. Keep the existing GPU purchase gate unchanged. Require preflight, exact identity and product eligibility, fresh inventory, wallet credit and customer consent before paid CPU sales. Receipt polling via cloud:robot-receipts never submits a new purchase. A lost submission receipt requires operator reconciliation. Unresolved receipts are flagged after 24 hours. Closing the storefront does not stop reconciliation of existing receipts. A previous claim on a relisted machine prevents a second debit. Reconcile any pending machine before disabling purchase processing or rolling back. Never replay an unknown result. A refund requires proof of non-allocation. Verify expiry, supplier cancellation, actual host identity, operating system and end-user panel access in a separately authorized paid pilot.

## Evidence and acceptance

The isolated application suite passed 65 tests with 5125 assertions. The isolated copy with production source overlays passed the 21 new tests with 875 assertions. The checks include seven-language content, route precedence, the exact invoice, duplicate consent, fee changes, late cancellation, one wallet reversal, and a lost supplier response. A separate isolated handover test used simulated server access to confirm installation, activation and the billing start. Two supplier simulations with test=true returned 201, one per CPU order type. There was no live debit or paid order.

Before enabling sales, check all seven public pages, the menu on desktop and mobile, the sitemap, country links, absence of stale or purchase-cost data in JSON, GPU gate, receipt processing and customer checkout. A simulation cannot establish machine delivery. Production enrollment, activation and HTTP acceptance remain pending.
