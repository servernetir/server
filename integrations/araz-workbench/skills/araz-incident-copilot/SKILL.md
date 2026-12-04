---
name: araz-incident-copilot
description: "Inspect incident evidence and propose bounded recovery."
version: 1.0.0
author: Ehsan Ebrahimi, ServerNet
license: MIT
platforms: [linux]
metadata:
  hermes:
    category: servernet-workbench
    tags: [servernet, operations, private]
---

# Araz Incident Copilot Skill

Inspect existing monitoring and documented procedures to explain an incident. This skill gathers evidence and prepares a recovery proposal; production mutations require the specific user task and the existing infrastructure action controls.

## When to Use
Use for an outage, slow service, missing monitoring data, or a request to explain an operational incident.

## Prerequisites
Use `araz_workbench` MCP for the fixed local snapshot and `araz_grafana` MCP for read-only metrics and logs. Existing infrastructure tools retain their own authorization rules.

## How to Run
Call `workbench_run` with `operation="incident_snapshot"`, `payload={}` and a stable unique `request_key`; poll with `workbench_job`. Retrieve the relevant runbook with the Brain memory skill.

## Quick Reference
The snapshot contains target availability, available-memory ratio and CPU busy ratio from the existing Prometheus. Its scope is explicit; it does not inventory every cloud provider. `araz_grafana` exposes only selected read-only categories, with raw API and writes disabled.

## Procedure
1. Establish affected service, observed time and source before diagnosing. Read monitoring first.
2. Distinguish an observed zero, stale series, empty response and failed request. Missing exporters and failed queries are unknown.
3. Compare the incident window with recent known deployments and documented incidents. Cite the exact metrics or note and timestamp.
4. Present probable cause as a hypothesis until corroborated. Prepare the smallest reversible recovery, its impact, verification and rollback.
5. Execute a production action only within the user's authorized scope through the existing infrastructure tools. The snapshot itself never restarts, deletes, refunds, unsuspends or purchases anything.
6. Verify recovery with fresh evidence and record a sanitized Brain receipt after the action.

## Pitfalls
Do not replay an unknown lifecycle mutation. Do not infer cloud inventory from a local node metric. Sanitized Loki events contain metadata, not full application logs or customer transcripts.

## Verification
An unavailable data source must yield `unknown`. A successful snapshot must include a timestamp, source scope and an empty actions list. Every recovery claim requires a separate post-action observation.
