#!/usr/bin/python3 -B
"""Prepare private, pinned CLI tools; never touch Hermes configuration or skills."""
import fcntl
import hashlib
import json
import os
from pathlib import Path
import subprocess
import sys
import tarfile
import time
import urllib.request

RELEASE = "approved-v1-20261202"
BASE = Path("/home/hermes/.local/share/servernet-araz-skills")
ROOT = BASE / RELEASE
NODE_VERSION = "22.23.5"
NODE_HASH = "cdeb8670a0c81f51b4dc4ac61919f9b1ad917b304bf8221eb939570663d240f8"
BASE_PYTHON = "/home/hermes/.hermes/tools/python-3.14.9+20261021-linux-x64/bin/python3"


def status(stage, **extra):
    value = {"release": RELEASE, "stage": stage, "time": int(time.time()), **extra}
    temp = ROOT / "status.tmp"
    temp.write_text(json.dumps(value, sort_keys=True) + "\n")
    temp.replace(ROOT / "status.json")
    print(json.dumps({"stage": stage}), flush=True)


def run(args, timeout=180, env=None):
    subprocess.run(args, check=True, timeout=timeout, env=env, stdin=subprocess.DEVNULL)


def tool_environment():
    for name in ["npm-user.empty", "npm-global.empty"]:
        p = ROOT / name
        if p.exists() and p.read_bytes() != b"":
            raise ValueError("Unexpected npm configuration preimage")
        p.touch(mode=0o600, exist_ok=True)
    env = {"HOME": str(Path.home()), "PATH": "/usr/bin:/bin", "LANG": "C.UTF-8",
           "PIP_DISABLE_PIP_VERSION_CHECK": "1", "PIP_NO_INPUT": "1", "PIP_CONFIG_FILE": os.devnull,
           "PIP_CACHE_DIR": str(ROOT / "pip-cache"), "PIP_DEFAULT_TIMEOUT": "30",
           "NPM_CONFIG_USERCONFIG": str(ROOT / "npm-user.empty"), "NPM_CONFIG_GLOBALCONFIG": str(ROOT / "npm-global.empty"),
           "PYTHONDONTWRITEBYTECODE": "1", "NPM_CONFIG_CACHE": str(ROOT / "npm-cache")}
    return env


def finish_tools(env):
    python = str(ROOT / "python/bin/python")
    node = str(ROOT / "node/bin/node")
    npm = str(ROOT / "node/lib/node_modules/npm/bin/npm-cli.js")
    status("javascript_lock")
    javascript = ROOT / "javascript"
    javascript.mkdir(mode=0o700, exist_ok=True)
    (javascript / "package.json").write_text(json.dumps({"name": "servernet-araz-private-tools", "private": True,
                "version": "1.0.0", "dependencies": {"@playwright/cli": "0.1.25", "@sparticuz/chromium": "158.0.0"}}, indent=2) + "\n")
    run([node, npm, "install", "--prefix", str(javascript), "--package-lock-only", "--ignore-scripts", "--no-audit", "--no-fund"], env=env)
    run([node, npm, "ci", "--prefix", str(javascript), "--ignore-scripts", "--no-audit", "--no-fund"], env=env)
    status("browser_downloads")
    env["PLAYWRIGHT_BROWSERS_PATH"] = str(ROOT / "browsers")
    run([node, str(Path(__file__).with_name("prepare_chromium.cjs"))], timeout=120, env=env)
    run([node, str(javascript / "node_modules/playwright/cli.js"), "install", "webkit"], timeout=300, env=env)
    versions = {}
    for name, args in {"node": [node, "--version"], "hf": [str(ROOT / "python/bin/hf"), "version"],
                       "hf-mem": [python, "-c", "import importlib.metadata; print(importlib.metadata.version('hf-mem'))"],
                       "playwright-cli": [node, str(javascript / "node_modules/.bin/playwright-cli"), "--version"]}.items():
        done = subprocess.run(args, capture_output=True, text=True, timeout=15, env=env)
        versions[name] = {"exit": done.returncode, "output": (done.stdout + done.stderr).strip()[:250]}
    if any(row["exit"] != 0 for row in versions.values()):
        raise RuntimeError("A CLI version check failed")
    status("prepared", versions=versions,
           requirements_sha256=hashlib.sha256((ROOT / "requirements.lock").read_bytes()).hexdigest(),
           npm_lock_sha256=hashlib.sha256((javascript / "package-lock.json").read_bytes()).hexdigest())


def main():
    if os.getuid() == 0 or Path.home() != Path("/home/hermes"):
        raise SystemExit("Run only as the existing hermes identity")
    os.umask(0o077)
    BASE.mkdir(mode=0o700, parents=True, exist_ok=True)
    if BASE.is_symlink():
        raise SystemExit("Unsafe tool directory")
    with (BASE / "prepare.lock").open("a") as lock:
        fcntl.flock(lock, fcntl.LOCK_EX | fcntl.LOCK_NB)
        if ROOT.exists():
            print("Existing preparation must be reconciled; refusing replay")
            return 3
        ROOT.mkdir(mode=0o700)
        env = tool_environment()
        try:
            status("download_node")
            name = f"node-v{NODE_VERSION}-linux-x64"
            archive = ROOT / (name + ".tar.xz")
            with urllib.request.urlopen(f"https://nodejs.org/dist/v{NODE_VERSION}/{name}.tar.xz", timeout=40) as response:
                with archive.open("xb") as output:
                    while chunk := response.read(1024 * 1024):
                        output.write(chunk)
            if hashlib.sha256(archive.read_bytes()).hexdigest() != NODE_HASH:
                raise ValueError("Node archive hash mismatch")
            with tarfile.open(archive, "r:xz") as tar:
                if any(m.name != name and not m.name.startswith(name + "/") for m in tar.getmembers()):
                    raise ValueError("Unexpected Node archive member")
                tar.extractall(ROOT, filter="data")
            (ROOT / name).rename(ROOT / "node")
            env["PATH"] = str(ROOT / "node/bin") + ":/usr/bin:/bin"
            node = str(ROOT / "node/bin/node")
            npm = str(ROOT / "node/lib/node_modules/npm/bin/npm-cli.js")
            status("python_wheels")
            run([BASE_PYTHON, "-I", "-m", "venv", str(ROOT / "python")], env=env)
            python = str(ROOT / "python/bin/python")
            wheels = ROOT / "wheels"
            wheels.mkdir(mode=0o700)
            run([python, "-m", "pip", "download", "--only-binary=:all:", "--dest", str(wheels),
                 "huggingface_hub==2.5.0", "hf-mem==1.1.2"], env=env)
            requirements = []
            for wheel in sorted(wheels.glob("*.whl")):
                distribution, version = wheel.name.split("-")[:2]
                digest = hashlib.sha256(wheel.read_bytes()).hexdigest()
                requirements.append(f"{distribution.replace('_', '-')}=={version} --hash=sha256:{digest}")
            (ROOT / "requirements.lock").write_text("\n".join(requirements) + "\n")
            run([python, "-m", "pip", "install", "--no-index", "--require-hashes", "--find-links", str(wheels),
                 "-r", str(ROOT / "requirements.lock")], env=env)
            run([python, "-m", "pip", "check"], env=env)
            finish_tools(env)
        except Exception as exc:
            status("failed", error_type=type(exc).__name__)
            raise
    return 0


if __name__ == "__main__":
    raise SystemExit(main())
