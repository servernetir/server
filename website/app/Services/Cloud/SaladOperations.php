<?php

namespace App\Services\Cloud;

use App\Models\CloudInstance;
use App\Models\CloudPlan;
use App\Models\Setting;
use App\Services\ExchangeRate;
use App\Support\ErrorTracker;

/**
 * تکهٔ دومِ درایورِ Salad — کاتالوگ، ساخت، وضعیت، فهرست، روشن/خاموش، حذف.
 *
 * جدا نگه داشته شد چون `SaladClient` بخشِ «قرارداد و آنچه نداریم» است و این
 * بخش «آنچه واقعاً پول جابه‌جا می‌کند». هر دو یک کلاس‌اند از دیدِ بیرون
 * (trait)، ولی موقعِ خواندن قاطی نمی‌شوند.
 */
trait SaladOperations
{
    /** A DNS value in the control-plane response is not an access test. */
    private function gatewayHostname(array $group): ?string
    {
        $host = strtolower(trim((string) data_get($group, 'networking.dns', '')));

        return preg_match('/\A[a-z0-9](?:[a-z0-9-]{0,59}[a-z0-9])?\.salad\.cloud\z/', $host) ? $host : null;
    }

    /** Known binary compatibility limits, checked before checkout and allocation. */
    public static function imageSupportsGpu(string $image, string $gpu): bool
    {
        // This aggregate class does not guarantee a CUDA architecture.
        if (strcasecmp(trim($gpu), 'Stable Diffusion Compatible') === 0
            && (str_starts_with($image, 'saladtechnologies/comfyui:')
                || str_starts_with($image, 'quay.io/jupyter/pytorch-notebook:'))) {
            return false;
        }

        $legacyGpu = (bool) preg_match('/\bGTX\s*(?:9\d{2}|10\d{2})\b|\b(?:Tesla|Quadro)\s*P\d+/i', $gpu);
        if ($legacyGpu && in_array($image, [
            'quay.io/jupyter/pytorch-notebook:cuda12-latest',
            'quay.io/jupyter/pytorch-notebook:cuda12-2026-10-05',
        ], true)) {
            return false;
        }

        if (! str_starts_with($image, 'saladtechnologies/comfyui:')) {
            return true;
        }

        if (preg_match('/-cuda(\d+\.\d+)(?:-|$)/', $image, $cuda)) {
            if (preg_match('/\bRTX\s*50\d{2}\b|\bBlackwell\b/i', $gpu)
                && version_compare($cuda[1], '12.8', '<')) {
                return false;
            }

            // PyTorch 2.8 CUDA 12.8/12.9 binaries dropped Maxwell and Pascal.
            if (preg_match('/-torch(\d+\.\d+(?:\.\d+)?)-/', $image, $torch)
                && version_compare($torch[1], '2.8', '>=')
                && version_compare($cuda[1], '12.8', '>=')
                && $legacyGpu) {
                return false;
            }
        }

        return true;
    }

    /** تومان هر دلار از آخرین نرخ معتبر ذخیره‌شده نوسان. */
    private function usdToman(): int
    {
        try {
            return (int) (app(ExchangeRate::class)->toToman('USD') ?: 0);
        } catch (\Throwable) {
            return 0;
        }
    }

    /**
     * درصدِ کارمزدِ انتقالِ ارز — روی **بهایِ تمام‌شده** می‌نشیند، نه روی قیمتِ فروش.
     *
     * ⚠️ جای نشستنش مهم است: چون بهایِ تمام‌شده بالا می‌رود، حاشیهٔ سود هم روی
     * عددِ درست حساب می‌شود. اگر روی قیمتِ فروش می‌نشست، کارمزد از جیبِ حاشیه
     * می‌رفت و در گزارشِ مالی نامرئی می‌مانْد.
     *
     * ⚠️ سقفِ ۲۵٪: کارمزدِ حواله در بدترین حالت هم به آن نمی‌رسد؛ عددِ بزرگ‌تر
     * یعنی غلطِ تایپی، و غلطِ تایپیِ اینجا مستقیم روی هر قیمت می‌نشیند.
     */
    private function fxFeePct(): float
    {
        // منبعِ یگانه: CloudPricing — با سربارِ اختصاصیِ این زیرساخت
        return app(CloudPricing::class)->fxFeePctFor('salad');
    }

    /** نرخِ vCPU بر ساعت (دلار) — قابلِ اصلاح از تنظیمات */
    private function vcpuUsdHour(): float
    {
        $v = (float) Setting::get('salad_vcpu_usd_hour', '');

        return $v > 0 ? $v : self::DEFAULT_VCPU_USD_HOUR;
    }

    /** نرخِ هر گیگ رم بر ساعت (دلار) — قابلِ اصلاح از تنظیمات */
    private function ramGbUsdHour(): float
    {
        $v = (float) Setting::get('salad_ram_gb_usd_hour', '');

        return $v > 0 ? $v : self::DEFAULT_RAM_GB_USD_HOUR;
    }

    /**
     * اولویتی که با آن می‌خریم — و مستقیماً هم قیمت را تعیین می‌کند هم اینکه
     * نمونه چقدر زود قطع می‌شود.
     *
     * ⚠️ پیش‌فرض `high` است، نه ارزان‌ترین. ارزان‌ترین (`batch`) یعنی هر بارِ
     * کاریِ گران‌ترِ دیگری می‌تواند سرورِ مشتریِ ما را کنار بزند — پولِ کمتر،
     * ولی شکایتی که ارزشش را ندارد.
     */
    private function priority(): string
    {
        $p = strtolower(trim((string) Setting::get('salad_priority', '')));

        return in_array($p, ['high', 'medium', 'low', 'batch'], true) ? $p : 'high';
    }

    /**
     * ایمیجِ کانتینری که تحویل می‌دهیم.
     *
     * 🔴 عمداً تنظیماتی است و پیش‌فرضش خالی: تا وقتی مدیر ایمیجِ SSH-داری که
     * آزموده انتخاب نکند، `createServer()` **چیزی نمی‌سازد**. ایمیجِ حدسی یعنی
     * کانتینری که بالا می‌آید و مشتری هیچ راهی به داخلش ندارد — پولِ گرفته‌شده
     * و سرویسِ بی‌فایده.
     */
    private function image(): string
    {
        return trim((string) Setting::get('salad_image', ''));
    }

