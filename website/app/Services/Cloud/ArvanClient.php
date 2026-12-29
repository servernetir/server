<?php

namespace App\Services\Cloud;

use App\Models\CloudImage;
use App\Models\CloudInstance;
use App\Models\CloudPlan;
use App\Models\Setting;
use App\Services\ExchangeRate;
use App\Services\Finance\ArvanTrafficCreditGuard;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

/**
 * درایورِ ابرآروان (ArvanCloud ECC) — زیرساختِ **ایرانی**.
 *
 * نامِ فیلدها و مسیرها **حدسی نیست**: از Terraform-providerِ رسمیِ خودِ آروان
 * (github.com/arvancloud/terraform-provider-arvan) درآمده — همان‌جا که
 * ساختارها تایپ‌شده نوشته شده‌اند.
 *
 * ═══ سه تفاوتِ مهم با هتزنر/آیزا ═══
 *
 * ۱) **سفیدبرچسبی اینجا هم برقرار است، ولی به دلیلِ دیگری.** آروان زیرساختِ
 *    ایرانی است و مشتری از دیدنِ «سرور تهران» می‌فهمد ایرانی است — این اشکالی
 *    ندارد. ولی نامِ **خودِ برند** («ابرآروان») باز هم پنهان می‌مانَد، چون
 *    کارفرما آن را در کنارِ هتزنر/آیزا به‌عنوان یک زیرساختِ بی‌نام می‌فروشد و
 *    نمی‌خواهد رقیبش بداند از کجا می‌خرد. پس مثلِ بقیه: فقط مکان دیده می‌شود.
 *
 * ۲) **قیمت‌ها به تومان‌اند، نه یورو.** آروان `price_per_month` را عددِ اعشاری
 *    به **ریال/تومانِ ایران** می‌دهد. پس زنجیرهٔ «یورو → تومان»ِ بقیهٔ درایورها
 *    این‌جا لازم نیست: عدد مستقیم قیمتِ پایهٔ تومانی است. برای یکدست‌ماندن با
 *    قرارداد، آن را به «سنتِ یورویِ معادل» تبدیل می‌کنیم تا `CloudPricing` بتواند
 *    مثلِ بقیه رویش حاشیهٔ سود بگذارد — با نرخِ روزِ یورو، معکوسِ کاری که برای
 *    آیزا می‌کنیم.
 *
 * ۳) **ساختِ سرور به شبکه نیاز دارد.** برخلافِ هتزنر که خودش IP می‌دهد، آروان
 *    `network_ids` می‌خواهد. شبکهٔ عمومیِ پیش‌فرضِ هر منطقه را یک‌بار پیدا و
 *    نگه می‌داریم.
 */
class ArvanClient implements CloudProvider
{
    private const BASE = 'https://napi.arvancloud.ir';

    /** پیشوندِ همهٔ مسیرهای ECC */
    private const ECC = '/ecc/v1';

    /**
     * فهرستِ مناطق در نسخه‌های مختلفِ APIِ آروان مسیرِ یکسانی نداشته. به‌جای
     * حدسِ یک مسیر، چند کاندید را به‌ترتیب امتحان می‌کنیم و اولی که پاسخِ موفق
     * با دادهٔ منطقه بدهد استفاده می‌شود. اگر هیچ‌کدام نشد، پیامِ آزمونِ اتصال
     * وضعیتِ هرکدام را نشان می‌دهد تا معلوم شود عیب از مسیر است یا از توکن.
     * (عملیاتِ منطقه‌محور جدا و قطعی‌اند: «/ecc/v1/regions/{code}/…».)
     */
    private const REGION_ENDPOINTS = [
        self::ECC.'/regions',          // مرسوم‌ترین (RESTful)
        self::ECC.'/details',          // آنچه terraform-provider می‌سازد
        self::ECC.'/regions/details',  // نسخهٔ قدیمی‌ترِ محتمل
    ];

    public function slug(): string
    {
        return 'arvan';
    }

    private function token(): ?string
    {
        return Setting::getSecret('arvan_api_token');
    }

    public function isConfigured(): bool
    {
        return filled($this->token());
    }

    public function capabilities(): array
    {
        return [
            'console' => app(ArvanConsoleBroker::class)->enabled(), // Relay activation is independent of sales.
            'rebuild' => true,
            'resize' => true,           // change-flavor
            // CloudOperations requires create/list/restore/delete methods;
            // this driver does not implement that family yet.
            'snapshot' => false,
            'metrics' => true,
            'reset_password' => true,
            'ipv6' => false,
            'rescue' => false, // The customer panel gates native rescue by live console eligibility.
            // uploadSshKey is intentionally unavailable because Arvan stores
            // keys per region; claiming support would silently drop a choice.
            'ssh_key' => false,
            'extra_ip' => false,         // floating IP جدا API دارد؛ فعلاً نه
        ];
    }

    public function uploadSshKey(string $name, string $publicKey): array
    {
        // آروان کلیدِ SSH را per-region نگه می‌دارد و ساختش نیاز به region دارد،
        // پس نمی‌شود این‌جا (بی‌منطقه) بارگذاری کرد. تحویل با رمزِ root انجام
        // می‌شود؛ اگر روزی لازم شد، در createServer per-region ساخته می‌شود.
        return ['ok' => false, 'message' => 'بارگذاریِ کلیدِ SSH برای این سرور در دسترس نیست.', 'ref' => null];
    }

    public function addExtraIps(string $ref, int $count): array
    {
        return ['ok' => false, 'message' => 'IP اضافه برای این سرور در دسترس نیست.', 'ips' => []];
    }

    // ───────────────────────── لایهٔ تماس ─────────────────────────

    /**
     * ⚠️ ساختارِ پاسخ: آروان همه‌چیز را در `{"data": …}` می‌پیچد و **کدِ HTTP
     * را درست می‌دهد** (برخلافِ زحل/آیزا). ولی پیامِ خطا هم در بدنه است، پس
     * هم کد را می‌بینیم هم `message`.
     *
     * @return array{ok:bool,status:int,data:mixed,message:string}
     */
    private function req(string $method, string $path, array $payload = [], array $query = [], int $timeout = 30): array
    {
        $token = $this->token();

        if (blank($token)) {
            return ['ok' => false, 'status' => 0, 'data' => null, 'message' => 'توکنِ زیرساختِ ایرانی تنظیم نشده است.'];
        }

        try {
            // ⚠️ کلیدِ آروان **خودش** شاملِ پیشوندِ «Apikey » است (کاربر همان را
            // از پنلِ آروان کپی می‌کند)، پس عیناً در هدر می‌نشیند — نه Bearer،
            // نه پیشوندِ دستی. این را از api.go رسمی گرفتیم: `Set("Authorization", ApiKey)`.
            $http = Http::withHeaders(['Authorization' => $token])
                ->acceptJson()
                ->withoutRedirecting()
                ->timeout($timeout)
                ->connectTimeout(min(10, $timeout));

            $url = self::BASE.$path;

            $res = match (strtoupper($method)) {
                'GET' => $http->get($url, $query),
                'POST' => $http->post($url, $payload),
                'PATCH' => $http->patch($url, $payload),
                'DELETE' => $http->delete($url, $payload),
                default => throw new \InvalidArgumentException($method),
            };
        } catch (\Throwable $e) {
            Log::warning('arvan.transport', ['path' => $path, 'err' => $e->getMessage()]);

            return ['ok' => false, 'status' => 0, 'data' => null, 'message' => 'ارتباط با زیرساخت برقرار نشد.'];
        }

        // Keep the raw JSON type as well as Laravel's associative form.  With
        // associative decoding, both [] and {} become an empty PHP array; for
        // deletion evidence that distinction is security/billing critical.
        $rawJson = json_decode($res->body());
        $jsonValid = json_last_error() === JSON_ERROR_NONE
            && (is_object($rawJson) || is_array($rawJson));
        $json = $jsonValid ? $res->json() : null;
        $body = $jsonValid ? $json : [];
        $dataPresent = is_object($rawJson) && property_exists($rawJson, 'data');
        $dataIsList = $dataPresent && is_array($rawJson->data) && array_is_list($rawJson->data);
        $data = $dataPresent ? $body['data'] : $body;

        if ($res->successful()) {
            return [
                'ok' => true, 'status' => $res->status(), 'data' => $data,
                'message' => (string) ($body['message'] ?? ''),
                'json_valid' => $jsonValid, 'data_present' => $dataPresent,
                'data_is_list' => $dataIsList,
            ];
        }

        /*
        | ═══ 🔴 پیامِ خطا باید **قابلِ اقدام** باشد، نه «Bad Request» ═══
        |
        | آروان خطاهای اعتبارسنجی را در `errors` می‌گذارد — گاهی نگاشتِ
        | فیلد→پیام، گاهی فهرست. شکلِ قبلی فقط `message` و `errors.0` را
        | می‌دید و روی پاسخِ نگاشتی به عبارتِ خشکِ وضعیت سقوط می‌کرد. مدیر
        | «Bad Request» می‌دید و هیچ نمی‌فهمید چه را درست کند — سرِ سرویسِ #۹۳
        | یک دورِ کاملِ عیب‌یابی خرج برداشت تا شکلِ درستِ `security_groups`
        | پیدا شود.
        */
        $msg = (string) ($body['message'] ?? '');
        $errors = $body['errors'] ?? null;

        if (is_array($errors) && $errors !== []) {
            $parts = [];

            foreach ($errors as $field => $err) {
                $text = is_array($err) ? implode('، ', array_map('strval', $err)) : (string) $err;
                $parts[] = is_string($field) ? $field.': '.$text : $text;
            }

            $detail = implode(' · ', $parts);
            $msg = $msg === '' ? $detail : $msg.' — '.$detail;
        }

        if (trim($msg) === '') {
            $msg = 'خطای نامشخص (HTTP '.$res->status().')';
        }

        return ['ok' => false, 'status' => $res->status(), 'data' => $data, 'message' => $msg,
            // بدنهٔ خام برای وقتی حتی این هم کافی نیست — لایهٔ بالاتر آن را
            // در provision_error می‌نشاند.
            'raw' => mb_substr((string) json_encode($body, JSON_UNESCAPED_UNICODE), 0, 400)];
    }

    public function testConnection(): array
    {
        $r = $this->resolveRegions();

        if (! $r['ok']) {
            /*
             * Region discovery is a catalogue contract, not the authentication
             * or inventory contract.  Arvan has returned 500/404 for all three
             * discovery variants while authenticated, regional endpoints kept
             * working.  Verify the actual inventory surface against region IDs
             * already persisted by a successful catalogue sync.  Never apply
             * this fallback to another provider.
             */
            $regions = $this->knownInventoryRegions();
            $probe = (string) ($regions[0]['code'] ?? 'ir-thr-c2');
            $ctrl = $this->req('GET', self::ECC.'/regions/'.rawurlencode($probe).'/sizes');
            $diag = implode(' | ', $r['tried'])
                .' | control(sizes) → '.($ctrl['status'] ?: 'ERR').' '.mb_substr((string) $ctrl['message'], 0, 40);

            if (! $ctrl['ok'] || $regions === []) {
                return ['ok' => false, 'message' => 'اتصال برقرار نشد. جزئیاتِ تلاش‌ها: '.$diag];
            }

            $inventory = $this->inventoryFromRegions($regions);

            if (! $inventory['ok']) {
                return ['ok' => false, 'message' => 'اتصال کنترل برقرار است، اما موجودی منطقه‌ای کامل نیست: '.$inventory['message']];
            }

            return [
                'ok' => true,
                'message' => 'اتصال و موجودی منطقه‌ای برقرار است؛ API کشف منطقه خراب است و از کاتالوگ محلی استفاده شد.',
                'meta' => ['regions' => count($regions), 'servers' => count($inventory['servers']),
                    'endpoint' => 'regional-fallback', 'catalog_degraded' => true],
            ];
        }

        $regions = $this->creatableRegions($r['data']);
        $n = count($regions);

        // نمونهٔ خامِ سایزهای منطقهٔ اول — تا اگر پلنی روی سایت نیامد، همین‌جا
        // ببینیم آروان واقعاً چه می‌دهد (تعداد، ماهانه/ساعتی، ارزان‌ترین‌ها).
        $sample = $n > 0 ? $this->flavorSample((string) ($regions[0]['code'] ?? '')) : '';

        return [
            'ok' => true,
            'message' => "اتصال برقرار است — {$n} منطقهٔ قابلِ ساخت.{$sample}",
            'meta' => ['regions' => $n, 'endpoint' => $r['endpoint']],
        ];
    }

