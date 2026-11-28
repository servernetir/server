# Internal cold checkpoint — proposed release scope

Review metadata only. Do not pass this release to the international-market
pilot executor, edit that executor's enrolled profile on the host, or reuse an
approval from a different release. No version or configuration of the
executor is changed by this package. `deployment_authorized` remains false.

Source: merged PR #456, exact Git commit
`c795c3efc42f2fcad97dde8a7783c48738c7aee3`. The manifest nominates only four
application files; all are additions and require absent targets. The console
entry point is last. Source installation must leave the feature disabled.
There is no route, activation, cache operation, database write or cloud action
in the proposed application-file scope. A separate reviewed enrolment and a
fresh exact owner approval are required before any installation.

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
