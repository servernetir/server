# Public disclosure of temporary GPU storage

The public ready-to-use hourly GPU configurator and FAQ must distinguish
stopping a workload from deleting its service profile. The upstream
[storage lifecycle documentation](https://docs.salad.com/container-engine/tutorials/performance/high-performance-storage-solutions.md)
and [container group lifecycle](https://docs.salad.com/container-engine/explanation/container-groups/container-groups.md)
confirm that a stopped group has no retained running instance or local
runtime disk; starting it again creates a new instance. Keeping an image
reference, hardware requirements, startup settings or access configuration
does not preserve notebooks, uploads, results, installed packages, downloaded
models or checkpoints.

The translated copy changes the existing `gpu.faq6_q/a` question and answer
to explain full Stop, Start, examples of files lost, independent storage and
the dedicated-GPU distinction. The existing `gpu.continue_note` visible
before the order button and `gpu.faq5_a` reinforce saving files before stopping.
The same four existing keys are updated directly in fa/en/tr/ar/az/fr/ru.
No provider name is added to customer-facing text.

Any profile-retention countdown is explicitly not data retention. This copy
does not claim the seven-day expiry feature is active in production, change
the existing hourly billing policy, or activate the retention flags. It does
not add a new storage product or promise to recover local files.

## Release boundary

Only the three currently installed public dictionaries
`website/lang/{fa,en,tr}/gpu.php` need replacement on the current public site
to expose the FAQ and pre-order warning; the existing production GPU view
already renders these keys. The current development view has other independent
changes and is deliberately not included in this language-only release.
The four additional directly translated dictionaries remain source changes
until their own locale rollout. Never assume unpublished language files are
installed. No route, Blade template, cache-wide flush, provider operation,
wallet, database or scheduler change is required by this disclosure.

The exact live preimages and the reviewed source commit must be checked again
under the owner-approved, signed, registered release scope before installing.
Acceptance: inspect the FAQ and notice before the purchase action in the
three published languages, without making any order. Roll back only these
dictionary files to the matching preimages with the existing release guard.
Git merge and CI alone do not imply production installation.

## Regression coverage

The existing isolated incident suite renders the actual public pages,
checks the FAQ even with no offers, direct translation values for all seven
languages and placement of the explanatory purchase note before submit.
Catalog and form values remain unchanged. No real provider requests, order
or wallet transaction are made.

## Production update — 2 December 2026

See the [verified production acceptance and release receipt](GPU-IDLE-PRODUCTION-2026-12-02.md). The five currently public GPU pages show the new disclosure and active policy. Seven dictionaries are installed; no locale gate was changed. The actual pilot pages render the same storage FAQ, and shutdown and notice wording explicitly distinguish local-file loss from profile retention.
