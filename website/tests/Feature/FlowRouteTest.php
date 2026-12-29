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
        Cache::put('flow:route:v1', '104.21.64.202', 30);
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
                Cache::put('flow:route:v1', $name, 30);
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
                Cache::put('flow:route:v1', $ip, 30);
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
}
