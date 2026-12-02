---
name: hf-cli
description: "Search and inspect Hugging Face Hub models, datasets and model cards through the installed hf CLI. Use for Hub lookup and model metadata, not GPU fit estimates or generic AI questions."
---

# Hugging Face Hub on ServerNet

Use the installed CLI through the Hermes terminal tool. It is isolated from the agent's Python runtime.

## Commands
```bash
/home/hermes/.local/bin/hf --help
/home/hermes/.local/bin/hf models --help
/home/hermes/.local/bin/hf models info Qwen/Qwen3-0.6B --json
```
Read the locally installed subcommand help before using options; the upstream generated command reference describes an older CLI version.
For public research use public metadata. Record model ID, license, parameters, source and observation time. Use hf-mem for memory estimates and huggingface-best for task-based comparison.

## Pitfalls
A model card is evidence from its publisher, not an independent benchmark. Private or gated data may require an already authorized account. Do not display stored credentials. Downloading weights, uploading data, creating endpoints and starting paid jobs require the corresponding owner task; installing this skill does not start them.

## Verify
A public model info request must return the requested model ID and valid structured metadata. A missing model or HTTP error is a failed lookup, not an empty successful result.

Source: [huggingface/skills at 6d0f08581306](https://github.com/huggingface/skills/blob/6d0f08581306e0bf1e5570ba3976de3d39a14c55/skills/hf-cli/SKILL.md). ServerNet adaptation for the approved installation; retain the accompanying LICENSE.
