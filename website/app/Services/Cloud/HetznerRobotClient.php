<?php

namespace App\Services\Cloud;

use App\Models\Setting;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;

/**
 * زیرساختِ ۷ — Hetzner Robot (سرورِ اختصاصی/برمتال + مزایده + GPU اختصاصی).
 *
 * ═══ چرا این درایور جدا از HetznerClient است ═══
 *
 * Hetzner دو دنیای کاملاً جدا دارد: «Cloud» (VPS، توکنِ Bearer، api.hetzner.cloud)
 * که HetznerClient پوشش می‌دهد، و «Robot» (سرورِ فیزیکی، Basic Auth با کاربرِ
 * جداگانهٔ webservice، robot-ws.your-server.de). توکنِ یکی روی دیگری کار
 * نمی‌کند و کاربرِ Robot را مدیر باید در پنلِ Robot (تنظیمات ← Webservice)
 * جداگانه بسازد.
 *
 * EX/AX/Auction and legacy products retain manual procurement. The reviewed
 * physical GPU family has a separate paid-order journal (RobotGpuOrders).
 *
 * ═══ درجهٔ اطمینانِ نگاشت ═══
 *
 * مسیرها از داکیومنتِ رسمیِ Robot webservice اند، ولی مثل زیرساختِ ۲ نمونهٔ
 * کاملِ JSON در دست نبود؛ پس پارس **استنتاجی و دفاعی** است: پوشش‌دهنده
 * (`product`/`server_product`/…) هرچه باشد باز می‌شود، هر مقدار از چند کلیدِ
 * ممکن خوانده می‌شود، و ردیفِ ناقص **رد** می‌شود نه ذخیره با صفر.
 * `rawProbe()` برای دقیق‌کردنِ نگاشت با پاسخِ واقعی است (/admin/cloud/probe).
 *
 * ═══ سه قاعدهٔ پولیِ این کاتالوگ ═══
 *
 * ۱) 🔴 **APIِ Robot تعدادِ هسته نمی‌دهد** — فقط مدلِ CPU. جدولِ CPU_CORES
 *    مدل را به هسته نگاشت می‌کند؛ مدلِ ناشناخته ردیفش **رد و شمارش** می‌شود
 *    (در پیامِ سینک دیده می‌شود تا مدیر جدول را کامل کند). حدسِ هسته یعنی
 *    اسلاگ و گروه‌بندی و قاعدهٔ حذفِ مغلوب همه روی عددِ غلط بنشینند.
 * ۲) 🔴 **محصولِ دارای هزینهٔ نصب رد می‌شود.** مدلِ قیمتیِ cloud_plans جایی
 *    برای setup fee ندارد؛ فروختنِ سرورِ ۷۹یورو-نصب با قیمتِ بی‌نصب یعنی
 *    ضررِ قطعیِ ماهِ اول — خطِ قرمز. مزایده و GEX131 عمدتاً بی‌نصب‌اند.
 * ۳) کارمزدِ انتقالِ ارز با کلیدِ **hetzner** حساب می‌شود (همان حساب و همان
 *    مسیرِ پرداختِ Cloud است، پس همان سربار).
 */
class HetznerRobotClient implements CloudProvider
{
    use RobotCpuTransport;

    private const BASE = 'https://robot-ws.your-server.de';

    /** Narrow, read-only catalogue lookup. Never accept arbitrary supplier paths. */
    public function auctionRead(string $path): ?array
    {
        if (!preg_match('~\A/order/(?:currency|server_market/product(?:/[1-9][0-9]{0,17})?|server/product(?:/(?:AX|EX|SX)[0-9]{2,4}(?:-[1-9][0-9]?)?)?)\z~D', $path)) {
            return null;
        }
        $r = $this->req('GET', $path);
        return $r['status'] === 200 && is_array($r['body']) ? $r['body'] : null;
    }

    /**
     * دیتاسنترِ Robot → کدِ مکانِ ما (قاعدهٔ «کشور-شهر»، ممیزی ۷).
     * `FSN1-DC5` هم با پیشوندش به `FSN1` می‌رسد.
     */
    public const DC_MAP = [
        'FSN1' => ['code' => 'de-falkenstein', 'country' => 'DE', 'city' => 'Falkenstein'],
        'NBG1' => ['code' => 'de-nuremberg',   'country' => 'DE', 'city' => 'Nuremberg'],
        'HEL1' => ['code' => 'fi-helsinki',    'country' => 'FI', 'city' => 'Helsinki'],
    ];

    /**
     * مدلِ CPU → هستهٔ فیزیکی. کلیدها زیررشتهٔ نرمال‌شده (حروفِ کوچک).
     *
     * ⚠️ ناقص‌بودنش «خرابی» نیست: مدلِ جاافتاده رد و در پیامِ سینک اعلام
     * می‌شود. کامل‌کردنش یک ردیفِ این جدول است، نه یک باگ‌فیکس.
     */
    public const CPU_CORES = [
        // Intel Core
        'i7-2600' => 4, 'i7-3770' => 4, 'i7-4770' => 4, 'i7-6700' => 4, 'i7-7700' => 4,
        'i7-8700' => 6, 'i9-9900k' => 8, 'i9-12900k' => 16, 'i9-13900' => 24, 'i5-13500' => 14,
        'i5-12500' => 6,
        // Intel Xeon
        'e3-1246' => 4, 'e3-1270' => 4, 'e3-1271' => 4, 'e3-1275' => 4, 'e5-1650' => 6,
        'e-2176g' => 6, 'e-2276g' => 6,
        'w-2145' => 8, 'w-2295' => 18, 'gold 5412u' => 24,
        // AMD Ryzen / EPYC / Threadripper
        'ryzen 5 3600' => 6, 'ryzen 7 1700x' => 8, 'ryzen 7 3700x' => 8, 'ryzen 7 7700' => 8,
        'ryzen 7 pro 8700ge' => 8, 'ryzen 5 pro 8600ge' => 6,
        /*
        | ⚠️ نسخهٔ **PRO** کلیدِ خودش را می‌خواهد. تطبیق زیررشته‌ای است، و
        | «amd ryzen 7 pro 1700x» شاملِ «ryzen 7 1700x» **نیست** — واژهٔ `pro`
        | وسط می‌افتد. نتیجه‌اش این بود که `cloud:sync` یک سرورِ کاملاً سالم را
        | «CPUِ ناشناخته» رد کرد و آن ردیف اصلاً فروختنی نشد.
        |
        | یعنی هر مدلی که هتزنر با پسوندِ PRO بیاورد، تا وقتی این‌جا اضافه
        | نشود بی‌صدا از کاتالوگ می‌افتد. (Ryzen 7 PRO 1700X = ۸ هسته/۱۶ رشته.)
        */
        'ryzen 7 pro 1700x' => 8,
        // Intel Core Ultra (Arrow Lake) — خطِ EX63
        'core ultra 7 265' => 20,
        'ryzen 9 3900' => 12, 'ryzen 9 5950x' => 16, 'ryzen 9 7950x3d' => 16, 'ryzen 9 9950x' => 16,
        'threadripper 2950x' => 16,
        'epyc 7401p' => 24, 'epyc 7502p' => 32, 'epyc 9454p' => 48,
    ];

