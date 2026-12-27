<?php

namespace App\Services\Cloud;

use App\Models\CloudLocation;
use App\Models\CloudInstance;
use App\Models\Setting;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

/**
 * زیرساختِ ۵ — Proxmox VE (میزبانِ **خودمان** در ایران).
 *
 * ═══ چرا این درایور با بقیه فرق دارد ═══
 *
 * هتزنر/آیزا/آروان سرور را «می‌خریم»؛ این‌جا سرور را روی سخت‌افزارِ خودمان
 * **می‌سازیم**. پس نه کاتالوگِ فروش دارد و نه قیمتِ ارز — یک پلنِ ثابتِ
 * «Exit VPS» داریم که رویش VM با clone از یک قالبِ cloud-init بالا می‌آید.
 *
 * ساختِ سرور = clone قالب → تنظیمِ cloud-init (کاربر/رمز/شبکه) → روشن‌کردن.
 * IP از یک محدودهٔ ثابت (subnet داخلی) با اسکنِ VMهای موجود انتخاب می‌شود.
 *
 * ⚠️ سفیدبرچسبی این‌جا هم برقرار است: مشتری فقط «تهران» را می‌بیند، و نامِ
 * Proxmox/شناسهٔ VMID هرگز به `message`ِ مشتری‌رس نمی‌رود — فقط در `raw` (که
 * پنلِ مدیریت می‌خواند) و در لاگ.
 *
 * ⚠️ «تعویض‌پذیریِ» میزبان: همهٔ مقادیر (آدرس، نود، قالب، storage، …) از
 * Settings خوانده می‌شوند، پس عوض‌کردنِ سرورِ Proxmox = تغییرِ یک تنظیم، بی‌دیپلوی.
 *
 * ⚠️ مسیریابیِ کشوریِ اکسیت (per-country) عمداً این‌جا نیست — افزایشِ بعدی است.
 * فعلاً فقط برچسبِ اختیاریِ `exit_country` را در description‌ِ VM ذخیره می‌کنیم.
 *
 * قرارداد: هیچ متدی throw نمی‌کند؛ خطا در آرایهٔ برگشتی (`ok=false`) می‌آید.
 */
class ProxmoxClient implements CloudProvider
{
    private const DEFAULT_API_URL = 'https://85.9.108.118:8006/api2/json';

    private const DEFAULT_TOKEN_ID = 'svc-controller@pve!provisioner';

    /** نوعِ منبع در Proxmox — ماشینِ مجازی و کانتینر دو مسیرِ APIِ متفاوت دارند. */
    public const KIND_QEMU = 'qemu';

    public const KIND_LXC = 'lxc';

    /**
     * کشِ `/cluster/resources` برای طولِ عمرِ همین شیء.
     *
     * ⚠️ بدونِ این، هر عملیات (وضعیت، روشن/خاموش، حذف) یک تماسِ اضافه می‌زند.
     * `false` یعنی تماس شکست خورد و نباید دوباره تلاش شود؛ `null` یعنی هنوز
     * پرسیده نشده.
     *
     * @var array<int, array{ref:string,name:string,status:string,node:string,kind:string}>|false|null
     */
    private array|false|null $clusterCache = null;

    public function slug(): string
    {
        return 'proxmox';
    }

    // ───────────────────────── پیکربندی (با پیش‌فرض) ─────────────────────────

    private function baseUrl(): string
    {
        return rtrim((string) (Setting::get('proxmox_api_url') ?: self::DEFAULT_API_URL), '/');
    }

    private function node(): string
    {
        return (string) (Setting::get('proxmox_node') ?: 'ir');
    }

    private function tokenId(): string
    {
        return (string) (Setting::get('proxmox_token_id') ?: self::DEFAULT_TOKEN_ID);
    }

    private function tokenSecret(): ?string
    {
        return Setting::getSecret('proxmox_token_secret');
    }

    private function templateVmid(): int
    {
        return (int) (Setting::get('proxmox_template_vmid') ?: 9002);
    }

    private function storage(): string
    {
        return (string) (Setting::get('proxmox_storage') ?: 'vmstoreid');
    }

    /** poolِ مقصدِ ماشین‌های مشتری — ACLِ توکن فقط همین‌جا اجازهٔ ساخت دارد */
    private function pool(): string
    {
        return (string) (Setting::get('proxmox_pool') ?: 'customers');
    }

    private function bridge(): string
    {
        return (string) (Setting::get('proxmox_bridge') ?: 'vmbr1');
    }

    private function gateway(): string
    {
        return (string) (Setting::get('proxmox_gateway') ?: '10.10.10.1');
    }

    private function ipStart(): string
    {
        return (string) (Setting::get('proxmox_ip_start') ?: '10.10.10.60');
    }

    /**
     * «تنظیم‌شده» = فقط توکنِ سرّی لازم است؛ بقیه پیش‌فرض دارند. بی‌توکن هیچ
     * تماسی امضا نمی‌شود و هر درخواست ۴۰۱ می‌گیرد.
     */
    public function isConfigured(): bool
    {
        return filled($this->tokenSecret());
    }

    public function capabilities(): array
    {
        return [
            'console'        => false,   // noVNC از راهِ API فعلاً استاب است
            'rebuild'        => true,
            'resize'         => false,   // تغییرِ پلن استاب است
            'snapshot'       => false,
            'metrics'        => false,   // استاب
            'reset_password' => true,
            'ipv6'           => false,
            'rescue'         => false,
            // کلیدِ SSH از راهِ cloud-init در createServer تزریق می‌شود، نه از
            // «حسابِ ما نزدِ زیرساخت» — پس مسیرِ uploadSshKeyِ پایپ‌لاین این‌جا
            // معنا ندارد و false است تا فروشگاه گزینهٔ نشدنی نشان ندهد.
            'ssh_key'        => false,
            'extra_ip'       => false,   // استاب
        ];
    }

    // ───────────────────────── لایهٔ تماس ─────────────────────────

    /**
     * ⚠️ سه نکتهٔ Proxmox:
     *  • احراز با هدرِ `Authorization: PVEAPIToken=<token_id>=<token_secret>`
     *    (نه Bearer). این توکنِ API است، پس نه نشست لازم است نه CSRF.
     *  • گواهی و نام میزبان بررسی می‌شوند. CA خصوصی از تنظیمات خوانده می‌شود.
     *  • پاسخ‌ها در `{"data": …}` می‌آیند و کدِ HTTP درست داده می‌شود.
     *
     * @return array{ok:bool,status:int,body:array,message:string}
     */
    private function req(string $method, string $path, array $payload = []): array
    {
        if (! $this->isConfigured()) {
            return ['ok' => false, 'status' => 0, 'body' => [], 'message' => 'اتصالِ این زیرساخت تنظیم نشده است.'];
        }

        $method = strtoupper($method);
        $url = $this->baseUrl().$path;

        try {
            if (strtolower((string) parse_url($url, PHP_URL_SCHEME)) !== 'https'
                || ! parse_url($url, PHP_URL_HOST)
                || parse_url($url, PHP_URL_USER) !== null
                || parse_url($url, PHP_URL_PASS) !== null) {
                throw new \RuntimeException('Invalid Proxmox HTTPS origin.');
            }
            $caBundle = trim((string) config('services.proxmox.ca_bundle'));
            if ($caBundle !== '' && (! is_file($caBundle) || ! is_readable($caBundle))) {
                throw new \RuntimeException('Proxmox CA file is unavailable.');
            }
            $connection = $this->connectionTarget($url);
            $url = $connection['url'];
            $http = Http::withOptions([
                'verify' => $caBundle === '' ? true : $caBundle,
                'allow_redirects' => false,
                ...$connection['options'],
            ])
                ->withHeaders(['Authorization' => 'PVEAPIToken='.$this->tokenId().'='.$this->tokenSecret()])
                ->acceptJson()
                ->timeout(30)
                ->connectTimeout(10);

            $res = match ($method) {
                // GET/DELETE پارامتر را در کوئری می‌برند و بدنه ندارند
                'GET'    => $http->get($url, $payload),
                'DELETE' => $http->delete($url.($payload !== [] ? '?'.http_build_query($payload) : '')),
                // Proxmox بدنه را به‌صورتِ form می‌خواهد
                'POST'   => $http->asForm()->post($url, $payload),
                'PUT'    => $http->asForm()->put($url, $payload),
                default  => throw new \InvalidArgumentException($method),
            };
        } catch (\Throwable $e) {
            Log::warning('proxmox.transport', ['method' => $method, 'exception' => $e::class]);

            return ['ok' => false, 'status' => 0, 'body' => [], 'message' => 'ارتباط با زیرساخت برقرار نشد.'];
        }

        $body = (array) ($res->json() ?? []);

        if ($res->successful()) {
            return ['ok' => true, 'status' => $res->status(), 'body' => $body, 'message' => ''];
        }

        // Proxmox خطا را در `errors` (نگاشتِ فیلد→پیام) یا در متنِ خام می‌دهد
        $errors = $body['errors'] ?? null;
        $msg = is_array($errors) && $errors !== []
            ? implode(' · ', array_map(fn ($k, $v) => $k.': '.$v, array_keys($errors), array_values($errors)))
            : (string) ($body['message'] ?? ('خطای زیرساخت (HTTP '.$res->status().')'));

        return ['ok' => false, 'status' => $res->status(), 'body' => $body, 'message' => $msg];
    }

