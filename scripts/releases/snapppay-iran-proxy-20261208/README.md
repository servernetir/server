# SnappPay Iranian egress proxy (8 December 2026)

Follow-up to `snapppay-certification-20261208`. `api.snapppay.dev` only accepts
Iranian source IPs, so SnappPay API calls can go through `SNAPPPAY_PROXY`
(tinyproxy on the Iran Proxmox host, allow-listed to the production IP, port 443,
`api.snapppay.dev` only). Two exact replaces of files the first release installed:
`config/snapppay.php` and `SnappPayClient.php`. Same read-only dependencies.
The proxy URL itself is an `.env` value. Rollback restores the exact preimages.
