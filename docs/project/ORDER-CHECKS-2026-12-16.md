# Verification and payment information on product pages

Public search scope for 16 December 2026. Base develop 6ec6abe3e27834d4cb178d68930f8c1b41dd6016. Product source ec6f0e1526f3d0cf73137c19779b889a88a836c1. Release metadata 6f4dcdf05f8d9218d3e6fa1bf1921144e02a83d2. This change uses the existing product URLs and does not launch a paid campaign.

## Customer guidance

The question about “No KYC” is answered in context. An eligible international order without a routine ID upload still requires contact information, and extra checks can apply. The Persian signup verifies identity. Orders in Iran require Shahkar. Dedicated GPU servers have an additional eligibility check. The Windows hosting copy covers the Iran requirement explicitly. Showing an invoice option for USDT does not change any of these conditions. Recheck the copy when eligibility, signup, payment visibility or available locations change.

The shared section appears in the cloud VPS, hourly VPS, GPU, managed n8n and AI pages, plus Linux, WordPress, WooCommerce, Python, email, backup and Windows hosting. Direct links use the current language and lead to contact and a relevant product. Keep existing titles, price sources, canonicals, language alternates, consent and ordering behavior. No sales gates, financial data, infrastructure configuration or tracking settings change.

## Verification and release

Run ProductOrderChecksTest and the related commerce, hourly, menu and localization suites. InternationalMarketSharedHourlyTest now supplies a synthetic, in-stock, priced German plan because the range input only exists when a plan can be selected. The empty-catalog test remains separate. Four international versions of the cloud and AI pages use a newer renderer in production. Test those translated partials in isolation where the repository has no full renderer, then check every actual URL, language, canonical, answer and link over HTTPS.

Use the reviewed order-checks-20261216 profile. Seven new dictionaries and one new partial must precede the six insertions. Each insertion preserves the other live edits. Reject drift and check the compiled views in both pools. Restore only via the same release attempt with the existing backup and hash guards, then activate the before phase and repeat HTTP checks. A repository merge alone does not establish publication.

Compare settled Search Console data by page and language for the 28 days before and after the change, excluding publication day. Keep document-upload, identity-check, card-free payment and hourly pricing searches distinct. Check product clicks and checkout starts without inferring completed sales from rank alone.
