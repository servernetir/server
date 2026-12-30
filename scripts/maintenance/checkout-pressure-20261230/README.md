# Private checkout maintenance

Use this entry point only with the existing checkout-v1 guard, compact, pack and restore modules. It runs under the application account in the private storage operations directory, outside the web root. No site deployment, cron replacement or service restart is needed.

* Run `python3 -B test_policy.py` in isolation before installing. Save the old daily.py, acquire the same archive.lock, validate file ownership and the previous digest, and replace only daily.py atomically with mode 0600. Use `python3 -B checkout-v1/daily.py --check` to validate the installed job without applying changes.
* The nightly run uses a seven-day minimum for normal space, 48 hours at 80% utilization and 24 hours at 85%. It rechecks free space before each candidate. File and index age, repository, status, blob contents, recovery archive, references, open handles, cron, protected names and keep markers are checked. Domain information must be available. The pressure adjustment only changes sparse checkout eligibility. It cannot accelerate dependency packing.
* Preserve any workspace with a .keep file. Use the existing restore.py with the absolute path and verify Git status to rehydrate a receipted checkout. Retain the common Git object directory. Never prune that directory as part of this job.
* To roll the job back, restore the saved daily.py atomically under the same lock and verify its original digest. Existing receipts and restore.py remain valid. Review the nightly last log and checkout receipts for skipped, failed or newly compacted workspaces.
