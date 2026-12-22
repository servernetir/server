# Finance and CRM follow-up — 2026-12-22

## Scope
The existing CRM and managed-cloud ledger release packages were inspected against their manifests. Their installed application files were present; the shared route file was independently checked for the customer-list and search staff boundaries rather than overwritten. Both public health endpoints returned 200 and anonymous access to finance and customer management redirected to login. This is not authenticated browser acceptance.

## CRM correction
The previous active-service predicate excluded configured service IDs but not the existing owner-verified metadata contract. The follow-up resolves internal active IDs once per list or search, restricts the additional read to the configured owner, and delegates identity validation to the existing model method. List counts, overview, both active-service filters and live search use the same IDs. Synthetic fixtures distinguish genuinely internal services from ordinary customer metadata. No route, role, financial write, migration, provider action or customer communication is included.

## Finance reconciliation
Use invoice outstanding balances and matching successful payments independently of service state. A closed local instance is not proof of supplier cancellation, especially if its identity is missing. Confirm identity before provider reads; distinguish observations from mutations and dates from confirmed billing terms. Do not equate bank reconciliation with internal paid status: import authorized bank statements and gateway settlement evidence before allocating receipts, and leave fee or identity gaps open. Keep customer-specific details and private evidence in the authorized private record only.

## Gates
The source candidate must pass its isolated regression tests, independent review and dependency/security checks before merge. The initial candidate was blocked by the existing locked dependency audit; payment concurrency jobs passed, but this is not CRM acceptance. Prepare a separately reviewed, hash-bound publication profile only after green checks; preserve concurrent changes and verify both FPM pools, protected routes and authenticated UI. Rollback must use the exact attempt backup and preimage guards. No new production installation is claimed.
