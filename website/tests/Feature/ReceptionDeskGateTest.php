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

    public function test_friendly_url_redirects_to_console(): void
    {
        $this->get('/reception/')->assertRedirect('https://console.servernet.cloud/admin/reception/login');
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
        $this->post('/admin/reception/gate', ['pin' => '۱۴۱۴۱۴'])
            ->assertRedirect('/admin/reception/login')->assertSessionHas('reception.gate_version');
        $version = session('reception.gate_version');
        $this->get('/admin/reception/login')->assertOk()->assertSee('ورود به میز پذیرش سرورنت');
        $this->actingAs(User::factory()->create(['role' => 'receptionist']), 'web');
        $this->postJson('/admin/reception/security/pin', [
            'current_pin' => '141414', 'new_pin' => '987654', 'new_pin_confirmation' => '987654',
        ])->assertOk();
        $this->assertTrue(Hash::check('987654', DB::table('reception_access_settings')->where('id', 1)->value('password_hash')));
        $this->get('/admin/reception')->assertOk();
        $this->withSession(['reception.gate_version' => $version])->getJson('/admin/reception/poll')->assertUnauthorized();
        $this->post('/admin/reception/gate', ['pin' => '141414'])->assertSessionHasErrors('pin');
        $this->post('/admin/reception/gate', ['pin' => '987654'])->assertRedirect('/admin/reception/login');
        $this->get('/admin/reception')->assertOk();
    }
}
