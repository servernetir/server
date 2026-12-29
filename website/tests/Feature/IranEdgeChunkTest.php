<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Models\Customer;
use App\Models\IranEdgeOrder;
use App\Services\Cloud\IranObjectsApi;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Http;
use RuntimeException;
use Tests\TestCase;

final class IranEdgeChunkTest extends TestCase
{
    use RefreshDatabase;

    private const LENGTH = IranObjectsApi::CHUNK_BYTES;
    private const ID = '33445566778899001122aabbccddeeff';
    private IranEdgeOrder $order;
    private IranObjectsApi $storage;
    private string $root;

    protected function setUp(): void
    {
        parent::setUp();
        app()->setLocale('fa');
        Http::preventStrayRequests();
        $this->root = storage_path('framework/testing/chunks-'.bin2hex(random_bytes(12)));
        app()->useStoragePath($this->root);
        $owner = Customer::create(['email'=>'chunk@example.org','phone'=>'09123456789',
            'password'=>'synthetic-only','status'=>'active','locale'=>'fa']);
        $this->actingAs($owner, 'customer');
        $this->order = IranEdgeOrder::create([
            'sku'=>'objects','customer_id'=>$owner->id,'state'=>'active','request_id'=>self::ID,
            'input'=>['label'=>'سند'],'resource_id'=>'sn-'.self::ID,'payment_entry_id'=>21,
            'invoice_id'=>22,'paid_until'=>now()->addDays(30),'egress_bytes_limit'=>100,
            'unit_irt'=>199000,'tax_pct'=>10,
        ])->refresh();
        $this->storage = new class extends IranObjectsApi {
            public array $received = [];
            public function ready(): bool { return true; }
            public function uploadStream(IranEdgeOrder $order, string $filename, $resource, int $size): void
            {
                $digest = hash_init('sha256');
                $actual = hash_update_stream($digest, $resource);
                $this->received[] = [$filename, $size, $actual, hash_final($digest)];
            }
        };
        $this->app->instance(IranObjectsApi::class, $this->storage);
    }

    protected function tearDown(): void
    {
        if (isset($this->root)) {
            File::deleteDirectory($this->root);
        }
        parent::tearDown();
    }

    private function files(): array
    {
        return glob($this->root.'/app/private/iran-edge-transfers/*.part');
    }

    private function part(string $content, int $offset, int $total, string $id = self::ID): bool
    {
        $body = fopen('php://temp', 'w+b');
        fwrite($body, $content);
        rewind($body);
        try {
            return $this->storage->uploadChunk($this->order, 'پرونده.pdf', $body, strlen($content), $id, $offset, $total);
        } finally {
            fclose($body);
        }
    }

    private function reject(callable $attempt): void
    {
        try {
            $attempt();
            self::fail('Expected invalid chunk rejection');
        } catch (RuntimeException $error) {
            self::assertSame('Object storage operation unconfirmed.', $error->getMessage());
        }
    }

    public function test_bounded_ordered_32_mib_bytes_delivered_once_with_no_staging_file_left(): void
    {
        $total = 33_554_432;
        $digest = hash_init('sha256');
        for ($offset=0; $offset<$total; $offset+=self::LENGTH) {
            $body = str_repeat(chr(intdiv($offset, self::LENGTH)), min(self::LENGTH, $total-$offset));
            hash_update($digest, $body);
            $last = $offset + strlen($body) === $total;
            self::assertSame($last, $this->part($body, $offset, $total));
            self::assertCount($last ? 1 : 0, $this->storage->received);
            self::assertCount($last ? 0 : 1, $this->files());
        }
        self::assertSame([['پرونده.pdf', $total, $total, hash_final($digest)]], $this->storage->received);
        $this->reject(fn () => $this->part($body, $offset - self::LENGTH, $total));
        Http::assertNothingSent();
    }

    public function test_out_of_order_foreign_expired_and_oversize_chunks_cannot_finalize_abandoned_upload(): void
    {
        $size = self::LENGTH + 1;
        $this->reject(fn () => $this->part('z', self::LENGTH, $size));
        $this->reject(fn () => $this->part('a', 0, $size));
        $start = str_repeat('a', self::LENGTH);
        $this->reject(fn () => $this->part($start, 0, 33_554_433));
        self::assertFalse($this->part($start, 0, $size));
        $this->reject(fn () => $this->part('z', self::LENGTH, $size, str_repeat('a',32)));
        app()->setLocale('fr');
        $this->reject(fn () => $this->part('z', self::LENGTH, $size));
        app()->setLocale('fa');
        $this->order->paid_until = now()->subMinute();
        $this->reject(fn () => $this->part('z', self::LENGTH, $size));
        IranObjectsApi::purgeStaleUploads();
        self::assertCount(1, $this->files());
        touch($this->files()[0], time() - 901);
        clearstatcache();
        IranObjectsApi::purgeStaleUploads();
        self::assertSame([], $this->files());
        self::assertSame([], $this->storage->received);
        Http::assertNothingSent();
    }
}
