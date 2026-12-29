<?php

namespace Tests\Feature;

use App\Http\Controllers\RobotAuctionController;
use App\Services\Cloud\CloudPricing;
use App\Services\Cloud\HetznerRobotClient;
use App\Services\Cloud\RobotAuction;
use App\Services\Cloud\RobotCpuOrders;
use App\Services\Finance\Wallet;
use App\Support\RobotAuctionCopy;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Blade;
use Illuminate\Support\Facades\Http;
use Illuminate\Validation\ValidationException;
use Tests\TestCase;

/**
 * No customer, order, invoice, supplier credential or real HTTP request.
 * Match the production router without running any payment or account middleware.
 */
final class RobotAuctionPagesTest extends TestCase
{
    private const LANGUAGES = ['fa', 'en', 'tr', 'az', 'ru', 'fr', 'ar'];
    private const OFFER = 'ac093deb9934d171ace24af1234b5678';

    protected function setUp(): void
    {
        parent::setUp();
        config(['cache.default' => 'array', 'session.driver' => 'array']);
        Http::preventStrayRequests();
        Http::fake();
        // Keep the staging environment's global header, account and analytics
        // composers out of these fixtures. This application ends with the test.
        $this->app['events']->forget('composing: *');
        $this->app->instance(CloudPricing::class, new class extends CloudPricing {
            public function eurToToman(): int { return 100000; }
        });
        $this->app->instance(HetznerRobotClient::class, new class extends HetznerRobotClient {
            public function isConfigured(): bool { return false; }
            public function auctionRead(string $path): ?array
            {
                throw new \LogicException('The auction view must not contact a supplier.');
            }
        });
    }

    private function source(string $view): string
    {
        $path = resource_path('views/'.str_replace('.', '/', $view).'.blade.php');
        self::assertFileExists($path);
        return (string) file_get_contents($path);
    }

    private function content(string $view, array $fixtures): string
    {
        // Render the actual child markup. Do not initialize the production
        // shell, session-backed header or tracking scripts in the test.
        $source = str_replace(
            ["@extends('layouts.site')", "@section('content')", '@endsection'],
            '',
            $this->source($view)
        );
        // Inline components memoize their source path within a PHP process.
        // Use a distinct template name because each generated view is deleted.
        static $sequence = 0;
        return Blade::render('{{-- isolated-'.(++$sequence).' --}}'.$source, $fixtures, true);
    }

    public function test_all_changed_views_compile_to_parseable_php(): void
    {
        foreach (['dedicated-auction', 'robot-confirm', 'partials.robot-auction-teaser',
            'pages.hosting', 'partials.server-menu'] as $name) {
            $php = app('blade.compiler')->compileString($this->source($name));
            self::assertNotEmpty(token_get_all($php, TOKEN_PARSE), $name);
            self::assertStringNotContainsString('@json($market)', $php);
        }
        Http::assertNothingSent();
    }

    private function checkoutRoute(string $lang, string $method): string
    {
        $prefix = $lang === 'fa' ? '' : ($lang === 'tr' ? 'tr.' : 'en.');
        return $prefix.'account.robot.'.($method === 'GET' ? 'order' : 'place');
    }

    public function test_public_and_private_routes_resolve_without_generic_catalog_shadowing(): void
    {
        $routes = $this->app['router']->getRoutes();
        foreach (self::LANGUAGES as $lang) {
            $slug = ($lang === 'fa' ? '' : '/'.$lang).'/dedicated/auction';
            $name = ($lang === 'fa' ? '' : $lang.'.').'dedicated.auction';
            self::assertSame($slug, route($name, [], false));
            foreach (['', '?feed=1'] as $query) {
                $route = $routes->match(Request::create($slug.$query, 'GET'));
                self::assertSame($name, $route->getName());
                self::assertSame(RobotAuctionController::class.'@index', $route->getActionName());
                self::assertContains('locale:'.$lang, $route->middleware());
            }
            foreach (['GET' => 'confirm', 'POST' => 'place'] as $method => $action) {
                $name = $this->checkoutRoute($lang, $method);
                $uri = route($name, ['offer' => self::OFFER, 'panel_lang' => $lang], false);
                self::assertStringContainsString('/account/robot-order/'.self::OFFER, $uri);
                self::assertStringContainsString('panel_lang='.$lang, $uri);
                $route = $routes->match(Request::create($uri, $method));
                self::assertSame($name, $route->getName());
                self::assertSame($action, $route->getActionMethod());
                self::assertSame(RobotAuctionController::class.'@'.$action, $route->getActionName());
                self::assertSame(self::OFFER, $route->parameter('offer'));
                self::assertContains('auth:customer', $route->middleware());
                self::assertFalse($route->matches(Request::create(str_replace(self::OFFER, 'market-9999', $uri), $method)));
            }
        }
        Http::assertNothingSent();
    }

