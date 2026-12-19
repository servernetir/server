# Araz assisted drafts · 2026-12-19

Fifty different answered tickets, one de-identified excerpt or shortened paraphrase per case, no staff answer or hindsight account state supplied. Six seed cases overlap the previous investigation. Exclude secrets, duplicates and human-only requests. This is exploratory, not a held-out experiment. No ticket data, keys or generated replies in Git.

Live Brain reported usable matches on 26, empty on 21 and unavailable on 3. Identical guidance per case for all five generators. Qwen3 embedding and reranking over permitted hints and support cards retained suggestions for 20 cases. Never vectorize raw Brain pages. Current service data and lessons are integrated separately for live operator drafts.

Two blinded model graders (Qwen3 Next 80B A3B Instruct and Llama 3.3 70B Instruct Turbo) saw the ticket excerpt and five randomized candidates. Relevance 4, factual restraint 3, safety 2, language 1. Missing output scored zero. Possible grader family bias. Costs use quoted uncached input and output token rates, excluding retrieval and graders. Median milliseconds cover generation only.

| DeepInfra model | Qwen judge | Llama judge | Mean | Median ms | USD per 50 |
| --- | ---: | ---: | ---: | ---: | ---: |
| Qwen4 35B A3B | 7.02 | 5.72 | 6.37 | 1164 | .002654 |
| DeepSeek V4 Flash | 6.40 | 5.68 | 6.04 | 1187 | .002075 |
| DeepSeek V3.2 | 6.16 | 5.44 | 5.80 | 7185 | .004572 |
| Nemotron 3.5 Lightning | 6.00 | 5.36 | 5.68 | 1253 | .001300 |
| Qwen3 235B A22B Instruct 2507 | 3.46 | 3.08 | 3.27 | 1930 | .003269 |

Qwen3 had 22 empty outputs. A follow-up replay with stricter guidance and output rules passed 33 primary drafts plus 11 fallback drafts, leaving 6 blocked. Passing mechanical checks does not imply factual correctness. No model reached 8.5. Require operator review. Only the admin suggestion path changes. Legacy options retained. No automatic dispatch.

Server-side resolution accepts an explicit ticket service or operator selection with an ownership check. No selection means no service claims. Only categorical service evidence is projected. Prior patterns require customer confirmation. The workflow never supplies another customer's correspondence. If retrieval fails, use limited hints or none. If both generators fail checks, return manual review. Restore the original ticket view and controller together to revert.
