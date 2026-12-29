<?php

declare(strict_types=1);

namespace App\Services\Cloud;

use App\Models\Customer;
use App\Models\IranEdgeOrder;
use App\Models\Setting;
use App\Services\Customer\PersianCloudSales;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use RuntimeException;
use Symfony\Component\HttpFoundation\HeaderUtils;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpFoundation\StreamedResponse;
use Throwable;

/**
 * One private standard bucket per paid order. Only the management service
 * receives the machine key. Signed file transfers stay inside the backend.
 */
class IranObjectsApi
{
    public const CHUNK_BYTES = 1_835_008;
    private const UPLOAD_TTL = 900;
    private const API = 'https://storage.arvanapis.ir/v1/buckets';
    private const LIMIT = 1000;
    private const MAX_BYTES = 33_554_432;
    // The creation schema uses the geographical region. The inventory may
    // report the standard zone's code. No hot, replicated or foreign zone.
    private const REGIONS = ['ir-central1', 'ir-thr-at1'];
    private const ID = '/\A[a-f0-9]{32}\z/';

    private static function check(bool $valid): void
    {
        if (! $valid) {
            throw new RuntimeException('Object storage operation unconfirmed.');
        }
    }

    private static function token(): ?string
    {
        return Setting::getSecret('arvan_api_token');
    }

    public function ready(): bool
    {
        $limit = (int) config('iran_edge.max_file_bytes');
        return config('iran_edge.objects_region') === 'ir-thr-at1' && filled(self::token())
            && $limit >= 1 && $limit <= self::MAX_BYTES && (int) config('iran_edge.capacity_bytes') >= $limit;
    }

    /** Do not propagate transport exceptions containing endpoints or signed URLs. */
    private function call(string $method, string $suffix, int $status = 200, array $body = []): ?object
    {
        self::check($this->ready());
        try {
            $endpoint = $method === 'GET' && $suffix === '@storage'
                ? 'https://storage.arvanapis.ir/v1/reports/storage' : self::API.$suffix;
            $r = Http::acceptJson()->withHeaders(['Authorization' => self::token()])
                ->withoutRedirecting()->connectTimeout(3)->timeout(9)
                ->send($method, $endpoint, $body ? ['json' => $body] : []);
        } catch (Throwable) {
            throw new RuntimeException('Storage service unavailable.');
        }
        self::check($r->status() === $status);
        if ($status === 204) {
            return null;
        }
        $json = $r->object();
        self::check(is_object($json) && property_exists($json, 'data') && empty($json->errors));
        return $json;
    }

    private function owned(): array
    {
        $result = $this->call('GET', '?status=eq%3Aowned');
        self::check(is_array($result->data) && empty($result->meta->pagination->nextPageToken));
        $rows = [];
        foreach ($result->data as $entry) {
            self::check(is_object($entry) && is_string($entry->name ?? null) && ! isset($rows[$entry->name]));
            $rows[$entry->name] = $entry;
        }
        return $rows;
    }

    public function preflight(bool $renewal = false): void
    {
        $inventory = $this->owned();
        if ($renewal) {
            return;
        }
        $report = $this->call('GET', '@storage')->data;
        self::check(is_int($report->bucketsCount ?? null) && $report->bucketsCount >= 0
            && is_int($report->maxBucketsCount ?? null)
            && max(count($inventory), $report->bucketsCount) < $report->maxBucketsCount);
    }

    private static function bucket(IranEdgeOrder $order): string
    {
        self::check($order->sku === 'objects' && (bool) preg_match(self::ID, (string) $order->request_id)
            && (int) $order->payment_entry_id > 0 && ! $order->refund_entry_id);
        return 'sn-'.$order->request_id;
    }

