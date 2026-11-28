<?php

namespace App\Services\Cloud;

use App\Models\Setting;
use Illuminate\Http\Client\Response;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

/**
 * درایورِ Hetzner Cloud (API v1).
 *
 * برخلافِ زحل و OpenProvider و Cloudflare، هتزنر **کدِ HTTP را درست می‌دهد**:
 * ۲۰۰/۲۰۱ موفق، ۴xx/۵xx خطا با بدنهٔ `{"error":{"code":…,"message":…}}`.
 * پس اینجا به کدِ HTTP تکیه می‌کنیم — ولی پیامِ خطا را از بدنه می‌خوانیم چون
 * `message` هتزنر دقیقاً می‌گوید چه چیزی غلط است.
 *
 * دو تلهٔ واقعیِ این API:
 *
 * ۱) **IPv4 دیگر در قیمتِ سرور نیست.** از ۲۰۲۴ هتزنر برای هر IPv4 جدا پول
 *    می‌گیرد. اگر آن را به بهایِ تمام‌شده اضافه نکنیم، روی هر سرور ماهی
 *    ~۰٫۶ یورو ضرر می‌دهیم — کم به نظر می‌رسد ولی روی حاشیهٔ سودِ VPS زیاد است.
 *
 * ۲) **`name` سرور در کلِ پروژه یکتاست** و تلاشِ دوباره خطای `uniqueness_error`
 *    می‌گیرد. کرونِ تحویل ممکن است دو بار بدود، پس در آن حالت سرورِ موجود را
 *    پیدا و برمی‌گردانیم — نه اینکه تحویل را شکست‌خورده اعلام کنیم.
 */
class HetznerClient implements CloudProvider
{
    private const BASE = 'https://api.hetzner.cloud/v1';

    /** مصرفِ ترافیک به بایت می‌آید */
    private const GB = 1073741824;

    public function slug(): string
    {
        return 'hetzner';
    }

    private function token(): ?string
    {
        return Setting::getSecret('hetzner_api_token');
    }

    public function isConfigured(): bool
    {
        return filled($this->token());
    }

    public function capabilities(): array
    {
        return [
            'console' => true, 'rebuild' => true, 'resize' => true,
            'snapshot' => true, 'metrics' => true, 'reset_password' => true,
            'ipv6' => true, 'rescue' => true,
            'ssh_key' => true, 'extra_ip' => true,
        ];
    }

    /** The manual backup path never shuts a server down or touches a target. */
    public function checkInternalColdSource(string $ref, string $ipv4, int $diskGb, int $ownerId, int $serviceId): bool
    {
        if (! preg_match('/\A[1-9][0-9]{0,19}\z/', $ref) || ! filter_var($ipv4, FILTER_VALIDATE_IP, FILTER_FLAG_IPV4)
            || $diskGb < 1 || $diskGb > 40 || $ownerId < 1 || $serviceId < 1) {
            return false;
        }

        $r = $this->req('GET', '/servers/'.$ref);
        $s = $r['body']['server'] ?? [];

        // Do not use serverStatus(): it maps "stopping" to "off".
        return $r['ok'] && (string) ($s['id'] ?? '') === $ref
            && data_get($s, 'public_net.ipv4.ip') === $ipv4
            && ($s['status'] ?? null) === 'off' && ($s['locked'] ?? null) === false
            && ($s['volumes'] ?? null) === [] && ($s['private_net'] ?? null) === []
            && ($s['primary_disk_size'] ?? null) === $diskGb
            && data_get($s, 'server_type.architecture') === 'x86'
            && data_get($s, 'labels.sn-owner') === (string) $ownerId
            && data_get($s, 'labels.sn-service') === (string) $serviceId;
    }

    /** Reserve the whole disk at the current EUR gross tariff, rounding up to micro-euros. */
    public function internalCheckpointWithinBudget(int $diskGb, int $maxMonthlyMicro): bool
    {
        if ($diskGb < 1 || $diskGb > 40 || $maxMonthlyMicro < 1 || $maxMonthlyMicro > 1000000) {
            return false;
        }

        $r = $this->req('GET', '/pricing');
        $gross = data_get($r['body'], 'pricing.image.price_per_gb_month.gross');
        if (! $r['ok'] || data_get($r['body'], 'pricing.currency') !== 'EUR' || ! is_string($gross)
            || ! preg_match('/\A(0|[1-9][0-9]{0,3})(?:\.([0-9]{1,20}))?\z/', $gross, $parts)) {
            return false;
        }

        $fraction = $parts[2] ?? '';
        $unit = (int) $parts[1] * 1000000 + (int) str_pad(substr($fraction, 0, 6), 6, '0');
        $unit += strspn(substr($fraction, 6), '0') < strlen(substr($fraction, 6)) ? 1 : 0;

        return $unit > 0 && $unit * $diskGb <= $maxMonthlyMicro;
    }

    /** Called only after a unique, durable application checkpoint claim. Never retries POST. */
    public function submitInternalColdCheckpoint(string $ref, string $ipv4, int $diskGb, int $ownerId, int $serviceId, string $operation, int $maxMonthlyMicro, int $expiresAt): array
    {
        $labels = $this->internalCheckpointLabels($ref, $ownerId, $serviceId, $operation);

        if ($labels === null || ! $this->internalCheckpointWithinBudget($diskGb, $maxMonthlyMicro)
            || ! $this->checkInternalColdSource($ref, $ipv4, $diskGb, $ownerId, $serviceId) || time() >= $expiresAt) {
            return ['state' => 'not_submitted', 'image_id' => null, 'action_id' => null];
        }

        $r = $this->req('POST', '/servers/'.$ref.'/actions/create_image', [
            'type' => 'snapshot', 'description' => 'ServerNet protected checkpoint '.$operation, 'labels' => $labels,
        ]);
        $image = $r['body']['image'] ?? [];
        $action = $r['body']['action'] ?? [];
        $imageId = (string) ($image['id'] ?? '');
        $actionId = (string) ($action['id'] ?? '');

        if (! $r['ok'] || ! $this->internalCheckpointImageMatches($image, $ref, $labels)
            || ! preg_match('/\A[1-9][0-9]{0,19}\z/', $actionId)
            || ($action['command'] ?? null) !== 'create_image'
            || ! in_array($action['status'] ?? null, ['running', 'success'], true)) {
            return ['state' => 'unknown', 'image_id' => null, 'action_id' => null];
        }

        return ['state' => 'submitted', 'image_id' => $imageId, 'action_id' => $actionId];
    }

