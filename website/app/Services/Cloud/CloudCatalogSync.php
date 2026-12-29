<?php

namespace App\Services\Cloud;

use App\Models\CloudImage;
use App\Models\CloudLocation;
use App\Models\CloudPlan;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Schema;

/**
 * همگام‌سازیِ کاتالوگِ ابری از همهٔ ارائه‌دهنده‌ها.
 *
 * سه قاعدهٔ سخت که از تجربهٔ همین پروژه آمده‌اند:
 *
 * ۱) **هیچ‌وقت حذف نکن، غیرفعال کن.** اگر ارائه‌دهنده پلنی را برداشت و ما ردیف
 *    را DELETE کنیم، سرویسِ فعالِ مشتری به پلنِ ناموجود اشاره می‌کند و صفحهٔ
 *    پنلش می‌شکند. `is_active=false` هم فروش را می‌بندد هم تاریخ را نگه می‌دارد.
 *
 * ۲) **برچسبِ دستیِ مدیر را بازنویسی نکن.** اگر مدیر برای «آلمان — فرانکفورت»
 *    نامِ فارسیِ دلخواه گذاشت، سینکِ بعدی نباید پاکش کند.
 *
 * ۳) **قیمتِ صفر ذخیره نکن.** اگر نرخِ یورو در دسترس نبود، `price_irt` صفر
 *    می‌ماند و `scopeSellable` خودش پلن را از فروشگاه بیرون می‌گذارد — بهتر از
 *    فروختنِ سرورِ ۵۰ یورویی به قیمتِ صفر.
 */
class CloudCatalogSync
{
    public function __construct(
        private CloudManager $manager,
        private CloudPricing $pricing,
    ) {}

    /**
     * @return array{ok:bool,providers:array<string,array{ok:bool,message:string,locations:int,plans:int,images:int}>,rate:int}
     */
    public function sync(?string $only = null, bool $preserveVerifiedOffers = false): array
    {
        return app(CatalogRefreshRequests::class)->exclusive(fn () => $this->performSync($only, $preserveVerifiedOffers));
    }

    /** Hourly quote/availability refresh, exclusively scoped to the six GPU SKUs. */
    public function syncRobotGpu(): array
    {
        return app(CatalogRefreshRequests::class)->exclusive(function (): array {
            $driver = $this->manager->driver('hetzner-robot');
            if (! $driver instanceof HetznerRobotClient || ! $driver->isConfigured()
                || ! Schema::hasTable('cloud_plans') || ! Schema::hasColumn('cloud_plans', 'network_terms')) {
                return ['ok' => true, 'skipped' => true, 'plans' => 0];
            }
            $scope = fn () => CloudPlan::where('provider', 'hetzner-robot')->whereIn('provider_ref', RobotGpuCatalog::ids());
            try {
                $catalog = $driver->fetchDedicatedGpuCatalog();
                if (! ($catalog['ok'] ?? false)) {
                    throw new \RuntimeException('Dedicated GPU quote unavailable.');
                }
                $count = \Illuminate\Support\Facades\DB::transaction(function () use ($catalog, $scope): int {
                    $codes = array_column($catalog['plans'], 'location_code');
                    $locations = array_filter($catalog['locations'], fn ($row) => in_array($row['code'], $codes, true));
                    if (config('robot_gpu_launch.paid_contract_installed', false) === true) {
                        $this->syncLocations($locations);
                        $this->syncImages('hetzner-robot', $catalog['images'], [], false);
                    } else {
                        // Preview pricing needs the dedicated rows, not changes
                        // to existing shared location labels or Linux images.
                        $known = CloudLocation::whereIn('code', $codes)->pluck('code')->all();
                        $this->syncLocations(array_filter($locations, fn ($row) => ! in_array($row['code'], $known, true)));
                    }
                    $count = $this->syncPlans('hetzner-robot', $catalog['plans'], [], RobotGpuCatalog::ids());
                    $verified = $scope()->where('is_active', true)->get()
                        ->filter(fn (CloudPlan $plan) => app(RobotGpuSales::class)->freshQuote($plan))
                        ->modelKeys();
                    app(CloudPricingSnapshot::class)->revalidatePlans(array_map('intval', $verified));
                    return $count;
                });
                \App\Services\SiteMenu::forget();
                \App\Services\Cloud\CloudCountry::forget();
                return ['ok' => true, 'plans' => $count];
            } catch (\Throwable $e) {
                // An unavailable/malformed GPU quote never suppresses the
                // ordinary Robot catalog or leaves its expensive SKUs sellable.
                $scope()->update(['is_active' => false]);
                \App\Support\ErrorTracker::noteOnce('pricing', 'Dedicated GPU quote refresh requires revalidation.', 3600);
                return ['ok' => false, 'plans' => 0];
            }
        });
    }

