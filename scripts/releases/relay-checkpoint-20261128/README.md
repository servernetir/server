# Internal cold checkpoint — proposed executor enrollment

This draft proposes an enrollment in the executor source only.
`deployment_authorized` remains false. Do not install the executor or any
application files for this review, change profiles on the host, or reuse an
approval from the international-market pilot.

Source: merged PR #456, exact Git commit
`c795c3efc42f2fcad97dde8a7783c48738c7aee3`. The manifest nominates only four
application files; all are additions and require absent targets. The console
entry point is last. Source installation must leave the feature disabled.
There is no route, activation, cache operation, database write or cloud action
in the proposed application-file scope. The profile accepts only these four
ordered `add` operations and a canonical empty overlay. A live destination
that already exists blocks the entire attempt, even if it has the expected
new hash.

## Review and future handoff

- The profile pins the manifest commit `c0d1e5c12fdda1e2c786a2b23fad33ebd9172761`
  and the merged source commit listed above. If later approved, merge while
  preserving this ancestry (do not squash or rebase these commits). Assembly
  rejects either pin if it is not an ancestor of `origin/develop`.
- The operator selects `--release relay-checkpoint-20261128` explicitly in
  both the assembler and before any operator subcommand. Omitting it still
  selects only the existing pilot. The two releases have distinct attempts
  and signatures; reviewed code enrollment is not deployment approval.
- In a future authorized window, independently verify that the effective
  `INTERNAL_CHECKPOINT_ENABLED` setting will remain disabled. Review current
  caches, destination absence, ordered installation compatibility, and locks.
  Any installation still requires the approved executor on the host and a
  fresh owner signature for the exact relay plan and time window. This draft
  requests neither installation nor a signature.

## Separate schema item — not in the web release manifest

- Source: `website/database/migrations/2026_11_28_200000_create_cloud_internal_checkpoints_table.php`
- Proposed app-relative destination: `database/migrations/2026_11_28_200000_create_cloud_internal_checkpoints_table.php`
- SHA-256: `e02c5ce1ca7ffdde8c45cf949fd9472a44b64ab1deaf527881e736d493467a4c`

The schema file is not eligible for installation or execution through this
web-release proposal. An independent owner-side schema change must explicitly
authorize installing the exact file and running only this migration, with a
database backup and production readback. No blanket migration or rollback.

Snapshot submission, source downtime, destination isolation, restore,
traffic changes and retirement are independent later operations. Nothing in
these files submits a snapshot or authorizes one.
