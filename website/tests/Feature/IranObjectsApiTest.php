<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Models\Customer;
use App\Models\IranEdgeOrder;
use App\Models\Setting;
use App\Services\Cloud\IranObjectsApi;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use RuntimeException;
use Tests\TestCase;

final class IranObjectsApiTest extends TestCase
{
    use RefreshDatabase;

    private const API = 'https://storage.arvanapis.ir/v1/buckets';
    private const REQUEST_ID = 'ff88ad005819ab2263f0e4a77e6d7416';
    private const BUCKET = 'sn-'.self::REQUEST_ID;
    private const HOST = 'https://s3.ir-thr-at1.arvanstorage.ir';
    private const BLOB = "data\0blob";
    private const HEADER = 'Apikey simulated';

    private IranObjectsApi $storage;
    private IranEdgeOrder $order;
    private array $summary = [
        'name' => self::BUCKET, 'region' => 'ir-thr-at1',
        'isShared' => false, 'regionType' => 'STANDARD',
    ];
    private array $detail = [
        'name' => self::BUCKET, 'region' => 'ir-central1', 'isPublic' => false,
        'multiZoneStatus' => 'INACTIVE',
    ];
    private bool $exists = true;
    private array $stored = [];
    private string $currentKey = '';
    private string $policyHost = self::HOST;
    private string $downloadHost = self::HOST;
    private int $uploadCode = 204;
    private int $uploads = 0;
    private int $downloads = 0;
    private bool $incomplete = false;
    private bool $failTransfer = false;
    private array $quota = ['bucketsCount'=>2,'maxBucketsCount'=>50];

    protected function setUp(): void
    {
        parent::setUp();
        app()->setLocale('fa');
        Setting::putSecret('arvan_api_token', self::HEADER);
        config(['iran_edge.objects_region' => 'ir-thr-at1', 'iran_edge.max_file_bytes' => 64, 'iran_edge.capacity_bytes' => 128]);
        $owner = Customer::create([
            'email' => 'privateobjects@example.com', 'phone' => '09123456789', 'password' => 'synthetic-only',
            'status' => 'active', 'locale' => 'fa',
        ]);
        $this->actingAs($owner, 'customer');
        $this->order = IranEdgeOrder::create([
            'sku' => 'objects', 'customer_id' => $owner->id, 'state' => 'active', 'request_id' => self::REQUEST_ID,
            'input' => ['label' => 'پرونده‌ها'], 'resource_id' => self::BUCKET, 'payment_entry_id' => 80,
            'invoice_id' => 81, 'paid_until' => now()->addDays(30), 'egress_bytes_limit' => 15,
            'unit_irt' => 199000, 'tax_pct' => 10,
        ])->refresh();
        $this->storage = app(IranObjectsApi::class);
        Http::preventStrayRequests();
        Http::fake(function ($request) {
            $url = $request->url();
            $verb = $request->method();
            if ($url === 'https://storage.arvanapis.ir/v1/reports/storage') {
                self::assertSame('GET', $verb);
                self::assertTrue($request->hasHeader('Authorization', self::HEADER));
                return Http::response(['data'=>$this->quota]);
            }
            if (str_starts_with($url, self::HOST.'/'.self::BUCKET)) {
                self::assertFalse($request->hasHeader('Authorization'));
                if ($verb === 'POST') {
                    ++$this->uploads;
                    self::assertStringContainsString('name="file"', $request->body());
                    self::assertStringContainsString(self::BLOB, $request->body());
                    self::assertGreaterThan(strpos($request->body(), 'name="policy"'), strpos($request->body(), 'name="file"'));
                    if ($this->uploadCode === 204) {
                        $this->stored[$this->currentKey] = [
                            'key' => $this->currentKey, 'size' => strlen(self::BLOB), 'lastModified' => '2026-12-29T11:30:45Z',
                        ];
                    }
                    return Http::response('', $this->uploadCode);
                }
                ++$this->downloads;
                return Http::response($this->failTransfer ? self::BLOB.'extra' : self::BLOB, 200);
            }
            self::assertStringStartsWith(self::API, $url);
            self::assertTrue($request->hasHeader('Authorization', self::HEADER));
            $suffix = explode('?', substr($url, strlen(self::API)), 2)[0];
            $path = '/'.self::BUCKET;
            if ($suffix === '' && $verb === 'POST') {
                self::assertSame(self::BUCKET, $request['name']);
                self::assertSame('ir-central1', $request['region']);
                self::assertFalse($request['isPublic']);
                self::assertFalse($request['versioningEnabled']);
                self::assertFalse($request['multiZoneEnabled']);
                self::assertFalse($request['lockEnabled']);
                $this->exists = true;
                return Http::response(['data' => $this->detail], 201);
            }
            if ($suffix === '' && $verb === 'GET') {
                return Http::response(['data' => $this->exists ? [$this->summary] : []]);
            }
            if ($suffix === $path && $verb === 'GET') {
                return Http::response(['data' => $this->detail]);
            }
            if ($suffix === $path.'/objects' && $verb === 'GET') {
                parse_str(parse_url($url, PHP_URL_QUERY) ?? '', $params);
                $items = array_filter($this->stored, fn ($item) => str_starts_with($item['key'], $params['prefix'] ?? ''));
                return Http::response(['data' => array_values($items),
                    'meta' => ['pagination' => ['perPage' => 20, 'nextPageToken' => $this->incomplete ? 'same' : null]]]);
            }
            if ($suffix === $path.'/objects/form-upload' && $verb === 'POST') {
                $this->currentKey = $request['objectName'];
                self::assertSame(strlen(self::BLOB), $request['maxSize']);
                return Http::response(['data' => [
                    'url' => $this->policyHost.'/'.self::BUCKET,
                    'fields' => ['key' => $this->currentKey, 'policy' => 'policy-only', 'x-amz-signature' => 'signature-only'],
                ]]);
            }
            if ($suffix === $path.'/objects/'.$this->currentKey && $verb === 'GET') {
                return Http::response(['data' => ['isPublic' => false]]);
            }
            if ($suffix === $path.'/objects/'.$this->currentKey && $verb === 'DELETE') {
                unset($this->stored[$this->currentKey]);
                return Http::response('', 204);
            }
            if ($suffix === $path.'/objects/'.$this->currentKey.'/uri' && $verb === 'GET') {
                return Http::response(['data' => ['urls' => [
                    $this->downloadHost.$path.'/'.$this->currentKey.'?X-Amz-Signature=synthetic-signature',
                ]]]);
            }
            self::fail('Unexpected storage request');
        });
    }

