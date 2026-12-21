<?php

namespace Tests\Feature;

use App\Models\User;
use App\Support\VisitorLanguage;
use Illuminate\Foundation\Testing\RefreshDatabase;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class VisitorLanguageAdminTest extends TestCase
{
    use RefreshDatabase;

    private const PATH = '/admin/settings/languages';

    private function form(): array
    {
        return [
            'intent' => 'save',
            'enabled' => '1',
            'fallback' => 'en',
            'countries' => [
                'fa' => 'IR', 'tr' => 'TR', 'en' => '', 'az' => 'AZ',
                'ar' => 'AE، sa, QA', 'fr' => 'FR BE', 'ru' => 'RU',
            ],
            'exceptions' => "203.0.113.7\r\n198.51.100.128/25\n2001:db8:1::/64",
        ];
    }

    public function test_guests_cannot_read_or_change_rules(): void
    {
        $before = VisitorLanguage::settings();
        $this->get(self::PATH)->assertRedirect(route('admin.login'));
        $this->post(self::PATH, $this->form())->assertRedirect(route('admin.login'));
        $this->assertSame($before, VisitorLanguage::settings());
    }

    public function test_support_cannot_view_simulate_or_change_rules(): void
    {
        $before = VisitorLanguage::settings();
        $this->actingAs(User::factory()->create(['role' => 'support']));
        $this->get(self::PATH)->assertForbidden();
        $this->post(self::PATH, ['intent' => 'simulate'] + $this->form())->assertForbidden();
        $this->post(self::PATH, $this->form())->assertForbidden();
        $this->assertSame($before, VisitorLanguage::settings());
    }

    public function test_admin_form_is_private_and_contains_a_csrf_token_and_all_languages(): void
    {
        $this->actingAs(User::factory()->create(['role' => 'admin']));
        $response = $this->get(self::PATH)->assertOk()->assertViewIs('admin.language-policy')
            ->assertSee('name="_token"', false)->assertSee('name="exceptions"', false)
            ->assertSee('value="simulate"', false)->assertSee('value="save"', false);
        $this->assertNull($response->viewData('preview'));
        $this->assertTrue($response->headers->hasCacheControlDirective('no-store'));
        $this->assertTrue($response->headers->hasCacheControlDirective('private'));
        foreach (array_keys($this->form()['countries']) as $language) {
            $response->assertSee('name="countries['.$language.']"', false);
        }
    }

    public function test_preview_uses_unsaved_rules_without_persisting_or_flashing_addresses(): void
    {
        $this->actingAs(User::factory()->create(['role' => 'admin']));
        $before = VisitorLanguage::settings();
        $form = ['intent' => 'simulate', 'fallback' => 'ru'] + $this->form();
        foreach ([
            ['203.0.113.7', 'DE', '', 'fa'],
            ['203.0.113.7', 'DE', 'tr', 'tr'],
            ['203.0.113.7', '', '', 'fa'],
            ['203.0.113.8', 'DE', '', 'ru'],
            ['198.51.100.127', 'DE', '', 'ru'],
            ['198.51.100.128', 'DE', '', 'fa'],
            ['198.51.100.255', 'DE', '', 'fa'],
            ['2001:db8:1::f', 'DE', '', 'fa'],
            ['2001:db8:1:1::f', 'DE', '', 'ru'],
            ['', 'be', '', 'fr'],
            ['', 'IR', 'en', 'en'],
            ['', '', '', 'ru'],
        ] as [$ip, $country, $preference, $language]) {
            $result = $this->post(self::PATH, $form + [
                'sample_ip' => $ip, 'sample_country' => $country, 'preference' => $preference,
            ])->assertOk()->assertViewHas('preview', $language)->assertSessionMissing('_old_input.exceptions');
            $this->assertTrue($result->headers->hasCacheControlDirective('no-store'));
            $this->assertSame($before, VisitorLanguage::settings());
        }
    }

    public function test_saving_normalizes_the_rules_and_allows_clearing_exceptions_and_disabling(): void
    {
        $this->actingAs(User::factory()->create(['role' => 'admin']));
        $this->post(self::PATH, $this->form() + ['sample_ip' => '192.0.2.10', 'preference' => 'ru'])
            ->assertRedirect(route('admin.languages'))->assertSessionHas('ok');
        $settings = VisitorLanguage::settings();
        $this->assertTrue($settings['enabled']);
        $this->assertSame('en', $settings['fallback']);
        $this->assertEquals([
            'IR' => 'fa', 'TR' => 'tr', 'AZ' => 'az', 'AE' => 'ar', 'SA' => 'ar',
            'QA' => 'ar', 'FR' => 'fr', 'BE' => 'fr', 'RU' => 'ru',
        ], $settings['countries']);
        $this->assertEquals([
            '203.0.113.7' => 'fa', '198.51.100.128/25' => 'fa', '2001:db8:1::/64' => 'fa',
        ], $settings['exceptions']);
        $this->assertArrayNotHasKey('sample_ip', $settings);
        $this->assertArrayNotHasKey('preference', $settings);
        $this->get(self::PATH)->assertOk()->assertSee('198.51.100.128/25');
        $this->post(self::PATH, ['enabled' => '0', 'exceptions' => ''] + $this->form())
            ->assertRedirect(route('admin.languages'));
        $this->assertFalse(VisitorLanguage::settings()['enabled']);
        $this->assertSame([], VisitorLanguage::settings()['exceptions']);
    }

    public static function invalidForms(): iterable
    {
        yield 'unknown language' => [['fallback' => 'de']];
        yield 'Persian worldwide' => [['fallback' => 'fa']];
        yield 'missing Iran' => [['countries' => ['fa' => '']]];
        yield 'whole of Germany in Persian' => [['countries' => ['fa' => 'IR DE']]];
        yield 'duplicate assignment' => [['countries' => ['tr' => 'TR FR']]];
        yield 'unknown country' => [['countries' => ['tr' => 'ZZ']]];
        yield 'unknown form action' => [['intent' => 'publish']];
        yield 'invalid IPv4' => [['exceptions' => '203.0.113.256']];
        yield 'IPv4 too broad' => [['exceptions' => '198.51.100.0/23']];
        yield 'IPv6 too broad' => [['exceptions' => '2001:db8::/32']];
        yield 'host bits set' => [['exceptions' => '203.0.113.7/24']];
        yield 'invalid prefix' => [['exceptions' => '2001:db8::/129']];
        yield 'duplicate normalized address' => [['exceptions' => "203.0.113.1\n203.0.113.1/32"]];
        yield 'invalid simulation' => [['intent' => 'simulate', 'sample_country' => 'ZZ']];
        yield 'invalid sample IP' => [['intent' => 'simulate', 'sample_ip' => 'xyz']];
    }

    #[DataProvider('invalidForms')]
    public function test_invalid_rules_leave_settings_untouched(array $changes): void
    {
        $this->actingAs(User::factory()->create(['role' => 'admin']));
        $before = VisitorLanguage::settings();
        $this->post(self::PATH, array_replace_recursive($this->form(), $changes))
            ->assertUnprocessable()->assertViewHas('problem', static fn ($value) => filled($value))
            ->assertSessionMissing('_old_input.exceptions');
        $this->assertSame($before, VisitorLanguage::settings());
    }
}