    /** خلاصهٔ تشخیصیِ سایزهای یک منطقه — برای فهمیدنِ چرا پلنی نمی‌آید. */
    private function flavorSample(string $regionCode): string
    {
        if ($regionCode === '') {
            return '';
        }

        $sizes = $this->regionSizes($regionCode);

        if ($sizes === []) {
            return " | منطقهٔ {$regionCode}: هیچ سایزی برنگشت.";
        }

        $withMonth = 0;
        $hourOnly = 0;
        $rows = [];

        foreach ($sizes as $s) {
            if (! is_array($s)) {
                continue;
            }
            $m = (float) ($s['price_per_month'] ?? 0);
            $h = (float) ($s['price_per_hour'] ?? 0);
            $m > 0 ? $withMonth++ : ($h > 0 ? $hourOnly++ : null);
            $rows[] = [
                'name' => (string) ($s['name'] ?? $s['id'] ?? '?'),
                'm' => $m, 'h' => $h,
                'cpu' => (int) ($s['cpu_count'] ?? 0),
                'ram' => (int) ($s['memory'] ?? 0),
                'eff' => $m > 0 ? $m : $h * 720,
            ];
        }

        usort($rows, fn ($a, $b) => $a['eff'] <=> $b['eff']);
        $cheap = array_map(
            fn ($x) => "{$x['name']}(cpu{$x['cpu']}،ram{$x['ram']}،ماه={$x['m']}،ساعت={$x['h']})",
            array_slice($rows, 0, 3)
        );

        return " | منطقهٔ {$regionCode}: ".count($sizes)." سایز ({$withMonth} ماهانه، {$hourOnly} فقط‌ساعتی). ارزان‌ترین: ".implode(' ، ', $cheap);
    }

    /**
     * فهرستِ مناطق را از اولین مسیرِ کاندیدی که پاسخِ موفقِ غیرخالی بدهد می‌گیرد.
     *
     * @return array{ok:bool,data:array,endpoint:?string,tried:array<int,string>}
     */
    private function resolveRegions(): array
    {
        $tried = [];
        $temporary = true;

        foreach (self::REGION_ENDPOINTS as $path) {
            $r = $this->req('GET', $path);

            if ($r['ok'] && is_array($r['data']) && $r['data'] !== []) {
                return ['ok' => true, 'data' => $r['data'], 'endpoint' => $path, 'tried' => $tried];
            }

            $temporary = $temporary && self::temporaryCatalogStatus($r['status'] ?? null);
            $tried[] = ltrim($path, '/').' → '.($r['status'] ?: 'ERR').' '.mb_substr((string) $r['message'], 0, 40);
        }

        return ['ok' => false, 'data' => [], 'endpoint' => null, 'tried' => $tried, 'reason' => $temporary ? 'connection_failed' : 'invalid_quote'];
    }

    // ───────────────────────── کاتالوگ ─────────────────────────

    public function fetchCatalog(): array
    {
        $empty = ['locations' => [], 'plans' => [], 'images' => []];

        if (! $this->isConfigured()) {
            return ['ok' => false, 'reason' => 'not_configured', 'message' => 'توکنِ ابرآروان تنظیم نشده.'] + $empty;
        }

        $reg = $this->resolveRegions();

        if (! $reg['ok']) {
            return ['ok' => false, 'reason' => $reg['reason'] ?? 'invalid_quote', 'message' => 'فهرستِ مناطقِ آروان دریافت نشد.'] + $empty;
        }

        $regions = $this->creatableRegions($reg['data']);

        if ($regions === []) {
            return ['ok' => false, 'reason' => 'invalid_quote', 'message' => 'هیچ منطقهٔ قابلِ ساختی برنگشت.'] + $empty;
        }

        // نرخِ یورو برای تبدیلِ معکوس (تومان → سنتِ یورو). بی‌آن، نمی‌شود قیمت را
        // مثلِ بقیهٔ زیرساخت‌ها در یک واحد نگه داشت و حاشیهٔ سود گذاشت.
        $eurToman = $this->eurToman();

        if ($eurToman <= 0) {
            return ['ok' => false, 'reason' => 'invalid_quote', 'message' => 'نرخِ یورو در دسترس نبود؛ قیمت‌گذاری انجام نشد.'] + $empty;
        }

        $locations = [];
        $plans = [];
        $images = [];
        $seenImageKey = [];
        $unverifiedLocations = [];
        $verifiedRegions = 0;
        $transportOnly = true;

        foreach ($regions as $region) {
            $code = (string) ($region['code'] ?? '');

            if ($code === '') {
                continue;
            }

            // آروان زیرساختِ **ایران** است و در پاسخ نامِ کاملِ کشور («IRAN») را
            // می‌دهد؛ ولی ستونِ cloud_locations.country دو-کاراکتریِ ISO-3166 است
            // (مثلِ DE). پس همیشه «IR» — وگرنه «Data too long for column country».
            $raw = strtoupper(trim((string) ($region['country'] ?? '')));
            $country = strlen($raw) === 2 ? $raw : 'IR';
            $city = $this->cityOf($region);

            $locCode = CloudNaming::locationCode($country, $city, $code);

            $locations[$locCode] = [
                'code' => $locCode,
                'country' => $country,
                'city' => $city ?: null,
                'provider_location' => $code,     // کدِ منطقهٔ آروان برای ساخت
                'latitude' => null,
                'longitude' => null,
            ];

            // An incomplete size list is not evidence of product retirement.
            // Keep the other regions independently verifiable.
            $sizes = $this->verifiedRegionSizes($code, $transportOnly);
            if ($sizes === null) {
                $unverifiedLocations[] = $code;
            } else {
                $verifiedRegions++;
            }
            foreach ($sizes ?? [] as $size) {
                $plan = $this->mapSize($size, $code, $locCode, $eurToman);

                if ($plan !== null) {
                    $plans[] = $plan;
                }
            }

            // ایمیج‌ها یک‌بار کافی‌اند (بین مناطق تکرارند)، ولی چون شناسه
            // per-region است، همه را با منطقه‌شان نگه می‌داریم.
            foreach ($this->regionImages($code) as $img) {
                $key = $img['key'];

                // برای فهرستِ مشتری فقط یک‌بار (unique key)؛ ولی refِ per-region
                // را نگه می‌داریم تا تحویل روی همان منطقه درست باشد.
                $dedupe = $key.'@'.$code;

                if (isset($seenImageKey[$dedupe])) {
                    continue;
                }

                $seenImageKey[$dedupe] = true;
                $images[] = $img;
            }
        }

        if ($verifiedRegions === 0) {
            return ['ok' => false, 'reason' => $transportOnly ? 'connection_failed' : 'invalid_quote', 'message' => 'فهرست معتبر سایز هیچ منطقه‌ای دریافت نشد.'] + $empty;
        }

        return [
            'ok' => true, 'message' => $unverifiedLocations === [] ? '' : 'فهرست سایز برخی مناطق تأیید نشد.',
            'locations' => array_values($locations),
            'plans' => $plans,
            'images' => $images,
            'unverified_locations' => $unverifiedLocations,
        ];
    }

    /**
     * Quote existing products in their recorded region, without scanning images
     * or substituting a flavor offered in another region. A complete, nonempty
     * regional list can prove that an old flavor is no longer offered there.
     */
    public function fetchExistingPlanCosts(array $plans): array
    {
        $fail = static fn (string $reason, string $code = 'invalid_quote') => ['ok' => false, 'plans' => [], 'unavailable' => [], 'message' => $reason, 'reason' => $code];
        $eur = $this->eurToman();
        if (! $this->isConfigured() || $eur <= 0) {
            return $fail('Arvan pricing is not configured with a valid exchange rate.');
        }
        $groups = [];
        foreach ($plans as $plan) {
            if (! $plan instanceof CloudPlan || $plan->provider !== 'arvan'
                || ! is_string($plan->provider_location) || $plan->provider_location === ''
                || $plan->provider_ref === '' || $plan->location_code === '') {
                return $fail('Invalid existing Arvan product identity.');
            }
            $groups[$plan->provider_location][] = $plan;
        }
        $quotes = [];
        $unavailable = [];
        $unverified = [];
        $verifiedRegions = 0;
        $transportOnly = true;
        foreach ($groups as $region => $products) {
            $sizes = $this->verifiedRegionSizes($region, $transportOnly);
            if ($sizes === null) {
                foreach ($products as $plan) {
                    $unverified[] = ['provider_ref' => $plan->provider_ref,
                        'provider_location' => $region, 'location_code' => $plan->location_code];
                }
                continue;
            }
            $verifiedRegions++;
            foreach ($products as $plan) {
                if (! isset($sizes[$plan->provider_ref])) {
                    $unavailable[] = ['provider_ref' => $plan->provider_ref,
                        'provider_location' => $region, 'location_code' => $plan->location_code];
                    continue;
                }
                $quote = $this->mapSize($sizes[$plan->provider_ref], $region, $plan->location_code, $eur);
                if ($quote === null || (int) $quote['vcpu'] !== (int) $plan->vcpu
                    || (int) $quote['ram_mb'] !== (int) $plan->ram_mb
                    || (int) $quote['disk_gb'] !== (int) $plan->disk_gb
                    || $quote['cpu_kind'] !== $plan->cpu_kind) {
                    // One changed flavor must not withdraw independently verified offers.
                    $unverified[] = ['provider_ref' => $plan->provider_ref,
                        'provider_location' => $region, 'location_code' => $plan->location_code];
                    continue;
                }
                $quotes[] = $quote;
            }
        }

        if ($groups !== [] && $verifiedRegions === 0) {
            return $fail('A complete nonempty Arvan regional price list was not received.', $transportOnly ? 'connection_failed' : 'invalid_quote');
        }
        return ['ok' => true, 'plans' => $quotes, 'unavailable' => $unavailable, 'unverified' => $unverified, 'message' => ''];
    }

