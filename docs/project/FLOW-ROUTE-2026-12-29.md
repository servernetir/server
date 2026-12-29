# Flow connectivity from the website

The December 29 incident interrupted connections from the application host to the Iranian origin before TLS. The n8n instance and its workflows remained active. Host-wide proxying was rolled back after an editor request returned 522. Keep the existing public origin DNS. Keep the Flow-only Worker exclusion, strict origin certificate validation and cache bypass on Cloudflare. Do not copy these settings to unrelated hosts.

Release flow-route-20261229 covers the signed SMS webhook and the n8n management client, including its readiness check and OAuth provider. It does not change the panel, workflow definitions, messaging templates, billing or other webhooks. Only anonymous readiness GETs run in parallel. The URL, SNI, Host header and certificate verification remain tied to flow.servernet.cloud on HTTPS. An edge hint is selected only when a health response contains status ok. The application prefers normal DNS if healthy within the selection window and caches the decision for 12 seconds. One application request is sent. Do not replay ambiguous POSTs.

The reviewed edge addresses are a contingency. They can change and the DNS-only host may stop being served by the edge. Revalidate each endpoint on address changes, 522 errors or repeated timeouts. Review the allowlist through the normal release process. If there is no healthy edge, normal DNS remains the default and eligible customers may still receive a confirmed Bale OTP.

Validate both FPM pools, verify the live bytes, check management readiness and test the webhook only with an empty envelope without a recipient or code. Expect ignored. This is not a delivery receipt. Use the same release attempt and the before activation phase for rollback.
