<?php

namespace Tests\Feature;

use App\Models\Customer;
use App\Providers\AppServiceProvider;
use App\Support\CustomerDisplayLocale;
use InvalidArgumentException;
use Tests\TestCase;

class CustomerDisplayLocaleTest extends TestCase
{
    public function test_only_explicit_supported_language_codes_become_preferences(): void
    {
        foreach (['fa', 'en', 'tr', 'ru', 'az'] as $locale) {
            $this->assertSame($locale, CustomerDisplayLocale::preference($locale));
        }
        $this->assertSame('az', CustomerDisplayLocale::preference(" AZ\t"));

        foreach ([null, false, 1, ['ru'], '', 'fr', 'ar', 'ru-RU', 'az-Latn-AZ', 'ru,en;q=0.8', '/ru', "ru\0"] as $input) {
            $this->assertNull(CustomerDisplayLocale::preference($input));
        }
    }

    public function test_display_copy_needs_explicit_review_and_complete_local_messages(): void
    {
        $translator = $this->app['translator'];
        $translator->setFallback('en');
        $translator->addLines(['customer-display-test.title' => 'Help', 'customer-display-test.body' => 'Read first'], 'en');
        $translator->addLines(['customer-display-test.title' => 'Помощь'], 'ru');
        $translator->addLines(['customer-display-test.title' => 'Kömək', 'customer-display-test.body' => 'Əvvəlcə oxuyun'], 'az');

        $keys = ['customer-display-test.title', 'customer-display-test.body'];
        $this->assertSame('Read first', $translator->get($keys[1], [], 'ru'));
        $this->assertSame('en', CustomerDisplayLocale::resolveForSurface('ru', 'en', ['ru', 'az'], $keys));
        $this->assertSame('en', CustomerDisplayLocale::resolveForSurface('az', 'en', ['ru'], $keys));
        $this->assertSame('en', CustomerDisplayLocale::resolveForSurface('az', 'en', ['az'], []));
        $this->assertSame('en', CustomerDisplayLocale::resolveForSurface('az', 'en', ['az'], ['']));
        $this->assertSame('az', CustomerDisplayLocale::resolveForSurface('az', 'en', ['ru', 'az'], $keys));
        $this->assertSame('ru', CustomerDisplayLocale::resolveForSurface('ru', 'en', ['ru'], [$keys[0]]));
    }

    public function test_display_preference_does_not_change_routes_ambient_locale_or_account_locale(): void
    {
        $this->app->setLocale('en');
        $customer = new Customer(['locale' => 'tr']);
        $this->app['translator']->addLines(['customer-display-test.title' => 'Помощь'], 'ru');

        $this->assertSame('ru', CustomerDisplayLocale::resolveForSurface('ru', $this->app->getLocale(), ['ru'], ['customer-display-test.title']));
        $this->assertSame('en', $this->app->getLocale());
        $this->assertSame('tr', $customer->locale);
        $this->assertSame(['fa' => '', 'en' => 'en.', 'tr' => 'tr.'], AppServiceProvider::LOCALES);

        $routes = $this->app['router']->getRoutes();
        foreach (['login', 'register', 'account.profile', 'account.cloud.store.place'] as $name) {
            $this->assertNotNull($routes->getByName('en.'.$name));
            $this->assertNull($routes->getByName('ru.'.$name));
            $this->assertNull($routes->getByName('az.'.$name));
        }
        $this->assertContains('auth:customer', $routes->getByName('en.account.profile')->gatherMiddleware());
        $this->assertSame(['POST'], $routes->getByName('en.account.cloud.store.place')->methods());

        $privateMarketRoutes = array_filter(
            array_map(static fn ($route) => $route->uri(), $routes->getRoutes()),
            static fn (string $uri) => preg_match('~^(?:ru|az)/(?:account|admin|login|logout|register|password|checkout|cart|payment)(?:/|$)~', $uri) === 1,
        );
        $this->assertSame([], $privateMarketRoutes);
    }

    public function test_display_locale_cannot_be_used_as_the_existing_route_locale(): void
    {
        $this->expectException(InvalidArgumentException::class);

        CustomerDisplayLocale::resolveForSurface('az', 'ru', ['ru', 'az'], ['customer-display-test.title']);
    }

    public function test_panel_copy_preserves_english_keys_placeholders_and_seller_identity(): void
    {
        $translator = $this->app['translator'];
        $source = $translator->get('panel', [], 'en', fallback: false);
        $this->assertIsArray($source);
        $placeholders = static function (string $message): array {
            preg_match_all('~(?<![a-z0-9_]):[a-z][a-z0-9_]*~i', $message, $tokens);
            sort($tokens[0]);

            return $tokens[0];
        };

        foreach (['ru', 'az'] as $locale) {
            $copy = $translator->get('panel', [], $locale, fallback: false);
            $this->assertIsArray($copy);
            $this->assertSame(array_keys($source), array_keys($copy));
            $this->assertSame($source['seller_legal_name'], $copy['seller_legal_name']);
            $this->assertSame($source['seller_street'], $copy['seller_street']);
            $this->assertNotSame($source['sample_hello'], $copy['sample_hello']);
            foreach ($source as $key => $message) {
                $this->assertIsString($copy[$key]);
                $this->assertNotSame('', trim($copy[$key]));
                $this->assertSame($placeholders($message), $placeholders($copy[$key]), $locale.'.panel.'.$key);
            }
        }
    }
}