    /** فقط مناطقی که واقعاً می‌شود در آنها سرور ساخت */
    private function creatableRegions(mixed $data): array
    {
        $out = [];

        foreach ((array) $data as $region) {
            if (! is_array($region)) {
                continue;
            }

            // فقط ایران. دیتاسنترِ آلمانِ آروان («گوته/Goethe») هرگز سینک نشود —
            // آلمان را مستقیم از هتزنر می‌فروشیم، جدا از این زیرساخت.
            $cc = strtoupper(trim((string) ($region['country'] ?? '')));
            $isIran = $cc === '' || $cc === 'IR' || str_starts_with($cc, 'IRAN');
            $name = strtolower((string) ($region['dc'] ?? '').' '.(string) ($region['code'] ?? '').' '.(string) ($region['city_code'] ?? ''));

            if (! $isIran || str_contains($name, 'goethe') || str_contains($name, 'german')) {
                continue;
            }

            // `create` یعنی ساختِ سرور مجاز است؛ `soon`/`visible=false` را رد کن
            if (($region['create'] ?? false) === true && ($region['visible'] ?? true) !== false) {
                $out[] = $region;
            }
        }

        return $out;
    }

    /**
     * نگاشتِ کدنامِ دیتاسنترهای آروان → نامِ شهرِ واقعی.
     * (سیمین=تهران، فروغ=اصفهان، شهریار=ارومیه، بامداد=شیراز، قیصر=اهواز)
     */
    private const CITY_MAP = [
        'simin' => 'Tehran',
        'forough' => 'Isfahan',
        'foroogh' => 'Isfahan',
        'shahriar' => 'Urmia',
        'bamdad' => 'Shiraz',
        'gheysar' => 'Ahvaz',
        'ghaisar' => 'Ahvaz',
        'qeysar' => 'Ahvaz',
        'gheisar' => 'Ahvaz',
    ];

    private function cityOf(array $region): string
    {
        // اول کدنام را به شهر نگاشت کن (در هر یک از فیلدهای نام ممکن است باشد)
        foreach (['dc', 'city_code', 'code', 'region'] as $k) {
            $v = strtolower(trim((string) ($region[$k] ?? '')));

            if ($v === '') {
                continue;
            }

            foreach (self::CITY_MAP as $codename => $city) {
                if (str_contains($v, $codename)) {
                    return $city;
                }
            }
        }

        // نگاشت نبود: همان رفتارِ قبلی (نامِ خام)
        foreach (['dc', 'city_code', 'region'] as $k) {
            $v = trim((string) ($region[$k] ?? ''));

            if ($v !== '') {
                return $v;
            }
        }

        return (string) ($region['code'] ?? '');
    }

    private function regionSizes(string $regionCode): array
    {
        $r = $this->req('GET', self::ECC.'/regions/'.rawurlencode($regionCode).'/sizes');

        return $r['ok'] ? (array) $r['data'] : [];
    }

    /** Only a nonempty, well-formed list with unique identities proves which sizes were offered. */
    private static function temporaryCatalogStatus(mixed $status): bool
    {
        return is_int($status) && ($status === 0 || $status === 429 || ($status >= 500 && $status <= 599));
    }

    private function verifiedRegionSizes(string $regionCode, bool &$transportOnly): ?array
    {
        $response = $this->req('GET', self::ECC.'/regions/'.rawurlencode($regionCode).'/sizes');
        if (! ($response['ok'] ?? false) || ! ($response['json_valid'] ?? false)
            || ! ($response['data_present'] ?? false) || ! ($response['data_is_list'] ?? false)
            || ! is_array($response['data']) || $response['data'] === []) {
            $transportOnly = $transportOnly && self::temporaryCatalogStatus($response['status'] ?? null);
            return null;
        }

        $sizes = [];
        foreach ($response['data'] as $size) {
            $id = is_array($size) ? ($size['id'] ?? null) : null;
            if (! is_string($id) || $id === '' || isset($sizes[$id])) {
                $transportOnly = false;
                return null;
            }
            $sizes[$id] = $size;
        }

        return $sizes;
    }

    /**
     * یک size آروان → ساختارِ پلنِ ما.
     *
     * قیمت: `price_per_month` تومان است. حاشیهٔ سود را CloudPricing می‌گذارد،
     * پس این‌جا فقط بهایِ تمام‌شده را به سنتِ یورویِ معادل تبدیل می‌کنیم تا با
     * بقیهٔ زیرساخت‌ها یکدست بماند.
     */
    private function mapSize(array $size, string $regionCode, string $locCode, float $eurToman): ?array
    {
        $ref = (string) ($size['id'] ?? '');
        $vcpu = (int) ($size['cpu_count'] ?? 0);

        // ⚠️ آروان memory را به **گیگابایت** می‌دهد (نامِ فلِیور مثلِ g1-1-1 یعنی
        // ۱ هسته، ۱ گیگ)، نه مگابایت. قبلاً مگابایت فرض می‌شد، پس فیلترِ ram<۱۲۸
        // هر پلنِ زیرِ ۱۲۸ گیگ — یعنی تقریباً همهٔ ارزان‌ها — را حذف می‌کرد و فقط
        // غول‌ها می‌ماندند. از memory_in_bytes (بی‌ابهام) می‌خوانیم، وگرنه گیگ×۱۰۲۴.
        $ramBytes = (int) ($size['memory_in_bytes'] ?? 0);
        $ram = $ramBytes > 0
            ? (int) round($ramBytes / 1048576)
            : (int) ($size['memory'] ?? 0) * 1024;   // مگابایت

        $diskBytes = (int) ($size['disk_in_bytes'] ?? 0);
        $disk = $diskBytes > 0
            ? (int) round($diskBytes / 1073741824)
            : (int) ($size['disk'] ?? 0);            // گیگابایت

        // ⚠️ قیمت به **ریال** است (ما به تومان می‌فروشیم، ÷۱۰). تیرِ اقتصادیِ
        // «ابرک» اغلب فقط **ساعتی** قیمت دارد و `price_per_month` صفر است — برای
        // همین قبلاً هیچ‌کدام نمی‌آمدند. اگر ماهانه صفر بود، از ساعتی بساز
        // (۳۰ روز × ۲۴ = ۷۲۰ ساعت). price_per_hour در API رشته است.
        $rialMonth = (float) ($size['price_per_month'] ?? 0);
        $rialHour = (float) ($size['price_per_hour'] ?? 0);

        if ($rialMonth <= 0 && $rialHour > 0) {
            $rialMonth = $rialHour * 720;
        }

        $priceToman = $rialMonth / 10;

        // مشخصاتِ ناقص = رد (کفِ ۵۱۲ مگابایت رم؛ حالا $ram درست به مگابایت است)
        if ($ref === '' || $vcpu < 1 || $ram < 512 || $disk < 1 || $priceToman <= 0) {
            return null;
        }

        // ⚠️ تیرِ اقتصادیِ «ابرک» (ارزان‌ترین سرورهای آروان) با off_percent می‌آید.
        // قبلاً پیش‌فرض این‌ها را کنار می‌گذاشت، پس فقط تیرهای گرانِ dedicated
        // می‌ماند (کفِ ~۳۶ م.ت). کارفرما همه را می‌خواهد بفروشد، پس پیش‌فرض
        // «همه بیایند» است؛ برای کنارگذاشتنِ تخفیف‌دارها arvan_exclude_promo='1'.
        if (Setting::get('arvan_exclude_promo') === '1'
            && (($size['off'] ?? '') !== '' || ((float) ($size['off_percent'] ?? 0)) > 0)) {
            return null;
        }

        // بهایِ تمام‌شده به سنتِ یورو: تومان ÷ (تومانِ هر یورو) × ۱۰۰
        $costEurCents = (int) round(($priceToman / $eurToman) * 100);
        $costHourEurMicro = $rialHour > 0
            ? (int) ceil((($rialHour / 10) / $eurToman) * 1_000_000)
            : null;

        if ($costEurCents <= 0) {
            return null;
        }

        // `cpu_share` نوعِ پردازنده را می‌گوید (dedicated / shared / general)
        $share = strtolower((string) ($size['cpu_share'] ?? ''));
        $cpuKind = str_contains($share, 'dedicat') ? 'dedicated' : 'shared';

        return [
            'provider_ref' => $ref,
            'provider_location' => $regionCode,
            'location_code' => $locCode,
            'name' => (string) ($size['name'] ?? $ref),
            'vcpu' => $vcpu,
            'ram_mb' => $ram,
            'disk_gb' => $disk,
            'disk_type' => 'ssd',
            'traffic_gb' => 0,                // آروان مصرفِ منصفانه دارد
            'cpu_kind' => $cpuKind,
            'arch' => 'x86',
            'cost_eur_cents' => $costEurCents,
            'cost_hour_eur_micro' => $costHourEurMicro,
            'in_stock' => true,
        ];
    }

    private function regionImages(string $regionCode): array
    {
        return array_merge($this->distributions($regionCode), $this->regionApplications($regionCode));
    }

    private function distributions(string $regionCode, bool $forReinstall = false): array
    {
        $r = $this->req('GET', self::ECC.'/regions/'.rawurlencode($regionCode).'/images', [], ['type' => 'distributions'], $forReinstall ? 5 : 30);

        if (! $r['ok']) {
            throw new \UnexpectedValueException('Regional image catalog unavailable.');
        }

        $out = [];

        // ساختار: [{name: "Ubuntu", images: [{id, name, ...}]}] یا فهرستِ تخت
        foreach ((array) $r['data'] as $group) {
            if (! is_array($group) || ($forReinstall && ! self::visibleDistribution($group))) {
                continue;
            }
            $children = is_array($group['images'] ?? null) ? $group['images'] : [$group];
            $family = strtolower((string) ($group['name'] ?? ''));

            foreach ($children as $img) {
                if (! is_array($img) || ($forReinstall && ! self::visibleDistribution($img))) {
                    continue;
                }

                $ref = (string) ($img['id'] ?? '');
                $label = (string) ($img['name'] ?? $img['distribution_name'] ?? $ref);

                if ($ref === '' || $label === '') {
                    continue;
                }

                [$fam, $ver] = $this->splitOs($label, $family);
                if ($forReinstall && (! self::validImageId($ref)
                    || ! in_array(strtolower((string) ($img['arch'] ?? $img['architecture'] ?? 'x86')), ['x86', 'x86_64', 'amd64'], true)
                    || ($fam !== 'windows' && ! in_array($img['ssh_password'] ?? null, [true, 1, '1'], true))
                    || ! self::validMinimum($img['disk'] ?? $img['min_disk'] ?? null)
                    || ! self::validMinimum($img['ram'] ?? $img['min_ram'] ?? null))) {
                    continue;
                }

                $out[] = [
                    'provider_ref' => $ref,
                    'key' => CloudNaming::imageKey('os', $fam, $ver, $label),
                    'kind' => 'os',
                    'family' => $fam,
                    'version' => $ver,
                    'label' => $label,
                    'arch' => 'x86',
                    'min_disk_gb' => (int) ($img['disk'] ?? $img['min_disk'] ?? 0),
                    // آروان حداقل RAM هر ایمیج را بر حسب MB می‌دهد. نادیده‌گرفتن
                    // این فیلد باعث شد Windows 2025 روی پلن 1GB فروخته شود و
                    // تازه پس از پرداخت با خطای OS requirements رد شود.
                    'min_ram_mb' => (int) ($img['ram'] ?? $img['min_ram'] ?? 0),
                ];
            }
        }

        return $out;
    }

    private static function visibleDistribution(array $row): bool
    {
        return (! array_key_exists('display', $row) || in_array($row['display'], [true, 1, '1'], true))
            && (! isset($row['status']) || in_array(strtolower((string) $row['status']), ['available', 'active'], true));
    }

    private static function validMinimum(mixed $value): bool
    {
        return (is_int($value) && $value >= 0) || (is_string($value) && ctype_digit($value));
    }