    /**
     * مشخصاتِ سخت‌افزاریِ خطِ GEX — ثابتِ کارخانه، در API نیست.
     * (منبع: صفحهٔ محصولِ رسمی، شهریور ۱۴۰۵.)
     */
    public const GEX_SPECS = [
        'GEX44'  => ['vcpu' => 14, 'ram_mb' => 65536,  'disk_gb' => 3840, 'gpu_model' => 'RTX 4000 SFF Ada',        'gpu_vram_mb' => 20480],
        'GEX131' => ['vcpu' => 24, 'ram_mb' => 262144, 'disk_gb' => 3840, 'gpu_model' => 'RTX PRO 6000 Blackwell', 'gpu_vram_mb' => 98304],
        'GEX130' => ['vcpu' => 24, 'ram_mb' => 131072, 'disk_gb' => 3840, 'gpu_model' => 'RTX 6000 Ada',           'gpu_vram_mb' => 49152],
    ];

    public function slug(): string
    {
        return 'hetzner-robot';
    }

    private function user(): ?string
    {
        return Setting::getSecret('hetzner_robot_user');
    }

    private function pass(): ?string
    {
        return Setting::getSecret('hetzner_robot_pass');
    }

    public function isConfigured(): bool
    {
        return filled($this->user()) && filled($this->pass());
    }

    public function accountFingerprint(): string
    {
        // Credential rotation within the same Robot webservice user must not
        // strand an already paid order. A different user requires review.
        return hash_hmac('sha256', (string) $this->user(), (string) config('app.key'));
    }

    public function capabilities(): array
    {
        return [
            'console'        => false,
            'rebuild'        => false,  // نصبِ دوباره از Robot ممکن است ولی داده‌پاک‌کن است؛ فاز ۱ نه
            'resize'         => false,  // سخت‌افزارِ فیزیکی resize ندارد
            'metrics'        => false,
            'reset_password' => false,
            'ipv6'           => false,
            // Legacy manual-delivery products keep their existing capability.
            // The reviewed GPU order path verifies its own selected public key.
            'ssh_key'        => false,
            // IPِ اضافه از پنلِ Robot **دستی** سفارش داده می‌شود — مثل خودِ
            // سرور؛ true یعنی افزودنی در فروشگاه پرسیده و در description/صفِ
            // دستی ثبت می‌شود تا مدیر هنگامِ تحویل سفارشش دهد.
            'extra_ip'       => true,
        ];
    }

    /** @return array{ok:bool,status:int,body:mixed,message:string} */
    private function req(string $method, string $path, array $payload = []): array
    {
        // Serialize background reads sharing the Robot login. Never replay an order,
        // reset, cancellation or any other mutation as part of inventory recovery.
        if ($method !== 'GET' || ! in_array($path, [
            '/server', '/order/server/product', '/order/server_market/product', '/order/currency',
        ], true)) {
            return $this->sendRequest($method, $path, $payload);
        }

        $key = 'robot:catalog-inventory:'.$this->accountFingerprint();
        try {
            return Cache::lock($key.':read', 45)->block(4, function () use ($key, $method, $path, $payload) {
                if (Cache::has($key.':denied')) {
                    return ['ok' => false, 'status' => 401, 'body' => null,
                        'message' => 'Robot HTTP 401 — وقفهٔ حفاظتی فعال است. درخواست تازه ارسال نشد.'];
                }
                $result = $this->sendRequest($method, $path, $payload);
                if ($result['status'] === 401) {
                    Cache::put($key.':denied', true, 15 * 60);
                }
                return $result;
            });
        } catch (\Illuminate\Contracts\Cache\LockTimeoutException) {
            return ['ok' => false, 'status' => 0, 'body' => null,
                'message' => 'Robot inventory read busy'];
        }
    }

    private function sendRequest(string $method, string $path, array $payload): array
    {
        if (! $this->isConfigured()) {
            return ['ok' => false, 'status' => 0, 'body' => null, 'message' => 'کاربرِ webserviceِ زیرساختِ ۷ تنظیم نشده است.'];
        }

        try {
            $req = Http::withBasicAuth((string) $this->user(), (string) $this->pass())
                ->acceptJson()->asForm()->timeout(30);

            $req->withoutRedirecting();
            $res = strtoupper($method) === 'GET'
                ? $req->get(self::BASE.$path, $payload)
                : $req->post(self::BASE.$path, $payload);
        } catch (\Throwable $e) {
            return ['ok' => false, 'status' => 0, 'body' => null, 'message' => 'خطای شبکه: '.$e->getMessage()];
        }

        $json = $res->json();

        if ($res->successful() && $path === '/server'
            && ($res->status() !== 200 || ! str_starts_with(ltrim($res->body()), '['))) {
            return ['ok' => false, 'status' => $res->status(), 'body' => null, 'message' => 'Robot incomplete inventory'];
        }

        if ($res->successful()) {
            return ['ok' => true, 'status' => $res->status(), 'body' => $json, 'message' => ''];
        }

        // Robot خطا را در {error:{status,code,message}} می‌دهد
        $msg = is_array($json) ? (string) ($json['error']['message'] ?? 'خطای نامشخص') : 'خطای نامشخص';

        if ($res->status() === 401) {
            $msg = 'Robot HTTP 401 — احراز هویت این درخواست رد شد. در صورت تداوم، دسترسی Webservice و محدودیت IP را بررسی کنید.';
        }

        return ['ok' => false, 'status' => $res->status(), 'body' => $json, 'message' => $msg];
    }

