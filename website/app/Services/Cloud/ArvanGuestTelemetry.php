<?php

namespace App\Services\Cloud;

use App\Models\CloudInstance;
use App\Models\CloudProviderOperation as Operation;
use App\Models\Service;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Symfony\Component\HttpFoundation\Response;

/** Outbound Linux counters only. These observations cannot bill, authorize power or change an account. */
final class ArvanGuestTelemetry
{
    private static function key(int $id): string
    {
        return hash('sha256', 'arvan-interface-v1:'.$id);
    }

    /** Per-create capability. Never send a shared application or provider credential into a guest. */
    public static function prepend(array $spec, string $next): string
    {
        $sid = (string) ($spec['labels']['snet-service'] ?? '');
        if (!ctype_digit($sid) || $spec['name'] !== 'sn-svc-'.$sid) {
            throw new \RuntimeException('observer_binding_invalid');
        }
        $vm = CloudInstance::where('service_id', $sid)->where('provider', 'arvan')->sole();
        $s = Service::findOrFail($vm->service_id);
        if ($s->isDead() || filled($vm->provider_ref) || !$s->customer_id) {
            throw new \RuntimeException('observer_binding_changed');
        }
        $key = self::key($vm->id);
        $op = Operation::firstOrCreate(['operation_key' => $key], [
            'provider' => 'arvan', 'action' => 'interface_sample', 'state' => 'awaiting',
            'payload' => ['sid' => $s->id, 'owner' => $s->customer_id, 'vm' => $vm->id,
                'region' => $spec['location_ref'], 'secret' => bin2hex(random_bytes(32))],
        ]);
        $p = $op->payload;
        if ($op->state !== 'awaiting' || $p['owner'] !== $s->customer_id || $p['sid'] !== $s->id
            || $p['vm'] !== $vm->id || $p['region'] !== $spec['location_ref']) {
            throw new \RuntimeException('observer_generation_changed');
        }
        $script = <<<'AGENT'
#!/bin/sh
# ServerNet interface telemetry. No incoming network listener or privileged guest login.
(
set -eu
umask 077
test -x /usr/bin/python3
test -d /run/systemd/system
d=/etc/servernet-interface-observer
unit=/etc/systemd/system/servernet-interface-observer.service
timer=/etc/systemd/system/servernet-interface-observer.timer
test ! -e "$unit" && test ! -L "$unit" || exit 1
test ! -e "$timer" && test ! -L "$timer" || exit 1
mkdir -m 700 "$d"
cat > "$d/report.py" <<'SN_COUNTERS'
import hashlib, hmac, http.client, json, re, time
from pathlib import Path
def main():
    routes = [line.split() for line in Path('/proc/net/route').read_text().splitlines()[1:]]
    names = {r[0] for r in routes if len(r) >= 8 and r[1] == '00000000' and r[7] == '00000000' and int(r[3], 16) & 1}
    if len(names) != 1:
        return 2
    dev = names.pop()
    if not re.fullmatch(r'[A-Za-z0-9_][A-Za-z0-9_.:-]{0,14}', dev) or dev == 'lo':
        return 2
    stats = Path('/sys/class/net') / dev / 'statistics'
    boot = next(int(l.split()[1]) for l in Path('/proc/stat').read_text().splitlines() if l.startswith('btime '))
    body = json.dumps(dict(device=dev, boot_at=boot, rx_bytes=int((stats/'rx_bytes').read_text()),
                           tx_bytes=int((stats/'tx_bytes').read_text()), sample_at=int(time.time())),
                      separators=(',', ':')).encode()
    sig = hmac.new(bytes.fromhex('@SECRET@'), body, hashlib.sha256).hexdigest()
    conn = http.client.HTTPSConnection('console.servernet.cloud', timeout=8)
    conn.request('POST', '/system/arvan-interface-sample', body, {
        'Content-Type':'application/json','X-SN-Observer':'@ID@','X-SN-Signature':sig})
    return 0 if conn.getresponse().status == 204 else 3
try:
    raise SystemExit(main())
except Exception:
    raise SystemExit(4)
SN_COUNTERS
cat > "$unit" <<'SN_SERVICE'
[Unit]
Description=ServerNet outgoing interface counters
After=network-online.target
[Service]
Type=oneshot
DynamicUser=yes
NoNewPrivileges=yes
ProtectSystem=strict
ProtectHome=yes
PrivateTmp=yes
PrivateDevices=yes
CapabilityBoundingSet=
RestrictAddressFamilies=AF_INET AF_INET6 AF_UNIX
StandardInput=file:/etc/servernet-interface-observer/report.py
ExecStart=/usr/bin/python3 -I -S -
TimeoutStartSec=20
SN_SERVICE
cat > "$timer" <<'SN_TIMER'
[Unit]
Description=ServerNet interface monitoring schedule
[Timer]
OnBootSec=45
OnUnitActiveSec=60
AccuracySec=3
[Install]
WantedBy=timers.target
SN_TIMER
chmod 644 "$unit" "$timer"
systemctl daemon-reload
systemctl enable --now servernet-interface-observer.timer
)
AGENT;
        $result = str_replace(['@SECRET@', '@ID@'], [$p['secret'], $key], $script)."\n".$next;
        if (strlen($result) > 32768) { throw new \RuntimeException('observer_script_too_large'); }
        return $result;
    }

