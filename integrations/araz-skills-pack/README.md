# Approved Araz skill pack

The owner approved the recommended first four bundles: model/GPU research, browser and typography QA, change watchers, and local quality review. They add eight Hermes skills with explicit commands, prerequisites, failure behavior, provenance and acceptance examples.

Source lives under `integrations/araz-skills-pack`; the installed group is `servernet-approved` under the existing Hermes home. This is a Hermes installation, not an installation in ChatGPT's personal skill directory. It does not update the engine, model, authentication, existing skill files or configuration, and it creates no scheduler or messaging workflow.

The tools are isolated in a private, versioned directory. Node 22.23.5 is checked against its official SHA-256. Python wheels are resolved for `huggingface_hub==2.5.0` and `hf-mem==1.1.2`, then installed offline with a complete hash lock. Microsoft Playwright CLI 0.1.25 and its exact transitive packages are installed from an npm lock without package scripts. Chromium 158.0.0 is the independent open-source Sparticuz distribution, pinned in the same npm lock; its executable is decompressed in a private cache and hashed. The Microsoft WebKit download remains distinct from OS library prerequisites and actual browser acceptance. The initial Chrome for Testing distribution refused this deployment region; no proxy or geographic bypass is part of this setup.

## Review and validation

Run the offline suite with Python 3.12+ and PyYAML 6.0.3:

```bash
python3 -B -m unittest discover -s integrations/araz-skills-pack/tests -p 'test_*.py' -v
node --check integrations/araz-skills-pack/skills/cross-browser-typography-qa/scripts/site_qa.cjs
python3 -B integrations/araz-skills-pack/install.py check integrations/araz-skills-pack
```

The cases cover first-run baselines, quiet no-change, duplicate and capped events, history-window rejection, lock contention, corrupt state, failed fetches, private state, missing skill references, absent CLIs, metadata-only SQLite reads, tampering, additive installation, manual edits and resumable rollback. All fixtures are local; no provider purchase, model inference, customer message or production database write is part of the suite.

Use the already installed Hermes launcher with `HERMES_SUPERVISED_CHILD=1` to run `tests/native_acceptance.py` through `unittest discover`. Set `SERVERNET_SKILL_PACK_STAGE` to the verified source directory. Native frontmatter/size validation and security scanning must pass before activation. Set `SERVERNET_SKILL_PACK_INSTALLED=1` afterward to check the real catalog and all eight skill views. A dangerous scan result stops installation; do not override it by changing the source trust level.

## Deployment and receipt

Prepare dependencies separately from activation. `prepare_tools.py` refuses to replay an existing preparation. `resume_javascript.py` is limited to the reconciled initial npm configuration failure before a JavaScript lock or node_modules existed; it preserves the prior outcome. Other preparation failures require fresh evidence before an explicit correction.

Build the manifest from exactly the intended `skills/` and `bin/` files, the reviewed engine SHA and the observed dependency lock hashes. Record the exact Git SHA, manifest hash and private preparation receipt. Fetch from that immutable source and check every file hash. Only activate from the reviewed develop commit after relevant checks.

The root-run installer holds its dedicated lock, requires absent destinations, checks existing skill definitions and the actual engine revision, and atomically adds the new group. Staged and archived copies stay in the sibling `servernet-skill-archives` directory on the same filesystem; Hermes indexes dot-prefixed directories inside its skill root too. The three CLI wrappers use no-clobber creation. It records before/after evidence and rolls back only its own additive payload on installation failure. Existing Hermes services are not restarted. Record the real native/catalog and functional test results separately from an `installed` file receipt.

## Rollback

Run `install.py rollback VERIFIED_SOURCE` through the same authorized host path. It checks all installed bytes before starting, records `rolling_back`, archives the skill group outside the native skill index, and removes only matching new wrappers. A partial rollback can finish from that explicit journal after rechecking the remaining files. A later manual edit stops rollback. Existing skills, notes, session data and prepared tool caches are retained. The source group is intentionally managed by this reviewed pack rather than an unpinned upstream update.

## Functional acceptance

- Hub/GPU: request public model metadata and compare memory at two context lengths; report fit and assumptions, with no weight download or paid instance.
- Browser: use a distinct CLI session and close it; run the local multilingual fixture, then bounded public homepage checks. Review actual screenshots for visual claims. WebKit is not native Safari.
- Watchers: local HTTP fixture baseline, new item, quiet replay and failed fetch; no new cron.
- Quality: read the real skill catalog and session metadata aggregates locally. A structural grade is not an execution or security certification; estimated cost is not settled billing.

Keep production receipts and screenshots private. Write only the sanitized decision, evidence and next step to the existing Brain channel. Source provenance and licenses are supplied per skill in `upstream-sources.json` and each skill's `LICENSE`.
