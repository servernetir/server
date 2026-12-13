# ServerNet Messaging · feasibility snapshot · 2026-12-12

This is an offline product evaluation. No public endpoints, AWS credentials, wallet writes or sends are included. Run php tools/messaging/check.php from website after installing application dependencies. Run php tools/messaging/preview.php outside the public directory for 14 noindex drafts. Do not publish the samples as prices.

## Commercial order

1. Consider the existing transactional mail product first. Its value is onboarding, domain diagnostics, abuse controls and support. Validate provider permission and tenant-bound sending before launch.
2. Trial authentication via WhatsApp for consenting, eligible recipients with a verified sender, approved authentication template, receipt tracking and clear brand ownership. A utility template is not an authentication template.
3. Compare SMS with managed Notify, including destination support, sender registration, local rules and spend caps. Use SMS fallback only with explicit opt-in and an independent price check. Turkey is not in the published Basic list. Check ListNotifyCountries before offering any route.
4. Evaluate voice verification later based on observed delivery and fraud costs.

## Operational gates

AWS Customer Agreement restrictions and section 11.6, applicable service terms, local trade controls, sender and recipient eligibility, Meta business rules and brand authority require review. Confirm the contractual route with AWS, including Solution Provider Program eligibility if reselling. Do not use ServerNet as a substitute sender for unrelated brands. No assumption of authorization based on payment currency, destination, or a console login. Do not activate production or list an offer until confirmed.

Keep provider resources with ServerNet. Map each verified tenant to its own brand, allowed countries, templates and channel permissions. Keep credentials server-side. Snapshot destination tariff, rate source and timestamp, provider currency and markup for each quote. No quoting unknown routes or stale tariffs. Reserve before send, enforce a per-tenant daily cap and per-recipient limits, use idempotent submission and reconcile receipts to avoid duplicate charges. Store no plaintext OTP in logs. Require evidence of opt-in and honor opt-out. Preflight sandbox, spend limits, event destinations and tests with controlled recipients only.

## Estimation

USD components per billable unit include destination, applicable carrier, template category and provider fees. Multiply by quantity and markup once. The sample uses a 25% markup on cost, equivalent to 20% gross margin before overhead. FX comes from ExchangeRate.current in toman per USD and EUR. USD/EUR uses the same timestamp. Round the aggregate up once in toman or euro cents. EUR procurement would skip conversion. No wallet amounts are produced. Rates are historical fixtures. No tax, rental, registration, failed attempts, exchange spread or support cost included. Recheck the price feeds, detect file format by content, validate schemas and refresh before production. Model additional segments, retries and multiple pricing bands separately.

- [AWS messaging pricing](https://aws.amazon.com/end-user-messaging/pricing/)
- [SMS prices](https://d1.awsstatic.com/onedam/marketing-channels/website/aws/en_US/business-applications/approved/documents/End-User-Messaging-SMS-Prices.ebc340b4d416d90832dd59629c4792b0deb6f8bc.csv)
- [WhatsApp rate card](https://d1.awsstatic.com/onedam/marketing-channels/website/aws/en_US/business-applications/approved/documents/2026-10-usd-rates.12c5e2244978e162c3431f0dee6a2c09acfa91b9.csv) (XLSX content despite CSV suffix)
- [Notify coverage](https://docs.aws.amazon.com/sms-voice/latest/userguide/notify-countries.html)
- [Agreement](https://aws.amazon.com/agreement/)
- [Service terms](https://aws.amazon.com/service-terms/)
- [Solution Provider Program](https://aws.amazon.com/partners/programs/solution-provider/)

## Publication

Migrate the drafts into the shared layout, confirm all seven equivalent routes, retain self canonical and reciprocal alternates, add internal links, site search and sitemap entries. Replace evaluation wording only when coverage and commercial launch are confirmed. Remove noindex at launch. Check structured data against visible content, crawlability, mobile layout and Search Console after publication. Do not promise rankings or AI citations.
