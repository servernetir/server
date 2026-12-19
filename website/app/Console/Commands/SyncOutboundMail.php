<?php

namespace App\Console\Commands;

use App\Models\Service;
use App\Models\Server;
use App\Services\OutboundIdentity;
use App\Services\Provisioning\WhmClient;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;
use Symfony\Component\Process\Process;
use RuntimeException;
use Throwable;

final class SyncOutboundMail extends Command
{
    protected $signature = 'mail:outbound-sync {--service=} {--check : Read-only readiness check}';
    protected $description = 'Reconcile email hosting identities, public DNS and expiring SMTP routes';

    public function handle(): int
    {
        $path = storage_path('app/private/outbound/identity.json');
        $configured = is_file($path) && !is_link($path) && (fileperms($path) & 0077) === 0;
        $check = $this->option('check');
        $only = $this->option('service');
        if ($only !== null && !ctype_digit($only)) {
            return self::INVALID;
        }
        $lock = fopen(storage_path('framework/outbound-mail.lock'), 'c');
        if (!$lock || !flock($lock, LOCK_EX | LOCK_NB)) {
            return self::FAILURE;
        }
        try {
            $credentials = $configured ? json_decode(file_get_contents($path), true) : [];
            $api = !empty($credentials['AccessKeyId']) && !empty($credentials['SecretAccessKey'])
                ? new OutboundIdentity($credentials) : null;
            $failed = 0;
            $query = fn()=>Service::where('status','active')->where('provision_status','done')
                ->where('plan','like','sn_email_%')->orderBy('id');
            $services = $query()->get();
            $servers = $services->pluck('server_id')->unique();
            $ready = [];
            foreach ($servers as $server) {
                $ready[$server] = $this->routerReady((int)$server);
            }
            if ($check) {
                $this->line(json_encode(['configured'=>(bool)$api,'routers'=>$ready,'active'=>$services->count()]));
            }
            foreach ($services as $s) {
                if ($only !== null && (int)$only !== (int)$s->id) {
                    continue;
                }
                $domain = strtolower((string)$s->domain);
                $old = $s->provision_meta['ses_outbound'] ?? null;
                if (!$this->eligible($s, $domain, $old)) {
                    continue;
                }
                // A manual identity has an independent route; never convert it implicitly.
                $manual = $old && empty($old['managed']);
                if ((!$api || empty($ready[$s->server_id])) && !$check && !$manual) {
                    continue;
                }
                try {
                    $r = (new WhmClient($s->server))->accountSummary($s->username);
                    if (empty($r['ok'])) {
                        throw new RuntimeException('Control panel unavailable');
                    }
                    $account = $r['data']['acct'][0] ?? [];
                    $same = ($account['user'] ?? '') === $s->username
                        && strtolower($account['domain'] ?? '') === $domain
                        && ($account['plan'] ?? '') === $s->plan
                        && (string)($account['suspended'] ?? '1') === '0';
                    if ($check) {
                        $this->line(json_encode(['node'=>$s->server_id,'matched'=>$same,'manual'=>(bool)$manual]));
                        $failed += (int)!$same;
                        continue;
                    }
                    if ($manual) {
                        $hits = (new OutboundIdentity([]))->checkRecords($old['records']);
                        $this->persist($s, $old, array_replace($old, ['matches'=>$hits,'dns_checked'=>gmdate('Y-m-d H:i T')]));
                        continue;
                    }
                    $binding = self::binding($s);
                    $unique = !Service::where('domain',$domain)->where('id','!=',$s->id)
                        ->whereIn('status',['active','suspended'])->where('plan','like','sn_email_%')->exists();
                    $result = $same && $unique && ($old['binding'] ?? $binding) === $binding
                        ? $api->inspect($domain, $binding, $old ?? []) : ['phase'=>'review'];
                    $new = $result + ['owner'=>(int)$s->customer_id,'region'=>OutboundIdentity::REGION,
                        'domain'=>$domain,'managed'=>true,'binding'=>$binding,'checked'=>gmdate('c')];
                    $this->persist($s, $old, $new);
                    if ($new['phase'] === 'review') {
                        $this->warn('Manual ownership or DNS review required for service '.$s->id);
                        $failed++;
                    }
                } catch (Throwable $e) {
                    $this->error('Outbound check failed for service '.$s->id.' ('.$e::class.')');
                    $failed++;
                }
            }
            if (!$check && $api) {
                // Even a single-service refresh rebuilds the whole snapshot from current active rows.
                $maps = [1=>[],2=>[]];
                $current = $query()->get();
                $counts = $current->countBy(fn($s)=>strtolower((string)$s->domain));
                foreach ($current as $s) {
                    $m = $s->provision_meta['ses_outbound'] ?? [];
                    $domain = strtolower((string)$s->domain);
                    if (!$this->eligible($s, $domain, $m) || $counts[$domain] !== 1
                        || empty($m['managed']) || ($m['phase'] ?? '') !== 'verified'
                        || ($m['binding'] ?? '') !== self::binding($s)
                        || ($m['until'] ?? 0) <= time() || $m['until'] > time()+1800) {
                        continue;
                    }
                    $maps[$s->server_id][self::routeKey($s)] = (int)$m['until'];
                }
                foreach ($maps as $node=>$map) {
                    ksort($map);
                    $lines = "# Automatically generated. Expiring mailbox routes.\n";
                    foreach ($map as $hash=>$expires) {
                        $lines .= "$hash: $expires\n";
                    }
                    if ($node === 2) {
                        if (!empty($ready[2]) && !$this->mirror($lines)) {
                            $ready[2] = false;
                            $this->error('Remote route verification failed');
                            $failed++;
                        }
                        continue;
                    }
                    if (is_link(storage_path("app/outbound-$node.map"))) {
                        throw new RuntimeException('Unexpected map link');
                    }
                    File::replace(storage_path("app/outbound-$node.map"), $lines, 0644);
                    if (file_get_contents(storage_path("app/outbound-$node.map")) !== $lines) {
                        throw new RuntimeException('Route snapshot mismatch');
                    }
                }
                foreach ($current as $s) {
                    $m = $s->provision_meta['ses_outbound'] ?? [];
                    if (empty($m['managed']) || ($m['phase'] ?? '') !== 'verified') {
                        continue;
                    }
                    $active = !empty($ready[$s->server_id]) && isset($maps[$s->server_id][self::routeKey($s)]);
                    if ($active !== ($m['routed'] ?? false)) {
                        $this->persist($s, $m, array_replace($m, ['routed'=>$active]));
                    }
                }
            }
            return $failed ? self::FAILURE : self::SUCCESS;
        } finally {
            fclose($lock);
        }
    }