    public function testConnection(): array
    {
        $r = $this->listServers();
        if ($r['ok']) {
            return ['ok' => true, 'message' => 'اتصال برقرار است — '.fa_num(count($r['servers'])).' سرورِ اختصاصی در حساب.'];
        }

        return ['ok' => false, 'message' => $r['message']];
    }

    // ───────────────────────── کاتالوگ ─────────────────────────

    public function fetchCatalog(): array
    {
        $plans = [];
        $skippedCpu = [];
        $skippedDc = 0;
        $messages = [];

        // ── محصولاتِ استاندارد (EX/AX/GEX) ──
        // ⚠️ فقط مسیرِ تأییدشده — نامزدِ دوم ۴۰۴ می‌داد و هر تماسِ اضافه در
        // پنجرهٔ بلاکِ «۳ شکست = ۱۰ دقیقه»ی Robot خودِ بلاک را تمدید می‌کرد.
        $stdErr = '';
        $std = $this->firstOkOf(['/order/server/product'], $stdErr);

        if ($std !== null) {
            $standardRows = $this->unwrapRows($std);
            $gpuRows = array_values(array_filter($standardRows,
                fn ($row) => RobotGpuCatalog::supported((string) ($row['id'] ?? ''))));
            if ($gpuRows !== []) {
                $currency = $this->gpuCurrency();
                $plans = array_merge($plans, $this->parseGpuRows($gpuRows, $currency));
                if ($currency !== 'EUR') {
                    $messages[] = 'قیمت GPU اختصاصی: ارز حساب تأیید نشد.';
                }
            }
            foreach ($standardRows as $row) {
                if (RobotGpuCatalog::supported((string) ($row['id'] ?? ''))) {
                    continue;
                }
                $this->standardRowToPlans($row, $plans, $skippedCpu);
            }
        } else {
            // ⚠️ علتِ واقعی باید در گزارش باشد — «خوانده نشد»ِ تنها، عیب‌یابی را
            // به حدس می‌سپارد (درسِ همین امروز: اولین اجرای واقعی همین را داد).
            $messages[] = 'فهرستِ محصولاتِ استاندارد خوانده نشد ('.$stdErr.').';
        }

        // ── مزایده (Server Auction / Serverbörse) ──
        // 🔴 اگر تماسِ قبلی 401 خورد، ادامه نده: هر تلاشِ ناموفقِ بعدی شمارندهٔ
        // بلاکِ IP را پر می‌کند و «۱۰ دقیقه صبر» را از نو شروع می‌کند.
        $mktErr = '';
        $mkt = str_contains($stdErr, '401')
            ? null
            : $this->firstOkOf(['/order/server_market/product'], $mktErr);

        if (str_contains($stdErr, '401')) {
            $mktErr = 'به‌خاطرِ 401ِ تماسِ قبلی زده نشد (بلاکِ ۱۰دقیقه‌ایِ IP پس از ۳ شکست — ربع ساعت بعد دوباره)';
        }

        if ($mkt !== null) {
            foreach ($this->unwrapRows($mkt) as $row) {
                $this->marketRowToPlans($row, $plans, $skippedCpu, $skippedDc);
            }
        } else {
            $messages[] = 'فهرستِ مزایده خوانده نشد ('.$mktErr.').';
        }

        if ($plans === [] && $messages !== []) {
            return ['ok' => false, 'message' => implode(' · ', $messages), 'locations' => [], 'plans' => [], 'images' => []];
        }

        if ($skippedCpu !== []) {
            $models = array_slice(array_unique($skippedCpu), 0, 8);
            $messages[] = count($skippedCpu).' ردیف به‌خاطرِ CPUِ ناشناخته رد شد ('.implode('، ', $models).') — CPU_CORES را کامل کنید.';
        }

        if ($skippedDc > 0) {
            $messages[] = $skippedDc.' ردیفِ مزایده بی‌دیتاسنتر بود و رد شد.';
        }

        $locations = [];

        foreach (self::DC_MAP as $m) {
            $locations[] = [
                'code' => $m['code'], 'country' => $m['country'], 'city' => $m['city'],
                'provider_location' => $m['code'], 'latitude' => null, 'longitude' => null,
            ];
        }

        return [
            'ok'        => true,
            'message'   => count($plans).' پلنِ اختصاصی ساخته شد.'.($messages !== [] ? ' · '.implode(' · ', $messages) : ''),
            'locations' => $locations,
            'plans'     => $plans,
            /*
            | 🔴 بدونِ ایمیج، سفارش اصلاً بسته نمی‌شود: فیلدِ سیستم‌عامل در
            | فروشگاه **اجباری** است و فهرستش از CloudImageهای همین provider
            | ساخته می‌شود — روزِ اول خالی بود و ۱۴۶ پلنِ برمتال عملاً
            | غیرقابلِ خرید. توزیع‌ها از `dist` خودِ محصولات می‌آیند؛ انتخابِ
            | مشتری در سفارش ثبت و توسطِ مدیر هنگامِ تحویلِ دستی نصب می‌شود.
            */
            'images'    => $this->imagesFromDists(array_merge((array) $std, (array) ($mkt ?? []))),
        ];
    }

