<?php

namespace App\Services\Studio;

use App\Models\Service;
use App\Services\Provisioning\WhmClient;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;

/** Private, signed Studio traffic only. No account session, access token or provider response leaves this adapter. */
final class StudioHosting
{
    private const LIMIT = 262144;

    public static function eligible(Service $s): bool
    {
        return $s->status === 'active' && $s->hasLiveUsage() && $s->server->verify_tls
            && filled($s->domain) && preg_match('/\A[a-z][a-z0-9]{0,15}\z/', (string) $s->username);
    }

    private function call(WhmClient $client, string $user, string $fn, array $params): array
    {
        $r = $client->uapiAs($user, 'Fileman', $fn, $params);
        abort_unless($r['ok'] ?? false, 502);
        return $r['data'];
    }

    private function read(WhmClient $client, string $user, string $file): string
    {
        $dir = 'public_html';
        $root = $this->call($client, $user, 'get_file_information', ['path' => $dir]);
        $base = $root['fullpath'] ?? '';
        abort_unless(($root['type'] ?? '') === 'dir'
            && preg_match('~\A/home[0-9]*/'.preg_quote($user, '~').'/public_html\z~', $base), 422);
        foreach (explode('/', $file) as $component) {
            $dir .= '/'.$component;
            $base .= '/'.$component;
            $info = $this->call($client, $user, 'get_file_information', ['path' => $dir]);
            abort_unless(($info['fullpath'] ?? '') === $base
                && ($info['type'] ?? '') === ($dir === 'public_html/'.$file ? 'file' : 'dir')
                && ($info['uid'] ?? -1) === ($root['uid'] ?? -2), 422);
        }
        abort_unless(is_numeric($info['size'] ?? null) && $info['size'] > 0 && $info['size'] <= self::LIMIT, 422);
        $r = $this->call($client, $user, 'get_file_content', [
            'dir' => dirname($dir), 'file' => basename($dir), 'update_html_document_encoding' => 0,
        ]);
        $text = $r['content'] ?? null;
        abort_unless(($r['path'] ?? '') === $base && is_string($text)
            && strlen($text) === (int) $info['size'] && $this->allowed($text), 422);
        return $text;
    }

    private function allowed(string $text): bool
    {
        return strlen($text) <= self::LIMIT && mb_check_encoding($text, 'UTF-8')
            && ! preg_match('/<\?|<!--#|<%|\x00|-----BEGIN |<script\b[^>]*\brunat\s*=\s*["\x27]?server/i', $text);
    }

    public function document(Service $s, string $op, array $data): array
    {
        $file = $data['file'] ?? '';
        abort_unless(is_string($file) && strlen($file) <= 240
            && preg_match('~\A(?:[A-Za-z0-9_-]{1,64}/){0,6}[A-Za-z0-9_-]{1,100}\.(?:html?|css)\z~', $file), 422);
        $client = new WhmClient($s->server);
        abort_unless($client->accountState($s->username, $s->domain) === true, 409);
        $original = $this->read($client, $s->username, $file);
        if ($op === 'read') {
            $this->current($s);
            return ['file' => base64_encode($original)];
        }
        $bytes = $data['content'] ?? '';
        $content = is_string($bytes) ? base64_decode($bytes, true) : false;
        abort_unless($op === 'write' && is_string($content) && $content !== '' && $this->allowed($content), 422);
        abort_unless(($data['before'] ?? '') === hash('sha256', $original), 409);
        $lock = Cache::lock('studio-file:'.$s->id, 300);
        abort_unless($lock->get(), 409);
        try {
            abort_unless($this->read($client, $s->username, $file) === $original, 409);
            DB::transaction(function () use ($s, $client, $file, $content) {
                $this->current($s, true);
                $this->call($client, $s->username, 'save_file_content', [
                    'dir' => dirname('public_html/'.$file), 'file' => basename($file), 'content' => $content,
                    'from_charset' => 'utf-8', 'to_charset' => 'utf-8', 'fallback' => 0,
                ]);
            }, 1);
            abort_unless($this->read($client, $s->username, $file) === $content, 502);
            return ['saved' => true];
        } finally {
            $lock->release();
        }
    }

    private function current(Service $s, bool $lock = false): void
    {
        $current = Service::where('customer_id', $s->customer_id)->whereKey($s->id)
            ->when($lock, fn ($q) => $q->lockForUpdate())->first();
        abort_unless($current && ! $current->isInternalInfrastructure() && self::eligible($current)
            && $current->server_id === $s->server_id && $current->username === $s->username
            && $current->domain === $s->domain && $current->server->hostname === $s->server->hostname, 409);
    }
}
