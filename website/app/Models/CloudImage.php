<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;

/**
 * سیستم‌عامل یا نرم‌افزارِ آمادهٔ سرورِ ابری.
 *
 * مشتری `key` را انتخاب می‌کند (مثلِ `ubuntu-24.04`) و در لحظهٔ ساخت، ردیفِ
 * **همان ارائه‌دهنده‌ای** که سرور رویش ساخته می‌شود خوانده و شناسهٔ بومی‌اش
 * فرستاده می‌شود. پس اگر سرور از آیزا دربیاید، همان اوبونتو با شناسهٔ آیزا نصب
 * می‌شود بی‌آنکه چیزی در ظاهر عوض شود.
 */
class CloudImage extends Model
{
    protected $fillable = [
        'provider', 'provider_ref', 'key', 'kind', 'family', 'version',
        'label', 'arch', 'min_disk_gb', 'min_ram_mb', 'is_active', 'sort',
    ];

    protected $hidden = ['provider', 'provider_ref'];

    protected $casts = ['is_active' => 'bool'];

    /** لوگو/آیکونِ خانواده — برای انتخابگرِ زیبا در پنل */
    public const ICONS = [
        'ubuntu' => '🟠', 'debian' => '🔴', 'centos' => '🟣', 'rocky' => '🟢',
        'almalinux' => '🔵', 'fedora' => '🔷', 'alpine' => '🏔️', 'arch' => '🔹',
        'opensuse' => '🦎', 'windows' => '🪟', 'freebsd' => '😈',
        'docker' => '🐳', 'wordpress' => '📝', 'nextcloud' => '☁️',
        'plesk' => '🎛️', 'cpanel' => '🎚️', 'gitlab' => '🦊', 'nginx' => '⚡',
        'mysql' => '🐬', 'postgresql' => '🐘', 'redis' => '🧱', 'mongodb' => '🍃',
        'n8n' => '🔗', 'coolify' => '🧊', 'portainer' => '📦', 'grafana' => '📊',
        'zabbix' => '🔍', 'odoo' => '🧾', 'openvpn' => '🔐', 'wireguard' => '🛡️',
    ];

    public function scopeUsable(Builder $q): Builder
    {
        return $q->where('is_active', true);
    }

    /** Do not expose upstream-only images even as disabled choices or JSON hints. */
    public function scopeForStorefront(Builder $query): Builder
    {
        if (! \App\Services\Customer\PersianCloudSales::allows()) {
            return $query->where('provider', '!=', 'arvan');
        }

        return $query->where(fn ($q) => $q->where('provider', '!=', 'arvan')
            ->orWhere(fn ($image) => $image->where('key', 'not like', '%arvan%')
                ->where('label', 'not like', '%arvan%')->where('label', 'not like', '%آروان%')
                ->whereColumn('label', '!=', 'provider_ref')));
    }

    public function icon(): string
    {
        return self::ICONS[(string) $this->family] ?? ($this->kind === 'app' ? '🧩' : '💽');
    }

    /**
     * خانواده‌هایی که لوگوی SVGِ خودمیزبان دارند: `public/assets/os/{family}.svg`.
     *
     * چرا SVGِ خودمیزبان و نه PNGِ خارجی: CSP منابعِ بیرونی را بی‌صدا بلاک می‌کند
     * (`img-src 'self'`)، و PNGِ رَستر در رتینا محو می‌شود. SVG همان «لوگوی
     * تصویریِ هم‌اندازه»‌ای است که کارفرما خواست، ولی خط‌تیز در هر مقیاس و بی‌هیچ
     * درخواستِ بیرونی. هر خانوادهٔ ناموجود به لوگوی عمومی می‌افتد، نه ۴۰۴.
     */
    public const LOGOS = [
        'ubuntu', 'debian', 'fedora', 'opensuse', 'linux',
        'centos', 'rocky', 'almalinux', 'alpine', 'arch',
        'windows', 'freebsd', 'app',
        'cpanel', 'plesk', 'mysql', 'postgresql', 'redis', 'mongodb',
        'docker', 'wordpress', 'nginx', 'gitlab', 'nextcloud', 'n8n',
    ];

