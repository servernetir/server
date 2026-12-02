---
name: hf-mem
description: "Estimate GPU VRAM, context length, batch size and quantization fit for a Hugging Face model without downloading its weights. Use for GPU capacity and which ServerNet GPU fits a workload."
---

# GPU memory estimates

## Commands
```bash
/home/hermes/.local/bin/hf-mem Qwen/Qwen3-0.6B --gpu-memory 12 --max-model-len 4096 -o json
/home/hermes/.local/bin/hf-mem Qwen/Qwen3-32B --gpu-memory 24 --max-model-len 32768 -o json
/home/hermes/.local/bin/hf-mem --help
```
Specify context length and simultaneous sequences explicitly. Report weights, KV cache, runtime overhead, any CPU offload, fit and warnings. Convert bytes to GiB using 2**30. For multiple GPUs use the required memory per device and the tool's fit result, not total memory divided blindly by GPU count.
Compare the estimate with current ServerNet capacity only after obtaining live catalog evidence. State the model revision and assumptions.

## Pitfalls
Memory fit does not guarantee speed, availability, an included runtime or a sale price. Quantization, attention implementation, context and batch size materially change estimates. Do not silently drop warnings or create a paid GPU to verify a prediction.

## Verify
Run a small public model and a larger model at different context lengths. Require valid numeric estimates, explicit fit and a larger KV requirement when context grows. Missing metadata is unavailable evidence, never zero memory.

Source: [huggingface/skills at 6d0f08581306](https://github.com/huggingface/skills/blob/6d0f08581306e0bf1e5570ba3976de3d39a14c55/skills/hf-mem/SKILL.md). ServerNet adaptation for the approved installation; retain the accompanying LICENSE.