    /** Verify the configured certificate name while retaining an existing numeric node origin. */
    private function connectionTarget(string $url): array
    {
        $ip = trim((string) parse_url($url, PHP_URL_HOST), '[]');
        $name = trim((string) Setting::get('proxmox_tls_server_name', ''));
        if ($name === '' || filter_var($ip, FILTER_VALIDATE_IP) === false) {
            return ['url' => $url, 'options' => []];
        }
        if (filter_var($name, FILTER_VALIDATE_DOMAIN, FILTER_FLAG_HOSTNAME) === false
            || filter_var($name, FILTER_VALIDATE_IP) !== false
            || parse_url($url, PHP_URL_QUERY) !== null || parse_url($url, PHP_URL_FRAGMENT) !== null) {
            throw new \RuntimeException('Invalid Proxmox certificate hostname.');
        }
        $port = (int) (parse_url($url, PHP_URL_PORT) ?: 443);
        $address = str_contains($ip, ':') ? '['.$ip.']' : $ip;
        $target = 'https://'.$name.':'.$port.(string) parse_url($url, PHP_URL_PATH);

        return ['url' => $target, 'options' => ['proxy' => '',
            'curl' => [CURLOPT_RESOLVE => [$name.':'.$port.':'.$address]]]];
    }

    /** Read-only transport shared by the owner MCP gateway; retains TLS name/CA and redirect policy. */
    public function guestInventory(): array
    {
        $r = $this->req('GET', '/cluster/resources', ['type' => 'vm']);
        return ['ok' => $r['ok'], 'data' => $r['ok'] ? ($r['body']['data'] ?? null) : null];
    }

    public function testConnection(): array
    {
        $r = $this->req('GET', '/nodes/'.rawurlencode($this->node()).'/qemu');

        if (! $r['ok']) {
            return ['ok' => false, 'message' => $r['message']];
        }

        $n = count((array) ($r['body']['data'] ?? []));

        return [
            'ok' => true,
            'message' => 'اتصال برقرار است — '.fa_num($n).' ماشین روی این زیرساخت.',
            'meta' => ['vms' => $n],
        ];
    }

    // ───────────────────────── کاتالوگ ─────────────────────────

    /**
     * کاتالوگ: یک «Exit VPS» به ازای هر **کشورِ خروج**، با یک مکانِ `exit-<cc>`
     * و یک پلنِ هم‌مشخصات (۲هسته/۲گیگ/۳۰گیگ). فهرستِ کشورها از تنظیمِ
     * `proxmox_exit_countries` (CSV، پیش‌فرض `de,nl,fi`) می‌آید تا افزودن/برداشتنِ
     * کشور بی‌دیپلوی باشد. ایمیج یکی است (اوبونتو ۲۴٫۰۴ = همان قالب).
     *
     * چون میزبانِ خودمان است قیمت را از ارز نمی‌سازیم و `cost_eur_cents` بهایِ
     * تمام‌شدهٔ اسمی است (CloudPricing رویش حاشیه می‌گذارد). سفیدبرچسبی برقرار
     * است: مشتری فقط کشورِ خروج را می‌بیند، نه نامِ Proxmox/نود.
     */
    public function fetchCatalog(): array
    {
        $empty = ['locations' => [], 'plans' => [], 'images' => []];

        if (! $this->isConfigured()) {
            return ['ok' => false, 'message' => 'اتصالِ این زیرساخت تنظیم نشده.'] + $empty;
        }

        $node = $this->node();
        $locations = [];
        $plans = [];

        foreach ($this->exitCountries() as $cc) {
            $iso = strtoupper($cc);
            // نامِ کشور از نگاشتِ سه‌زبانهٔ خودمان (همان منبعِ نام/پرچمِ مکان‌ها)
            $name = CloudLocation::COUNTRIES[$iso]['en'] ?? $iso;

            $locations[] = [
                'code'              => 'exit-'.$cc,
                'country'           => $iso,
                'city'              => $name.' (exit)',
                'provider_location' => $node,
                'latitude'          => null,
                'longitude'         => null,
            ];

            $plans[] = [
                'provider_ref'      => 'exit-vps-'.$cc,
                'provider_location' => $node,
                'location_code'     => 'exit-'.$cc,
                'vcpu'              => 2,
                'ram_mb'            => 2048,
                'disk_gb'           => 30,
                'disk_type'         => 'ssd',
                'traffic_gb'        => 1000,
                'cpu_kind'          => 'shared',
                'arch'              => 'x86',
                'cost_eur_cents'    => 400,
                'in_stock'          => true,
                'name'              => 'Exit VPS 2GB',
            ];
        }

        /*
        | ═══ خطِ VPSِ ایران — روی سختِ‌افزارِ خودمان ═══
        |
        | 🔴 چرا لازم شد (۱۱ شهریور ۱۴۰۵): مشتری SN-978603 سرورِ ایرانِ
        | ۱هسته/۱گیگ خرید و پولش را داد، ولی هیچ پلنِ ایرانی برای این زیرساخت
        | وجود نداشت. و پلن **از هیچ صفحه‌ای دستی ساخته نمی‌شود** — تنها منبعِ
        | ردیف‌های `cloud_plans` همین متد است. پس تحویل ناممکن بود، نه سخت.
        |
        | ⚠️ مکان عمداً همان `ir-tehran`ِ آروان است (همان `CloudNaming` می‌سازدش):
        | یک اسلاگِ مشترک یعنی اگر روزی هر دو زیرساخت یک اندازه داشته باشند،
        | مشتری یک کارت می‌بیند و تحویل از ارزان‌ترینِ **در دسترس** انجام
        | می‌شود — همان سفیدبرچسبی که کلِ این لایه رویش بنا شده. امروز که
        | آروان قرنطینه است، تهران خودکار روی سختِ‌افزارِ خودمان می‌افتد.
        |
        | ⚠️ اندازه‌ها از تنظیمات می‌آیند نه سخت‌کد، دقیقاً به همان دلیلِ
        | `proxmox_exit_countries`: اضافه‌کردنِ اندازهٔ بعدی نباید دیپلوی بخواهد.
        */
        $irCity = $this->irCity();

        if ($irCity !== '') {
            $locCode = CloudNaming::locationCode('IR', $irCity, 'ir');

            $locations[] = [
                'code'              => $locCode,
                'country'           => 'IR',
                'city'              => $irCity,
                'provider_location' => $node,
                'latitude'          => null,
                'longitude'         => null,
            ];

            foreach ($this->irPlans() as $spec) {
                [$vcpu, $ramGb, $diskGb] = $spec;

                $plans[] = [
                    'provider_ref'      => 'ir-vps-'.$vcpu.'-'.$ramGb.'-'.$diskGb,
                    'provider_location' => $node,
                    'location_code'     => $locCode,
                    'vcpu'              => $vcpu,
                    'ram_mb'            => $ramGb * 1024,
                    'disk_gb'           => $diskGb,
                    'disk_type'         => 'ssd',
                    'traffic_gb'        => 1000,
                    'cpu_kind'          => 'shared',
                    'arch'              => 'x86',
                    'cost_eur_cents'    => self::irCostCents($vcpu, $ramGb, $diskGb),
                    'in_stock'          => true,
                    'name'              => 'Iran VPS '.$ramGb.'GB',
                ];
            }
        }

        return [
            'ok' => true, 'message' => '',
            'locations' => $locations,
            'images' => [[
                // شناسهٔ ایمیج = VMIDِ قالب؛ createServer/rebuild از همین کلون می‌کند
                'provider_ref' => (string) $this->templateVmid(),
                'key'          => 'ubuntu-24.04',
                'kind'         => 'os',
                'family'       => 'ubuntu',
                'version'      => '24.04',
                'label'        => 'Ubuntu 24.04',
                'arch'         => 'x86',
                'min_disk_gb'  => 10,
            ]],
            'plans' => $plans,
        ];
    }

    /**
     * کشورهای خروجِ فعال از تنظیمات (CSV، پیش‌فرض `de,nl,fi`). کوچک‌شده،
     * تروخالی‌زدایی‌شده و بی‌تکرار؛ اگر خالی بود به پیش‌فرض برمی‌گردد.
     *
     * @return array<int,string>
     */
    private function exitCountries(): array
    {
        $raw = (string) (Setting::get('proxmox_exit_countries') ?: 'de,nl,fi');

        $list = array_values(array_unique(array_filter(
            array_map(fn ($c) => strtolower(trim($c)), explode(',', $raw)),
            fn ($c) => $c !== '',
        )));

        return $list === [] ? ['de', 'nl', 'fi'] : $list;
    }