    /** Brand assets for the current application catalog, self-hosted. */
    public const APP_LOGOS = [
        'ansible', 'asterisk', 'bigbluebutton', 'bun', 'cal-com', 'chroma', 'coolify', 'cpanel',
        'django', 'docker', 'dokku', 'dokploy', 'emby', 'fastpanel', 'flowise', 'forgejo',
        'ghost', 'gitea', 'gitlab', 'gpu-comfyui', 'gpu-jupyter', 'gpu-ollama', 'grafana', 'hestiacp',
        'hikka', 'hoppscotch', 'ispmanager', 'java', 'jellyfin', 'jenkins', 'jitsi', 'k3s',
        'keitaro-io', 'lamp', 'langflow', 'lemp', 'librechat', 'mailcow', 'mariadb', 'matrix',
        'mattermost', 'metabase', 'minio', 'mysql', 'n8n', 'navidrome', 'nextcloud', 'nginx',
        'nodejs', 'odoo', 'openclaw', 'owncast', 'pgadmin', 'photoprism', 'pihole', 'plane',
        'plesk', 'postgresql', 'prestashop', 'pterodactyl', 'rustdesk', 'steamcmd', 'teamspeak', 'tinycp',
        'tomcat', 'torrserver', 'uptime', 'vaultwarden', 'vikunja', 'vscode', 'wireguard', 'wordpress',
    ];

    /**
     * نشانیِ لوگوی تصویریِ این ایمیج — همیشه هم‌اندازه، خودمیزبان.
     *
     * ریشه‌نسبی (`/assets/...`) عمداً: مستقل از پیشوندِ زبان و APP_URL درست
     * می‌مانَد. خانوادهٔ بی‌لوگو به `linux` (سیستم‌عامل) یا `app` (نرم‌افزار)
     * می‌افتد تا هیچ‌گاه تصویرِ شکسته نشود.
     */
    public function logo(): string
    {
        $fam = (string) $this->family;

        if ($this->kind === 'app' && in_array($fam, self::APP_LOGOS, true)) {
            return "/assets/apps/{$fam}.svg";
        }

        if (in_array($fam, self::LOGOS, true)) {
            return "/assets/os/{$fam}.svg";
        }

        return '/assets/os/'.($this->kind === 'app' ? 'app' : 'linux').'.svg';
    }

    /**
     * فهرستِ یکسان‌شده برای نمایش به مشتری — بی‌تکرار، بی‌نامِ ارائه‌دهنده.
     *
     * فقط ایمیج‌هایی می‌آیند که **دستِ‌کم یکی** از ارائه‌دهنده‌ها داشته باشد؛
     * چون تحویل روی ارائه‌دهندهٔ ارزان‌ترِ موجود انجام می‌شود، در `forProvider()`
     * دوباره فیلتر می‌شود تا گزینهٔ نشدنی به مشتری نشان داده نشود.
     *
     * @return \Illuminate\Support\Collection<int, CloudImage>
     */
    public static function catalog(string $kind = 'os', ?string $provider = null, bool $storefront = false)
    {
        return static::query()
            ->usable()
            ->when($storefront, fn ($q) => $q->forStorefront())
            ->where('kind', $kind)
            ->when($provider, fn ($q) => $q->where('provider', $provider))
            ->orderBy('family')
            ->orderByDesc('version')
            ->get()
            ->unique('key')
            ->values();
    }

    /**
     * شناسهٔ بومیِ این کلید نزدِ یک ارائه‌دهنده — قلبِ ترجمهٔ سفیدبرچسب.
     *
     * `$arch` را همیشه از پلنی که سرور رویش ساخته می‌شود بده. یک کلید (مثلِ
     * `ubuntu-24.04`) نزدِ هتزنر **دو ردیف** دارد — x86 و arm — و اگر ردیفِ
     * معماریِ دیگر برگردد، زیرساخت سفارش را با «معماریِ ناسازگار» رد می‌کند:
     * پول گرفته شده و سرور تحویل نمی‌شود.
     *
     * اگر معماریِ خواسته‌شده نباشد **null** برمی‌گردد، نه ردیفِ ناجور؛ فراخوان
     * می‌تواند سراغِ زیرساختِ دیگری برود که همان سیستم‌عامل را دارد.
     */
    public static function refFor(string $provider, string $key, ?string $arch = null): ?string
    {
        $rows = static::query()
            ->usable()
            ->where('provider', $provider)
            ->where('key', $key)
            ->get(['provider_ref', 'arch']);

        if ($rows->isEmpty()) {
            return null;
        }

        if (! filled($arch)) {
            return (string) $rows->first()->provider_ref;
        }

        // اول تطبیقِ دقیق، بعد ایمیجِ بی‌قیدِ معماری (زیرساختی که معماری اعلام
        // نمی‌کند). ردیفِ معماریِ دیگر هرگز برنمی‌گردد.
        $match = $rows->firstWhere('arch', $arch)
            ?? $rows->first(fn ($r) => ! filled($r->arch));

        return $match !== null ? (string) $match->provider_ref : null;
    }

