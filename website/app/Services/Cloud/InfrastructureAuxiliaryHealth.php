<?php

namespace App\Services\Cloud;

use App\Models\Setting;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Http;

/** Connection evidence only; never writes DNS, proxy hosts, or agent desired state. */
class InfrastructureAuxiliaryHealth
{
    private const KEYS = [
        'cloudflare' => ['cloudflare_token', 'cloudflare_zone_id'],
        'npm' => ['npm_base_url', 'npm_base_domain', 'npm_email', 'npm_password'],
    ];

    public function fingerprint(string $provider): string
    {
        $values = [];
        foreach (self::KEYS[$provider] ?? [] as $key) {
            $values[$key] = Setting::get($key);
        }
        $values['zone'] = config('servernet.subdomain_zone');
        return hash_hmac('sha256', json_encode($values, JSON_THROW_ON_ERROR), (string) config('app.key'));
    }

    public function record(string $provider, bool $ok, string $fingerprint): void
    {
        if (!isset(self::KEYS[$provider]) || !hash_equals($this->fingerprint($provider), $fingerprint)) {
            return;
        }
        Setting::put('infra_aux_check_'.$provider, json_encode([
            'version' => 1, 'ok' => $ok, 'at' => now()->toIso8601String(), 'fingerprint' => $fingerprint,
        ], JSON_THROW_ON_ERROR));
    }

    public function testConnections(): array
    {
        $results = [];
        foreach (array_keys(self::KEYS) as $provider) {
            $fingerprint = $this->fingerprint($provider);
            try {
                $result = $provider === 'cloudflare' ? $this->testCloudflare() : $this->testNpm();
            } catch (\Throwable) {
                // Transport exceptions can include secrets or internal URLs.
                $result = ['ok' => false, 'message' => 'آزمون اتصال انجام نشد؛ تنظیمات و دسترسی بررسی شود.'];
            }
            $this->record($provider, $result['ok'] === true, $fingerprint);
            $results[$provider] = $result;
        }
        return $results;
    }

    private function testCloudflare(): array
    {
        $token = Setting::getSecret('cloudflare_token');
        $zone = (string) Setting::get('cloudflare_zone_id');
        if (blank($token) || !preg_match('/^[a-f0-9]{32}$/i', $zone)) {
            return ['ok' => false, 'message' => 'توکن و شناسهٔ معتبر Zone لازم است.'];
        }
        $http = Http::withToken($token)->acceptJson()->connectTimeout(5)->timeout(15);
        $response = $http->get('https://api.cloudflare.com/client/v4/zones/'.$zone);
        $body = $response->json();
        $expected = strtolower(trim((string) config('servernet.subdomain_zone')));
        if (!$response->successful() || !is_array($body) || ($body['success'] ?? null) !== true
            || data_get($body, 'result.id') !== $zone || data_get($body, 'result.status') !== 'active'
            || $expected === '' || strtolower((string) data_get($body, 'result.name')) !== $expected) {
            return ['ok' => false, 'message' => 'دسترسی و فعال‌بودن Zone مورد انتظار تأیید نشد.'];
        }
        $records = $http->get('https://api.cloudflare.com/client/v4/zones/'.$zone.'/dns_records', ['per_page' => 1]);
        $data = $records->json();
        $ok = $records->successful() && is_array($data) && ($data['success'] ?? null) === true
            && is_array($data['result'] ?? null);
        return ['ok' => $ok, 'message' => $ok
            ? 'Zone فعال و دسترسی خواندن DNS تأیید شد؛ هیچ رکوردی تغییر نکرد.'
            : 'دسترسی خواندن رکوردهای DNS تأیید نشد.'];
    }

    private function testNpm(): array
    {
        $npm = app(NpmClient::class);
        if (!$npm->isConfigured() || blank($npm->baseDomain())) {
            return ['ok' => false, 'message' => 'آدرس، دامنهٔ پایه و اطلاعات ورود NPM در پنل تنظیم نشده‌اند.'];
        }
        return $npm->testConnection();
    }

    public function rows(): array
    {
        $rows = [];
        foreach (array_keys(self::KEYS) as $provider) {
            $configured = $provider === 'cloudflare'
                ? filled(Setting::getSecret('cloudflare_token')) && filled(Setting::get('cloudflare_zone_id'))
                : app(NpmClient::class)->isConfigured() && filled(app(NpmClient::class)->baseDomain());
            $state = $configured ? 'review' : 'inactive';
            $detail = $configured ? 'آزمون اتصال تازه لازم است.' : 'اطلاعات اتصال کامل نیست.';
            try {
                $r = json_decode((string) Setting::get('infra_aux_check_'.$provider), true, 8, JSON_THROW_ON_ERROR);
                $at = is_array($r) && is_string($r['at'] ?? null) ? Carbon::parse($r['at']) : null;
                if ($configured && ($r['version'] ?? null) === 1 && is_bool($r['ok'] ?? null)
                    && is_string($r['fingerprint'] ?? null) && hash_equals($this->fingerprint($provider), $r['fingerprint'])
                    && $at && $at->gte(now()->subHours(24)) && $at->lte(now()->addMinute())) {
                    $state = $r['ok'] ? 'active' : 'review';
                    $detail = $r['ok'] ? 'آخرین آزمون خواندنی اتصال موفق است.' : 'آخرین آزمون اتصال ناموفق است.';
                }
            } catch (\Throwable) {
            }
            $rows[$provider] = $this->row($state, $detail);
        }
        $healthy = filled(Setting::getSecret('agent_pull_token'));
        foreach (['countryroutes', 'portforwards'] as $endpoint) {
            try {
                $raw = Setting::get('agent_seen_'.$endpoint);
                $at = filled($raw) ? Carbon::parse($raw) : null;
                $healthy = $healthy && $at && $at->gte(now()->subMinutes(10)) && $at->lte(now()->addMinute());
            } catch (\Throwable) {
                $healthy = false;
            }
        }
        $rows['agent'] = $this->row($healthy ? 'active' : 'review', $healthy
            ? 'هر دو عامل مسیریابی و پورت‌فوروارد در ۱۰ دقیقهٔ اخیر درخواست معتبر داشته‌اند.'
            : 'ضربان تازهٔ هر دو عامل تأیید نشد؛ توکن و زمان آخرین دریافت بررسی شود.');
        return $rows;
    }

    private function row(string $state, string $detail): array
    {
        return ['state' => $state, 'label' => match ($state) {
            'active' => 'اتصال تأیید شد', 'inactive' => 'تنظیم نشده', default => 'نیاز به بررسی',
        }, 'detail' => $detail];
    }
}
