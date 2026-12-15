<?php

namespace App\Services;

/**
 * پینگ و HTTP چندنقطه‌ای از شبکه‌ی نودهای check-host.net — ۵۰+ نقطه‌ی جهان،
 * شامل چند نود داخل ایران (تهران/اصفهان/شیراز) که برای مشتری ایرانی
 * جذاب‌ترین بخش ماجراست.
 *
 * چرا API بیرونی: نقطه‌ی دید چندجغرافیایی را نمی‌شود از یک سرور ساخت؛
 * check-host.net یک API عمومی JSON دارد (بدون کلید) و ما فقط نمایش‌دهنده‌ایم.
 * جریان دو‌مرحله‌ای است: «شروع بررسی» شناسه می‌دهد، بعد نتیجه‌ها را نودبه‌نود
 * poll می‌کنیم. نودی که در بودجه‌ی زمانی جواب نداد صادقانه «در انتظار» علامت
 * می‌خورد — نه «خطا».
 *
 * ⚠️ SSRF این‌جا موضوعیت ندارد: تنها مقصد HTTP ما check-host.net است و هدفِ
 * واردشده‌ی کاربر فقط به‌عنوان پارامتر به آن می‌رود؛ با این‌حال ورودی از همان
 * اعتبارسنج‌های NetworkTools رد می‌شود تا آشغال هم نفرستیم.
 *
 * تماس‌های شبکه در متدهای protected جمع‌اند (تست جایگزین می‌کند)؛
 * نرمال‌سازها توابع خالص‌اند و با پاسخ‌های واقعیِ ضبط‌شده تست می‌شوند.
 */
class CheckHost
{
    private const BASE = 'https://check-host.net';

    /** کل بودجه‌ی انتظار برای نتیجه‌ها (ثانیه) — بعدش «در انتظار» گزارش می‌شود */
    public const POLL_BUDGET = 14;

    /** فاصله‌ی بین pollها (ثانیه) */
    private const POLL_INTERVAL = 3;

    public function __construct(private NetworkTools $net) {}

    /* ============================================================= پینگ جهانی */

    public function ping(string $target): array
    {
        $host = $this->normalizeHost($target);
        if ($host === null) {
            return ['ok' => false, 'error' => 'invalid_domain'];
        }

        $start = $this->startCheck('check-ping', $host);
        if ($start === null) {
            return ['ok' => false, 'error' => 'unreachable'];
        }

        return self::report($host, $start, $this->pollResult($start['request_id']));
    }

    /** The browser can only refresh a short-lived check started here. */
    public function livePing(string $target, ?string $ticket): array
    {
        return $this->liveCheck($this->normalizeHost($target), $ticket, false);
    }

    public function liveHttp(string $target, ?string $ticket): array
    {
        return $this->liveCheck($this->webTarget($target), $ticket, true);
    }

    private function liveCheck(?string $host, ?string $ticket, bool $web): array
    {
        $prefix = $web ? 'global-http:' : 'global-ping:';
        if ($host === null) {
            return ['ok' => false, 'error' => 'invalid_domain'];
        }
        if ($ticket === null) {
            $start = $this->startCheck($web ? 'check-http' : 'check-ping', $host);
            if (!$start) {
                return ['ok' => false, 'error' => 'unreachable'];
            }
            $ticket = bin2hex(random_bytes(24));
            $job = ['host' => $host, 'start' => $start, 'time' => time(), 'result' => []];
        } else {
            $job = cache()->get($prefix.$ticket);
            if (!$job || $job['host'] !== $host || time() - $job['time'] > 75) {
                return ['ok' => false, 'error' => 'expired'];
            }
            $raw = $this->get(self::BASE.'/check-result/'.rawurlencode($job['start']['request_id']));
            $snapshot = json_decode($raw ?? '', true);
            if (is_array($snapshot)) {
                $known = array_intersect_key($snapshot, $job['start']['nodes']);
                $job['result'] = array_filter($known, fn ($v) => $v !== null) + $job['result'];
            }
        }

        $report = $web
            ? self::httpReport($host, $job['start'], $job['result'])
            : self::report($host, $job['start'], $job['result']);
        if ($report['answered'] < $report['nodes'] && time() - $job['time'] < ($web ? 52 : 21)) {
            cache()->put($prefix.$ticket, $job, 80);
            $report['ticket'] = $ticket;
        } else {
            cache()->forget($prefix.$ticket);
        }
        return $report;
    }