    /** Caller must have committed the single-use provider claim first. Never retry a write here. */
    public function create(IranEdgeOrder $order): ?string
    {
        $bucket = self::bucket($order);
        self::check($order->state === 'creating' && $order->resource_id === null && ! isset($this->owned()[$bucket]));
        $row = $this->call('POST', '', 201, [
            'name' => $bucket, 'region' => 'ir-central1', 'isPublic' => false,
            'multiZoneEnabled' => false, 'versioningEnabled' => false, 'lockEnabled' => false,
        ])->data;
        return ($row->name ?? null) === $bucket ? $bucket : null;
    }

    private function privateBucket(string $bucket): bool
    {
        $row = $this->call('GET', '/'.$bucket)->data;
        return ($row->name ?? null) === $bucket && in_array($row->region ?? null, self::REGIONS, true)
            && ($row->isPublic ?? null) === false && ($row->isDeleting ?? false) === false
            && ($row->isShared ?? false) === false
            && in_array($row->multiZoneStatus ?? 'INACTIVE', ['INACTIVE', 'NOT_AVAILABLE'], true);
    }

    public function receipt(IranEdgeOrder $order): ?string
    {
        $bucket = self::bucket($order);
        if (! in_array($order->state, ['creating', 'active'], true)
            || ($order->resource_id !== null && $order->resource_id !== $bucket)) {
            return null;
        }
        $row = $this->owned()[$bucket] ?? null;
        if (($row->isShared ?? null) !== false || ($row->isDeleting ?? false) !== false
            || ! in_array($row->region ?? null, self::REGIONS, true)
            || ! is_string($row->regionType ?? null) || strtoupper($row->regionType) !== 'STANDARD'
            || ! in_array($row->multiZoneStatus ?? 'INACTIVE', ['INACTIVE', 'NOT_AVAILABLE'], true)
            || ! $this->privateBucket($bucket)) {
            return null;
        }
        // Confirm that the file API actually works before the first invoice.
        if ($order->state === 'creating') {
            self::check($this->inventory($bucket) === []);
        }
        return $bucket;
    }

    /** Every file action rechecks identity and entitlement from the database, including expiry. */
    private function locked(IranEdgeOrder $order, callable $action): mixed
    {
        $owner = auth('customer')->user();
        self::check($owner instanceof Customer && $owner->isActive() && ! session()->has('impersonator_id')
            && PersianCloudSales::allows($owner) && $order->customer_id === (int) $owner->id && $order->exists);
        $lock = Cache::lock('edge:files:'.$order->getKey(), 180);
        self::check((bool) $lock->get());
        try {
            $fresh = IranEdgeOrder::whereKey($order->getKey())->where('customer_id', $owner->id)->first();
            self::check($fresh && $fresh->usable() && $fresh->resource_id === $order->resource_id
                && $fresh->resource_id === self::bucket($fresh) && $this->privateBucket($fresh->resource_id));
            return $action($fresh, $fresh->resource_id);
        } finally {
            $lock->release();
        }
    }

    /** No database lock is held during an external call. Usage only moves under a current paid entitlement. */
    private function change(IranEdgeOrder $order, int $bytes, int $count, int $egress): void
    {
        $q = IranEdgeOrder::whereKey($order->id)->where('customer_id', $order->customer_id)
            ->where('sku', 'objects')->where('state', 'active')->where('paid_until', '>', now())
            ->where('resource_id', $order->resource_id)->where('request_id', $order->request_id)
            ->whereNotNull('payment_entry_id')->whereNotNull('invoice_id')->whereNull('refund_entry_id')
            ->where('used_bytes', $order->used_bytes)->where('objects_count', $order->objects_count)
            ->where('egress_bytes', $order->egress_bytes);
        $used = $order->used_bytes + $bytes;
        $objects = $order->objects_count + $count;
        $traffic = $order->egress_bytes + $egress;
        self::check($used >= 0 && ($bytes <= 0 || $used <= (int) config('iran_edge.capacity_bytes'))
            && $objects >= 0 && $objects <= self::LIMIT && $traffic >= 0);
        $counters = ['used_bytes' => $used, 'objects_count' => $objects, 'egress_bytes' => $traffic];
        self::check($q->where('egress_bytes_limit', '>=', $traffic)->update($counters) === 1);
        // A later rejection can roll back this exact reservation, never a new
        // owner's counters or concurrent updates observed through refresh().
        $order->forceFill($counters);
    }

