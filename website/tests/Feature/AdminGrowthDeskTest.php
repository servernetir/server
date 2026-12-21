<?php

namespace Tests\Feature;

use App\Models\Customer;
use App\Models\PhoneCall;
use App\Models\ReceptionCallNote;
use App\Models\User;
use App\Services\Growth\HermesSupervisor;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Str;
use Tests\TestCase;

final class AdminGrowthDeskTest extends TestCase
{
    use RefreshDatabase;

    private function fixture(): array
    {
        config(['reception.extensions' => ['71000001'], 'services.cloud_phone.token' => 'fake']);
        $customer = Customer::create(['phone' => '09142223343', 'email' => 'caller@example.test', 'password' => 'test-only-password']);
        $call = PhoneCall::create([
            'call_reference_id' => 'private-ref', 'direction' => 'incoming', 'caller_number' => $customer->phone,
            'callee_extension' => '71000001', 'customer_id' => $customer->id, 'match_confidence' => 'exact',
            'started_at' => now()->subMinutes(4), 'ended_at' => now(), 'answered' => true,
            'recording_id' => (string) Str::uuid(),
        ]);
        ReceptionCallNote::create(['call_reference_id' => 'private-ref', 'version' => 1,
            'summary' => 'Private desk message <b>', 'caller_name' => 'Fixture']);
        return [$customer, $call];
    }

    public function test_admin_loads_a_note_only_on_demand_and_streams_via_the_scoped_route(): void
    {
        Http::fake([
            '*/RecordUrlList*' => Http::response(['success' => true, 'url' => 'https://cdn.daftareshoma.com/example.mp3']),
            'https://cdn.daftareshoma.com/*' => Http::response('ID3', 206, ['Content-Type' => 'audio/mpeg',
                'Content-Range' => 'bytes 0-2/999', 'Content-Length' => '3']),
        ]);
        [$customer, $call] = $this->fixture();
        $this->actingAs(User::factory()->create(['role' => 'admin']));
        $this->get('/admin/customers/'.$customer->id)->assertOk()
            ->assertSee('/admin/calls/'.$call->id.'/desk?customer='.$customer->id, false)
            ->assertDontSee('Private desk message')->assertDontSee($call->recording_id);
        foreach (['notes', 'recorded', 'desk'] as $filter) {
            $this->get('/admin/calls?f='.$filter)->assertOk()->assertSee('جزئیات پذیرش')
                ->assertDontSee('Private desk message')->assertDontSee($call->recording_id);
        }
        $this->getJson('/admin/calls/'.$call->id.'/desk?customer='.$customer->id)
            ->assertOk()->assertJsonPath('note.summary', 'Private desk message <b>')
            ->assertJsonPath('recording','available')->assertDontSee($call->recording_id)
            ->assertHeader('Cache-Control', 'no-store, private');
        Http::assertNothingSent();
        $res = $this->get('/admin/calls/'.$call->id.'/audio?customer='.$customer->id, ['Range' => 'bytes=0-2']);
        $res->assertStatus(206)->assertHeader('Content-Range','bytes 0-2/999')->assertHeader('Cache-Control','no-store, private');
        $this->assertSame('ID3', $res->streamedContent());
    }

    public function test_ambiguous_stale_wrong_customer_wrong_line_and_other_roles_are_denied(): void
    {
        Http::fake();
        [$customer, $call] = $this->fixture();
        $base = '/admin/calls/'.$call->id;
        foreach (['author', 'support','receptionist'] as $role) {
            $this->actingAs(User::factory()->create(['role' => $role]));
            $this->getJson($base.'/desk')->assertForbidden();
            $this->getJson($base.'/audio')->assertForbidden();
            $this->get('/admin/ai-growth?tab=desk')->assertForbidden();
        }
        $this->actingAs(User::factory()->create(['role'=>'admin']));
        $this->getJson($base.'/desk?customer=9999')->assertNotFound();
        $call->update(['match_confidence'=>'local']);
        $this->getJson($base.'/audio?customer='.$customer->id)->assertNotFound();
        $call->update(['match_confidence'=>'exact','caller_number'=>'09121234567']);
        $this->getJson($base.'/desk?customer='.$customer->id)->assertNotFound();
        $call->update(['callee_extension'=>'71000002']);
        $this->getJson($base.'/desk')->assertNotFound();
        $this->getJson($base.'/audio')->assertNotFound();
        Http::assertNothingSent();
    }

    public function test_all_eight_modules_and_hourly_snapshot_share_the_same_desk(): void
    {
        config(['email-marketing.enabled'=>true]);
        Http::fake();
        $response = $this->actingAs(User::factory()->create(['role'=>'admin']))->get('/admin/ai-growth?tab=desk');
        $response->assertOk()->assertSee('اولویت‌های پیگیری')->assertSee('sn-work-grid', false);
        foreach (['ai-growth','posts?type=blog','posts?type=kb','comments','occasions','marketing','email-marketing','mail'] as $module) {
            $response->assertSee('/admin/'.$module,false);
        }
        $receipt = app(HermesSupervisor::class)->tick(true);
        $this->assertCount(8, $receipt['growth_desk']['counts']);
        $this->assertSame([], $receipt['executed_actions']);
        Http::assertNothingSent();
    }
}