    private function performSync(?string $only, bool $preserveVerifiedOffers): array
    {
        if (! Schema::hasTable('cloud_plans')) {
            return ['ok' => false, 'providers' => [], 'rate' => 0, 'message' => 'جدول‌های ابری ساخته نشده‌اند — اول مهاجرت را بزنید.'];
        }

        $rate = $this->pricing->eurToToman();
        $report = [];

        foreach ($this->manager->configured() as $slug => $driver) {
            if ($only !== null && $only !== $slug) {
                continue;
            }

            try {
                $report[$slug] = $this->syncOne($slug, $driver, $preserveVerifiedOffers);
            } catch (\Throwable $e) {
                // یک ارائه‌دهندهٔ خراب نباید سینکِ دیگری را بخواباند
                app(CloudPricingSnapshot::class)->excludeProvider($slug, 'invalid_quote');
                Log::error('cloud.sync.failed', ['provider' => $slug, 'err' => $e->getMessage()]);

                $report[$slug] = [
                    'ok' => false, 'message' => 'خطای غیرمنتظره: '.$e->getMessage(),
                    'locations' => 0, 'plans' => 0, 'images' => 0,
                ];
            }
        }

        // منوی سایت از همین کاتالوگ ساخته می‌شود؛ بی‌این، مکانِ تازه تا ۱۰ دقیقه
        // در منو دیده نمی‌شد و مدیر فکر می‌کرد همگام‌سازی کار نکرده.
        \App\Services\SiteMenu::forget();
        \App\Services\Cloud\CloudCountry::forget();

        $costAlert = $this->costIncreaseSummary();

        if ($costAlert !== null) {
            $report['__cost'] = $costAlert;
        }

        $warning = $this->crossProviderSanity();

        if ($warning !== null) {
            $report['__sanity'] = $warning;
        }

        return [
            'ok'        => $report !== [] && collect($report)->contains('ok', true),
            'providers' => $report,
            'rate'      => $rate,
        ];
    }

    /** @return array{ok:bool,message:string,locations:int,plans:int,images:int} */
    private function syncOne(string $provider, CloudProvider $driver, bool $preserveVerifiedOffers): array
    {
        try {
            $cat = $driver->fetchCatalog();
        } catch (\Illuminate\Http\Client\ConnectionException $e) {
            $cat = ['ok' => false, 'reason' => 'connection_failed'];
        }

        if (! ($cat['ok'] ?? false)) {
            $reason = $cat['reason'] ?? 'supplier_cost_read_failed';
            app(CloudPricingSnapshot::class)->excludeProvider($provider,
                CloudPricingSnapshot::safeFailure(is_string($reason) ? $reason : 'invalid_quote'));
            return [
                'ok' => false, 'message' => (string) ($cat['message'] ?? 'کاتالوگ خوانده نشد.'),
                'locations' => 0, 'plans' => 0, 'images' => 0,
            ];
        }

        $locations = $this->syncLocations((array) $cat['locations']);
        $unverifiedLocations = in_array($provider, ['lightnode', 'arvan'], true) ? ($cat['unverified_locations'] ?? []) : [];
        // Arvan's marker concerns size evidence only. Its image reader must
        // still complete normally before this catalog can be applied.
        $images    = $this->syncImages($provider, (array) $cat['images'], $provider === 'lightnode' ? $unverifiedLocations : []);
        $plans     = $this->syncPlans($provider, (array) $cat['plans'], $unverifiedLocations);
        if ($plans > 0 && ! in_array($provider, CloudCatalogRepricer::NORMALIZED_PROVIDERS, true)) {
            CloudPricingSnapshot::confirmCatalog($provider);
        }

        return [
            // پیامِ توضیحیِ درایور را نگه می‌داریم: «۴۰ محصول خوانده شد ولی هیچ
            // پلنی ساخته نشد چون…». بی‌این، گزارش فقط «۰ پلن» می‌گفت و هیچ
            // سرنخی از علت نمی‌داد.
            'ok' => true, 'message' => (string) ($cat['message'] ?? ''),
            'locations' => $locations, 'plans' => $plans, 'images' => $images,
        ];
    }

    // ───────────────────────── مکان‌ها ─────────────────────────