    private static function filename(string $name): string
    {
        self::check($name === trim($name) && $name !== '' && ! in_array($name, ['.', '..'], true)
            && strlen($name) <= 255 && mb_check_encoding($name, 'UTF-8')
            && ! preg_match('~[/\\\\\p{Cc}\x{202a}-\x{202e}\x{2066}-\x{2069}]~u', $name));
        return $name;
    }

    private static function key(string $token, string $name): string
    {
        return 'sn-'.$token.'-'.rtrim(strtr(base64_encode(self::filename($name)), '+/', '-_'), '=');
    }

    /** Never treat a malformed or partial page as proof of absence. */
    private function inventory(string $bucket, ?string $token = null): array
    {
        $query = [];
        if ($token !== null) {
            self::check((bool) preg_match(self::ID, $token));
            $query['prefix'] = 'sn-'.$token.'-';
        }
        $rows = $pages = [];
        do {
            $suffix = '/'.$bucket.'/objects'.($query ? '?'.http_build_query($query, '', '&', PHP_QUERY_RFC3986) : '');
            $json = $this->call('GET', $suffix);
            self::check(is_array($json->data));
            foreach ($json->data as $row) {
                self::check(is_object($row) && is_string($row->key ?? null)
                    && (bool) preg_match('/\Asn-([a-f0-9]{32})-([A-Za-z0-9_-]{1,340})\z/', $row->key, $parts));
                $key = $parts[1];
                $name = base64_decode(strtr($parts[2], '-_', '+/'), true);
                self::check(is_string($name) && self::key($key, $name) === $row->key
                    && ($token === null || $token === $key) && ! isset($rows[$key]) && count($rows) < self::LIMIT
                    && is_int($row->size ?? null) && $row->size > 0 && $row->size <= self::MAX_BYTES
                    && is_string($row->lastModified ?? null) && strtotime($row->lastModified) !== false);
                $rows[$key] = ['key' => $key, 'name' => $name, 'size' => $row->size, 'modified' => $row->lastModified];
            }
            $cursor = $json->meta->pagination->nextPageToken ?? null;
            if ($cursor === null || $cursor === '') {
                return $rows;
            }
            self::check(is_string($cursor) && strlen($cursor) <= 4096 && ! isset($pages[$cursor])
                && count($pages) < 99 && $json->data !== []);
            $pages[$cursor] = true;
            $query['continuationToken'] = $cursor;
        } while (true);
    }

    /** @return list<array{key:string,name:string,size:int,modified:string}> */
    public function files(IranEdgeOrder $order): array
    {
        return $this->locked($order, function (IranEdgeOrder $row, string $bucket) {
            $items = array_values($this->inventory($bucket));
            usort($items, fn ($a, $b) => strtotime($b['modified']) <=> strtotime($a['modified']));
            return $items;
        });
    }