    /** Read back only images with the exact operation and source ownership. */
    public function inspectInternalColdCheckpoint(string $ref, int $diskGb, int $ownerId, int $serviceId, string $operation): array
    {
        $labels = $this->internalCheckpointLabels($ref, $ownerId, $serviceId, $operation);
        $unknown = ['state' => 'unknown', 'image_id' => null];

        if ($labels === null) {
            return $unknown;
        }

        $selector = implode(',', array_map(fn ($key, $value) => $key.'=='.$value, array_keys($labels), $labels));
        $r = $this->req('GET', '/images', ['type' => 'snapshot', 'label_selector' => $selector, 'per_page' => 50]);

        if (! $r['ok'] || (int) data_get($r['body'], 'meta.pagination.last_page', 0) !== 1
            || ! is_array($r['body']['images'] ?? null) || count($r['body']['images']) !== 1) {
            return $unknown;
        }

        $image = $r['body']['images'][0] ?? [];

        if (! $this->internalCheckpointImageMatches($image, $ref, $labels)) {
            return $unknown;
        }

        $known = ['state' => 'pending', 'image_id' => (string) $image['id']];
        if (($image['status'] ?? null) === 'available' && ($image['architecture'] ?? null) === 'x86'
            && ($image['disk_size'] ?? null) === $diskGb) {
            $known['state'] = 'available';
        }

        return $known;
    }

    private function internalCheckpointLabels(string $ref, int $ownerId, int $serviceId, string $operation): ?array
    {
        if (! preg_match('/\A[1-9][0-9]{0,19}\z/', $ref) || ! preg_match('/\A[a-f0-9]{32}\z/', $operation)
            || $ownerId < 1 || $serviceId < 1) {
            return null;
        }

        return ['snet-cold-checkpoint' => $operation, 'snet-owner' => (string) $ownerId,
            'snet-service' => (string) $serviceId, 'snet-source' => $ref];
    }

    private function internalCheckpointImageMatches(mixed $image, string $ref, array $labels): bool
    {
        if (! is_array($image) || ($image['type'] ?? null) !== 'snapshot'
            || (string) data_get($image, 'created_from.id') !== $ref
            || ! preg_match('/\A[1-9][0-9]{0,19}\z/', (string) ($image['id'] ?? ''))) {
            return false;
        }

        foreach ($labels as $key => $value) {
            if (($image['labels'][$key] ?? null) !== $value) {
                return false;
            }
        }

        return true;
    }

    /**
     * بارگذاریِ کلیدِ SSH — idempotent روی اثرِ انگشت.
     *
     * ⚠️ اگر کلید از قبل در حساب باشد، خطای «تکراری» می‌آید. آن خطا **موفقیت**
     * است نه شکست: یعنی همان کلید هست. بی‌این تفسیر، دومین سرورِ همان مشتری
     * هرگز تحویل نمی‌شد.
     */
    public function uploadSshKey(string $name, string $publicKey): array
    {
        $r = $this->req('POST', '/ssh_keys', [
            'name'       => $name,
            'public_key' => $publicKey,
        ]);

        if ($r['ok']) {
            return ['ok' => true, 'message' => '', 'ref' => (string) data_get($r['body'], 'ssh_key.id', '')];
        }

        // تکراری → همان کلیدِ موجود را پیدا کن
        if (str_contains($r['message'], 'uniqueness_error')) {
            $found = $this->findSshKey($publicKey);

            if ($found !== null) {
                return ['ok' => true, 'message' => 'کلید از قبل ثبت شده بود.', 'ref' => $found];
            }
        }

        return ['ok' => false, 'message' => $r['message'], 'ref' => null];
    }

    /** Current net volume tariff in EUR per GB/month from Hetzner's project API. */
    public function volumePrice(): array
    {
        $r = $this->req('GET', '/pricing');
        $price = data_get($r['body'], 'pricing.volume.price_per_gb_month.net');

        return $r['ok'] && is_numeric($price) && (float) $price > 0
            ? ['ok' => true, 'message' => '', 'currency' => 'EUR', 'net_eur_per_gb_month' => (string) $price]
            : ['ok' => false, 'message' => $r['message'] ?: 'Volume price is unavailable.'];
    }

    /** Current net monthly server tariff, including its Primary IPv4. */
    public function serverMonthlyNetPrice(string $type, string $location): array
    {
        if (! preg_match('/\A[a-z0-9-]+\z/', $type) || ! preg_match('/\A[a-z0-9-]+\z/', $location)) {
            return ['ok' => false, 'message' => 'Server type or location is invalid.'];
        }

        $r = $this->req('GET', '/server_types', ['name' => $type]);
        if (! $r['ok']) {
            return ['ok' => false, 'message' => $r['message'] ?: 'Server price is unavailable.'];
        }
        $serverType = collect((array) ($r['body']['server_types'] ?? []))
            ->first(fn ($row) => (string) ($row['name'] ?? '') === $type);
        $price = collect((array) ($serverType['prices'] ?? []))
            ->first(fn ($row) => (string) ($row['location'] ?? '') === $location);
        $monthly = data_get($price, 'price_monthly.net');
        if (! is_numeric($monthly) || (float) $monthly <= 0) {
            return ['ok' => false, 'message' => 'Server price is unavailable for the requested location.'];
        }

        $serverCents = (int) ceil((float) $monthly * 100 - 0.0000001);
        $ipv4Cents = $this->ipv4MonthlyCents();

        return [
            'ok' => true,
            'message' => '',
            'currency' => 'EUR',
            'server_type' => $type,
            'location' => $location,
            'server_net_eur_cents' => $serverCents,
            'ipv4_net_eur_cents' => $ipv4Cents,
            'net_eur_cents' => $serverCents + $ipv4Cents,
        ];
    }

