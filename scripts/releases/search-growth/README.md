# Recurring site growth releases

The owner asked on 28 December 2026 for a site review and improvement every four hours. Each round changes a small, tested set of public files. These tools publish one round through the existing release operator, with the same pinned Git source, live preimage, shared lock, backup and rollback as any other release.

1. Merge nothing yet. Commit the tested application change on the round's branch.
2. Write a plan with the live digest of every file and run `build.py manifest plan.json`. A file that differs in production carries exact text edits against the live copy, so the other live differences survive. Commit the result.
3. Run `build.py profile <release>` and `python3 -m unittest test_search_growth_scope` in the executor folder. Commit, open one pull request and merge it with a merge commit, because the capsule only accepts commits that are ancestors of develop.
4. On the server, run `enroll_installed.py <release> --commit <sha>`, assemble the capsule, then `prepare`, `apply` and `activate.py <attempt>`. Check the public pages in all languages.
5. To undo a round, run `rollback` for that attempt and `activate.py <attempt> --phase before`.

All rounds share `search-growth-profiles.json` and the registry in `search_growth_scope.py`. A later round therefore changes two operator files and adds none. Registering a round never changes the owner policy. Migrations, prices, payment, customer data and account changes are outside this path.

## When a route cache is active

The operator refuses to prepare a release while `bootstrap/cache/routes-v7.php` exists. That file belongs to whoever built it, so ask the owner before setting it aside. With that decision, replace the `prepare` and `apply` of step 4:

1. `route_cache_install.py check <release> <sha256 of the cache>` changes nothing. It proves the cached routes equal the routes in the source.
2. `route_cache_install.py install <release> <sha256>` sets the file aside, runs `prepare` and `apply`, compares the routes, and puts the same bytes back. Run it detached from the SSH session with its output in a file, because it can take longer than one SSH call.
3. Run `activate.py <attempt>` as usual.

`rollback <release> <sha256> --attempt <attempt>` undoes it in the same way. Every run prints its own work folder. If the process was killed, `restore <release> <sha256> --work <folder>` puts the file back from the private copy in it. If another release changed the routes in the meantime, the old file stays out and the command stops with `cache_left_out_because_routes_changed`: the site then serves the correct uncached routes, and the owner of the cache builds a new one. Releases that touch routes, providers, middleware, config or bootstrap are refused, because the old cache would be wrong for them.
