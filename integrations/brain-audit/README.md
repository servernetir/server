# ServerNet Brain — audit rollup integration

Source candidate only. The web app does not load this directory automatically; the systemd examples are not installed or enabled by Git or CI. Production enrolment, an owner-signed release, rollback and live acceptance are separate.

## Contract

The read-only console feed groups the configured plugin owner's records by UTC day, category and state. It returns only aggregate counts. It does not select raw command text, SSH results, customer conversation, ticket identifiers or credentials. A record whose processing finished is not necessarily a successful business action.

The reader validates TLS, rejects redirects, validates the exact schema, and updates only generated pages for its configured journal. It refuses to overwrite pages that have a different format or detected manual edits. Keep handwritten incident or work reports in separate pages. The normal timer checks the previous two weeks on an hourly basis.

## Private deployment inputs

Production configuration stays outside Git. Configure the console with:

- SERVERNET_BRAIN_AUDIT_HOST: the exact console vhost hostname, without a URL scheme.
- SERVERNET_BRAIN_AUDIT_FIRST_DATE: the first date of authorized history, in YYYY-MM-DD format.
- SERVERNET_BRAIN_AUDIT_PROXMOX_TARGET and SERVERNET_BRAIN_AUDIT_APPLICATION_TARGET: the two existing logical audit target names.
- SERVERNET_BRAIN_AUDIT_TOKEN_SHA256: the SHA-256 of an independently issued 64-character lowercase hexadecimal credential, without a trailing newline. Only the digest is configured on the console. Use the existing private secret provisioning process.

The worker receives the full credential separately with restrictive file permissions. Configure the dedicated service account and journal directory in the unit examples. Put the HTTPS feed URL (ending in /api/servernet-brain/v1/audit) and the first authorized date into AUDIT_ENDPOINT and AUDIT_FIRST_DATE in the private worker configuration. Do not reuse an administrator credential or an existing SilverBullet reader credential.

The controller targets the administrative MCP audit model, uses its configured owner and requires UTC. The route snippet adds a separate GET route and rate limit; it does not change the existing MCP routes or grant any write scope. Do not add the snippet to a live route file outside the approved release process.

## Release review

- Plan exact file mappings and fresh preimage checks using the approved release workflow; no migration is in this package.
- Before enabling the timer, verify rejection without credentials and with a wrong credential, acceptance with the independent credential, JSON-only results, and a successful worker dry run. Verify the generated pages with a read-only journal account.
- Rollback starts by stopping the timer and revoking the feed credential, then follows the separately approved source rollback. Do not delete journal entries as part of rollback.
- This feed does not read ChatGPT or Codex conversations. If a meaningful support or development action has no audit record, make a separate private work note with the result, evidence and next step. Do not copy conversation text, customer details or secrets.

Run the portable client tests from the brain directory with python3 -B -m unittest -v.
