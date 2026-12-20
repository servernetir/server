<?php

namespace App\Services\Cloud;

use App\Models\Service;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\File;

/** Private recipes. No user-provided code, network requests or provider writes. */
final class GpuTemplate
{
    public const CATALOG = [
        ["https://huggingface.co/Comfy-Org/MiniMax-H3/resolve/4b53a35191437de05370da548e59aeabe2a5a09a/loras/pika_h3_flex_ref2va_v1_bf16.safetensors","loras/pika_h3_flex_ref2va_v1_bf16.safetensors",1956172304,"de3745ceb7d8d5c20898dd8fa3a05f1c0b00089ccd55297b2a8bab95c766b0e0"],
        ["https://huggingface.co/Comfy-Org/MiniMax-H3/resolve/4b53a35191437de05370da548e59aeabe2a5a09a/text_encoders/qwen3vl_32b_minimax_h3_int8_convrot.safetensors","text_encoders/qwen3vl_32b_minimax_h3_int8_convrot.safetensors",27141342152,"bc2ced0fbea64757fa9acddccfc0b3f4819d1dcf1da6c124d690d368be283923"],
        ["https://huggingface.co/Comfy-Org/MiniMax-H3/resolve/4b53a35191437de05370da548e59aeabe2a5a09a/vae/minimax_h3_audio_vae_fp32.safetensors","vae/minimax_h3_audio_vae_fp32.safetensors",605254808,"8e505d95dd1561d47abd43d4238fd40d9bb1ae9e147ed0a4cba778d76ae4db48"],
        ["https://huggingface.co/Comfy-Org/MiniMax-H3/resolve/4b53a35191437de05370da548e59aeabe2a5a09a/vae/minimax_h3_video_vae_fp16.safetensors","vae/minimax_h3_video_vae_fp16.safetensors",5207808496,"7c1f131492e7eddacaac9069a61b81bdd39de5cc96561e677c5eab1cdce5e522"],
        ["https://huggingface.co/Comfy-Org/Wan-2.2/resolve/5df3a4a3ed0628002308022198249dbbbd045d09/split_files/diffusion_models/wan2.2_s2v_14B_fp8_scaled.safetensors","diffusion_models/wan2.2_s2v_14B_fp8_scaled.safetensors",16394832474,"140e75af5534ac3d91e710d9df756f7032addd64b341ba2c1c70e3e6da9aa216"],
        ["https://huggingface.co/hoidhxd/MiniMax-H3-x-Z-Image-hybrid/resolve/1fde45293a55a8c611a50ea3c1af195e2649f39b/minimax_h3_hybrid_fl2va_ref2va_zs05_b25-49_int8.safetensors","diffusion_models/minimax_h3_hybrid_fl2va_ref2va_zs05_b25-49_int8.safetensors",20970379800,"d01725e9b7a0647e71585ab4054cd820de9576ff1a5396e5cc5151335f3a65f0"],
    ];

    public static function allowed(Service $s): bool
    {
        return Auth::guard('customer')->id() === $s->customer_id && $s->customer_id > 0
            && !session()->has('impersonator_id') && $s->status === 'active'
            && $s->cloudInstance?->provider === 'salad' && $s->cloudInstance->service_id === $s->id;
    }

    private static function path(Service $s): string
    {
        abort_unless(self::allowed($s), 404);
        return storage_path('app/private/gpu-templates/'.$s->customer_id.'.enc');
    }

    public static function saved(Service $s): array
    {
        $path = self::path($s);
        if (!is_file($path)) return [];
        $data = json_decode(Crypt::decryptString(File::get($path)), true, 12, JSON_THROW_ON_ERROR);
        abort_unless($data['owner'] === $s->customer_id, 404);
        return $data['templates'];
    }

    public static function validateRows(array $rows): array
    {
        abort_unless(count($rows) >= 1 && count($rows) <= 24, 422);
        $seen = [];
        foreach ($rows as $item) {
            abort_unless(is_array($item) && array_is_list($item) && count($item) === 4, 422);
            [$url, $dest, $size, $sha] = $item;
            abort_unless(is_string($url) && strlen($url) < 500 && !str_contains($url,'..')
                && preg_match('~\Ahttps://huggingface\.co/[\w-]+/[\w.-]+/resolve/[a-f0-9]{40}/(?:[\w.-]+/)*[\w.-]+\.safetensors\z~D',$url)
                && is_string($dest) && preg_match('~\A(?:diffusion_models|checkpoints|clip|loras|text_encoders|vae|controlnet|upscale_models|clip_vision)/[\w.-]{1,160}\.safetensors\z~D',$dest)
                && basename($url) === basename($dest) && !isset($seen[$dest])
                && is_int($size) && $size > 0 && $size <= 160000000000
                && is_string($sha) && preg_match('/\A[a-f0-9]{64}\z/D',$sha), 422);
            $seen[$dest] = true;
        }
        return array_values($rows);
    }