    /**
     * بهایِ تمام‌شدهٔ **ماهانه** به سنتِ یورو — قراردادِ `fetchCatalog`.
     *
     * 🔴 زنجیرهٔ کامل، و هر حلقه‌اش یک‌بار جای دیگری در این پروژه اشتباه شده:
     *
     *   دلار/ساعت GPU (شامل vCPU و رم طبق قرارداد Salad)
     *     × ۷۳۰ ساعت            → دلار/ماه
     *     × تومانِ هر دلار       → تومان/ماه      ← نرخِ **دلار**، نه یورو
     *     ÷ تومانِ هر یورو × ۱۰۰ → سنتِ یورو/ماه
     *
     * ⚠️ نرخِ هر ارز با خودش: تلهٔ ثبت‌شدهٔ `servers.monthly_cost` که سرورِ
     * دلاری را با نرخِ یورو حساب می‌کرد.
     *
     * ⚠️ نبودِ نرخ ⇒ **صفر**، نه حدس. `scopeSellable` پلنِ بی‌قیمت را از
     * فروشگاه بیرون می‌گذارد؛ همان رفتارِ عمدیِ «بهتر از فروشِ سرورِ ۵۰ یورویی
     * به قیمتِ صفر».
     */
    private function monthlyEurCents(float $usdPerHour): int
    {
        if ($usdPerHour <= 0) {
            return 0;
        }

        $usdToman = $this->usdToman();
        $eurToman = (int) app(CloudPricing::class)->eurToToman();

        if ($usdToman <= 0 || $eurToman <= 0) {
            return 0;
        }

        /*
        | 🔴 کارمزدِ واقعیِ رساندنِ پول به زیرساخت هم بخشی از بهایِ تمام‌شده است.
        |
        | نرخِ بازار «قیمتِ اسمیِ دلار» است، ولی دلاری که واقعاً به حسابِ آنها
        | می‌رسد گران‌تر تمام می‌شود: کارمزدِ حواله (Wise و مانندش)، اسپردِ صرافی،
        | کارمزدِ کارت. تا امروز این تکه هیچ‌جا حساب نمی‌شد، یعنی حاشیهٔ سودِ
        | واقعی از آنچه فکر می‌کردیم **کمتر** بود — همان خوش‌بینیِ ثبت‌شدهٔ
        | «سودِ خالص = درآمدِ واقعی − هزینه‌ای که یادمان مانده وارد کنیم».
        |
        | ⚠️ پیش‌فرض **صفر** است، نه یک عددِ حدسی. کارمزدِ هر مسیر فرق دارد و
        | حدسِ ما به‌جای مدیر یعنی قیمتی که هیچ‌کس نمی‌داند از کجا آمده.
        */
        $tomanPerMonth = $usdPerHour * self::HOURS_PER_MONTH * $usdToman
            * (1 + $this->fxFeePct() / 100);

        return (int) round(($tomanPerMonth / $eurToman) * 100);
    }

    /**
     * کاتالوگ: هر «کلاسِ GPU» یک پلن می‌شود.
     *
     * ⚠️ مکان یکی است و نمادین — این زیرساخت دیتاسنتر ندارد.
     * ⚠️ ایمیج **خالی** برمی‌گردد: مشتری این‌جا سیستم‌عامل انتخاب نمی‌کند،
     *    ایمیجِ کانتینر را ما تعیین می‌کنیم. فهرستِ ایمیجِ جعلی یعنی صفحهٔ
     *    خریدی که انتخابی نشان می‌دهد و در تحویل نادیده‌اش می‌گیرد.
     */
    /**
     * برنامه‌های آماده — کپیِ «دستورهای» رسمیِ خودِ زیرساخت (salad-recipes).
     *
     * مدلِ تحویلِ خودِ Salad همین است: کاربر یا «دستورِ آماده» را یک‌کلیکی
     * بالا می‌آورد یا ایمیجِ دلخواهِ خودش را می‌دهد. ما همان را سفیدبرچسب
     * می‌کنیم: هر ردیف یک `cloud_images` (kind=app) می‌شود و مشتری در فروشگاه
     * انتخاب می‌کند.
     *
     * ⚠️ ایمیج‌ها و پورت‌ها از container-group.jsonِ خودِ مخزنِ رسمی‌اند، نه
     *    حدس: ollama → 11434، ComfyUI → 3000 (نه 8188ِ خام — رپرِ APIشان روی
     *    3000 است)، Jupyter → 8888. حتی `auth:false` هم انتخابِ خودشان است.
     *
     * 🔴 دروازهٔ ورودی IPv6 است؛ ایمیجی که فقط IPv4 گوش بدهد پشتِ دروازه
     *    **بی‌صدا** جواب نمی‌دهد (صفحه بالا می‌آید، درخواست تایم‌اوت می‌شود).
     *    برای همین `OLLAMA_HOST='::'` و `NOTEBOOK_ARGS='--ip=*'` این‌جا تزریق
     *    می‌شوند — همان کاری که entrypointِ دستورِ رسمی می‌کند.
     */
    /** Preloaded model shared by provisioning and the customer API examples. */
    public const OLLAMA_PRELOAD_MODEL = 'llama3.1';

    /** Official Salad recipe startup: IPv6 server plus model readiness marker. */
    private const OLLAMA_START_COMMAND = <<<'SH'
set -eu
: "${OLLAMA_MODEL_NAME:?model required}"
ready=/tmp/ollama_model_ready
rm -f "$ready"
server=$$
(
    export OLLAMA_HOST='http://[::1]:11434'
    attempts=0
    until ollama list >/dev/null 2>&1; do
        attempts=$((attempts + 1))
        if [ "$attempts" -ge 120 ]; then kill -TERM "$server"; exit 1; fi
        sleep 1
    done
    if ollama run -- "$OLLAMA_MODEL_NAME" </dev/null && ollama ps | grep -Eq '([1-9][0-9]*%[[:space:]]+GPU|[0-9]+%/[1-9][0-9]*%[[:space:]]+CPU/GPU)'; then
        touch "$ready"
    else
        kill -TERM "$server"
        exit 1
    fi
) &
exec ollama serve
SH;

    // The CUDA 12.8 Dreamshaper image mounts workflows at /workflow/txt2img.
    // Copy them into sd1.5 as well to retain the endpoint already given to customers.
    private const COMFYUI_LEGACY_ROUTES_COMMAND = 'set -eu; mkdir -p /workflows/sd1.5; '
        .'for file in /workflows/txt2img.* /workflows/img2img.*; do '
        .'if [ -f "$file" ]; then cp "$file" /workflows/sd1.5/; fi; done; '
        .'test -f /workflows/sd1.5/txt2img.js || test -f /workflows/sd1.5/txt2img.ts; '
        .'exec ./comfyui-api';

    public const APPS = [
        // New deliveries use the explicitly approved official image.
        'gpu-ollama' => [
            'ref'       => SaladOllamaImage::REPO,
            'label'     => 'Ollama (OpenAI API)',
            'port'      => 11434,
            'env'       => ['OLLAMA_MODEL_NAME' => self::OLLAMA_PRELOAD_MODEL, 'OLLAMA_HOST' => '[::]:11434'],
            'token_env' => null,
        ],
        'gpu-comfyui' => [
            // CUDA 12.8 includes the kernels needed by RTX 50-series (Blackwell).
            'ref'       => 'saladtechnologies/comfyui:comfy0.3.61-api1.9.2-torch2.8.0-cuda12.8-dreamshaper8',
            'label'     => 'ComfyUI — Stable Diffusion',
            'port'      => 3000,
            'env'       => ['PORT' => '3000', 'HOST' => '::'],
            'token_env' => null,
        ],
        'gpu-jupyter' => [
            'ref'       => 'quay.io/jupyter/pytorch-notebook:cuda12-2026-10-05',
            'label'     => 'Jupyter — PyTorch Notebook',
            'port'      => 8888,
            'env'       => ['NOTEBOOK_ARGS' => '--ip=*'],
            'token_env' => 'JUPYTER_TOKEN',
        ],
    ];

    /** Approved app references, resolved without registry calls during checkout. */
    public function apps(): array
    {
        $apps = self::APPS;
        $apps['gpu-ollama']['ref'] = app(SaladOllamaImage::class)->ref();

        return $apps;
    }