    /**
     * شهرِ خطِ ایران (تنظیمِ `proxmox_ir_city`، پیش‌فرض `tehran`).
     *
     * رشتهٔ خالی یعنی «این خط را نساز» — راهِ خاموش‌کردنش بی‌دیپلوی.
     */
    private function irCity(): string
    {
        $raw = Setting::get('proxmox_ir_city');

        return strtolower(trim((string) ($raw ?? 'tehran')));
    }

    /**
     * اندازه‌های خطِ ایران از تنظیمِ `proxmox_ir_plans` — CSV با شکلِ
     * `vcpu-ramGB-diskGB` (مثلاً `1-1-25,2-2-40,4-8-80`).
     *
     * ⚠️ ردیفِ بدشکل **بی‌صدا رد** می‌شود، نه اینکه کلِ کاتالوگ را بشکند:
     * یک تایپو در تنظیمات نباید همگام‌سازیِ زیرساخت را از کار بیندازد. ولی
     * اگر هیچ ردیفِ سالمی نماند، به پیش‌فرض برمی‌گردیم تا خط بی‌صدا غیب نشود.
     *
     * @return array<int, array{0:int,1:int,2:int}>
     */
    private function irPlans(): array
    {
        $raw = (string) (Setting::get('proxmox_ir_plans') ?: self::IR_PLANS_DEFAULT);
        $out = [];

        foreach (explode(',', $raw) as $row) {
            $parts = array_map('trim', explode('-', trim($row)));

            if (count($parts) !== 3) {
                continue;
            }

            [$vcpu, $ram, $disk] = array_map('intval', $parts);

            // کرانِ عقل: صفر یا منفی پلنِ بی‌معنا می‌سازد، و عددِ نجومی
            // ردیفی که هیچ‌وقت تحویل نمی‌شود.
            if ($vcpu < 1 || $vcpu > 64 || $ram < 1 || $ram > 512 || $disk < 5 || $disk > 4000) {
                continue;
            }

            $out[$vcpu.'-'.$ram.'-'.$disk] = [$vcpu, $ram, $disk];
        }

        return array_values($out) ?: self::parseDefaultIrPlans();
    }

    /** پیش‌فرضِ خطِ ایران — تنها جایی که این اعداد نوشته شده‌اند. */
    private const IR_PLANS_DEFAULT = '1-1-25,2-2-40,4-8-80';

    /** @return array<int, array{0:int,1:int,2:int}> */
    private static function parseDefaultIrPlans(): array
    {
        $out = [];

        foreach (explode(',', self::IR_PLANS_DEFAULT) as $row) {
            [$vcpu, $ram, $disk] = array_map('intval', explode('-', $row));
            $out[] = [$vcpu, $ram, $disk];
        }

        return $out;
    }

    /**
     * بهایِ تمام‌شدهٔ **اسمی** به سنتِ یورو — میزبانِ خودمان است، پس این عدد
     * فاکتورِ کسی نیست؛ فقط پایه‌ای است که `CloudPricing` حاشیه رویش می‌گذارد.
     *
     * ⚠️ ضریب‌ها طوری چیده شده‌اند که «۲هسته/۲گیگ/۳۰گیگ» همان ۴۰۰ سنتِ
     * Exit VPS در بیاید — وگرنه دو محصولِ هم‌اندازه روی یک سختِ‌افزار دو
     * بهایِ متفاوت می‌گرفتند و گزارشِ سود بی‌معنا می‌شد.
     */
    private static function irCostCents(int $vcpu, int $ramGb, int $diskGb): int
    {
        return 110 + ($vcpu * 60) + ($ramGb * 40) + ($diskGb * 3);
    }

    // ───────────────────────── ساخت ─────────────────────────

    /**
     * ساختِ سرور. idempotent روی `name`.
     *
     * جریان: (الف) اگر VMی با همین نام هست همان را برگردان؛ (ب) شناسه و IPِ آزاد
     * بگیر؛ (ج) قالب را clone کن؛ (د) cloud-init + شبکه + دیسک را تنظیم کن؛
     * (ه) روشن کن؛ (و) نتیجه را با رمزِ ساخته‌شده برگردان.
     */
    public function createServer(array $spec): array
    {
        $lock = Cache::lock('proxmox-create-'.$this->node(), 300);
        if (! $lock->get()) {
            return ['ok' => false, 'transient' => true, 'message' => 'تخصیص دیگری در حال انجام است؛ تلاش خودکار ادامه دارد.',
                'ref' => null, 'ipv4' => null, 'ipv6' => null, 'root_password' => null, 'status' => 'error'];
        }
        try { return $this->createServerLocked($spec); }
        finally { $lock->release(); }
    }