    /**
     * A scoped, read-only refresh used by the hourly GPU scheduler. Do not
     * touch auction/CPU products on a partial supplier response.
     */
    public function fetchDedicatedGpuCatalog(): array
    {
        $r = $this->req('GET', '/order/server/product');
        if (! $r['ok'] || ! is_array($r['body']) || ! array_is_list($r['body'])) {
            return ['ok' => false, 'message' => 'کاتالوگ GPU اختصاصی تأیید نشد.'];
        }
        $currency = $this->gpuCurrency();
        if ($currency !== 'EUR') {
            return ['ok' => false, 'message' => 'ارز حساب GPU اختصاصی تأیید نشد.'];
        }
        $rows = array_values(array_filter($this->unwrapRows($r['body']),
            fn ($row) => RobotGpuCatalog::supported((string) ($row['id'] ?? ''))));
        $plans = $this->parseGpuRows($rows, $currency);
        $locations = [];
        foreach (self::DC_MAP as $m) {
            $locations[] = [
                'code' => $m['code'], 'country' => $m['country'], 'city' => $m['city'],
                'provider_location' => $m['code'], 'latitude' => null, 'longitude' => null,
            ];
        }
        $images = array_filter($this->imagesFromDists(array_map(fn ($row) => ['product' => $row], $rows)),
            fn ($image) => RobotGpuCatalog::allowedDistribution((string) ($image['provider_ref'] ?? '')));
        return ['ok' => true, 'plans' => $plans, 'locations' => $locations, 'images' => array_values($images)];
    }

    private function gpuCurrency(): string
    {
        $r = $this->req('GET', '/order/currency');
        return $r['ok'] && is_string($r['body']['currency'] ?? null) ? $r['body']['currency'] : '';
    }

    private function parseGpuRows(array $rows, string $currency): array
    {
        $gpu = [];
        $proof = app(RobotGpuSales::class)->pricingProof();
        foreach ($rows as $row) {
            $id = strtoupper((string) ($row['id'] ?? ''));
            if (RobotGpuCatalog::supported($id)) {
                $gpu[$id][] = $row;
            }
        }
        $plans = [];
        foreach ($gpu as $matches) {
            if (count($matches) === 1) {
                $plans = array_merge($plans, app(RobotGpuCatalog::class)->rows($matches[0], $currency, $proof));
            }
        }
        return $plans;
    }

    /** Verify one exact product and datacenter just before invoicing/procurement. */
    public function dedicatedGpuQuote(string $id, string $location): ?array
    {
        if (! RobotGpuCatalog::supported($id)) {
            return null;
        }
        $currency = $this->gpuCurrency();
        if ($currency !== 'EUR') {
            return null;
        }
        $r = $this->req('GET', '/order/server/product/'.rawurlencode($id));
        $product = $r['body']['product'] ?? null;
        if (! $r['ok'] || ! is_array($product) || ($product['id'] ?? null) !== $id) {
            return null;
        }
        $matches = array_values(array_filter($this->parseGpuRows([$product], $currency),
            fn ($row) => $row['provider_location'] === $location));
        return count($matches) === 1 ? $matches[0] : null;
    }

    /** Operator-only Robot simulation. There is no option to omit the test flag. */
    public function simulateDedicatedGpu(string $id, string $location, string $image): array
    {
        if (! app()->runningInConsole() || ! RobotGpuCatalog::supported($id)
            || ! RobotGpuCatalog::allowedDistribution($image)
            || ! in_array($location, RobotGpuCatalog::specs($id)['locations'] ?? [], true)) {
            return ['ok' => false, 'status' => 0];
        }
        $quote = $this->dedicatedGpuQuote($id, $location);
        if (! $quote || ! in_array($image, data_get($quote, 'network_terms.os_refs', []), true)) {
            return ['ok' => false, 'status' => 0];
        }
        $r = $this->req('POST', '/order/server/transaction', [
            'test' => 'true', 'product_id' => $id, 'location' => $location,
            'dist' => $image, 'addon' => ['primary_ipv4'], 'password' => RobotCpuOrders::temporaryPassword(),
        ]);
        return ['ok' => $r['ok'] && $r['status'] === 201 && ! isset($r['body']['error']), 'status' => (int) $r['status']];
    }

    /** Re-check and consume a single committed claim before each financial effect. */
    private function gpuClaim(?\App\Models\CloudProviderOperation $op, string $action, array $request): bool
    {
        if (! $op?->exists || \Illuminate\Support\Facades\DB::transactionLevel() !== 0 || ! RobotGpuSales::paidContractInstalled()) {
            return false;
        }
        $op->refresh();
        $data = $op->payload;
        $service = \App\Models\Service::find($data['service_id'] ?? 0);
        if (! $service || ! RobotGpuSales::handles($service) || $op->provider !== 'hetzner-robot' || $op->action !== $action
            || $op->state !== 'prepared' || ($data['account'] ?? '') !== $this->accountFingerprint()) {
            return false;
        }
        $orders = app(RobotGpuOrders::class);
        $order = $orders->operation($service);
        if (! $order) { return false; }
        if ($action === 'create') {
            $plan = \App\Models\CloudPlan::find($service->cloud_plan_id);
            if (! $plan || ! $order->is($op) || $service->provision_status !== 'running' || $plan->blockedReason() !== null
                || ! app(RobotGpuSales::class)->eligible($service->customer)
                || ($data['request'] ?? []) !== $request || ! $orders->stillPaid($service, $op, $plan)) { return false; }
        } elseif (! $service->isDead() || (int) $order->id !== (int) ($data['create'] ?? 0)
            || (string) $order->resource_ref !== $request['id'] || (string) $op->resource_ref !== $request['id']
            || $order->state !== 'success' || ($order->payload['account'] ?? '') !== $this->accountFingerprint()) {
            return false;
        }
        return $op->newQuery()->whereKey($op->id)->where('state','prepared')->update(['state'=>'submitting']) === 1;
    }

    /** No supplier comment: Robot processes commented orders manually. */
    public function submitDedicatedGpuOrder(array $request, ?\App\Models\CloudProviderOperation $op = null): array
    {
        if (! $this->gpuClaim($op, 'create', $request)) {
            return ['ok' => false, 'transaction' => null];
        }
        $r = $this->req('POST', '/order/server/transaction', $request);
        return ['ok' => $r['ok'] && $r['status'] === 201,
            'transaction' => $r['body']['transaction'] ?? null];
    }

    public function dedicatedGpuTransaction(string $id): ?array
    {
        $r = $this->req('GET', '/order/server/transaction/'.rawurlencode($id));
        return $r['ok'] && is_array($r['body']['transaction'] ?? null) ? $r['body']['transaction'] : null;
    }

