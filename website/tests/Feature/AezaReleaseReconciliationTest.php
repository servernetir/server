<?php

namespace Tests\Feature;

use App\Models\Setting;
use App\Services\Cloud\AezaClient;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Client\Factory;
use Illuminate\Support\Facades\Http;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

final class AezaReleaseReconciliationTest extends TestCase
{
    use RefreshDatabase;

    public static function replies(): array
    {
        return [
            'exact deleted identity' => [200, ['id' => 741, 'currentStatus' => 'deleted'], true],
            'active' => [200, ['id' => 741, 'currentStatus' => 'active'], false],
            'different identity' => [200, ['id' => 742, 'currentStatus' => 'deleted'], false],
            'unknown status' => [200, ['id' => 741], false],
            'no identity' => [200, ['currentStatus' => 'deleted'], false],
            'status unavailable' => [503, [], false],
        ];
    }

    #[DataProvider('replies')]
    public function test_conflict_requires_verified_terminal_state(int $code, array $row, bool $released): void
    {
        Http::swap(new Factory);
        Http::preventStrayRequests();
        Setting::putSecret('aeza_api_token', 'fixture-only');
        Http::fake(['*/services/741*' => Http::sequence()
            ->push(['error' => ['message' => 'Service is in an invalid status']], 409)
            ->push(['data' => ['items' => [$row]]], $code)]);
        $result = app(AezaClient::class)->deleteServer('741');
        $this->assertSame($released, $result['ok']);
        $this->assertSame(['DELETE', 'GET'], Http::recorded()->map(fn ($pair) => $pair[0]->method())->all());
        if (! $released) {
            $this->assertSame('Service is in an invalid status', $result['message']);
        }
    }

    public function test_already_absent_does_not_need_another_request(): void
    {
        Http::swap(new Factory);
        Http::preventStrayRequests();
        Setting::putSecret('aeza_api_token', 'fixture-only');
        Http::fake(['*/services/741' => Http::response([], 404)]);
        $this->assertTrue(app(AezaClient::class)->deleteServer('741')['ok']);
        Http::assertSentCount(1);
    }
}
