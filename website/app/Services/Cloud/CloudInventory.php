<?php

namespace App\Services\Cloud;

use App\Models\CloudInstance;

/**
 * تطبیقِ «سرورهایی که نزدِ زیرساخت داریم» با «سرورهایی که در سامانه ثبت‌اند».
 *
 * دو سؤال را جواب می‌دهد که هر دو مستقیماً پول‌اند:
 *
 * ۱. **کدام سرورِ زیرساخت به هیچ مشتری‌ای وصل نیست؟** («یتیم»)
 *    اجارهٔ آن را ما می‌دهیم و هیچ‌کس بابتش پول نمی‌دهد. سروری که دستی برای
 *    مشتری ساخته شده ولی در سامانه ثبت نشده، سرورِ آزمایشیِ فراموش‌شده، یا
 *    سرورِ مشتریِ رفته که خاتمه‌اش نزدِ زیرساخت انجام نشده — همه این‌جا می‌افتند.
 *
 * ۲. **کدام سرویسِ سامانه سروری ندارد که ادعایش را می‌کند؟** («شبح»)
 *    ردیفِ `cloud_instances` هست ولی زیرساخت چنین سروری نمی‌شناسد. یعنی مشتری
 *    در پنلش دکمه‌هایی می‌بیند که همه خطا می‌دهند و ما هر ماه بابتِ چیزی که
 *    وجود ندارد فاکتور می‌فرستیم.
 *
 * ⚠️ **قاعدهٔ ایمنی:** اگر پرسیدن از یک زیرساخت شکست بخورد، سرورهای آن زیرساخت
 * **هرگز** یتیم شمرده نمی‌شوند. توکنِ منقضی، فهرستِ خالی برمی‌گرداند و فهرستِ
 * خالی یعنی «همهٔ سرویس‌های ما شبح‌اند» — گزارشی که مدیر را وامی‌دارد چیزی را
 * پاک کند که سالم است. خطا صریح جدا گزارش می‌شود.
 */
class CloudInventory
{
    public function __construct(private CloudManager $manager) {}

    /** One independent read after a transient fault, never combine snapshots. */
    private function inventoryRead(CloudProvider $driver, string $slug): array
    {
        $start = hrtime(true);
        try {
            $first = $driver->listServers();
        } catch (\Illuminate\Http\Client\ConnectionException $e) {
            $first = ['ok' => false, 'message' => 'inventory connection timeout', 'servers' => []];
        }
        $reason = (string) ($first['message'] ?? '');
        if (($first['ok'] ?? false) || ! app()->runningInConsole()
            || ! in_array($slug, ['arvan', 'proxmox', 'hetzner-robot', 'lightnode'], true)
            || hrtime(true) - $start > 35000000000
            || preg_match('/401|403|429|token|credential|rate limit|certificate|unauthorized|forbidden|توکن|مجوز|پیکربندی/iu', $reason)
            || ! preg_match('/timeout|timed? out|connection (?:refused|reset)|cURL error (?:6|7|28)\b|\b50[234]\b|فهرستِ این مناطق خوانده نشد/iu', $reason)) {
            return $first;
        }
        usleep(random_int(350000, 750000));
        $second = $driver->listServers();
        return ($second['ok'] ?? false) === true && is_array($second['servers'] ?? null)
            && blank($second['message'] ?? null) ? $second : $first;
    }