    /** A documented exact-resource 404 is the only proof of disappearance. */
    public function dedicatedGpuServer(string $id): array
    {
        $r = $this->req('GET', '/server/'.rawurlencode($id));
        $server = $r['body']['server'] ?? null;
        return [
            'absent' => $r['status'] === 404 && data_get($r['body'], 'error.code') === 'SERVER_NOT_FOUND',
            'server' => $r['ok'] && is_array($server) && (string) ($server['server_number'] ?? '') === $id ? $server : null,
        ];
    }

    public function cancelDedicatedGpuServer(string $id, ?\App\Models\CloudProviderOperation $op = null): bool
    {
        if (! $this->gpuClaim($op, 'cancel', ['id' => $id])) {
            return false;
        }
        $r = $this->req('POST', '/server/'.rawurlencode($id).'/cancellation', [
            'cancellation_date' => 'now', 'reserve_location' => 'false',
        ]);
        return $r['ok'] === true;
    }

    /**
     * توزیع‌های اعلام‌شدهٔ خودِ محصولات → ردیف‌های ایمیج.
     *
     * فقط لینوکس‌های شناخته‌شده (خانواده + نسخهٔ قابلِ پارس)؛ ویندوز (لایسنس
     * جدا می‌خواهد) و rescue و نام‌های ناخوانا عمداً کنار می‌مانند — گزینه‌ای
     * که تحویلش تعهدِ گنگ بسازد بدتر از نبودنش است.
     *
     * @return array<int, array<string, mixed>>
     */
    private function imagesFromDists(array $body): array
    {
        $out = [];
        $seen = [];

        foreach ($this->unwrapRows($body) as $row) {
            foreach ((array) ($row['dist'] ?? []) as $dist) {
                if (! is_string($dist) || isset($seen[$dist])) {
                    continue;
                }

                $seen[$dist] = true;

                if (! preg_match('/^(ubuntu|debian|centos|almalinux|alma\s*linux|rocky\s*linux|rockylinux|fedora)\s+([\d.]+)/i', trim($dist), $m)) {
                    continue;
                }

                $family = str_replace(' ', '', strtolower($m[1]));
                $family = $family === 'almalinux' ? 'alma' : ($family === 'rockylinux' ? 'rocky' : $family);
                // «24.04.2» → «24.04»: کلید باید با فضای کلیدِ ایمیج‌های Cloud
                // (ubuntu-24.04) یکی بمانَد تا مشتری یک «اوبونتو ۲۴.۰۴» ببیند.
                $version = implode('.', array_slice(explode('.', rtrim($m[2], '.')), 0, 2));

                $out[] = [
                    'provider_ref' => $dist,           // نامِ خام — همان که مدیر در Robot انتخاب می‌کند
                    'key'          => CloudNaming::imageKey('os', $family, $version, $dist),
                    'kind'         => 'os',
                    'family'       => $family,
                    'version'      => $version,
                    'label'        => trim($dist),
                    'arch'         => 'x86',
                    'min_disk_gb'  => 0,
                ];
            }
        }

        return $out;
    }

    /** اولین مسیرِ نامزدی که جواب داد. هر دو شکست ⇒ null و علت در $err */
    private function firstOkOf(array $paths, string &$err = ''): ?array
    {
        $seen = [];

        foreach ($paths as $p) {
            $r = $this->req('GET', $p);

            if ($r['ok'] && is_array($r['body'])) {
                return $r['body'];
            }

            // 404ِ «محصولی نیست» ⇒ فهرستِ خالی، نه مسیرِ غلط
            if ($r['status'] === 404 && is_array($r['body'] ?? null)
                && str_contains(strtolower(json_encode($r['body'])), 'not_found')) {
                return [];
            }

            $seen[] = $p.' → '.$r['status'].' '.$r['message'];
        }

        $err = implode(' · ', $seen);

        return null;
    }

    /** [{"product":{...}}] یا [{"server_product":{...}}] یا [{...}] → [[...], …] */
    private function unwrapRows(array $body): array
    {
        $rows = [];

        foreach ($body as $item) {
            if (! is_array($item)) {
                continue;
            }

            // پوشش‌دهندهٔ تک‌کلیدی؟ بازش کن، هرچه نام داشته باشد.
            if (count($item) === 1 && is_array($first = reset($item))) {
                $rows[] = $first;

                continue;
            }

            $rows[] = $item;
        }

        return $rows;
    }

    /** «Intel Core i7-8700» → 6 · ناشناخته → null */
    public static function coresFor(?string $cpu): ?int
    {
        /*
        | 🔴 نمادهای تجاری را پیش از تطبیق بردار. هتزنر می‌نویسد
        | «AMD Ryzen™ 9 7950X3D» و «AMD EPYC™ 9454P» — با ™ِ وسطِ رشته،
        | زیررشتهٔ «ryzen 9 7950x3d» هرگز پیدا نمی‌شد و ۳۶ محصولِ استاندارد
        | با CPUِ **موجود در جدول** رد شدند (اولین سینکِ واقعیِ Ordering).
        */
        $c = strtolower(trim((string) $cpu));
        $c = preg_replace('/[\x{2122}\x{00AE}\x{00A9}\x{FE0F}]/u', '', $c) ?? $c;   // ™ ® © + variation selector
        $c = preg_replace('/\s+/u', ' ', str_replace("\u{00A0}", ' ', $c)) ?? $c;

        if ($c === '') {
            return null;
        }

        foreach (self::CPU_CORES as $needle => $cores) {
            if (str_contains($c, $needle)) {
                return $cores;
            }
        }

        /*
        | قاعدهٔ عمومی: هتزنر برای خط‌های تازه تعداد هسته را در خودِ متن می‌نویسد
        | («6741P 48-Core»، «6787P 86-Core») — از خودِ داده بخوان، نه از جدولِ دستی.
        | مدلِ آینده هم خودکار پوشش می‌گیرد. سقف برای ایمنی در برابرِ متنِ بی‌ربط.
        */
        if (preg_match('/(\d{1,3})[\s-]?core/i', $c, $m)) {
            $n = (int) $m[1];

            if ($n >= 1 && $n <= 256) {
                return $n;
            }
        }

        return null;
    }

