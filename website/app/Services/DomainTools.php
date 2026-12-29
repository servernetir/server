<?php

namespace App\Services;

/** Public registry and DNS data, plus the existing IP lookup. */
class DomainTools
{
    /** سرورهای whois بر اساس پسوند (پرکاربردها + fallback IANA) */
    private const WHOIS = [
        'com' => 'whois.verisign-grs.com', 'net' => 'whois.verisign-grs.com',
        'org' => 'whois.pir.org', 'info' => 'whois.afilias.net',
        'io' => 'whois.nic.io', 'co' => 'whois.nic.co', 'ai' => 'whois.nic.ai',
        'dev' => 'whois.nic.google', 'app' => 'whois.nic.google', 'cloud' => 'whois.nic.cloud',
        'ir' => 'whois.nic.ir', 'shop' => 'whois.nic.shop', 'xyz' => 'whois.nic.xyz',
        'me' => 'whois.nic.me', 'tv' => 'whois.nic.tv', 'biz' => 'whois.nic.biz',
        'de' => 'whois.denic.de', 'uk' => 'whois.nic.uk', 'fr' => 'whois.nic.fr',
        'nl' => 'whois.domain-registry.nl', 'eu' => 'whois.eu', 'ru' => 'whois.tcinet.ru',
    ];

    public function whois(string $domain): array
    {
        $input = trim($domain);
        $parts = parse_url(preg_match('~^https?://~i', $input) ? $input : 'https://'.$input);
        if (! isset($parts['host']) || isset($parts['user']) || isset($parts['pass'])
            || preg_match('~[\x00-\x20\\\\]~', $input)) {
            return ['ok' => false, 'error' => 'invalid_domain'];
        }
        $host = preg_replace('~^www\.~i', '', rtrim($parts['host'], '.'));
        $domain = function_exists('idn_to_ascii')
            ? idn_to_ascii($host, IDNA_USE_STD3_RULES | IDNA_NONTRANSITIONAL_TO_ASCII, INTL_IDNA_VARIANT_UTS46)
            : $host;
        $domain = strtolower((string) $domain);
        if (! filter_var($domain, FILTER_VALIDATE_DOMAIN, FILTER_FLAG_HOSTNAME)
            || ! preg_match('~\.(?:[a-z]{2,63}|xn--[a-z0-9-]{2,59})$~D', $domain)) {
            return ['ok' => false, 'error' => 'invalid_domain'];
        }

        $tld = substr(strrchr($domain, '.'), 1);
        try {
            $report = $this->registration($domain, $tld);
        } catch (\Throwable) {
            // Malformed registry data must not suppress a usable DNS answer.
            $report = null;
        }
        // A DNS answer can be useful on its own. It does not establish registrability.
        try {
            $dns = $this->records($domain);
        } catch (\Throwable) {
            $dns = [];
        }
        if (! $report && ! $dns) {
            return ['ok' => false, 'error' => 'no_data', 'domain' => $domain];
        }
        $report ??= ['server' => null, 'protocol' => null, 'parsed' => ['registered' => null]];
        if ($dns && $report['parsed']['registered'] === false) {
            $report['parsed']['registered'] = null;
        }

        return $report + [
            'ok' => true, 'domain' => $domain, 'tld' => $tld, 'dns' => $dns,
            'unicode' => function_exists('idn_to_utf8') ? idn_to_utf8($domain) : null,
            'checked' => gmdate(DATE_ATOM),
        ];
    }

    protected function records(string $domain): array
    {
        $groups = (new NetworkTools)->allDns($domain)['groups'] ?? [];
        $out = [];
        foreach ($groups as $group) {
            foreach (array_slice($group['records'], 0, 32) as $row) {
                $out[] = ['type' => $group['type'], 'ttl' => $row['ttl'],
                    'data' => mb_substr((string) $row['data'], 0, 1024)];
            }
        }

        return $out;
    }

    private function registration(string $domain, string $tld): ?array
    {
        // The endpoint comes exclusively from IANA, never from a result link or form data.
        $base = $tld === 'ir' ? null : $this->registry($tld);
        if ($base) {
            [$code, $body] = $this->readJson(rtrim($base, '/').'/domain/'.$domain);
            $source = ['protocol' => 'RDAP', 'server' => parse_url($base, PHP_URL_HOST)];
            if ($code === 200 && ($body['objectClassName'] ?? null) === 'domain'
                && strtolower((string) ($body['ldhName'] ?? '')) === $domain) {
                return $source + ['parsed' => $this->parseRdap($body)];
            }
            // A missing object can also mean a subdomain or a reserved name.
            if ($code === 404 && ($body['errorCode'] ?? null) === 404) {
                return $source + ['parsed' => ['registered' => false]];
            }
            if (in_array($code, [401, 403, 429], true)) {
                return null;
            }
        }

        $server = self::WHOIS[$tld] ?? $this->ianaServer($tld);
        if (! $server || ! ($raw = $this->query($server, $domain))) {
            return null;
        }
        $parsed = $this->parseWhois($raw, $domain);
        return $parsed === null ? null : ['protocol' => 'WHOIS', 'server' => $server, 'parsed' => $parsed];
    }