    /**
     * ردیفِ برنامه از روی ایمیجِ انتخابی؛ null یعنی ایمیجِ دلخواه/ناشناخته.
     *
     * 🔴 تطبیق روی **مخزن** است نه رشتهٔ کامل. ردیفِ `cloud_images`ِ
     * مشتری با تگِ روزِ خرید ذخیره می‌شود؛ با اولین ارتقای نسخه،
     * مقایسهٔ دقیق دیگر نمی‌خواند و این متد نال می‌داد — یعنی نه
     * `OLLAMA_HOST` تزریق می‌شد و نه پورتِ ۱۱۴۳۴ باز می‌شد. کانتینر بالا
     * می‌آمد، صورت‌حساب می‌خورد، و هیچ درخواستی جواب نمی‌گرفت.
     */
    private function appFor(string $imageRef): ?array
    {
        $repo = SaladOllamaImage::repoOf($imageRef);

        foreach ($this->apps() as $key => $app) {
            if (SaladOllamaImage::repoOf($app['ref']) === $repo
                || ($key === 'gpu-ollama' && SaladOllamaImage::isOurs($imageRef))) {
                return $app + ['key' => $key];
            }
        }

        return null;
    }

    public function fetchCatalog(): array
    {
        if (! $this->isConfigured()) {
            return ['ok' => false, 'message' => 'تنظیم نشده است.', 'locations' => [], 'plans' => [], 'images' => []];
        }

        $r = $this->req('GET', '/organizations/'.rawurlencode($this->org()).'/gpu-classes');

        if (! $r['ok']) {
            return ['ok' => false, 'message' => $r['message'], 'locations' => [], 'plans' => [], 'images' => []];
        }

        $rows = $this->items($r['body']);

        if ($rows === []) {
            // ⚠️ فهرستِ خالی «صفر کارت» نیست، «چیزی نفهمیدیم» است. اگر موفق
            // بخوانیمش، همگام‌ساز همهٔ پلن‌های قبلی را ناموجود می‌کند.
            return ['ok' => false, 'message' => 'هیچ کلاسِ GPU خوانده نشد.', 'locations' => [], 'plans' => [], 'images' => []];
        }

        $locations = [[
            'code'              => self::LOCATION,
            /*
            | 🔴 ستونِ country دو حرفیِ ISO است (string(2)). متنِ فارسی این‌جا
            |    روی SQLiteِ محلی می‌گذرد و روی MariaDB سینک را می‌کشد
            |    (Data too long — دیده‌شده روی پروداکشن). برچسبِ نمایشی از
            |    CloudLocation::COUNTRIES['XX'] می‌آید.
            */
            'country'           => 'XX',
            'city'              => null,
            'provider_location' => 'global',
            'latitude'          => null,
            'longitude'         => null,
        ]];

        // Record the approved release during catalog synchronization only.
        $apps = $this->apps();
        app(SaladOllamaImage::class)->refresh();
        $apps['gpu-ollama']['ref'] = app(SaladOllamaImage::class)->ref();

        $priority = $this->priority();
        $plans = [];
        $skipped = 0;
        $amd = 0;

        foreach ($rows as $g) {
            /*
            | 🔴 کارتِ AMD تا وقتی برنامهٔ سازگار نداریم فروخته نمی‌شود.
            |
            | هر سه برنامهٔ آماده (Ollama، ComfyUI، Jupyter) بیلدِ **CUDA**اند و
            | مستنداتِ خودِ زیرساخت صریح است: «ایمیجِ CUDA نمی‌تواند از GPUِ AMD
            | استفاده کند»؛ AMD ایمیجِ ROCm می‌خواهد. نتیجه روی کارتِ AMD:
            |   Ollama     بالا می‌آید ولی روی CPU — مشتری پولِ GPU می‌دهد
            |   ComfyUI    در لحظهٔ شروع کرش می‌کند (torch.cuda در import)
            |   Jupyter    سالم به‌نظر می‌رسد ولی GPU ندارد — گمراه‌کننده‌ترین
            | و هیچ خطایی سمتِ ما ثبت نمی‌شد: تحویل «موفق» بود.
            |
            | ⚠️ کنار گذاشتن این‌جا، نه بستنِ دستیِ پنج ردیف: کلاسِ AMDِ تازه‌ای که
            |    زیرساخت فردا اضافه کند هم خودبه‌خود بیرون می‌ماند. و چون
            |    syncPlans ردیفِ دیده‌نشده را غیرفعال می‌کند، پلن‌های موجود هم با
            |    همین سینک از فروشگاه بیرون می‌روند — سرویس‌های در حالِ کار دست
            |    نمی‌خورند.
            |
            | اسپکِ کلاسِ GPU فیلدِ vendor ندارد؛ تنها نشانه نام است («AMD RX …»).
            */
            if (self::isAmdGpuClass((string) ($g['name'] ?? ''))) {
                $amd++;

                continue;
            }

            $plan = $this->planFromGpuClass($g, $priority);

            if ($plan === null) {
                $skipped++;

                continue;
            }

            $plans[] = $plan;
        }

        if ($plans === []) {
            return ['ok' => false, 'message' => 'هیچ کلاسِ GPU قابلِ استفاده نبود.', 'locations' => [], 'plans' => [], 'images' => []];
        }

        return [
            'ok'      => true,
            // ⚠️ ردیفِ کنارگذاشته‌شده **شمرده و اعلام** می‌شود. سکوت این‌جا یعنی
            // کارتی که قیمتش را نفهمیدیم بی‌صدا از فروشگاه غایب بماند.
            'message' => trim(
                ($skipped > 0 ? fa_num((string) $skipped).' کلاسِ GPU به‌خاطرِ دادهٔ ناقص کنار گذاشته شد. ' : '')
                .($amd > 0 ? fa_num((string) $amd).' کلاسِ AMD کنار گذاشته شد (برنامه‌های آماده فقط CUDA هستند).' : '')
            ),
            'locations' => $locations,
            'plans'     => $plans,
            'images'    => array_map(
                fn (string $key, array $a) => [
                    'provider_ref' => $a['ref'],
                    'key'          => $key,
                    'kind'         => 'app',
                    'family'       => $key,
                    'version'      => null,
                    'label'        => $a['label'],
                    'arch'         => 'x86',
                ],
                array_keys($apps),
                array_values($apps),
            ),
        ];
    }

    /**
     * یک کلاسِ GPU → یک ردیفِ پلن. `null` یعنی ناقص و باید کنار برود.
     *
     * ⚠️ مشخصاتِ ناقص **رد** می‌شود نه ذخیره با صفر — قاعدهٔ ثبت‌شدهٔ همین حوزه.
     */
    /**
     * آیا این کلاسِ GPU کارتِ AMD است؟ اسپک vendor ندارد؛ نام تنها نشانه است.
     *
     * ⚠️ روی واژهٔ کامل می‌سنجد: «AMD»/«Radeon» به‌عنوانِ کلمه، نه زیررشته —
     *    تا نامی که تصادفاً «amd» در دلِ خود دارد بی‌صدا کنار نرود.
     */
    public static function isAmdGpuClass(string $name): bool
    {
        return preg_match('/\b(AMD|Radeon)\b/i', $name) === 1;
    }

