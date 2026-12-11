<?php
namespace Tests\Feature;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;
final class ReceptionDeskGateTest extends TestCase {
 use RefreshDatabase;
 public function test_friendly_url_redirects_to_console(): void {$this->get('/reception/')->assertRedirect('https://console.servernet.cloud/admin/reception/login');}
 public function test_pin_gates_login_and_can_be_changed(): void {
  $this->get('/admin/reception/login')->assertOk()->assertSee('رمز میز پذیرش');
  $this->post('/admin/reception/gate',['pin'=>'141414'])->assertRedirect('/admin/reception/login')->assertSessionHas('reception.gate_passed_at');
  $user=User::factory()->create(['role'=>'receptionist']);
  $this->withSession(['reception.gate_passed_at'=>now()->timestamp])->actingAs($user,'web');
  $this->postJson('/admin/reception/security/pin',['current_pin'=>'141414','new_pin'=>'987654','new_pin_confirmation'=>'987654'])->assertOk();
  $hash=DB::table('reception_access_settings')->where('id',1)->value('password_hash');
  $this->assertTrue(Hash::check('987654',$hash));
 }
}