<?php

namespace App\Services;

use Illuminate\Support\Facades\Http;
use RuntimeException;

class OutboundIdentity
{
    public const REGION = 'us-east-1';
    private const URI = '/v2/email/identities';
    private const BOUNCE = '10 feedback-smtp.us-east-1.amazonses.com';
    private const SPF = 'v=spf1 include:amazonses.com ~all';

    public function __construct(private readonly array $credentials) {}

    /** A service-bound tag recovers interrupted creates without adopting another identity. */
    public function inspect(string $domain, string $binding, array $old): array
    {
        $path = self::URI.'/'.$domain;
        $id = $this->request('GET', $path);
        if ($id === null) {
            if (!empty($old['records'])) {
                return ['phase'=>'review'];
            }
            $this->request('POST', self::URI, [
                'EmailIdentity'=>$domain,
                'Tags'=>[['Key'=>'sn-mail', 'Value'=>$binding]],
            ]);
            $id = $this->request('GET', $path);
        }
        if (!$id) {
            throw new RuntimeException('Identity unavailable');
        }
        $tags = array_column($id['Tags'] ?? [], 'Value', 'Key');
        if (($tags['sn-mail'] ?? '') !== $binding || ($id['IdentityType'] ?? '') !== 'DOMAIN') {
            return ['phase'=>'review'];
        }
        $dk = $id['DkimAttributes'] ?? [];
        $zone = strtolower(rtrim($dk['SigningHostedZone'] ?? 'dkim.amazonses.com', '.'));
        $tokens = $dk['Tokens'] ?? [];
        if (count(array_unique($tokens)) !== 3 || count($tokens) !== 3
            || !preg_match('/^([a-z0-9-]+\.)+amazonses\.com$/D', $zone)
            || ($dk['SigningAttributesOrigin'] ?? 'AWS_SES') !== 'AWS_SES') {
            throw new RuntimeException('Invalid signing metadata');
        }
        $rows = [];
        foreach ($tokens as $token) {
            if (!preg_match('/^[a-z0-9]{32}$/D', $token)) {
                throw new RuntimeException('Invalid record');
            }
            $rows[] = ['CNAME', "$token._domainkey.$domain", "$token.$zone"];
        }
        $mail = $id['MailFromAttributes'] ?? [];
        $from = $mail['MailFromDomain'] ?? '';
        $candidates = ["bounce.$domain", "sn-bounce.$domain", "sn-".substr($binding, 0, 10).".$domain"];
        $host = $old['bounce'] ?? ($from ?: null);
        if (!$host) {
            foreach ($candidates as $candidate) {
                if (!$this->dns($candidate, 'MX') && !$this->dns($candidate, 'TXT')
                    && !$this->dns($candidate, 'CNAME') && !$this->dns($candidate, 'A')
                    && !$this->dns($candidate, 'AAAA') && !$this->dns($candidate, 'NS')) {
                    $host = $candidate;
                    break;
                }
            }
        }
        if (!in_array($host, $candidates, true) || ($from && $from !== $host)) {
            return ['phase'=>'review'];
        }
        $rows[] = ['MX', $host, self::BOUNCE];
        $rows[] = ['TXT', $host, self::SPF];
        $hits = $this->checkRecords($rows);
        $now = time();
        $m = [
            'managed'=>true, 'bounce'=>$host, 'records'=>$rows, 'matches'=>$hits,
            'status'=>$id['VerificationStatus'] ?? 'PENDING', 'dkim'=>$dk['Status'] ?? 'PENDING',
            'mail_from'=>$mail['MailFromDomainStatus'] ?? 'PENDING',
            'checked'=>gmdate('c'), 'dns_checked'=>gmdate('Y-m-d H:i T'),
            'retry_dkim'=>$old['retry_dkim'] ?? 0, 'retry_from'=>$old['retry_from'] ?? 0,
            'phase'=>in_array(false, $hits, true) ? 'dns' : 'verifying',
        ];
        if (array_slice($hits, 0, 3) === [true,true,true] && $m['dkim'] === 'FAILED'
            && $m['retry_dkim'] < $now - 21600) {
            $this->request('POST', '/', ['Action'=>'VerifyDomainDkim','Domain'=>$domain,'Version'=>'2010-12-01']);
            $m['retry_dkim'] = $now;
        }
        // Start verification only after the customer publishes the return-path records.
        if ($hits[3] && $hits[4] && (!$from || $m['mail_from'] === 'FAILED')
            && $m['retry_from'] < $now - 3600) {
            $this->request('PUT', "$path/mail-from", [
                'MailFromDomain'=>$host, 'BehaviorOnMxFailure'=>'USE_DEFAULT_VALUE',
            ]);
            $m['retry_from'] = $now;
        }
        if ($m['phase'] === 'verifying' && $m['status'] === 'SUCCESS'
            && ($id['VerifiedForSendingStatus'] ?? false) === true
            && $m['dkim'] === 'SUCCESS' && ($dk['SigningEnabled'] ?? false) === true
            && $from === $host && $m['mail_from'] === 'SUCCESS') {
            $m['phase'] = 'verified';
            $m['until'] = $now + 1800;
        }
        return $m;
    }