    private function createServerLocked(array $spec): array
    {
        $fail = ['ref' => null, 'ipv4' => null, 'ipv6' => null, 'root_password' => null, 'status' => 'error'];
        $name = (string) ($spec['name'] ?? '');

        if ($name === '') {
            return ['ok' => false, 'message' => 'نامِ سرور خالی است.'] + $fail;
        }

        try {
            $node = $this->node();
            $community = ($spec['managed_application'] ?? null) === 'community';
            $managedSize = ($spec['managed_application'] ?? null) === 'n8n';
            if ($community) {
                $sid = (int) ($spec['labels']['snet-service'] ?? 0);
                $allocation = CloudInstance::where('provider', 'proxmox')->where('service_id', $sid)
                    ->where('image_key', 'community')->with('service')->first();
                if (! $allocation || ! $allocation->service || ! ManagedCommunityCatalog::handles($allocation->service)
                    || $allocation->service->status !== 'awaiting_provision' || $allocation->service->provision_status !== 'running'
                    || $name !== 'sn-svc-'.$sid || ! is_string($spec['community_vm_password'] ?? null)
                    || ! $allocation->hasPassword() || ! hash_equals((string) $allocation->password(), $spec['community_vm_password'])) {
                    return ['ok' => false, 'transient' => true, 'message' => 'سفارش پرداخت‌شده برای کلون تأیید نشد.'] + $fail;
                }
            }

            // ── (الف) idempotency ──
            $list = $this->req('GET', '/nodes/'.rawurlencode($node).'/qemu');

            if (! $list['ok']) {
                return ['ok' => false, 'message' => 'فهرستِ ماشین‌ها خوانده نشد.', 'raw' => ['detail' => $list['message']]] + $fail;
            }

            $vms = array_values(array_filter((array) ($list['body']['data'] ?? []), 'is_array'));

            foreach ($vms as $vm) {
                if ((string) ($vm['name'] ?? '') === $name) {
                    $vmid = (string) ($vm['vmid'] ?? '');

                    if ($community) {
                        $existing = $this->req('GET', '/nodes/'.rawurlencode($node).'/qemu/'.$vmid.'/config');
                        $cfg = $existing['body']['data'] ?? [];
                        $expected = (array) data_get($allocation->meta, 'community_reservation');
                        if (! $existing['ok'] || ! $this->communityReservation($cfg, $spec, $ip)
                            || (string) ($expected['vmid'] ?? '') !== $vmid || ($expected['ip'] ?? '') !== $ip) {
                            return ['ok' => false, 'transient' => true, 'message' => 'هویت کلون در انتظار تطبیق است.'] + $fail;
                        }
                        return ['ok' => true, 'message' => '', 'ref' => $vmid, 'ipv4' => $ip, 'ipv6' => null,
                            'root_password' => $spec['community_vm_password'] ?? null, 'status' => 'building'];
                    }
                    return [
                        'ok' => true, 'message' => 'سرور از قبل ساخته شده بود.',
                        'ref'  => $vmid,
                        'ipv4' => $this->vmIp($node, $vmid),
                        'ipv6' => null,
                        // رمز فقط لحظهٔ ساخت در دست است؛ این‌جا نداریم
                        'root_password' => null,
                        'status' => $this->mapStatus((string) ($vm['status'] ?? '')),
                        'raw' => ['vmid' => $vmid, 'node' => $node],
                    ];
                }
            }

            // ── (ب) شناسه + IPِ آزاد ──
            $idr = $this->req('GET', '/cluster/nextid');
            $vmid = (string) ($idr['body']['data'] ?? '');

            if (! $idr['ok'] || $vmid === '') {
                return ['ok' => false, 'message' => 'شناسهٔ آزاد برای ماشین گرفته نشد.'] + $fail;
            }

            // Outstanding clone requests retain their VMID even when a provider response is lost.
            $reservations = CloudInstance::where('provider', 'proxmox')
                ->whereNotIn('status', ['terminated', 'deleted'])->whereNotNull('meta->community_reservation')
                ->get(['service_id', 'meta']);
            $reservation = $community ? data_get($reservations->firstWhere('service_id', $spec['labels']['snet-service']), 'meta.community_reservation') : null;
            if ($reservation) {
                $vmid = (string) $reservation['vmid'];
            } else {
                $reservedIds = $reservations->map(fn ($row) => (int) data_get($row->meta, 'community_reservation.vmid'))->all();
                if (in_array((int) $vmid, $reservedIds, true)) {
                    $inventory = $this->req('GET', '/cluster/resources', ['type' => 'vm']);
                    if (! $inventory['ok'] || ! is_array($inventory['body']['data'] ?? null)) {
                        return ['ok' => false, 'transient' => true, 'message' => 'فهرست شناسه‌های آزاد در دسترس نیست.'] + $fail;
                    }
                    $taken = array_flip(array_merge($reservedIds, array_column($inventory['body']['data'], 'vmid')));
                    while (isset($taken[(int) $vmid])) { $vmid = (string) ((int) $vmid + 1); }
                }
            }

            $used = $this->usedIps($node, $vms);
            if ($used === null) {
                return ['ok' => false, 'transient' => true, 'message' => 'فهرست آدرس‌های موجود برای تخصیص امن تأیید نشد.'] + $fail;
            }
            foreach ($reservations as $row) {
                $used[(string) data_get($row->meta, 'community_reservation.ip')] = true;
            }
            $ip = $reservation ? (string) $reservation['ip'] : $this->allocateIp($used);

            if ($ip === null) {
                return ['ok' => false, 'message' => 'آدرسِ IP آزاد در محدوده پیدا نشد.'] + $fail;
            }

            if ($community || $managedSize) {
                if ($this->availableManagedRamMb() < max(1, (int) ($spec['ram_mb'] ?? 0))) {
                    return ['ok' => false, 'transient' => true, 'message' => 'ظرفیت حافظه برای ساخت این سرویس کافی نیست.'] + $fail;
                }
            }

            // ── (ج) کلونِ قالب ──
            // ایمیج = VMIDِ قالب (از کاتالوگ)؛ اگر نامعتبر بود، قالبِ پیش‌فرضِ تنظیمات.
            $imageRef = (string) ($spec['image_ref'] ?? '');
            $tpl = ctype_digit($imageRef) ? $imageRef : (string) $this->templateVmid();

            if ($community) {
                $network = ManagedCommunityDelivery::mediaFor($ip);
                if (! $network || ! ctype_digit($imageRef) || (int) $imageRef < 100
                    || in_array((int) $imageRef, [9001, 9002, $this->templateVmid()], true)
                    || (int) $imageRef !== (int) config('community.template_vmid')) {
                    return ['ok' => false, 'transient' => true, 'message' => 'تنظیمات قالب یا شبکه گفت‌وگو در دسترس نیست.'] + $fail;
                }
                $template = $this->req('GET', '/nodes/'.rawurlencode($node).'/qemu/'.$imageRef.'/config');
                $conf = $template['body']['data'] ?? [];
                $version = (string) config('community.release_version');
                if (! $template['ok'] || (int) ($conf['template'] ?? 0) !== 1 || $version === ''
                    || ! in_array('servernet-community-template='.$version, preg_split('/\s+/', trim((string) ($conf['description'] ?? ''))), true)
                    || empty($conf['hookscript']) || $conf['hookscript'] !== config('community.media_hook')) {
                    return ['ok' => false, 'transient' => true, 'message' => 'هویت قالب گفت‌وگو تأیید نشد.'] + $fail;
                }
            }
            if ($community && ! $reservation) {
                $saved = \Illuminate\Support\Facades\DB::transaction(function () use ($spec, $vmid, $ip) {
                    $id = (int) $spec['labels']['snet-service'];
                    $service = \App\Models\Service::whereKey($id)->lockForUpdate()->first();
                    $row = CloudInstance::where('service_id', $id)->lockForUpdate()->first();
                    if (! $service || $service->status !== 'awaiting_provision' || $service->provision_status !== 'running'
                        || ! $row || $row->provider !== 'proxmox' || $row->provider_ref || $row->image_key !== 'community') { return false; }
                    $row->update(['meta' => [...(array) $row->meta, 'community_reservation' => ['vmid' => $vmid, 'ip' => $ip]]]);
                    return true;
                });
                if (! $saved) { return ['ok' => false, 'transient' => true, 'message' => 'رزرو ماشین تأیید نشد.'] + $fail; }
            }
            $password = $this->randomPassword();

            /*
            | 🔴 `pool` اجباری است، نه سلیقه‌ای (رخدادِ سرویس #74).
            |
            | ACLِ توکنِ کنترلر روی Proxmox عمداً کم‌دسترسی است: VM.Allocate
            | فقط روی `/pool/customers` — نه روی `/vms`. کلونِ بدونِ pool یعنی
            | بررسیِ allocate روی `/vms/{newid}` انجام می‌شود و رد می‌شود؛ و
            | تازه اگر هم می‌گذشت، ماشینِ بیرون‌ازpool برای همهٔ فراخوان‌های
            | بعدیِ همین توکن (config/start/حذف) نامرئی می‌ماند.
            */
            $clone = $this->req('POST', '/nodes/'.rawurlencode($node).'/qemu/'.rawurlencode($tpl).'/clone', [
                ...($community ? ['description' => $this->describe($spec).' application=community community-ip='.$ip
                    .' media-ip='.$network['media_public_ip'].' media-port='.$network['media_port']] : []),
                'newid'   => (int) $vmid,
                'name'    => $name,
                'full'    => 1,
                'storage' => $this->storage(),
                'pool'    => $this->pool(),
            ]);

            if ($community && $clone['ok']) {
                // Capture identity immediately. The next cycle finishes the same clone after its disk copy.
                return ['ok' => true, 'message' => '', 'ref' => $vmid, 'ipv4' => $ip, 'ipv6' => null,
                    'root_password' => $spec['community_vm_password'] ?? null, 'status' => 'building'];
            }
            if ($community && (! $clone['ok']) && ($clone['status'] === 0 || $clone['status'] >= 500)) {
                return ['ok' => false, 'transient' => true, 'message' => 'نتیجهٔ درخواست ساخت در انتظار تطبیق است.'] + $fail;
            }
            if (! $clone['ok']) {
                return ['ok' => false, 'message' => 'ساختِ ماشین از قالب انجام نشد.', 'raw' => ['detail' => $clone['message']]] + $fail;
            }

            // کلون async است و ماشین را «قفل» می‌کند؛ تا پایانش صبر کن وگرنه
            // تنظیمِ بعدی «VM is locked» می‌گیرد.
            $this->waitForTask($node, (string) ($clone['body']['data'] ?? ''));

            // ── (د) cloud-init + شبکه ──
            $config = [
                'ciuser'      => 'root',
                'cipassword'  => $password,
                'ipconfig0'   => 'ip='.$ip.'/24,gw='.$this->gateway(),
                'net0'        => 'virtio,bridge='.$this->bridge(),
                'description' => $this->describe($spec),
            ];

            if ($managedSize) {
                $config['cores'] = max(1, min(64, (int) ($spec['vcpu'] ?? 1)));
                $config['memory'] = max(2048, min(524288, (int) ($spec['ram_mb'] ?? 2048)));
                $config['balloon'] = 0;
            }

            if (filled($spec['ssh_keys'] ?? null)) {
                // Proxmox کلیدها را **url-encode‌شده** می‌خواهد (خط‌به‌خط)
                $config['sshkeys'] = rawurlencode(implode("\n", (array) $spec['ssh_keys']));
            }

            $configured = $this->req('PUT', '/nodes/'.rawurlencode($node).'/qemu/'.rawurlencode($vmid).'/config', $config);
            if ($managedSize && ! $configured['ok']) {
                return ['ok' => false, 'ref' => $vmid, 'ipv4' => $ip, 'ipv6' => null,
                    'root_password' => $password, 'status' => 'error', 'message' => 'تنظیم منابع ماشین تأیید نشد.'];
            }

            // اندازهٔ دیسک — best-effort؛ شکستش تحویل را نمی‌شکند (سرور با دیسکِ
            // پیش‌فرضِ قالب هم بالا می‌آید).
            $this->resizeDisk($node, $vmid, (int) ($spec['disk_gb'] ?? 0));

            // ── (ه) روشن‌کردن ──
            $this->req('POST', '/nodes/'.rawurlencode($node).'/qemu/'.rawurlencode($vmid).'/status/start');

            // ── (و) بازگشت ──
            return [
                'ok' => true, 'message' => '',
                'ref'           => $vmid,
                'ipv4'          => $ip,
                'ipv6'          => null,
                'root_password' => $password,
                'status'        => 'building',
                'raw'           => ['vmid' => $vmid, 'node' => $node],
            ];
        } catch (\Throwable $e) {
            Log::warning('proxmox.create', ['name' => $name, 'err' => $e->getMessage()]);

            return ['ok' => false, 'message' => 'ساختِ سرور با خطای غیرمنتظره روبه‌رو شد.'] + $fail;
        }
    }

    /** Leave two GiB on the node for host processes. An unreadable capacity cannot back a sale. */
    public function availableManagedRamMb(): int
    {
        $status = $this->req('GET', '/nodes/'.rawurlencode($this->node()).'/status');
        $free = $status['body']['data']['memory']['free'] ?? null;
        if (! $status['ok'] || ! is_numeric($free)) { return 0; }
        return max(0, intdiv((int) $free, 1048576) - 2048);
    }

