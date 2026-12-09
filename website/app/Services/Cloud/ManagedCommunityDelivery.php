<?php

namespace App\Services\Cloud;

use App\Models\CloudInstance;
use App\Models\Service;
use App\Services\Dns\CloudflareDns;
use App\Support\ErrorTracker;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Str;
use phpseclib4\Net\SFTP;

/** Drives the pinned application in a paid Iran clone. Each retry reuses its assigned owner and domain. */
class ManagedCommunityDelivery
{
    public static function mediaFor(string $privateIp): ?array
    {
        $base = (int) config('community.media_port_base');
        $public = (string) config('community.media_public_ip');
        if (! filter_var($privateIp, FILTER_VALIDATE_IP, FILTER_FLAG_IPV4)
            || ! filter_var($public, FILTER_VALIDATE_IP, FILTER_FLAG_IPV4 | FILTER_FLAG_GLOBAL_RANGE)
            || $base < 1024 || $base > 65280) {
            return null;
        }
        $octets = explode('.', $privateIp);
        $host = (int) array_pop($octets);
        if ($host === 0 || $host === 255 || implode('.', $octets).'.0/24' !== config('community.private_subnet')) {
            return null;
        }
        return ['media_public_ip' => $public, 'media_port' => $base + $host];
    }

    public function advance(Service $service, CloudInstance $instance): bool
    {
        if (! ManagedCommunityCatalog::handles($service) || ! $instance->hasPrivateIp()
            || $instance->image_key !== 'community' || (int) $instance->service_id !== (int) $service->id) { return false; }
        $lock = Cache::lock('community-install-'.$service->id, 360);
        if (! $lock->get()) { return false; }
        try {
            $instance->refresh();
            $current = $service->fresh();
            if (! $current || $current->status !== 'awaiting_provision' || $current->provision_status !== 'running') { return false; }
            $state = (array) data_get($instance->meta, 'community', []);
            if (($state['state'] ?? '') === 'retired') { return false; }
            if (($state['state'] ?? '') === 'ready') { return true; }
            $media = self::mediaFor((string) $instance->ipv4);
            $proxy = app(NpmClient::class);
            $dns = app(CloudflareDns::class);
            if (! $media || ! app(ProxmoxClient::class)->prepareCommunity($instance, $media)
                || ! $proxy->isConfigured() || ! $dns->isConfigured()) { return false; }
            if (! $state) {
                $domain = $proxy->baseDomain();
                if (! $domain || ! filter_var($domain, FILTER_VALIDATE_DOMAIN, FILTER_FLAG_HOSTNAME)) { return false; }
                $state = ['hostname' => 'chat-'.$service->id.'-'.strtolower(Str::random(10)).'.'.$domain,
                    'state' => 'installing', 'nonce' => Str::random(48),
                    'password_enc' => Crypt::encryptString(Str::random(40).'9!a')];
                $this->save($instance, $state);
            }
            // The existing host agent publishes SSH forwards only after a public port is assigned.
            if (! $instance->publicPort()) {
                $portLock = Cache::lock('community-bootstrap-port', 30);
                if (! $portLock->get()) { return false; }
                try {
                    if (! app(PublicPortAllocator::class)->allocate($instance)) { return false; }
                } finally { $portLock->release(); }
            }
            if (! $this->guestReady($instance, $state, $media)) { return false; }

            $host = $state['hostname'];
            if (! ($dns->pointSubdomain($host, CloudInstance::publicHost())['ok'] ?? false)) { return false; }
            $result = $proxy->ensureProxyHost($host, $instance->ipv4, 80);
            if (empty($result['ok']) || empty($result['id'])
                || ! ($proxy->ensureApplicationCertificate((int) $result['id'], $host, $instance->ipv4)['ok'] ?? false)) { return false; }
            $http = Http::withoutRedirecting()->timeout(6);
            $marker = $http->get('https://'.$host.'/.well-known/servernet-community');
            $health = $http->get('https://'.$host.'/_health');
            $discovery = $http->get('https://'.$host.'/.well-known/fluxer');
            if ($marker->status() !== 200 || (int) $marker->json('service_id') !== (int) $service->id
                || ! hash_equals($state['nonce'], (string) $marker->json('nonce'))
                || $discovery->status() !== 200 || $discovery->json('app_public.setup.configured') !== true
                || $health->status() !== 200 || trim($health->body()) !== 'OK') { return false; }
            $socket = @stream_socket_client('tcp://'.$media['media_public_ip'].':'.$media['media_port'], $errno, $errstr, 3);
            if (! $socket) { return false; }
            fclose($socket);
            $state['state'] = 'ready';
            $state['ready_at'] = now()->toIso8601String();
            $this->save($instance, $state);
            return true;
        } catch (\Throwable $e) {
            // Libraries can include raw transport responses or credential material in exception messages.
            ErrorTracker::noteOnce('provision', 'Community guest delivery retry', 1200, ['service' => $service->id]);
            return false;
        } finally { $lock->release(); }
    }