    /** «FSN1-DC5» یا «fsn1» → ردیفِ DC_MAP · ناشناخته → null */
    public static function dcFor(?string $dc): ?array
    {
        $d = strtoupper(trim((string) $dc));

        foreach (self::DC_MAP as $prefix => $m) {
            if ($d === $prefix || str_starts_with($d, $prefix)) {
                return $m;
            }
        }

        return null;
    }

    /** بهایِ تمام‌شده به سنتِ یورو، با کارمزدِ انتقالِ hetzner */
    private function costCents(float $netEur): int
    {
        // گردِ رو به بالا، ولی بعد از خنثی‌کردنِ خطای ممیزِ شناور — وگرنه
        // 38×1.08×100 = 4104.0000001 می‌شود ۴۱۰۵ و بها یک سنت دروغ می‌گوید.
        return (int) ceil(round(app(CloudPricing::class)->costWithFee($netEur, 'hetzner') * 100, 4));
    }

    /**
     * یک محصولِ استاندارد (EX/AX/GEX) → یک پلن به‌ازای هر دیتاسنترِ قیمت‌دار.
     *
     * شکلِ مورد انتظار (استنتاجی):
     *   id, name, description[], traffic, location[], prices:[{location,
     *   price:{net,gross}, price_setup:{net,gross}}]
     */
    private function standardRowToPlans(array $p, array &$plans, array &$skippedCpu): void
    {
        $id = (string) ($p['id'] ?? '');
        $name = (string) ($p['name'] ?? $id);

        if ($id === '') {
            return;
        }

        $desc = implode(' ', array_filter((array) ($p['description'] ?? []), 'is_string'));
        $gex = null;

        foreach (self::GEX_SPECS as $prefix => $spec) {
            if (strtoupper($id) === $prefix || ($prefix !== 'GEX131' && strtoupper($id) === $prefix.'-1')) {
                $gex = $spec;

                break;
            }
        }

        if ($gex === null && str_starts_with(strtoupper($id), 'GEX')) {
            $skippedCpu[] = $name.' (GPU configuration not reviewed)';
            return;
        }

        // مشخصات: GEX از جدولِ ثابت؛ بقیه از متنِ توضیح (CPU از جدولِ هسته)
        if ($gex !== null) {
            $vcpu = $gex['vcpu'];
            $ram = $gex['ram_mb'];
            $disk = $gex['disk_gb'];
            $gpuModel = $gex['gpu_model'];
            $gpuVram = $gex['gpu_vram_mb'];
        } else {
            $vcpu = self::coresFor($desc);

            if ($vcpu === null) {
                // متنِ CPU را هم بیاور — «AX162-1 رد شد» بدونِ نامِ پردازنده،
                // جدولِ CPU_CORES را نمی‌شود کامل کرد.
                $cpuLine = trim((string) (array_values(array_filter((array) ($p['description'] ?? []), 'is_string'))[0] ?? ''));
                $skippedCpu[] = $name.($cpuLine !== '' ? ' ['.$cpuLine.']' : '');

                return;
            }

            $ram = self::ramMbFromText($desc);
            $disk = self::diskGbFromText($desc);
            $gpuModel = null;
            $gpuVram = null;

            if ($ram === null || $disk === null) {
                $skippedCpu[] = $name.' (مشخصاتِ ناخوانا)';

                return;
            }
        }

        foreach ((array) ($p['prices'] ?? []) as $pr) {
            if (! is_array($pr)) {
                continue;
            }

            $m = self::dcFor((string) ($pr['location'] ?? ''));
            $net = (float) (($pr['price']['net'] ?? null) ?? 0);
            $setup = (float) (($pr['price_setup']['net'] ?? null) ?? 0);

            if ($m === null || $net <= 0) {
                continue;
            }

            $plans[] = [
                'provider_ref'       => $id,
                'provider_location'  => (string) $pr['location'],
                'location_code'      => $m['code'],
                'vcpu'               => $vcpu,
                'ram_mb'             => $ram,
                'disk_gb'            => $disk,
                'disk_type'          => self::diskTypeFromText($desc),
                'traffic_gb'         => 0,   // ترافیکِ Robot عملاً نامحدود است؛ برچسبش از تنظیمات می‌آید
                'cpu_kind'           => 'dedicated',
                'arch'               => 'x86',
                'cost_eur_cents'     => $this->costCents($net),
                'in_stock'           => true,
                'name'               => $name,
                'gpu_model'          => $gpuModel,
                'gpu_count'          => $gpuModel !== null ? 1 : null,
                'gpu_vram_mb'        => $gpuVram,
                'metal'              => true,
                // هزینهٔ نصبِ یک‌باره — با کارمزد، مثلِ خودِ بها. در فاکتورِ
                // اولِ مشتری گرفته می‌شود (CloudPlan::setupIrt).
                'setup_eur_cents'    => $setup > 0 ? $this->costCents($setup) : 0,
            ];
        }
    }

