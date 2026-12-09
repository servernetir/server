# ServerNet GPU app: full ComfyUI (web UI + Manager) inside JupyterLab (terminal, file upload).
# Built by .github/workflows/gpu-comfyui-image.yml and pushed to ghcr.io/servernetir/gpu-comfyui.
# Base = the same Jupyter PyTorch image the gpu-jupyter app already delivers (torch 2.11 + CUDA 12.8).
FROM quay.io/jupyter/pytorch-notebook:cuda12-2026-10-05

ARG COMFYUI_REF=v0.47.5
ARG DREAMSHAPER_URL=https://huggingface.co/Lykon/DreamShaper/resolve/main/DreamShaper_8_pruned.safetensors
ARG DREAMSHAPER_SHA256=879db523c30d3b9017143d56705015e15a2cb5628762c11d086fed9538abd7fd

USER root
# ffmpeg is needed by most video nodes (VideoHelperSuite and similar).
RUN apt-get update \
 && apt-get install -y --no-install-recommends ffmpeg \
 && rm -rf /var/lib/apt/lists/*

COPY start-comfyui.sh /usr/local/bin/start-comfyui
COPY comfyui-proxy.py /tmp/comfyui-proxy.py
RUN test -f /etc/jupyter/jupyter_server_config.py \
 && cat /tmp/comfyui-proxy.py >> /etc/jupyter/jupyter_server_config.py \
 && rm /tmp/comfyui-proxy.py \
 && chmod 0755 /usr/local/bin/start-comfyui \
 && mkdir -p /opt/ComfyUI \
 && chown "${NB_UID}:${NB_GID}" /opt/ComfyUI

USER ${NB_UID}
# torch/torchvision/torchaudio come from the base image; reinstalling them from PyPI
# would pull a second multi-GB CUDA build.
RUN git clone --depth 1 --branch "${COMFYUI_REF}" https://github.com/Comfy-Org/ComfyUI.git /opt/ComfyUI \
 && grep -viE '^(torch|torchvision|torchaudio)([<>=~! ;]|$)' /opt/ComfyUI/requirements.txt > /tmp/comfy-req.txt \
 && pip install --no-cache-dir -r /tmp/comfy-req.txt -r /opt/ComfyUI/manager_requirements.txt jupyter-server-proxy \
 && rm -f /tmp/comfy-req.txt \
 && python -c "import importlib.util as u, torch, jupyter_server_proxy; assert u.find_spec('comfyui_manager'); print('torch', torch.__version__)"

# Default checkpoint so a first image works without any download.
RUN wget -q -O /opt/ComfyUI/models/checkpoints/DreamShaper_8_pruned.safetensors "${DREAMSHAPER_URL}" \
 && echo "${DREAMSHAPER_SHA256}  /opt/ComfyUI/models/checkpoints/DreamShaper_8_pruned.safetensors" | sha256sum -c -

COPY --chown=${NB_UID}:${NB_GID} README-ComfyUI.txt /home/jovyan/README-ComfyUI.txt
RUN ln -s /opt/ComfyUI /home/jovyan/ComfyUI

LABEL org.opencontainers.image.source="https://github.com/servernetir/server" \
      org.opencontainers.image.description="ServerNet GPU app: ComfyUI web UI with Manager inside JupyterLab"
