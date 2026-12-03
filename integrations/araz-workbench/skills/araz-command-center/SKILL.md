---
name: araz-command-center
description: "Run bounded local tools from the private operations UI."
version: 1.0.0
author: Ehsan Ebrahimi, ServerNet
license: MIT
platforms: [linux]
metadata:
  hermes:
    category: servernet-workbench
    tags: [servernet, operations, private]
---

# Araz Command Center Skill

Use the Araz Operations panel for knowledge, files, voice, GPU fit, site QA and current jobs. It shares the existing owner login and preserves the current Hermes chat interface.

## When to Use
Use to execute a supported local tool, explain the current skill inventory, or show the owner how to inspect a completed run.

## Prerequisites
The native `araz-workbench` dashboard plugin and `araz_workbench` MCP server must be enabled. The existing approved browser QA and GPU memory helpers must remain installed.

## How to Run
Open the Araz Operations tab or use `workbench_run` followed by `workbench_job`. Keep one stable `request_key` for the same logical submission until its outcome is known.

## Quick Reference
- `site_qa`, `{}`: seven public locales, two widths, Chromium and WebKit, 28 cases. Read-only navigation, no checkout or account actions.
- `gpu_fit`, `{"model":"Qwen/Qwen3-0.6B","memory_gib":24,"context_tokens":4096}`: metadata-based VRAM estimate with warnings; no weight download or purchase.
- Other operations: `memory_sync`, `memory_search`, `memory_note`, `document`, `transcribe`, `incident_snapshot`.
- Five queued/running jobs maximum; one heavy worker; interrupted jobs are not replayed automatically.

## Procedure
1. Inspect current status. Select the intended operation and validate its inputs.
2. Queue once and poll the returned job. A queued status is not success.
3. For browser QA, read case counts and every finding before describing site quality. WebKit is not a native Safari session, and the QA report covers only tested pages.
4. For GPU fit, preserve model id, context, capacity, memory components and warnings. Stock, latency and sale price require current ServerNet/provider evidence.
5. Use the workbench QA gate only for a matching tested source and fresh report. A manually run check does not automatically gate unrelated deployment workflows.
6. Explain actual installed skill definitions separately from loadable native catalog count. Preserve existing skill folders and providers during changes.

## Pitfalls
Never run a production purchase, delete, refund, ticket reply or lifecycle mutation through a generic local shell workaround. These operations are absent from this service. Do not suppress QA findings or label an untested feature ready.

## Verification
Check completed results for both small and larger GPU models with differing context lengths. Require all 28 QA cases to complete and retain findings. Verify the panel in Persian, English and Turkish at desktop and mobile widths.