    /**
     * @param  array<int,string>|null  $providers  خالی = همهٔ زیرساخت‌های تنظیم‌شده
     * @return array{
     *   orphans: array<int,array>,
     *   ghosts: array<int,array>,
     *   attached: array<int,array>,
     *   errors: array<string,string>,
     *   checked: array<int,string>
     * }
     */
    public function reconcile(?array $providers = null): array
    {
        $known = CloudInstance::query()
            ->with(['service:id,name,customer_id,status', 'service.customer:id,code,email'])
            ->get(['id', 'service_id', 'provider', 'provider_ref', 'hostname', 'ipv4', 'status', 'meta']);

        // Restricted to this report. A billing association never grants customer controls.
        $managed = \App\Services\Billing\ManagedVmBilling::owners($known);
        foreach ($known as $ci) {
            if ($owner = $managed->get($ci->id)) {
                $ci->setRelation('service', $owner);
            }
        }

        // نگاشتِ provider|ref → نمونه. کلیدِ ترکیبی لازم است چون شناسهٔ عددیِ
        // «۹۹۹» می‌تواند هم‌زمان نزدِ دو زیرساخت وجود داشته باشد.
        $byRef = [];
        $byHost = [];

        foreach ($known as $ci) {
            $byRef[$ci->provider.'|'.$ci->provider_ref] = $ci;
            $byHost[$ci->provider.'|'.strtolower((string) $ci->hostname)] = $ci;
        }

        $orphans = [];
        $attached = [];
        $errors = [];
        $checked = [];
        $seenRefs = [];
        $claimedInstances = [];

        foreach ($this->targets($providers) as $slug) {
            $driver = $this->manager->driver($slug);

            if ($driver === null) {
                continue;
            }

            try {
                $res = $this->inventoryRead($driver, $slug);
            } catch (\Throwable $failure) {
                // One broken adapter must not abort checks of the other providers.
                $checked[] = $slug;
                $errors[$slug] = 'inventory_exception: '.class_basename($failure);
                continue;
            }
            $checked[] = $slug;

            if (! ($res['ok'] ?? false)) {
                $errors[$slug] = (string) ($res['message'] ?? 'پاسخی نیامد');

                continue;
            }

            if (filled($res['message'] ?? null)) {
                // ok=true ولی ناقص (مثلِ آروان که یک منطقه‌اش نخوانده) — باید
                // دیده شود، وگرنه نبودِ یک سرور در فهرست، «حذف‌شده» تعبیر می‌شود.
                $errors[$slug] = (string) $res['message'];
            }

            $servers = (array) ($res['servers'] ?? []);
            $liveRefs = [];

            foreach ($servers as $live) {
                if (filled($live['ref'] ?? null)) {
                    $liveRefs[$slug.'|'.(string) $live['ref']] = true;
                }
            }

            foreach ($servers as $srv) {
                $ref = (string) ($srv['ref'] ?? '');

                if ($ref === '') {
                    continue;
                }

                $key = $slug.'|'.$ref;
                $seenRefs[$key] = true;
                $ci = $byRef[$key] ?? null;

                // 🔴 پشتیبان: نامِ سرور. تحویل نامِ **قطعیِ** `sn-svc-{id}` را
                // می‌گذارد، و همان تنها راهِ شناختنِ سروری است که شناسه‌اش هنوز
                // نهایی نشده. زیرساختِ ۲ دومرحله‌ای است و اگر شناسهٔ واقعی در
                // پنجرهٔ کوتاهِ نظرسنجی برنگردد، `provider_ref` به‌صورتِ
                // `order:۸۸۱۲۳` ذخیره می‌شود. بی‌این تطبیق، همان یک ماشین
                // هم‌زمان «یتیم» (یعنی: حذفش کن) و «شبح» (یعنی: سرویسش را ببند)
                // گزارش می‌شد — دو توصیهٔ ویرانگر دربارهٔ سرورِ زندهٔ یک مشتری.
                if ($ci === null) {
                    $ci = $byHost[$slug.'|'.strtolower((string) ($srv['name'] ?? ''))] ?? null;

                    // اگر شناسهٔ واقعیِ همین نمونه در فهرست حاضر است، این
                    // ماشینِ هم‌نام نسخهٔ دیگری است. تطبیقِ نام نباید دو ابرک
                    // `sn-svc-N` را به یک مشتری بچسباند یا با ترتیبِ پاسخ API
                    // نسخهٔ اشتباه را برنده کند.
                    if ($ci !== null && ($managed->has($ci->id) || isset($liveRefs[$slug.'|'.$ci->provider_ref]))) {
                        $ci = null;
                    }

                    if ($ci !== null && isset($claimedInstances[$ci->id])) {
                        $ci = null;
                    }

                    if ($ci !== null) {
                        $seenRefs[$slug.'|'.$ci->provider_ref] = true;
                    }
                }

                $row = $srv + [
                    'provider'       => $slug,
                    'provider_label' => $this->manager->label($slug),
                ];

                if ($ci === null && $slug === 'proxmox' && ($srv['kind'] ?? '') === 'lxc'
                    && ($owner = \App\Services\Billing\ManagedEndpoint::owner($srv))) {
                    $attached[] = $row + ['service_id' => $owner->id, 'service_name' => $owner->name,
                        'customer_code' => $owner->customer->code, 'service_status' => $owner->status,
                        'service_dead' => $owner->isDead(), 'instance_id' => null, 'ip_mismatch' => false];
                    continue;
                }
                if ($ci === null) {
                    $orphans[] = $row;

                    continue;
                }

                $claimedInstances[$ci->id] = true;

                $attached[] = $row + [
                    'service_id'    => $ci->service?->id ?? $ci->service_id,
                    'service_name'  => $ci->service?->name,
                    'customer_code' => $ci->service?->customer?->code,
                    /*
                    | 🔴 ماشینی که **هنوز نزدِ زیرساخت هست** ولی سرویسش بسته
                    | شده، «سالم» نیست — دقیقاً برعکسِ شبح است و بدترین نوعِ
                    | نشتیِ پول: اجاره‌اش می‌رود و هیچ مشتری‌ای پشتش نیست.
                    |
                    | تا امروز در همان سطلِ «وصل و سالم» می‌افتاد و صفحه با
                    | خیالِ راحت می‌گفت همه‌چیز مرتب است. شبح‌ها عمداً سرویسِ
                    | مرده را کنار می‌گذارند (نبودنِ سرورِ یک سرویسِ بسته‌شده
                    | طبیعی است)، پس **هیچ سطلی** این حالت را نمی‌گرفت.
                    */
                    'service_status' => $ci->service?->status,
                    'service_dead'   => $ci->service !== null && $ci->service->isDead(),
                    'instance_id'    => $ci->id,
                    // مغایرتِ IP یعنی سرور را جای دیگری عوض کرده‌اند و پنلِ
                    // مشتری IPِ مرده نشان می‌دهد.
                    'ip_mismatch'   => filled($srv['ipv4'] ?? null)
                        && filled($ci->ipv4) && $srv['ipv4'] !== $ci->ipv4,
                ];
            }
        }

        // شبح‌ها: فقط از زیرساخت‌هایی که واقعاً و بی‌خطا پرسیده شدند
        $trusted = array_values(array_diff($checked, array_keys($errors)));
        $ghosts = [];

        foreach ($known as $ci) {
            if (! in_array($ci->provider, $trusted, true)) {
                continue;
            }

            if (isset($seenRefs[$ci->provider.'|'.$ci->provider_ref])) {
                continue;
            }

            // سرویسِ بسته‌شده «شبح» نیست — نبودنِ سرورش دقیقاً همان چیزی است که
            // انتظار داریم. بی‌این شرط، هر خاتمهٔ موفق برای همیشه یک ردیفِ
            // هشدارِ دروغین در گزارش می‌گذاشت و گزارش را بی‌اعتبار می‌کرد.
            if ($ci->service === null || $ci->service->isDead()) {
                continue;
            }

            // شناسهٔ نهایی‌نشده (`order:…`) یا خالی: هنوز نمی‌دانیم سرورش کدام
            // است، پس «نبود» نتیجه‌گیریِ درستی نیست. ردیفِ نمونه پیش از تماسِ API
            // ساخته می‌شود، پس این حالت در چند دقیقهٔ اولِ هر تحویل طبیعی است.
            if (blank($ci->provider_ref) || str_starts_with((string) $ci->provider_ref, 'order:')) {
                continue;
            }

            $ghosts[] = [
                'provider'       => $ci->provider,
                'provider_label' => $this->manager->label($ci->provider),
                'ref'            => $ci->provider_ref,
                'service_id'     => $ci->service?->id ?? $ci->service_id,
                'service_name'   => $ci->service?->name,
                'service_status' => $ci->service?->status,
                'customer_code'  => $ci->service?->customer?->code,
                'ipv4'           => $ci->ipv4,
            ];
        }

        return compact('orphans', 'ghosts', 'attached', 'errors', 'checked');
    }

    /**
     * فقط زیرساخت‌های **تنظیم‌شده**. زیرساختِ بی‌توکن اصلاً پرسیده نمی‌شود و در
     * `checked` هم نمی‌آید، پس سرویس‌هایش هرگز شبح شمرده نمی‌شوند.
     *
     * @return array<int,string>
     */
    private function targets(?array $providers): array
    {
        $all = array_keys($this->manager->configured());

        if (blank($providers)) {
            return $all;
        }

        return array_values(array_intersect($all, $providers));
    }
}