    private function refused(callable $task): void
    {
        try {
            $task();
            self::fail('Operation must be rejected');
        } catch (RuntimeException $error) {
            self::assertContains($error->getMessage(), [
                'Object storage operation unconfirmed.', 'Upload unconfirmed.', 'Download unconfirmed.',
            ]);
            self::assertNull($error->getPrevious());
        }
    }

    private function sendFile(): void
    {
        $file = UploadedFile::fake()->createWithContent('گزارش.pdf', self::BLOB);
        $this->storage->upload($this->order, $file);
    }

    public function test_full_or_unknown_capacity_blocks_new_orders_without_blocking_renewal(): void
    {
        $this->quota['bucketsCount'] = 50;
        $this->refused(fn () => $this->storage->preflight());
        $this->storage->preflight(true);
        $this->quota = [];
        $this->refused(fn () => $this->storage->preflight());
        self::assertCount(0, Http::recorded(fn ($request) => $request->method() !== 'GET'));
    }

    public function test_create_and_verify_private_standard_bucket_for_exact_order(): void
    {
        $this->exists = false;
        $claim = clone $this->order;
        $claim->forceFill(['state' => 'creating', 'resource_id' => null, 'invoice_id' => null]);
        $this->storage->preflight();
        self::assertNull($this->storage->receipt($claim));
        self::assertSame(self::BUCKET, $this->storage->create($claim));
        $claim->resource_id = self::BUCKET;
        self::assertSame(self::BUCKET, $this->storage->receipt($claim));
        $this->refused(fn () => $this->storage->create($claim));
        $this->summary['isShared'] = true;
        self::assertNull($this->storage->receipt($claim));
        $this->summary['isShared'] = false;
        $this->summary['regionType'] = 'HI_OPS';
        self::assertNull($this->storage->receipt($claim));
        $this->summary['regionType'] = 'STANDARD';
        $this->summary['isDeleting'] = true;
        self::assertNull($this->storage->receipt($claim));
        $this->summary['isDeleting'] = false;
        $this->detail['isPublic'] = true;
        self::assertNull($this->storage->receipt($claim));
        $this->detail['isPublic'] = false;
        $this->detail['name'] = 'other-bucket';
        self::assertNull($this->storage->receipt($claim));
        self::assertCount(1, Http::recorded(fn ($request) => $request->method() === 'POST'));
    }