    private function syncLocations(array $rows): int
    {
        $n = 0;

        foreach ($rows as $r) {
            $code = (string) ($r['code'] ?? '');

            if ($code === '') {
                continue;
            }

            $loc = CloudLocation::firstOrNew(['code' => $code]);

            /*
            | گاردِ ریشه‌ای — ممیزی ۷ (CTO): «بدونِ این، هر ۳۰۱ در importِ بعدی
            | دوباره تولید می‌شود.» کدِ «گروهِ محصول به‌جای شهر» (de-de-dedicated،
            | ru-intel، ws-…) دیگر **هرگز ردیفِ تازه** نمی‌سازد — دو بار این باگ
            | از دو درایورِ مختلف وارد جدول شد و ۲۲+۲۱ صفحهٔ تکراری/خالی ساخت.
            | ردیفِ موجود به‌روز می‌ماند (پلن‌هایش زنده‌اند)؛ فقط تولد ممنوع است.
            */
            if (! $loc->exists && CloudLocation::isLegacyCode($code)) {
                \App\Support\ErrorTracker::noteOnce(
                    'cloud',
                    'سینکِ کاتالوگ کدِ مکانِ نامعتبر داد و رد شد: '.$code.' (گروهِ محصول به‌جای شهر — ممیزی ۷)',
                    86400,
                    ['code' => $code]
                );

                continue;
            }

            // ستون‌های واقعی همیشه تازه می‌شوند…
            $loc->country = (string) ($r['country'] ?? $loc->country ?? '');
            $loc->city = $r['city'] ?? $loc->city;
            $loc->latitude = $r['latitude'] ?? $loc->latitude;
            $loc->longitude = $r['longitude'] ?? $loc->longitude;

            // …ولی برچسبِ دستیِ مدیر و پرچم دست نمی‌خورند
            if (! $loc->exists) {
                $meta = CloudLocation::COUNTRIES[strtoupper((string) $loc->country)] ?? null;
                $loc->flag = $meta['flag'] ?? null;
                $loc->is_active = true;
                $loc->sort = 0;
            }

            $loc->save();
            $n++;
        }

        return $n;
    }

    // ───────────────────────── ایمیج‌ها ─────────────────────────

    private function syncImages(string $provider, array $rows, array $unverifiedLocations, bool $retireMissing = true): int
    {
        $seen = [];
        $requirements = [];
        $n = 0;

        foreach ($rows as $r) {
            $ref = (string) ($r['provider_ref'] ?? '');
            $key = (string) ($r['key'] ?? '');

            if ($ref === '' || $key === '') {
                continue;
            }

            CloudImage::updateOrCreate(
                ['provider' => $provider, 'provider_ref' => $ref],
                [
                    'key'         => $key,
                    'kind'        => (string) ($r['kind'] ?? 'os'),
                    'family'      => $r['family'] ?? null,
                    'version'     => $r['version'] ?? null,
                    'label'       => (string) ($r['label'] ?? $key),
                    'arch'        => (string) ($r['arch'] ?? 'x86'),
                    'min_disk_gb' => (int) ($r['min_disk_gb'] ?? 0),
                    'min_ram_mb'  => (int) ($r['min_ram_mb'] ?? 0),
                    'is_active'   => true,
                ]
            );

            $seen[] = $ref;
            $requirements[$key] = [
                'disk' => max((int) ($requirements[$key]['disk'] ?? 0), (int) ($r['min_disk_gb'] ?? 0)),
                'ram'  => max((int) ($requirements[$key]['ram'] ?? 0), (int) ($r['min_ram_mb'] ?? 0)),
            ];
            $n++;
        }

        /*
        | بعضی منطقه‌های آروان برای یک ایمیج همان فیلدهای نیازمندی را صفر یا
        | خالی می‌دهند و منطقه‌ای دیگر مقدار واقعی را برمی‌گرداند. چون جدول
        | cloud_images ستون منطقه ندارد، یک ردیف صفر می‌توانست گارد فروش را
        | دور بزند. محافظه‌کارانه بیشترین نیازِ همان کلید/ارائه‌دهنده روی همهٔ
        | ردیف‌های منطقه‌ای اعمال می‌شود.
        */
        foreach ($requirements as $key => $need) {
            /*
            | PHP کلیدهای رشته‌ایِ تماماً عددی (مثل Windows "2025" یا Debian
            | "13") را در آرایه به int تبدیل می‌کند. اگر همان int به MariaDB
            | bind شود، ستون varchar را عددی مقایسه می‌کند و روی کلیدهایی مثل
            | "26-04" با Truncated incorrect DECIMAL value می‌ترکد. cast صریح
            | هم مقایسه را رشته‌ای نگه می‌دارد هم sync را برای کل کاتالوگ پایدار.
            */
            CloudImage::where('provider', $provider)->where('key', (string) $key)->update([
                'min_disk_gb' => (int) $need['disk'],
                'min_ram_mb'  => (int) $need['ram'],
            ]);
        }

        // ایمیجِ برداشته‌شده: غیرفعال، نه حذف (ممکن است سرورِ فعالی رویش باشد)
        if ($retireMissing && $seen !== []) {
            $missing = CloudImage::where('provider', $provider)->whereNotIn('provider_ref', $seen);
            if ($unverifiedLocations !== []) {
                $unverifiedImages = (clone $missing)->pluck('provider_ref')->filter(
                    fn (string $ref) => in_array(explode('|', $ref, 2)[0], $unverifiedLocations, true)
                );
                $missing->whereNotIn('provider_ref', $unverifiedImages);
            }
            $missing->update(['is_active' => false]);
        }

        return $n;
    }