    private static function signed(Operation $op, string $body, string $sig): bool
    {
        return $op->provider === 'arvan' && $op->action === 'interface_sample'
            && in_array($op->state, ['awaiting', 'baseline', 'observed'], true)
            && hash_equals(hash_hmac('sha256', $body, hex2bin($op->payload['secret'])), $sig);
    }

    public function receive(Request $request): Response
    {
        $key = (string) $request->header('X-SN-Observer');
        $sig = (string) $request->header('X-SN-Signature');
        $deny = new Response('', 403);
        if (!$request->isSecure() || $request->getHost() !== 'console.servernet.cloud'
            || !preg_match('/^[a-f0-9]{64}$/D', $key) || !preg_match('/^[a-f0-9]{64}$/D', $sig)
            || (int) $request->header('Content-Length') > 512) { return $deny; }
        $body = $request->getContent();
        if (strlen($body) > 512) { return $deny; }
        $op = Operation::where('operation_key', $key)->where('action', 'interface_sample')->first();
        if (!$op || !self::signed($op, $body, $sig)) { return $deny; }
        $data = json_decode($body, true, 3);
        if (!is_array($data) || count($data) !== 5 || !is_string($data['device'] ?? null)
            || !is_int($data['sample_at'] ?? null) || abs(time() - $data['sample_at']) > 75) { return $deny; }
        foreach (['boot_at','rx_bytes','tx_bytes'] as $field) {
            if (!is_int($data[$field] ?? null)) { return $deny; }
        }
        $ok = DB::transaction(function () use ($key, $body, $sig, $request, $data, $op) {
            $s = Service::lockForUpdate()->find($op->payload['sid']);
            $vm = CloudInstance::lockForUpdate()->find($op->payload['vm']);
            $row = Operation::lockForUpdate()->find($op->id);
            if (!$s || !$vm || !$row || !self::signed($row, $body, $sig)) { return false; }
            $p = $row->payload;
            $ref = (string) $vm->provider_ref;
            if ($vm->provider !== 'arvan' || $vm->service_id !== $s->id || $s->isDead()
                || $s->customer_id !== $p['owner']
                || !str_starts_with($ref, $p['region'].':') || ($row->resource_ref && $row->resource_ref !== $ref)
                || !filter_var($vm->ipv4, FILTER_VALIDATE_IP, FILTER_FLAG_IPV4) || $request->ip() !== $vm->ipv4
                || self::key($vm->id) !== $key) { return false; }
            if ($vm->status !== 'running'
                && ($row->resource_ref !== $ref || !app(CloudSuspensionAudit::class)->confirmsArvanResume($vm, $s))) {
                return false;
            }
            $now = time();
            $old = $p['sample'] ?? null;
            if ($old && ($data['sample_at'] <= $old['sample_at'] || $now - $old['collected_at'] < 20)) { return false; }
            $who = ['service_id' => $s->id, 'customer_id' => $s->customer_id, 'instance_id' => $vm->id,
                'provider_ref' => $ref, 'device' => $data['device'],
                'enrollment_id' => $old['identity']['enrollment_id'] ?? bin2hex(random_bytes(16))];
            $sample = $data + ['identity' => $who, 'collector_up' => true, 'netdev_up' => true, 'collected_at' => $now];
            unset($sample['device']);
            $reader = new ArvanTrafficObservation;
            if ($reader->evaluate($who, $sample, null, $now)['status'] !== 'baseline') { return false; }
            $result = $reader->evaluate($who, $sample, $old, $now);
            if ($result['status'] === 'unknown') {
                // A restart, interface change or gap starts a separate series. Never bridge the missing interval.
                $who['enrollment_id'] = bin2hex(random_bytes(16));
                $sample['identity'] = $who;
                $result = $reader->evaluate($who, $sample, null, $now);
            }
            $p['sample'] = $sample;
            $p['previous'] = $result['status'] === 'observed' ? $old : null;
            $row->update(['resource_ref' => $ref, 'state' => $result['status'], 'payload' => $p]);
            return true;
        }, 3);
        return $ok ? new Response('', 204) : $deny;
    }

    /** Only independent, fresh pairs may satisfy coverage. Do not write to the Prometheus registry. */
    public static function healthy(object $instance): bool
    {
        $row = Operation::where('operation_key', self::key((int) $instance->instance_id))
            ->where('provider', 'arvan')->where('action', 'interface_sample')->where('state', 'observed')->first();
        if (!$row || $row->resource_ref !== $instance->provider_ref) { return false; }
        $p = $row->payload;
        $who = $p['sample']['identity'];
        return $who['service_id'] === (int) $instance->service_id && $who['instance_id'] === (int) $instance->instance_id
            && $who['customer_id'] === (int) $instance->customer_id && $who['provider_ref'] === $instance->provider_ref
            && !empty($p['previous']) && time() - $p['previous']['sample_at'] <= ArvanTrafficObservation::MAX_AGE_SECONDS
            && (new ArvanTrafficObservation)->evaluate($who, $p['sample'], $p['previous'], time())['status'] === 'observed';
    }
}