    private static function report(string $host, array $start, array $result): array
    {
        $rows = self::normalizePing($start['nodes'], $result);
        $summary = self::pingSummary($rows);
        return [
            'ok' => true,
            'domain' => $host,
            'rows' => $rows,
            'reachable' => $summary['ok'],
            'answered' => $summary['answered'],
            'nodes' => $summary['nodes'],
        ];
    }

    /**
     * نرمال‌سازی نتیجه‌ی پینگ — تابع خالص.
     *
     * شکل ورودی (پاسخ واقعی API):
     *   nodes:  {"ir1.node.check-host.net": ["ir","Iran","Tehran","1.2.3.4","AS..."], ...}
     *   result: {"node": [[["OK",0.024,"ip"],["OK",0.023],...]]} · null = هنوز نیامده
     *           عضو تکی می‌تواند ["TIMEOUT",3.0] یا ["MALFORMED",...] باشد
     */
    public static function normalizePing(array $nodes, array $result): array
    {
        $rows = [];
        foreach ($nodes as $node => $meta) {
            [$cc, $country, $city] = [$meta[0] ?? '', $meta[1] ?? '', $meta[2] ?? ''];

            $r = $result[$node] ?? null;
            if ($r === null) {
                $rows[] = self::row($node, $cc, $country, $city, 'pending');
                continue;
            }

            $pings = is_array($r[0] ?? null) ? $r[0] : [];
            if ($pings === []) {
                // نود جواب داد ولی بی‌داده — از دید ما «خطا»ی همان نود است
                $rows[] = self::row($node, $cc, $country, $city, 'error');
                continue;
            }

            $times = [];
            $sent = 0;
            $ip = null;
            foreach ($pings as $p) {
                if (!is_array($p)) {
                    continue;
                }
                if (is_string($p[2] ?? null) && filter_var($p[2], FILTER_VALIDATE_IP)) {
                    $ip ??= $p[2];
                }
                if (($p[0] ?? '') === 'OK' && is_numeric($p[1] ?? null) && $p[1] >= 0) {
                    $times[] = (float) $p[1] * 1000;
                    $sent++;
                } elseif (($p[0] ?? '') === 'TIMEOUT') {
                    $sent++;
                }
            }
            if (!$sent || $sent !== count($pings)) {
                $rows[] = self::row($node, $cc, $country, $city, 'error', ['ip' => $ip]);
                continue;
            }

            $rows[] = self::row($node, $cc, $country, $city, $times === [] ? 'timeout' : 'ok', [
                'ip' => $ip,
                'sent' => $sent,
                'recv' => count($times),
                'loss' => $sent > 0 ? (int) round((1 - count($times) / $sent) * 100) : 100,
                'min'  => $times === [] ? null : round(min($times), 1),
                'avg'  => $times === [] ? null : round(array_sum($times) / count($times), 1),
                'max'  => $times === [] ? null : round(max($times), 1),
            ]);
        }

        return self::iranFirst($rows);
    }

    /** @return array{nodes:int,answered:int,ok:int} */
    public static function pingSummary(array $rows): array
    {
        return [
            'nodes'    => count($rows),
            'answered' => count(array_filter($rows, fn ($r) => $r['state'] !== 'pending')),
            'ok'       => count(array_filter($rows, fn ($r) => $r['state'] === 'ok')),
        ];
    }

    /* ============================================================= HTTP جهانی */