    /** شناسهٔ ایمیج فقط وقتی که واقعاً روی منابع این پلن قابل نصب باشد. */
    public static function compatibleRefFor(CloudPlan $plan, string $key, ?\Illuminate\Support\Collection $prefetched = null): ?string
    {
        $rows = $prefetched ?? static::query()
            ->usable()
            ->where('provider', (string) $plan->provider)
            ->where('key', $key)
            ->get();

        $match = $rows->first(function (CloudImage $row) use ($plan, $key) {
            if (! $row->is_active || $row->provider !== $plan->provider || $row->key !== $key) { return false; }
            if ($plan->provider === 'vpstc'
                && ! str_starts_with((string) $row->provider_ref, $plan->provider_ref.'|')) {
                return false;
            }
            if ($plan->isRobotGpu() && ($row->kind !== 'os'
                || ! in_array((string) $row->provider_ref, (array) data_get($plan->network_terms, 'os_refs', []), true))) {
                return false;
            }
            if (! self::providerAccessIsAutomated((string) $plan->provider, $row)) {
                return false;
            }
            if ($plan->provider === 'arvan' && $row->kind === 'app') {
                if (\App\Services\Cloud\ArvanApplicationImages::imageId((string) $plan->provider_location, (string) $row->provider_ref) === null
                    || (int) $plan->vcpu < \App\Services\Cloud\ArvanApplicationImages::minCpu((string) $row->family)) {
                    return false;
                }
            }
            // LightNode image UUIDs are regional; never install another city's image.
            if ($plan->provider === 'lightnode') {
                $planRef = explode('|', (string) $plan->provider_ref);
                $locationRef = explode('|', (string) $plan->provider_location);
                $imageRef = explode('|', (string) $row->provider_ref);
                if (count($planRef) !== 3 || count($locationRef) !== 2 || count($imageRef) !== 2
                    || in_array('', $planRef, true) || in_array('', $imageRef, true)
                    || array_slice($planRef, 0, 2) !== $locationRef || $imageRef[0] !== $planRef[0]) {
                    return false;
                }
            }
            if ($plan->provider === 'lightnode' && strtolower((string) $row->family) === 'windows'
                && ((int) $plan->vcpu < 2 || (int) $plan->ram_mb < 4096)) {
                return false;
            }
            $archOk = ! filled($row->arch)
                || ! filled($plan->arch)
                || (string) $row->arch === (string) $plan->arch;

            return $archOk
                && ((string) $plan->provider !== 'salad'
                    || \App\Services\Cloud\SaladClient::imageSupportsGpu((string) $row->provider_ref, (string) $plan->gpu_model))
                && (int) $row->min_disk_gb <= (int) ($plan->boot_disk_gb ?? $plan->disk_gb)
                && (int) $row->min_ram_mb <= (int) $plan->ram_mb;
        });

        return $match !== null ? (string) $match->provider_ref : null;
    }

    /** Preserve the live Arvan access gate alongside regional/resource checks. */
    public static function providerAccessIsAutomated(string $provider, CloudImage $image): bool
    {
        if ($provider !== 'arvan' || strtolower((string) $image->family) !== 'windows') {
            return true;
        }

        $allowed = array_values(array_filter(array_map(
            'trim',
            explode(',', (string) (Setting::get('arvan_windows_ready_image_refs') ?? ''))
        )));

        return in_array((string) $image->provider_ref, $allowed, true);
    }
}