    private function planFromGpuClass(array $g, string $priority): ?array
    {
        $name = trim((string) ($g['name'] ?? ''));
        $ref = trim((string) ($g['id'] ?? ''));

        if ($name === '' || $ref === '') {
            return null;
        }

        $gpuUsd = $this->priceFor($g, $priority);

        if ($gpuUsd === null) {
            return null;
        }

        /*
        | 🔴 اسپک برای max_vcpu/max_ram/max_storage «minimum: 0» دارد و پاسخِ
        |    واقعی همین صفر/غایب را داد. نسخهٔ اول clamp را **پیش از** گارد
        |    می‌زد (همان تلهٔ ثبت‌شدهٔ «بازه پیش از گارد»)، پس صفر بی‌صدا
        |    «۱ هسته / ۱ گیگ / ۱ گیگ» می‌شد: پلنی به‌نامِ CV-1-1 فروخته شد و
        |    ساختش با storage زیرِ کمینهٔ API (۱GiB) کدِ ۴۰۰ گرفت —
        |    سرویسِ #۶۲ روی پروداکشن دقیقاً همین بود.
        |
        |    کلاسِ GPU ماهیتاً مشخصاتِ CPU/RAM «تا سقف» است نه ثابت؛ وقتی
        |    زیرساخت سقف نمی‌گوید، پیکربندیِ فروختنیِ خودمان را می‌فروشیم.
        */
        $rawVcpu = (int) ($g['max_vcpu'] ?? $g['min_vcpu'] ?? 0);
        $rawRam = (int) ($g['max_ram'] ?? $g['min_ram'] ?? 0);
        $rawStorage = (int) ($g['max_storage'] ?? $g['min_storage'] ?? 0);

        $vcpu = $rawVcpu > 0 ? min(16, $rawVcpu) : self::DEFAULT_VCPU;
        $ramMb = $rawRam >= 1024 ? min(61440, $rawRam) : self::DEFAULT_RAM_MB;
        // ⚠️ GiB نه GB: کمینه/بیشینهٔ API دقیقاً 1..250 GiB است (1073741824).
        $diskGb = $rawStorage >= self::GIB
            ? min(250, (int) floor($rawStorage / self::GIB))
            : self::DEFAULT_DISK_GB;

        // Salad GPU rates include vCPU and RAM; adding them again overstates cost.
        $totalUsdHour = $gpuUsd;

        $gpuCount = max(1, (int) ($g['gpu_count'] ?? 1));

        return [
            'provider_ref'      => $ref,
            'provider_location' => 'global',
            'location_code'     => self::LOCATION,
            'vcpu'              => $vcpu,
            'ram_mb'            => $ramMb,
            'disk_gb'           => $diskGb,
            'disk_type'         => 'ssd',
            'traffic_gb'        => 0,
            'cpu_kind'          => 'shared',
            'arch'              => 'x86',
            'cost_eur_cents'    => ($monthlyCents = $this->monthlyEurCents($totalUsdHour)),
            // بهایِ این زیرساخت ذاتاً ساعتی است؛ همان ماهانه ÷ ۷۳۰ به میکرو‌یورو
            'cost_hour_eur_micro' => $monthlyCents > 0
                ? (int) round($monthlyCents / self::HOURS_PER_MONTH * 10_000)
                : null,
            // ⚠️ «پرتقاضا» را همان‌طور که خودشان می‌گویند منتقل می‌کنیم؛
            //    فروشِ کارتی که موجود نیست یعنی پولِ گرفته‌شده و تحویلِ ناممکن.
            'in_stock'          => ! (bool) ($g['is_high_demand'] ?? false),
            'name'              => $name,
            // ── ستون‌های تازهٔ GPU ──
            'gpu_model'         => $name,
            'gpu_count'         => $gpuCount,
            'gpu_vram_mb'       => null,
            // 🔴 همیشه true: حتی بالاترین اولویت هم قطع می‌شود.
            'is_interruptible'  => true,
        ];
    }

    /** Fresh purchase check, before any customer debit or invoice is created. */
    public function purchaseQuote(string $gpuClass): array
    {
        if (! $this->isConfigured()) {
            return ['ok' => false, 'reason' => 'unavailable'];
        }

        try {
            $rows = \Illuminate\Support\Facades\Cache::remember(
                'salad-purchase-classes-'.sha1($this->org()), 60,
                function (): array {
                    $r = $this->req('GET', '/organizations/'.rawurlencode($this->org()).'/gpu-classes');
                    $rows = $this->items($r['body'] ?? []);
                    if (! ($r['ok'] ?? false) || $rows === []) {
                        throw new \RuntimeException('GPU purchase prices unavailable');
                    }
                    return $rows;
                },
            );
            $gpu = collect($rows)->firstWhere('id', $gpuClass);
            if (! $gpu) {
                return ['ok' => false, 'reason' => 'capacity'];
            }
            $rate = $this->priceFor($gpu, $this->priority());
            $usdToman = $this->usdToman();
            if ($rate === null || $usdToman <= 0) {
                return ['ok' => false, 'reason' => 'unavailable'];
            }
            $cost = $rate * $usdToman * (1 + $this->fxFeePct() / 100);
            $markup = app(CloudPricing::class)->marginPct('salad');
            return ['ok' => true, 'cost_hourly_irt' => (int) ceil($cost),
                'minimum_hourly_irt' => (int) ceil($cost * (1 + $markup / 100))];
        } catch (\Throwable) {
            return ['ok' => false, 'reason' => 'unavailable'];
        }
    }

    /** Live capacity for the exact resources and priority used by createServer. */
    public function capacityFor(CloudPlan $plan, bool $fresh = false): array
    {
        $unknown = ['ok' => false, 'available' => null, 'count' => null, 'checked_at' => now()->toIso8601String()];
        if (! $this->isConfigured() || $plan->provider !== 'salad' || blank($plan->provider_ref)
            || $plan->vcpu < 1 || $plan->ram_mb < 1 || $plan->disk_gb < 1) {
            return $unknown;
        }
        $payload = ['gpu_classes' => [(string) $plan->provider_ref], 'cpu' => (int) $plan->vcpu,
            'memory' => (int) $plan->ram_mb, 'storage_amount' => (int) $plan->disk_gb * self::GIB];
        $priority = $this->priority();
        $key = 'salad-exact-capacity:'.sha1($this->org().json_encode($payload).$priority);
        $check = function () use ($payload, $priority, $unknown): array {
            $r = $this->req('POST', '/organizations/'.rawurlencode($this->org()).'/availability/sce-gpu-availability', $payload);
            $count = data_get($r['body'] ?? [], 'available_gpu_'.$priority);
            if (! ($r['ok'] ?? false) || ! is_int($count) || $count < 0) {
                return $unknown;
            }
            // On-call GPUs and a different priority are not immediately allocatable.
            return ['ok' => true, 'available' => $count > 0, 'count' => $count,
                'checked_at' => now()->toIso8601String()];
        };
        try {
            if ($fresh) {
                $result = $check();
                \Illuminate\Support\Facades\Cache::put($key, $result, 30);
                return $result;
            }
            return \Illuminate\Support\Facades\Cache::remember($key, 30, $check);
        } catch (\Throwable) {
            return $unknown;
        }
    }

    /** قیمتِ دلاری/ساعتِ GPU برای اولویتِ خواسته‌شده */
    private function priceFor(array $g, string $priority): ?float
    {
        $prices = $g['prices'] ?? null;

        if (! is_array($prices)) {
            return null;
        }

        foreach ($prices as $p) {
            if (! is_array($p)) {
                continue;
            }

            if (strtolower((string) ($p['priority'] ?? '')) !== $priority) {
                continue;
            }

            // ⚠️ رشته است، نه عدد. `(float)` روی رشتهٔ خالی صفر می‌دهد و صفر
            //    یعنی «رایگان» — پس صریح سنجیده می‌شود.
            $raw = (string) ($p['price'] ?? '');

            if ($raw === '' || ! is_numeric($raw)) {
                return null;
            }

            $v = (float) $raw;

            return $v > 0 ? $v : null;
        }

        return null;
    }

