<?php

namespace Tests\Feature;

use App\Models\Customer;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AccountLanguageTest extends TestCase
{
    use RefreshDatabase;

    public function test_customer_can_switch_and_keep_the_display_locale(): void
    {
        $this->withoutExceptionHandling();
        $customer = Customer::create(['email' => 'locale@example.test', 'phone' => '09123456789',
            'password' => 'test-only', 'status' => 'active', 'locale' => 'fa']);
        $this->actingAs($customer, 'customer');
        $home = $this->get('/account')->assertOk()
            ->assertDontSee('class="pnl-me"', false)
            ->assertSee('class="pnl-nav"', false)
            ->assertSee('id="pnl-close"', false)
            ->assertSee('class="dash-h"', false);
        foreach (['az', 'ru', 'fr', 'ar'] as $lang) {
            $this->assertSame(2, substr_count($home->getContent(), 'panel_lang='.$lang));
            $dir = $lang === 'ar' ? 'rtl' : 'ltr';
            foreach (['?panel_lang='.$lang, '', '/profile', '/invoices', '/tickets', '/servers', '/hosting', '/domains', '/topup', '/security'] as $suffix) {
                $r = $this->get('/en/account'.$suffix);
                $this->assertSame(200, $r->status(), $lang.$suffix);
                $r->assertSee('<html lang="'.$lang.'" dir="'.$dir.'">', false)
                    ->assertSee('aria-current="page"', false)
                    ->assertSee('/en/account/profile', false)
                    ->assertSee(__('ui.nav_dash', [], $lang));
                if ($suffix === '') {
                    $r->assertSee(__('ui.pnl_dash_hi', [], $lang));
                    $this->assertSame(__('activity.summary_other', [], $lang),
                        \App\Support\CustomerMessage::activity('private text', 'unknown'));
                    $this->assertStringContainsString('/en/logout', $r->getContent());
                    $this->assertStringContainsString('/en/account', console_lroute('account.home'));
                }
            }
        }
        $this->get('/en/account?panel_lang=en')->assertOk()->assertSee('<html lang="en"', false);
        $this->get('/en/account?panel_lang=invalid')->assertOk()->assertSee('<html lang="en"', false);
        $this->get('/tr/account')->assertOk()->assertSee('<html lang="tr"', false);
        $this->get('/account')->assertOk()->assertSee('<html lang="fa"', false);
        $this->assertSame('fa', $customer->fresh()->locale);
    }

    public function test_anonymous_account_is_still_protected(): void
    {
        $this->get('/en/account?panel_lang=fr')->assertRedirect();
    }
}
