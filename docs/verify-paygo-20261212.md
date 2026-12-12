# ServerNet Verify · managed pilot · 2026-12-12

The pricing preview and application code are installed. Live messaging is OFF. An access ticket does not authorize a send. No AWS reseller program or customer AWS login is involved.

## Economics

AWS End User Messaging Notify charges by sent message. Budget the first tier of USD 0.045 per send plus the country-specific SMS rate for one segment, or the authentication template fee plus USD 0.005 WhatsApp outbound charge in the four preview markets. Do not mix this with the separately priced legacy OTP feature. Check the [AWS pricing page](https://aws.amazon.com/end-user-messaging/pricing/) and current carrier exclusions, destination and WhatsApp authentication-international rates before launch. The bundled snapshot is an estimate, not live provider invoicing.

| Country | SMS USD cost | WhatsApp USD cost approx. | SMS IRT | WhatsApp IRT |
| --- | ---: | ---: | ---: | ---: |
| DE | 0.15219 | 0.091485 | 56724 | 34098 |
| FR | 0.11901 | 0.072628 | 44357 | 27070 |
| GB | 0.09500 | 0.066587 | 35408 | 24818 |
| IT | 0.12500 | 0.072608 | 46590 | 27062 |

Preview assumes 298170 IRT/USD and 320370 IRT/EUR. The public table follows the existing exchange rate cache. Sales use ceil(cost × USD/IRT × (1 + VERIFY_MARKUP_BPS / 10000)). EUR is indicative. Only the IRT wallet settles charges. The proposed markup is 2500 basis points. Successful checks per paid send must exceed 80% to cover provider cost before overhead. The break-even markup is 1/success_fraction − 1. Monitor actual segment counts, failures, retries and Meta rates. Failed sends can cost ServerNet. Require plan approval and a measured conversion rate before opening billable accounts. Review the tariff before 2027-01-01. Quotes stop at that UTC date or when FX is over 24 hours old. Existing holds retain their price.

## API for approved businesses

Use a dedicated scoped token created on the security page. A wildcard is insufficient. Use HTTPS POST with Authorization Bearer, Content-Type application/json, scope `verify:execute` and no query string. Never send codes by URL or support ticket. Protect and restrict the token on the merchant backend. Examples use placeholders.

| Path under https://console.servernet.cloud/api/v1/verify/ | Body and behavior |
| --- | --- |
| rates | {} returns IRT per success by channel and country. A rate is not route approval. |
| send | {"phone":"<E.164>","channel":"SMS","consent":true,"max_irt":60000} plus a unique Idempotency-Key header of 16–100 characters. Only request a code initiated by the recipient with recorded consent. SMS and WhatsApp are separate routes. |
| check | {"phone":"<same E.164>","id":"<challenge>","code":"<six digits>"} returns valid only on successful capture. |
| status | {"id":"<challenge>"} returns state, expiration, held and charged amounts for this owner. |

A maximum of five checks per challenge, five sends per recipient per customer per rolling day, at least one minute between sends and a tenant send limit apply. Reuse the same key on a transport timeout. Never issue another key automatically. Poll status if a check response is lost. No further sends on an ambiguous provider result. Handle 402 low balance, 403 inactive, 409 conflict, 422 invalid input, 429 throttling and 503 unavailable. Independently bind each public challenge ID to the initiating user session. A pending, failed or unknown response is never proof of control.

The shared wallet reserves the quoted price for up to three minutes. The verified state and one verify_success debit commit together under locks. Other states do not post a debit. Only keyed hashes of destination and request key are retained on commercial challenges. No plaintext OTP is retained by Verify.

## Operator handover

1. Confirm eligibility with AWS Support. The us-east-1 Notify origin request returned ACCESS_DENIED_CONTACT_SUPPORT. Do not resubmit to work around this result. The separate ServerNet-Verify-Internal code configuration has six numeric digits, three minutes, five attempts and notify-code-verification-english-001. A code policy does not grant sending access. WhatsApp requires an approved authentication template, dedicated sender mapping and a separate policy.
2. Confirm account and destination eligibility, opt-in, merchant terms, provider spend caps, abuse handling, applicable restrictions, route costs and branding before enabling a route. Use dedicated tenant identities where required. Restrict UK ranges and outlying territories based on confirmed carrier coverage before enabling GB. Basic syntax is not a carrier lookup.
3. Install isolated aws/aws-sdk-php 3.413.2 with Composer under storage/app/private/verify-sdk. Keep its vendor and lock private. Use narrowly scoped server-only credentials VERIFY_AWS_KEY and VERIFY_AWS_SECRET with only SendNotifyCodeVerification and ValidateNotifyCodeVerification for the approved resources. Never log the credentials or put them in the client. No automatic retries. Preserve current login methods.
4. Only after approval, provision the private file storage/app/private/verify-routes.json atomically with 0600 permissions. Disabled example below. Each approved account needs a customer-<numeric ID> key. The servernet entry is first-party only. Disable routes by removing the relevant assignment. Respect foreign_phone_stage_off for signup, which also requires prior email verification. Login and registration for supported foreign SMS use the first-party policy without wallet activity. Iranian SMS and email remain unchanged. No general MFA or password-reset migration.
5. Test a consenting controlled recipient before opening any business route. Reconcile one debit and a timeout against actual invoices, set small limits, review the markup, and update the static pilot warning when ready. Never use an end customer as an unsolicited test. To stop, disable new routes, allow pending holds to expire, then restore prior application files if necessary. Retain the challenge table for reconciliation.

```json
{"servernet":{"SMS":{"enabled":false,"countries":["DE"],"daily":5,"origin":"<approved origin>","policy":"<code configuration>"}}}
```

## Validation

Run php tools/messaging/verify-paygo-check.php from website with dependencies installed. SQLite memory only, dummy transport. The SDK was also checked with an in-memory AWS MockHandler. Production checks covered public pages, the 401 response without a token, existing login pages and an empty challenge table. No real code was sent and no customer wallet was charged.

## Support follow-up

The English AWS Support form included the requested www.servernet.cloud/en URL, the actual configuration ID, user-initiated login and signup, and the proposed managed service for reviewed businesses. The Support Center saved a draft but both submission attempts failed with "Fail to request credentials". No case number was issued. Check case history for duplicates before retrying. Keep account identifiers and login information out of source control.

Hello AWS Support,

Please review the ACCESS_DENIED_CONTACT_SUPPORT status on our AWS End User Messaging Notify configuration for ServerNet in US East (N. Virginia), us-east-1.

Configuration ID: <insert from the private console>
Use case: CODE_VERIFICATION, SMS
Website: https://www.servernet.cloud/en

Our initial use case is to send one-time codes when users request verification during ServerNet sign-up and login. We have configured six-digit codes with a three-minute lifetime and a maximum of five attempts. No marketing messages are planned for this workflow.

Separately, we are evaluating ServerNet Verify, a managed verification API for individually reviewed business customers using our infrastructure. Please clarify whether this use is permitted, any required separate registrations or account structure, and the eligibility and destination restrictions for SMS and WhatsApp authentication.

Could you explain the reason for the denial, advise what documents or evidence you need and review our eligibility for first-party activation? We will keep sending disabled pending approval.

Thank you,
ServerNet