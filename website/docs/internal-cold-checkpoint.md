# Internal cold checkpoint (backup only)

This operator-only command has no HTTP route. It is separate from Relay
Recovery and cannot set a recovery receipt, enroll a candidate, power a server
off, rebuild, or change traffic. Do not use it to work around a refused or
pending recovery operation. It is disabled by default.

The normal Hetzner provisioning driver stays byte-for-byte unchanged. The
checkpoint transport is a separate class with fixed provider destinations and
redirects disabled; it is reachable in the app only from the scoped operator
command. Source installation is additive and does not authorize the schema
change, enabling the feature, or submitting a provider operation.

After reviewed application deployment and schema migration, a separately
authorized maintenance operation must specify one exact operator window,
internal owner, service, provider resource ID, IPv4, disk capacity, and gross
EUR monthly storage ceiling. Review the app binding and provider resources
before provisioning the scope. The protected guest must already be quiesced and
off; the command itself never creates a maintenance window or shuts it down.
Do not restart the source while the snapshot is being captured.

`cloud:internal-cold-checkpoint <operation-id>` only reads the exact existing
claim and matching image. `--submit` is the non-idempotent operator action; the
command durably claims at most one operation per service, verifies the raw
provider disk/power/ownership facts again, and submits once. Timeout or an
unexpected response is an unknown outcome: subsequent invocation only reads
back exact labelled images, even if the label was changed in configuration.
Do not remove a claim to retry. An image marked `available` is an existing
backup, not proof it restores correctly or is approved for production.

Offline smoke test:

```sh
php tests/standalone/internal_cold_checkpoint.php
```