    /** @return array{ok:bool,message:string,volume:?array} */
    public function findVolumeByName(string $name): array
    {
        $r = $this->req('GET', '/volumes', ['name' => $name]);
        return ['ok' => $r['ok'], 'message' => $r['message'],
            'volume' => $r['ok'] ? (((array) ($r['body']['volumes'][0] ?? [])) ?: null) : null];
    }

    public function createVolume(array $spec): array
    {
        $body = [
            'name' => $spec['name'], 'size' => (int) $spec['size'],
            'location' => $spec['location'], 'automount' => false,
            'labels' => $spec['labels'] ?? [],
        ];
        if (! empty($spec['server'])) $body['server'] = (int) $spec['server'];
        $r = $this->req('POST', '/volumes', $body);
        if (! $r['ok'] && str_contains($r['message'], 'uniqueness_error')) {
            $found = $this->findVolumeByName((string) $spec['name']);
            if ($found['ok'] && $found['volume']) {
                return ['ok' => true, 'message' => 'Volume already existed.', 'volume' => $found['volume'], 'reused' => true];
            }
        }
        return ['ok' => $r['ok'], 'message' => $r['message'],
            'volume' => $r['ok'] ? (array) ($r['body']['volume'] ?? []) : null, 'reused' => false];
    }

    public function attachVolume(string $volumeRef, string $serverRef): array
    {
        $r = $this->req('POST', '/volumes/'.rawurlencode($volumeRef).'/actions/attach', [
            'server' => (int) $serverRef, 'automount' => false,
        ]);
        return ['ok' => $r['ok'], 'message' => $r['message'], 'action' => $r['body']['action'] ?? null];
    }

    public function detachVolume(string $volumeRef): array
    {
        $r = $this->req('POST', '/volumes/'.rawurlencode($volumeRef).'/actions/detach');
        return ['ok' => $r['ok'], 'message' => $r['message'], 'action' => $r['body']['action'] ?? null];
    }

    public function resizeVolume(string $volumeRef, int $sizeGb): array
    {
        $r = $this->req('POST', '/volumes/'.rawurlencode($volumeRef).'/actions/resize', ['size' => $sizeGb]);
        return ['ok' => $r['ok'], 'message' => $r['message'], 'action' => $r['body']['action'] ?? null];
    }

    public function deleteVolume(string $volumeRef): array
    {
        $r = $this->req('DELETE', '/volumes/'.rawurlencode($volumeRef));
        return ['ok' => $r['ok'] || $r['status'] === 404, 'message' => $r['message']];
    }

    /** جستجوی کلید با اثرِ انگشت — چون نامش می‌تواند فرق کند */
    private function findSshKey(string $publicKey): ?string
    {
        $parts = explode(' ', trim(preg_replace('/\s+/', ' ', $publicKey) ?? ''));
        $body = base64_decode($parts[1] ?? '', true);

        if ($body === false) {
            return null;
        }

        $fingerprint = implode(':', str_split(md5($body), 2));
        $r = $this->req('GET', '/ssh_keys', ['fingerprint' => $fingerprint]);

        $id = data_get($r['body'], 'ssh_keys.0.id');

        return $r['ok'] && filled($id) ? (string) $id : null;
    }

    /**
     * IP اضافه = Floating IP که به سرور بسته می‌شود.
     *
     * چرا Floating و نه Primary: Primary IP خودِ آدرسِ اصلیِ سرور است و یکی
     * بیشتر نمی‌شود. Floating IP آدرسِ مستقلی است که می‌توان به سرور بست و
     * بعداً به سرورِ دیگری منتقل کرد — همان چیزی که مشتری از «IP اضافه»
     * می‌خواهد.
     *
     * هر IP جدا ساخته می‌شود و اگر یکی نشد، همان‌هایی که شدند برگردانده
     * می‌شوند؛ گزارشِ نیمه از شکستِ کامل بهتر است چون مشتری بخشی از آنچه خریده
     * را دارد و پشتیبانی می‌داند دقیقاً کجا مانده.
     */
    public function addExtraIps(string $ref, int $count): array
    {
        $ips = [];
        $lastError = '';

        for ($i = 0; $i < max(0, $count); $i++) {
            $r = $this->req('POST', '/floating_ips', [
                'type'      => 'ipv4',
                'server'    => (int) $ref,
                'labels'    => ['snet' => 'extra'],
            ]);

            if ($r['ok']) {
                $ip = (string) data_get($r['body'], 'floating_ip.ip', '');

                if ($ip !== '') {
                    $ips[] = $ip;
                }

                continue;
            }

            $lastError = $r['message'];
            break;
        }

        return [
            'ok'      => $ips !== [] && count($ips) === max(0, $count),
            'message' => $ips === [] ? $lastError : ($lastError !== '' ? 'بخشی از IPها ساخته شد: '.$lastError : ''),
            'ips'     => $ips,
        ];
    }

    // ───────────────────────── لایهٔ تماس ─────────────────────────

