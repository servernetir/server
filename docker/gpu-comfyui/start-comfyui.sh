#!/bin/bash
# Started on demand by jupyter-server-proxy (see comfyui-proxy.json).
# Listens on loopback only: the outside world reaches it through JupyterLab's login.
# --enable-cors-header turns off ComfyUI's same-host Origin check, which cannot pass
# behind the proxy (Host is rewritten to 127.0.0.1); the gateway cookie is SameSite=Lax.
set -euo pipefail
cd /opt/ComfyUI
exec python main.py --listen 127.0.0.1 --port "${1:-8188}" --enable-cors-header '*' --enable-manager \
  >> /home/jovyan/comfyui.log 2>&1
