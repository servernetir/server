<?php

namespace Tests\Feature;

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

/** Exercise the real guest redirect without following it or invoking an order. */
final class RobotOrderGuestLoginTest extends TestCase
{
    private const OFFER = 'ac093deb9934d171ace24af1234b5678';

    protected function setUp(): void
    {
        parent::setUp();
        config([
            'session.driver' => 'array',
            'cache.default' => 'array',
            'database.default' => 'guest_fixture',
            'database.connections.guest_fixture' => ['driver' => 'sqlite', 'database' => ':memory:'],
        ]);
        Http::preventStrayRequests();
        Http::fake();
    }

    private function checkGuest(string $lang, array $params, string $login, bool $valid): void
    {
        $prefix = $lang === 'fa' ? '' : ($lang === 'tr' ? 'tr.' : 'en.');
        $relative = route($prefix.'account.robot.order', ['offer' => self::OFFER] + $params, false);
        $url = 'https://console.servernet.cloud'.$relative;
        $origin = parse_url($url);
        self::assertTrue(is_array($origin) && !empty($origin['host']), 'Expected an absolute panel URL.');
        $this->flushSession();
        $this->assertGuest('customer');

        // No SQL executes, even if a global middleware normally records visits.
        DB::connection()->pretend(function () use ($url, $origin, $lang, $login, $params, $valid) {
            $r = $this->get($url, ['Accept' => 'text/html', 'Accept-Language' => 'en']);
            self::assertTrue($r->getStatusCode() === 302, $lang.' guest redirect status');
            $redirect = parse_url((string) $r->headers->get('Location'));
            $intended = parse_url((string) session('url.intended'));
            foreach ([$redirect, $intended] as $u) {
                // Use booleans so a failing assertion cannot dump a URL or session.
                self::assertTrue(is_array($u) && ($u['host'] ?? null) === $origin['host']
                    && ($u['scheme'] ?? null) === $origin['scheme']
                    && ($u['port'] ?? null) === ($origin['port'] ?? null)
                    && !isset($u['user']) && !isset($u['pass']) && !isset($u['fragment']),
                    $lang.' panel origin');
            }
            $target = ($redirect['path'] ?? '').(isset($redirect['query']) ? '?'.$redirect['query'] : '');
            self::assertTrue($target === $login, $lang.' login path and language');
            self::assertTrue(($intended['path'] ?? null) === $origin['path'], $lang.' original order path');
            parse_str($intended['query'] ?? '', $saved);
            self::assertTrue($saved === $params || (!$valid && $saved === []), $lang.' intended query');
        });
        self::assertTrue(Http::recorded()->isEmpty(), 'Unexpected HTTP call during guest routing.');
    }

    public function test_guest_order_get_preserves_the_offer_and_selects_the_correct_login(): void
    {
        foreach (['fa', 'en', 'tr', 'ru', 'fr', 'ar', 'az'] as $lang) {
            $login = match ($lang) {
                'fa' => '/login', 'tr' => '/tr/login',
                default => '/en/login?panel_lang='.$lang,
            };
            $this->checkGuest($lang, ['panel_lang' => $lang], $login, true);
        }
    }

    public function test_only_supported_scalar_language_values_reach_the_login_url(): void
    {
        foreach (['de', 'fr-extra', 'https://example.invalid/', '//example.invalid', 'ru&next=/other', ['fr']] as $value) {
            $this->checkGuest('en', ['panel_lang' => $value], '/en/login', false);
        }
        $this->checkGuest('en', [], '/en/login', false);
    }
}