    /**
     * Both virtual-host and path-style transfers are supported. Never follow
     * redirects, accept arbitrary hosts, or attach the management header here.
     */
    private static function transferUrl(mixed $url, string $bucket, ?string $object = null): bool
    {
        if (! is_string($url) || strlen($url) > 8192 || ! preg_match('/\Ahttps:\/\/[!-~]+\z/', $url)
            || str_contains($url, '\\')) {
            return false;
        }
        $parts = parse_url($url);
        if (! $parts || isset($parts['user']) || isset($parts['pass']) || isset($parts['fragment'])
            || ($parts['port'] ?? 443) !== 443) {
            return false;
        }
        $host = strtolower($parts['host'] ?? '');
        $path = $parts['path'] ?? '';
        if ($object !== null && ! preg_match('/(?:^|&)(?:X-Amz-Signature|Signature)=[^&]+/i', $parts['query'] ?? '')) {
            return false;
        }
        foreach (['s3.ir-thr-at1.arvanstorage.ir', 's3.ir-central1.arvanstorage.ir',
            's3.ir-thr-at1.arvanstorage.com', 's3.ir-central1.arvanstorage.com'] as $allowed) {
            if ($host === $allowed || $host === $bucket.'.'.$allowed) {
                $base = $host === $allowed ? '/'.$bucket : '';
                return $object === null ? in_array($path, [$base, $base.'/'], true)
                    : $path === $base.'/'.$object;
            }
        }
        return false;
    }

    private function uploadPolicy(string $bucket, string $key, int $size): array
    {
        $data = $this->call('POST', '/'.$bucket.'/objects/form-upload', 200, [
            'objectName' => $key, 'maxSize' => $size, 'expiresIn' => 180,
        ])->data;
        self::check(self::transferUrl($data->url ?? null, $bucket) && is_object($data->fields ?? null));
        $fields = (array) $data->fields;
        $safe = array_change_key_case($fields);
        self::check(count($safe) === count($fields) && ($safe['key'] ?? null) === $key
            && ($safe['acl'] ?? 'private') === 'private' && ($safe['bucket'] ?? $bucket) === $bucket
            && filled($safe['policy'] ?? null) && filled($safe['x-amz-signature'] ?? $safe['signature'] ?? null));
        foreach ($fields as $field => $value) {
            self::check(is_string($field) && (bool) preg_match('/\A[A-Za-z0-9_-]{1,100}\z/', $field)
                && ! in_array(strtolower($field), ['file', 'success_action_redirect', 'redirect'], true)
                && is_string($value) && strlen($value) <= 16384);
        }
        return [$data->url, $fields];
    }

    private static function uploadDirectory(): string
    {
        return storage_path('app/private/iran-edge-transfers');
    }

    /** Also called by the worker, so an abandoned upload expires without another browser request. */
    public static function purgeStaleUploads(): void
    {
        $directory = self::uploadDirectory();
        if (!is_dir($directory) || is_link($directory)) {
            return;
        }
        $until = time() - self::UPLOAD_TTL;
        foreach (new \FilesystemIterator($directory) as $entry) {
            if (!preg_match('/\A[a-f0-9]{64}\.part\z/', $entry->getFilename()) || $entry->isLink()) {
                continue;
            }
            $path = $entry->getPathname();
            if (@filemtime($path) >= $until || !is_file($path) || !($file = @fopen($path, 'r+b'))) {
                continue;
            }
            try {
                if (flock($file, LOCK_EX | LOCK_NB)) {
                    $stat = fstat($file);
                    if ($stat && $stat['nlink'] === 1 && $stat['mtime'] < $until) {
                        @unlink($path);
                    }
                }
            } finally {
                fclose($file);
            }
        }
    }

