<?php

namespace Tests\Feature;

use App\Services\FlowRoute;
use App\Services\Sms\N8nRelaySender;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

final class FlowRouteTest extends TestCase
{
    private const WEBHOOK = 'https://flow.servernet.cloud/webhook/servernet-sms-relay';

    public function test_unrelated_hosts_and_nonproduction_never_change_transport(): void
    {
        Cache::put('flow:route:v2', '104.21.64.202', 30);
        $this->assertSame([], FlowRoute::options(self::WEBHOOK));
        $this->app['env'] = 'production';
        try {
            foreach (['http://flow.servernet.cloud/', 'https://flow.servernet.cloud.example.test/',
                'https://flow.servernet.cloud@other.test/', 'https://mcp.cloudflare.com/mcp',
                'https://flow.servernet.cloud:8443/', 'https://safir.bale.ai/api/v3/send_message'] as $url) {
                $this->assertSame([], FlowRoute::options($url));
            }
        } finally {
            $this->app['env'] = 'testing';
        }
    }

    public function test_untrusted_or_direct_cache_entries_cannot_override_dns(): void
    {
        $this->app['env'] = 'production';
        try {
            foreach (['direct', '127.0.0.1', '192.0.2.1', 'other.test', ['104.21.64.202']] as $name) {
                Cache::put('flow:route:v2', $name, 30);
                $this->assertSame([], FlowRoute::options(self::WEBHOOK));
            }
        } finally {
            $this->app['env'] = 'testing';
        }
    }

    public function test_edge_preserves_hostname_tls_no_redirects_and_one_post(): void
    {
        Http::preventStrayRequests();
        Http::fake([self::WEBHOOK => Http::response(['status'=>'ignored'], 200)]);
        $this->app['env'] = 'production';
        try {
            foreach (['104.21.64.202','172.67.136.53'] as $ip) {
                Cache::put('flow:route:v2', $ip, 30);
                $opts = FlowRoute::options(self::WEBHOOK);
                $this->assertTrue($opts['verify']);
                $this->assertFalse($opts['allow_redirects']);
                $this->assertSame(['flow.servernet.cloud:443:'.$ip], $opts['curl'][CURLOPT_RESOLVE]);
            }
            $sender = new N8nRelaySender(self::WEBHOOK, str_repeat('t', 40));
            $this->assertFalse($sender->sendOtp('09121234567','123456'));
            Http::assertSentCount(1);
            Http::assertSent(fn ($r) => $r->url() === self::WEBHOOK && $r->method() === 'POST');
        } finally {
            $this->app['env'] = 'testing';
        }
    }

    private function resolve(?string $healthy, array $timeouts = []): array
    {
        $method = new \ReflectionMethod(FlowRoute::class, 'resolve');
        return $method->invoke(null, fn () => [$healthy, $timeouts]);
    }

    public function test_inconclusive_probe_does_not_cache_dead_direct_route(): void
    {
        $this->assertSame([], $this->resolve(null));
        $this->assertFalse(Cache::has('flow:route:v2'));
        $this->assertTrue($this->resolve('172.67.136.53')['verify']);
        $this->assertSame('172.67.136.53', Cache::get('flow:route:v2'));
    }

    public function test_recent_edge_is_bounded_and_only_for_its_own_http_timeout(): void
    {
        $edge = '104.21.64.202';
        $expected = $this->resolve($edge);
        $this->travel(13)->seconds();
        $this->assertSame([], $this->resolve(null, ['172.67.136.53']));
        $this->assertSame([], $this->resolve(null));
        $this->assertSame($expected, $this->resolve(null, [$edge]));
        $this->assertFalse(Cache::has('flow:route:v2'));
        $this->travel(288)->seconds();
        $this->assertSame([], $this->resolve(null, [$edge]));
        $this->travelBack();
    }

    public function test_live_success_takes_priority_over_historical_routes(): void
    {
        Cache::put('flow:recent-edge:v2', '104.21.64.202', 300);
        $this->assertSame([], $this->resolve('direct', ['104.21.64.202']));
        $this->assertSame('direct', Cache::get('flow:route:v2'));
        Cache::forget('flow:route:v2');
        Cache::put('flow:recent-edge:v2', '127.0.0.1', 300);
        $this->assertSame([], $this->resolve(null, ['127.0.0.1']));
    }

    public function test_welcome_pattern_uses_same_transport_and_exactly_one_post(): void
    {
        Http::preventStrayRequests();
        Http::fake([self::WEBHOOK => Http::response(['status' => 'sent'], 200)]);
        $this->app['env'] = 'production';
        try {
            $this->resolve('172.67.136.53');
            $sender = new N8nRelaySender(self::WEBHOOK, str_repeat('t', 40));
            $sms = new \App\Services\Sms\SmsDispatcher($sender);
            $this->assertTrue($sms->event('09120000000', 'welcome', ['name' => 'Sample'], ''));
            Http::assertSentCount(1);
            Http::assertSent(function ($request) {
                $body = explode('.', explode(':', $request['envelope'], 2)[1], 2)[0];
                $payload = json_decode(base64_decode(strtr($body, '-_', '+/')), true);
                return $request->url() === self::WEBHOOK && $request->method() === 'POST'
                    && $payload['template'] === 'welcome' && $payload['params'] === ['name' => 'Sample'];
            });
        } finally {
            $this->app['env'] = 'testing';
        }
    }
}
