# Appended to /etc/jupyter/jupyter_server_config.py (the file the Jupyter base image loads).
# A JSON file in jupyter_server_config.d/ is NOT enough: the server only reads
# extension switches from there, so ServerProxy.servers stayed empty (tested on Salad 2026-12-09).
c.ServerProxy.servers = {
    "comfyui": {
        "command": ["/usr/local/bin/start-comfyui", "{port}"],
        "port": 8188,
        "timeout": 300,
        "absolute_url": False,
        "new_browser_tab": True,
        "launcher_entry": {"enabled": True, "title": "ComfyUI"},
    }
}