    protected function registry(string $tld): ?string
    {
        $map = \Illuminate\Support\Facades\Cache::remember('tools.rdap.bootstrap.v1', 86400, function () {
            [$status, $bootstrap] = $this->readJson('https://data.iana.org/rdap/dns.json');
            if ($status !== 200 || empty($bootstrap['services'])) {
                return null;
            }
            $map = [];
            foreach ($bootstrap['services'] as [$suffixes, $urls]) {
                foreach ($urls as $url) {
                    if (preg_match('~^https://[a-z0-9.-]+(?:/[a-z0-9_./-]*)?$~iD', $url)) {
                        foreach ($suffixes as $suffix) {
                            $map[strtolower($suffix)] = $url;
                        }
                        break;
                    }
                }
            }
            return $map;
        });
        return $map[$tld] ?? null;
    }

    protected function readJson(string $url): array
    {
        $options = SafeUrl::curlOptionsFor($url);
        if (! $options) {
            return [0, []];
        }
        $ch = curl_init($url);
        $body = '';
        curl_setopt_array($ch, $options + [
            CURLOPT_TIMEOUT => 5, CURLOPT_CONNECTTIMEOUT => 3,
            CURLOPT_USERAGENT => 'ServerNet-DomainLookup/1.0',
            CURLOPT_HTTPHEADER => ['Accept: application/rdap+json, application/json'],
            CURLOPT_WRITEFUNCTION => static function ($ch, $bytes) use (&$body) {
                if (strlen($body) + strlen($bytes) > 1048576) {
                    return 0;
                }
                $body .= $bytes;
                return strlen($bytes);
            },
        ]);
        $ok = curl_exec($ch);
        $code = curl_getinfo($ch, CURLINFO_HTTP_CODE);
        curl_close($ch);
        $data = $ok ? json_decode($body, true, 48) : null;
        return [$code, is_array($data) ? $data : []];
    }

    private function parseRdap(array $object): array
    {
        $events = [];
        foreach ($object['events'] ?? [] as $event) {
            if (isset($event['eventAction'], $event['eventDate'])) {
                $events[$event['eventAction']] = $event['eventDate'];
            }
        }
        $registrar = $iana = null;
        // Do not expose contact cards, remarks, abuse addresses or identifiers of individuals.
        foreach ($object['entities'] ?? [] as $entity) {
            if (! in_array('registrar', $entity['roles'] ?? [], true)) {
                continue;
            }
            foreach ($entity['vcardArray'][1] ?? [] as $field) {
                if (($field[0] ?? null) === 'fn' && is_string($field[3] ?? null)) {
                    $registrar = $field[3];
                }
            }
            foreach ($entity['publicIds'] ?? [] as $id) {
                if (($id['type'] ?? null) === 'IANA Registrar ID') {
                    $iana = $id['identifier'] ?? null;
                }
            }
            break;
        }
        $signed = $object['secureDNS']['delegationSigned'] ?? null;

        return [
            'registered' => true, 'registrar' => $registrar, 'iana' => $iana,
            'created' => $events['registration'] ?? null, 'updated' => $events['last changed'] ?? null,
            'expires' => $events['expiration'] ?? null, 'transfer' => $events['transfer'] ?? null,
            'status' => array_values(array_slice(array_filter($object['status'] ?? [], 'is_string'), 0, 24)),
            'nameservers' => array_values(array_unique(array_map('strtolower',
                array_column(array_slice($object['nameservers'] ?? [], 0, 32), 'ldhName')))),
            'dnssec' => is_bool($signed) ? ($signed ? 'signed' : 'unsigned') : null,
        ];
    }

    private function ianaServer(string $tld): ?string
    {
        $raw = $this->query('whois.iana.org', $tld);
        if ($raw && preg_match('~whois:\s*([^\s]+)~i', $raw, $m)) {
            return trim($m[1]);
        }

        return null;
    }