    private static function validImageId(string $id): bool
    {
        return preg_match('/\A[a-f0-9]{8}(?:-[a-f0-9]{4}){3}-[a-f0-9]{12}\z/i', $id) === 1;
    }

    /** Never substitute a different AZ or fall back to the supplier-wide image UUID. */
    public function reinstallImages(string $ref, string $kind, bool $fresh): array
    {
        [$region, $id] = $this->split($ref);
        if (! preg_match('/\Air-[a-z0-9]+-[a-z0-9]+\z/', $region) || ! self::validImageId($id)
            || ! in_array($kind, ['os', 'app'], true)) {
            return [];
        }
        $fetch = fn () => $kind === 'os' ? $this->distributions($region, true) : $this->regionApplications($region, 5);
        try {
            return $fresh ? $fetch() : Cache::remember('ir-os:v1:'.$region.':'.$kind, 300, $fetch);
        } catch (\Throwable) {
            return [];
        }
    }

    /** Provider-native free applications; incomplete catalogs fail closed. */
    private function regionApplications(string $regionCode, int $timeout = 30): array
    {
        $r = $this->req('GET', self::ECC.'/regions/'.rawurlencode($regionCode).'/images/marketplace', [], [], $timeout);
        if (! ($r['ok'] ?? false)) {
            throw new \UnexpectedValueException('Regional application catalog unavailable.');
        }

        return ArvanApplicationImages::normalize($regionCode, (array) $r['data']);
    }

    /** «Ubuntu 22.04» → ['ubuntu', '22.04'] */
    private function splitOs(string $label, string $familyHint): array
    {
        if (preg_match('/^\s*([A-Za-z][A-Za-z\s]*?)\s*v?([0-9]+(?:\.[0-9]+)*)/', $label, $m)) {
            return [CloudNaming::slug($m[1]), $m[2]];
        }

        return [$familyHint !== '' ? CloudNaming::slug($familyHint) : CloudNaming::slug($label), ''];
    }

    /**
     * نرخِ یک یورو به تومان — همان منبعِ CloudPricing، تا هر دو یکی ببینند.
     */
    private function eurToman(): int
    {
        try {
            return (int) (app(ExchangeRate::class)->toToman('EUR') ?: 0);
        } catch (\Throwable) {
            return 0;
        }
    }

    // ───────────────────────── ساخت و مدیریت ─────────────────────────

    /**
     * شبکهٔ عمومیِ پیش‌فرضِ یک منطقه — برای ساختِ سرور لازم است.
     *
     * آروان بی‌network_ids سرور نمی‌سازد. اولین شبکهٔ عمومی را می‌گیریم و
     * per-region کش می‌کنیم (شبکه‌ها به‌ندرت عوض می‌شوند).
     */
    private function publicNetworkId(string $regionCode): ?string
    {
        return Cache::remember(
            'arvan.net.'.$regionCode,
            3600,
            function () use ($regionCode) {
                $r = $this->req('GET', self::ECC.'/regions/'.rawurlencode($regionCode).'/networks');

                if (! $r['ok']) {
                    return null;
                }

                // شبکهٔ عمومی: اولی که gateway دارد یا نامش public است
                foreach ((array) $r['data'] as $net) {
                    $id = (string) ($net['network_id'] ?? $net['id'] ?? '');
                    $name = strtolower((string) ($net['name'] ?? ''));

                    if ($id !== '' && (str_contains($name, 'public') || ($net['enable_gateway'] ?? false))) {
                        return $id;
                    }
                }

                // وگرنه اولین شبکه
                $first = (array) (($r['data'][0] ?? []));

                return (string) ($first['network_id'] ?? $first['id'] ?? '') ?: null;
            }
        );
    }

    /**
     * ═══ 🔴 گروهِ امنیتیِ اجباری — علتِ «تحویل نشد»های چند روزِ اخیر ═══
     *
     * آروان روی ساختِ سرور دستِ‌کم **یک** گروهِ امنیتی می‌خواهد و بی‌آن
     * می‌گوید: «At least one firewall should be selected». پیلودِ ما هیچ‌وقت
     * این فیلد را نمی‌فرستاد، پس هر سفارشِ آروان با همان یک جمله شکست
     * می‌خورد — سرویسِ ۹۳ (۹ شهریور ۱۴۰۵) و چند تای پیش از آن.
     *
     * ⚠️ چرا قرنطینهٔ خودکار جلویش را نگرفت: فهرستِ خطاهای «ساختاری» در
     * CloudProvisioner دنبالِ permission/quota/balance می‌گردد و این پیام
     * هیچ‌کدام نیست. پس پلن‌ها در فروش ماندند و مشتریِ بعدی همان شکست را
     * خرید. (فهرستِ «پلن‌های پرخطا» در مرکزِ تحویل‌ها دقیقاً برای همین حالت
     * است.)
     *
     * ⚠️ شناسه **کشف** می‌شود، نه سخت‌نویس: نامِ گروهِ پیش‌فرض روی هر حساب
     * فرق می‌کند و یک رشتهٔ ثابت روزی بی‌صدا نامعتبر می‌شود. اولویت با گروهی
     * است که آروان `default` علامت زده؛ وگرنه اولین گروهِ موجود.
     *
     * @return array<int,string>
     */
    private function securityGroupIds(string $regionCode): array
    {
        /*
        | ═══ 🔴 راهِ فرارِ مدیر — و چرا کشف به‌تنهایی کافی نیست ═══
        |
        | کشفِ خودکار روی دو مسیرِ **حدسی** تکیه دارد. اگر آروان هیچ‌کدام را
        | نشناسد (همان تلهٔ `resolveRegions` که یک بار همین درایور را سوزاند:
        | مسیرِ حدسی ۴۰۴ می‌داد و «زیرساخت خالی است» تعبیر می‌شد)، تحویل برای
        | همیشه بسته می‌مانَد و مدیر **هیچ کاری از دستش برنمی‌آید** — پیام
        | می‌گوید «در پنل یک firewall بساز»، او می‌سازد، و باز هم کار نمی‌کند.
        |
        | پس یک درِ دستی: شناسه یا نامِ گروه در تنظیمات. وقتی فهرست خوانده
        | شود، نام به شناسهٔ همان منطقه ترجمه می‌شود؛ اگر فهرست اصلاً خوانده
        | نشود، مقدارِ دستی باید خودِ شناسه باشد و مستقیماً فرستاده می‌شود.
        |
        | ⚠️ انتخابِ مدیر داخلِ کلیدِ کش است. بی‌آن، کسی که پس از یک شکست
        | مقدار را تنظیم می‌کند تا یک ساعت همان شکست را می‌بیند و نتیجه
        | می‌گیرد تنظیمات کار نمی‌کند.
        */
        $wanted = trim((string) Setting::get('arvan_security_group', ''));

        return Cache::remember(
            // v4: use the current panel inventory, including groups created through v2.
            'arvan.sg-id.v4.'.$regionCode.'.'.md5($wanted),
            3600,
            function () use ($regionCode, $wanted) {
                // ⚠️ دو نامزدِ دیگر: نامِ مسیر قطعی نیست و هزینهٔ امتحانشان یک
                // درخواستِ ۴۰۴ است، در برابرِ تحویلی که اصلاً انجام نمی‌شود.
                $paths = ['/ecc/v2/firewall/'.rawurlencode($regionCode).'/list'];
                foreach (['/securities', '/security-groups', '/securitygroups', '/firewalls'] as $path) {
                    $paths[] = self::ECC.'/regions/'.rawurlencode($regionCode).$path;
                }
                foreach ($paths as $path) {
                    $r = $this->req('GET', $path);

                    if (! $r['ok']) {
                        continue;
                    }

                    $rows = array_values(array_filter((array) $r['data'], 'is_array'));

                    if ($rows === []) {
                        continue;
                    }

                    /*
                    | 🔴 قراردادِ خامِ API با قراردادِ Terraform فرقِ ظریفی دارد:
                    |
                    | در تنظیماتِ Terraform نامی مثل `arDefault` نوشته می‌شود،
                    | اما provider رسمی ابتدا آن را resolve می‌کند و در درخواستِ
                    | ساخت این شکل را می‌فرستد:
                    |     {"security_groups":[{"name":"<security-group-id>"}]}
                    |
                    | بنابراین کلید واقعاً `name` است، ولی **مقدار باید ID** باشد؛
                    | نه `name` نمایشی و نه `real_name`. فرستادنِ `arDefault`
                    | علتِ مستقیمِ «Requested firewall was not found» بود.
                    */
                    $pickId = static fn (array $g): string => trim((string) ($g['id'] ?? ''));

                    // انتخابِ صریحِ مدیر: با شناسه، نامِ نمایشی، یا نامِ واقعی
                    if ($wanted !== '') {
                        foreach ($rows as $g) {
                            $id = $pickId($g);

                            if ($id !== '' && ($id === $wanted
                                || strcasecmp((string) ($g['name'] ?? ''), $wanted) === 0
                                || strcasecmp((string) ($g['real_name'] ?? ''), $wanted) === 0)) {
                                return [$id];
                            }
                        }
                    }

                    foreach ($rows as $g) {
                        $id = $pickId($g);

                        if ($id !== '' && (($g['default'] ?? false)
                            || str_contains(strtolower((string) ($g['name'] ?? '')), 'default'))) {
                            return [$id];
                        }
                    }

                    foreach ($rows as $g) {
                        $id = $pickId($g);

                        if ($id !== '') {
                            return [$id];
                        }
                    }
                }

                /*
                | هیچ مسیری جواب نداد. فقط UUID صریحِ مدیر قابل اعتماد است.
                |
                | مقدار رایج تنظیم، یک نام مثل `servernet` است و فقط وقتی
                | فهرست منطقه خوانده شود می‌توان آن را به ID ترجمه کرد. فرستادن
                | همان نام در زمان خرابی endpoint دوباره دقیقاً خطای
                | «Requested firewall was not found» می‌سازد. fail-closed یعنی
                | آن منطقه فروخته نشود، نه اینکه مشتری ابزار تشخیص ما شود.
                */
                return preg_match('/^[0-9a-f]{8}-[0-9a-f]{4}-[1-5][0-9a-f]{3}-[89ab][0-9a-f]{3}-[0-9a-f]{12}$/i', $wanted)
                    ? [$wanted]
                    : [];
            }
        );
    }