    /**
     * ساختِ «سرور» — این‌جا یعنی گروهِ کانتینر با یک نمونه.
     *
     * 🔴 نامِ قطعی همان محافظِ «دو بار نخر» است که در بقیهٔ درایورها هم هست:
     * `sn-svc-{id}` از بالا می‌آید و این API نام را **یکتا** می‌گیرد، پس تلاشِ
     * دوباره خطای تکراری می‌گیرد نه سرورِ دوم.
     */
    public function createServer(array $spec): array
    {
        $fail = fn (string $m) => ['ok' => false, 'message' => $m, 'ref' => null,
            'ipv4' => null, 'ipv6' => null, 'root_password' => null, 'status' => 'error'];

        if (! $this->isConfigured()) {
            return $fail('این زیرساخت تنظیم نشده است.');
        }

        /*
        | ایمیج اول از **انتخابِ مشتری** می‌آید (image_ref — همان مسیری که همهٔ
        | زیرساخت‌ها دارند)، و تنظیمِ سراسریِ مدیر فقط پشتیبان است.
        */
        $image = trim((string) ($spec['image_ref'] ?? ''));

        if ($image === '') {
            $image = $this->image();
        }

        if ($image === '') {
            // 🔴 بهتر است تحویل نشود تا اینکه کانتینری بالا بیاید که مشتری
            //    راهی به داخلش ندارد. مدیر در تنظیمات ایمیج را می‌گذارد.
            return $fail('ایمیجِ کانتینر برای این زیرساخت تنظیم نشده است.');
        }

        // Pending orders can still point at a saved legacy catalog image.
        // Normalize only new creation; never PATCH existing groups here.
        if (SaladOllamaImage::isOurs($image)) {
            $image = app(SaladOllamaImage::class)->ref();
        }

        $app = $this->appFor($image);

        $name = (string) ($spec['name'] ?? '');

        if ($name === '') {
            return $fail('نامِ سرور خالی است.');
        }

        $planRef = (string) ($spec['plan_ref'] ?? '');

        if ($planRef === '') {
            return $fail('کلاسِ GPU مشخص نشده است.');
        }

        $plan = \App\Models\CloudPlan::query()
            ->where('provider', $this->slug())
            ->where('provider_ref', $planRef)
            ->first();

        if ($plan === null) {
            return $fail('پلنِ خواسته‌شده در کاتالوگ نیست.');
        }

        // Reject known incompatible image/GPU pairs before paid allocation.
        if (! self::imageSupportsGpu($image, (string) $plan->gpu_model)) {
            return $fail('این نسخهٔ برنامه با کارت GPU انتخاب‌شده سازگار نیست؛ ترکیب سازگار انتخاب کنید.');
        }

        $env = $app !== null ? $app['env'] : [];
        $keys = array_values(array_filter((array) ($spec['ssh_keys'] ?? [])));

        if ($keys !== []) {
            // کلید در لحظهٔ ساخت تزریق می‌شود؛ ایمیجِ انتخابی باید آن را
            // بخوانَد و در `authorized_keys` بگذارد.
            $env['SSH_PUBLIC_KEY'] = implode("\n", $keys);
        }

        /*
        | توکنِ دسترسیِ اختصاصیِ این مشتری — فقط برای برنامه‌ای که خودش آن را
        | می‌فهمد (JUPYTER_TOKEN و مانندش). به‌عنوانِ root_password برگردانده
        | می‌شود تا از همان مسیرِ «فقط یک بار نشان بده»ی پنل عبور کند.
        |
        | 🔴 چرا دروازه با authِ خودِ زیرساخت قفل نمی‌شود: آن auth فقط
        |    Salad-Api-Key می‌پذیرد — کلیدِ **کلِ حسابِ ما** — و دادنش به مشتری
        |    یعنی دسترسیِ کامل به کانتینرهای همهٔ مشتریان. حتی دستورهای رسمیِ
        |    خودشان auth:false می‌گذارند.
        */
        $token = null;

        if ($app !== null && filled($app['token_env'])) {
            $token = \Illuminate\Support\Str::random(40);
            $env[$app['token_env']] = $token;
        }

        $body = [
            'name'             => $name,
            'display_name'     => $name,
            'replicas'         => 1,
            'autostart_policy' => true,
            'restart_policy'   => 'always',
            'container'        => [
                'image'     => $image,
                'priority'  => $this->priority(),
                'resources' => [
                    'cpu'            => (int) $plan->vcpu,
                    'memory'         => (int) $plan->ram_mb,
                    'gpu_classes'    => [$planRef],
                    // 🔴 GiB نه GB — کمینهٔ API «۱GiB=1073741824» است؛ ضریبِ
                    //    ده‌دهی برای دیسکِ ۱ گیگی زیرِ کمینه می‌افتاد و کلِ
                    //    ساخت ۴۰۰ می‌گرفت (سرویسِ #۶۲).
                    'storage_amount' => (int) $plan->disk_gb * self::GIB,
                ],
            ],
        ];

        if (($app['key'] ?? null) === 'gpu-ollama') {
            $body['container']['command'] = ['/bin/sh', '-c', self::OLLAMA_START_COMMAND];
        }

        if ($image === self::APPS['gpu-comfyui']['ref']) {
            $body['container']['command'] = ['/bin/sh', '-c', self::COMFYUI_LEGACY_ROUTES_COMMAND];
        }

        /*
        | 🔴 بدونِ این بلوک هیچ نشانی‌ای ساخته نمی‌شود: کانتینر بالا می‌آید،
        |    GPU مصرف می‌کند، و مشتری هیچ راهی به آن ندارد — با تحویلِ «موفق».
        |    پورت از ردیفِ برنامه می‌آید نه حدس؛ برای ایمیجِ دلخواه/ناشناخته
        |    عمداً دروازه روشن نمی‌شود (پورتِ غلط همان خرابیِ خاموش است).
        */
        if ($app !== null) {
            $body['networking'] = [
                'protocol' => 'http',
                'port'     => (int) $app['port'],
                'auth'     => false,
            ];
        }

        if ($env !== []) {
            $body['container']['environment_variables'] = $env;
        }

        // Use HTTP probes for ComfyUI; the current create API caps failures at 20.
        // A running process can still be loading the checkpoint and warming up.
        if (($app['key'] ?? null) === 'gpu-comfyui') {
            $body['readiness_probe'] = [
                'http' => ['path' => '/ready', 'port' => 3000, 'scheme' => 'http', 'headers' => []],
                'initial_delay_seconds' => 0, 'period_seconds' => 2, 'timeout_seconds' => 2,
                'success_threshold' => 1, 'failure_threshold' => 3,
            ];
            $body['startup_probe'] = [
                'http' => ['path' => '/health', 'port' => 3000, 'scheme' => 'http', 'headers' => []],
                'initial_delay_seconds' => 5, 'period_seconds' => 5, 'timeout_seconds' => 10,
                'success_threshold' => 1, 'failure_threshold' => 20,
            ];
        }

        // The official Ollama entrypoint exposes HTTP before the model download
        // finishes. Its marker is written only after the selected model runs.
        if (($app['key'] ?? null) === 'gpu-ollama') {
            $body['readiness_probe'] = [
                'exec' => ['command' => ['test', '-f', '/tmp/ollama_model_ready']],
                'initial_delay_seconds' => 0, 'period_seconds' => 5, 'timeout_seconds' => 2,
                'success_threshold' => 1, 'failure_threshold' => 3,
            ];
        }

        if (($app['key'] ?? null) === 'gpu-jupyter') {
            $body['readiness_probe'] = [
                'http' => ['path' => '/login', 'port' => 8888, 'scheme' => 'http', 'headers' => []],
                'initial_delay_seconds' => 0, 'period_seconds' => 5, 'timeout_seconds' => 2,
                'success_threshold' => 1, 'failure_threshold' => 3,
            ];
        }

        $r = $this->req('POST', $this->proj(), $body);

        if (! $r['ok']) {
            return $fail($r['message']);
        }

        $ref = (string) (data_get($r['body'], 'name') ?: $name);

        return [
            'ok'      => true,
            'message' => '',
            // ⚠️ `ref` نامِ گروه است نه شناسهٔ عددی: همهٔ مسیرهای بعدی
            //    (start/stop/delete/instances) با **نام** کار می‌کنند.
            'ref'           => $ref,
            // IP در لحظهٔ ساخت وجود ندارد؛ بعد از تخصیصِ نمونه می‌آید و
            // `serverStatus()` آن را می‌نشاند.
            'ipv4'          => null,
            'ipv6'          => null,
            'root_password' => $token,
            // 'building' نه 'provisioning' — سینکِ وضعیت فقط building/unknown را برمی‌دارد
            'status'        => 'building',
            'raw'           => is_array($r['body']) ? $r['body'] : [],
        ];
    }