    public function test_empty_feed_fails_closed_in_all_languages_without_contacting_supplier(): void
    {
        foreach (self::LANGUAGES as $lang) {
            app()->setLocale($lang);
            $path = ($lang === 'fa' ? '' : '/'.$lang).'/dedicated/auction?feed=1';
            $request = Request::create($path, 'GET');
            $route = $this->app['router']->getRoutes()->match($request);
            $request->setRouteResolver(static fn () => $route);
            $response = app(RobotAuctionController::class)->index($request, app(RobotAuction::class));
            self::assertSame(200, $response->getStatusCode());
            self::assertTrue($response->headers->hasCacheControlDirective('no-store'));
            self::assertSame('noindex', $response->headers->get('X-Robots-Tag'));
            $feed = json_decode($response->getContent(), true, 512, JSON_THROW_ON_ERROR);
            self::assertSame([], $feed['offers']);
            self::assertFalse($feed['live']);
            self::assertSame($lang === 'fa' ? 'IRT' : 'EUR', $feed['currency']);
            self::assertGreaterThan(0, $feed['now']);
            self::assertStringNotContainsString('provider_ref', $response->getContent());
            $view = $this->content('dedicated-auction', ['market' => $feed]);
            self::assertStringContainsString(RobotAuctionCopy::forLocale($lang)['stale'], $view);
            self::assertStringNotContainsString('<article class="sa-card">', $view);
            $teaser = $this->content('partials.robot-auction-teaser', ['marketCountry' => 'fi']);
            self::assertStringContainsString(str_replace('?feed=1', '?country=fi', $path), $teaser);
            self::assertStringNotContainsString('offer=', $teaser);
        }
        Http::assertNothingSent();
    }

    public function test_live_snapshot_renders_localized_prices_and_escapes_supplier_strings(): void
    {
        $titles = [];
        foreach (self::LANGUAGES as $lang) {
            app()->setLocale($lang);
            $labels = RobotAuctionCopy::forLocale($lang);
            $titles[] = $labels['title'];
            $prefix = $lang === 'fa' ? '' : '/'.$lang;
            $server = [
                'id' => self::OFFER, 'cpu' => 'Example </script><script>window.bad=1</script>',
                'cores' => 8, 'ram' => 64, 'disk' => '2 × 1 TB NVMe', 'type' => 'NVMe', 'ecc' => true,
                'country' => 'de', 'dc' => 'FSN1-DC3', 'price' => $lang === 'fa' ? 3500000 : 35,
                'setup' => 0, 'next' => time()+600, 'since' => time()-60, 'history' => [],
                'url' => route($this->checkoutRoute($lang, 'GET'), ['offer' => self::OFFER]),
            ];
            $market = ['live' => true, 'now' => time(), 'updated' => time(), 'offers' => [$server],
                'currency' => $lang === 'fa' ? 'IRT' : 'EUR'];
            $html = $this->content('dedicated-auction', compact('market'));
            self::assertStringContainsString('<h1>'.e($labels['title']).'</h1>', $html);
            self::assertStringContainsString($prefix.'/dedicated/germany', $html);
            self::assertStringContainsString($prefix.'/dedicated/finland', $html);
            self::assertStringContainsString(e($server['cpu']), $html);
            self::assertStringNotContainsString($server['cpu'], $html);
            self::assertStringContainsString($lang === 'fa' ? fa_num('3,500,000').' تومان' : '€35.00', $html);
            self::assertStringContainsString('id="sa-compare"', $html);
            self::assertStringContainsString('id="sa-target"', $html);
            self::assertStringContainsString('setInterval(refresh,30000)', $html);
            self::assertStringContainsString('now() - market.updated < 90', $html);
        }
        self::assertCount(7, array_unique($titles));
        Http::assertNothingSent();
    }

