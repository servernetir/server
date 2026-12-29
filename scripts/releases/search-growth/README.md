# Recurring site growth releases

The owner asked on 28 December 2026 for a site review and improvement every four hours. Each round changes a small, tested set of public files. These tools publish one round through the existing release operator, with the same pinned Git source, live preimage, shared lock, backup and rollback as any other release.

1. Merge nothing yet. Commit the tested application change on the round's branch.
2. Write a plan with the live digest of every file and run `build.py manifest plan.json`. A file that differs in production carries exact text edits against the live copy, so the other live differences survive. Commit the result.
3. Run `build.py profile <release>` and `python3 -m unittest test_search_growth_scope` in the executor folder. Commit, open one pull request and merge it with a merge commit, because the capsule only accepts commits that are ancestors of develop.
4. On the server, run `enroll_installed.py <release> --commit <sha>`, assemble the capsule, then `prepare`, `apply` and `activate.py <attempt>`. Check the public pages in all languages.
5. To undo a round, run `rollback` for that attempt and `activate.py <attempt> --phase before`.

All rounds share `search-growth-profiles.json` and the registry in `search_growth_scope.py`. A later round therefore changes two operator files and adds none. Registering a round never changes the owner policy. Migrations, prices, payment, customer data and account changes are outside this path.