    /** The clone operation reserves its IP in the provider config before copying the disk. */
    private function communityReservation(array $conf, array $spec, ?string &$ip): bool
    {
        $tags = preg_split('/\s+/', trim((string) ($conf['description'] ?? '')));
        $sid = (string) ($spec['labels']['snet-service'] ?? '');
        if (! ctype_digit($sid) || ($conf['name'] ?? '') !== 'sn-svc-'.$sid || ! empty($conf['template'])
            || array_diff(['managed-by=servernet', 'service='.$sid, 'application=community'], $tags)
            || ! preg_match('/(?:^|\s)community-ip=(\S+)/', (string) ($conf['description'] ?? ''), $match)) { return false; }
        $ip = $match[1];
        return (bool) ManagedCommunityDelivery::mediaFor($ip);
    }

    /** Resume hardware, network and boot only for the already allocated, tagged customer VM. */
    public function prepareCommunity(CloudInstance $instance, array $media): bool
    {
        $reserved = (array) data_get($instance->meta, 'community_reservation');
        if ($instance->provider !== 'proxmox' || ! ctype_digit((string) $instance->provider_ref)
            || (string) ($reserved['vmid'] ?? '') !== (string) $instance->provider_ref
            || ($reserved['ip'] ?? '') !== $instance->ipv4) { return false; }
        $path = '/nodes/'.rawurlencode($this->node()).'/qemu/'.$instance->provider_ref;
        $r = $this->req('GET', $path.'/config');
        $conf = $r['body']['data'] ?? [];
        $spec = ['labels' => ['snet-service' => $instance->service_id]];
        if (! $r['ok'] || ! empty($conf['lock']) || ! $this->communityReservation($conf, $spec, $ip)
            || $ip !== $instance->ipv4 || empty($conf['hookscript']) || $conf['hookscript'] !== config('community.media_hook')) { return false; }
        $tags = preg_split('/\s+/', trim($conf['description']));
        if (array_diff(['media-ip='.$media['media_public_ip'], 'media-port='.$media['media_port']], $tags)) { return false; }

        $wanted = ['cores' => (int) data_get($instance->specs, 'vcpu'), 'memory' => (int) data_get($instance->specs, 'ram_mb'),
            'balloon' => 0, 'ciuser' => 'root', 'ipconfig0' => 'ip='.$ip.'/24,gw='.$this->gateway()];
        $status = $this->req('GET', $path.'/status/current');
        $power = $status['body']['data']['status'] ?? '';
        if (! $status['ok'] || ! in_array($power, ['running', 'stopped'], true)) { return false; }
        $configured = in_array('community-configured=1', $tags, true);
        foreach ($wanted as $key => $value) {
            if ((string) ($conf[$key] ?? '') !== (string) $value) { $configured = false; }
        }
        if (! $configured) {
            if ($power !== 'stopped' || ! $instance->hasPassword()) { return false; }
            $this->req('PUT', $path.'/config', $wanted + ['cipassword' => $instance->password(),
                'description' => implode(' ', array_unique([...$tags, 'community-configured=1'])),
                'net0' => 'virtio,bridge='.$this->bridge()]);
            return false; // Read back exact hardware and IP before starting.
        }
        $disks = array_intersect_key($conf, array_flip(['scsi0', 'virtio0', 'sata0']));
        $disk = array_key_first($disks);
        if (! $disk || ! preg_match('/(?:^|,)size=([0-9.]+)([MGT])(?:,|$)/', $disks[$disk], $m)) { return false; }
        $size = (float) $m[1] * ['M' => 1 / 1024, 'G' => 1, 'T' => 1024][$m[2]];
        $ordered = (int) data_get($instance->specs, 'disk_gb');
        if ($size < $ordered) {
            if ($power === 'stopped') { $this->req('PUT', $path.'/resize', ['disk' => $disk, 'size' => $ordered.'G']); }
            return false;
        }
        if ($power === 'stopped') {
            $this->req('POST', $path.'/status/start');
            return false;
        }
        return true;
    }

    private function describe(array $spec): string
    {
        $labels = (array) ($spec['labels'] ?? []);
        $parts = ['managed-by=servernet'];

        if (filled($labels['snet-service'] ?? null)) {
            $parts[] = 'service='.$labels['snet-service'];
        }

        // ⚠️ فعلاً فقط **ذخیره** می‌شود؛ مسیریابیِ کشوری افزایشِ بعدی است.
        if (filled($labels['exit_country'] ?? null)) {
            $parts[] = 'exit_country='.$labels['exit_country'];
        }

        return implode(' ', $parts);
    }

    /**
     * IPهای اشغال‌شده از روی `ipconfig0`ِ همهٔ VMها — تا آدرسِ تکراری ندهیم.
     *
     * @param  array<int,array<string,mixed>>  $vms  خروجیِ فهرستِ qemu
     * @return array<string,bool>
     */
    private function usedIps(string $node, array $vms): ?array
    {
        $containers = $this->req('GET', '/nodes/'.rawurlencode($node).'/lxc');
        if (! $containers['ok'] || ! is_array($containers['body']['data'] ?? null)) { return null; }
        $used = [];
        $guests = array_merge(array_map(fn ($vm) => ['kind' => self::KIND_QEMU] + $vm, $vms),
            array_map(fn ($vm) => ['kind' => self::KIND_LXC] + $vm, $containers['body']['data']));
        foreach ($guests as $vm) {
            $ref = (string) ($vm['vmid'] ?? '');
            if ($ref === '') { return null; }
            $r = $this->req('GET', '/nodes/'.rawurlencode($node).'/'.$vm['kind'].'/'.rawurlencode($ref).'/config');
            if (! $r['ok'] || ! is_array($r['body']['data'] ?? null)) { return null; }
            // Include the reserved address while a community clone still has its template network settings.
            if (preg_match('/(?:^|\s)community-ip=([0-9.]+)(?:\s|$)/', (string) ($r['body']['data']['description'] ?? ''), $reserved)) {
                $used[$reserved[1]] = true;
            }
            foreach ($r['body']['data'] as $key => $value) {
                if (preg_match('/^(?:ipconfig|net)\d+$/D', (string) $key)
                    && preg_match_all('/(?:^|,)ip=([0-9]{1,3}(?:\.[0-9]{1,3}){3})(?:\/|,|$)/', (string) $value, $matches)) {
                    foreach ($matches[1] as $ip) { $used[$ip] = true; }
                }
            }
        }
        foreach (CloudInstance::where('provider', 'proxmox')->whereNotIn('status', ['deleted', 'terminated'])
            ->whereNotNull('ipv4')->pluck('ipv4') as $ip) { $used[$ip] = true; }
        return $used;
    }

    /** IPِ یک VM از `ipconfig0`ِ کانفیگش (فرمت: `ip=10.10.10.60/24,gw=…`) */
    private function vmIp(string $node, string $vmid, string $kind = self::KIND_QEMU): ?string
    {
        if ($vmid === '') {
            return null;
        }

        $r = $this->req('GET', '/nodes/'.rawurlencode($node).'/'.$kind.'/'.rawurlencode($vmid).'/config');

        if (! $r['ok']) {
            return null;
        }

        /*
         * ⚠️ QEMU آدرس را در `ipconfig0` (cloud-init) می‌گذارد و LXC در `net0`.
         * هر دو با `ip=<addr>` نوشته می‌شوند، پس فقط کلید فرق می‌کند نه الگو.
         * هر دو را می‌خوانیم چون یک ماشینِ QEMUِ بی‌cloud-init هم ممکن است
         * چیزی جز ipconfig0 داشته باشد و برعکس.
         */
        foreach (['ipconfig0', 'net0'] as $key) {
            $val = (string) data_get($r['body'], 'data.'.$key, '');

            if ($val !== '' && preg_match('/ip=([0-9]{1,3}(?:\.[0-9]{1,3}){3})/', $val, $m) === 1) {
                return $m[1];
            }
        }

        return null;
    }

    /**
     * اولین IPِ آزاد از `ip_start` به بالا، در همان /24.
     *
     * @param  array<string,bool>  $used
     */
    private function allocateIp(array $used): ?string
    {
        $startLong = ip2long($this->ipStart());

        if ($startLong === false) {
            return null;
        }

        $network = $startLong & 0xFFFFFF00;             // همان /24ِ آدرسِ شروع

        for ($host = ($startLong & 0xFF); $host <= 254; $host++) {
            $ip = long2ip($network | $host);

            if (! isset($used[$ip])) {
                return $ip;
            }
        }

        return null;
    }

    /** اندازهٔ دیسک را مطلق تنظیم کن؛ نامِ دیسکِ بوت بین قالب‌ها فرق دارد */
    private function resizeDisk(string $node, string $vmid, int $diskGb): void
    {
        if ($diskGb < 1) {
            return;
        }

        foreach (['scsi0', 'virtio0', 'sata0'] as $disk) {
            $r = $this->req('PUT', '/nodes/'.rawurlencode($node).'/qemu/'.rawurlencode($vmid).'/resize', [
                'disk' => $disk,
                'size' => $diskGb.'G',
            ]);

            if ($r['ok']) {
                return;
            }
        }
    }