    // ───────────────────────── پلن‌ها ─────────────────────────

    private function syncPlans(string $provider, array $rows, array $unverifiedLocations = [], ?array $onlyRefs = null): int
    {
        $seen = [];
        $n = 0;

        // A failed Arvan size read says nothing about availability in that
        // exact provider region. Quarantine before applying peer rows. City
        // codes can be shared by several regions, so do not let a healthy
        // peer overwrite an unresolved region's existing product identity.
        $unknownArvanKeys = [];
        if ($provider === 'arvan' && $unverifiedLocations !== []) {
            $unknownArvanPlans = CloudPlan::where('provider', $provider)
                ->whereIn('provider_location', $unverifiedLocations)
                ->when($onlyRefs !== null, fn ($q) => $q->whereIn('provider_ref', $onlyRefs))
                ->get(['id', 'provider_ref', 'location_code', 'is_active']);
            foreach ($unknownArvanPlans as $plan) {
                $unknownArvanKeys[$plan->provider_ref.'@'.$plan->location_code] = true;
            }
            $ids = $unknownArvanPlans->filter(fn (CloudPlan $plan) => $plan->is_active)
                ->map(fn (CloudPlan $plan) => (int) $plan->id)->values()->all();
            if ($ids !== []) {
                app(CloudPricingSnapshot::class)->excludePlans($ids);
            }
        }

        foreach ($rows as $r) {
            if (! is_array($r)) { continue; }
            if ((! is_string($r['provider_ref'] ?? null) && ! is_int($r['provider_ref'] ?? null))
                || ! is_string($r['location_code'] ?? null)) { continue; }
            $ref = (string) ($r['provider_ref'] ?? '');
            $code = (string) ($r['location_code'] ?? '');
            if ($ref === '' || $code === '' || ($onlyRefs !== null && ! in_array($ref, $onlyRefs, true))) { continue; }
            if (isset($unknownArvanKeys[$ref.'@'.$code])) { continue; }
            $seen[] = $ref.'@'.$code;
            try {
                // Never turn a malformed price or hardware description into a plausible default.
                foreach (['cost_eur_cents', 'vcpu', 'ram_mb', 'disk_gb'] as $field) {
                    if (!array_key_exists($field, $r) && $field !== 'cost_eur_cents') { continue; }
                    $value = $r[$field] ?? null;
                    if (!is_numeric($value) || !is_finite((float) $value) || (float) $value < 1
                        || (float) $value !== floor((float) $value) || (float) $value >= PHP_INT_MAX) {
                        throw new \UnexpectedValueException('Invalid catalogue field.');
                    }
                }
                $cost = (int) ($r['cost_eur_cents'] ?? 0);
                if ($cost <= 0) {
                    throw new \UnexpectedValueException('Invalid product cost.');
                }

                $vcpu = max(1, (int) ($r['vcpu'] ?? 1));
                $ram = max(128, (int) ($r['ram_mb'] ?? 1024));
                $disk = max(1, (int) ($r['disk_gb'] ?? 10));
                $cpuKind = ($r['cpu_kind'] ?? 'shared') === 'dedicated' ? 'dedicated' : 'shared';

                $price = $this->pricing->priceFor($cost, $provider);
                if ($price['irt'] <= 0 || $price['eur_cents'] <= 0) {
                    throw new \UnexpectedValueException('Invalid product sale price.');
                }

                // ── ردگیریِ تغییرِ بها ──
                // ⚠️ چرا لازم است: قیمتِ فروشِ سرویس‌های فعال سرِ سفارش قفل شده و
                // خودکار تمدید می‌شود. اگر زیرساخت بها را بالا ببرد و ما نفهمیم،
                // هر تمدید ضررِ خالص است و هیچ‌جا صدا در نمی‌آورد.
                $existing = CloudPlan::query()
                    ->where('provider', $provider)
                    ->where('provider_ref', $ref)
                    ->where('location_code', $code)
                    ->first(['id', 'cost_eur_cents']);

                $costTrack = [];

                if ($existing !== null && (int) $existing->cost_eur_cents !== $cost
                    && (int) $existing->cost_eur_cents > 0) {
                    $costTrack = [
                        'previous_cost_eur_cents' => (int) $existing->cost_eur_cents,
                        'cost_changed_at'         => now(),
                    ];
                }

                $gpuModel = filled($r['gpu_model'] ?? null) ? (string) $r['gpu_model'] : null;
                $gpuCount = $gpuModel !== null ? max(1, (int) ($r['gpu_count'] ?? 1)) : null;
                // برمتال (سرورِ فیزیکی) — باید به نام و اسلاگ برسد وگرنه با VPSِ
                // هسته‌اختصاصیِ هم‌مشخصات یک گروه می‌شود (توضیح در CloudNaming).
                $metal = (bool) ($r['metal'] ?? false);
                $networkTerms = in_array($provider, ['lightnode', 'vpstc'], true)
                    || ($provider === 'hetzner-robot' && RobotGpuCatalog::supported($ref))
                    ? ($r['network_terms'] ?? null) : null;
                $planSlug = CloudNaming::planSlug($vcpu, $ram, $disk, $code, $cpuKind, $gpuModel, $gpuCount, $metal);
                if ($provider === 'lightnode') {
                    // Different network contracts cannot be interchangeable offers.
                    $planSlug .= '-net-'.substr(hash('sha256', json_encode($networkTerms)), 0, 12);
                }
                if ($provider === 'vpstc') {
                    // A monthly parent service with its own network contract cannot
                    // become an interchangeable hourly/long-cycle fallback.
                    $planSlug .= '-monthly-net-'.substr(hash('sha256', json_encode($networkTerms)), 0, 12);
                }
                if ($provider === 'hetzner-robot' && RobotGpuCatalog::supported($ref)) {
                    // Never group or fail over to a different physical server
                    // with coincidentally identical resource counts.
                    $planSlug .= '-dgpu';
                }

                CloudPlan::updateOrCreate(
                    ['provider' => $provider, 'provider_ref' => $ref, 'location_code' => $code],
                    [
                        'provider_location' => $r['provider_location'] ?? null,
                        'public_name'       => CloudNaming::planName($vcpu, $ram, $cpuKind, $metal),
                        /*
                        | 🔴 GPU **باید** به اسلاگ برسد.
                        |
                        | اسلاگ کلیدِ گروه‌بندیِ `offers()` است و `bestForSlug()`
                        | ارزان‌ترینِ گروه را برمی‌دارد. بی‌این آرگومان، یک RTX 3060
                        | و یک H100 با vCPU/رم/دیسکِ یکسان اسلاگِ یکسان می‌گیرند و
                        | مشتری پولِ گران را می‌دهد و ارزان را تحویل می‌گیرد.
                        |
                        | ⚠️ افزودنِ پارامتر به `planSlug()` به‌تنهایی کافی نبود —
                        | تا وقتی **این فراخوان** آن را پاس ندهد، گارد هرگز اجرا
                        | نمی‌شود. همان تلهٔ ثبت‌شده: تستی که خودش تابع را مستقیم
                        | صدا می‌زند، سیم‌کشی را نمی‌سنجد.
                        */
                        'slug'              => $planSlug,
                        'vcpu'              => $vcpu,
                        'ram_mb'            => $ram,
                        'disk_gb'           => $disk,
                        'disk_type'         => (string) ($r['disk_type'] ?? 'nvme'),
                        'traffic_gb'        => max(0, (int) ($r['traffic_gb'] ?? 0)),
                        'cpu_kind'          => $cpuKind,
                        'arch'              => (string) ($r['arch'] ?? 'x86'),
                        'cost_eur_cents'    => $cost,
                        'price_eur_cents'   => $price['eur_cents'],
                        'price_irt'         => $price['irt'],
                        'is_active'         => true,
                        'in_stock'          => (bool) ($r['in_stock'] ?? true),
                        // مرتب‌سازیِ طبیعی: کوچک به بزرگ. ۱۰۰۰ ضربِ ثابت است تا
                        // پلنِ ۸هسته/۱۶گیگ بعد از ۸هسته/۸گیگ بیاید.
                        'sort'              => min(65535, $vcpu * 1000 + (int) ($ram / 1024)),
                        'synced_at'         => now(),
                        // ستون‌های GPU — برای پلنِ بی‌کارت `null` می‌مانند، و
                        // `null` این‌جا یعنی «کارت ندارد» نه «نمی‌دانیم».
                        'gpu_model'         => $gpuModel,
                        'gpu_count'         => $gpuCount,
                        'gpu_vram_mb'       => ($v = (int) ($r['gpu_vram_mb'] ?? 0)) > 0 ? $v : null,
                        'is_interruptible'  => (bool) ($r['is_interruptible'] ?? false),
                        // ⚠️ `admin_disabled` و `admin_note` عمداً این‌جا **نیستند**.
                        // اگر بودند، هر اجرای کرون تصمیمِ مدیر را پاک می‌کرد و پکیجِ
                        // عمداً بسته، دو روز بعد خودش باز می‌شد.
                    ] + $costTrack
                    + (\Illuminate\Support\Facades\Schema::hasColumn('cloud_plans', 'network_terms')
                        ? ['network_terms' => $networkTerms,
                            'boot_disk_gb' => $provider === 'lightnode' ? ($r['boot_disk_gb'] ?? null) : null,
                            'data_disk_gb' => $provider === 'lightnode' ? ($r['data_disk_gb'] ?? null) : null] : [])
                    // بهایِ ساعتیِ واقعیِ زیرساخت (درسِ sn-svc-76) — فقط اگر ستونش
                    // ساخته شده باشد، تا syncِ پیش از مهاجرت نشکند.
                    + (\Illuminate\Support\Facades\Schema::hasColumn('cloud_plans', 'cost_hour_eur_micro')
                        ? ['cost_hour_eur_micro' => (int) ($r['cost_hour_eur_micro'] ?? 0) > 0
                            ? (int) $r['cost_hour_eur_micro'] : null]
                        : [])
                    // هزینهٔ راه‌اندازیِ یک‌باره (سرورِ اختصاصی) — null یعنی «ندارد»
                    + (\Illuminate\Support\Facades\Schema::hasColumn('cloud_plans', 'setup_eur_cents')
                        ? ['setup_eur_cents' => (int) ($r['setup_eur_cents'] ?? 0) > 0
                            ? (int) $r['setup_eur_cents'] : null]
                        : [])
                );

                $n++;
            } catch (\Throwable $e) {
                $id = CloudPlan::query()->where('provider', $provider)->where('provider_ref', $ref)
                    ->where('location_code', $code)->value('id');
                if ($id !== null) {
                    // Persist until a successful sync revalidates this exact product.
                    // Repricing stored EUR costs must never reopen a failed sync row.
                    CloudPlan::query()->whereKey($id)->update(['is_active' => false]);
                    app(CloudPricingSnapshot::class)->excludePlans([(int) $id]);
                }
                \App\Support\ErrorTracker::noteOnce('pricing',
                    'Product sync requires revalidation: '.$provider.' #'.($id ?? 'new'),
                    1800, ['provider' => $provider, 'plan' => $id, 'reason' => 'product_sync_failed']);
            }
        }

        // If a partial Arvan response yielded no usable independent rows,
        // preserve the no-seen retirement guard. Quarantine prices instead
        // of selling stale quotes or treating failed mapping as retirement.
        if ($provider === 'arvan' && $unverifiedLocations !== [] && $seen === []) {
            $ids = CloudPlan::where('provider', $provider)->where('is_active', true)
                ->when($onlyRefs !== null, fn ($q) => $q->whereIn('provider_ref', $onlyRefs))
                ->pluck('id')->map(fn ($id) => (int) $id)->all();
            if ($ids !== []) {
                app(CloudPricingSnapshot::class)->excludePlans($ids);
            }
            return $n;
        }

        // پلنی که این بار نیامد = برداشته شده. غیرفعال می‌شود تا از فروشگاه
        // بیرون برود، ولی ردیفش می‌ماند چون سرویسِ فعالِ مشتری به آن اشاره دارد.
        if ($onlyRefs !== null || $seen !== [] || in_array($provider, ['lightnode', 'vpstc'], true)) {
            $unverifiedIds = [];
            CloudPlan::where('provider', $provider)
                ->when($onlyRefs !== null, fn ($q) => $q->whereIn('provider_ref', $onlyRefs))
                ->get(['id', 'provider', 'provider_ref', 'provider_location', 'location_code', 'is_active'])
                ->each(function (CloudPlan $p) use ($seen, $provider, $unverifiedLocations, $unknownArvanKeys, &$unverifiedIds) {
                    if (ManagedN8nIranCatalog::owns($p)) { return; }
                    if (! in_array($p->provider_ref.'@'.$p->location_code, $seen, true) && $p->is_active) {
                        if (isset($unknownArvanKeys[$p->provider_ref.'@'.$p->location_code])) {
                            return;
                        }
                        if ($provider === 'lightnode' && $unverifiedLocations !== [] && LightNodeClient::hasUnverifiedLocation($p, $unverifiedLocations)) {
                            $unverifiedIds[] = (int) $p->id;
                            return;
                        }
                        try {
                            $p->update(['is_active' => false]);
                        } catch (\Throwable) {
                            CloudPlan::query()->whereKey($p->id)->update(['is_active' => false]);
                            app(CloudPricingSnapshot::class)->excludePlans([(int) $p->id]);
                            \App\Support\ErrorTracker::noteOnce('pricing',
                                'Product retirement requires revalidation: '.$provider.' #'.$p->id,
                                1800, ['provider' => $provider, 'plan' => $p->id, 'reason' => 'product_retirement_failed']);
                        }
                    }
                });
            if ($unverifiedIds !== []) {
                app(CloudPricingSnapshot::class)->excludePlans($unverifiedIds);
            }
        }

        return $n;
    }

