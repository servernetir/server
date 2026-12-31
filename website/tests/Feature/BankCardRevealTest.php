<?php

namespace Tests\Feature;

use App\Models\ActivityLog;
use App\Models\BankAccount;
use App\Models\Customer;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class BankCardRevealTest extends TestCase
{
    use RefreshDatabase;

    private const PAN = '6037997512345678';

    private function fixtures(): array
    {
        $customer = Customer::create(['code' => 'SN-CARD', 'email' => 'card@example.test', 'phone' => '09120000003', 'password' => bcrypt('x'), 'status' => 'active', 'locale' => 'fa']);
        $account = BankAccount::create(['customer_id' => $customer->id, 'card_bin' => '603799', 'card_last4' => '5678', 'card_number_enc' => self::PAN, 'status' => 'verified']);

        return [$customer, $account];
    }

    private function user(string $role): User
    {
        return User::create(['name' => $role, 'email' => $role.random_int(1, 9999).'@x.test', 'password' => bcrypt('x'), 'role' => $role]);
    }

    public function test_initial_admin_page_contains_only_masked_card(): void
    {
        [$c] = $this->fixtures();
        $html = $this->actingAs($this->user('admin'))->get('/admin/customers/'.$c->id)->assertOk()->getContent();
        $this->assertStringNotContainsString(self::PAN, $html);
        $this->assertStringContainsString('603799 **** **** 5678', $html);
    }

    public function test_only_admin_can_explicitly_reveal_and_access_is_audited_without_pan(): void
    {
        [$c,$a] = $this->fixtures();
        $url = "/admin/customers/{$c->id}/bank-accounts/{$a->id}/reveal";
        $this->actingAs($this->user('support'))->postJson($url)->assertForbidden();
        $response = $this->actingAs($this->user('admin'))->postJson($url)->assertOk();
        $this->assertStringContainsString('no-store', (string) $response->headers->get('Cache-Control'));
        $this->assertStringContainsString('private', (string) $response->headers->get('Cache-Control'));
        $this->assertStringContainsString(self::PAN, str_replace(' ', '', $response->getContent()));
        $log = ActivityLog::where('action', 'bank_card_revealed')->firstOrFail();
        $this->assertStringNotContainsString(self::PAN, $log->description);
    }

    public function test_reveal_rejects_cross_customer_idor(): void
    {
        [$c,$a] = $this->fixtures();
        $other = Customer::create(['code' => 'SN-OTHER', 'email' => 'other@example.test', 'phone' => '09120000004', 'password' => bcrypt('x'), 'status' => 'active', 'locale' => 'fa']);
        $this->actingAs($this->user('admin'))->postJson("/admin/customers/{$other->id}/bank-accounts/{$a->id}/reveal")->assertNotFound();
    }

    private function identity(Customer $c, string $value = '0012345678'): void
    {
        \App\Models\IdentityVerification::create([
            'customer_id' => $c->id, 'national_id_enc' => \Illuminate\Support\Facades\Crypt::encryptString($value),
            'national_id_hash' => hash('sha256', (string) $c->id), 'birth_date' => '1370-01-01',
            'mobile' => $c->phone, 'shahkar_matched' => true, 'status' => 'verified', 'provider' => 'zohal',
        ]);
    }

    private function owner(): User
    {
        $owner = $this->user('admin');
        \App\Models\Setting::put('mcp_admin_owner_user_id', (string) $owner->id);
        return $owner;
    }

    public function test_owner_can_request_id_once_without_flash_or_initial_disclosure(): void
    {
        [$c] = $this->fixtures();
        $this->identity($c);
        $url = "/admin/customers/{$c->id}/national-id/reveal";
        $this->actingAs($this->owner())->get("/admin/customers/{$c->id}")->assertOk()
            ->assertSee($url, false)->assertSee('data-owner-identity', false)->assertDontSee('نمایش کد ملی')->assertSee('نمایش شماره کارت')
            ->assertDontSee('0012345678')->assertDontSee(self::PAN)->assertDontSee('/reveal-card');
        $this->post($url)->assertStatus(406);
        $res = $this->postJson($url)->assertOk()->assertExactJson(['value'=>'0012345678'])->assertSessionMissing('ok');
        $this->assertStringContainsString('no-store', $res->headers->get('Cache-Control'));
        $row = ActivityLog::where('action','national_id_revealed')->sole();
        $this->assertSame((int) $c->id, (int) $row->customer_id);
        $this->assertStringNotContainsString('0012345678', $row->description);
    }

    public function test_only_owner_can_request_id_and_only_admin_can_see_card_action(): void
    {
        [$c] = $this->fixtures();
        $this->identity($c);
        $this->owner();
        $page = "/admin/customers/{$c->id}";
        $url = $page.'/national-id/reveal';
        $this->postJson($url)->assertRedirect('/admin/login')->assertDontSee('0012345678');
        foreach (['admin','support','author'] as $role) {
            $this->actingAs($this->user($role))->postJson($url)->assertForbidden();
            if ($role === 'author') continue;
            $res = $this->get($page)->assertOk()->assertDontSee($url, false)->assertDontSee('0012345678');
            if ($role === 'support') $res->assertDontSee('نمایش شماره کارت');
            else $res->assertSee('نمایش شماره کارت');
        }
        $this->assertDatabaseMissing('activity_logs', ['action'=>'national_id_revealed']);
    }

    public function test_missing_invalid_or_unreadable_data_stays_private(): void
    {
        [$c,$a] = $this->fixtures();
        $url = "/admin/customers/{$c->id}/national-id/reveal";
        $this->actingAs($this->owner())->postJson($url)->assertNotFound();
        $this->identity($c, 'invalid');
        $this->postJson($url)->assertNotFound()->assertDontSee('invalid');
        $c->identityVerification()->update(['national_id_enc'=>'broken']);
        $this->postJson($url)->assertNotFound()->assertDontSee('broken');
        $a->update(['card_number_enc'=>null]);
        $this->postJson("/admin/customers/{$c->id}/bank-accounts/{$a->id}/reveal")->assertNotFound();
        $this->get("/admin/customers/{$c->id}")->assertOk()->assertSee('شمارهٔ کامل ذخیره نشده است')->assertDontSee('نمایش شماره کارت');
        $this->assertDatabaseMissing('activity_logs', ['action'=>'national_id_revealed']);
        $this->assertDatabaseMissing('activity_logs', ['action'=>'bank_card_revealed']);
    }

    public function test_empty_bank_section_explains_the_payment_mask(): void
    {
        [$c, $a] = $this->fixtures();
        $a->delete();
        $this->actingAs($this->owner())->get("/admin/customers/{$c->id}")->assertOk()
            ->assertSee('این مشتری کارت بانکی ثبت نکرده است')->assertDontSee('نمایش شماره کارت');
    }

    public function test_id_and_both_card_urls_share_a_rate_limit(): void
    {
        [$c,$a] = $this->fixtures();
        $this->identity($c);
        $this->actingAs($this->owner());
        $page = "/admin/customers/{$c->id}";
        $paths = ["/bank/{$a->id}/reveal-card","/bank-accounts/{$a->id}/reveal",'/national-id/reveal'];
        for ($i=0; $i<10; $i++) $this->postJson($page.$paths[$i%3])->assertOk();
        $this->postJson($page.$paths[0])->assertStatus(429)->assertDontSee(self::PAN);
    }

    public function test_cancelled_audit_prevents_disclosure(): void
    {
        [$c] = $this->fixtures();
        $this->identity($c);
        $this->actingAs($this->owner());
        ActivityLog::creating(fn () => false);
        $this->postJson("/admin/customers/{$c->id}/national-id/reveal")->assertStatus(503)->assertDontSee('0012345678');
    }

}
