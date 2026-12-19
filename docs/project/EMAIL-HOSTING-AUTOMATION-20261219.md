# Hosted mail domain reconciliation

The existing five-minute Laravel schedule scans active, provisioned sn_email plans. The two hosting nodes have separate route gates. No customer zone, apex MX, DMARC policy, billing record or existing manual router is replaced. The domain, control-panel user, package and service owner must match. A tagged identity can be recovered after an interrupted create. Unrelated or untagged identities require review.

## Activation checklist

* Use a dedicated API principal in us-east-1. Restrict GetEmailIdentity and CreateEmailIdentity to account identities. Require the sn-mail request tag on creation. Limit PutEmailIdentityMailFromAttributes and VerifyDomainDkim to the managed identity scope supported by IAM. Do not grant send, delete or console access. Supply the two SDK credential fields privately via storage/app/private/outbound/identity.json at 0600 in a private directory. Do not reuse SMTP credentials.
* Confirm the existing ses_smtp transport on each host independently. Back up the Exim configuration and append the following router to PREROUTERS with the local map path. Preserve manual entries. Use an empty map with a single header line initially. Validate the Exim configuration, mailbox owner match, nonlocal destination, expiry and rejection of unauthenticated or mismatched senders.
* The primary map is storage/app/outbound-1.map under the absolute application directory. On the remote host precreate /home/servernetir/.sn-outbound-2.map in the controlled account outside the web root with the exact line "# Automatically generated. Expiring mailbox routes." followed by LF. Confirm the mail router can read the map. Only after remote checks install the private outbound/remote.enabled flag beside identity.json. The application requires verified TLS, checks the account and reads the saved map back. A successful mirror alone does not prove delivery.
* Run php artisan mail:outbound-sync --check to inspect account matches and local prerequisites without modifying mail state. Confirm tags, public DNS and the provider response on an authorized canary. Check actual authenticated delivery with the authorized recipient before claiming acceptance.

```exim
sn_verified_mail:
  driver = manualroute
  domains = !+local_domains
  require_files = MAPFILE
  condition = ${if and{{!eq{$authenticated_id}{}}{eqi{$authenticated_id}{$sender_address}}{>{${lookup{${sha256:${lc:$sender_address_domain|${lookup{$sender_address_domain}lsearch{/etc/userdomains}{$value}{}}}}}lsearch{MAPFILE}{$value}{0}}}{$tod_epoch}}}{yes}{no}}
  transport = ses_smtp
  route_list = * email-smtp.us-east-1.amazonaws.com::587
  no_more
```

MAPFILE must be replaced with the fixed absolute path in both places. The lookup key binds the domain and current local account. Only a timestamp is used as the value. The manifest contains no email addresses. Authorizations expire after 30 minutes without refresh. If a node is inaccessible the last snapshot expires. Disabled services drop out of the next successful full snapshot. This is a routing rule, not a global ban on the host's default delivery path.

## Tests and rollback

Run php website/tests/OutboundIdentityCheck.php with synthetic records. Compile the Blade partial and validate state labels in fa/en/tr/az/ru/fr/ar. Each scheduled run rechecks the full active snapshot even with --service. New identities need three Easy DKIM CNAMEs and two return-path records. Only a confirmed sending identity with signing enabled, current matching DNS and verified MAIL FROM qualifies.

Disable the new router on each node before restoring a prior release. Use the private backup and verify each installed hash before restoring. Revoke the dedicated API access if retiring the integration. Preserve all customer DNS, identities, unrelated configuration and manual routes. No schema migration is required.
