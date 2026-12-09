ComfyUI (full web UI)
=====================

Open ComfyUI:   the ComfyUI tile in the JupyterLab launcher, or <this address>/comfyui/
                (the first open starts ComfyUI; it can take up to a minute)
Terminal:       JupyterLab menu  File > New > Terminal
ComfyUI folder: /opt/ComfyUI  (also at ~/ComfyUI)
  models        ComfyUI/models/checkpoints, loras, vae, ...
  custom nodes  ComfyUI/custom_nodes  (or install them with the Manager button in ComfyUI)
  outputs       ComfyUI/output
Log:            ~/comfyui.log
Included model: DreamShaper 8 (Stable Diffusion 1.5)

Important: storage is not kept when the server is powered off. Download your outputs
before powering off, and download extra models and nodes again after powering on.
