# Seven-day stopped hourly GPU retention

## Scope and contract

The owner requested 168 continuous hours of confirmed shutdown, a live
countdown on the service page, reset after a successful new run, and automatic
release at the deadline. The feature covers delivered, usage-based (hourly,
interruptible) Salad GPU applications only. Paid fixed-term/dedicated GPUs,
ordinary VPS, internal or complimentary infrastructure, staff suspensions,
unverified billing, unresolved support cases, and pending power/financial
operations are not candidates. Never infer age from creation, local
`updated_at`, `synced_at`, or the hourly billing anchor.

The provider's exact group UUID/name, completed run timestamps, stopped status,
empty actual instance list, zero allocation/creation/running/stopping counts and
no pending changes or scheduled scaling are required. Missing/invalid data,
future timestamps, a different run, a newer power request or multiple local
claims fail closed. See the provider's official
[Get Container Group contract](https://docs.salad.com/reference/saladcloud-api/container-groups/get-container-group).
The service's profile (not a backup or data persistence guarantee) is retained.
The policy does not delete independent storage resources, invoices, wallets, or
historical service records.

## Lifecycle

- The existing five-minute `cloud:meter` worker records the proved stopped
  run in versioned-by-identity `provision_meta.gpu_idle_retention`; no migration
  or additional schedule is required. Browser status requests are read-only
  with respect to idle enrollment, mail and termination.
- The deadline is the actual stop + 168 hours, never an accumulated total.
  Existing accepted power markers can only make the deadline conservative.
  New running/building observations clear the old run; the hourly wallet
  admission, prepayment, runtime billing and restart settlement are unchanged.
  A manually stopped unfunded GPU no longer falls into the legacy 24-hour
  deletion. A meter-caused credit-out suspension has the same proved deadline;
  a funded suspended customer can resume first. The ordinary VPS grace,
  paid GPU contracts and legacy disabled behavior remain unchanged.
- Enforcement requires a successfully accepted email transport for that
  exact stopped run, with at least 24 hours between notice and expiry.
  Existing already-expired runs are therefore not blindly deleted on
  deployment. The owner may separately authorize a bounded historical cleanup
  using fresh evidence for each exact target; its operational receipt is private.
  Failed notification or provider status leaves the service intact.
- The worker shares the existing per-service power lock, locks the customer,
  service and instance in order, rechecks fresh provider evidence and claims
  termination and the durable release queue atomically. Financial history
  remains intact. Release and retries serialize independently, require the
  original stopped run and exact local identity, and only mark the provider
  resource gone on its confirmed 404. An ambiguous or changed resource stays
  in the existing release error/reconciliation queue.
- The server returns only phase, absolute deadline, server time and freshness
  bound. The customer page shows a second-by-second countdown with a stale-data
  guard, restart/reset behavior and warning before stop. Public and checkout
  copy disclose the hourly service rule before purchase. Translation keys are
  aligned for fa/en/tr/ar/az/fr/ru. No provider identity or proof is sent to the
  customer. There is no client-side deletion trigger.

## Install, activation and rollback

This is initially a source change. The two new settings default to false:
`GPU_IDLE_RETENTION_ENABLED` and `GPU_IDLE_RETENTION_ENFORCE`. Do not set
either in source or commit a production environment file.

1. Use the reviewed, signed owner release executor for the exact runtime
   files; compare current production preimages and preserve concurrent edits.
   Install the new classes, config and translations before their callers.
   No migration, external provider mutation or test purchase is required.
2. Publish the disclosed retention policy, confirm that customer terms and
   communications cover the behavior, and use the owner's approved activation
   mechanism. First set ENABLED only (preview, no new automatic termination).
   Inspect proved dates, fresh status JSON, the panel in each complete panel
   language, low-credit grace, the current service inventory and scheduled
   meter health. Reconcile any exceptions before enabling enforcement.
3. Owner-authorized ENFORCE activation permits mail and new automatic closures.
   Observe the first notices and release receipts. An SMTP acceptance is an
   accepted dispatch, not proof that a recipient read the notice. Failed
   dispatch must not be interpreted as permission to delete.
4. For rollback, disable ENFORCE while leaving the new guard/preview installed
   to avoid reverting enrolled GPU services to a shorter legacy grace. Reconcile
   already-claimed release rows before reverting runtime files. Code rollback
   does not recover a permanently removed provider group.

The signed release and production HTTP/runtime acceptance are separate from
Git, lint and CI. Existing manual customer deletion confirmation and ownership
checks are unchanged. Provider-console power and resource replacement by
administrators should be coordinated with the service lifecycle rather than
performed concurrently with an expiry. All tests use fake provider responses,
disposable databases and no production customer data.

Initial candidate CI ran every new retention test and the existing fair-hourly
meter tests successfully in both databases. An additional historical
`HourlyStartCreditTest` class (not in the preexisting incident filter) failed
four times in its setup, before power or retention logic, with a zero rate
instead of its hard-coded price. The fixture supplies only the old price
override and not the current pricing snapshot. Its pricing/admission contract
needs a separate baseline review; it is not changed to force a pass. The
incident filter adds `GpuIdleRetentionTest` and `CloudFairHourlyMeteringTest`
to the original coverage; the existing unrelated selected tests remain.

## Production update — 2 December 2026

See the [verified production acceptance and release receipt](GPU-IDLE-PRODUCTION-2026-12-02.md). Both flags are now active in production. Five confirmed stopped services entered countdown and received accepted notice records in the first natural enforcement cycle; no destructive test or new cleanup was performed.
