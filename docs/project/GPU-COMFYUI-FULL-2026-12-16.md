# ComfyUI managed GPU workspace

New gpu-comfyui purchases use ghcr.io/servernetir/gpu-comfyui:0.47.5-sn2. The tested Linux amd64 manifest is sha256:1d9496d7dd667851b68a6a680f471611521839ee8cd1a67e743b12f2145934aa. The build source is docker/gpu-comfyui at revision 0463e91a6bf0776c8beaf7169f3e630fb346aa05. Keep this release tag immutable. Review a new tag and run GPU acceptance before upgrading.

## Delivery

The store and provider keep the gpu-comfyui key. A cached legacy catalog reference is normalized at creation. Existing container groups are never patched by this change. Retain the old API guide on groups without notebook credentials. The app catalog sync reads the new label and reference from SaladClient. To reconcile the catalog immediately, compare and save only the existing active app row for this key, preserving its identity and every other field. Do not start a fleet sync or edit customer records.

Each creation starts start-notebook.py on 8888 with its own Jupyter login token. Both probes check /login. ComfyUI is launched on demand from the JupyterLab launcher at /comfyui/ behind notebook authentication. Keep the underlying ComfyUI port private. Never pass the provider key to a customer. Launcher credentials require the owner-scoped POST and the verified branded origin. Hourly capacity settlement requires a decryptable password and a valid gateway. An incomplete delivery stays unpaid and uses the existing timeout handling.

## Acceptance and recovery

Check the seven storefront locales, a compatible offer, exclusion of unsupported cards, and the authenticated launch in isolated checkout tests. Test registration, capacity, provisioning, one debit, encrypted credentials, wrong-owner denial, and legacy access. For a separately authorized live trial, check the launcher tile, terminal, Manager, GPU execution, outputs and download. DreamShaper 8 and FFmpeg are bundled. Users supply video models and should download their work before stopping.

Use the reviewed release operator and per-pool activation. If provisioning fails, pause only new ComfyUI sales and retain the workspace reader for already delivered orders. Before rolling back, check for intervening orders and catalog changes. Restore the captured catalog values only if they still match this release. Do not rewrite or restart existing groups.