    /**
     * خلاصهٔ گران‌شدنِ بهایِ تمام‌شده برای گزارشِ خودِ sync.
     *
     * ═══ چرا این مهم‌ترین هشدارِ این حوزه است ═══
     *
     * قیمتِ فروشِ مشتری سرِ سفارش **قفل** می‌شود و سرویس خودکار تمدید می‌شود.
     * اگر زیرساخت بها را بالا ببرد، ما همان قیمتِ قدیم را فاکتور می‌کنیم و از آن
     * لحظه هر تمدید **ضررِ خالص** است — ماه‌به‌ماه، بی‌صدا، چون سرور کار می‌کند و
     * مشتری راضی است و هیچ خطایی تولید نمی‌شود.
     *
     * قیمتِ فروشِ سایت در همین sync از بهای تازه محاسبه و ذخیره می‌شود. نرخِ
     * سرویس‌های ساعتیِ فعال هم با `cloud:hourly-reprice --apply` که پنج دقیقه
     * بعد از sync زمان‌بندی شده فقط رو به بالا اصلاح می‌شود. بنابراین خودِ
     * تغییرِ بها دیگر رخدادِ قابلِ اقدام برای مدیر نیست و نباید بله/ایمیل را
     * پر کند؛ فقط در خروجی sync می‌ماند تا ردِ مالی قابلِ مشاهده باشد.
     *
     * اگر اصلاحِ خودکار نتواند یک نرخِ واقعاً زیان‌ده را برطرف کند، تورِ ایمنیِ
     * مستقل `cloud:hourly-audit --notify` همچنان همان ضررِ واقعی را اعلام می‌کند.
     */
    private function costIncreaseSummary(): ?string
    {
        if (! Schema::hasTable('cloud_plans')) {
            return null;
        }

        $risen = CloudPlan::query()
            ->whereNotNull('previous_cost_eur_cents')
            ->whereColumn('cost_eur_cents', '>', 'previous_cost_eur_cents')
            ->where('cost_changed_at', '>=', now()->subMinutes(30))
            ->get();

        if ($risen->isEmpty()) {
            return null;
        }

        // چند سرویسِ فعال روی این پلن‌ها نشسته؟ همین عدد فوریت را می‌سازد.
        $exposed = 0;

        if (Schema::hasTable('services') && Schema::hasColumn('services', 'cloud_plan_id')) {
            $exposed = \App\Models\Service::query()
                ->whereIn('cloud_plan_id', $risen->pluck('id'))
                ->whereIn('status', ['active', 'awaiting_provision'])
                ->count();
        }

        $worst = $risen->sortByDesc(fn (CloudPlan $p) => $p->costChangePct())->first();

        return sprintf(
            'بهایِ %s پلن افزایش یافت (بیشترین: %s٪ روی %s). قیمتِ فروشِ سایت همزمان '
            .'به‌روز شد؛ نرخِ %s سرویسِ فعالِ در معرض نیز در نوبتِ خودکارِ بعدی فقط رو به بالا اصلاح می‌شود.',
            fa_num((string) $risen->count()),
            fa_num((string) $worst->costChangePct()),
            (string) $worst->public_name,
            fa_num((string) $exposed)
        );
    }

