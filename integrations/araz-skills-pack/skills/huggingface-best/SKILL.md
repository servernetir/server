---
name: huggingface-best
description: "Compare models for a stated task using public benchmark evidence, license and resource limits. Use for best model, model recommendations and which model fits a user workload; pair with hf-mem for capacity."
---

# Evidence-based model selection

Extract the task, language, modality, memory, latency needs, context and deployment preference. Ask only for a material missing constraint. Find candidate model cards with hf-cli and use official benchmark datasets or publisher evaluations relevant to that task. Record source URLs, dates and whether scores were independently verified.

## Commands
```bash
/home/hermes/.local/bin/hf models info Qwen/Qwen3-0.6B --json
/home/hermes/.local/bin/hf-mem Qwen/Qwen3-0.6B --gpu-memory 12 --max-model-len 4096 -o json
```
Return a comparison table: model, task evidence, license, estimated memory, quantization, API-only or self-hostable, caveats. Missing scores remain unknown. For a ServerNet recommendation obtain current inventory/pricing separately, distinguish hourly GPU from a VM with a dedicated GPU, and link only a verified offer. Give a recommendation with its actual tradeoffs.

## Pitfalls
Benchmark rank is task-specific; parameter count alone is not a sufficient memory estimate. Do not copy credentials into HTTP commands, select a provider by guesswork, download weights or order infrastructure as part of research.

## Verify
Compare at least two public candidates for a concrete task, cite the source of each material score, and use hf-mem with the requested context before claiming a device fit. A comparison is research evidence, not an execution benchmark on ServerNet.

Source: [huggingface/skills at 6d0f08581306](https://github.com/huggingface/skills/blob/6d0f08581306e0bf1e5570ba3976de3d39a14c55/skills/huggingface-best/SKILL.md). ServerNet adaptation for the approved installation; retain the accompanying LICENSE.