    /**
     * ═══ 🔴 ایمیجِ آروان **per-region** است — کاتالوگِ ما نیست ═══
     *
     * `cloud_images` ستونِ منطقه ندارد و `CloudImage::refFor()` هم منطقه
     * نمی‌گیرد: یک شناسه برای همهٔ مکان‌ها. برای هتزنر/آیزا درست است (ایمیجِ
     * سراسری)، ولی آروان برای هر منطقه شناسهٔ جداگانه می‌دهد.
     *
     * نتیجهٔ واقعی (سرویسِ #۹۳، شهریور ۱۴۰۵): سفارشِ منطقهٔ `ir-thr-si1` با
     * شناسهٔ ایمیجِ منطقهٔ دیگری فرستاده شد. آروان **پیامِ ایمیج نداد** —
     * «Requested firewall was not found» گفت و ساعت‌ها ما را دنبالِ فایروال
     * کشاند. درسِ ثابت‌شده: پیامِ خطای این API به منبعِ واقعیِ خطا اشاره
     * نمی‌کند، پس هر ورودی باید **پیش از ارسال** خودمان اعتبارسنجی شود.
     *
     * ⚠️ چرا این‌جا و نه در کاتالوگ: افزودنِ ستونِ منطقه یک مهاجرت است و
     * کاتالوگِ موجود را هم باید دوباره ساخت. این تطبیقِ لحظهٔ تحویل همان
     * نتیجه را بی‌مهاجرت می‌دهد و **خودترمیم** است: هر بار از خودِ منطقه
     * می‌پرسد، پس با تغییرِ شناسه‌ها هم کهنه نمی‌شود.
     *
     * @return string شناسهٔ معتبر در همین منطقه، یا همان ورودی اگر تطبیقی نبود
     */
    private function imageForRegion(string $regionCode, string $imageRef, array $spec = []): string
    {
        if (str_starts_with($imageRef, 'app:')) {
            $id = ArvanApplicationImages::imageId($regionCode, $imageRef);
            if ($id !== null) {
                foreach ($this->regionApplications($regionCode) as $image) {
                    if ($image['provider_ref'] === $imageRef) {
                        if ($spec !== [] && ((int) ($spec['vcpu'] ?? 0) < ArvanApplicationImages::minCpu($image['family'])
                            || (int) ($spec['ram_mb'] ?? 0) < $image['min_ram_mb']
                            || (int) ($spec['disk_gb'] ?? 0) < $image['min_disk_gb'])) {
                            throw new \UnexpectedValueException('Selected application now requires a larger plan.');
                        }
                        return $id;
                    }
                }
            }
            throw new \UnexpectedValueException('Selected application is unavailable in this region.');
        }
        $images = $this->regionImageIndex($regionCode);

        if ($images === []) {
            return $imageRef;                 // نمی‌دانیم؛ همان را بفرست
        }

        // شناسه در همین منطقه معتبر است؟ دست نزن.
        if (isset($images['byId'][$imageRef])) {
            return $imageRef;
        }

        /*
        | معادلِ همین ایمیج در این منطقه: با **برچسب** پیدا می‌شود، چون همان
        | «Ubuntu 24.04» در هر منطقه شناسهٔ دیگری دارد ولی برچسبش یکی است.
        */
        $label = (string) (CloudImage::query()
            ->where('provider', 'arvan')
            ->where('provider_ref', $imageRef)
            ->value('label') ?? '');

        if ($label !== '' && isset($images['byLabel'][mb_strtolower($label)])) {
            return $images['byLabel'][mb_strtolower($label)];
        }

        return $imageRef;
    }

    /**
     * فهرستِ ایمیج‌های یک منطقه، نمایه‌شده بر شناسه و برچسب.
     *
     * ⚠️ `type=distributions` اجباری است: بی‌آن، آروان فقط ایمیج‌های
     * **شخصیِ** آپلودشده را می‌دهد (اغلب صفر) — که یک بار ما را به این
     * نتیجهٔ غلط رساند که «این منطقه ایمیج ندارد».
     *
     * @return array{byId:array<string,bool>,byLabel:array<string,string>,bootstrapFamilies:array<string,?string>}
     */
    private function regionImageIndex(string $regionCode): array
    {
        return Cache::remember(
            'arvan.imgidx.v3.'.$regionCode,
            3600,
            function () use ($regionCode) {
                $r = $this->req('GET', self::ECC.'/regions/'.rawurlencode($regionCode).'/images',
                    [], ['type' => 'distributions']);

                if (! $r['ok']) {
                    return [];
                }

                $byId = [];
                $byLabel = [];
                $bootstrapFamilies = [];

                foreach ((array) $r['data'] as $group) {
                    $children = is_array($group['images'] ?? null) ? $group['images'] : [$group];

                    foreach ($children as $img) {
                        if (! is_array($img)) {
                            continue;
                        }

                        $id = (string) ($img['id'] ?? '');

                        if ($id === '') {
                            continue;
                        }

                        $byId[$id] = true;
                        $family = ArvanLinuxBootstrap::family($group, $img);
                        if ($family === null) {
                            $names = implode(' ', [$group['name'] ?? '', $img['distribution_name'] ?? '', $img['name'] ?? '']);
                            preg_match_all('/\b(rocky|centos|fedora|ubuntu|debian|windows|alpine|mikrotik|almalinux|rhel|freebsd|arch)\b/i', strtolower($names), $hits);
                            if (count(array_unique($hits[1])) === 1 && in_array($hits[1][0], ['rocky', 'centos', 'fedora'], true)) {
                                $family = 'linux-observer';
                            }
                        }
                        // Conflicting duplicate IDs never authorize a Linux script.
                        $bootstrapFamilies[$id] = !array_key_exists($id, $bootstrapFamilies)
                            || $bootstrapFamilies[$id] === $family ? $family : null;
                        $label = mb_strtolower((string) ($img['name'] ?? ''));

                        if ($label !== '' && ! isset($byLabel[$label])) {
                            $byLabel[$label] = $id;
                        }
                    }
                }

                return $byId === [] ? [] : ['byId' => $byId, 'byLabel' => $byLabel, 'bootstrapFamilies' => $bootstrapFamilies];
            }
        );
    }

    public function createServer(array $spec): array
    {
        $fail = ['ref' => null, 'ipv4' => null, 'ipv6' => null, 'root_password' => null, 'status' => 'error'];

        $region = (string) $spec['location_ref'];
        $flavorId = $this->flavorForRegion($region, (string) $spec['plan_ref'], $spec);

        if ($flavorId === null) {
            return ['ok' => false,
                'message' => 'پلنِ سفارش‌شده دیگر در این منطقه عرضه نمی‌شود و جایگزینِ کاملاً هم‌مشخصات پیدا نشد؛ کاتالوگ باید همگام شود.'] + $fail;
        }

        $networkId = $this->publicNetworkId($region);

        if ($networkId === null) {
            return ['ok' => false, 'message' => 'شبکهٔ عمومیِ این منطقه پیدا نشد.'] + $fail;
        }

        // idempotency: نامِ قطعی. اگر از قبل ساخته شده، همان را برگردان.
        try {
            $existing = $this->findByName($region, $spec['name']);
        } catch (\UnexpectedValueException $e) {
            return ['ok' => false, 'transient' => true, 'message' => $e->getMessage()] + $fail;
        }

        if ($existing !== null) {
            return $this->serverToResult($existing, $region);
        }

        /*
        | 🔴 بی‌گروهِ امنیتی، آروان سفارش را رد می‌کند. اگر کشف نشد، **همین‌جا**
        | با پیامِ روشن می‌ایستیم — نه اینکه درخواستِ ناقص بفرستیم و پیامِ گنگِ
        | زنجیره را به مدیر نشان دهیم.
        */
        $securityGroups = $this->securityGroupIds($region);

        if ($securityGroups === []) {
            return ['ok' => false,
                'message' => 'گروهِ امنیتیِ آروان پیدا نشد؛ در پنلِ آروان دستِ‌کم یک firewall بسازید. '
                    .'اگر ساخته‌اید و باز هم این پیام آمد، شناسه‌اش را در '
                    .'«تنظیمات ← زیرساخت ← گروهِ فایروال» بگذارید — یعنی فهرستِ گروه‌ها '
                    .'از این حساب خوانده نمی‌شود.'] + $fail;
        }

        try {
            $resolvedImage = $this->imageForRegion($region, (string) $spec['image_ref'], $spec);
        } catch (\UnexpectedValueException $e) {
            return ['ok' => false, 'transient' => true, 'message' => $e->getMessage()] + $fail;
        }

        $payload = [
            'name' => $spec['name'],
            'flavor_id' => $flavorId,
            // 🔴 ایمیج per-region است — شناسهٔ منطقهٔ دیگر «firewall not found» می‌دهد
            'image_id' => $resolvedImage,
            'network_ids' => [$networkId],
            /*
            | ⚠️ آرایه‌ای از آبجکت‌هاست، نه رشته. نامِ فیلد طبق قرارداد آروان
            | `name` است، ولی مقدارِ آن شناسهٔ گروه است (همان کاری که provider
            | رسمی آروان پس از resolve کردن نام انجام می‌دهد).
            */
            'security_groups' => array_map(fn ($n) => ['name' => $n], $securityGroups),
            'disk_size' => (int) ($spec['disk_gb'] ?? 25),
            'count' => 1,
            'ha_enabled' => false,
        ];

        // Only provider-identified Ubuntu/Debian distribution images receive
        // our fixed source. Customer init_script/user_data fields are ignored.
        $bootstrap = null;
        if (!str_starts_with((string) $spec['image_ref'], 'app:')) {
            $index = $this->regionImageIndex($region);
            $family = $index['bootstrapFamilies'][$resolvedImage] ?? null;
            if (in_array($family, ['ubuntu', 'debian'], true)) {
                try {
                    $bootstrap = ArvanLinuxBootstrap::build($family);
                } catch (\Throwable) {
                    // No create intent or paid request exists yet. A missing
                    // or changed deployment asset must be fixed before buying.
                    return ['ok' => false, 'transient' => true,
                        'message' => 'آماده‌سازی پایش سرور در دسترس نیست؛ تحویل پس از رفع مشکل ادامه می‌یابد.'] + $fail;
                }
                $payload['init_script'] = $bootstrap['script'];
            }
        }

        // Only a regional Linux image and a locally persisted order can issue a reporting key.
        if (isset($spec['labels']['snet-service']) && (isset($bootstrap['script']) || ($family ?? null) === 'linux-observer')) {
            try {
                $payload['init_script'] = ArvanGuestTelemetry::prepend($spec, $bootstrap['script'] ?? '');
                $bootstrap['metadata'] ??= ['version' => 1, 'state' => 'not_requested', 'family' => 'linux-observer',
                    'execution' => 'unknown', 'central_enrollment' => 'not_performed', 'billing' => 'not_performed'];
                $bootstrap['metadata']['source_sha256'] = hash('sha256', $payload['init_script']);
                $bootstrap['metadata']['interface_observer'] = 'requested';
            } catch (\Throwable) {
                return ['ok' => false, 'transient' => true,
                    'message' => 'آماده‌سازی پایش این ماشین انجام نشد. هنوز خریدی ثبت نشده است.'] + $fail;
            }
        }

        // A deterministic name is NOT an idempotency key at Arvan: duplicate
        // names are accepted. Persist intent before the network call. Never
        // expire it or clear it on a timeout, 5xx, malformed success or crash.
        // A unique DB insert also serializes concurrent callers. Database
        // failure deliberately propagates before any billable request.
        $claimed = DB::table('arvan_create_attempts')->insertOrIgnore([
            'operation_key' => hash('sha256', $region.'\0'.(string) $spec['name']),
            'region' => $region,
            'hostname' => (string) $spec['name'],
            'created_at' => now(),
        ]);

        if ($claimed !== 1) {
            return ['ok' => false, 'transient' => true,
                'message' => 'درخواست ساخت قبلاً ثبت شده؛ فقط تطبیق ادامه دارد. تا تعیین تکلیف درخواست قبلی سرور دیگری ساخته نمی‌شود.'] + $fail;
        }

        $r = $this->req('POST', self::ECC.'/regions/'.rawurlencode($region).'/servers', $payload);

        if (! $r['ok']) {
            return ['ok' => false, 'message' => $r['message'],
                // status=0 یعنی اصلاً پاسخ HTTP نگرفتیم؛ 429/5xx نیز خرابیِ
                // گذرای مسیر/زیرساخت‌اند. این علامت به هماهنگ‌کننده می‌گوید
                // سفارشِ پرداخت‌شده را در صف نگه دارد، نه اینکه failed کند و
                // برای همیشه منتظرِ کلیکِ مدیر بماند.
                'transient' => (int) ($r['status'] ?? 0) === 0
                    || (int) ($r['status'] ?? 0) === 429
                    || (int) ($r['status'] ?? 0) >= 500,
                'raw' => [
                    'status' => (int) ($r['status'] ?? 0),
                    'detail' => (string) ($r['raw'] ?? ''),
                    'guest_bootstrap' => $bootstrap['metadata'] ?? null,
                ]] + $fail;
        }

        // پاسخ ممکن است تکِ سرور یا آرایه (count) باشد
        $server = is_array($r['data'][0] ?? null) ? $r['data'][0] : (array) $r['data'];

        if (empty($server['id'])) {
            return ['ok' => false, 'transient' => true,
                'message' => 'پاسخ ساخت فاقد شناسه است؛ فقط تطبیق درخواست قبلی ادامه دارد.'] + $fail;
        }

        $out = $this->serverToResult($server, $region);
        // رمزِ root فقط لحظهٔ ساخت برمی‌گردد
        $out['root_password'] = $this->responsePassword($server);
        // Submitted source is not proof of guest execution, enrollment or charging.
        $out['raw']['guest_bootstrap'] = $bootstrap['metadata'] ?? ['version' => 1,
            'state' => 'not_requested', 'reason' => 'unsupported_or_unverified_image', 'execution' => 'unknown',
            'central_enrollment' => 'not_performed', 'billing' => 'not_performed'];

        return $out;
    }