    /**
     * راستی‌آزماییِ متقابلِ زیرساخت‌ها — دامِ خودکارِ «واحدِ قیمت اشتباه».
     *
     * ═══ چرا لازم شد ═══
     * قیمت‌های زیرساختِ ۲ یک بار **۱۰۰ برابر ارزان** خوانده شدند (عددِ روبل
     * به‌جای کوپک تفسیر شد) و هیچ‌چیز در سیستم صدا در نیاورد. کارفرما با چشم
     * دید که «خیلی ارزان افتاده‌اند». یک اشتباهِ واحد که فقط با چشمِ انسان دیده
     * شود، دیر یا زود از دست می‌رود.
     *
     * منطق: بهایِ تمام‌شدهٔ هر گیگابایتِ رم را در دو زیرساخت مقایسه کن. سرورِ
     * مجازی کالای کم‌وبیش یکسانی است؛ اختلافِ ۲۰–۳۰ درصد طبیعی است، اختلافِ
     * چند برابر یعنی چیزی در نگاشتِ واحد شکسته.
     *
     * عمداً **هشدار** است و نه توقف: ممکن است واقعاً ارزان‌تر باشند. ولی مدیر
     * باید ببیندش و یک‌بار با فاکتورِ خودش بسنجد.
     */
    private function crossProviderSanity(): ?string
    {
        if (! Schema::hasTable('cloud_plans')) {
            return null;
        }

        $perGb = [];

        foreach (array_keys(CloudManager::DRIVERS) as $provider) {
            $rows = CloudPlan::query()
                ->where('provider', $provider)
                ->where('is_active', true)
                ->where('cost_eur_cents', '>', 0)
                ->where('ram_mb', '>', 0)
                ->get(['cost_eur_cents', 'ram_mb']);

            if ($rows->count() < 3) {
                continue;                  // نمونهٔ کم، مقایسه بی‌معنا
            }

            // میانه و نه میانگین: یک پلنِ عجیب میانگین را می‌برد
            $values = $rows->map(fn ($r) => $r->cost_eur_cents / ($r->ram_mb / 1024))
                ->sort()->values();

            $perGb[$provider] = (float) $values[intdiv($values->count(), 2)];
        }

        if (count($perGb) < 2) {
            return null;
        }

        $min = min($perGb);
        $max = max($perGb);

        if ($min <= 0 || $max / $min < 4) {
            return null;                   // اختلافِ طبیعیِ بازار
        }

        $cheapest = array_search($min, $perGb, true);
        $label = app(CloudManager::class)->label((string) $cheapest);

        return sprintf(
            '⚠️ %s حدودِ %s برابر ارزان‌تر از دیگری درآمده (بهایِ هر گیگ رم). '
            .'احتمالِ قوی: واحدِ عددِ قیمت اشتباه خوانده شده. در تنظیمات «واحدِ '
            .'عددِ قیمت» را عوض کنید و قیمتِ یک پلن را با فاکتورِ خودتان بسنجید.',
            $label,
            fa_num((string) round($max / $min))
        );
    }

