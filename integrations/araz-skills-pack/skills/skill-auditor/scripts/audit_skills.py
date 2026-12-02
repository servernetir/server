#!/usr/bin/python3 -B
"""Read-only structural skill review; findings are not a security certification."""
import argparse
import json
import os
from pathlib import Path
import re
import shutil
import yaml

CLI_BY_SKILL = {"hf-cli": "hf", "hf-mem": "hf-mem", "playwright-cli": "playwright-cli"}


def inspect_skill(path, bin_dir=None):
    findings = []
    score = 0
    text = path.read_text(encoding="utf-8-sig")
    metadata = {}
    body = text
    if text.startswith("---\n") and "\n---\n" in text[4:]:
        front, body = text[4:].split("\n---\n", 1)
        try:
            parsed = yaml.safe_load(front)
            if isinstance(parsed, dict):
                metadata = parsed
        except yaml.YAMLError:
            findings.append("invalid_yaml")
    name = metadata.get("name")
    desc = metadata.get("description")
    if isinstance(name, str) and re.fullmatch(r"[a-z0-9][a-z0-9-]{0,63}", name):
        score += 10
    else:
        findings.append("invalid_name")
    if isinstance(desc, str) and 20 <= len(desc) <= 1024:
        score += 15
    else:
        findings.append("invalid_description")
    has_commands = bool(re.search(r"```(?:bash|sh|python|javascript|js)\n\S", body))
    if has_commands:
        score += 25
    else:
        findings.append("no_concrete_command")
    if re.search(r"^#{1,3}\s+.*(?:pitfall|limit|caution)", body, re.I | re.M):
        score += 20
    else:
        findings.append("no_pitfalls")
    if re.search(r"^#{1,3}\s+.*(?:verif|test|acceptance)", body, re.I | re.M):
        score += 15
    else:
        findings.append("no_verification")
    if body.strip() and len(text) <= 100000:
        score += 10
    else:
        findings.append("empty_or_oversized")
    missing = []
    for relative in re.findall(r"\]\(((?:references|scripts|assets)/[^)#\s]+)(?:#[^)]*)?\)", body):
        candidate = path.parent / relative
        if ".." in Path(relative).parts or candidate.is_symlink() or not candidate.is_file():
            missing.append(relative)
    if not missing:
        score += 5
    else:
        findings.append("missing_linked_files")
    required = CLI_BY_SKILL.get(name) if isinstance(name, str) else None
    binary = None
    if required:
        own = Path(bin_dir or Path.home() / ".local/bin") / required
        binary = str(own) if own.is_file() and os.access(own, os.X_OK) else shutil.which(required)
        if binary is None:
            findings.append("missing_cli:" + required)
    grade = next(g for threshold, g in [(90, "A"), (80, "B"), (70, "C"), (60, "D"), (0, "F")] if score >= threshold)
    return {"name": name if isinstance(name, str) else path.parent.name, "score": score, "grade": grade,
            "findings": findings, "missing_files": missing, "required_cli_present": bool(binary) if required else None,
            "review_scope": "structure_and_declared_prerequisites", "executed_skill": False}


def inspect_tree(root, bin_dir=None):
    records = []
    for path in sorted(root.rglob("SKILL.md")):
        if path.is_symlink() or any(p.startswith(".") for p in path.relative_to(root).parts):
            continue
        try:
            records.append(inspect_skill(path, bin_dir))
        except (OSError, UnicodeError) as error:
            records.append({"name": path.parent.name, "findings": [type(error).__name__], "grade": "F", "score": 0})
    counts = {}
    for record in records:
        counts[record["name"]] = counts.get(record["name"], 0) + 1
    return {"status": "completed", "count": len(records), "duplicates": sorted(n for n, c in counts.items() if c > 1),
            "skills": records, "limitation": "A structural grade does not prove execution quality or safety."}


def main():
    parser = argparse.ArgumentParser(description=__doc__)
    parser.add_argument("--root", type=Path, default=Path.home() / ".hermes/skills")
    args = parser.parse_args()
    if not args.root.is_dir() or args.root.is_symlink():
        raise SystemExit("A real skill directory is required")
    print(json.dumps(inspect_tree(args.root), ensure_ascii=False))


if __name__ == "__main__":
    main()