    /**
     * یک ردیفِ مزایده → یک پلن (هر ردیف یک ماشینِ واقعیِ تک‌موجودی است).
     *
     * شکلِ مورد انتظار (استنتاجی):
     *   id(int), name, cpu, memory_size(GB), hdd_size(GB), hdd_count,
     *   price(net/ماهانه), price_setup, datacenter?, fixed_price, next_reduce
     */
    private function marketRowToPlans(array $p, array &$plans, array &$skippedCpu, int &$skippedDc): void
    {
        $id = (string) ($p['id'] ?? '');

        if ($id === '') {
            return;
        }

        $cpu = (string) ($p['cpu'] ?? '');
        $vcpu = self::coresFor($cpu);

        if ($vcpu === null) {
            $skippedCpu[] = $cpu !== '' ? $cpu : ('#'.$id);

            return;
        }

        $ramGb = (int) ($p['memory_size'] ?? ($p['memory'] ?? 0));
        $hddGb = (int) ($p['hdd_size'] ?? 0);
        $hddCount = max(1, (int) ($p['hdd_count'] ?? 1));

        if ($ramGb <= 0 || $hddGb <= 0) {
            $skippedCpu[] = ($cpu !== '' ? $cpu : '#'.$id).' (مشخصاتِ ناخوانا)';

            return;
        }

        $net = (float) ($p['price'] ?? 0);
        $setup = (float) ($p['price_setup'] ?? 0);

        if ($net <= 0) {
            return;
        }

        $m = null;

        foreach (['datacenter', 'dc', 'location'] as $k) {
            if (filled($p[$k] ?? null)) {
                $m = self::dcFor(is_array($p[$k]) ? (string) reset($p[$k]) : (string) $p[$k]);

                break;
            }
        }

        if ($m === null) {
            $skippedDc++;

            return;
        }

        $hddText = strtolower(implode(' ', array_filter((array) ($p['hdd_arr'] ?? []), 'is_string')).' '.(string) ($p['hdd_text'] ?? ''));

        $plans[] = [
            'provider_ref'      => 'market-'.$id,
            'provider_location' => strtoupper((string) ($p['datacenter'] ?? $m['code'])),
            'location_code'     => $m['code'],
            'vcpu'              => $vcpu,
            'ram_mb'            => $ramGb * 1024,
            'disk_gb'           => $hddGb * $hddCount,
            'disk_type'         => str_contains($hddText, 'nvme') ? 'nvme' : (str_contains($hddText, 'ssd') ? 'ssd' : 'hdd'),
            'traffic_gb'        => 0,
            'cpu_kind'          => 'dedicated',
            'arch'              => 'x86',
            'cost_eur_cents'    => $this->costCents($net),
            'in_stock'          => true,
            'name'              => (string) ($p['name'] ?? ('SB-'.$id)),
            'gpu_model'         => null,
            'gpu_count'         => null,
            'gpu_vram_mb'       => null,
            'metal'             => true,
            'setup_eur_cents'   => $setup > 0 ? $this->costCents($setup) : 0,
        ];
    }

    /** «64 GB DDR5» / «RAM: 128 GB» → مگابایت · ناخوانا → null */
    public static function ramMbFromText(string $t): ?int
    {
        if (preg_match('/(\d+)\s*GB\s*(?:DDR|ECC|RAM)/i', $t, $m)
            || preg_match('/RAM[:\s]+(\d+)\s*GB/i', $t, $m)) {
            return ((int) $m[1]) * 1024;
        }

        return null;
    }

    /** «2 x 1.92 TB NVMe» / «2x 512 GB SSD» → مجموعِ گیگابایت · ناخوانا → null */
    public static function diskGbFromText(string $t): ?int
    {
        if (preg_match('/(\d+)\s*x\s*([\d.]+)\s*(TB|GB)/i', $t, $m)) {
            $each = (float) $m[2] * (strtoupper($m[3]) === 'TB' ? 1000 : 1);

            return (int) round(((int) $m[1]) * $each);
        }

        if (preg_match('/([\d.]+)\s*(TB|GB)\s*(?:NVMe|SSD|SATA|HDD)/i', $t, $m)) {
            return (int) round((float) $m[1] * (strtoupper($m[2]) === 'TB' ? 1000 : 1));
        }

        return null;
    }

    public static function diskTypeFromText(string $t): string
    {
        $t = strtolower($t);

        return str_contains($t, 'nvme') ? 'nvme' : (str_contains($t, 'ssd') ? 'ssd' : 'hdd');
    }

    // ───────────────────────── سرورهای موجود ─────────────────────────

    public function listServers(): array
    {
        $r = $this->req('GET', '/server');

        if (! $r['ok']) {
            // حسابِ بی‌سرور 404 می‌دهد — فهرستِ خالیِ سالم، نه خطا
            if ($r['status'] === 404 && data_get($r['body'], 'error.code') === 'SERVER_NOT_FOUND'
                && data_get($r['body'], 'error.status', 404) === 404 && ! isset($r['body']['server'])) {
                return ['ok' => true, 'message' => '', 'servers' => []];
            }

            return ['ok' => false, 'message' => $r['message'], 'servers' => []];
        }

        $invalid = ['ok' => false, 'message' => 'Robot incomplete inventory', 'servers' => []];
        if (! is_array($r['body']) || ! array_is_list($r['body'])) { return $invalid; }
        $servers = [];
        $seen = [];
        foreach ($r['body'] as $entry) {
            $s = $entry['server'] ?? null;
            $num = $s['server_number'] ?? null;
            if (! is_array($s) || (! is_string($num) && ! is_int($num))
                || ! preg_match('/\A[1-9][0-9]{0,18}\z/D', (string) $num)
                || isset($seen[$num]) || ! is_string($s['status'] ?? null)
                || trim($s['status']) === '') {
                return $invalid;
            }
            $seen[$num] = true;

            $servers[] = [
                'ref'      => (string) $num,
                'name'     => (string) ($s['server_name'] ?? ($s['server_ip'] ?? $num)),
                'status'   => (($s['status'] ?? '') === 'ready') ? 'running' : 'building',
                'ipv4'     => $s['server_ip'] ?? null,
                'ipv6'     => $s['server_ipv6_net'] ?? null,
                'plan'     => $s['product'] ?? null,
                'location' => $s['dc'] ?? null,
                'created'  => $s['paid_until'] ?? null,
            ];
        }

        return ['ok' => true, 'message' => '', 'servers' => $servers];
    }

    public function serverStatus(string $ref): array
    {
        $none = ['ipv4' => null, 'ipv6' => null, 'traffic_used_gb' => null];
        $r = $this->req('GET', '/server/'.rawurlencode($ref));

        if (! $r['ok']) {
            return ['ok' => false, 'message' => $r['message'], 'status' => 'unknown'] + $none;
        }

        $rows = $this->unwrapRows([(array) $r['body']]);
        $s = $rows[0] ?? [];

        return [
            'ok' => true, 'message' => '',
            'status'          => (($s['status'] ?? '') === 'ready') ? 'running' : 'building',
            'ipv4'            => $s['server_ip'] ?? null,
            'ipv6'            => $s['server_ipv6_net'] ?? null,
            'traffic_used_gb' => null,
            'raw'             => ['product' => $s['product'] ?? null, 'dc' => $s['dc'] ?? null],
        ];
    }