    protected function query(string $server, string $q): ?string
    {
        if (! filter_var($server, FILTER_VALIDATE_DOMAIN, FILTER_FLAG_HOSTNAME)) {
            return null;
        }
        $ip = @gethostbyname($server);
        if (! SafeUrl::isPublicIp($ip)) {
            return null;
        }
        $fp = @fsockopen($ip, 43, $errno, $errstr, 3);
        if (! $fp) {
            return null;
        }
        stream_set_timeout($fp, 3);
        fwrite($fp, $q."\r\n");
        $out = stream_get_contents($fp, 200000);
        $timedOut = stream_get_meta_data($fp)['timed_out'];
        fclose($fp);
        return ! $timedOut && $out ? mb_scrub($out, 'UTF-8') : null;
    }

    private function parseWhois(string $raw, string $domain): ?array
    {
        if (preg_match('~^\s*[%#]?\s*(?:No match(?: for)?\b|NOT FOUND\b|Domain not found\b|No entries found\b|No Data Found\b|status:\s*(?:free|available|available for registration)\s*$)~im', $raw)) {
            return ['registered' => false];
        }
        if (! preg_match('~^\h*(?:domain(?: name)?|domainname)\h*:\s*'.preg_quote($domain, '~').'\.?\s*$~im', $raw)) {
            return null;
        }
        $grab = function (array $keys) use ($raw): ?string {
            foreach ($keys as $k) {
                if (preg_match('~^\s*'.preg_quote($k, '~').'\h*:\h*(.+)$~im', $raw, $m)) {
                    $v = trim($m[1]);
                    if ($v !== '' && ! preg_match('~redacted|privacy|data protected~i', $v)) {
                        return $v;
                    }
                }
            }

            return null;
        };
        $grabAll = function (string $k) use ($raw): array {
            preg_match_all('~^\s*'.preg_quote($k, '~').'\h*:\h*(.+)$~im', $raw, $m);

            return array_values(array_unique(array_map('trim', $m[1] ?? [])));
        };

        return [
            'registered'  => true,
            'registrar'   => $grab(['Registrar', 'Sponsoring Registrar', 'registrar']),
            'created'     => $grab(['Creation Date', 'Created On', 'created', 'Domain Registration Date', 'Registered On']),
            'updated'     => $grab(['Updated Date', 'Last Updated', 'last-update', 'last-updated', 'Modified']),
            'expires'     => $grab(['Registry Expiry Date', 'Registrar Registration Expiration Date', 'Expiration Date', 'Expiration Time', 'expire', 'Expiry Date', 'paid-till', 'Domain Expiration Date', 'expire-date', 'expires']),
            'status'      => array_slice($grabAll('Domain Status') ?: $grabAll('status'), 0, 24),
            'nameservers' => array_map('strtolower', array_slice($grabAll('Name Server') ?: $grabAll('nserver'), 0, 32)),
            'dnssec'      => $grab(['DNSSEC']),
            'country'     => $grab(['Registrant Country', 'country']),
        ];
    }

    /* ============ IP ============ */

    public function ipInfo(string $ip): array
    {
        $ip = trim($ip);
        // نام دامنه → IP
        if ($ip !== '' && ! filter_var($ip, FILTER_VALIDATE_IP)) {
            $host = preg_replace('~^https?://|/.*$~', '', $ip);
            $resolved = gethostbyname($host);
            if ($resolved !== $host && filter_var($resolved, FILTER_VALIDATE_IP)) {
                $ip = $resolved;
            }
        }
        if ($ip !== '' && ! filter_var($ip, FILTER_VALIDATE_IP)) {
            return ['ok' => false, 'error' => 'invalid_ip'];
        }

        $fields = 'status,message,continent,country,countryCode,region,regionName,city,zip,lat,lon,timezone,offset,isp,org,as,asname,reverse,mobile,proxy,hosting,query';
        $url = 'http://ip-api.com/json/'.urlencode($ip).'?fields='.$fields.'&lang='.(app()->getLocale() === 'fa' ? 'en' : app()->getLocale());
        $ch = curl_init($url);
        curl_setopt_array($ch, [CURLOPT_RETURNTRANSFER => true, CURLOPT_TIMEOUT => 10, CURLOPT_CONNECTTIMEOUT => 6]);
        $raw = curl_exec($ch);
        curl_close($ch);
        if ($raw === false) {
            return ['ok' => false, 'error' => 'unreachable'];
        }
        $d = json_decode($raw, true);
        if (($d['status'] ?? '') !== 'success') {
            return ['ok' => false, 'error' => 'lookup_failed', 'message' => $d['message'] ?? null];
        }
        $d['ok'] = true;
        $d['flag'] = $this->flag($d['countryCode'] ?? '');

        return $d;
    }

    private function flag(string $cc): string
    {
        $cc = strtoupper($cc);
        if (strlen($cc) !== 2) {
            return '🌐';
        }

        return mb_convert_encoding('&#'.(127397 + ord($cc[0])).';&#'.(127397 + ord($cc[1])).';', 'UTF-8', 'HTML-ENTITIES');
    }
}