    /**
     * 🔴 تعمیرِ سرورِ Ollamaای که بی‌`OLLAMA_MODEL_NAME` ساخته شد (مهر ۱۴۰۵).
     *
     * آن سرورها در حلقهٔ ری‌استارت‌اند و دیپلویِ کدِ درست نجاتشان نمی‌دهد، چون
     * env فقط لحظهٔ ساخت فرستاده می‌شود. این متد همان گروه را درجا PATCH می‌کند —
     * نه حذف و ساختِ دوباره (که نامِ دروازه و توکنِ مشتری را عوض می‌کرد).
     *
     * ⚠️ PATCHِ این زیرساخت `environment_variables` را **جایگزین** می‌کند، ادغام
     *    نمی‌کند. فرستادنِ تنها همان یک کلید `OLLAMA_HOST` را پاک می‌کرد و سرور
     *    این‌بار بالا می‌آمد ولی پشتِ دروازهٔ IPv6 بی‌صدا جواب نمی‌داد. پس کلِ نقشه
     *    فرستاده می‌شود: پیش‌فرض‌های برنامه، روی آن env فعلیِ گروه، روی آن مدل.
     * ⚠️ فقط ایمیجِ Ollama و فقط اگر مدل خالی باشد؛ هیچ‌چیز خریده نمی‌شود.
     *
     * @return array{ok:bool,changed:bool,message:string}
     */
    public function ensureOllamaModelEnv(string $ref, bool $dryRun = false): array
    {
        $r = $this->req('GET', $this->proj('/'.rawurlencode($ref)));

        if (! $r['ok']) {
            return ['ok' => false, 'changed' => false, 'message' => $r['message']];
        }

        $app = $this->appFor((string) data_get($r['body'], 'container.image', ''));

        if (($app['key'] ?? null) !== 'gpu-ollama') {
            return ['ok' => true, 'changed' => false, 'message' => 'ایمیجِ Ollama نیست.'];
        }

        $current = (array) data_get($r['body'], 'container.environment_variables', []);

        if (filled($current['OLLAMA_MODEL_NAME'] ?? null)) {
            return ['ok' => true, 'changed' => false, 'message' => 'مدل از قبل تنظیم است.'];
        }

        if ($dryRun) {
            return ['ok' => true, 'changed' => false, 'message' => 'نیازمندِ تعمیر (اجرای آزمایشی).'];
        }

        $env = array_merge($app['env'], $current, ['OLLAMA_MODEL_NAME' => self::OLLAMA_PRELOAD_MODEL]);

        $p = $this->req('PATCH', $this->proj('/'.rawurlencode($ref)), [
            'container' => ['environment_variables' => $env],
        ]);

        return ['ok' => $p['ok'], 'changed' => $p['ok'], 'message' => $p['message']];
    }

    /**
     * وضعیتِ زنده + IP و پورتِ SSH از **نمونه**، نه از گروه.
     *
     * ⚠️ گروه فقط وضعیتِ کلی دارد؛ نشانیِ واقعی روی نمونه است و تا وقتی گره
     * تخصیص نخورده اصلاً وجود ندارد.
     */
    /** Only explicit readiness delivers; only stopped plus zero instances confirms cost stopped. */
    public function gpuDeliveryState(string $ref): array
    {
        $group = $this->req('GET', $this->proj('/'.rawurlencode($ref)));
        if (! $group['ok']) {
            return ['ok' => $group['status'] === 404, 'exists' => $group['status'] !== 404,
                'ready' => false, 'stopped' => $group['status'] === 404, 'state' => 'unknown'];
        }
        $state = strtolower((string) data_get($group['body'], 'current_state.status', ''));
        $hostname = $this->gatewayHostname($group['body'] ?? []);
        $nodes = $this->req('GET', $this->proj('/'.rawurlencode($ref).'/instances'));
        $nodes['ok'] = $nodes['ok'] && is_array(data_get($nodes['body'], 'instances'));
        $ready = false;
        if ($nodes['ok']) {
            foreach ($this->items($nodes['body']) as $node) {
                $ready = $ready || (strtolower((string) ($node['state'] ?? '')) === 'running'
                    && ($node['started'] ?? false) === true && ($node['ready'] ?? false) === true);
            }
        }
        $providerReady = $state === 'running' && $ready;
        $gatewayReady = $providerReady && $hostname !== null;
        if ($providerReady && ! $gatewayReady) {
            ErrorTracker::noteOnce('provision', 'GPU control-plane gateway DNS is unavailable or invalid: '.$ref, 900, includeRequestContext: false);
        }
        return ['ok' => $nodes['ok'] || $state === 'failed', 'exists' => true, 'state' => $state,
            'hostname' => $hostname,
            'ready' => $gatewayReady,
            'stopped' => $state === 'stopped' && $nodes['ok'] && count($this->items($nodes['body'])) === 0];
    }

    /** Exact group identity and an empty, valid instance list; no power/delete call. */
    public function closedBillingState(string $ref, ?CloudInstance $instance = null): array
    {
        $collection = $this->proj();
        $group = $this->req('GET', $collection.'/'.rawurlencode($ref));
        if ($group['status'] === 404 && $instance !== null
            && $instance->provider === $this->slug() && $instance->provider_ref === $ref
            && $ref === 'sn-svc-'.$instance->service_id && $instance->created_at !== null
            && $this->closedGroupMissingFromOriginalProject($instance, $collection)) {
            return ['ok' => true, 'outcome' => 'deleted'];
        }
        if (! $group['ok'] || (string) data_get($group['body'], 'name', '') !== $ref) {
            return ['ok' => false, 'outcome' => 'unknown'];
        }
        $state = strtolower((string) data_get($group['body'], 'current_state.status', ''));
        $nodes = $this->req('GET', $this->proj('/'.rawurlencode($ref).'/instances'));
        $instances = data_get($nodes['body'], 'instances');
        if (! $nodes['ok'] || ! is_array($instances) || ! array_is_list($instances)) {
            return ['ok' => false, 'outcome' => 'unknown'];
        }
        $counts = data_get($group['body'], 'current_state.instance_status_counts');
        $countsValid = is_array($counts) && $counts !== [];
        foreach ((array) $counts as $count) {
            if (! is_numeric($count) || (float) $count !== 0.0) { $countsValid = false; }
        }
        return ['ok' => true, 'outcome' => $state === 'stopped' && $instances === [] && $countsValid
            ? 'stopped_empty' : 'present', 'state' => $state, 'instance_count' => count($instances)];
    }