    private function routerReady(int $server): bool
    {
        if ($server === 2) {
            // Enabled locally only after the remote router and transport have passed acceptance.
            return is_file(storage_path('app/private/outbound/remote.enabled'));
        }
        if ($server !== 1) {
            return false;
        }
        $probe = new Process(['/usr/sbin/exim','-bP','router','sn_verified_mail']);
        $probe->setTimeout(5)->run();
        return $probe->isSuccessful() && str_contains($probe->getOutput(), 'transport = ses_smtp')
            && str_contains($probe->getOutput(), storage_path('app/outbound-1.map'));
    }

    private function mirror(string $lines): bool
    {
        $node = Server::find(2);
        if (!$node || !$node->verify_tls || $node->hostname !== 'core.servernet.ir') {
            return false;
        }
        $panel = new WhmClient($node);
        $r = $panel->accountSummary('servernetir');
        $account = $r['data']['acct'][0] ?? [];
        if (empty($r['ok']) || ($account['domain'] ?? '') !== 'servernet.ir'
            || ($account['user'] ?? '') !== 'servernetir' || ($account['owner'] ?? '') !== 'root'
            || (string)($account['suspended'] ?? '1') !== '0') {
            return false;
        }
        // Only a purpose-built, precreated map outside the document root is writable.
        $file = ['dir'=>'/home/servernetir', 'file'=>'.sn-outbound-2.map'];
        $read = fn()=>$panel->uapiAs('servernetir', 'Fileman', 'get_file_content', $file);
        $before = $read();
        $content = $before['data']['content'] ?? '';
        if (!$before['ok'] || !str_starts_with($content, "# Automatically generated. Expiring mailbox routes.\n")) {
            return false;
        }
        if ($content === $lines) {
            return true;
        }
        $saved = $panel->uapiAs('servernetir', 'Fileman', 'save_file_content',
            $file + ['content'=>$lines,'from_charset'=>'utf-8','to_charset'=>'utf-8']);
        $after = $read();
        return $saved['ok'] && $after['ok'] && ($after['data']['content'] ?? '') === $lines;
    }

    private static function routeKey(Service $s): string
    {
        return strtoupper(hash('sha256', strtolower($s->domain.'|'.$s->username)));
    }

    private static function binding(Service $s): string
    {
        return hash('sha256', implode('|', [$s->id,$s->server_id,$s->customer_id,$s->username,strtolower($s->domain)]));
    }

    private function eligible(Service $s, string $domain, ?array $old): bool
    {
        return preg_match('/^sn_email_\d+$/D', $s->plan) && (int)$s->customer_id > 0
            && in_array((int)$s->server_id,[1,2],true) && preg_match('/^[a-z][a-z0-9]{0,15}$/D',(string)$s->username)
            && preg_match('/\.[a-z][a-z0-9-]+$/D',$domain) && strlen($domain) <= 190
            && filter_var($domain,FILTER_VALIDATE_DOMAIN,FILTER_FLAG_HOSTNAME)
            && (!$old || (($old['domain'] ?? '') === $domain && ($old['owner'] ?? null) === (int)$s->customer_id
                && ($old['region'] ?? '') === OutboundIdentity::REGION));
    }

    private function persist(Service $s, ?array $old, array $new): void
    {
        DB::transaction(function () use ($s,$old,$new) {
            $v = Service::lockForUpdate()->findOrFail($s->id);
            $meta = $v->provision_meta ?? [];
            if (($meta['ses_outbound'] ?? null) !== $old || $v->status !== 'active'
                || $v->provision_status !== 'done' || $v->plan !== $s->plan || self::binding($v) !== self::binding($s)) {
                return;
            }
            $meta['ses_outbound'] = $new;
            $v->provision_meta = $meta;
            $v->saveQuietly();
        });
    }
}