    /**
     * صبر تا پایانِ یک تسکِ async (clone/stop/…). سقفِ زمانی دارد تا اگر تسک
     * گیر کرد، درایور تا ابد بلاک نشود.
     */
    private function waitForTask(string $node, string $upid): void
    {
        if ($upid === '') {
            return;
        }

        for ($i = 0; $i < 30; $i++) {
            $r = $this->req('GET', '/nodes/'.rawurlencode($node).'/tasks/'.rawurlencode($upid).'/status');
            $status = strtolower((string) data_get($r['body'], 'data.status', ''));

            // 'running' یعنی هنوز کار می‌کند؛ هر چیزِ دیگر (stopped/خالی) یعنی تمام.
            if ($status !== 'running') {
                return;
            }

            usleep(400000);
        }
    }

    // ───────────────────────── وضعیت و فهرست ─────────────────────────

    public function serverStatus(string $ref): array
    {
        $none = ['ipv4' => null, 'ipv6' => null, 'traffic_used_gb' => null];
        ['node' => $node, 'kind' => $kind] = $this->locate($ref);

        $r = $this->req('GET', '/nodes/'.rawurlencode($node).'/'.$kind.'/'.rawurlencode($ref).'/status/current');

        if (! $r['ok']) {
            // ماشینِ ناموجود = «حذف‌شده» (برای تطبیقِ موجودی). Proxmox گاهی
            // ۵۰۰ با «does not exist» می‌دهد نه ۴۰۴.
            $lower = mb_strtolower($r['message']);
            $absent = $r['status'] === 404
                || str_contains($lower, 'does not exist')
                || str_contains($lower, 'no such');

            return $absent
                ? ['ok' => true, 'message' => '', 'status' => 'deleted'] + $none
                : ['ok' => false, 'message' => $r['message'], 'status' => 'unknown'] + $none;
        }

        $data = (array) ($r['body']['data'] ?? []);
        $qmp = (string) ($data['qmpstatus'] ?? $data['status'] ?? '');

        return [
            'ok' => true, 'message' => '',
            'status'          => $this->mapStatus($qmp),
            /*
            | 🔴 IP در `status/current` نیست، ولی «نبودنش در این پاسخ» با
            | «نداشتنش» یکی نیست — و این‌جا به‌عنوانِ دومی خوانده می‌شد.
            |
            | رخداد (۱۱ شهریور ۱۴۰۵، سرویس مشتری SN-978603): سرورِ ازقبل‌ساخته
            | با «اتصالِ سرورِ موجود» وصل شد و `CloudAttachController` همین
            | `null` را در نمونه ذخیره کرد. نتیجه دو خرابیِ هم‌زمان و بی‌صدا:
            |   • پرتالِ مشتری هیچ آدرسی نشان نمی‌داد
            |   • `PullController::portForwards` نمونه‌های بی‌IP را رد می‌کند،
            |     پس **هیچ پورتِ عمومی ساخته نمی‌شد** و سرور از بیرون در
            |     دسترس نبود — یعنی اتصالِ دستی همیشه سرویسی می‌ساخت که
            |     کار نمی‌کند، بی‌آنکه جایی خطایی ثبت شود.
            |
            | `vmIp()` از قبل وجود داشت و همین را از `ipconfig0` می‌خوانَد —
            | همان مقداری که `createServer()` خودش آن‌جا نوشته. فقط صدا زده
            | نمی‌شد. یک تماسِ اضافه به ازای هر بررسیِ وضعیت، در برابرِ سرویسی
            | که اصلاً کار نمی‌کند.
            */
            'ipv4'            => $this->vmIp($node, $ref),
            'ipv6'            => null,
            'traffic_used_gb' => null,
            'raw'             => ['status' => $data['status'] ?? null, 'qmpstatus' => $data['qmpstatus'] ?? null],
        ];
    }

    /**
     * منابعِ ماشینِ کلاستر (QEMU + LXC، همهٔ نودها)، یک‌بار در هر شیء.
     *
     * `null` یعنی تماس ممکن نشد (توکن اجازه ندارد یا نسخهٔ قدیمی) — صداکننده
     * باید به مسیرِ تک‌نودِ قدیمی برگردد، نه اینکه «هیچ ماشینی نیست» بگوید.
     *
     * @return array<int, array{ref:string,name:string,status:string,node:string,kind:string}>|null
     */
    private function clusterVms(): ?array
    {
        if ($this->clusterCache !== null) {
            return $this->clusterCache === false ? null : $this->clusterCache;
        }

        $r = $this->req('GET', '/cluster/resources', ['type' => 'vm']);

        if (! $r['ok']) {
            $this->clusterCache = false;

            return null;
        }

        $rows = (array) ($r['body']['data'] ?? []);
        $out = [];

        foreach ($rows as $row) {
            if (! is_array($row)) {
                continue;
            }

            $kind = strtolower((string) ($row['type'] ?? ''));

            if (! in_array($kind, [self::KIND_QEMU, self::KIND_LXC], true)) {
                continue;
            }

            // 🔴 قالب ماشین نیست. قالبِ ۹۰۰۲ اگر وارد سیستمِ اکسیت شود، هم ردیفِ
            // بی‌معنی می‌سازد و هم خطرِ اعمالِ روتینگ روی چیزی که اصلاً نمی‌دود.
            if ((int) ($row['template'] ?? 0) === 1) {
                continue;
            }

            $vmid = (string) ($row['vmid'] ?? '');

            if ($vmid === '') {
                continue;
            }

            $out[] = [
                'ref'    => $vmid,
                'name'   => (string) ($row['name'] ?? $vmid),
                'status' => $this->mapStatus((string) ($row['status'] ?? '')),
                'node'   => (string) ($row['node'] ?? $this->node()),
                'kind'   => $kind,
            ];
        }

        usort($out, fn ($a, $b) => (int) $a['ref'] <=> (int) $b['ref']);

        $this->clusterCache = $out;

        return $out;
    }

    /**
     * نود و نوعِ یک ماشین از روی vmid.
     *
     * 🔴 چرا لازم است: `power()`، `deleteServer()` و `serverStatus()` مسیرِ
     * `/qemu/` را ثابت می‌نوشتند. روی یک کانتینرِ LXC آن مسیر ۵۰۰ می‌دهد و روی
     * ماشینی که روی نودِ دیگری است ۴۰۴ — و ۴۰۴ در `deleteServer` به‌عنوانِ
     * «از قبل حذف شده» تفسیر می‌شود، یعنی یک حذفِ **دروغینِ موفق**.
     *
     * وقتی `/cluster/resources` در دسترس نباشد، همان رفتارِ امروز
     * (نودِ تنظیم‌شده + QEMU) برمی‌گردد.
     *
     * @return array{node:string,kind:string}
     */
    private function locate(string $ref): array
    {
        foreach ($this->clusterVms() ?? [] as $vm) {
            if ($vm['ref'] === $ref) {
                return ['node' => $vm['node'], 'kind' => $vm['kind']];
            }
        }

        return ['node' => $this->node(), 'kind' => self::KIND_QEMU];
    }

    /**
     * فهرستِ ماشین‌ها — **هم QEMU هم LXC، و هم همهٔ نودها**.
     *
     * 🔴 چرا این عوض شد: `/nodes/<node>/qemu` فقط ماشین‌های مجازیِ **یک** نود را
     * برمی‌گرداند. کانتینرهای LXC هرگز در آن نمی‌آیند — و نه با خطا، بلکه با یک
     * فهرستِ کوتاه‌ترِ بی‌صدا، که از «نود خالی است» قابلِ‌تشخیص نیست. همین باعث
     * شده بود اسکنِ صفحهٔ اکسیت کانتینرها را اصلاً نشان ندهد.
     *
     * `/cluster/resources?type=vm` هر دو نوع را از همهٔ نودها می‌دهد و ACL را هم
     * رعایت می‌کند. اگر توکن اجازهٔ خواندنش را نداشته باشد، به مسیرِ قدیمی
     * (تک‌نود، فقط QEMU) برمی‌گردیم تا هیچ‌چیز از آنچه امروز کار می‌کند نیفتد.
     *
     * ⚠️ قالب‌ها (`template=1`) عمداً بیرون گذاشته می‌شوند؛ قالبِ ۹۰۰۲ ماشین
     * نیست و واردکردنش به سیستمِ اکسیت بی‌معنی است.
     */
    public function listServers(): array
    {
        if (! $this->isConfigured()) {
            return ['ok' => false, 'message' => 'اتصالِ این زیرساخت تنظیم نشده.', 'servers' => []];
        }

        $cluster = $this->clusterVms();

        if ($cluster === null) {
            return $this->listServersLegacy();
        }

        $servers = [];

        foreach ($cluster as $vm) {
            $servers[] = [
                'ref'      => $vm['ref'],
                'name'     => $vm['name'],
                'status'   => $vm['status'],
                'kind'     => $vm['kind'],
                'node'     => $vm['node'],
                'ipv4'     => $this->vmIp($vm['node'], $vm['ref'], $vm['kind']),
                'ipv6'     => null,
                'plan'     => null,
                'location' => $vm['node'],
                'created'  => null,
            ];
        }

        return ['ok' => true, 'message' => '', 'servers' => $servers];
    }

