# Read-only observation resilience

Base `7c5c346cfac46f527108762c1572699d2e4ef3a9`, source `c13b688a379e90a3ec2b053868f74cdc75ae5f06`, manifest `ad0cd20c4989222d4564f5886666fca01f695429`.

* BscWatcher reuses only wholly empty, finalized scans keyed by the exact range start and recipient. Each resume authenticates the checkpoint, checks its block hash on the same chain, and overlaps 256 blocks. Malformed results, nonempty logs and upstream errors cannot advance it. No archive access is assumed. The first read after a gap still needs the full history.
* ArvanTrafficSource can reread a live multipage report once at 15 rows after a duplicate component. Both reads must agree on cycle and count. The second report must pass independent validation before replacement. The rejected rows remain available for audit. No page splicing, inferred costs or adjustments.
* Isolated PHP 8.4 with SQLite and fake providers passed 130 tests and 1029 assertions across CryptoBep20Test, BscObservationWindowTest, ArvanTrafficMeterTest, CryptoReconciliationResilienceTest, CryptoStaleDepositTest, ArvanTrafficCreditGuardTest, ArvanTrafficSettlementTest and TrackerRecoveryTest.

Only the two service files in the manifest are application targets. Check the registry and capsule against current production under the shared lock. After approval, use the installed release operator and retain the prior operator and both exact preimages. Verify activation in both pools, public and protected web behavior, and read-only supplier observations. For drift or failed acceptance, pause and use the registered attempt rollback and before-phase activation. No migration, payment invocation or service action.
