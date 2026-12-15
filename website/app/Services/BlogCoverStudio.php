<?php

namespace App\Services;

use App\Models\AiModel;
use App\Models\Post;
use App\Services\Ai\AiCaller;
use App\Services\Ai\AiNative;
use App\Services\Ai\DeepInfraCatalog;
use App\Services\AiProviders\AiProviderCallException;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use RuntimeException;

final class BlogCoverStudio
{
    public const MODEL = 'di-black-forest-labsflux-1-schnell-9979f6c653';
    public const PREFIX = '/assets/img/blog-covers/';
    private const ARCHIVE_LIMIT = 10_000_000;
    private const MONTH_LIMIT = 5_000_000;
    private const RESERVE = 10_000; // USD micros. Count even ambiguous attempts at full reserve.
    private const CUSTOM = 'n8n-backup-migration-guide';
    private const CUSTOM_SHA = 'ac0e2bb6f4908fc84a634fe5e267e949f0b74d5806529857a869993b739c173a';

    public static function srcset(string $url): ?string
    {
        if (!preg_match('~^/assets/img/blog-covers/[a-z0-9-]+-[a-f0-9]{16}\.webp$~D', $url)) return null;
        $stem = substr($url, 0, -5);
        return "$stem-480.webp 480w, $stem-800.webp 800w, $url 1280w";
    }

    public static function prompt(Post $post, ?string $concept): string
    {
        $id = (int) $post->id;
        $colors = ['cyan and warm copper', 'teal and coral', 'sapphire and amber', 'indigo and ice blue',
            'emerald and satin gold', 'electric blue and lime', 'aqua and rose gold'];
        $view = ['isometric diorama', 'close-up studio still life', 'three-quarter product view',
            'low angle miniature scene', 'symmetrical front view', 'overhead tabletop composition'];
        $tone = $colors[$id % count($colors)];
        $angle = $view[$id % count($view)];
        if (!$concept) {
            $title = $post->translations()->where('locale', 'en')->value('title');
            $subject = trim(mb_substr(strip_tags($title ?: str_replace('-', ' ', $post->slug)), 0, 170));
            $prop = match (true) {
                (bool) preg_match('/gpu|nvidia|cuda|tensor|accelerat/i', $subject) => 'machined GPU module with luminous silicon traces',
                (bool) preg_match('/ssl|security|privacy|protect|encrypt|firewall/i', $subject) => 'armored translucent shield and a protected object',
                (bool) preg_match('/mail|smtp|dmarc/i', $subject) => 'a physical envelope travelling on an optical link',
                (bool) preg_match('/seo|search|crawl|index/i', $subject) => 'precision search lens over a layered webpage model',
                (bool) preg_match('/backup|storage|recover|database/i', $subject) => 'stacked removable storage and a glass data capsule',
                (bool) preg_match('/dns|domain|network|cdn/i', $subject) => 'fiber links between miniature landmarks on a globe',
                (bool) preg_match('/kubernetes|container|docker/i', $subject) => 'modular industrial containers and an orchestration hub',
                default => 'a single recognizable physical metaphor for the main subject',
            };
            $concept = "$prop, specifically illustrating the engineering topic: $subject";
        }
        return "High-end editorial 3D illustration of $concept. $angle, tactile brushed titanium and frosted glass, "
            ."$tone accents, deep midnight navy seamless studio, softbox highlights, detailed contact shadows. "
            .'One clear visual story with large distinct shapes, primary subjects centered, comfortable outer margins. '
            .'Unbranded objects, entirely wordless, blank surfaces, no letters, no numbers, no captions or watermark.';
    }

    private function save(string $path, string $bytes, int $mode = 0600): void
    {
        $temp = $path.'.'.bin2hex(random_bytes(6)).'.tmp';
        try {
            if (!$bytes || file_put_contents($temp, $bytes) !== strlen($bytes)
                || !chmod($temp, $mode) || !rename($temp, $path)) throw new RuntimeException('write_failed');
        } finally {
            if (is_file($temp)) unlink($temp);
        }
    }

    // A lock shared by all workers covers both the cap and the durable send marker.
    private function reserve(string $dir, string $job, bool $archive): bool
    {
        $lock = fopen($dir.'/budget.lock', 'c+');
        if (!$lock || !flock($lock, LOCK_EX)) throw new RuntimeException('budget_lock');
        try {
            $bucket = $archive ? 'archive' : now('Asia/Tehran')->format('Y-m');
            $limit = $archive ? self::ARCHIVE_LIMIT : self::MONTH_LIMIT;
            $attempts = glob("$dir/$bucket-*.reserve");
            if ($attempts === false || (count($attempts) + 1) * self::RESERVE > $limit) return false;
            $this->save("$dir/$bucket-".bin2hex(random_bytes(10)).'.reserve', basename($job));
            $this->save($job.'.pending', $bucket);
            return true;
        } finally {
            fclose($lock);
        }
    }

