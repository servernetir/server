---
name: hermes-self-evaluation
description: "Review aggregate Hermes session counters, model usage and estimated costs locally. Use to assess performance and token consumption; keep observations, hypotheses and proven causes separate and avoid automatic changes."
---

# Evidence-first Araz self evaluation

## Commands
```bash
python3 -B /home/hermes/.hermes/skills/servernet-approved/hermes-self-evaluation/scripts/self_check.py
```
The helper opens the existing session database with SQLite read-only and query-only settings. It selects only session metadata aggregates, available token counters and model counts. It never selects message content or tool arguments. Missing fields are unavailable rather than zero. Estimated cost remains an estimate, not settled billing.
Combine this report with the actual current process and task state when diagnosing a specific incident. Name the observation, supported interpretation, uncertainty and narrow next action. Use skill-auditor for the skill catalog. Record a sanitized completed outcome in the existing Brain note path; do not copy raw sessions.

## Pitfalls
A missing session end timestamp does not prove a running or stuck process. A counter aggregate cannot establish a root cause. Do not send conversation contents to an external critic, vacuum or prune the database, restart services, consolidate memory, change models or modify policy during a review.

## Verify
Run against a disposable metadata-only fixture and compare totals. Test a missing cost column and a null cost; both must remain explicitly unavailable. Verify that database bytes are unchanged and no message content appears in output.

Source: [AtlasOmnia/hermes-custom-pack at bc1376b3c911](https://github.com/AtlasOmnia/hermes-custom-pack/blob/bc1376b3c911d882f3e3b14f4a4af29c04ab1b7f/skills/hermes-self-evaluation/SKILL.md). ServerNet adaptation for the approved installation; retain the accompanying LICENSE.