    /** Only the public root is tested. Never forward credentials, query strings or fragments. */
    private function webTarget(string $target): ?string
    {
        $value = trim($target);
        if (filter_var($value, FILTER_VALIDATE_IP, FILTER_FLAG_IPV6)) {
            $value = '['.$value.']';
        }
        if (!preg_match('~^https?://~i', $value)) {
            $value = 'https://'.$value;
        }
        $parts = parse_url($value);
        if (!is_array($parts) || isset($parts['user']) || isset($parts['pass']) || empty($parts['host'])) {
            return null;
        }
        $scheme = strtolower($parts['scheme']);
        if (isset($parts['port']) && $parts['port'] !== ($scheme === 'https' ? 443 : 80)) {
            return null;
        }
        $host = strtolower($parts['host']);
        if (str_starts_with($host, '[') && str_ends_with($host, ']')) {
            $host = substr($host, 1, -1);
            if (!filter_var($host, FILTER_VALIDATE_IP, FILTER_FLAG_IPV6)) {
                return null;
            }
        }
        if (filter_var($host, FILTER_VALIDATE_IP)) {
            if (!SafeUrl::isPublicIp($host)) {
                return null;
            }
            $host = str_contains($host, ':') ? '['.$host.']' : $host;
        } else {
            if (function_exists('idn_to_ascii')) {
                $host = idn_to_ascii($host) ?: '';
            }
            if (!filter_var($host, FILTER_VALIDATE_DOMAIN, FILTER_FLAG_HOSTNAME)
                || !preg_match('/[.][a-z][a-z0-9-]+$/iD', $host)
                || preg_match('/[.](local|localhost|internal|invalid|test|lan|home)$/iD', $host)) {
                return null;
            }
        }
        return $scheme.'://'.$host.'/';
    }

    public function http(string $target): array
    {
        $url = $this->webTarget($target);
        if ($url === null) {
            return ['ok' => false, 'error' => 'invalid_domain'];
        }
        $start = $this->startCheck('check-http', $url);
        if ($start === null) {
            return ['ok' => false, 'error' => 'unreachable'];
        }
        return self::httpReport($url, $start, $this->pollResult($start['request_id']));
    }

    private static function httpReport(string $url, array $start, array $result): array
    {
        $rows = self::normalizeHttp($start['nodes'], $result);
        $summary = self::httpSummary($rows);
        foreach ($rows as $index => $row) {
            unset($rows[$index]['message']);
        }
        return [
            'ok' => true,
            'domain' => parse_url($url, PHP_URL_HOST),
            'url' => $url,
            'rows' => $rows,
            'reachable' => $summary['ok'],
            'answered' => $summary['answered'],
            'nodes' => $summary['nodes'],
            'iran_ok' => $summary['iran_ok'],
        ];
    }

    /**
     * نرمال‌سازی نتیجه‌ی HTTP — تابع خالص.
     *
     * شکل هر نود (پاسخ واقعی API):
     *   [[1, 0.638, "OK", "200", "65.109.176.14"]]   موفق (کد گاهی int می‌آید)
     *   [[0, 3.0, "Connect timeout", null, null]]     ناموفق
     *   [null, {"message": "Connect timeout"}]        خطای نود
     *   null                                          هنوز نیامده
     */
    public static function normalizeHttp(array $nodes, array $result): array
    {
        $rows = [];
        foreach ($nodes as $node => $meta) {
            [$cc, $country, $city] = [$meta[0] ?? '', $meta[1] ?? '', $meta[2] ?? ''];

            $r = $result[$node] ?? null;
            if ($r === null) {
                $rows[] = self::row($node, $cc, $country, $city, 'pending');
                continue;
            }

            $first = $r[0] ?? null;
            if (! is_array($first)) {
                $msg = is_array($r[1] ?? null) ? (string) ($r[1]['message'] ?? '') : '';
                $rows[] = self::row($node, $cc, $country, $city, 'error', ['message' => $msg ?: null]);
                continue;
            }

            $status = is_numeric($first[3] ?? null) ? (int) $first[3] : 0;
            $code = $status >= 100 && $status <= 599 ? (string) $status : null;
            $up = $code !== null && $status >= 200 && $status < 400;
            $state = $up ? 'ok' : ($code !== null || ($first[0] ?? null) === 0 ? 'down' : 'error');
            $rows[] = self::row($node, $cc, $country, $city, $state, [
                'time_ms' => is_numeric($first[1] ?? null) && $first[1] >= 0 ? (int) round($first[1] * 1000) : null,
                'status' => $code,
                'ip' => is_string($first[4] ?? null) && filter_var($first[4], FILTER_VALIDATE_IP) ? $first[4] : null,
                'message' => $up ? null : ($first[2] ?? null),
            ]);
        }

        return self::iranFirst($rows);
    }