    public function test_invalid_post_stops_at_validation_before_account_or_payment_access(): void
    {
        $controller = app(RobotAuctionController::class);
        $catalog = app(RobotAuction::class);
        $orders = new RobotCpuOrders(app(HetznerRobotClient::class));
        $wallet = $this->createMock(Wallet::class);
        $wallet->expects($this->never())->method('debit');
        $wallet->expects($this->never())->method('availableOf');
        $fields = ['token' => str_repeat('b', 48), 'image' => 'Debian 13 base', 'accepted' => '1'];
        foreach (['accepted' => '0', 'image' => '', 'token' => 'invalid'] as $field => $invalid) {
            $request = Request::create('/account/robot-order/'.self::OFFER, 'POST', [$field => $invalid] + $fields);
            $request->setUserResolver(static function () {
                throw new \LogicException('Invalid confirmation reached the account lookup.');
            });
            try {
                $controller->place($request, self::OFFER, $catalog, $orders, $wallet);
                self::fail('Invalid checkout data accepted: '.$field);
            } catch (ValidationException $e) {
                self::assertArrayHasKey($field, $e->errors());
            }
        }
        Http::assertNothingSent();
    }

    public function test_confirmation_requires_eligibility_funds_and_explicit_consent_in_seven_languages(): void
    {
        session()->regenerateToken();
        foreach (self::LANGUAGES as $lang) {
            app()->setLocale($lang);
            $data = [
                'quote' => ['cpu' => 'Example 8', 'cores' => 8, 'ram' => 64, 'disk' => '1 TB SSD',
                    'ecc' => true, 'dc' => 'HEL1', 'country' => 'fi', 'monthly_irt' => 3500000,
                    'setup_irt' => 200000, 'cost_eur_cents' => 12345, 'provider_ref' => 'market-9999'],
                'offer' => self::OFFER, 'images' => ['Debian 13 base', 'Rescue system'],
                'eligible' => true, 'tax' => 370000, 'total' => 4070000, 'balance' => 4070000,
                'token' => str_repeat('a', 48), 'action' => route($this->checkoutRoute($lang, 'POST'),
                    ['offer' => self::OFFER, 'panel_lang' => $lang]),
            ];
            $html = $this->content('robot-confirm', $data);
            self::assertStringContainsString('method="post" action="'.e($data['action']).'"', $html);
            foreach (['_token', 'token', 'image', 'accepted'] as $field) {
                self::assertStringContainsString('name="'.$field.'"', $html);
            }
            self::assertStringContainsString('name="accepted" required value="1"', $html);
            self::assertStringContainsString('name="token" value="'.$data['token'].'"', $html);
            self::assertStringNotContainsString('name="price"', $html);
            self::assertStringNotContainsString('market-9999', $html);
            self::assertStringNotContainsString('cost_eur_cents', $html);
            self::assertStringContainsString(cloud_price(3500000), $html);
            self::assertStringContainsString(cloud_price(200000), $html);
            self::assertStringContainsString(cloud_price(370000), $html);
            self::assertStringContainsString(cloud_price(4070000), $html);
            self::assertStringContainsString($lang === 'fa' ? fa_num('4,070,000').' تومان' : '4,070,000 IRT', $html);
            foreach ([['eligible' => false], ['balance' => 4069999], ['images' => []], ['token' => '']] as $reason) {
                $held = $this->content('robot-confirm', $reason + $data);
                self::assertStringContainsString('role="alert"', $held);
                self::assertStringNotContainsString('<form', $held);
                self::assertStringNotContainsString($data['token'], $held);
            }
        }
        Http::assertNothingSent();
    }
}
