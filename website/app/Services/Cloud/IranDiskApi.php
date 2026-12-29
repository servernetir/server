<?php

namespace App\Services\Cloud;

use App\Models\CloudInstance;
use App\Models\IranDiskOrder;
use App\Models\Setting;
use Illuminate\Support\Facades\Http;
use RuntimeException;

/** ECC v1. All writes are called only by a committed, single-use order claim. */
class IranDiskApi
{
    private const BASE = 'https://napi.arvancloud.ir/ecc/v1/regions/';
    private const ID = '/\A[a-zA-Z0-9][a-zA-Z0-9_-]{0,79}\z/';

    public static function split(string $ref): array
    {
        $parts = explode(':', $ref);
        if (count($parts) !== 2 || strlen($ref) > 128 || ! preg_match('/\Air-[a-z0-9]+-[a-z0-9]+\z/', $parts[0])
            || ! preg_match('/\A[a-f0-9]{8}(?:-[a-f0-9]{4}){3}-[a-f0-9]{12}\z/i', $parts[1])) {
            throw new RuntimeException('Storage target invalid.');
        }
        return $parts;
    }

    private function call(string $method, string $ref, string $path, array $body = []): mixed
    {
        [$region] = self::split($ref);
        $key = Setting::getSecret('arvan_api_token');
        if (blank($key)) {
            throw new RuntimeException('Storage unavailable.');
        }
        $http = Http::withHeaders(['Authorization' => $key])->acceptJson()
            ->withoutRedirecting()->connectTimeout(3)->timeout(9);
        $response = $http->send($method, self::BASE.$region.'/'.$path, $body ? ['json' => $body] : []);
        if (! $response->successful()) {
            throw new RuntimeException('Storage request unconfirmed.');
        }
        if ($method === 'GET' && in_array($path, ['volumes', 'snapshots'], true)) {
            // {} must not be interpreted as [] when ruling out extra attachments.
            $raw = $response->object();
            $list = is_object($raw) ? ($raw->data ?? null) : $raw;
            if (! is_array($list) || ! empty($raw->links->next) || ($raw->meta->last_page ?? 1) > 1
                || ($raw->meta->total ?? count($list)) !== count($list)) {
                throw new RuntimeException('Storage inventory incomplete.');
            }
            foreach ($list as $row) {
                if (! is_object($row) || ! is_string($row->id ?? null) || ! preg_match(self::ID, $row->id)) {
                    throw new RuntimeException('Invalid storage record.');
                }
                if ($path !== 'volumes') { continue; }
                if (! is_array($row->attachments ?? null)) {
                    throw new RuntimeException('Invalid volume attachments.');
                }
                foreach ($row->attachments as $link) {
                    if (! is_object($link) || ! is_string($link->server_id ?? null)
                        || ! preg_match(self::ID, $link->server_id) || ($link->volume_id ?? null) !== $row->id) {
                        throw new RuntimeException('Invalid volume attachment.');
                    }
                }
            }
        }
        $json = $response->json();
        return is_array($json) && array_key_exists('data', $json) ? $json['data'] : $json;
    }

    private function rows(string $ref, string $path): array
    {
        $rows = $this->call('GET', $ref, $path);
        if (! is_array($rows) || ! array_is_list($rows) || count(array_filter($rows, 'is_array')) !== count($rows)) {
            throw new RuntimeException('Invalid storage inventory.');
        }
        return $rows;
    }

    public function verifyServer(CloudInstance $vm): array
    {
        [, $id] = self::split($vm->provider_ref);
        $row = $this->call('GET', $vm->provider_ref, 'servers/'.$id);
        if (($row['id'] ?? null) !== $id || filled($row['task_state'] ?? null) || filled($row['error'] ?? null)
            || ! in_array(strtolower((string) ($row['status'] ?? '')),
            ['running', 'active', 'stopped', 'shutoff'], true)) {
            throw new RuntimeException('Storage target unavailable.');
        }
        return $row;
    }