    /** @return array{nodes:int,answered:int,ok:int,iran_ok:bool|null} */
    public static function httpSummary(array $rows): array
    {
        $iran = array_filter($rows, fn ($r) => $r['cc'] === 'ir' && in_array($r['state'], ['ok', 'down'], true));

        return [
            'nodes'    => count($rows),
            'answered' => count(array_filter($rows, fn ($r) => $r['state'] !== 'pending')),
            'ok'       => count(array_filter($rows, fn ($r) => $r['state'] === 'ok')),
            // جمع‌بندی ایران: null یعنی هیچ نود ایرانی جواب نداد — قضاوت نکن
            'iran_ok'  => $iran === [] ? null
                : count(array_filter($iran, fn ($r) => $r['state'] === 'ok')) > 0,
        ];
    }

    /* ============================================================= کمکی */

    private static function row(string $node, string $cc, string $country, string $city, string $state, array $extra = []): array
    {
        return [
            'node'    => explode('.', $node)[0],
            'cc'      => strtolower($cc),
            'country' => $country,
            'city'    => $city,
            'state'   => $state,
        ] + $extra;
    }

    /** نودهای ایران اول — جذاب‌ترین ردیف‌ها برای مخاطب ما؛ بقیه بر اساس کشور */
    private static function iranFirst(array $rows): array
    {
        usort($rows, function ($a, $b) {
            $ai = $a['cc'] === 'ir' ? 0 : 1;
            $bi = $b['cc'] === 'ir' ? 0 : 1;

            return $ai <=> $bi ?: strcmp($a['country'], $b['country']) ?: strcmp($a['city'], $b['city']);
        });

        return $rows;
    }

    /** میزبان معتبر (دامنه یا IP) یا null */
    private function normalizeHost(string $input): ?string
    {
        $s = trim($input);
        $s = preg_replace('~^https?://~i', '', $s) ?? '';
        $s = trim(explode('/', $s)[0]);

        if (filter_var($s, FILTER_VALIDATE_IP)) {
            return SafeUrl::isPublicIp($s) ? $s : null;
        }

        $domain = $this->net->host($s);
        return $domain && str_starts_with(strtolower($s), 'www.') ? 'www.'.$domain : $domain;
    }

    /* ---- درزهای شبکه (در تست جایگزین می‌شوند) ---- */

    /** شروع بررسی؛ null = check-host در دسترس نیست */
    protected function startCheck(string $type, string $target): ?array
    {
        $raw = $this->get(self::BASE.'/'.$type.'?host='.urlencode($target));
        $d = is_string($raw) ? json_decode($raw, true) : null;

        if (! is_array($d) || (int) ($d['ok'] ?? 0) !== 1 || empty($d['request_id']) || empty($d['nodes'])) {
            return null;
        }

        return $d;
    }

    /** poll نتیجه تا سقف بودجه؛ نودهای دیرکرده pending می‌مانند */
    protected function pollResult(string $requestId): array
    {
        if (! app()->runningInConsole()) {
            @set_time_limit(self::POLL_BUDGET + 30);
        }

        $deadline = microtime(true) + self::POLL_BUDGET;
        $result = [];

        while (true) {
            sleep(self::POLL_INTERVAL);

            $raw = $this->get(self::BASE.'/check-result/'.rawurlencode($requestId));
            $d = is_string($raw) ? json_decode($raw, true) : null;
            if (is_array($d)) {
                $result = $d;
                // همه جواب دادند؟ زودتر تمام کن
                if (! in_array(null, $d, true)) {
                    break;
                }
            }

            if (microtime(true) >= $deadline) {
                break;
            }
        }

        return array_filter($result, fn ($v) => $v !== null);
    }

    protected function get(string $url): ?string
    {
        $ch = curl_init($url);
        curl_setopt_array($ch, [
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_TIMEOUT        => 10,
            CURLOPT_CONNECTTIMEOUT => 6,
            CURLOPT_HTTPHEADER     => ['Accept: application/json'],
            CURLOPT_USERAGENT      => 'ServerNet-Tools/1.0 (+https://servernet.cloud)',
        ]);
        $raw = curl_exec($ch);
        $code = curl_getinfo($ch, CURLINFO_HTTP_CODE);
        curl_close($ch);

        return is_string($raw) && $code === 200 ? $raw : null;
    }
}
