# Araz operations workbench

Owner-authenticated native Hermes dashboard plugin and private local job service. Adds cited Brain retrieval with Qwen embeddings and Cognee explicit-link storage, signed bounded Brain notes, Docling OCR, local speech transcription, existing GPU memory estimation and 28-case browser QA, read-only Grafana MCP, and metadata-only local observability.

This source does not replace the Hermes engine, model connection, owner authentication, existing skill groups, monitoring targets or production application. It has no financial, provisioning, deletion, ticket-send or general shell endpoint. Local workers use existing CPU; they do not call paid inference APIs.

## Runtime and limits

- Official models are pinned in `models.lock.json`. Runtime loads only local files with remote code disabled. `prepare_models.py` records file checksums.
- `prepare_runtime.py` resolves isolated, hash-locked uv projects. Cognee's dependency constraints require a separate environment. Runtime locks and verified asset receipts remain private on the VM.
- One CPU worker, queue cap five, 10 MiB uploads, 30 document pages and 120-second audio. Heavy processes exit after their task. Failed/interrupted jobs are never automatically replayed. Upload quota: 100 files / 500 MiB.
- Speech defaults to Whisper large-v3-turbo via faster-whisper on CPU int8. Qwen3-ASR remains an explicit experimental option after weak Persian and slow CPU acceptance observations. Processing is asynchronous and transcripts require review; no single sample establishes general accuracy.
- Docling retains structured text and tables. A separate full-page Tesseract pass supplements images and PDF pages without native text, because layout detection can omit Persian regions. The supplemental text is labeled and kept separately. Image rendering is capped at 40 million pixels.
- State, documents, citations, transcripts and diagnostic files remain private. SQLite history retains 10,000 sanitized metadata events. Loki retains 72 hours. Owner uploads are retained until scoped maintenance; there is no automatic customer-data ingestion.
- Explicit memory batches can also index the existing sanitized Support Lessons and public GitHub Develop reference pages. Raw tickets, audit exports and other agent namespaces remain excluded. Dates and source lines are preserved; commit references alone do not describe source-code behavior or prove deployment.
- Grafana, Loki and Langfuse Lite bind loopback only. Grafana MCP has write, raw API and Assistant tools disabled. The Unix socket is mode 0600.
- **Langfuse Lite is an internal beta emulator**, not the full production Langfuse deployment. Its SDK projection excludes content. Provider billed cost is unknown without an authoritative usage receipt.
- The Cognee graph stores explicit links between cited notes. It does not claim LLM fact extraction or an inferred infrastructure topology. Embeddings cover the first 1024 tokens per note; lexical retrieval scans the full indexed text.

## Source validation

```bash
python3 -B -m unittest discover -s integrations/araz-workbench/tests -p 'test_*.py' -v
node --check integrations/araz-workbench/plugin/dashboard/dist/index.js
python3 -B integrations/araz-workbench/release_manifest.py --check
```

The transport test requires Unix sockets. A sandbox denial is an environment limitation, not a passing test; execute the complete suite in CI and the selected VM. No test creates paid resources or calls paid inference APIs.

## Scoped installation

Use the existing authorized infrastructure channel. Pin a reviewed Git commit, verify `manifest.json` and every file checksum, and stage outside the native skill root. Do not copy all of develop or overwrite the Hermes checkout. Model preparation does not activate integrations.

Run the pinned `deploy.py install` as root using the isolated core Python, with `--source`, `--commit` and the fresh SHA-256 `--native-preimage` of the private Hermes config. For an update include the active `--expected-source`. The installer refuses unmanaged existing paths, altered managed files, config races and queued/running jobs; makes private backups; and starts only the four new units. It leaves native integration disabled while functional acceptance is pending.

Staged updates retain the prior native-skill hash map. A receipt produced by the older installer can recover it only from that attempt's private `previous-installation.json`, with the exact previous source identity and canonical backup path. Missing, mismatched, symlinked or unrecorded receipts stop activation. A reviewed fixed installer may activate the already installed, independently verified source without restaging it; keep the installer SHA and application source SHA separate in the acceptance receipt.

Native activation validates configuration first, then records exact configuration and skill before/after hashes and the fully prepared skill directory. Explicit recovery accepts only those recorded states, including the archive-to-replacement gap; later edits stop it. A completed activation replay verifies its result without rewriting files or restarting services.

Restart progress has a separate receipt. Before the two native units restart, record their systemd invocation identities. A failed or interrupted attempt stays pending reconciliation; a replay may confirm completion only when both units are active under new invocation identities. Otherwise it stops for scoped inspection and never blindly repeats a restart.

Skill updates prepare and verify the private backup copy on its own filesystem, then atomically archive the old native directory outside the skill index on the home filesystem. Both archives remain guarded during recovery. Replay also requires the expected native plugin link; a removed link or missing old directory is a reconciliation failure, not a successful activation.

Test real bounded operations with synthetic fixtures: document and OCR, Persian/Turkish/English audio, indexed citations, graph, signed Brain create/update/readback, GPU fit, QA and metadata export. Inspect findings; do not relabel them passed. Confirm existing Hermes services are idle, then run `deploy.py activate` with a fresh native preimage. This enables six native skills, two MCP servers, metadata hooks and the Operations tab; it restarts the existing dashboard and gateway while preserving their units and supervised-child setting.

Activation requires all 28 QA cases. When findings exist, the private `qa-review.json` must name the exact source SHA, QA job, report SHA-256 and every affected case with a reason; the disposition is explicitly limited to workbench activation and keeps public-website findings open. Access-denied pages are unverified content, not successful page tests. Native note writes atomically queue a separate read-only index update; an indexing failure cannot replay or undo the committed write.

Perform authenticated browser acceptance after activation, including Persian shaping, three panel languages and mobile overflow. Anonymous requests must not access the plugin API. A Git commit, active unit or green health endpoint alone is not functional acceptance. Record the pinned source, checks and limitations privately in Brain before reporting completion.

## Rollback

Stop the new workbench only when its queue is empty, or explicitly preserve interrupted-job evidence. Verify current source and all managed hashes against `installation.json`, and verify the installed native configuration has not changed since activation. Restore only that installation's private native-config backup, plugin/skill additions and managed files; preserve unrelated current edits. Restore the previous current-link target and unit files for an update. For a first installation disable only the four new units, remove only checksum-matching managed files and native additions, then reload units and restart the two existing Hermes services. Retain private state and pinned runtimes for reconciliation. Never reset the Hermes checkout or delete existing skill groups to roll back this plugin.

## External sources

Official [Docling](https://github.com/docling-project/docling), [Cognee](https://github.com/topoteretes/cognee), [Qwen ASR](https://huggingface.co/Qwen/Qwen3-ASR-0.6B-hf), [Qwen embeddings](https://huggingface.co/Qwen/Qwen3-Embedding-0.6B), [Grafana MCP](https://github.com/grafana/mcp-grafana), [Langfuse](https://github.com/langfuse/langfuse) and [Langfuse Lite](https://github.com/langfuse/langfuse-lite). Third-party licenses remain with their artifacts. Native skill instructions are ServerNet adaptations authored for this deployment.