    public function capacity(CloudInstance $vm, string $kind, int $size): void
    {
        $server = $this->verifyServer($vm);
        // An incomplete inventory cannot provide proof of delivery after a paid request.
        $volumes = $this->rows($vm->provider_ref, 'volumes');
        if ($kind === 'snapshot') {
            $this->rows($vm->provider_ref, 'snapshots');
        }
        $limits = $this->call('GET', $vm->provider_ref, 'volumes/limits');
        $checks = $kind === 'snapshot'
            ? [['max_total_snapshots', 'total_snapshots_used', 1]]
            : [['max_total_volumes', 'total_volumes_used', 1],
                ['max_total_volume_gigabytes', 'total_gigabytes_used', $size]];
        foreach ($checks as [$max, $used, $need]) {
            if (! is_int($limits[$max] ?? null) || ! is_int($limits[$used] ?? null)
                || $limits[$used] < 0 || $limits[$max] - $limits[$used] < $need) {
                throw new RuntimeException('Storage quota unavailable.');
            }
        }
        if ($kind === 'snapshot') {
            [, $id] = self::split($vm->provider_ref);
            $disks = array_filter($volumes,
                fn ($v) => in_array($id, array_column((array) ($v['attachments'] ?? []), 'server_id'), true));
            $boot = count($disks) === 1 ? reset($disks) : [];
            // Some regions list only additional volumes. Require live confirmation of the
            // volume-backed root size and reject any separately attached data volume.
            if (($server['volume_backed'] ?? null) !== true || data_get($server, 'flavor.disk') !== $size
                || ($disks && (($boot['size'] ?? null) !== $size
                    || ! in_array($boot['bootable'] ?? null, [true, 'true', '1', 1], true)
                    || ! self::attached($boot, $id)))) {
                throw new RuntimeException('Boot volume not confirmed.');
            }
        }
    }

    /** A timeout is indeterminate. Never reissue this call to recover an order. */
    public function create(IranDiskOrder $order): ?string
    {
        [, $id] = self::split($order->server_ref);
        $body = ['name' => $order->resourceName(), 'description' => $order->resourceName()];
        if ($order->kind === 'snapshot') {
            $this->call('POST', $order->server_ref, 'snapshots/servers/'.$id.'/', $body);
            return null;
        }
        $volume = $this->call('POST', $order->server_ref, 'volumes',
            $body + ['size' => $order->size_gb, 'type' => 'ssd-g1']);
        return is_array($volume) && self::matches($volume, $order) ? $volume['id'] : null;
    }

    public function attach(IranDiskOrder $order): void
    {
        [, $id] = self::split($order->server_ref);
        if ($order->state !== 'attaching' || $order->kind !== 'ssd'
            || ! preg_match(self::ID, (string) $order->resource_id)) {
            throw new RuntimeException('Attachment has no verified volume.');
        }
        $this->call('PATCH', $order->server_ref, 'volumes/attach', [
            'server_id' => $id, 'volume_id' => $order->resource_id,
        ]);
    }

    private static function matches(array $row, IranDiskOrder $order): bool
    {
        return is_string($row['id'] ?? null) && preg_match(self::ID, $row['id'])
            && ($row['name'] ?? null) === $order->resourceName()
            && ($row['size'] ?? null) === $order->size_gb
            && (! $order->resource_id || $order->resource_id === $row['id']);
    }

    private static function attached(array $row, string $id): bool
    {
        $links = $row['attachments'] ?? null;
        return is_array($links) && count($links) === 1
            && ($links[0]['server_id'] ?? null) === $id && filled($row['id'] ?? null)
            && ($links[0]['volume_id'] ?? null) === $row['id'];
    }

    /** Reconcile asynchronous writes with a uniquely correlated, scoped inventory receipt. */
    public function receipt(IranDiskOrder $order): ?array
    {
        $snapshot = $order->kind === 'snapshot';
        $rows = $this->rows($order->server_ref, $snapshot ? 'snapshots' : 'volumes');
        $named = array_filter($rows, fn ($v) => ($v['name'] ?? null) === $order->resourceName()
            || ($order->resource_id && $v['id'] === $order->resource_id));
        if (count($named) !== 1 || ! self::matches($row = reset($named), $order)) {
            return null;
        }
        [, $id] = self::split($order->server_ref);
        $status = strtolower((string) ($row['status'] ?? ''));
        if ($snapshot) {
            $ready = $status === 'available' && ($row['server_id'] ?? null) === $id
                && ($row['type'] ?? null) === 'SERVER';
        } else {
            if (($row['volume_type_name'] ?? null) !== 'ssd-g1' || $order->resource_id !== $row['id']
                || ! in_array($row['bootable'] ?? null, [false, 'false', '0', 0], true)) {
                return null;
            }
            if ($status === 'available' && ($row['attachments'] ?? null) === []
                && $order->state === 'creating' && $order->resource_id === $row['id']) {
                return ['id' => $row['id'], 'action' => 'attach'];
            }
            $ready = $status === 'in-use' && in_array($order->state, ['attaching', 'active'], true)
                && self::attached($row, $id);
        }
        return $ready ? ['id' => $row['id'], 'action' => 'delivered'] : null;
    }
}
