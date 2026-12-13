<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

final class ReceptionDeskGateTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        DB::table('reception_access_settings')->where('id', 1)->update(['password_hash' => Hash::make('26015734')]);
    }

    public function test_friendly_url_redirects_to_console(): void
    {
        $this->get('/reception/')->assertRedirect('https://console.servernet.cloud/admin/reception/login');
    }

    public function test_reception_uses_its_own_host_only_cookie(): void
    {
        $this->get('https://console.servernet.cloud/admin/reception/login')->assertOk()
            ->assertCookie('__Host-servernet_reception')
            ->assertCookieExpired('sn_reception_flow')
            ->assertCookieMissing('__Host-servernet_session');
    }

    public function test_gate_does_not_expose_admin_navigation_to_a_signed_in_receptionist(): void
    {
        $this->actingAs(User::factory()->create(['role' => 'receptionist']), 'web');
        $this->get('/admin/reception')->assertRedirect('/admin/reception/login');
        $this->get('/admin/reception/login')->assertOk()->assertSee('رمز میز پذیرش')->assertDontSee('/admin/customers');
        $this->getJson('/admin/reception/poll')->assertUnauthorized();
        $this->from('/admin/reception/login')->post('/admin/reception/gate', ['pin' => 'incorrect'])
            ->assertSessionHasErrors('pin')->assertSessionMissing('reception.gate_version');
    }

    public function test_pin_change_revokes_older_sessions_and_accepts_persian_digit_input(): void
    {
        $this->post('/admin/reception/gate', ['pin' => '۲۶۰۱۵۷۳۴'])
            ->assertRedirect('/admin/reception')->assertSessionHas('reception.gate_version');
        $version = session('reception.gate_version');
        $this->get('/admin/reception/login')->assertRedirect('/admin/reception');
        $this->assertGuest('web');
        $this->postJson('/admin/reception/security/pin', [
            'current_pin' => '26015734', 'new_pin' => '987654', 'new_pin_confirmation' => '987654',
        ])->assertOk();
        $this->assertTrue(Hash::check('987654', DB::table('reception_access_settings')->where('id', 1)->value('password_hash')));
        $this->get('/admin/reception')->assertOk();
        $this->withSession(['reception.gate_version' => $version])->getJson('/admin/reception/poll')->assertUnauthorized();
        $this->post('/admin/reception/gate', ['pin' => '26015734'])->assertSessionHasErrors('pin');
        $this->post('/admin/reception/gate', ['pin' => '987654'])->assertRedirect('/admin/reception');
        $this->get('/admin/reception')->assertOk();
    }

    public function test_pin_only_session_is_scoped_to_the_desk_and_ends_on_logout(): void
    {
        $this->get('/admin/reception')->assertRedirect('/admin/reception/login');
        $this->get('/admin/reception/login')->assertOk()->assertSee('desk-pin')
            ->assertDontSee('name="email"', false)->assertDontSee('OTP');
        $this->getJson('/admin/reception/history')->assertUnauthorized();
        $this->getJson('/admin/reception/call/1/recording')->assertUnauthorized();
        $this->postJson('/admin/reception/araz', ['question' => 'سؤال'])->assertUnauthorized();
        $this->post('/admin/reception/gate', ['pin' => '۲۶۰۱۵۷۳۴'])->assertRedirect('/admin/reception');
        $this->get('/admin/reception')->assertOk()->assertSee('میز پذیرش تلفنی')
            ->assertSee('/admin/reception/logout')->assertDontSee('name="email"', false);
        $this->assertGuest('web');
        $this->getJson('/admin/reception/poll')->assertOk();
        $this->get('/admin')->assertRedirect('/admin/login');
        $this->get('/admin/customers')->assertRedirect('/admin/login');
        $this->post('/admin/reception/logout')->assertRedirect('/admin/reception/login')
            ->assertSessionMissing('reception.gate_version');
        $this->getJson('/admin/reception/poll')->assertUnauthorized();
        $this->get('/admin/reception')->assertRedirect('/admin/reception/login');
    }
}