    /**
     * شناسهٔ flavor آروان per-region و ناپایدار است. ممکن است مشتری با ردیفی
     * سفارش بدهد که تا زمان پرداخت، آروان همان مشخصات را با ID تازه منتشر کرده
     * باشد. پیش از هر خرید، ID را با sizes زنده می‌سنجیم و فقط جایگزینی را
     * می‌پذیریم که هسته، رم، دیسک و نوع CPU آن دقیقاً برابر باشد.
     *
     * اگر مشخصات همراه درخواست نباشد (فراخوان‌های قدیمی/ابزارهای داخلی)، رفتار
     * سازگار قبلی حفظ می‌شود؛ مسیر تولید همیشه مشخصات را می‌فرستد.
     *
     * @param  array<string,mixed>  $spec
     */
    private function flavorForRegion(string $region, string $requested, array $spec): ?string
    {
        $vcpu = (int) ($spec['vcpu'] ?? 0);
        $ram = (int) ($spec['ram_mb'] ?? 0);
        $disk = (int) ($spec['disk_gb'] ?? 0);

        if ($vcpu < 1 || $ram < 1 || $disk < 1) {
            return $requested !== '' ? $requested : null;
        }

        $sizes = array_values(array_filter($this->regionSizes($region), 'is_array'));

        foreach ($sizes as $size) {
            if ((string) ($size['id'] ?? '') === $requested) {
                return $requested;
            }
        }

        $wantedKind = ($spec['cpu_kind'] ?? 'shared') === 'dedicated' ? 'dedicated' : 'shared';
        $matches = [];

        foreach ($sizes as $size) {
            $id = (string) ($size['id'] ?? '');
            $memoryBytes = (int) ($size['memory_in_bytes'] ?? 0);
            $memoryMb = $memoryBytes > 0
                ? (int) round($memoryBytes / 1048576)
                : (int) ($size['memory'] ?? 0) * 1024;
            $diskBytes = (int) ($size['disk_in_bytes'] ?? 0);
            $diskGb = $diskBytes > 0
                ? (int) round($diskBytes / 1073741824)
                : (int) ($size['disk'] ?? 0);
            $kind = str_contains(strtolower((string) ($size['cpu_share'] ?? '')), 'dedicat')
                ? 'dedicated' : 'shared';

            if ($id !== ''
                && (int) ($size['cpu_count'] ?? 0) === $vcpu
                && $memoryMb === $ram
                && $diskGb === $disk
                && $kind === $wantedKind) {
                $matches[] = $id;
            }
        }

        // چند flavor هم‌شکل می‌تواند قیمت/نسل متفاوت داشته باشد. حدس‌زدن میان
        // آن‌ها ریسک خرید محصول دیگری را دارد؛ در ابهام fail-closed می‌کنیم.
        return count($matches) === 1 ? $matches[0] : null;
    }

    private function findByName(string $region, string $name): ?array
    {
        $r = $this->req('GET', self::ECC.'/regions/'.rawurlencode($region).'/servers');

        if (! $r['ok']) {
            throw new \UnexpectedValueException('فهرست سرورها خوانده نشد؛ برای جلوگیری از خرید تکراری ساخت متوقف شد.');
        }

        if (! is_array($r['data']) || ! array_is_list($r['data'])) {
            throw new \UnexpectedValueException('ساختار فهرست سرورها معتبر نیست؛ ساخت متوقف شد.');
        }

        $matches = [];
        foreach ($r['data'] as $s) {
            if (! is_array($s) || empty($s['id']) || ! isset($s['name'])) {
                throw new \UnexpectedValueException('فهرست سرورها ناقص است؛ ساخت متوقف شد.');
            }
            if (is_array($s) && (string) ($s['name'] ?? '') === $name) {
                $matches[] = $s;
            }
        }

        if (count($matches) > 1) {
            throw new \UnexpectedValueException('چند سرور هم‌نام پیدا شد؛ برای تعیین مالکیت و جلوگیری از هزینهٔ اضافه، ساخت متوقف شد.');
        }

        return $matches[0] ?? null;
    }

    /** @return array{ok:bool,message:string,ref:?string,ipv4:?string,ipv6:?string,root_password:?string,status:string} */
    private function serverToResult(array $server, string $region): array
    {
        $id = (string) ($server['id'] ?? '');

        return [
            'ok' => true, 'message' => '',
            // ⚠️ ref را `region:id` می‌کنیم چون آروان **region-محور** است و هر
            // عملیاتِ بعدی (روشن/خاموش/حذف) به کدِ منطقه نیاز دارد، ولی قرارداد
            // فقط یک `$ref` می‌دهد. `split()` بعداً بازش می‌کند.
            'ref' => $id !== '' ? $region.':'.$id : null,
            'ipv4' => $this->firstIp($server),
            'ipv6' => null,
            'root_password' => null,
            'status' => $this->mapStatus((string) ($server['status'] ?? '')),
            'raw' => ['region' => $region],
        ];
    }

    private function firstIp(array $server): ?string
    {
        foreach (['addresses', 'ips', 'ip', 'public_ip'] as $path) {
            $v = data_get($server, $path);

            foreach ((is_array($v) ? Arr::flatten($v) : [$v]) as $ip) {
                if (is_string($ip) && filter_var($ip, FILTER_VALIDATE_IP, FILTER_FLAG_IPV4)) {
                    return $ip;
                }
            }
        }

        return null;
    }

    /**
     * فهرستِ سرورهای همهٔ مناطق.
     *
     * ⚠️ آروان **منطقه‌محور** است و مسیرِ «همهٔ سرورها» ندارد؛ باید منطقه‌به‌منطقه
     * پرسید. پس اگر خواندنِ فهرستِ مناطق شکست بخورد، جوابِ درست «نمی‌دانم» است نه
     * «صفر سرور» — وگرنه گزارشِ سرورِ یتیم می‌گفت همه‌چیز مرتب است، درحالی‌که
     * حتی یک منطقه هم پرسیده نشده.
     *
     * خطای یک منطقهٔ منفرد ولی کلِ گزارش را نمی‌شکند: بقیهٔ مناطق شمرده می‌شوند
     * و منطقهٔ خطادار در پیام می‌آید تا معلوم باشد فهرست ناقص است.
     */
    public function listServers(): array
    {
        if (! $this->isConfigured()) {
            return ['ok' => false, 'message' => 'توکنِ ابرآروان تنظیم نشده.', 'servers' => []];
        }

        $reg = $this->resolveRegions();

        if (! $reg['ok']) {
            $fallback = $this->knownInventoryRegions();

            if ($fallback === []) {
                return ['ok' => false, 'message' => 'فهرستِ مناطقِ آروان دریافت نشد و کاتالوگ محلی هم منطقه‌ای ندارد.', 'servers' => []];
            }

            return $this->inventoryFromRegions($fallback, true);
        }

        return $this->inventoryFromRegions((array) $reg['data']);
    }

    /**
     * Regions that this installation has actually sold or currently manages.
     * These IDs came from earlier successful Arvan catalogue responses and are
     * safer than inventing a global provider route that does not exist.
     */
    private function knownInventoryRegions(): array
    {
        $codes = CloudPlan::query()->where('provider', $this->slug())
            // Retired catalogue regions remain evidence that we once placed
            // resources there.  Dropping them could hide an untracked,
            // billable orphan.  If one cannot be read, inventoryFromRegions()
            // fails the whole snapshot closed and preserves the asset ledger.
            ->whereNotNull('provider_location')->distinct()->pluck('provider_location')->all();

        $instances = CloudInstance::query()->where('provider', $this->slug())
            ->whereNotNull('provider_ref')->get(['provider_ref', 'status', 'meta']);

        foreach ($instances->filter(function (CloudInstance $instance) {
            // Legacy `deleted` rows are not proof of provider absence: the old
            // plain DELETE could leave an Arvan VM SOFT_DELETED and billable.
            // Only exact-resource GET 404 writes this durable verification.
            return $instance->status !== 'deleted'
                || blank(data_get($instance->meta, 'provider_absence_verified_at'));
        }) as $instance) {
            [$region] = $this->split((string) $instance->provider_ref);
            if ($region !== '') {
                $codes[] = $region;
            }
        }

        return collect($codes)->map(fn ($code) => trim((string) $code))
            ->filter()->unique()->sort()->values()
            ->map(fn ($code) => ['code' => $code, 'name' => $code])->all();
    }

    /** @param array<int,mixed> $regions */
    private function inventoryFromRegions(array $regions, bool $fallback = false): array
    {
        $servers = [];
        $failed = [];

        // ⚠️ عمداً `creatableRegions()` نیست. آن فیلتر برای **ساختِ** سرور است و
        // منطقهٔ غیرقابلِ‌ساخت و دیتاسنترِ آلمان را کنار می‌گذارد. برای **شمردنِ**
        // سرورهای موجود، همان کنار گذاشتن یعنی سروری که هنوز پولش را می‌دهیم از
        // گزارش غیب می‌شود — و گزارشِ ناقصِ یتیم از نبودِ گزارش بدتر است.
        foreach ($regions as $region) {
            $code = is_array($region) ? (string) ($region['code'] ?? '') : '';

            if ($code === '') {
                continue;
            }

            $r = $this->req('GET', self::ECC.'/regions/'.rawurlencode($code).'/servers');

            if (! $r['ok']) {
                $failed[] = $code;

                continue;
            }

            foreach ((array) $r['data'] as $s) {
                if (! is_array($s)) {
                    continue;
                }

                $id = (string) ($s['id'] ?? '');

                if ($id === '') {
                    continue;
                }

                $servers[] = [
                    // همان رمزگذاریِ `region:id` که بقیهٔ متدها انتظار دارند —
                    // وگرنه شناسه‌ای تحویل می‌دادیم که هیچ عملیاتی رویش کار نمی‌کند.
                    'ref' => $code.':'.$id,
                    'name' => (string) ($s['name'] ?? $id),
                    'status' => $this->mapStatus((string) ($s['status'] ?? '')),
                    'ipv4' => $this->firstIp($s),
                    'ipv6' => null,
                    'plan' => data_get($s, 'flavor.name') ?? data_get($s, 'flavor_id'),
                    'location' => (string) ($region['name'] ?? $code),
                    'created' => $s['created_at'] ?? $s['created'] ?? null,
                ];
            }
        }

        $message = $failed === [] ? '' : 'فهرستِ این مناطق خوانده نشد: '.implode('، ', $failed);

        return [
            // A partial inventory must be atomic-failure.  FleetScanner then
            // preserves every existing Arvan row instead of falsely declaring
            // machines in the failed region missing/orphaned.
            'ok' => $failed === [],
            // CloudInventory intentionally treats every non-empty message as
            // an incomplete snapshot.  A fully-read local-region fallback is
            // degraded catalogue discovery, not an inventory error.
            'message' => $message,
            'servers' => $servers,
            'meta' => [
                'catalog_degraded' => $fallback && $failed === [],
                'region_source' => $fallback ? 'local-catalog' : 'provider-discovery',
            ],
        ];
    }

