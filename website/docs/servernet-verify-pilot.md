# ServerNet Verify · managed pilot

The existing /identity-api URL remains the Persian inquiry product. English, Turkish, Russian, Azerbaijani, French and Arabic equivalents present Verify. Persian has a separate hreflang set. Localized legacy docs and terms redirect to Persian. The existing machine API and existing token revocation are unchanged. Existing customers can continue to manage Iranian applications in the Persian console.

## Intake
The CTA opens the authenticated ticket form with an allowlisted locale. Non-Turkish pilot languages use the English console shell with a localized form. The controller validates brand, URL, destination countries, channel, forecast volume and consent flow. It assigns a normal priority sales ticket through the existing notification path. Do not collect codes, recipient lists, credentials or sensitive documents. Never treat a ticket as permission to send traffic or charge the wallet.

## Manual review
1. Review the customer, brand authorization, allowed use, geographic eligibility and contractual scope for a managed service. Use ServerNet administration only. No raw AWS access or resale.
2. Check regional production status and supported countries. Check sender registration, approved template, opt-in and limits. Do not reuse the ServerNet sender for unrelated brands.
3. Return a coverage decision, unit, quote, expiry, consent requirements and any setup costs in the ticket. Track internal provider IDs separately from the reply.
4. Production remains disabled. No public send/check API, automated onboarding, SMS fallback or billing has been enabled. A valid approval needs tenant isolation, consent and cost controls before a controlled real test.

## Verification
Run php tools/messaging/verify-contract.php to test the adapter with a fake transport. The SDK factory requires an AWS SDK version with EndUserMessagingClient. The adapter has no live registration. Before use, confirm the destination format for each approved channel, hold challenge IDs server-side, enforce one-time consumption, timeouts, tenant and recipient limits, idempotency and wallet reconciliation. Treat ambiguous sends as unknown. Do not log OTPs or retry blindly.
- https://docs.aws.amazon.com/end-user-messaging/latest/APIReference/API_SendNotifyCodeVerification.html
- https://docs.aws.amazon.com/end-user-messaging/latest/APIReference/API_ValidateNotifyCodeVerification.html

Live UI checks covered public HTML, schema, canonical links and alternates, menus and sitemap. Console views were rendered without customer data. Test validation did not submit a ticket. The shared layout, sitemap and ticket controller had pre-existing production differences. These files were patched against their own originals. Preserve those differences on subsequent deployment.