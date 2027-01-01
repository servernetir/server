<?php

namespace Tests\Feature;

use App\Services\FlowRoute;
use App\Services\Sms\N8nRelaySender;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

final class FlowRelayTest extends TestCase
{
    private const WEBHOOK = 'https://flow.servernet.cloud/webhook/servernet-sms-relay';

    private const RELAY = 'https://relay.example.test/flow-relay.php';

    protected function setUp(): void
    {
        parent::setUp();
        Http::preventStrayRequests();
        $this->app['env'] = 'production';
        defined('FLOW_RELAY_TEST') || define('FLOW_RELAY_TEST', true);
        require_once base_path('../relay/flow-relay.php');
    }

    protected function tearDown(): void
    {
        $this->app['env'] = 'testing';
        parent::tearDown();
    }

    public function test_relay_is_used_only_when_no_route_is_known_and_it_reports_ready(): void
    {
        Http::fake([self::RELAY => Http::sequence()->push(['status' => 'unavailable'], 503)->push(['status' => 'ok'])]);
        $this->assertNull(FlowRoute::relayFor(self::WEBHOOK, null));
        $this->assertNull(FlowRoute::relayFor(self::WEBHOOK, self::RELAY), 'not ready');
        foreach (['direct', '104.21.64.202'] as $route) {
            Cache::put('flow:route:v2', $route, 12);
            $this->assertNull(FlowRoute::relayFor(self::WEBHOOK, self::RELAY), $route);
        }
        Cache::forget('flow:route:v2');
        $this->assertSame(self::RELAY, FlowRoute::relayFor(self::WEBHOOK, self::RELAY));
        $this->assertSame(self::RELAY, FlowRoute::relayFor(self::WEBHOOK, self::RELAY), 'remembered for 30 seconds');
        Http::assertSentCount(2);
    }

    public function test_unsafe_addresses_other_urls_and_other_environments_never_use_the_relay(): void
    {
        foreach (['http://relay.example.test/r.php', 'https://user@relay.example.test/r.php', 'https://relay.example.test:8443/r.php',
            'https://relay.example.test/r.php?to=x', '', 'relay'] as $relay) {
            $this->assertNull(FlowRoute::relayFor(self::WEBHOOK, $relay), $relay);
        }
        $this->assertNull(FlowRoute::relayFor('https://safir.bale.ai/api', self::RELAY));
        $this->app['env'] = 'testing';
        $this->assertNull(FlowRoute::relayFor(self::WEBHOOK, self::RELAY));
        Http::assertNothingSent();
    }

    public function test_one_signed_envelope_goes_to_exactly_one_place(): void
    {
        config(['services.sms.n8n_relay.fallback_url' => self::RELAY]);
        Cache::put('flow:relay:v1', self::RELAY, 30);
        Http::fake(['*' => Http::response(['status' => 'sent'])]);
        $method = new \ReflectionMethod(N8nRelaySender::class, 'deliver');
        $sender = new N8nRelaySender(self::WEBHOOK, str_repeat('t', 40));

        Cache::put('flow:route:v2', 'direct', 12);
        $this->assertTrue($method->invoke($sender, 'SMS_RELAY_V1:x.y'));
        Http::assertSent(fn ($request) => $request->url() === self::WEBHOOK);
        Http::assertSentCount(1);
    }

    public function test_a_lost_relay_answer_is_a_failure_and_is_not_repeated(): void
    {
        config(['services.sms.n8n_relay.fallback_url' => self::RELAY]);
        // An unknown entry skips the live probe, so the test never depends on the network: options() is [].
        Cache::put('flow:route:v2', 'none', 12);
        Cache::put('flow:relay:v1', self::RELAY, 30);
        Http::fake([self::RELAY => Http::response(['status' => 'failed', 'reason' => 'no_answer'], 504)]);
        $sender = new N8nRelaySender(self::WEBHOOK, str_repeat('t', 40));
        $this->assertFalse($sender->sendOtp('09120000000', '123456'));
        Http::assertSentCount(1);
        Http::assertSent(fn ($request) => $request->url() === self::RELAY && $request->method() === 'POST'
            && array_keys($request->data()) === ['envelope']);
    }

    public function test_the_relay_file_forwards_only_a_well_formed_envelope_to_fixed_addresses(): void
    {
        $calls = [];
        $send = function (string $url, ?string $json, int $timeout) use (&$calls): array {
            $calls[] = [$url, $json];

            return [200, '{"status":"sent"}'];
        };
        $envelope = 'SMS_RELAY_V1:'.str_repeat('a', 40).'.'.str_repeat('0', 64);
        $good = json_encode(['envelope' => $envelope]);
        $this->assertSame([200, '{"status":"sent"}'], flowRelay('POST', true, $good, $send));
        $this->assertSame([[self::WEBHOOK, $good]], $calls);

        $calls = [];
        $this->assertSame(400, flowRelay('POST', false, $good, $send)[0]);
        $this->assertSame(405, flowRelay('PUT', true, $good, $send)[0]);
        foreach (['', '[]', json_encode(['envelope' => 'x']), json_encode(['envelope' => $envelope, 'url' => 'https://example.test']),
            json_encode(['envelope' => 'SMS_RELAY_V1:'.str_repeat('a', 9000).'.'.str_repeat('0', 64)])] as $bad) {
            $this->assertSame(400, flowRelay('POST', true, $bad, $send)[0], substr($bad, 0, 60));
        }
        $this->assertSame([], $calls);

        $this->assertSame(503, flowRelay('GET', true, '', $send)[0], 'only readiness "ok" counts');
        $this->assertSame([200, '{"status":"ok"}'], flowRelay('GET', true, '', fn () => [200, '{"status":"ok"}']));
        $this->assertSame([504, '{"status":"failed","reason":"no_answer"}'], flowRelay('POST', true, $good, fn () => [0, '']));
    }

    public function test_a_real_envelope_matches_the_shape_the_relay_accepts(): void
    {
        Http::fake([self::WEBHOOK => Http::response(['status' => 'sent'])]);
        Cache::put('flow:route:v2', 'direct', 12);
        $this->assertTrue((new N8nRelaySender(self::WEBHOOK, str_repeat('t', 40)))->sendOtp('09120000000', '123456'));
        $raw = Http::recorded()[0][0]->body();
        $this->assertSame(200, flowRelay('POST', true, $raw, fn () => [200, '{"status":"sent"}'])[0]);
    }
}