    private function mapStatus(string $s): string
    {
        return match (strtolower($s)) {
            'active', 'running', 'rescue' => 'running',
            'shutoff', 'stopped', 'paused', 'suspended' => 'off',
            'build', 'building', 'rebuild', 'creating', 'installing' => 'building',
            'deleted', 'deleting' => 'deleted',
            default => 'unknown',
        };
    }

    /**
     * ⚠️ آروان region-محور است: هر عملیات به کدِ منطقه نیاز دارد، ولی ما فقط
     * شناسهٔ سرور را داریم. منطقه را در `provider_location`ِ نمونه نگه داشته‌ایم
     * و از آن‌جا می‌آید — ولی امضای قرارداد فقط `$ref` می‌دهد. پس شناسه را
     * `region:id` رمزگذاری می‌کنیم تا هر متد بتواند بازش کند.
     */
    private function split(string $ref): array
    {
        return str_contains($ref, ':') ? explode(':', $ref, 2) : ['', $ref];
    }

    public function serverStatus(string $ref): array
    {
        [$region, $id] = $this->split($ref);
        $none = ['ipv4' => null, 'ipv6' => null, 'traffic_used_gb' => null];

        if ($region === '') {
            return ['ok' => false, 'message' => 'منطقهٔ سرور نامشخص است.', 'status' => 'unknown'] + $none;
        }

        $r = $this->req('GET', self::ECC.'/regions/'.rawurlencode($region).'/servers/'.rawurlencode($id));

        if (! $r['ok']) {
            return ['ok' => false, 'message' => $r['message'], 'status' => 'unknown'] + $none;
        }

        $s = (array) $r['data'];

        return [
            'ok' => true, 'message' => '',
            'status' => $this->mapStatus((string) ($s['status'] ?? '')),
            // Stop receipts require identity from the detail body, not merely the requested URL.
            'provider_ref' => ($s['id'] ?? null) === $id ? $ref : null,
            'confirmed_power_off' => in_array(strtolower((string) ($s['status'] ?? '')), ['shutoff', 'stopped'], true),
            // Internal reconciliation evidence only. No raw detail, credentials or provider messages.
            'in_rescue' => strtolower((string) ($s['status'] ?? '')) === 'rescue',
            'image_id' => is_string($s['image']['id'] ?? null) ? $s['image']['id'] : null,
            'task_busy' => filled($s['task_state'] ?? null),
            'has_key' => filled($s['key_name'] ?? null),
            'backup_enabled' => is_bool($s['backup_enabled'] ?? null) ? $s['backup_enabled'] : null,
            'ha_enabled' => is_bool($s['ha_enabled'] ?? null) ? $s['ha_enabled'] : null,
            'task_failed' => filled($s['error'] ?? null) || in_array(strtolower((string) ($s['status'] ?? '')), ['error', 'failed'], true),
            'ipv4' => $this->firstIp($s),
            'ipv6' => null,
            'traffic_used_gb' => null,
        ];
    }

    /** Bounded read-only firewall evidence. Raw server bodies and credentials never leave this method. */
    public function inspectFirewall(string $ref): array
    {
        $base = ['check' => 'cloud_firewall', 'source' => 'provider_api', 'at' => time(),
            'result' => 'unavailable', 'repairs_performed' => false];
        [$region, $id] = $this->split($ref);
        if ($region === '' || $id === '') { return $base; }
        $prefix = self::ECC.'/regions/'.rawurlencode($region);
        $server = $this->req('GET', $prefix.'/servers/'.rawurlencode($id));
        // The legacy /securities response can omit rules created by the current panel.
        // Read the same v2 list/details endpoints as the panel, then project only rules.
        $firewallPrefix = '/ecc/v2/firewall/'.rawurlencode($region);
        $groups = $this->req('GET', $firewallPrefix.'/list');
        $s = $server['data'] ?? null; $rows = $groups['data'] ?? null;
        if (! ($server['ok'] ?? false) || ! ($groups['ok'] ?? false)
            || ! is_array($s) || ($s['id'] ?? null) !== $id
            || ! is_array($rows) || ! array_is_list($rows)
            || ! is_array($s['security_groups'] ?? null) || ! array_is_list($s['security_groups'])
            || count($s['security_groups']) < 1 || count($s['security_groups']) > 8) { return $base; }
        $rules = []; $seen = []; $shared = false;
        $coverage = ['ingress' => ['IPv4' => ['tcp' => false, 'udp' => false], 'IPv6' => ['tcp' => false, 'udp' => false]],
            'egress' => ['IPv4' => ['tcp' => false, 'udp' => false], 'IPv6' => ['tcp' => false, 'udp' => false]]];
        foreach ($s['security_groups'] as $attached) {
            $groupId = is_array($attached) ? ($attached['id'] ?? null) : null;
            if (! is_string($groupId) || $groupId === '' || isset($seen[$groupId])) { return $base; }
            $matches = array_values(array_filter($rows, fn ($g) => is_array($g) && ($g['id'] ?? null) === $groupId));
            if (count($matches) !== 1) { return $base; }
            $details = $this->req('GET', $firewallPrefix.'/details/'.rawurlencode($groupId));
            $groupRules = $details['data'] ?? null;
            if (! ($details['ok'] ?? false) || ! is_array($groupRules)
                || ! array_is_list($groupRules) || count($rules) + count($groupRules) > 64) { return $base; }
            $seen[$groupId] = true;
            if (is_int($matches[0]['instances'] ?? null) && $matches[0]['instances'] > 1) { $shared = true; }
            foreach ($groupRules as $raw) {
                if (! is_array($raw) || count(array_intersect(['type', 'version', 'protocol', 'src_dest', 'port_start', 'port_end'], array_keys($raw))) !== 6) { return $base; }
                $r = ['direction' => $raw['type'], 'ether_type' => $raw['version'],
                    'protocol' => $raw['protocol'], 'ip' => $raw['src_dest'],
                    'port_start' => $raw['port_start'], 'port_end' => $raw['port_end']];
                if (! is_array($r) || ! in_array($r['direction'] ?? null, ['ingress', 'egress'], true)
                    || ! in_array($r['ether_type'] ?? null, ['IPv4', 'IPv6'], true)
                    || ! in_array($r['protocol'] ?? null, ['', 'tcp', 'udp', 'icmp', 'ipv6-icmp'], true)
                    || ! is_string($r['ip'] ?? null) || strlen($r['ip']) > 64
                    || ! array_key_exists('port_start', $r) || ! array_key_exists('port_end', $r)) { return $base; }
                foreach (['port_start', 'port_end'] as $port) {
                    if ($r[$port] !== null && (! is_int($r[$port]) || $r[$port] < 0 || $r[$port] > 65535)) { return $base; }
                }
                if (($r['port_start'] === null) !== ($r['port_end'] === null)
                    || ($r['port_start'] !== null && $r['port_start'] > $r['port_end'])) { return $base; }
                // Match the current panel's display: blank protocol is TCP,UDP;
                // zero/zero means every port, not a closed or missing UDP rule.
                $allPorts = in_array($r['port_start'], [null, 0], true) && in_array($r['port_end'], [null, 0], true);
                $fullRange = $r['port_start'] === 1 && $r['port_end'] === 65535;
                $anyAddress = in_array($r['ip'], ['', $r['ether_type'] === 'IPv4' ? '0.0.0.0/0' : '::/0'], true);
                if ($anyAddress && ($allPorts || $fullRange)) {
                    foreach (['tcp', 'udp'] as $protocol) {
                        if ($r['protocol'] === '' || $r['protocol'] === $protocol) { $coverage[$r['direction']][$r['ether_type']][$protocol] = true; }
                    }
                }
                $rules[] = $r + ['protocol_display' => $r['protocol'] === '' ? 'TCP,UDP' : strtoupper($r['protocol']),
                    'port_scope' => $allPorts || $fullRange ? 'all' : 'range', 'address_scope' => $anyAddress ? 'any' : 'restricted'];
            }
        }
        return array_replace($base, ['result' => 'verified', 'attached_group_count' => count($seen),
            'other_attached_servers_observed' => $shared, 'rules' => $rules,
            'all_tcp_udp_ports' => array_map(fn ($families) => array_map(fn ($p) => $p['tcp'] && $p['udp'], $families), $coverage),
            'scope' => 'attached_infrastructure_firewall_rules_only', 'guest_firewall_tested' => false,
            'packet_delivery_tested' => false]);
    }

    private function responsePassword(array $server): ?string
    {
        $password = $server['password'] ?? null;

        return is_string($password) && trim($password) !== '' && strlen($password) <= 4096
            && ! preg_match('/[\x00-\x1f\x7f]/', $password) ? $password : null;
    }

    public function power(string $ref, string $action): array
    {
        [$region, $id] = $this->split($ref);

        $path = match ($action) {
            'on' => 'power-on',
            'off', 'shutdown' => 'power-off',
            'reboot', 'reset' => 'reboot',
            default => null,
        };

        if ($path === null || $region === '') {
            return ['ok' => false, 'message' => 'عملیاتِ نامعتبر.'];
        }

        $energizes = in_array($action, ['on', 'reboot', 'reset'], true);
        if ($energizes && ! app(ArvanTrafficCreditGuard::class)->allowPower($ref)) {
            return ['ok' => false, 'message' => __('panel.cloud_suspended')];
        }
        $r = $this->req('POST', self::ECC.'/regions/'.rawurlencode($region).'/servers/'.rawurlencode($id).'/'.$path);
        if ($energizes) {
            app(ArvanTrafficCreditGuard::class)->rearmAfterPower($ref);
        }

        return ['ok' => $r['ok'], 'message' => $r['ok'] ? '' : $r['message']];
    }

    public function rebuild(string $ref, string $imageRef, ?string $password = null): array
    {
        if (! self::validImageId($imageRef)) {
            return ['ok' => false, 'message' => __('ui.cx_os_na'), 'root_password' => null];
        }

        return $this->serverAction($ref, 'rebuild', ['image_id' => $imageRef]);
    }

    /** Native rescue enters/exits with a reboot. There is no separate password to expose. */
    public function rescueMode(string $ref, bool $enter): array
    {
        return $this->serverAction($ref, $enter ? 'rescue' : 'unrescue');
    }