    /** Corroborate an exact group 404 against the full, unpaginated project inventory. */
    private function closedGroupMissingFromOriginalProject(CloudInstance $instance, string $collection): bool
    {
        $response = $this->req('GET', $collection);
        $body = $response['body'];
        if ($response['status'] !== 200 || !is_array($body) || array_keys($body) !== ['items']
            || !is_array($body['items']) || !array_is_list($body['items']) || $body['items'] === []) {
            return false;
        }

        // Legacy rows store the group name but not its project. Require both durable scope
        // settings to predate the instance. Read them uncached after the supplier reads.
        $scope = Setting::query()->whereIn('key', ['salad_org', 'salad_project'])
            ->where('created_at', '<', $instance->created_at)->where('updated_at', '<', $instance->created_at)
            ->pluck('value', 'key');
        if (!$scope->has(['salad_org', 'salad_project'])) {
            return false;
        }
        $org = trim((string) $scope['salad_org']);
        $project = trim((string) $scope['salad_project']);
        $project = $project === '' ? 'default' : $project;
        if ($org === '' || $collection !== '/organizations/'.rawurlencode($org).'/projects/'.rawurlencode($project).'/containers') {
            return false;
        }

        $names = [];
        $ids = [];
        foreach ($body['items'] as $row) {
            $name = $row['name'] ?? null;
            $id = $row['id'] ?? null;
            if (($row['organization_name'] ?? null) !== $org || ($row['project_name'] ?? null) !== $project
                || !is_string($name) || trim($name) === '' || $name === $instance->provider_ref
                || !is_string($id) || !\Illuminate\Support\Str::isUuid($id)
                || isset($names[$name]) || isset($ids[strtolower($id)])) {
                return false;
            }
            $names[$name] = true;
            $ids[strtolower($id)] = true;
        }
        return true;
    }

    /** Retention release/retry may touch only the exact, unchanged stopped run. */
    public function gpuIdleReleaseState(string $ref, string $expectedRun): string
    {
        if ($ref === '' || ! preg_match('/\A[0-9a-f]{64}\z/D', $expectedRun)) {
            return 'unknown';
        }
        $group = $this->req('GET', $this->proj('/'.rawurlencode($ref)));
        if (! $group['ok']) {
            return $group['status'] === 404 ? 'absent' : 'unknown';
        }
        $nodes = $this->req('GET', $this->proj('/'.rawurlencode($ref).'/instances'));
        $proof = $nodes['ok'] ? SaladIdleProof::fromGroup($ref, (array) $group['body'],
            data_get($nodes['body'], 'instances')) : null;

        return ($proof['run'] ?? null) === $expectedRun ? 'stopped_match' : 'unknown';
    }

    /** Resolve at connection time only. Never reuse the stored VPS IP or a cached status. */
    public function resolveSshTarget(CloudInstance $instance): ?array
    {
        $service = $instance->service;
        if (! $service || $instance->provider !== $this->slug() || ! $instance->isGpuApp()
            || $instance->provider_ref !== 'sn-svc-'.$service->id || $service->status !== 'active'
            || $service->provision_status !== 'done' || $instance->status !== 'running' || ! $instance->isDelivered()) {
            return null;
        }
        $path = $this->proj('/'.rawurlencode($instance->provider_ref));
        $group = $this->req('GET', $path);
        if ($group['status'] !== 200 || ! is_array($group['body'])
            || ($group['body']['name'] ?? null) !== $instance->provider_ref
            || data_get($group['body'], 'current_state.status') !== 'running'
            || ! $instance->hostname || $this->gatewayHostname($group['body']) !== $instance->hostname) {
            return null;
        }
        $list = $this->req('GET', $path.'/instances');
        $nodes = data_get($list['body'], 'instances');

        return $list['status'] === 200 && is_array($nodes) ? GpuWorkspace::sshTarget($nodes) : null;
    }

    public function serverStatus(string $ref): array
    {
        $r = $this->req('GET', $this->proj('/'.rawurlencode($ref)));

        if (! $r['ok']) {
            return ['ok' => false, 'message' => $r['message'], 'status' => 'unknown',
                'ipv4' => null, 'ipv6' => null, 'traffic_used_gb' => null];
        }

        $status = $this->mapStatus((string) data_get($r['body'], 'current_state.status', ''));

        $inst = $this->req('GET', $this->proj('/'.rawurlencode($ref).'/instances'));
        $ip = null;
        $nodeState = null;
        $nodePct = null;
        $usage = null;
        $ready = false;

        if ($status === 'running' && ! $inst['ok']) {
            return ['ok' => false, 'message' => $inst['message'], 'status' => 'unknown',
                'ipv4' => null, 'ipv6' => null, 'traffic_used_gb' => null];
        }

        if ($inst['ok']) {
            foreach ($this->items($inst['body']) as $i) {
                // وضعیتِ ریزِ گره — تنها منبعِ «الان دقیقاً کجاییم» در حینِ ساخت
                if ($nodeState === null && filled($i['state'] ?? null)) {
                    $nodeState = strtolower((string) $i['state']);

                    /*
                    | درصدِ واقعیِ دانلود روی خودِ گره (کسری از ۰ تا ۱). این
                    | کندترین فازِ تحویل است — گره‌ها اینترنتِ خانگی دارند —
                    | پس همین عدد است که مشتری را از «خراب شده؟» نجات می‌دهد.
                    | نبودش عیب نیست؛ برچسب بی‌درصد نشان داده می‌شود.
                    */
                    if (is_numeric($i['pulling_progress'] ?? null)) {
                        $nodePct = max(0, min(100, (int) round(((float) $i['pulling_progress']) * 100)));
                    }
                }

                $nodeReady = strtolower((string) ($i['state'] ?? '')) === 'running'
                    && ($i['started'] ?? false) === true && ($i['ready'] ?? false) === true;

                if (filled($i['ssh_ip'] ?? null) && ($ip === null || $nodeReady)) {
                    $ip = (string) $i['ssh_ip'];
                }

                if ($nodeReady && count($this->items($inst['body'])) === 1) {
                    $usage = GpuWorkspace::usage($i);
                }
                $ready = $ready || $nodeReady;
            }
        }

        if ($nodeState === null && $inst['ok']) {
            $counts = (array) data_get($r['body'], 'current_state.instance_status_counts', []);
            foreach (['allocating', 'downloading', 'creating', 'starting'] as $phase) {
                if ((int) ($counts[$phase.'_count'] ?? 0) > 0) {
                    $nodeState = $phase;
                    break;
                }
            }
        }

        $hostname = $this->gatewayHostname($r['body'] ?? []);
        // Group "running" only means deployment finished, not that traffic is safe.
        if ($status === 'running' && ! $ready) {
            $status = 'building';
            if ($nodeState === 'running') {
                $nodeState = 'starting';
            }
        } elseif ($status === 'running') {
            if ($hostname === null) {
                ErrorTracker::noteOnce('provision', 'GPU control-plane gateway DNS is unavailable or invalid: '.$ref, 900, includeRequestContext: false);
                $status = 'building';
                $nodeState = 'gateway';
            } else {
                $nodeState = 'running';
            }
        }

        return [
            'ok'      => true,
            'message' => '',
            'status'  => $status,
            'ipv4'    => $ip,
            'ipv6'    => null,
            /*
            | جزئیاتِ زندهٔ ساخت — برای نوارِ پیشرفتِ صفحهٔ مشتری.
            |
            | 🔴 درصدِ این‌جا **واقعی** است، نه ساختگی: زیرساخت در
            | current_state.description متنِ «Pulling, N% complete» می‌دهد
            | (کشیدنِ ایمیج به رجیستریِ خودش — کندترین بخشِ تحویلِ GPU).
            | بعد از آن، state خودِ نمونه (allocating/downloading/creating)
            | می‌گوید گره در چه مرحله‌ای است. قاعدهٔ «عددِ من‌درآوردی ممنوع»
            | سرِ جایش است — هر چه این‌جا نیست، صفحه هم نشان نمی‌دهد.
            */
            'build'   => $status === 'running' ? null : $this->buildDetail(
                (string) data_get($r['body'], 'current_state.description', ''),
                $nodeState,
                $nodePct,
            ),
            /*
            | نشانیِ دروازه — این همان چیزی است که مشتری واقعاً با آن کار
            | می‌کند (نه IP). سینکِ وضعیت آن را در hostname نمونه می‌نشاند.
            */
            'hostname' => $hostname,
            'traffic_used_gb' => null,
            // Internal, sanitized evidence; never expose raw provider data
            // or infer an empty group from a failed instance-list request.
            'gpu_usage' => $status === 'running' ? $usage : null,
            'gpu_idle_proof' => $inst['ok']
                ? SaladIdleProof::fromGroup($ref, (array) $r['body'], data_get($inst['body'], 'instances'))
                : null,
            'raw'     => is_array($r['body']) ? $r['body'] : [],
        ];
    }