    /** @return array{ok:bool,status:int,body:array,message:string} */
    private function req(string $method, string $path, array $payload = []): array
    {
        $token = $this->token();

        if (blank($token)) {
            return ['ok' => false, 'status' => 0, 'body' => [], 'message' => 'توکنِ ارائه‌دهندهٔ ابری تنظیم نشده است.'];
        }

        try {
            $http = Http::withToken($token)
                ->acceptJson()
                ->timeout(25)
                ->connectTimeout(10);

            /** @var Response $res */
            $res = match (strtoupper($method)) {
                'GET'    => $http->get(self::BASE.$path, $payload),
                'POST'   => $http->post(self::BASE.$path, $payload),
                'PUT'    => $http->put(self::BASE.$path, $payload),
                'DELETE' => $http->delete(self::BASE.$path, $payload),
                default  => throw new \InvalidArgumentException($method),
            };
        } catch (\Throwable $e) {
            Log::warning('hetzner.transport', ['path' => $path, 'err' => $e->getMessage()]);

            return ['ok' => false, 'status' => 0, 'body' => [], 'message' => 'ارتباط با ارائه‌دهنده برقرار نشد.'];
        }

        $body = (array) ($res->json() ?? []);

        if ($res->successful()) {
            return ['ok' => true, 'status' => $res->status(), 'body' => $body, 'message' => ''];
        }

        $code = (string) data_get($body, 'error.code', '');
        $msg  = (string) data_get($body, 'error.message', 'خطای نامشخص');

        // پیامِ خامِ انگلیسی را نگه می‌داریم؛ برای پنلِ مدیریت لازم است و
        // ترجمهٔ حدسی، عیب‌یابی را سخت‌تر می‌کند. کد را جلو می‌گذاریم.
        return [
            'ok' => false, 'status' => $res->status(), 'body' => $body,
            'message' => $code !== '' ? "[$code] $msg" : $msg,
        ];
    }

    /**
     * صفحه‌به‌صفحه خواندن — هتزنر پیش‌فرض ۲۵ ردیف می‌دهد و پلن‌ها بیشترند.
     *
     * `$error` علتِ واقعیِ خالی‌بودن را بیرون می‌دهد. بی‌آن، مدیر پیامِ مبهمِ
     * «فهرست خوانده نشد» می‌دید و نمی‌فهمید توکنش غلط است یا شبکه قطع است —
     * و همان ابهام، عیب‌یابی را به حدس‌وگمان تبدیل می‌کرد.
     */
    private function paged(string $path, string $key, array $query = [], ?string &$error = null): array
    {
        $out = [];
        $page = 1;

        do {
            $r = $this->req('GET', $path, $query + ['page' => $page, 'per_page' => 50]);

            if (! $r['ok']) {
                $error = $r['message'];

                return $page === 1 ? [] : $out;      // صفحهٔ اول خطا = چیزی نداریم
            }

            $rows = (array) ($r['body'][$key] ?? []);
            $out = array_merge($out, $rows);

            $last = (int) data_get($r['body'], 'meta.pagination.last_page', 1);
            $page++;
        } while ($page <= $last && $page <= 20);      // سقفِ ایمنی

        return $out;
    }

    public function testConnection(): array
    {
        $r = $this->req('GET', '/locations');

        if (! $r['ok']) {
            return ['ok' => false, 'message' => $r['message']];
        }

        $n = count((array) ($r['body']['locations'] ?? []));

        return ['ok' => true, 'message' => "اتصال برقرار است — {$n} مکان در دسترس.", 'meta' => ['locations' => $n]];
    }

    // ───────────────────────── کاتالوگ ─────────────────────────