    public function checkRecords(array $rows): array
    {
        $hits = [];
        foreach ($rows as [$type, $name, $value]) {
            $answers = $this->dns($name, $type);
            if ($type === 'TXT' && str_starts_with($name, '_dmarc.')) {
                // Older panels suggested a sample policy. Respect the owner's actual policy.
                $hits[] = count(array_filter($answers, fn($txt)=>preg_match('/^v=DMARC1\s*;/i', $txt))) === 1;
                continue;
            }
            if ($type === 'TXT') {
                $answers = array_values(array_filter($answers, fn($txt)=>preg_match('/^v=spf1\b/i', $txt)));
            }
            $hits[] = $answers === [$value];
        }
        return $hits;
    }

    /** Query public DNS. The hosting machine may also serve an undelegated local zone. */
    protected function dns(string $name, string $type): array
    {
        $response = Http::withoutRedirecting()->connectTimeout(3)->timeout(6)
            ->accept('application/dns-json')->get('https://cloudflare-dns.com/dns-query', [
                'name'=>$name, 'type'=>$type,
            ])->throw()->json();
        if (!in_array($response['Status'] ?? null, [0,3], true)) {
            throw new RuntimeException('DNS temporarily unavailable');
        }
        $types = ['A'=>1,'NS'=>2,'CNAME'=>5,'MX'=>15,'TXT'=>16,'AAAA'=>28];
        $answers = [];
        foreach ($response['Answer'] ?? [] as $rr) {
            if (strtolower(rtrim($rr['name'], '.')) !== $name || $rr['type'] !== $types[$type]) {
                continue;
            }
            $answers[] = $type === 'TXT' ? trim($rr['data'], '"') : strtolower(rtrim($rr['data'], '.'));
        }
        return $answers;
    }

    protected function request(string $verb, string $path, array $data = []): ?array
    {
        $region = self::REGION;
        $host = "email.$region.amazonaws.com";
        $time = gmdate('Ymd\THis\Z');
        $scope = substr($time, 0, 8)."/$region/ses/aws4_request";
        $classic = $path === '/';
        $body = $classic ? http_build_query($data) : ($data ? json_encode($data, JSON_THROW_ON_ERROR) : '');
        $headers = 'host;x-amz-date';
        $canonical = "$verb\n$path\n\nhost:$host\nx-amz-date:$time\n\n$headers\n".hash('sha256', $body);
        $sign = "AWS4-HMAC-SHA256\n$time\n$scope\n".hash('sha256', $canonical);
        $key = 'AWS4'.$this->credentials['SecretAccessKey'];
        foreach (explode('/', $scope) as $part) {
            $key = hash_hmac('sha256', $part, $key, true);
        }
        $sig = hash_hmac('sha256', $sign, $key);
        $auth = 'AWS4-HMAC-SHA256 Credential='.$this->credentials['AccessKeyId']."/$scope, SignedHeaders=$headers, Signature=$sig";
        $result = Http::withoutRedirecting()->connectTimeout(4)->timeout(12)
            ->withHeaders(['X-Amz-Date'=>$time,'Authorization'=>$auth])
            ->withBody($body, $classic ? 'application/x-www-form-urlencoded' : 'application/json')
            ->send($verb, "https://$host$path");
        if ($verb === 'GET' && $result->status() === 404) {
            return null;
        }
        if (!$result->successful()) {
            throw new RuntimeException('Identity API '.$result->status());
        }
        return $classic ? [] : ($result->json() ?? []);
    }
}
