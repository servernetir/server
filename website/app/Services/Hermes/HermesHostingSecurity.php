<?php

namespace App\Services\Hermes;

use App\Models\Service;
use App\Models\Ticket;
use App\Services\Provisioning\WhmClient;

final class HermesHostingSecurity
{
    public static function inspect(array $evidence): array
    {
        $d = $evidence['dossier'] ?? [];
        $id = (int) ($evidence['diagnostics']['service_id'] ?? 0);
        $ticket = Ticket::find((int) ($d['ticket_id'] ?? 0));
        if (!$ticket || !$id || (int) ($d['service']['id'] ?? 0) !== $id
            || (int) $ticket->customer_id !== (int) ($d['customer_id'] ?? 0)) {
            return ['status' => 'unverified_scope'];
        }
        $s = Service::where('customer_id', $ticket->customer_id)->where('status', 'active')->find($id);
        if (!$s || !$s->domain || !$s->username || $s->server?->type !== 'whm') {
            return ['status' => 'unsupported'];
        }
        $w = new WhmClient($s->server);
        $user = $s->username;
        $r = $w->accountSummary($user);
        $a = $r['data']['acct'][0] ?? [];
        if (!$r['ok'] || ($a['user'] ?? '') !== $user || ($a['domain'] ?? '') !== $s->domain) {
            return ['status' => 'account_mismatch'];
        }
        $api = static function ($m, $op, $args = []) use ($w, $user) {
            $r = $w->uapiAs($user, $m, $op, $args);
            return $r['ok'] && is_array($r['data']) ? $r['data'] : null;
        };
        $out = ['scope'=>'partial read-only sample, no verdict on intrusion or backup integrity',
            'at'=>time(), 'directories'=>0, 'entries'=>0, 'recent_7d'=>0, 'archives'=>0,
            'version_probes'=>0, 'uploads_scripts'=>0, 'sampled'=>0, 'signature_hits'=>0];
        $dates = $api('Backup', 'list_backups');
        $out['backup_dates'] = $dates === null ? null : array_slice(array_values(array_filter($dates,
            fn($v)=>is_string($v) && preg_match('/^\d{4}-\d\d-\d\d$/D',$v))),0,10);
        $logs = $api('Stats','get_site_errors',['domain'=>$s->domain,'lines'=>300]);
        if ($logs !== null) {
            $out['error_rows'] = count($logs);
            $out['denied_rows'] = $out['fatal_rows'] = 0;
            foreach ($logs as $row) {
                $line = $row['entry'] ?? '';
                $out['denied_rows'] += (int) str_contains($line,'client denied');
                $out['fatal_rows'] += (int) str_contains($line,'Fatal error');
            }
        }
        $root = 'public_html';
        $sample = [];
        foreach (['','/wp-content','/wp-content/uploads','/wp-content/themes','/wp-content/mu-plugins','/wp-content/plugins'] as $suffix) {
            $dir = $root.$suffix;
            $files = $api('Fileman','list_files',['dir'=>$dir,'show_hidden'=>1]);
            if ($files === null) continue;
            $out['directories']++;
            foreach ($files as $item) {
                $name = $item['file'] ?? '';
                $out['entries']++;
                $out['recent_7d'] += (int) (($item['mtime'] ?? 0) >= time()-604800);
                if ((((int) ($item['mode'] ?? 0)) & 0170000) !== 0100000) continue;
                $out['archives'] += preg_match('/\.(zip|tar|tgz|gz|sql|bak)$/iD',$name);
                $out['version_probes'] += preg_match('/^(phpinfo|ioncube-info|info)\.php$/iD',$name);
                $out['uploads_scripts'] += (int) ($suffix === '/wp-content/uploads' && preg_match('/\.(php\d*|phtml|phar)$/iD',$name));
                if (($item['size'] ?? PHP_INT_MAX) <= 98304 && in_array($name,['index.php','.htaccess','wp-blog-header.php','wp-load.php','functions.php'],true)) {
                    $sample[] = [$dir,$name];
                }
            }
        }
        foreach (array_slice($sample,0,8) as [$dir,$name]) {
            $body = $api('Fileman','get_file_content',['dir'=>$dir,'file'=>$name])['content'] ?? null;
            if (!is_string($body)) continue;
            $out['sampled']++;
            $out['signature_hits'] += (int) preg_match('~(?:eval|assert)\s*\(\s*(?:base64_decode|gzinflate|str_rot13)|(?:system|passthru|shell_exec)\s*\(\s*\$_(?:POST|GET|REQUEST)~i',$body);
        }
        return $out;
    }
}