    public function change(Request $request, Service $service)
    {
        $path = self::path($service);
        $input = $request->validate([
            'task'=>'required|in:save,download,remove', 'slot'=>'required|integer|between:1,5',
            'title'=>'nullable|string|max:48', 'models'=>'nullable|array|max:6',
            'models.*'=>'integer|between:0,5|distinct', 'extra'=>'nullable|string|max:16000',
        ]);
        $slot = (int)$input['slot'];
        if ($input['task'] === 'download') {
            $entry = self::saved($service)[$slot] ?? null;
            abort_unless($entry, 404);
            return response(self::notebook(self::validateRows($entry['rows'])), 200, [
                'Content-Type'=>'application/octet-stream',
                'Content-Disposition'=>'attachment; filename="servernet-gpu-'.$slot.'.ipynb"',
                'Cache-Control'=>'private, no-store', 'X-Content-Type-Options'=>'nosniff',
            ]);
        }
        File::ensureDirectoryExists(dirname($path), 0700);
        return app('cache')->lock('gpu-template:'.$service->customer_id, 10)->block(3, function () use ($service, $input, $slot, $path) {
            $saved = self::saved($service);
            if ($input['task'] === 'remove') {
                unset($saved[$slot]);
            } else {
                abort_if(isset($saved[$slot]), 409);
                $extra = json_decode($input['extra'] ?? '[]', true, 6);
                abort_unless(is_array($extra) && array_is_list($extra), 422);
                $rows = array_map(fn($i)=>self::CATALOG[(int)$i],$input['models'] ?? []);
                $saved[$slot] = ['title'=>$input['title'] ?? 'GPU '.$slot, 'rows'=>self::validateRows(array_merge($rows,$extra))];
            }
            File::replace($path, Crypt::encryptString(json_encode(['owner'=>$service->customer_id,'templates'=>$saved], JSON_THROW_ON_ERROR)), 0600);
            return redirect()->to(lroute('account.cloud.show',$service).'#gpu-templates');
        });
    }

    public static function notebook(array $rows): string
    {
        $data = json_encode(self::validateRows($rows), JSON_THROW_ON_ERROR | JSON_UNESCAPED_SLASHES);
        $code = <<<'PY'
import hashlib, json, os, shutil, urllib.request, fcntl
from pathlib import Path
from urllib.parse import urlparse

def digest(path):
    h = hashlib.sha256()
    with path.open('rb') as f:
        for chunk in iter(lambda: f.read(4 << 20), b''):
            h.update(chunk)
    return h.hexdigest()

def install(root, rows):
    root = Path(root).resolve()
    root.mkdir(exist_ok=True, parents=True)
    with os.fdopen(os.open(root / '.servernet-template.lock', os.O_CREAT | os.O_RDWR | os.O_NOFOLLOW, 0o600), 'r+b') as lock:
        fcntl.flock(lock, fcntl.LOCK_EX | fcntl.LOCK_NB)
        pending = []
        for url, dest, size, sha in rows:
            path = root / dest
            if path.resolve() != path or root not in path.parents or path.is_symlink():
                raise RuntimeError('Unsafe destination')
            if path.exists():
                if path.stat().st_size != size or digest(path) != sha:
                    raise RuntimeError('Existing file differs: ' + path.name)
                print('Verified', path.name)
                continue
            pending.append((url, path, size, sha))
        if sum(x[2] for x in pending) + 2**30 > shutil.disk_usage(root).free:
            raise RuntimeError('Insufficient free space')
        for url, path, size, sha in pending:
            path.parent.mkdir(exist_ok=True, parents=True)
            tmp = path.with_suffix('.' + sha + '.part')
            if tmp.is_symlink() or (tmp.exists() and (not tmp.is_file() or tmp.stat().st_nlink != 1)):
                raise RuntimeError('Unsafe partial file')
            offset = tmp.stat().st_size if tmp.exists() else 0
            print('Downloading', path.name, size, flush=True)
            if offset != size:
                req = urllib.request.Request(url, headers={'Range': 'bytes=%d-' % offset} if offset else {})
                with urllib.request.urlopen(req, timeout=90) as r:
                    if urlparse(r.url).scheme != 'https' or r.status not in (200, 206):
                        raise RuntimeError('Unexpected response')
                    if r.status == 206 and r.headers.get('Content-Range') != f'bytes {offset}-{size-1}/{size}':
                        raise RuntimeError('Bad range')
                    with tmp.open('ab' if r.status == 206 else 'wb') as f:
                        for chunk in iter(lambda: r.read(4 << 20), b''):
                            if f.tell() + len(chunk) > size:
                                raise RuntimeError('Unexpected length')
                            f.write(chunk)
            if tmp.stat().st_size != size:
                raise RuntimeError('Interrupted download. Run again to resume.')
            if digest(tmp) != sha:
                tmp.unlink()
                raise RuntimeError('Checksum mismatch')
            os.link(tmp, path)
            tmp.unlink()
            print('Verified', path.name)
    print('Template ready:', root)

roots = [Path(p) for p in ('/opt/ComfyUI', '/workspace/ComfyUI', '/home/jovyan/ComfyUI', '/content/ComfyUI', '/ComfyUI', 'ComfyUI', '.')]
base = next((p for p in roots if (p/'main.py').is_file() and (p/'models').is_dir()), None)
if not base:
    raise RuntimeError('Set base to your ComfyUI directory before running install()')
PY;
        $code .= "\ninstall(base/'models', ".$data.")\n";
        return json_encode(['nbformat'=>4,'nbformat_minor'=>4,'metadata'=>(object)[],
            'cells'=>[['cell_type'=>'code','metadata'=>(object)[],'source'=>$code,
                'execution_count'=>null,'outputs'=>[]]]], JSON_THROW_ON_ERROR|JSON_UNESCAPED_SLASHES);
    }
}
