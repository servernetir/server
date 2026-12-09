<?php

namespace App\Services\Cloud;

use App\Models\CloudInstance;

/**
 * Which ComfyUI a GPU service runs.
 *
 * New orders get the full build (JupyterLab + ComfyUI web UI) and, like gpu-jupyter,
 * a one-time Jupyter login token stored as the instance password. Groups created
 * before Dec 2026 run the API-only image and have no password, so their page keeps
 * the API guide. A legacy group converted by support carries meta.gpu_app_ui=comfyui-full.
 */
final class GpuComfyUi
{
    public static function isFull(CloudInstance $instance): bool
    {
        return data_get($instance->meta, 'gpu_app_ui') === 'comfyui-full'
            || filled($instance->root_password_enc);
    }
}