    public function fetchCatalog(): array
    {
        $empty = ['locations' => [], 'plans' => [], 'images' => []];

        if (! $this->isConfigured()) {
            return ['ok' => false, 'message' => 'توکنِ هتزنر تنظیم نشده.'] + $empty;
        }

        $error = null;
        $locations = $this->paged('/locations', 'locations', [], $error);

        if ($locations === []) {
            return ['ok' => false, 'message' => $error ?: 'فهرستِ مکان‌ها خوانده نشد.'] + $empty;
        }

        $outLocations = [];
        $codeByRef = [];

        foreach ($locations as $l) {
            $ref = (string) ($l['name'] ?? '');
            if ($ref === '') {
                continue;
            }

            $code = CloudNaming::locationCode((string) ($l['country'] ?? ''), (string) ($l['city'] ?? ''), $ref);
            $codeByRef[$ref] = $code;

            $outLocations[] = [
                'code'              => $code,
                'country'           => strtoupper((string) ($l['country'] ?? '')),
                'city'              => (string) ($l['city'] ?? '') ?: null,
                'provider_location' => $ref,
                'latitude'          => isset($l['latitude']) ? (float) $l['latitude'] : null,
                'longitude'         => isset($l['longitude']) ? (float) $l['longitude'] : null,
            ];
        }

        /*
        | 🔴 «عرضه می‌شود؟» و «الان موجود است؟» **دو سؤالِ جدا** هستند، و تا
        | شهریور ۱۴۰۵ فقط دومی پرسیده می‌شد.
        |
        | رخداد: مشتری (سرویس #۱۳۵) در چند کشورِ مختلف سرور خرید و هر بار
        | تحویل با `[invalid_input] unsupported location for server type` شکست
        | خورد. علت این نبود که ظرفیت تمام شده باشد — آن ترکیبِ نوع/مکان **اصلاً
        | وجود ندارد**، و ما ردیفش را از جدولِ `prices` ساخته بودیم.
        |
        | ⚠️ `prices[]` یک **جدولِ تعرفه** است، نه فهرستِ مکان‌های پشتیبانی‌شده.
        | ساختنِ ردیف از رویش یعنی حاصل‌ضربِ دکارتیِ «هر نوع × هر مکان».
        |
        | پس دو نقشهٔ جدا ساخته می‌شود، و ردیفی که «عرضه نمی‌شود» باشد **اصلاً
        | ساخته نمی‌شود** — نه اینکه `in_stock=false` بگیرد. «وجود ندارد» با
        | «الان تمام شده» یکی نیست: دومی فردا برمی‌گردد، اولی هرگز.
        */
        $supported = [];
        $availability = [];

        foreach ($this->paged('/datacenters', 'datacenters') as $dc) {
            $loc = (string) data_get($dc, 'location.name', '');
            if ($loc === '') {
                continue;
            }

            foreach ((array) data_get($dc, 'server_types.supported', []) as $id) {
                $supported[$loc][(int) $id] = true;
            }

            foreach ((array) data_get($dc, 'server_types.available', []) as $id) {
                $availability[$loc][(int) $id] = true;
                // یک نوعِ «موجود» قطعاً «عرضه‌شده» هم هست. این خط نصبی را
                // پوشش می‌دهد که `supported` را ندهد.
                $supported[$loc][(int) $id] = true;
            }
        }

        /*
        | 🔴 نقشهٔ خالی هرگز «هیچ‌چیز موجود نیست» خوانده نمی‌شود.
        |
        | هتزنر در ۱ آوریل ۲۰۲۶ فیلدهای `datacenter.server_types.*` را منسوخ
        | اعلام کرد و گفته از ۱ اکتبر ۲۰۲۶ حذف می‌شوند. روزی که حذف شوند این
        | حلقه آرایهٔ خالی می‌سازد و — با کدِ قبلی — **همهٔ** پلن‌های این
        | زیرساخت `in_stock=false` می‌گرفتند و کلِ خط از فروشگاه غیب می‌شد،
        | با کدِ ۲۰۰ و بی‌هیچ خطایی.
        |
        | شکستِ صریح درست است: `cloud:sync` با خطا برمی‌گردد، کاتالوگِ دیروز
        | دست‌نخورده می‌مانَد، و مدیر خبردار می‌شود. همان قاعدهٔ ثبت‌شدهٔ پروژه —
        | «شکستِ خواندن هرگز «همه چیز مرتب است» نیست».
        */

        $ipv4Cents = $this->ipv4MonthlyCents();

        // سربارِ انتقالِ ارز — منبعِ یگانه در CloudPricing (درسِ sn-svc-72)
        $fee = fn (float $x): float => app(CloudPricing::class)->costWithFee($x, 'hetzner');

        $outPlans = [];
        foreach ($this->paged('/server_types', 'server_types') as $t) {
            if (! empty($t['deprecated'])) {
                continue;
            }

            $ref = (string) ($t['name'] ?? '');
            $id  = (int) ($t['id'] ?? 0);
            if ($ref === '') {
                continue;
            }

            /*
            | فیلدِ `locations` از سپتامبر ۲۰۲۵ روی `/server_types` هست و
            | فهرستِ **مکان‌های پشتیبانی‌شدهٔ همان نوع** است — یعنی دقیقاً همان
            | چیزی که `prices[]` نیست.
            |
            | 🔴 **حضور در این آرایه یعنی «می‌شناسمش»، نه «می‌فروشمش».** شکلِ
            | واقعیِ هر ردیف (از پاسخِ زندهٔ حسابِ خودمان، ۱۴ شهریور ۱۴۰۵):
            |
            |   {"id":1,"name":"fsn1","available":false,
            |    "deprecation":{"unavailable_after":"2025-12-31T23:59:59Z"}}
            |
            | یعنی فهرست **همهٔ** مکان‌ها را می‌آورد و تفاوت را در پرچم‌ها
            | می‌گذارد. نسخهٔ اولِ همین گارد صرفِ حضور را «عرضه می‌شود» خواند و
            | نتیجه‌اش این بود که هیچ ردیفی فیلتر نشد (۱۱۴ پلن قبل و بعدِ سینک)
            | — رفعی که با کدِ ۲۰۰ و بی‌هیچ خطایی هیچ کاری نمی‌کرد.
            |
            | سه حالت، و هرکدام پاسخِ متفاوتی دارد:
            |   • نبودن در فهرست            ⇒ عرضه نمی‌شود        ⇒ ردیف نساز
            |   • `unavailable_after` گذشته ⇒ برای همیشه رفته     ⇒ ردیف نساز
            |   • `available:false`         ⇒ هست ولی الان نمی‌شود ⇒ in_stock=false
            |
            | ⚠️ تفکیکِ دو حالتِ آخر عمدی است: «ظرفیت ندارد» فردا برمی‌گردد، پس
            | حذفِ ردیفش یعنی پلن از کاتالوگ می‌پرد و تاریخچه‌اش گم می‌شود.
            */
            $typeLocs = [];
            foreach ((array) ($t['locations'] ?? []) as $tl) {
                $n = is_string($tl)
                    ? $tl
                    : (string) (data_get($tl, 'name') ?? data_get($tl, 'location.name') ?? '');

                if ($n === '') {
                    continue;
                }

                $until = (string) data_get($tl, 'deprecation.unavailable_after', '');
                $ts = $until !== '' ? strtotime($until) : false;

                $typeLocs[$n] = [
                    'gone'  => $ts !== false && $ts < time(),
                    'stock' => (bool) data_get($tl, 'available', true),
                ];
            }

            foreach ((array) ($t['prices'] ?? []) as $p) {
                $locRef = (string) ($p['location'] ?? '');
                $code = $codeByRef[$locRef] ?? null;
                if ($code === null) {
                    continue;
                }

                /*
                | 🔴 گاردِ اصلیِ این رفع: ترکیبی که عرضه نمی‌شود **ردیف نمی‌گیرد**.
                |
                | تعرفه داشتن دلیلِ عرضه‌شدن نیست. بی‌این شرط، `CV-4-8` در مکانی
                | فروخته می‌شد که هتزنر همان‌جا نمی‌سازدش، و تنها بازخوردش یک
                | شکستِ تحویل پس از پرداختِ مشتری بود.
                */
                if ($typeLocs !== []) {
                    $entry = $typeLocs[$locRef] ?? null;

                    // نبود در فهرست، یا تاریخِ عرضه‌اش گذشته ⇒ اصلاً ردیف نگیرد
                    if ($entry === null || $entry['gone']) {
                        continue;
                    }

                    $inStock = $entry['stock'];
                } else {
                    // نسخهٔ قدیمِ API: نقشهٔ datacenter تنها منبع است
                    if (! isset($supported[$locRef][$id])) {
                        continue;
                    }

                    $inStock = (bool) ($availability[$locRef][$id] ?? false);
                }

                // net = بی‌مالیات. مالیاتِ آلمان به ما (شرکتِ خارج از اروپا)
                // نمی‌خورد و gross رقمِ گمراه‌کننده‌ای برای بهای تمام‌شده است.
                $monthly = (float) data_get($p, 'price_monthly.net', 0);
                if ($monthly <= 0) {
                    continue;
                }

                $traffic = (int) (($p['included_traffic'] ?? $t['included_traffic'] ?? 0) / self::GB);

                $outPlans[] = [
                    'provider_ref'      => $ref,
                    'provider_location' => $locRef,
                    'location_code'     => $code,
                    'name'              => strtoupper($ref),
                    'vcpu'              => (int) ($t['cores'] ?? 1),
                    // memory به گیگابایتِ اعشاری می‌آید (۰٫۵ هم دیده می‌شود)
                    'ram_mb'            => (int) round(((float) ($t['memory'] ?? 1)) * 1024),
                    'disk_gb'           => (int) ($t['disk'] ?? 0),
                    'disk_type'         => ((string) ($t['storage_type'] ?? '')) === 'network' ? 'network' : 'nvme',
                    'traffic_gb'        => $traffic,
                    'cpu_kind'          => ((string) ($t['cpu_type'] ?? 'shared')) === 'dedicated' ? 'dedicated' : 'shared',
                    'arch'              => ((string) ($t['architecture'] ?? 'x86')) === 'arm' ? 'arm' : 'x86',
                    // سربارِ انتقالِ ارز (pricing_fx_fee_pct) روی بها می‌نشیند —
                    // همان قاعدهٔ درایورِ GPU؛ بی‌آن، حاشیهٔ کوچکِ مدیر روی
                    // بهایِ خوش‌بینانه سود بود و در عمل ضرر (درسِ sn-svc-72).
                    'cost_eur_cents'    => (int) ceil($fee((float) round($monthly * 100) + $ipv4Cents)),
                    /*
                    | نرخِ ساعتیِ خودِ هتزنر (net) + سهمِ ساعتیِ IPv4 — به
                    | میکرو‌یورو، چون زیرِ یک سنت است و در سنت گم می‌شد.
                    | صورت‌حسابِ ساعتیِ هتزنر از «ماهانه÷۷۲۰» گران‌تر است؛
                    | بی‌این ستون، کفِ فروشِ ساعتی از بهایِ واقعی کمتر می‌ماند.
                    */
                    'cost_hour_eur_micro' => ($h = (float) data_get($p, 'price_hourly.net', 0)) > 0
                        ? (int) round($fee($h * 1_000_000 + ($ipv4Cents / 720) * 10_000))
                        : null,
                    'in_stock'          => $inStock,
                ];
            }
        }

        /*
        | 🔴 کاتالوگِ خالی هرگز «هیچ‌چیز برای فروش نداریم» خوانده نمی‌شود.
        |
        | هتزنر اعلام کرده فیلدهای `datacenter.server_types.*` از ۱ اکتبر ۲۰۲۶
        | حذف می‌شوند. اگر روزی هم آن‌ها بروند و هم شکلِ `locations` عوض شود،
        | این حلقه صفر ردیف می‌سازد — و `CloudCatalogSync` هر پلنی را که در
        | فید نیامده `is_active=false` می‌کند، یعنی **کلِ خطِ این زیرساخت با
        | کدِ ۲۰۰ و بی‌هیچ خطایی از فروشگاه غیب می‌شود**.
        |
        | شکستِ صریح درست است: `cloud:sync` با خطا برمی‌گردد و کاتالوگِ دیروز
        | دست‌نخورده می‌مانَد. همان قاعدهٔ ثبت‌شدهٔ پروژه — خواندنِ ناموفق هرگز
        | «همه‌چیز مرتب است» نیست.
        */
        if ($outPlans === []) {
            return [
                'ok' => false,
                'message' => 'هیچ ترکیبِ قابلِ عرضه‌ای از این زیرساخت خوانده نشد؛ '
                    .'کاتالوگ دست‌نخورده ماند تا ردیفِ سالم بی‌دلیل از فروش خارج نشود.',
                'locations' => [], 'plans' => [], 'images' => [],
            ];
        }

        return [
            'ok' => true, 'message' => '',
            'locations' => $outLocations,
            'plans'     => $outPlans,
            'images'    => $this->fetchImages(),
        ];
    }

