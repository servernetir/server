<?php

namespace Tests\Feature;

use App\Models\Customer;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AuthLanguageTest extends TestCase
{
    use RefreshDatabase;

    public function test_guest_navigation_and_account_handoff(): void
    {
        $this->withoutExceptionHandling();
        config(['international-market.enabled_locales' => 'ru,az,fr,ar',
            'international-market.shared_home_locales' => ['ru','az','fr','ar']]);
        foreach (['ru','az','ar','fr','en','tr','fa'] as $lang) {
            $prefix = match ($lang) {'fa'=>'','tr'=>'/tr',default=>'/en'};
            $query = $prefix === '/en' ? '?panel_lang='.$lang : '';
            $home = $this->get($lang === 'fa' ? '/' : '/'.$lang)->assertOk();
            $home->assertSee('console.servernet.cloud'.$prefix.'/login'.$query, false);
            foreach (['login'.$query, 'register', 'login'] as $page) {
                $r = $this->get($prefix.'/'.$page)->assertOk();
                $r->assertSee('<html lang="'.$lang.'" dir="'.($lang==='ar'||$lang==='fa'?'rtl':'ltr').'"', false);
                foreach (['ru','fr','ar','az','en'] as $target) {
                    $r->assertSee('/en/'.explode('?', $page)[0].'?panel_lang='.$target, false);
                }
                if (str_starts_with($page, 'login')) {
                    $r->assertSee(__('ui.auth_login_title', [], $lang));
                }
            }
        }
        $this->get('/en/login?panel_lang=ru&token=do-not-copy')->assertOk()->assertDontSee('panel_lang=ar&token');
        $customer = Customer::create(['email'=>'locale@example.test', 'phone'=>'09123456789',
            'password'=>'test-only', 'status'=>'active', 'locale'=>'fa']);
        $this->actingAs($customer, 'customer');
        $this->get('/en/account')->assertOk()->assertSee('<html lang="ru"',false);
        $this->get('/en/login?panel_lang=fr')->assertRedirect(route('en.account.home'));
        $this->get('/en/account/profile')->assertOk()->assertSee('<html lang="fr"',false);
    }
}