    /** مسیرِ قدیمی: تک‌نود، فقط QEMU. فقط وقتی `/cluster/resources` در دسترس نیست. */
    private function listServersLegacy(): array
    {
        $node = $this->node();
        $r = $this->req('GET', '/nodes/'.rawurlencode($node).'/qemu');

        if (! $r['ok']) {
            return ['ok' => false, 'message' => $r['message'], 'servers' => []];
        }

        $servers = [];

        foreach ((array) ($r['body']['data'] ?? []) as $vm) {
            if (! is_array($vm)) {
                continue;
            }

            $vmid = (string) ($vm['vmid'] ?? '');

            if ($vmid === '') {
                continue;
            }

            /*
            | 🔴 قالب (template) ماشین نیست، **قالبِ ساختِ ماشین** است.
            |
            | `/nodes/{node}/qemu` قالب‌ها را هم برمی‌گرداند، با `template: 1`.
            | تا امروز عیناً مثلِ سرور گزارش می‌شدند، و چون هیچ سرویسی به آنها
            | وصل نیست، در تطبیقِ موجودی «بی‌صاحب» می‌افتادند — یعنی همان
            | چیزهایی که عمداً ساخته‌ایم تا از رویشان کلون بگیریم، هر بار
            | به‌عنوانِ نشتیِ پول پیشنهاد می‌شدند که حذفشان کنیم.
            |
            | ⚠️ خطرش فقط سروصدا نبود: کنشِ «حذف نزدِ زیرساخت» روی همان ردیف
            | فعال می‌شد. حذفِ یک قالب یعنی از فردا هیچ سرورِ تازه‌ای ساخته
            | نمی‌شود (کلون از چه بگیرد؟)، و علتش هیچ‌جا پیدا نیست.
            |
            | مقایسه با رشته: API بسته به نسخه `1` یا `"1"` می‌دهد.
            */
            if ((string) ($vm['template'] ?? '0') === '1') {
                continue;
            }

            $servers[] = [
                'ref'      => $vmid,
                'name'     => (string) ($vm['name'] ?? $vmid),
                'status'   => $this->mapStatus((string) ($vm['status'] ?? '')),
                'kind'     => self::KIND_QEMU,
                'node'     => $node,
                'ipv4'     => $this->vmIp($node, $vmid),
                'ipv6'     => null,
                'plan'     => null,
                'location' => $node,
                'created'  => null,
            ];
        }

        return ['ok' => true, 'message' => '', 'servers' => $servers];
    }

    /** وضعیتِ Proxmox → واژگانِ ما */
    private function mapStatus(string $s): string
    {
        return match (strtolower(trim($s))) {
            'running' => 'running',
            'stopped' => 'off',
            ''        => 'deleted',       // نبودِ وضعیت = ماشین رفته
            default   => 'unknown',
        };
    }

    // ───────────────────────── چرخهٔ عمر ─────────────────────────

    /** No QEMU fallback. Recheck the exact SFTP container before every operation. */
    public function billingContainer(array $pin, ?string $target = null): string
    {
        $ref = $pin['ref'] ?? '';
        if (! is_string($ref) || ! ctype_digit($ref) || ! $this->isConfigured()
            || ! is_string($pin['node'] ?? null) || ! preg_match('/^[a-zA-Z0-9_-]+$/D', $pin['node'])) {
            return 'unknown';
        }
        $path = '/nodes/'.$pin['node'].'/lxc/'.$ref;
        $r = $this->req('GET', $path.'/config');
        $config = $r['body']['data'] ?? [];
        $tags = explode(';', $config['tags'] ?? '');
        if (! $r['ok'] || ! is_string($config['net0'] ?? null) || ! is_string($config['rootfs'] ?? null)
            || isset($config['lock']) || ! empty($config['template'])
            || ($config['hostname'] ?? null) !== $pin['name']
            || ! in_array('sftp', $tags, true) || ! in_array(strtolower($pin['code']), $tags, true)
            || ! hash_equals($pin['identity'], hash('sha256', $config['net0'].'|'.$config['rootfs']))) {
            return 'unknown';
        }
        $state = $this->req('GET', $path.'/status/current');
        $status = $state['body']['data']['status'] ?? null;
        if (! $state['ok'] || ! in_array($status, ['running', 'stopped'], true)) { return 'unknown'; }
        if ($target === null || $status === $target) { return $status; }
        if (! in_array($target, ['running', 'stopped'], true)) { return 'unknown'; }
        $r = $this->req('POST', $path.'/status/'.($target === 'running' ? 'start' : 'shutdown'));
        return $r['ok'] ? 'pending' : 'unknown';
    }

    public function power(string $ref, string $action, bool $trackBilling = false): array
    {
        // «خاموش» را نرم (ACPI shutdown) می‌فرستیم نه هارد؛ مثلِ هتزنر، تا
        // دادهٔ دیسک خراب نشود.
        $path = match ($action) {
            'on'              => 'start',
            'off', 'shutdown' => 'shutdown',
            'reboot'          => 'reboot',
            'reset'           => 'reset',
            default           => null,
        };

        if ($path === null) {
            return ['ok' => false, 'message' => 'عملیاتِ ناشناخته.'];
        }

        ['node' => $node, 'kind' => $kind] = $this->locate($ref);

        $r = $this->req('POST', '/nodes/'.rawurlencode($node).'/'.$kind.'/'.rawurlencode($ref).'/status/'.$path);

        // A rejected request cannot have queued a task. Keep transport errors,
        // timeouts, unstructured server failures and possible task IDs ambiguous.
        $result = ['ok' => $r['ok'], 'message' => $r['ok'] ? '' : $r['message']];
        if (! $r['ok'] && ! isset($r['body']['data'])
            && (in_array($r['status'], [400, 401, 403, 404, 405, 409, 422, 429], true)
                || ($r['status'] === 500 && ! empty($r['body']['errors']) && is_array($r['body']['errors'])))) {
            $result['rejected'] = true;
        }

        $upid = $r['body']['data'] ?? null;
        if ($trackBilling && $r['ok'] && $kind === self::KIND_QEMU && is_string($upid)
            && self::billingTaskMatches($upid, $node, $ref, $action)) {
            // UPIDs contain a provider principal. Never return them to normal power callers.
            $result['billing_task'] = \Illuminate\Support\Facades\Crypt::encryptString($upid);
        }

        return $result;
    }

    private static function billingTaskMatches(string $upid, string $node, string $ref, string $action): bool
    {
        $parts = explode(':', $upid);
        $kind = ['on'=>'qmstart', 'off'=>'qmshutdown'][$action] ?? null;
        return $kind && count($parts) === 9 && $parts[0] === 'UPID' && $parts[1] === $node
            && preg_match('/\A[A-Za-z0-9_.-]+\z/', $node)
            && $parts[5] === $kind && $parts[6] === $ref && $parts[8] === '' && ctype_digit($ref);
    }

    /** Only the exact submitted task can release the pending guard. */
    public function billingTaskFailed(string $token, string $ref, string $action): bool
    {
        try {
            $upid = \Illuminate\Support\Facades\Crypt::decryptString($token);
        } catch (\Throwable) {
            return false;
        }
        $node = explode(':', $upid)[1] ?? '';
        if (! self::billingTaskMatches($upid, $node, $ref, $action)) {
            return false;
        }
        $r = $this->req('GET', '/nodes/'.rawurlencode($node).'/tasks/'.rawurlencode($upid).'/status');
        $task = $r['body']['data'] ?? [];
        $exit = $task['exitstatus'] ?? null;
        return $r['ok'] && ($task['upid'] ?? null) === $upid && ($task['status'] ?? '') === 'stopped'
            && is_string($exit) && trim($exit) !== '' && trim($exit) !== 'OK'
            && ! str_starts_with(trim($exit), 'WARNINGS');
    }

