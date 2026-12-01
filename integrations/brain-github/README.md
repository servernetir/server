# ServerNet Brain — public GitHub history index

This worker reads a single public GitHub repository's `develop` history and indexes its commit references in a private Brain space. No GitHub token, webhook, public web route, database change or customer data is needed.

- The source is the public GitHub HTTPS REST API. The reader pins each paginated query to a specific branch head; redirects, unexpected payloads, and incomplete pagination fail closed.
- The rolling window is the current UTC day plus its preceding 13 days, grouped by Git's committer timestamp. Only the repository, UTC timestamp, SHA and derived commit link are written. Bodies, commit messages, author names/emails, diffs, and other branches are not indexed. A commit appearing in Git does not establish that production deployed it.
- Output is under `Operations Journal/GitHub Develop/`. Each day with commits has a date-named page. Repeated polls are idempotent and do not overwrite existing hand-edited pages. Days outside the current window and unrelated entries are left alone.
- Unit examples are opt-in. Substitute the non-secret public repo, local service account, and exact private journal path on Brain. Use the reviewed Git SHA, a separate private installation, and an independent oneshot service and timer. Never put this in a public site's document root.
- Before enabling the timer, run the worker with `--dry-run` as the real service account, run a live import, and verify one generated page and its commit link. Check the timer state and the source receipt independently. The timer may run a few minutes after the hour.
- Rollback is to stop and disable only this timer. Keep the existing journal pages and the independent plug-in audit service.

Portable tests in this directory: `python3 -B -m unittest -v`.