    public function test_private_upload_download_delete_and_traffic_allowance(): void
    {
        $this->sendFile();
        self::assertSame(strlen(self::BLOB), $this->order->refresh()->used_bytes);
        self::assertSame(1, $this->order->objects_count);
        $list = $this->storage->files($this->order);
        self::assertCount(1, $list);
        self::assertSame('گزارش.pdf', $list[0]['name']);
        self::assertSame(strlen(self::BLOB), $list[0]['size']);
        self::assertMatchesRegularExpression('/\A[a-f0-9]{32}\z/', $list[0]['key']);
        self::assertStringNotContainsString(self::BUCKET, json_encode($list));
        $token = $list[0]['key'];
        $response = $this->storage->download($this->order, $token);
        self::assertSame(200, $response->getStatusCode());
        self::assertStringStartsWith('attachment', $response->headers->get('Content-Disposition'));
        self::assertStringNotContainsString('arvan', strtolower((string) $response->headers));
        self::assertStringNotContainsString('signature', strtolower((string) $response->headers));
        ob_start();
        $response->sendContent();
        self::assertSame(self::BLOB, ob_get_clean());
        $this->refused(fn () => $this->storage->download($this->order, $token));
        self::assertSame(1, $this->downloads);
        $this->storage->delete($this->order, $token);
        self::assertSame(0, $this->order->refresh()->used_bytes);
        self::assertSame(0, $this->order->objects_count);
        self::assertSame(strlen(self::BLOB), $this->order->egress_bytes);
        $this->refused(fn () => $this->storage->delete($this->order, $token));
        self::assertSame([], $this->storage->files($this->order));
    }

    public function test_no_foreign_impersonated_unpaid_expired_or_cross_customer_access(): void
    {
        foreach (['ar', 'ru', 'tr', 'fr', 'az', 'en'] as $locale) {
            app()->setLocale($locale);
            $this->refused(fn () => $this->storage->files($this->order));
        }
        app()->setLocale('fa');
        session()->put('impersonator_id', 47);
        $this->refused(fn () => $this->storage->files($this->order));
        session()->forget('impersonator_id');
        $this->order->update(['customer_id' => $this->order->customer_id + 1]);
        $this->refused(fn () => $this->storage->files($this->order));
        $this->order->update(['customer_id' => auth('customer')->id(), 'invoice_id' => null]);
        $this->refused(fn () => $this->storage->files($this->order));
        $this->order->update(['invoice_id' => 81, 'paid_until' => now()->subSecond()]);
        $this->refused(fn () => $this->storage->files($this->order));
        Http::assertNothingSent();
    }

    public function test_lock_usage_limit_invalid_key_and_size_disagreement_block_io(): void
    {
        $lock = Cache::lock('edge:files:'.$this->order->id, 180);
        self::assertTrue($lock->get());
        $this->refused(fn () => $this->sendFile());
        $lock->release();
        $this->order->update(['used_bytes' => 124]);
        $this->refused(fn () => $this->sendFile());
        $this->order->update(['used_bytes' => 0, 'objects_count' => 1000]);
        $this->refused(fn () => $this->sendFile());
        $this->refused(fn () => $this->storage->download($this->order, '../another'));
        $source = fopen('php://temp', 'w+b');
        fwrite($source, self::BLOB);
        rewind($source);
        $this->refused(fn () => $this->storage->uploadStream($this->order, 'ok', $source, 1));
        fclose($source);
        self::assertSame(0, $this->uploads);
        self::assertSame(0, $this->downloads);
    }

    public function test_host_validation_and_incomplete_inventories_do_not_leak_data(): void
    {
        $this->policyHost = self::HOST.'.example.org';
        $this->refused(fn () => $this->sendFile());
        self::assertSame(0, $this->order->refresh()->used_bytes);
        $this->policyHost = self::HOST;
        $this->sendFile();
        $this->incomplete = true;
        $this->refused(fn () => $this->storage->files($this->order));
        $this->incomplete = false;
        $this->downloadHost = 'https://other.invalid';
        $token = $this->storage->files($this->order)[0]['key'];
        $this->refused(fn () => $this->storage->download($this->order, $token));
        self::assertSame(0, $this->downloads);
        self::assertSame(0, $this->order->refresh()->egress_bytes);
        $this->downloadHost = self::HOST;
        $this->failTransfer = true;
        $this->refused(fn () => $this->storage->download($this->order, $token));
        self::assertSame(1, $this->downloads);
    }

    public function test_rejected_upload_releases_reservation_but_unknown_write_keeps_it(): void
    {
        $this->uploadCode = 403;
        $this->refused(fn () => $this->sendFile());
        self::assertSame(0, $this->order->refresh()->used_bytes);
        $this->uploadCode = 504;
        $this->refused(fn () => $this->sendFile());
        self::assertSame(strlen(self::BLOB), $this->order->refresh()->used_bytes);
        self::assertSame(2, $this->uploads);
    }
}
