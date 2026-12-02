---
name: skill-auditor
description: "Audit the structure, trigger description, concrete commands, references and prerequisites of Hermes skills. Use for broken skills, a skill review or readiness inventory; distinguish a structural grade from tested execution."
---

# Skill quality review

## Commands
```bash
python3 -B /home/hermes/.hermes/skills/servernet-approved/skill-auditor/scripts/audit_skills.py
```
The read-only report lists name, rubric score, missing references, duplicate names and declared CLI presence. It does not execute arbitrary commands copied from a skill. Review the task trigger, exact installed command options, prerequisites, failure handling and verification scenario manually before recommending adoption.
Use the installed Hermes validator and security scanner for a concrete candidate; show their actual findings. Use hermes-self-evaluation for runtime metadata rather than skill document quality.

## Pitfalls
A high structural score does not prove a skill safe, useful, or successfully executed. No automatic deletion, rewriting, installation, model change or service restart follows an audit. Do not invent a missing backend to improve a rubric score. Preserve the existing skill until a separately authorized correction is validated.

## Verify
A sample with malformed frontmatter or a missing referenced file must be flagged; a declared missing CLI must not appear ready. Check at least one real command independently before marking execution verified.

Source: [AtlasOmnia/hermes-custom-pack at bc1376b3c911](https://github.com/AtlasOmnia/hermes-custom-pack/blob/bc1376b3c911d882f3e3b14f4a4af29c04ab1b7f/skills/skill-auditor/SKILL.md). ServerNet adaptation for the approved installation; retain the accompanying LICENSE.
