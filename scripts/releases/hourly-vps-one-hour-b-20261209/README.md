# Hourly VPS one-hour start + top-up page, release b (9 December 2026)

Same live rows as `hourly-vps-one-hour-20261209` minus
`resources/content/n8n-seo.php`: prepare stopped with
`invalid_transaction_scope` because the transaction scope only admits that
content file inside the commercial-discovery release. The first profile stays
enrolled but unused. The n8n FAQ wording (24 hours -> one hour) needs its own
release through an admitted path.

24 rows: 16 overlays on live preimages, 1 replace (account/topup.blade.php),
7 adds (lang/*/topup.php). See the first release's README for details.

    /usr/bin/python3 -B enroll_profile.py --commit <reviewed commit>