    /**
     * فازِ ساخت از دادهٔ خامِ زیرساخت — یا null اگر چیزی برای گفتن نیست.
     *
     * @return array{phase: string, pull_pct: int|null}|null
     */
    private function buildDetail(string $description, ?string $nodeState, ?int $nodePct = null): ?array
    {
        if ($nodeState === 'gateway') {
            return ['phase' => 'gateway', 'pull_pct' => null];
        }
        /*
        | «Pulling, 24% complete» — درصدِ واقعیِ آماده‌سازیِ ایمیج در زیرساخت.
        | ⚠️ تا وقتی این متن هست، هنوز هیچ گره‌ای تخصیص نگرفته؛ فازِ گره‌ها
        | بعد از تمام‌شدنِ همین شروع می‌شود.
        */
        if (preg_match('/pulling\D*(\d{1,3})\s*%/i', $description, $m)) {
            return ['phase' => 'pulling', 'pull_pct' => min(100, (int) $m[1])];
        }

        // فازهای شناخته‌شدهٔ گره — ناشناخته عمداً پاس داده نمی‌شود (برچسبِ
        // ترجمه‌نشده روی صفحهٔ مشتری از نبودِ ریزمرحله بدتر است). درصدِ
        // pulling_progress فقط در فازِ downloading معنی دارد.
        if (in_array($nodeState, ['allocating', 'downloading', 'creating', 'starting'], true)) {
            return ['phase' => $nodeState, 'pull_pct' => $nodeState === 'downloading' ? $nodePct : null];
        }

        return ['phase' => 'checking', 'pull_pct' => null];
    }

    /** وضعیتِ آنها → واژگانِ ما */
    /*
    | 🔴 خروجی باید در واژگانِ رسمیِ cloud_instances باشد:
    |    running | off | building | error | deleted | unknown.
    |
    |    نسخهٔ اول 'provisioning' و 'stopped' برمی‌گرداند — دو مقداری که هیچ
    |    مصرف‌کننده‌ای نمی‌فهمید. بدترین عارضه‌اش: cloud:sync-instances فقط
    |    building/unknown را برمی‌دارد، پس نمونهٔ 'provisioning' برای همیشه از
    |    دیدِ سینک نامرئی می‌مانْد: IP و نشانیِ دروازه هرگز نمی‌نشست، تحویل
    |    هرگز کامل نمی‌شد، ماشین آن‌طرف روشن بود و پولش پای ما — بی‌هیچ خطایی.
    */
    private function mapStatus(string $s): string
    {
        return match (strtolower($s)) {
            'running'              => 'running',
            'stopped', 'succeeded' => 'off',
            'failed'               => 'error',
            'pending', 'deploying' => 'building',
            default                => 'unknown',
        };
    }

    /**
     * فهرستِ همهٔ گروه‌ها — پایهٔ گزارشِ «سرورِ یتیم».
     *
     * ⚠️ شکستِ خواندن **صریح** برمی‌گردد، نه فهرستِ خالی: فهرستِ خالیِ موفق
     * یعنی گزارش بگوید همهٔ سرورهای مشتریان ناپدید شده‌اند.
     */
    public function listServers(): array
    {
        if (! $this->isConfigured()) {
            return ['ok' => false, 'message' => 'تنظیم نشده است.', 'servers' => []];
        }

        $r = $this->req('GET', $this->proj());

        if (! $r['ok']) {
            return ['ok' => false, 'message' => $r['message'], 'servers' => []];
        }

        $servers = [];

        foreach ($this->items($r['body']) as $g) {
            $name = (string) ($g['name'] ?? '');

            if ($name === '') {
                continue;
            }

            $servers[] = [
                'ref'      => $name,
                'name'     => (string) ($g['display_name'] ?? $name),
                'status'   => $this->mapStatus((string) data_get($g, 'current_state.status', '')),
                'ipv4'     => null,
                'ipv6'     => null,
                'plan'     => null,
                'location' => self::LOCATION,
                'created'  => $g['create_time'] ?? null,
            ];
        }

        return ['ok' => true, 'message' => '', 'servers' => $servers];
    }

    /**
     * روشن/خاموش. «راه‌اندازیِ دوباره» این‌جا stop سپس start نیست — خودشان
     * مسیرِ restart روی **نمونه** دارند، ولی نمونه ممکن است اصلاً وجود نداشته
     * باشد. پس reboot را صریح رد می‌کنیم تا دکمه‌ای که کاری نمی‌کند نماند.
     */
    public function power(string $ref, string $action): array
    {
        $path = match ($action) {
            'on'  => '/start',
            'off', 'shutdown' => '/stop',
            default => null,
        };

        if ($path === null) {
            return ['ok' => false, 'message' => 'این عملیات برای سرورِ GPU در دسترس نیست.'];
        }

        $r = $this->req('POST', $this->proj('/'.rawurlencode($ref).$path));

        return ['ok' => $r['ok'], 'message' => $r['ok'] ? '' : $r['message']];
    }

    /**
     * حذفِ واقعی.
     *
     * ⚠️ ۴۰۴ = «از قبل نبود» = **موفق** — همان قاعدهٔ هر درایورِ دیگر. بی‌این،
     * یک سرویسِ خاتمه‌یافته تا ابد در صفِ آزادسازی می‌مانْد.
     */
    public function deleteServer(string $ref): array
    {
        $r = $this->req('DELETE', $this->proj('/'.rawurlencode($ref)));

        if (! $r['ok'] && $r['status'] === 404) {
            return ['ok' => true, 'message' => 'سرور از قبل حذف شده بود.'];
        }

        return ['ok' => $r['ok'], 'message' => $r['ok'] ? '' : $r['message']];
    }
}