    /** بهایِ ماهانهٔ یک IPv4 به سنت — از /pricing، با پشتیبانِ تنظیماتی */
    private function ipv4MonthlyCents(): int
    {
        $override = (int) Setting::get('cloud_ipv4_eur_cents', '-1');
        if ($override >= 0) {
            return $override;
        }

        $r = $this->req('GET', '/pricing');
        if (! $r['ok']) {
            return 60;                                  // ~۰٫۶ یورو، تخمینِ محافظه‌کارانه
        }

        foreach ((array) data_get($r['body'], 'pricing.primary_ips', []) as $ip) {
            if ((string) ($ip['type'] ?? '') !== 'ipv4') {
                continue;
            }

            foreach ((array) ($ip['prices'] ?? []) as $p) {
                $v = (float) data_get($p, 'price_monthly.net', 0);
                if ($v > 0) {
                    return (int) round($v * 100);       // اولین مکان کافی است؛ اختلافش ناچیز
                }
            }
        }

        return 60;
    }

    /** سیستم‌عامل‌ها + نرم‌افزارهای آماده */
    private function fetchImages(): array
    {
        $out = [];

        foreach (['system' => 'os', 'app' => 'app'] as $type => $kind) {
            foreach ($this->paged('/images', 'images', ['type' => $type, 'status' => 'available']) as $img) {
                if (! empty($img['deprecated'])) {
                    continue;
                }

                // ⚠️ نامِ ایمیج نزدِ هتزنر **یکتا نیست**. از ۲۰۲۳ هر سیستم‌عامل دو
                // ایمیج دارد — یکی x86 و یکی arm — با نامِ کاملاً یکسان و شناسهٔ
                // متفاوت؛ یکتا «نام + معماری» است. پس شناسهٔ عددی را نگه می‌داریم:
                //
                //   ۱) دو ردیف روی هم نمی‌افتند. قبلاً ردیفِ arm روی x86 می‌افتاد و
                //      **همهٔ** سیستم‌عامل‌ها از صفحهٔ خرید ناپدید می‌شدند.
                //   ۲) لحظهٔ تحویل همان معماریِ درست سفارش داده می‌شود. نامِ خالی
                //      روی پلنِ arm به x86 می‌افتد و «معماریِ ناسازگار» می‌گیرد —
                //      یعنی پولِ گرفته‌شده و سرورِ تحویل‌نشده.
                $ref = (string) ($img['id'] ?? '');
                if ($ref === '') {
                    continue;
                }

                // شناسه عددی است، پس برای برچسب به نام برمی‌گردیم نه به شناسه.
                $label = (string) ($img['description'] ?? '') ?: ((string) ($img['name'] ?? '') ?: $ref);
                $family = (string) ($img['os_flavor'] ?? '') ?: null;
                $version = (string) ($img['os_version'] ?? '') ?: null;

                // هر دو نسخه ذخیره می‌شوند و `key` برای هر دو یکسان است، پس مشتری
                // یک «اوبونتو ۲۴٫۰۴» می‌بیند نه دو تا؛ ولی موتورِ تحویل می‌داند
                // کدام‌یک به کدام معماری می‌خورد.
                $out[] = [
                    'provider_ref' => $ref,
                    'key'          => CloudNaming::imageKey($kind, $family, $version, $label),
                    'kind'         => $kind,
                    'family'       => $kind === 'app' ? CloudNaming::appFamily($label) : $family,
                    'version'      => $version,
                    'label'        => $label,
                    'arch'         => ((string) ($img['architecture'] ?? 'x86')) === 'arm' ? 'arm' : 'x86',
                    'min_disk_gb'  => (int) ($img['disk_size'] ?? 0),
                ];
            }
        }

        return $out;
    }