    public function deleteServer(string $ref): array
    {
        try {
            ['node' => $node, 'kind' => $kind] = $this->locate($ref);

            $path = '/nodes/'.rawurlencode($node).'/'.$kind.'/'.rawurlencode($ref);
            $state = $this->req('GET', $path.'/status/current');
            if ($state['ok'] && in_array($state['body']['data']['status'] ?? '', ['running', 'paused'], true)) {
                $stop = $this->req('POST', $path.'/status/stop');
                if (! $stop['ok']) { return ['ok' => false, 'message' => 'توقف سرور پیش از حذف تأیید نشد.']; }
                $task = $stop['body']['data'] ?? '';
                $this->waitForTask($node, is_string($task) ? $task : '');
                $after = $this->req('GET', $path.'/status/current');
                if (! $after['ok'] || ($after['body']['data']['status'] ?? '') !== 'stopped') {
                    return ['ok' => false, 'message' => 'سرور هنوز متوقف نشده؛ حذف در تلاش بعدی ادامه می‌یابد.'];
                }
            }

            // ⚠️ `destroy-unreferenced-disks` فقط پارامترِ QEMU است؛ فرستادنش به
            // مسیرِ LXC خطای «پارامترِ ناشناخته» می‌دهد و حذف اصلاً انجام نمی‌شود.
            $params = $kind === self::KIND_LXC
                ? ['purge' => 1]
                : ['purge' => 1, 'destroy-unreferenced-disks' => 1];

            $r = $this->req('DELETE', '/nodes/'.rawurlencode($node).'/'.$kind.'/'.rawurlencode($ref), $params);

            // ۴۰۴ (یا پیامِ «does not exist») یعنی از قبل نیست — برای خاتمه «موفق»
            $lower = mb_strtolower($r['message']);

            if (! $r['ok'] && ($r['status'] === 404 || str_contains($lower, 'does not exist') || str_contains($lower, 'no such'))) {
                return ['ok' => true, 'message' => 'سرور از قبل حذف شده بود.'];
            }

            return ['ok' => $r['ok'], 'message' => $r['ok'] ? '' : $r['message']];
        } catch (\Throwable $e) {
            Log::warning('proxmox.delete', ['ref' => $ref, 'err' => $e->getMessage()]);

            return ['ok' => false, 'message' => 'حذفِ سرور انجام نشد.'];
        }
    }

    public function resetPassword(string $ref): array
    {
        try {
            $password = $this->randomPassword();
            ['node' => $node, 'kind' => $kind] = $this->locate($ref);
            if ($kind !== self::KIND_QEMU) {
                return ['ok' => false, 'message' => 'تغییر رمز برای این نوع مهمان پشتیبانی نمی‌شود.', 'root_password' => null];
            }

            $base = '/nodes/'.rawurlencode($node).'/qemu/'.rawurlencode($ref);
            $config = $this->req('GET', $base.'/config');
            if (! $config['ok']) {
                return ['ok' => false, 'message' => 'نوع سیستم‌عامل سرور قابل تأیید نیست.', 'root_password' => null];
            }

            // Windows guests use the live guest-agent API, not Linux cloud-init.
            $ostype = strtolower((string) data_get($config['body'], 'data.ostype', ''));
            if (str_starts_with($ostype, 'win') || str_starts_with($ostype, 'w2k')) {
                // Ensure the generated credential meets standard Windows complexity.
                $password = 'Aa2@'.$this->randomPassword(20);
                $r = $this->req('POST', $base.'/agent/set-user-password', [
                    'username' => 'Administrator',
                    'password' => $password,
                    'crypted'  => 0,
                ]);

                return [
                    'ok' => $r['ok'],
                    'message' => $r['ok'] ? '' : 'تغییر رمز ویندوز انجام نشد؛ وضعیت Guest Agent باید بررسی شود.',
                    'root_password' => $r['ok'] ? $password : null,
                ];
            }

            // رمزِ جدیدِ cloud-init؛ در بوتِ بعدی اعمال می‌شود.
            $r = $this->req('PUT', $base.'/config', [
                'ciuser'     => 'root',
                'cipassword' => $password,
            ]);

            return [
                'ok' => $r['ok'],
                'message' => $r['ok'] ? '' : $r['message'],
                'root_password' => $r['ok'] ? $password : null,
            ];
        } catch (\Throwable $e) {
            Log::warning('proxmox.resetpw', ['ref' => $ref, 'err' => $e->getMessage()]);

            return ['ok' => false, 'message' => 'تغییرِ رمز انجام نشد.', 'root_password' => null];
        }
    }

    /**
     * نصبِ دوباره = خاموش‌کردن، حذف، و clone‌ِ تازه با **همان شناسه/IP** از
     * قالبِ خواسته‌شده. داده پاک می‌شود (لایهٔ بالاتر تأیید گرفته است).
     */
    public function rebuild(string $ref, string $imageRef, ?string $password = null): array
    {
        try {
            $node = $this->node();

            // مشخصاتِ فعلی را نگه دار تا سرورِ تازه همان IP/نام/برچسب را بگیرد
            $cfg = $this->req('GET', '/nodes/'.rawurlencode($node).'/qemu/'.rawurlencode($ref).'/config');

            if (! $cfg['ok']) {
                return ['ok' => false, 'message' => 'وضعیتِ سرور خوانده نشد.', 'root_password' => null];
            }

            $name = (string) data_get($cfg['body'], 'data.name', 'sn-'.$ref);
            $ipconfig0 = (string) data_get($cfg['body'], 'data.ipconfig0', '');
            $description = (string) data_get($cfg['body'], 'data.description', '');

            // خاموش کن و تا واقعاً خاموش‌شدن صبر کن (حذفِ ماشینِ روشن رد می‌شود)
            $stop = $this->req('POST', '/nodes/'.rawurlencode($node).'/qemu/'.rawurlencode($ref).'/status/stop');
            $this->waitForTask($node, (string) ($stop['body']['data'] ?? ''));

            $del = $this->req('DELETE', '/nodes/'.rawurlencode($node).'/qemu/'.rawurlencode($ref), ['purge' => 1]);

            if (! $del['ok'] && $del['status'] !== 404) {
                return ['ok' => false, 'message' => 'نصبِ دوباره انجام نشد.', 'root_password' => null];
            }

            $tpl = ctype_digit($imageRef) ? $imageRef : (string) $this->templateVmid();
            $password = $password ?: $this->randomPassword();

            $clone = $this->req('POST', '/nodes/'.rawurlencode($node).'/qemu/'.rawurlencode($tpl).'/clone', [
                'newid'   => (int) $ref,
                'name'    => $name,
                'full'    => 1,
                'storage' => $this->storage(),
            ]);

            if (! $clone['ok']) {
                return ['ok' => false, 'message' => 'نصبِ دوباره انجام نشد.', 'root_password' => null];
            }

            $this->waitForTask($node, (string) ($clone['body']['data'] ?? ''));

            $config = ['ciuser' => 'root', 'cipassword' => $password];

            if ($ipconfig0 !== '') {
                $config['ipconfig0'] = $ipconfig0;
            }
            if ($description !== '') {
                $config['description'] = $description;
            }

            $this->req('PUT', '/nodes/'.rawurlencode($node).'/qemu/'.rawurlencode($ref).'/config', $config);
            $this->req('POST', '/nodes/'.rawurlencode($node).'/qemu/'.rawurlencode($ref).'/status/start');

            return ['ok' => true, 'message' => '', 'root_password' => $password];
        } catch (\Throwable $e) {
            Log::warning('proxmox.rebuild', ['ref' => $ref, 'err' => $e->getMessage()]);

            return ['ok' => false, 'message' => 'نصبِ دوباره با خطای غیرمنتظره روبه‌رو شد.', 'root_password' => null];
        }
    }

    // ───────────────────────── استاب‌ها ─────────────────────────
    // این قابلیت‌ها را روی این زیرساخت (فعلاً) نداریم؛ مثلِ آیزا صریح ok:false
    // می‌دهند و در capabilities() هم false‌اند تا رابطِ کاربری دکمهٔ بی‌فایده نسازد.

    public function console(string $ref): array
    {
        return ['ok' => false, 'message' => 'کنسولِ تحتِ وب برای این سرور در دسترس نیست.', 'url' => null, 'password' => null];
    }

    public function metrics(string $ref, string $window = '24h'): array
    {
        return ['ok' => false, 'message' => 'نمودارِ مصرف برای این سرور در دسترس نیست.', 'series' => []];
    }

    public function resize(string $ref, string $planRef, bool $upgradeDisk = true): array
    {
        return ['ok' => false, 'message' => 'تغییرِ پلن برای این سرور خودکار نیست؛ با پشتیبانی تماس بگیرید.'];
    }

    public function addExtraIps(string $ref, int $count): array
    {
        return ['ok' => false, 'message' => 'IP اضافه برای این سرور در دسترس نیست.', 'ips' => []];
    }

    /**
     * کلیدِ SSH از راهِ cloud-init در createServer تزریق می‌شود، نه از یک
     * «حسابِ ما نزدِ زیرساخت». پس این‌جا no-op است و ok می‌دهد تا پایپ‌لاین
     * نشکند.
     */
    public function uploadSshKey(string $name, string $publicKey): array
    {
        return ['ok' => true, 'message' => '', 'ref' => null];
    }

    // ───────────────────────── ابزار ─────────────────────────

    /** رمزِ قوی — بدونِ نویسه‌های شبیه‌به‌هم تا مشتری اشتباه تایپ نکند */
    private function randomPassword(int $len = 20): string
    {
        $alphabet = 'ABCDEFGHJKLMNPQRSTUVWXYZabcdefghijkmnopqrstuvwxyz23456789@#%+=';
        $out = '';

        for ($i = 0; $i < $len; $i++) {
            $out .= $alphabet[random_int(0, strlen($alphabet) - 1)];
        }

        return $out;
    }
}