    /** At most one private partial file per order. Only a complete file can trigger provider IO. */
    public function uploadChunk(IranEdgeOrder $order, string $name, $body, int $length, string $id, int $offset, int $size): bool
    {
        $owner = auth('customer')->user();
        self::check($owner instanceof Customer && $owner->isActive() && PersianCloudSales::allows($owner)
            && !session()->has('impersonator_id') && $order->exists && $order->customer_id === (int)$owner->id
            && $order->usable() && $order->resource_id === self::bucket($order) && $this->ready());
        self::check(is_resource($body) && preg_match(self::ID, $id)
            && $size > self::CHUNK_BYTES && $size <= (int)config('iran_edge.max_file_bytes')
            && $offset >= 0 && $offset < $size && $offset % self::CHUNK_BYTES === 0
            && $length === min(self::CHUNK_BYTES, $size - $offset) && $order->objects_count < self::LIMIT
            && $size <= (int)config('iran_edge.capacity_bytes') - $order->used_bytes);
        $secret = (string) config('app.key');
        $slot = hash_hmac('sha256', $order->id.'|'.$order->request_id, $secret);
        $header = hash_hmac('sha256', json_encode([$slot, $owner->id, session()->getId(), $id, $size,
            self::filename($name)], JSON_THROW_ON_ERROR), $secret);
        $dir = self::uploadDirectory();
        self::check(!is_link($dir) && (is_dir($dir) || @mkdir($dir, 0700, true) || is_dir($dir)));
        $path = $dir.'/'.$slot.'.part';
        self::check(!is_link($path));
        $file = @fopen($path, $offset === 0 ? 'c+b' : 'r+b');
        self::check(is_resource($file));
        $discard = false;
        try {
            self::check(flock($file, LOCK_EX | LOCK_NB));
            $stat = fstat($file);
            self::check($stat && $stat['nlink'] === 1);
            if ($offset === 0) {
                $discard = true;
                self::check(chmod($path, 0600) && ftruncate($file, 0) && fwrite($file, $header) === strlen($header));
            } else {
                self::check($stat['mtime'] >= time() - self::UPLOAD_TTL && $stat['size'] === strlen($header) + $offset
                    && hash_equals($header, (string)fread($file, strlen($header))) && fseek($file, 0, SEEK_END) === 0);
                $discard = true;
            }
            self::check(stream_copy_to_stream($body, $file, $length + 1) === $length && fflush($file));
            if ($offset + $length !== $size) {
                $discard = false;
                return false;
            }
            self::check(fseek($file, strlen($header)) === 0 && unlink($path));
            $discard = false;
            $this->uploadStream($order, $name, $file, $size);
            return true;
        } finally {
            if ($discard) {
                @unlink($path);
            }
            fclose($file);
        }
    }

    public function upload(IranEdgeOrder $order, UploadedFile $file): void
    {
        self::check($file->isValid() && is_int($file->getSize()) && $file->getSize() <= 2_097_152);
        $source = fopen($file->getPathname(), 'rb');
        self::check(is_resource($source));
        try {
            $this->uploadStream($order, $file->getClientOriginalName(), $source, $file->getSize());
        } finally {
            fclose($source);
        }
    }

    /** @param resource $resource A raw request body or a validated PHP upload, never a URL. */
    public function uploadStream(IranEdgeOrder $order, string $filename, $resource, int $size): void
    {
        self::check(is_resource($resource) && $this->ready() && $size > 0
            && $size <= (int) config('iran_edge.max_file_bytes'));
        $token = bin2hex(random_bytes(16));
        $key = self::key($token, $filename);
        // Verify the exact byte count before any provider action. tmpfile is private
        // and automatically removed when the handle is closed, including on failure.
        $file = tmpfile();
        self::check(is_resource($file));
        try {
            self::check(stream_copy_to_stream($resource, $file, $size + 1) === $size && rewind($file));
            $this->locked($order, function (IranEdgeOrder $row, string $bucket) use ($file, $size, $token, $key) {
                self::check($row->objects_count < self::LIMIT
                    && $size <= (int) config('iran_edge.capacity_bytes') - $row->used_bytes);
                [$url, $fields] = $this->uploadPolicy($bucket, $key, $size);
                // Reserve before transferring. An uncertain write is never replayed
                // and keeps its reservation until reconciled with provider inventory.
                $this->change($row, $size, 1, 0);
                try {
                    $result = Http::withoutRedirecting()->connectTimeout(4)->timeout(65)
                        ->attach('file', $file, 'object.bin', ['Content-Type' => 'application/octet-stream'])
                        ->post($url, $fields);
                } catch (Throwable) {
                    throw new RuntimeException('Upload unconfirmed.');
                }
                if (in_array($result->status(), [400, 401, 403, 404, 413, 422], true)) {
                    $this->change($row, -$size, -1, 0);
                }
                self::check(in_array($result->status(), [200, 201, 204], true));
                $item = $this->inventory($bucket, $token)[$token] ?? null;
                self::check(($item['size'] ?? null) === $size && self::key($token, $item['name']) === $key);
                $detail = $this->call('GET', '/'.$bucket.'/objects/'.$key)->data;
                self::check(($detail->isPublic ?? null) === false);
            });
        } finally {
            if (is_resource($file)) {
                fclose($file);
            }
        }
    }