    private function generate(Post $post, string $dir, string $job, ?string $concept): string
    {
        $model = AiModel::where('slug', self::MODEL)->firstOrFail();
        $provider = $model->provider;
        if ($model->upstream_model !== 'black-forest-labs/FLUX-1-schnell' || $model->category !== 'image'
            || $model->status !== 'active' || $model->suspended_at || !$provider?->isLiveCapable()
            || $provider->slug !== 'deepinfra' || $provider->isPaused() || $provider->daily_cost_cap_micro
            || !DeepInfraCatalog::isFresh($model) || !($driver = AiCaller::driverFor($provider))) {
            throw new RuntimeException('provider_unavailable');
        }
        $request = app(AiNative::class)->prepare([
            'model' => self::MODEL, 'prompt' => self::prompt($post, $concept),
            'width' => 1280, 'height' => 800, 'num_images' => 1, 'num_inference_steps' => 4,
            'seed' => (int) hexdec(substr(hash('sha256', $post->slug), 0, 7)),
        ], $model);
        $quote = (int) ($request->native['max_cost_micro'] ?? 0);
        if ($quote <= 0 || $quote > self::RESERVE || is_file($dir.'/paused')) throw new RuntimeException('cost_guard');
        if (!$this->reserve($dir, $job, $concept !== null)) throw new RuntimeException('budget_limit');
        try {
            // Internal editorial production on the company provider. No customer account or customer wallet.
            $result = $driver->chat($model, $request->body(), 65);
        } catch (AiProviderCallException $e) {
            if (!$e->sent || in_array($e->status, [429, 401, 402], true)) {
                rename($job.'.pending', $job.'.retry');
            }
            throw new RuntimeException('provider_'.($e->status ?: 'connection'));
        }
        $body = $result->body;
        $cost = $body['inference_status']['cost'] ?? null;
        if (!is_numeric($cost) || $cost < 0 || $cost * 1_000_000 > self::RESERVE) {
            $this->save($dir.'/paused', 'unverified_cost');
            throw new RuntimeException('cost_unverified');
        }
        $this->save($job.'.cost', (string) $cost);
        if (!empty($body['error']) || !in_array($body['inference_status']['status'] ?? '', ['succeeded','success'], true)
            || !empty($body['has_nsfw_concepts'][0]) || !empty($body['nsfw_content_detected'][0])) {
            throw new RuntimeException('review_required');
        }
        $data = $body['images'][0] ?? '';
        if (!is_string($data) || !preg_match('~^data:image/(?:jpeg|jpg|webp|png);base64,~i', $data, $match)
            || strlen($data) > 16000000 || !($bytes = base64_decode(substr($data, strlen($match[0])), true))) {
            throw new RuntimeException('image_format');
        }
        return $bytes;
    }

    public function publish(Post $post, ?string $concept): string
    {
        $dir = storage_path('app/private/blog-covers');
        $root = is_dir(base_path('../public_html/assets/img')) ? realpath(base_path('../public_html')) : public_path();
        $out = $root.rtrim(self::PREFIX, '/');
        foreach ([$dir => 0700, $out => 0755] as $path => $mode) {
            if (is_link($path)) throw new RuntimeException('unsafe_directory');
            if (!is_dir($path) && !@mkdir($path, $mode, true) && !is_dir($path)) throw new RuntimeException('mkdir');
        }
        if (!is_writable($out) || !function_exists('imagewebp') || disk_free_space($dir) < 200000000) throw new RuntimeException('storage');
        $job = $dir.'/'.$post->id.'-'.substr(hash('sha256', $post->slug), 0, 12);
        $lock = fopen($job.'.lock', 'c+');
        if (!$lock || !flock($lock, LOCK_EX | LOCK_NB)) return 'busy';
        try {
            $current = Post::whereKey($post->id)->where('slug', $post->slug)->where('type', 'blog')->published()->first();
            if (!$current || img_url($current->image) || is_file($job.'.done')) return 'skip';
            if (!is_file($job.'.source')) {
                if (is_file($job.'.pending')) return 'review';
                if (is_file($job.'.retry') && time() - filemtime($job.'.retry') < 900) return 'cooldown';
                if ($post->slug === self::CUSTOM) {
                    $bytes = file_get_contents($dir.'/n8n.webp');
                    if (hash('sha256', $bytes) !== self::CUSTOM_SHA) throw new RuntimeException('custom_digest');
                } else {
                    $bytes = $this->generate($post, $dir, $job, $concept);
                }
                $this->save($job.'.source', $bytes);
            }
            $bytes = file_get_contents($job.'.source');
            $info = @getimagesizefromstring($bytes);
            if (!$info || $info[0] !== 1280 || $info[1] !== 800 || !($im = @imagecreatefromstring($bytes))) {
                throw new RuntimeException('invalid_dimensions');
            }
            $stem = trim(substr(strtolower(preg_replace('/[^a-zA-Z0-9-]+/', '-', $post->slug)), 0, 90), '-') ?: 'article';
            $stem .= '-'.substr(hash('sha256', $bytes), 0, 16);
            foreach ([480, 800, 1280] as $width) {
                $name = $stem.($width === 1280 ? '' : '-'.$width).'.webp';
                $frame = $width === 1280 ? $im : imagescale($im, $width, (int) ($width * 5 / 8), IMG_BICUBIC_FIXED);
                ob_start();
                try {
                    if (!imagewebp($frame, null, $width === 1280 ? 87 : 82)) throw new RuntimeException('encoding');
                    $encoded = ob_get_contents();
                } finally {
                    ob_end_clean();
                }
                if ((getimagesizefromstring($encoded)[0] ?? 0) !== $width) throw new RuntimeException('invalid_derivative');
                $this->save($out.'/'.$name, $encoded, 0644);
            }
            $url = self::PREFIX.$stem.'.webp';
            $this->save($job.'.receipt', json_encode(['id'=>$post->id, 'slug'=>$post->slug, 'before'=>$current->image,
                'after'=>$url, 'source_sha256'=>hash('sha256', $bytes)], JSON_THROW_ON_ERROR));
            $changed = DB::table('posts')->where('id', $post->id)->where('type', 'blog')->where('status', 'published')
                ->where('slug', $post->slug)->where('image', $current->image)->update(['image'=>$url]);
            if (!$changed) return 'conflict';
            $this->save($job.'.done', $url);
            foreach (['fa','en','tr','ru','az','fr','ar'] as $lang) Cache::forget("blog.index.blog.$lang");
            return 'published';
        } finally {
            fclose($lock);
        }
    }
}