    // ───────────────────────── ساخت و مدیریت ─────────────────────────

    public function createServer(array $spec): array
    {
        $fail = ['ref' => null, 'ipv4' => null, 'ipv6' => null, 'root_password' => null, 'status' => 'error'];

        $body = [
            'name'               => $spec['name'],
            'server_type'        => $spec['plan_ref'],
            'location'           => $spec['location_ref'],
            'image'              => $spec['image_ref'],
            'start_after_create' => true,
            'public_net'         => ['enable_ipv4' => true, 'enable_ipv6' => true],
        ];

        if (filled($spec['ssh_keys'] ?? null)) {
            $body['ssh_keys'] = $spec['ssh_keys'];
        }
        if (filled($spec['user_data'] ?? null)) {
            $body['user_data'] = $spec['user_data'];
        }
        if (filled($spec['labels'] ?? null)) {
            $body['labels'] = $spec['labels'];
        }

        $r = $this->req('POST', '/servers', $body);

        // idempotency: نامِ تکراری یعنی «قبلاً ساختیم» نه «نشد»
        if (! $r['ok'] && str_contains($r['message'], 'uniqueness_error')) {
            $found = $this->findByName($spec['name']);

            if ($found !== null) {
                return [
                    'ok' => true, 'message' => 'سرور از قبل ساخته شده بود.',
                    'ref' => (string) $found['id'],
                    'ipv4' => data_get($found, 'public_net.ipv4.ip'),
                    'ipv6' => data_get($found, 'public_net.ipv6.ip'),
                    // رمز فقط لحظهٔ ساخت برمی‌گردد؛ اینجا نداریم
                    'root_password' => null,
                    'status' => $this->mapStatus((string) ($found['status'] ?? '')),
                ];
            }
        }

        if (! $r['ok']) {
            return ['ok' => false, 'message' => $r['message']] + $fail;
        }

        $srv = (array) ($r['body']['server'] ?? []);

        return [
            'ok' => true, 'message' => '',
            'ref'           => (string) ($srv['id'] ?? ''),
            'ipv4'          => data_get($srv, 'public_net.ipv4.ip'),
            'ipv6'          => data_get($srv, 'public_net.ipv6.ip'),
            'root_password' => $r['body']['root_password'] ?? null,
            'status'        => $this->mapStatus((string) ($srv['status'] ?? 'initializing')),
            'raw'           => ['server_type' => data_get($srv, 'server_type.name')],
        ];
    }

    private function findByName(string $name): ?array
    {
        $r = $this->req('GET', '/servers', ['name' => $name]);

        return $r['ok'] ? ((array) ($r['body']['servers'][0] ?? [])) ?: null : null;
    }

    public function serverStatus(string $ref): array
    {
        $r = $this->req('GET', '/servers/'.rawurlencode($ref));

        if (! $r['ok']) {
            return [
                'ok' => false, 'message' => $r['message'], 'status' => 'unknown',
                'ipv4' => null, 'ipv6' => null, 'traffic_used_gb' => null,
            ];
        }

        $srv = (array) ($r['body']['server'] ?? []);
        $out = (int) ($srv['outgoing_traffic'] ?? 0);

        return [
            'ok' => true, 'message' => '',
            'status'          => $this->mapStatus((string) ($srv['status'] ?? '')),
            'ipv4'            => data_get($srv, 'public_net.ipv4.ip'),
            'ipv6'            => data_get($srv, 'public_net.ipv6.ip'),
            'traffic_used_gb' => round($out / self::GB, 2),
            'raw'             => [
                'plan'       => data_get($srv, 'server_type.name'),
                'created'    => $srv['created'] ?? null,
                'rescue'     => $srv['rescue_enabled'] ?? false,
                'locked'     => $srv['locked'] ?? false,
            ],
        ];
    }

