<?php
namespace Tests\Feature;

use App\Models\{CalendarEvent, Customer, PhoneCall, ReceptionCallNote, User, Ticket, Post};
use App\Services\CloudPhone\CallTranscript;
use App\Services\Growth\{GoogleDiscovery, SearchConsoleClient, GrowthPulse};
use App\Services\Hermes\RelationshipHistory;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Str;
use Tests\TestCase;

final class RelationshipHistoryTest extends TestCase
{
    use RefreshDatabase;

    private function fixture(): array
    {
        Http::fake();
        config(['reception.extensions'=>['71000001']]);
        $customer=Customer::create(['phone'=>'09142223343','email'=>'client@example.test','password'=>'fake']);
        $call=PhoneCall::create(['call_reference_id'=>'ref-test','direction'=>'incoming','caller_number'=>$customer->phone,
            'callee_extension'=>'71000001','customer_id'=>$customer->id,'match_confidence'=>'exact',
            'started_at'=>now()->subMinutes(3),'ended_at'=>now(),'answered'=>true,'recording_id'=>(string)Str::uuid()]);
        ReceptionCallNote::create(['call_reference_id'=>'ref-test','version'=>1,'summary'=>'تماس مجدد برای پرداخت <script>test</script>']);
        $admin=User::factory()->create(['role'=>'admin']);
        return [$customer,$call,$admin];
    }

    public function test_private_timeline_and_calendar_deduplication(): void
    {
        [$c,$call,$admin]=$this->fixture();
        $path='/admin/customers/'.$c->id.'/history';
        $task=['day'=>now('Asia/Tehran')->toDateString(),'topic'=>'callback','owner'=>$admin->id];
        $this->actingAs(User::factory()->create(['role'=>'support']));
        $this->get($path)->assertForbidden();
        $this->post($path.'/tasks',$task)->assertForbidden();
        $this->postJson('/admin/calls/'.$call->id.'/transcript',['part'=>0,'accept'=>true])->assertForbidden();
        $this->actingAs($admin);
        $this->get($path)->assertOk()->assertHeader('Cache-Control','no-store, private')
            ->assertSee('درخواست تماس')->assertSee('مسئلهٔ مالی')->assertDontSee('<script>test',false)->assertDontSee($call->recording_id);
        $this->post($path.'/tasks',$task)->assertRedirect($path);
        $this->post($path.'/tasks',$task)->assertRedirect($path);
        $this->assertSame(1,CalendarEvent::where('type','task')->count());
        $this->get($path)->assertOk()->assertSee('تماس مجدد · مشتری');
        $this->postJson('/admin/calls/'.$call->id.'/transcript?customer=999',['part'=>0,'accept'=>true])->assertNotFound();
        $this->postJson('/admin/calls/'.$call->id.'/transcript',['part'=>0])->assertUnprocessable();
        $ticket=new Ticket(['customer_id'=>$c->id]); $ticket->customer_id=$c->id; $ticket->exists=true;
        $hints=app(RelationshipHistory::class)->ticketHints($ticket);
        $this->assertTrue($hints['unverified_recent_call_signals']['callback_requested']);
        $this->assertStringNotContainsString('script',json_encode($hints));
        $c->update(['phone'=>'09140000002']);
        $this->get($path)->assertOk()->assertDontSee('درخواست تماس');
        Http::assertNothingSent();
    }

    public function test_private_encrypted_transcript_and_ambiguous_request_are_never_sent_twice(): void
    {
        [$c,$row,$admin]=$this->fixture();
        $service=new class extends CallTranscript {
            public int $calls=0;
            public bool $fail=false;
            protected function decode(PhoneCall $row): string {return str_repeat('x',32000);}
            protected function request(string $pcm): callable {
                return function () {
                    ++$this->calls;
                    if ($this->fail) throw new \RuntimeException('timeout');
                    return ['sensitive-transcript-unit',0.0000075];
                };
            }
        };
        $this->app->instance(CallTranscript::class,$service);
        $url='/admin/calls/'.$row->id.'/transcript?customer='.$c->id;
        $this->actingAs($admin);
        for($i=0;$i<2;$i++) $this->postJson($url,['part'=>0,'accept'=>true])->assertOk()->assertJsonPath('done',true);
        $this->assertSame(1,$service->calls);
        $this->assertSame('sensitive-transcript-unit',$service->read($row)['text']);
        $row->update(['recording_id'=>(string)Str::uuid()]);
        $service->fail=true;
        $this->postJson($url,['part'=>0,'accept'=>true])->assertStatus(409);
        $this->postJson($url,['part'=>0,'accept'=>true])->assertOk()->assertJsonPath('pending',true);
        $this->assertSame(2,$service->calls);
        Http::assertNothingSent();
    }

    public function test_all_seven_required_for_docs_and_weekly_reporting_counts_one_post(): void
    {
        \App\Models\Setting::put('google_discovery_enabled','1');
        $p=Post::create(['type'=>'kb','slug'=>'welcome','category'=>'docs','status'=>'published','published_at'=>now()->subDay()]);
        foreach (['en','tr','fa','ru','az','ar'] as $lang) $p->translations()->create(['locale'=>$lang,'title'=>$lang,'content'=>'Welcome '.$lang]);
        $this->assertNull(app(GoogleDiscovery::class)->enqueue($p->fresh()));
        $p->translations()->create(['locale'=>'fr','title'=>'Aide','content'=>'Welcome fr']);
        $r=app(GoogleDiscovery::class)->enqueue($p->fresh());
        $this->assertSame(SearchConsoleClient::DOCS,$r['sitemap']);
        $this->assertSame('https://servernet.cloud/fr/docs/welcome',$r['urls']['fr']);
        $this->assertSame(1,app(GrowthPulse::class)->read()['weekFull']);
        $p->translations()->where('locale','fr')->update(['content'=>'Welcome en']);
        $this->assertNull(app(GoogleDiscovery::class)->enqueue($p->fresh()));
    }
}
