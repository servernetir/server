---
name: araz-workbench-observability
description: "Inspect execution traces without recording content."
version: 1.0.0
author: Ehsan Ebrahimi, ServerNet
license: MIT
platforms: [linux]
metadata:
  hermes:
    category: servernet-workbench
    tags: [servernet, operations, private]
---

# Araz Workbench Observability Skill

Inspect local job history, service reachability and metadata-only model/tool observations. Billed provider cost remains unknown until an authoritative usage receipt is available.

## When to Use
Use to review tool failures, execution time, model connection, monitoring connectivity or resource use.

## Prerequisites
Use the `araz_workbench` MCP server. Grafana, Loki and Langfuse Lite bind only to loopback. Langfuse Lite is an internal beta emulator rather than the full production Langfuse stack.

## How to Run
Call `workbench_status`. Inspect the current checks and their timestamps. Use the authenticated Araz Operations Monitoring and Jobs panels for individual results.

## Quick Reference
Observations contain allowlisted kind, tool/model/provider identifier, status, duration, token counts and hashed correlation. They exclude prompts, responses, tool arguments, documents, audio, URLs, credentials and raw customer identifiers.

## Procedure
1. Distinguish configured integration, reachable service and passed functional test. A green health endpoint proves reachability only.
2. Compare the current observation timestamp with the incident or user request.
3. Use `araz_grafana` read-only tools for current Prometheus data or sanitized Loki events.
4. Treat missing cost as unknown. Do not display zero cost or invent token prices. Local processing does not call paid inference APIs but still uses existing server CPU and storage.
5. Inspect interrupted jobs before retrying. Reuse an existing request key when a submission acknowledgment was lost.
6. Keep diagnostics private and summarize only relevant evidence to the user.

## Pitfalls
No new network listener should be exposed to make a local tool convenient. Do not enable Grafana write, raw SQL/API, Grafana Assistant, argument tracing or content capture as a workaround for missing data.

## Verification
Check a synthetic metadata event in both local history and the local tracing backend. Confirm injected prompt, token, URL, argument and response fields are excluded. Test an error path as well as a success path.
