<?php
namespace App\Console\Commands;

use App\Models\Service;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;

final class SyncOutboundMail extends Command
{
    protected $signature = 'mail:outbound-sync {--service=}';
    protected $description = 'Check outbound DNS without changing customer zones or enabling relay';
    private const REGION = 'us-east-1';

    public function handle(): int
    {
        $failed = 0;
        Service::where('status','active')->where('provision_status','done')
            ->where('plan','like','sn_email_%')
            ->when($this->option('service'), fn($q,$id) => $q->whereKey($id))
            ->eachById(function ($s) use (&$failed) {
                try { $this->sync($s); }
                catch (\Throwable $e) {
                    $this->error("Outbound check failed for service {$s->id} (".$e::class.")");
                    $failed++;
                }
            });
        return $failed ? 1 : 0;
    }

    private function sync(Service $s): void
    {
        $d = strtolower((string)$s->domain);
        if (!preg_match('/^sn_email_\d+$/D',$s->plan) || !str_contains($d,'.')
            || !filter_var($d,FILTER_VALIDATE_DOMAIN,FILTER_FLAG_HOSTNAME) || strlen($d)>190) return;
        $m = $s->provision_meta['ses_outbound'] ?? null;
        $owner = (int)$s->customer_id;
        if ($m && ($m['domain']!==$d || $m['owner']!==$owner || $m['region']!==self::REGION)) return;
        $old = $m;
        $key = config('services.ses.key');
        $secret = config('services.ses.secret');
        $api = $key && $secret && config('services.ses.region')===self::REGION
            && is_file(storage_path('app/private/outbound-ses.enabled'));
        if (!$m && !$api) return;

        if ($api) {
            $path = '/v2/email/identities';
            $identity = $this->request('GET',"$path/$d");
            if (!$m) {
                // Never adopt an existing identity or reassign a domain.
                if ($identity !== null || Service::where('domain',$d)->where('customer_id','!=',$owner)->exists()) return;
                $identity = $this->request('POST',$path,['EmailIdentity'=>$d]);
                $dkim = $identity['DkimAttributes'];
                $zone = rtrim($dkim['SigningHostedZone'] ?? 'dkim.amazonses.com','.');
                if (!preg_match('/^([a-z0-9-]+\.)+amazonses\.com$/D',$zone) || count($dkim['Tokens'])!==3) throw new \RuntimeException();
                $rows = [];
                foreach ($dkim['Tokens'] as $token) {
                    if (!preg_match('/^[a-z0-9]{32}$/D',$token)) throw new \RuntimeException();
                    $rows[] = ['CNAME',"$token._domainkey.$d","$token.$zone"];
                }
                $m = ['owner'=>$owner,'domain'=>$d,'region'=>self::REGION,'records'=>$rows,'status'=>'PENDING','checked'=>gmdate('c'),'managed'=>true];
            } elseif (!$identity) {
                throw new \RuntimeException();
            } else {
                $m['status'] = $identity['VerificationStatus'] ?? 'PENDING';
                $m['checked'] = gmdate('c');
                $m['dkim'] = $identity['DkimAttributes']['Status'] ?? 'UNKNOWN';
                $m['mail_from'] = $identity['MailFromAttributes']['MailFromDomainStatus'] ?? 'UNKNOWN';
                if (($m['managed'] ?? false) && count($m['records'])===3
                    && empty($identity['MailFromAttributes']['MailFromDomain'])
                    && dns_get_record("bounce.$d",DNS_A|DNS_AAAA|DNS_CNAME|DNS_MX|DNS_TXT|DNS_NS)===[]) {
                    $this->request('PUT',"$path/$d/mail-from",['MailFromDomain'=>"bounce.$d",'BehaviorOnMxFailure'=>'USE_DEFAULT_VALUE']);
                    $m['records'][] = ['MX',"bounce.$d",'10 feedback-smtp.us-east-1.amazonses.com'];
                    $m['records'][] = ['TXT',"bounce.$d",'v=spf1 include:amazonses.com ~all'];
                    if (dns_get_record("_dmarc.$d",DNS_TXT|DNS_CNAME)===[]) $m['records'][] = ['TXT',"_dmarc.$d",'v=DMARC1; p=none;'];
                }
            }
        }
        $m['matches'] = array_map([$this,'matches'],$m['records']);
        $m['dns_checked'] = gmdate('Y-m-d H:i T');
        DB::transaction(function () use ($s,$m,$old) {
            $v = Service::lockForUpdate()->findOrFail($s->id);
            $meta = $v->provision_meta ?? [];
            if (($meta['ses_outbound'] ?? null)!==$old || $v->status!=='active' || $v->domain!==$s->domain
                || $v->customer_id!==$s->customer_id || $v->plan!==$s->plan || $v->provision_status!=='done') return;
            $meta['ses_outbound']=$m;
            $v->provision_meta=$meta;
            $v->saveQuietly();
        });
        $this->info("Service {$s->id}: ".count(array_filter($m['matches'])).'/'.count($m['records']).' DNS matches');
    }

    private function matches(array $row): bool
    {
        [$type,$host,$value]=$row;
        $mask = match ($type) {'CNAME'=>DNS_CNAME,'TXT'=>DNS_TXT,'MX'=>DNS_MX};
        foreach (dns_get_record($host,$mask) ?: [] as $rr) {
            if ($rr['type']!==$type) continue;
            $target = match ($type) {
                'TXT'=>$rr['txt'],
                'MX'=>$rr['pri'].' '.strtolower(rtrim($rr['target'],'.')),
                'CNAME'=>strtolower(rtrim($rr['target'],'.')),
            };
            if ($target===$value) return true;
        }
        return false;
    }

    private function request(string $verb,string $path,array $data=[]): ?array
    {
        $region=self::REGION;
        $host="email.$region.amazonaws.com";
        $time=gmdate('Ymd\THis\Z');
        $date=substr($time,0,8);
        $scope="$date/$region/ses/aws4_request";
        $body=$data ? json_encode($data,JSON_THROW_ON_ERROR) : '';
        $headers='host;x-amz-date';
        $canonical="$verb\n$path\n\nhost:$host\nx-amz-date:$time\n\n$headers\n".hash('sha256',$body);
        $sign="AWS4-HMAC-SHA256\n$time\n$scope\n".hash('sha256',$canonical);
        $key='AWS4'.config('services.ses.secret');
        foreach (explode('/',$scope) as $part) $key=hash_hmac('sha256',$part,$key,true);
        $sig=hash_hmac('sha256',$sign,$key);
        $auth='AWS4-HMAC-SHA256 Credential='.config('services.ses.key')."/$scope, SignedHeaders=$headers, Signature=$sig";
        $response=Http::withoutRedirecting()->timeout(10)->withHeaders(['X-Amz-Date'=>$time,'Authorization'=>$auth])
            ->withBody($body,'application/json')->send($verb,"https://$host$path");
        if ($verb==='GET' && $response->status()===404) return null;
        if (!$response->successful()) throw new \RuntimeException();
        return $response->json() ?? [];
    }
}