    /**
     * فهرستِ همهٔ سرورهای این حساب — با `paged` تا آخرین صفحه.
     *
     * ⚠️ خطا را **ok=false** برمی‌گرداند نه فهرستِ خالی. فرقشان حیاتی است: فهرستِ
     * خالی یعنی «هیچ سرورِ یتیمی نداری» و مدیر خیالش راحت می‌شود؛ اگر در واقع
     * توکن منقضی شده باشد، همان خیالِ راحت دروغ است و سرورهای بی‌مشتری ماه‌ها
     * پول می‌سوزانند.
     */
    public function listServers(): array
    {
        $err = null;
        $rows = $this->paged('/servers', 'servers', [], $err);

        if ($err !== null) {
            return ['ok' => false, 'message' => $err, 'servers' => []];
        }

        $servers = [];

        foreach ($rows as $s) {
            $ref = (string) ($s['id'] ?? '');

            if ($ref === '') {
                continue;
            }

            $servers[] = [
                'ref'      => $ref,
                'name'     => (string) ($s['name'] ?? $ref),
                'status'   => $this->mapStatus((string) ($s['status'] ?? '')),
                'ipv4'     => data_get($s, 'public_net.ipv4.ip'),
                'ipv6'     => data_get($s, 'public_net.ipv6.ip'),
                'plan'     => data_get($s, 'server_type.name'),
                'location' => data_get($s, 'datacenter.location.name'),
                'created'  => $s['created'] ?? null,
            ];
        }

        return ['ok' => true, 'message' => '', 'servers' => $servers];
    }

    /** وضعیتِ هتزنر → واژگانِ ما */
    private function mapStatus(string $s): string
    {
        return match ($s) {
            'running'                              => 'running',
            'off', 'stopping'                      => 'off',
            'initializing', 'starting', 'migrating', 'rebuilding' => 'building',
            'deleting'                             => 'deleted',
            default                                => 'unknown',
        };
    }

    public function power(string $ref, string $action): array
    {
        // «خاموش کردن» را عمداً `shutdown` (نرم، ACPI) می‌فرستیم نه `poweroff`
        // (کشیدنِ برق). poweroff روی سرورِ دیتابیس‌دار داده را خراب می‌کند.
        $path = match ($action) {
            'on'       => 'poweron',
            'off'      => 'shutdown',
            'shutdown' => 'shutdown',
            'reboot'   => 'reboot',
            'reset'    => 'reset',
            default    => null,
        };

        if ($path === null) {
            return ['ok' => false, 'message' => 'عملیاتِ ناشناخته.'];
        }

        $r = $this->req('POST', '/servers/'.rawurlencode($ref).'/actions/'.$path);

        return ['ok' => $r['ok'], 'message' => $r['ok'] ? '' : $r['message']];
    }

    public function rebuild(string $ref, string $imageRef, ?string $password = null): array
    {
        // هتزنر رمز را خودش می‌سازد و پارامترِ رمزِ دلخواه ندارد.
        $r = $this->req('POST', '/servers/'.rawurlencode($ref).'/actions/rebuild', ['image' => $imageRef]);

        return [
            'ok' => $r['ok'],
            'message' => $r['ok'] ? '' : $r['message'],
            'root_password' => $r['body']['root_password'] ?? null,
        ];
    }

    public function resetPassword(string $ref): array
    {
        $r = $this->req('POST', '/servers/'.rawurlencode($ref).'/actions/reset_password');

        return [
            'ok' => $r['ok'],
            'message' => $r['ok'] ? '' : $r['message'],
            'root_password' => $r['body']['root_password'] ?? null,
        ];
    }

    public function console(string $ref): array
    {
        $r = $this->req('POST', '/servers/'.rawurlencode($ref).'/actions/request_console');

        return [
            'ok' => $r['ok'],
            'message' => $r['ok'] ? '' : $r['message'],
            'url'      => $r['body']['wss_url'] ?? null,
            'password' => $r['body']['password'] ?? null,
        ];
    }

    public function metrics(string $ref, string $window = '24h'): array
    {
        $hours = match ($window) {
            '1h'  => 1,
            '7d'  => 168,
            '30d' => 720,
            default => 24,
        };

        // گامِ نمونه‌برداری: ~۱۲۰ نقطه در هر بازه، تا نمودار هم روان باشد هم
        // پاسخ کوچک بماند.
        $step = max(60, (int) round($hours * 3600 / 120));

        $r = $this->req('GET', '/servers/'.rawurlencode($ref).'/metrics', [
            'type'  => 'cpu,network',
            'start' => now()->subHours($hours)->toIso8601String(),
            'end'   => now()->toIso8601String(),
            'step'  => $step,
        ]);

        if (! $r['ok']) {
            return ['ok' => false, 'message' => $r['message'], 'series' => []];
        }

        $series = [];
        foreach ((array) data_get($r['body'], 'metrics.time_series', []) as $name => $data) {
            $key = match ($name) {
                'cpu'                 => 'cpu',
                'network.0.bandwidth.in'  => 'net_in',
                'network.0.bandwidth.out' => 'net_out',
                default               => null,
            };

            if ($key === null) {
                continue;
            }

            // مقادیر رشته‌ای می‌آیند: [[unix_ts, "1.23"], …]
            $series[$key] = array_map(
                fn ($p) => [(int) ($p[0] ?? 0), (float) ($p[1] ?? 0)],
                (array) ($data['values'] ?? [])
            );
        }

        return ['ok' => true, 'message' => '', 'series' => $series];
    }

    public function resize(string $ref, string $planRef, bool $upgradeDisk = true): array
    {
        // هتزنر برای change_type سرورِ **خاموش** می‌خواهد. اگر روشن باشد خطای
        // روشنی می‌دهد؛ همان را به مشتری نشان می‌دهیم تا خودش خاموش کند.
        $r = $this->req('POST', '/servers/'.rawurlencode($ref).'/actions/change_type', [
            'server_type'  => $planRef,
            'upgrade_disk' => $upgradeDisk,
        ]);

        return ['ok' => $r['ok'], 'message' => $r['ok'] ? '' : $r['message']];
    }

    public function deleteServer(string $ref): array
    {
        $r = $this->req('DELETE', '/servers/'.rawurlencode($ref));

        // ۴۰۴ یعنی از قبل نیست — برای خاتمهٔ سرویس همان «موفق» است
        if (! $r['ok'] && $r['status'] === 404) {
            return ['ok' => true, 'message' => 'سرور از قبل حذف شده بود.'];
        }

        return ['ok' => $r['ok'], 'message' => $r['ok'] ? '' : $r['message']];
    }
}