    private function guestReady(CloudInstance $instance, array &$state, array $media): bool
    {
        $endpoint = $instance->endpoint();
        if (! $endpoint || ! $instance->hasPassword()) { return false; }
        $ssh = new SFTP($endpoint['host'], $endpoint['port'], 8);
        $ssh->setTimeout(12);
        $key = $ssh->getServerPublicHostKey();
        if (! is_string($key) || $key === '') { return false; }
        $fingerprint = hash('sha256', $key);
        if (isset($state['host_key']) && ! hash_equals($state['host_key'], $fingerprint)) { return false; }
        if (! isset($state['host_key'])) {
            $state['host_key'] = $fingerprint;
            $this->save($instance, $state);
        }
        if (! $ssh->login('root', $instance->password())) { return false; }
        $marker = $ssh->exec('cat /usr/share/servernet-community/ready.json 2>/dev/null');
        $receipt = json_decode((string) $marker, true);
        if (is_array($receipt) && (int) ($receipt['service_id'] ?? 0) === (int) $instance->service_id
            && hash_equals($state['nonce'], (string) ($receipt['nonce'] ?? ''))) { return true; }

        $ssh->exec('command -v /usr/local/sbin/servernet-community-init >/dev/null && '
            .'! systemctl is-active --quiet servernet-community-init.service && '
            .'install -d -m 0700 /run/servernet-community');
        if ($ssh->getExitStatus() !== 0) { return false; }
        $file = '/run/servernet-community/'.Str::random(24).'.json';
        $input = ['service_id' => $instance->service_id, 'hostname' => $state['hostname'], 'nonce' => $state['nonce'],
            'admin_password' => Crypt::decryptString($state['password_enc']), 'private_ip' => $instance->ipv4] + $media;
        if (! $ssh->put($file, json_encode($input, JSON_THROW_ON_ERROR))) { return false; }
        $ssh->exec('systemd-run --quiet --collect --unit=servernet-community-init --property=UMask=0077 '
            .'--property=RuntimeMaxSec=900 --property=StandardOutput=null --property=StandardError=null '
            .'/bin/sh -c '.escapeshellarg('exec 3<'.$file.' && rm -f '.$file.' && exec /usr/local/sbin/servernet-community-init <&3'));
        if ($ssh->getExitStatus() !== 0) { $ssh->delete($file); }
        return false;
    }

    private function save(CloudInstance $instance, array $state): void
    {
        DB::transaction(function () use ($instance, $state) {
            $fresh = CloudInstance::whereKey($instance->id)->lockForUpdate()->firstOrFail();
            $meta = (array) $fresh->meta;
            $meta['community'] = $state;
            if ($state['state'] === 'ready') { $meta['public_domain'] = $state['hostname']; }
            if ($state['state'] === 'retired') { unset($meta['public_domain']); }
            $fresh->update(['meta' => $meta]);
        });
    }

    public function retire(CloudInstance $instance): bool
    {
        $lock = Cache::lock('community-install-'.$instance->service_id, 360);
        if (! $lock->get()) { return false; }
        try {
            $state = (array) data_get($instance->refresh()->meta, 'community', []);
            $host = $state['hostname'] ?? null;
            $this->save($instance, array_filter(['state' => 'retired', 'hostname' => $host]));
            if (! $host) { return true; }
            return (app(NpmClient::class)->removeProxyHost($host)['ok'] ?? false)
                && (app(CloudflareDns::class)->removeSubdomain($host)['ok'] ?? false);
        } finally { $lock->release(); }
    }
}