    public function download(IranEdgeOrder $order, string $key): Response
    {
        return $this->locked($order, function (IranEdgeOrder $row, string $bucket) use ($key) {
            $file = $this->inventory($bucket, $key)[$key] ?? null;
            self::check($file !== null && $file['size'] <= $row->egress_bytes_limit - $row->egress_bytes);
            $object = self::key($key, $file['name']);
            $urls = $this->call('GET', '/'.$bucket.'/objects/'.$object.'/uri?expiry=120')->data->urls ?? null;
            self::check(is_array($urls));
            $url = null;
            foreach ($urls as $candidate) {
                if (self::transferUrl($candidate, $bucket, $object)) {
                    $url = $candidate;
                    break;
                }
            }
            self::check($url !== null);
            // Count provider egress before initiating a GET, not after sending
            // data to the client. A disconnected browser cannot bypass the cap.
            $this->change($row, 0, 0, $file['size']);
            $target = tmpfile();
            self::check(is_resource($target));
            try {
                $r = Http::withoutRedirecting()->connectTimeout(4)->timeout(65)
                    ->withOptions(['stream' => true, 'decode_content' => false, 'read_timeout' => 15])
                    ->withHeaders(['Accept-Encoding' => 'identity'])->get($url);
                self::check($r->status() === 200 && in_array($r->header('Content-Encoding'), ['', 'identity'], true)
                    && in_array($r->header('Content-Length'), ['', (string) $file['size']], true));
                $input = $r->toPsrResponse()->getBody();
                $total = 0;
                while (! $input->eof()) {
                    $block = $input->read(min(65536, $file['size'] + 1 - $total));
                    self::check($block !== '' || $input->eof());
                    $total += strlen($block);
                    self::check($total <= $file['size'] && fwrite($target, $block) === strlen($block));
                }
                self::check($total === $file['size'] && rewind($target));
            } catch (Throwable) {
                fclose($target);
                throw new RuntimeException('Download unconfirmed.');
            } finally {
                if (isset($input)) {
                    $input->close();
                }
            }
            return new StreamedResponse(static function () use ($target): void {
                try {
                    fpassthru($target);
                } finally {
                    fclose($target);
                }
            }, 200, [
                'Content-Disposition' => HeaderUtils::makeDisposition('attachment', $file['name'], 'download.bin'),
                'Content-Type' => 'application/octet-stream',
                'Content-Length' => (string) $file['size'],
                'X-Content-Type-Options' => 'nosniff',
                'Cache-Control' => 'private, no-store, max-age=0',
                'Content-Security-Policy' => "default-src 'none'; sandbox",
                'Referrer-Policy' => 'no-referrer',
            ]);
        });
    }

    public function delete(IranEdgeOrder $order, string $key): void
    {
        $this->locked($order, function (IranEdgeOrder $row, string $bucket) use ($key) {
            $file = $this->inventory($bucket, $key)[$key] ?? null;
            self::check($file !== null && $row->used_bytes >= $file['size'] && $row->objects_count > 0);
            $this->call('DELETE', '/'.$bucket.'/objects/'.self::key($key, $file['name']), 204);
            self::check($this->inventory($bucket, $key) === []);
            $this->change($row, -$file['size'], -1, 0);
        });
    }
}