    /**
     * بازمحاسبهٔ قیمت با نرخ تازه؛ بهای غیرِیورویی دوباره از کاتالوگ خوانده می‌شود.
     * فقط قیمت پلن‌های موجود تغییر می‌کند؛ موجودی و سرویس‌ها دست‌نخورده می‌مانند.
     */
    public function reprice(): int
    {
        return app(CatalogRefreshRequests::class)->exclusive(fn () => $this->performReprice());
    }

    /** Return a short guarded writer; supplier reads happen before FX publication. */
    public function prepareReprice(): \Closure
    {
        if (! Schema::hasTable('cloud_plans')) {
            return static fn (): int => 0;
        }
        if ($this->pricing->eurToToman() <= 0) {
            throw new \RuntimeException('A verified EUR rate is required for coordinated publication.');
        }
        $apply = (new CloudCatalogRepricer($this->manager, $this->pricing))->prepare();

        return static function () use ($apply): int {
            $count = $apply();
            if ($count > 0) {
                \App\Services\SiteMenu::forget();
            }
            return $count;
        };
    }

    private function performReprice(): int
    {
        if (! Schema::hasTable('cloud_plans')) {
            return 0;
        }

        /*
        | 🔴 بدونِ نرخِ ارز، **هیچ ردیفی نوشته نمی‌شود**.
        |
        | `CloudPricing::toman()` وقتی نرخ در دسترس نباشد `0` می‌دهد، و این
        | حلقه بی‌هیچ سنجشی همان صفر را روی `price_irt`ِ **همهٔ** پلن‌ها
        | می‌نوشت. `scopeSellable` شرطِ `price_irt > 0` دارد ⇒ کلِ کاتالوگِ ابری
        | از فروشگاه و از صفحاتِ کشور غیب می‌شد، با کدِ ۲۰۰ و بی‌هیچ استثنایی،
        | تا اجرای موفقِ بعدی — یعنی تا ۲۴ ساعت.
        |
        | یک تایم‌اوتِ ساده به سرویسِ نرخ کافی بود. حالا قیمتِ **کهنه** می‌مانَد،
        | که بی‌نهایت بهتر از قیمتِ صفر است: کهنه یعنی چند درصد خطا، صفر یعنی
        | محصول اصلاً وجود ندارد.
        */
        if ($this->pricing->eurToToman() <= 0) {
            \App\Support\ErrorTracker::note('pricing',
                'بازمحاسبهٔ قیمت لغو شد: نرخِ یورو در دسترس نیست. قیمتِ قبلی دست‌نخورده ماند.');

            return 0;
        }

        $count = (new CloudCatalogRepricer($this->manager, $this->pricing))->run();
        if ($count > 0) {
            // Country summaries also cache their lowest displayed prices.
            \App\Services\SiteMenu::forget();
        }

        return $count;
    }
}
