# Outbound email onboarding · 2026-12-12

Email hosting plans matching sn_email_N bypass the web connection widget. Preserve authoritative NS, website records and apex MX. A custom MAIL FROM MX belongs only on bounce. Never replace an existing DMARC policy or create a second SPF policy on the same host.

The service provision_meta.ses_outbound snapshot is bound to the exact domain and customer. Records are public DNS data. No credentials belong in this snapshot. The customer can copy values or download the record list. DNS comparisons run every five minutes via php artisan mail:outbound-sync and show exact matches only. Use --service=ID for one check. A DNS match is not SES approval.

Production currently runs DNS checks only. The optional SES v2 client uses us-east-1, services.ses credentials and storage/app/private/outbound-ses.enabled. Leave this flag absent until testing the signed requests in isolation with a restricted IAM principal for GetEmailIdentity, CreateEmailIdentity and PutEmailIdentityMailFromAttributes. Review all eligible active provisioned email plans before enabling. Existing identities are not automatically adopted. Reconcile interrupted creates manually. No Route 53 changes, relay grants, sending, automatic deletion or billing actions.

Before enabling relay, verify domain ownership per customer, SES verification, DKIM, MAIL FROM, sender binding, throttling, suppression and bounce/complaint handling. Confirm inbound routing remains external including local mail routing on the hosting server. Do not send customer traffic until verified.

Release checks included compiled Blade syntax, actual service card rendering, owner mismatch isolation, scheduler listing, single-service DNS run and HTTP availability. The production console schedule retained unrelated differences. Revert the schedule line before removing the command and restore the old card before removing the partial. Keep DNS and mail routing unchanged.