    private function serverAction(string $ref, string $action, array $payload = []): array
    {
        [$region, $id] = $this->split($ref);
        $failure = ['ok' => false, 'message' => __('ui.cx_op_na'), 'root_password' => null];
        if (! preg_match('/\Air-[a-z0-9]+-[a-z0-9]+\z/', $region) || ! self::validImageId($id)
            || ! app(ArvanTrafficCreditGuard::class)->allowPower($ref)) {
            return $failure;
        }
        try {
            $r = $this->req('POST', self::ECC.'/regions/'.$region.'/servers/'.$id.'/'.$action, $payload);
        } finally {
            app(ArvanTrafficCreditGuard::class)->rearmAfterPower($ref);
        }
        $data = $r['data'];
        if (! $r['ok'] || ! ($r['json_valid'] ?? false) || ! is_array($data)
            || ! in_array($r['status'], [200, 202], true)
            || (isset($data['id']) && $data['id'] !== $id)
            || filled($data['error'] ?? null) || filled($data['errors'] ?? null)) {
            // A lost response, unexpected 2xx or overload is never permission to retry a destructive action.
            return $failure + ['uncertain' => ! in_array($r['status'], [400, 401, 403, 404, 405, 422], true)];
        }

        return ['ok' => true, 'message' => '',
            'root_password' => $action === 'rebuild' && ($data['id'] ?? null) === $id ? $this->responsePassword($data) : null,
            'transition_seen' => strtolower((string) ($data['status'] ?? '')) === 'rebuild'];
    }

    public function resetPassword(string $ref): array
    {
        [$region, $id] = $this->split($ref);
        $r = $this->req('POST', self::ECC.'/regions/'.rawurlencode($region).'/servers/'.rawurlencode($id).'/reset-root-password');
        $data = is_array($r['data']) ? $r['data'] : [];
        $ok = $r['ok'] && ($r['json_valid'] ?? false) && (! isset($data['id']) || $data['id'] === $id);

        return ['ok' => $ok, 'message' => $ok ? '' : __('ui.cx_op_na'),
            'root_password' => $ok ? $this->responsePassword($data) : null,
            'uncertain' => ! $ok && ! in_array($r['status'], [400, 401, 403, 404, 405, 422], true)];
    }

    public function console(string $ref): array
    {
        [$region, $id] = $this->split($ref);

        if ($region === '' || $id === '') {
            return ['ok' => false, 'message' => 'شناسهٔ کنسول معتبر نیست.', 'url' => null, 'password' => null];
        }

        // API رسمی IaaS یک نشانیِ کوتاه‌عمرِ noVNC می‌دهد. خود URL مانند رمز
        // دسترسی است؛ تنها پس از بررسی مالکیت، در redirect خصوصی استفاده
        // می‌شود و نباید در لاگ یا HTML اولیه ثبت شود.
        $r = $this->req('GET', self::ECC.'/regions/'.rawurlencode($region).'/servers/'.rawurlencode($id).'/vnc');
        $url = $r['ok'] ? (string) data_get($r['data'], 'url', '') : '';
        $parts = parse_url($url);
        $host = strtolower((string) ($parts['host'] ?? ''));

        // پاسخ API نباید بتواند مشتری را به یک میزبان دلخواه بفرستد. کنسول
        // فعلی آروان فقط روی همین host و مسیر همان منطقه مجاز است.
        $allowed = $host === 'console.arvaniaas.ir'
            && ! isset($parts['user']) && ! isset($parts['pass'])
            && ! isset($parts['port'])
            && ($parts['path'] ?? '') === '/'.$region.'/vnc_lite.html';
        parse_str((string) ($parts['query'] ?? ''), $query);
        $token = $query['token'] ?? null;

        if (! $r['ok'] || ! str_starts_with($url, 'https://') || ! $allowed || ! is_string($token) || $token === '') {
            return [
                'ok' => false,
                'message' => $r['ok'] ? 'نشانیِ امنِ کنسول دریافت نشد.' : $r['message'],
                'url' => null,
                'password' => null,
            ];
        }

        // The broker, not the browser, exchanges this short-lived provider token.
        $consoleUrl = 'https://'.$host.$parts['path'].'?'
            .http_build_query(['token' => $token], '', '&', PHP_QUERY_RFC3986);

        return ['ok' => true, 'message' => '', 'url' => $consoleUrl, 'password' => null, 'transport' => 'external'];
    }

    /** Only recent activity codes, UTC timestamps and explicit outcomes. Never forward provider messages. */
    public function customerActivity(string $ref): array
    {
        [$region, $id] = $this->split($ref);
        if (! preg_match('/\Air-[a-z0-9]+-[a-z0-9]+\z/', $region) || ! self::validImageId($id)) { return []; }
        $r = $this->req('GET', self::ECC.'/regions/'.$region.'/servers/'.$id.'/actions', [], [], 5);
        if (! $r['ok'] || ! ($r['data_is_list'] ?? false)) { return []; }
        $rows = [];
        foreach (array_slice($r['data'], 0, 100) as $row) {
            $code = $row['action'] ?? null;
            $time = $row['start_time'] ?? null;
            if (! is_string($code) || ! preg_match('/\A[a-zA-Z][a-zA-Z0-9_.-]{0,47}\z/', $code)
                || ! is_string($time) || ! preg_match('/^\d{4}-\d{2}-\d{2}[T ][0-9:.+Z-]{5,32}$/D', $time)
                || ! ($at = strtotime($time))) { continue; }
            $rows[] = ['action' => strtolower($code), 'start_time' => gmdate('Y-m-d\TH:i:s\Z', $at),
                'success' => is_bool($row['success'] ?? null) ? $row['success'] : match (strtolower((string) ($row['message'] ?? ''))) {
                    'success', 'successful' => true, 'failed', 'failure', 'error' => false, default => null,
                }];
        }
        usort($rows, fn ($a, $b) => $b['start_time'] <=> $a['start_time']);
        return array_slice($rows, 0, 20);
    }

    public function metrics(string $ref, string $window = '24h'): array
    {
        [$region, $id] = $this->split($ref);
        $none = ['ok' => false, 'message' => '', 'series' => []];
        if (! preg_match('/\Air-[a-z0-9]+-[a-z0-9]+\z/', $region) || ! self::validImageId($id)
            || ! in_array($window, ['1h', '24h', '7d', '30d'], true)) {
            return $none;
        }
        $r = $this->req('GET', self::ECC.'/regions/'.$region.'/reports/'.$id, [], ['period' => $window === '24h' ? '1d' : $window], 7);
        $cpu = $r['ok'] ? data_get($r, 'data.charts.cpu') : null;
        if (! is_array($cpu) || ! is_array($cpu['categories'] ?? null)
            || ! is_array($cpu['series'] ?? null) || count($cpu['series']) !== 1) {
            return $none;
        }
        $values = $cpu['series'][0]['data'] ?? null;
        if (! is_array($values) || count($values) !== count($cpu['categories']) || count($values) > 10000) {
            return $none;
        }
        $points = [];
        foreach ($values as $i => $value) {
            $time = $cpu['categories'][$i] ?? null;
            if (! is_numeric($value) || ! is_finite((float) $value) || $value < 0 || $value > 100
                || (! is_string($time) && ! is_int($time))) {
                continue;
            }
            if (preg_match('/^\d{10}(?:\d{3})?$/D', (string) $time)) {
                $at = (int) substr((string) $time, 0, 10);
            } elseif (preg_match('/^\d{4}-\d{2}-\d{2}[T ][0-9:.+Z-]{5,32}$/D', (string) $time)) {
                $at = strtotime((string) $time);
            } else {
                continue;
            }
            if ($at !== false && $at > 0) { $points[] = [$at, (float) $value]; }
        }
        return $points ? ['ok' => true, 'message' => '', 'series' => ['cpu' => $points]] : $none;
    }

    public function resize(string $ref, string $planRef, bool $upgradeDisk = true): array
    {
        [$region, $id] = $this->split($ref);

        $r = $this->req('POST', self::ECC.'/regions/'.rawurlencode($region).'/servers/'.rawurlencode($id).'/resize', [
            'flavor_id' => $planRef,
        ]);

        return ['ok' => $r['ok'], 'message' => $r['ok'] ? '' : $r['message']];
    }

    public function deleteServer(string $ref): array
    {
        [$region, $id] = $this->split($ref);

        if ($region === '' || $id === '') {
            return ['ok' => false, 'message' => 'شناسهٔ سرور برای حذف معتبر نیست.'];
        }

        $path = self::ECC.'/regions/'.rawurlencode($region).'/servers/'.rawurlencode($id);

        /*
        | Arvan documents forceDelete as a provider-specific query parameter.
        | A plain DELETE can leave the resource in SOFT_DELETED, which is not
        | proof that its disk stopped billing.  Do not spread this flag to the
        | common cloud contract: the other providers have different deletion
        | semantics and must keep their existing requests unchanged.
        */
        $r = $this->req('DELETE', $path.'?forceDelete=true');

        if (! $r['ok'] && $r['status'] !== 404) {
            return ['ok' => false, 'message' => $r['message']];
        }

        // Neither a successful mutation nor DELETE's own 404 proves that the
        // exact resource (and its billable disk) is gone.  Arvan can answer a
        // retrying DELETE with 404 while the detail endpoint still exposes a
        // SOFT_DELETED record, so every non-rejected attempt is verified here.
        $check = $this->req('GET', $path);

        if (! $check['ok'] && $check['status'] === 404) {
            // Arvan documents this 404 as "server or region not found".  A
            // misspelled/retired region therefore cannot prove that billing
            // stopped.  Require a readable inventory for the same region and
            // verify that the exact id is absent there as well.
            $inventory = $this->req('GET', self::ECC.'/regions/'.rawurlencode($region).'/servers');
            $inventoryRows = $inventory['data'];
            $validInventory = $inventory['ok']
                && $inventory['status'] === 200
                && ($inventory['json_valid'] ?? false) === true
                && ($inventory['data_present'] ?? false) === true
                && ($inventory['data_is_list'] ?? false) === true
                && is_array($inventoryRows)
                && array_is_list($inventoryRows)
                && collect($inventoryRows)->every(fn ($server) => is_array($server)
                    && is_string($server['id'] ?? null)
                    && trim($server['id']) !== '');

            if (! $validInventory) {
                return [
                    'ok' => false,
                    'message' => 'جزئیات سرور پیدا نشد، اما فهرست همان منطقه برای تأیید حذف قابل خواندن نبود: '
                        .($inventory['message'] ?: 'پاسخ موجودی معتبر نبود.'),
                ];
            }

            $stillListed = collect($inventoryRows)->contains(fn ($server) => (string) $server['id'] === $id);

            if ($stillListed) {
                return ['ok' => false, 'message' => 'جزئیات سرور 404 است، اما شناسه هنوز در فهرست همان منطقه وجود دارد.'];
            }

            return ['ok' => true, 'message' => ''];
        }

        $detailStatus = strtoupper((string) data_get($check['data'], 'status', ''));

        if ($check['ok'] && ($r['ok'] || $detailStatus === 'SOFT_DELETED')) {
            return [
                'ok' => false,
                'pending' => true,
                'message' => 'حذف اجباری در زیرساخت پذیرفته شده ولی هنوز نهایی نشده است.',
            ];
        }

        return [
            'ok' => false,
            'message' => $check['ok']
                ? 'DELETE حذف قطعی را تأیید نکرد و منبع هنوز در جزئیات زیرساخت وجود دارد.'
                : 'پس از درخواست حذف اجباری، نبودن سرور قابل تأیید نبود: '.$check['message'],
        ];
    }
}