    public function power(string $ref, string $action): array
    {
        // Robot فقط «ریست» دارد (سخت‌افزاری/نرم‌افزاری) — خاموشِ نرم از داخلِ OS است.
        if (! in_array($action, ['reboot', 'reset'], true)) {
            return ['ok' => false, 'message' => 'برای سرورِ فیزیکی فقط راه‌اندازیِ دوباره از این‌جا ممکن است.'];
        }

        $r = $this->req('POST', '/reset/'.rawurlencode($ref), ['type' => $action === 'reset' ? 'hw' : 'sw']);

        return ['ok' => $r['ok'], 'message' => $r['ok'] ? 'فرمانِ راه‌اندازیِ دوباره رفت.' : $r['message']];
    }

    /**
     * 🔴 «حذف» در Robot یعنی **لغوِ اجاره** — و برگشت‌ناپذیر است؛ سرور تا پایانِ
     * دورهٔ پرداخت‌شده می‌مانَد و بعد پس گرفته می‌شود. مثل OVH، معنایش با
     * حذفِ آنیِ Cloud فرق دارد.
     */
    public function deleteServer(string $ref): array
    {
        $r = $this->req('POST', '/server/'.rawurlencode($ref).'/cancellation', [
            'cancellation_date' => 'now',
        ]);

        return ['ok' => $r['ok'], 'message' => $r['ok']
            ? 'لغوِ اجاره ثبت شد؛ سرور تا پایانِ دورهٔ پرداخت‌شده فعال می‌مانَد.'
            : $r['message']];
    }

    /** 🔴 خریدِ خودکار عمداً نیست — صفِ تحویلِ دستی (قاعدهٔ OVH). */
    public function createServer(array $spec): array
    {
        return [
            'ok' => false, 'manual' => true,
            'message' => 'سفارشِ سرورِ اختصاصی به صفِ تحویلِ دستی رفت؛ مدیر آن را در پنلِ زیرساخت نهایی می‌کند.',
            'ref' => null, 'ipv4' => null, 'ipv6' => null, 'root_password' => null,
            'status' => 'building',
        ];
    }

    public function rebuild(string $ref, string $imageRef, ?string $password = null): array
    {
        return ['ok' => false, 'message' => 'نصبِ دوبارهٔ سرورِ فیزیکی فعلاً از پنلِ زیرساخت انجام می‌شود.'];
    }

    public function resetPassword(string $ref): array
    {
        return ['ok' => false, 'message' => 'تغییرِ رمز برای سرورِ فیزیکی از این‌جا ممکن نیست.'];
    }

    public function console(string $ref): array
    {
        return ['ok' => false, 'message' => 'کنسولِ KVM با تیکت به دیتاسنتر درخواست می‌شود.'];
    }

    public function metrics(string $ref, string $window = '24h'): array
    {
        return ['ok' => false, 'message' => 'نمودارِ مصرف برای سرورِ فیزیکی در دسترس نیست.'];
    }

    public function resize(string $ref, string $planRef, bool $upgradeDisk = true): array
    {
        return ['ok' => false, 'message' => 'سخت‌افزارِ فیزیکی تغییرِ پلن ندارد؛ جابه‌جایی = سفارشِ تازه.'];
    }

    public function uploadSshKey(string $name, string $publicKey): array
    {
        $key = \App\Models\CloudSshKey::inspect($publicKey);
        if (! $key['ok'] || ! in_array($key['type'], ['ssh-rsa', 'ssh-ed25519', 'ecdsa-sha2-nistp256', 'ecdsa-sha2-nistp384', 'ecdsa-sha2-nistp521'], true)) {
            return ['ok' => false, 'message' => 'کلید عمومی SSH پشتیبانی نمی‌شود.'];
        }
        $fingerprint = $key['fingerprint'];
        // A pre-existing fingerprint must contain the same actual public key.
        $known = $this->req('GET', '/key/'.rawurlencode($fingerprint));
        if ($known['ok']) {
            return $this->verifiedGpuKey($known['body']['key'] ?? null, $key);
        }
        if ($known['status'] !== 404) {
            return ['ok' => false, 'message' => 'تأیید کلید عمومی انجام نشد.'];
        }
        $this->req('POST', '/key', ['name' => $name, 'data' => $key['normalized']]);
        $read = $this->req('GET', '/key/'.rawurlencode($fingerprint));
        return $this->verifiedGpuKey($read['body']['key'] ?? null, $key);
    }

    private function verifiedGpuKey(mixed $remote, array $expected): array
    {
        $actual = is_array($remote) && is_string($remote['data'] ?? null)
            ? \App\Models\CloudSshKey::inspect($remote['data']) : null;
        $keyData = fn (string $s) => implode(' ', array_slice(explode(' ', $s), 0, 2));
        $ok = ($actual['ok'] ?? false) && ($remote['fingerprint'] ?? null) === $expected['fingerprint']
            && hash_equals($keyData($expected['normalized']), $keyData($actual['normalized']));
        return $ok ? ['ok' => true, 'ref' => $expected['fingerprint'], 'message' => '']
            : ['ok' => false, 'message' => 'تطبیق کلید عمومی SSH تأیید نشد.'];
    }
    public function addExtraIps(string $ref, int $count): array
    {
        return ['ok' => false, 'message' => 'IP اضافه برای سرورِ فیزیکی از پنلِ زیرساخت سفارش داده می‌شود.'];
    }

    /** ساختارِ خام برای /admin/cloud/probe — نگاشتِ استنتاجی را با واقعیت چک کنید. */
    public function rawProbe(): array
    {
        $out = [];

        foreach (['/server', '/order/server/product', '/order/server_market/product'] as $p) {
            $r = $this->req('GET', $p);
            $body = $r['body'];

            // فقط نمونه، نه کلِ فهرستِ چندصدتایی
            if (is_array($body) && count($body) > 3) {
                $body = array_slice($body, 0, 3);
            }

            $out[$p] = ['ok' => $r['ok'], 'status' => $r['status'], 'sample' => $body];
        }

        return $out;
    }
}
