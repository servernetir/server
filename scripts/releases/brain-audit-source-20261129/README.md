# Brain audit — enrollment proposal (source only)

This proposal depends on [the Brain audit source review](https://github.com/servernetir/server/pull/494). It grants no execution authority. Both pinned commits must be independently reviewed and be ancestors of origin/develop before the trusted assembler accepts them. Preserve their commit identities when merging; if the source is squashed or rebased, re-pin and re-review rather than relaxing this check.

The allowed order is exactly: add the private controller, add the inert config, then append the single read-only route while preserving the existing router. The live route preimage matched its Git blob during the read-only checks. No website homepage, database, private Brain, credentials, cache, worker or timer is installed by this proposal. A different live preimage stops the attempt.

Only the host's authorized release operator may install the reviewed executor and prepare this release in the private, locked workspace. Confirm the feed credentials are unconfigured and the reader timer is disabled. Review the exact plan, then sign that attempt locally with the owner's existing signing key. Existing signatures for other releases are not reusable.

After owner-signed source installation, review config, provision the dedicated credential through the private process, verify fail-closed access and a real authenticated rollup, then run the reader once. Only enable scheduling after verifying entries in the private journal. Keep an explicit rollback plan: stop the worker, revoke the credential, and use the separately signed restore for these three source files. No journal records are removed.
