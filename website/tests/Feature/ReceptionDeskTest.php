<?php

namespace Tests\Feature;

use App\Models\CreditEntry;
use App\Models\Customer;
use App\Models\CustomerProfile;
use App\Models\PhoneCall;
use App\Models\ReceptionCallNote;
use App\Models\Service;
use App\Models\User;
use App\Services\CloudPhone\CallIngestor;
use App\Services\Hermes\ReceptionAraz;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

final class ReceptionDeskTest extends TestCase
{
    use RefreshDatabase;

    private const LINE = '71000001';

    protected function setUp(): void
    {
        parent::setUp();
        config()->set('reception.extensions', [self::LINE]);
        DB::table('reception_access_settings')->where('id', 1)->update(['password_hash' => Hash::make('26015734')]);
        $this->post('/admin/reception/gate', ['pin' => '26015734'])->assertRedirect('/admin/reception');
    }

    private function receptionist(): User
    {
        return User::factory()->create(['role' => 'receptionist']);
    }

    private function customer(string $phone, string $email): Customer
    {
        $customer = Customer::create(['email' => $email, 'phone' => $phone, 'password' => 'test-only-password']);
        CustomerProfile::create([
            'customer_id' => $customer->id, 'type' => 'individual', 'is_default' => true,
            'status' => 'pending', 'country' => 'IR', 'email' => $email, 'mobile' => $phone, 'first_name' => 'آزمایشی', 'last_name' => 'نمونه',
        ]);
        return $customer;
    }

    private function started(string $ref, string $phone, string $line = self::LINE): PhoneCall
    {
        app(CallIngestor::class)->ingest([
            'EventType' => 'CallIncomingStarted', 'CallId' => $ref, 'CallReferenceId' => $ref,
            'ClientReferenceId' => 'start-'.$ref, 'CallerNumber' => $phone, 'CalleeExtension' => $line,
            'DateTime' => now()->toIso8601String(), 'StartDateTime' => now()->toIso8601String(),
        ]);
        return PhoneCall::where('call_reference_id', $ref)->firstOrFail();
    }

    public function test_receptionist_can_open_only_reception_routes_and_others_cannot_open_desk(): void
    {
        $this->get('/admin/reception/login')->assertRedirect('/admin/reception');
        $this->get('/admin/reception')->assertOk();
        $this->assertGuest('web');
        $user = $this->receptionist();
        $this->actingAs($user, 'web')->get('/admin/reception')->assertOk()->assertSee('میز پذیرش تلفنی');
        $this->get('/admin')->assertRedirect('/admin/reception');
        foreach (['/admin/posts', '/admin/posts/new', '/admin/comments', '/admin/users', '/admin/customers', '/admin/tickets', '/admin/finance', '/admin/calls'] as $path) {
            $this->get($path)->assertForbidden();
        }
        foreach (['author', 'support'] as $role) {
            $this->actingAs(User::factory()->create(['role' => $role]), 'web')
                ->getJson('/admin/reception/poll')->assertForbidden();
        }
        $this->actingAs(User::factory()->create(['role' => 'admin']), 'web')
            ->getJson('/admin/reception/poll')->assertOk();
        $this->get('/admin/reception')->assertOk()->assertDontSee('پنل مدیریت')->assertDontSee('href="/admin"', false);
    }

    public function test_araz_answers_behind_the_desk_gate_and_rejects_private_inputs_before_generation(): void
    {
        $url = '/admin/reception/araz';
        $this->postJson($url, ['question' => 'دامنه آزاد هست؟'])->assertOk();
        $this->actingAs(User::factory()->create(['role' => 'support']), 'web')
            ->postJson($url, ['question' => 'دامنه آزاد هست؟'])->assertForbidden();
        $this->actingAs($this->receptionist(), 'web')->postJson($url, ['question' => 'روی GPU ترمینال دارم؟'])
            ->assertOk()->assertJsonPath('source', 'guide')->assertSee('Jupyter');
        $this->postJson($url, ['question' => 'آدرس example@example.test مشکل دارد'])->assertOk()->assertJsonPath('source', 'handoff');
        $this->postJson($url, ['question' => str_repeat('الف', 150)])->assertSessionHasErrors('question');
    }

    public function test_gpu_capacity_is_a_count_not_vram_or_a_stock_quote(): void
    {
        $page = $this->get('/admin/reception')->assertOk()->assertSee(ReceptionAraz::GPU_CAPACITY);
        foreach ([
            'اون عدد ظرفیت آزاد در کارت گرافیکی های سرورنت چی هست؟' => ReceptionAraz::GPU_CAPACITY,
            'RTX 4090 ظرفیت ازاد یعنی چی؟' => ReceptionAraz::GPU_CAPACITY,
            'GTX 1660 Super (6 GB) ۸ ظرفیت آزاد یعنی چی؟' => ReceptionAraz::GPU_EXAMPLE,
            'اگه کارت گرافیک ظرفیت آزاد نداشته باشه می‌تونم فوری تحویل بگیرم؟' => ReceptionAraz::GPU_WAIT,
            'ظرفیت آزاد GPU صفره چیکار کنم؟' => ReceptionAraz::GPU_WAIT,
            'GPU ظرفیت آزاد ۰' => ReceptionAraz::GPU_WAIT,
        ] as $question => $answer) {
            $page->assertSee('data-answer="'.e($answer).'"', false);
            $this->postJson('/admin/reception/araz', compact('question'))
                ->assertOk()->assertJsonPath('source', 'guide')->assertJsonPath('answer', $answer);
        }
        $this->postJson('/admin/reception/araz', ['question' => 'ظرفیت آزاد GPU برای test@example.test'])
            ->assertOk()->assertJsonPath('source', 'handoff');
    }

    public function test_corporate_questions_share_reviewed_answers_in_araz_and_the_phone_guide(): void
    {
        $page = $this->get('/admin/reception')->assertOk()->assertSee('href="https://servernet.cloud/about"', false);
        $guide = explode('id="faq-empty"', explode('id="faq-list"', $page->getContent())[1])[0];
        foreach ([
            'ما شرکت حقوقی هستیم می‌تونیم حقوقی کار کنیم با هم دیگه؟' => ReceptionAraz::CORPORATE,
            'با شركت ها كار ميكنيد؟' => ReceptionAraz::CORPORATE,
            'فاکتور رسمی میدید؟' => ReceptionAraz::INVOICING,
            'سامانهٔ مودیان' => ReceptionAraz::INVOICING,
            'نام ثبتی شرکت چیه؟' => ReceptionAraz::REGISTRATION,
            'ای نماد دارید؟' => ReceptionAraz::LICENSES,
            'مجوز نظام صنفی رایانه‌ای کشور دارید؟' => ReceptionAraz::LICENSES,
        ] as $question => $answer) {
            $this->assertStringContainsString(e($answer), $guide);
            $page->assertSee('data-answer="'.e($answer).'"', false);
            $this->postJson('/admin/reception/araz', compact('question'))
                ->assertOk()->assertJsonPath('source', 'guide')->assertJsonPath('answer', $answer);
        }
    }

    public function test_araz_free_question_uses_support_writer_and_falls_back_when_the_model_fails(): void
    {
        $writer = new class extends ReceptionAraz {
            public bool $fail = false;
            public array $payload = [];
            protected function call(string $system, string $user, int $maxTokens, int $timeout = 140, bool $stream = false): ?string
            {
                $this->payload = json_decode($user, true);
                return $this->fail ? null : json_encode(['ref' => 0, 'answer' => 'برای شروع، برنامهٔ ژوپیتر رو انتخاب کنید.']);
            }
        };
        $this->app->instance(ReceptionAraz::class, $writer);
        $url = '/admin/reception/araz';
        $body = ['question' => 'آیا با GPU میشه توی محیط ژوپیتر کد پایتون نوشت؟'];
        $this->actingAs($this->receptionist(), 'web')->postJson($url, $body)->assertOk()->assertJsonPath('source', 'araz');
        $this->assertSame(['question','references'], array_keys($writer->payload));
        $this->assertNotEmpty($writer->payload['references']);
        $writer->fail = true;
        $this->postJson($url, $body)->assertOk()->assertJsonPath('source', 'handoff');
    }

    public function test_recording_is_scoped_and_exactly_linked_then_streamed_without_provider_credentials(): void
    {
        config()->set('services.cloud_phone.token', 'test-only');
        $this->assertGuest('web');
        $call = $this->started('same-ref', '09120001111');
        $other = $this->started('other-ref', '09120001111', '71000002');
        $url = '/admin/reception/call/'.$call->id.'/recording';
        $this->getJson($url.'?check=1')->assertNotFound();
        $other->update(['ended_at'=>now()]);
        $this->getJson('/admin/reception/call/'.$other->id.'/recording')->assertNotFound();
        $call->update(['ended_at'=>now()]);
        $uuid = 'b39b0ca6-a2fc-4ed1-8d14-1d73319bfe1e';
        $row = ['id'=>'report-id', 'extension'=>'+9821'.self::LINE, 'direction'=>'Incoming', 'recordName'=>'same-ref', 'recordingId'=>$uuid];
        Http::fake([
            '*/CustomerCallSearch'=>Http::response(['data'=>[
                array_merge($row, ['recordName'=>'other-ref','recordingId'=>'31a7a4cd-5ad4-426e-af8f-05f36ad074a0']),
                $row,
            ]]),
            '*/RecordUrlList*'=>Http::response(['success'=>true,'url'=>'https://cdn.daftareshoma.com/example.mp3']),
            'https://cdn.daftareshoma.com/*'=>Http::response('ID3', 206, ['Content-Type'=>'audio/mpeg','Content-Range'=>'bytes 0-2/999','Content-Length'=>'3']),
        ]);
        $this->getJson($url.'?check=1')->assertExactJson(['available'=>true]);
        $this->assertSame($uuid, $call->fresh()->recording_id);
        $audio = $this->get($url, ['Range'=>'bytes=0-2'])->assertStatus(206)->assertHeader('Content-Type','audio/mpeg');
        $this->assertSame('ID3', $audio->streamedContent());
        Http::assertSent(fn ($request) => str_contains($request->url(),'cdn.daftareshoma.com')
            && !$request->hasHeader('Authorization') && $request->hasHeader('Range','bytes=0-2'));
    }

    public function test_another_calls_recording_is_never_played(): void
    {
        config()->set('services.cloud_phone.token', 'test-only');
        $call = $this->started('my-ref', '09120001111');
        $call->update(['ended_at'=>now()]);
        Http::fake(['*/CustomerCallSearch' => Http::response(['data'=>[
            ['extension'=>self::LINE,'direction'=>'Incoming','recordName'=>'another-ref','recordingId'=>'31a7a4cd-5ad4-426e-af8f-05f36ad074a0'],
        ]])]);
        $url = '/admin/reception/call/'.$call->id.'/recording';
        $this->actingAs($this->receptionist(), 'web')->getJson($url.'?check=1')->assertExactJson(['available'=>false]);
        $this->getJson($url)->assertNotFound();
        Http::assertSentCount(1);
    }

    public function test_history_discovers_recorded_calls_and_distinguishes_missing_files_without_blocking_poll(): void
    {
        config()->set('services.cloud_phone.token', 'test-only');
        $this->actingAs($this->receptionist(), 'web');
        $ready = $this->started('recorded', '09120001111');
        $missing = $this->started('no-audio', '09120001111');
        $unknown = $this->started('not-in-report', '09120001111');
        $foreign = $this->started('foreign', '09120001111', '71000002');
        foreach ([$ready, $missing, $unknown, $foreign] as $call) $call->update(['ended_at'=>now()]);
        $uuid = 'b39b0ca6-a2fc-4ed1-8d14-1d73319bfe1e';
        $row = ['extension'=>self::LINE, 'direction'=>'Incoming', 'recordName'=>'recorded', 'recordingId'=>$uuid];
        Http::fake(['*/CustomerCallSearch'=>Http::response(['totalCount'=>9,'pageSize'=>200,'data'=>[
            $row, array_merge($row, ['recordName'=>'no-audio','recordingId'=>null]),
            array_merge($row, ['recordName'=>'not-in-report','extension'=>'71000002']),
        ]])]);
        $this->getJson('/admin/reception/poll')->assertOk();
        $this->getJson('/admin/reception/history')->assertOk();
        Http::assertNothingSent();
        $rows = collect($this->getJson('/admin/reception/history?recordings=1')->assertOk()->json('calls'))->keyBy('id');
        $this->assertSame('available', $rows[$ready->id]['recording_status']);
        $this->assertSame('unavailable', $rows[$missing->id]['recording_status']);
        $this->assertSame('unchecked', $rows[$unknown->id]['recording_status']);
        $this->assertFalse($rows->has($foreign->id));
        $this->assertNull($foreign->fresh()->recording_checked_at);
        Http::assertSentCount(1);
    }

    public function test_incoming_call_is_visible_before_end_and_details_are_minimal_and_scoped(): void
    {
        $customer = $this->customer('+989120001111', 'synthetic@example.test');
        CreditEntry::create(['customer_id' => $customer->id, 'currency_code' => 'IRT', 'amount' => 250000, 'balance_after' => 250000, 'reason' => 'topup']);
        Service::create(['customer_id' => $customer->id, 'name' => 'VPS نمونه', 'status' => 'active', 'cycle' => 'monthly', 'price' => 10000]);
        $call = $this->started('test-one', '09120001111');
        $other = $this->started('test-two', '09120001111', '71000002');
        $this->actingAs($this->receptionist(), 'web');
        $poll = $this->getJson('/admin/reception/poll')->assertOk()->assertJsonCount(1, 'calls')
            ->assertJsonPath('calls.0.id', $call->id)->assertJsonPath('calls.0.state', 'incoming');
        $this->assertStringContainsString('no-store', $poll->headers->get('Cache-Control'));
        $detail = $this->getJson('/admin/reception/call/'.$call->id)->assertOk()
            ->assertJsonPath('match', 'exact')->assertJsonPath('customer.name', 'آزمایشی نمونه')
            ->assertJsonPath('customer.balance_irt', 250000)
            ->assertJsonPath('customer.services.0.name', 'VPS نمونه');
        $detail->assertJsonMissingPath('customer.email')->assertJsonMissingPath('call.call_reference_id')
            ->assertJsonMissingPath('customer.services.0.password');
        $this->getJson('/admin/reception/call/'.$other->id)->assertNotFound();
        $this->postJson('/admin/reception/call/'.$other->id.'/note', ['summary'=>'test', 'version'=>0])->assertNotFound();
    }

    public function test_unmatched_and_local_calls_never_reveal_customer_details_and_scope_fails_closed(): void
    {
        $this->customer('02170001111', 'synthetic-local@example.test');
        $local = $this->started('test-local', '70001111');
        $unknown = $this->started('test-unknown', '09120002222');
        $this->actingAs($this->receptionist(), 'web');
        foreach ([$local, $unknown] as $call) {
            $this->getJson('/admin/reception/call/'.$call->id)->assertOk()->assertJsonPath('customer', null);
        }
        config()->set('reception.extensions', []);
        $this->getJson('/admin/reception/poll')->assertOk()->assertJsonPath('ready', false)->assertJsonCount(0, 'calls');
        $this->getJson('/admin/reception/call/'.$unknown->id)->assertStatus(503);
    }

    public function test_desk_catalog_search_matches_public_part_numbers_and_hides_inactive_items(): void
    {
        foreach ([true, false] as $active) {
            \App\Models\ServerPart::create(['slug' => $active ? 'desk-test-memory' : 'desk-test-hidden',
                'category' => 'ram', 'active' => $active, 'name' => ['fa' => 'حافظه آزمایشی'],
                'attrs' => ['part_number' => 'SX-87001']]);
        }
        $this->actingAs($this->receptionist(), 'web')->getJson('/admin/reception?part_query=SX87001')
            ->assertOk()->assertJsonPath('total', 1)->assertJsonPath('items.0.slug', 'desk-test-memory')
            ->assertJsonMissingPath('items.0.attrs');
        $this->getJson('/admin/reception?part_query=not-found-example')->assertOk()->assertJsonCount(0, 'items');
    }

    public function test_hosting_dns_is_scoped_to_the_current_caller_and_assigned_host(): void
    {
        $this->actingAs($this->receptionist(), 'web');
        $this->get('/admin/reception')->assertOk()->assertSee('راهنمای پاسخ‌گویی')->assertSee('faq-search');
        $customer = $this->customer('09120004111', 'host@example.test');
        $other = $this->customer('09120004222', 'other-host@example.test');
        $call = $this->started('host-call', '09120004111');
        $otherCall = $this->started('other-host', '09120004222');
        $foreignLine = $this->started('foreign-line', '09120004111', '71000009');
        $server = \App\Models\Server::create(['name' => 'example', 'type' => 'whm',
            'nameservers' => 'ns2.example.test ns1.example.test']);
        $service = Service::create(['customer_id' => $customer->id, 'name' => 'Linux', 'status' => 'active',
            'cycle' => 'monthly', 'price' => 100, 'server_id' => $server->id,
            'provision_status' => 'done', 'domain' => 'hosted.example.test']);
        $url = '/admin/reception/call/'.$call->id.'/hosting/'.$service->id.'/dns';
        \Illuminate\Support\Facades\Http::fake(['dns.google/*' => \Illuminate\Support\Facades\Http::response([
            'Status' => 0, 'Answer' => [['type' => 2, 'name' => 'hosted.example.test.', 'data' => 'elsewhere.example.test.']],
        ])]);
        $this->getJson('/admin/reception/call/'.$call->id)->assertOk()
            ->assertJsonPath('customer.surname', 'نمونه')->assertJsonPath('customer.hosting.0.id', $service->id);
        $this->getJson($url)->assertOk()->assertJsonPath('status', 'mismatch')
            ->assertJsonPath('expected', ['ns1.example.test', 'ns2.example.test']);
        foreach ([$foreignLine, $otherCall] as $unrelated) {
            $this->getJson('/admin/reception/call/'.$unrelated->id.'/hosting/'.$service->id.'/dns')->assertNotFound();
        }
        $server->update(['type' => 'plesk']);
        $service->update(['provision_meta' => ['dns_preserved' => true, 'dns_nameservers' => ['elsewhere.example.test', 'ns2.example.test']]]);
        $this->getJson($url)->assertOk()->assertJsonPath('expected', ['elsewhere.example.test', 'ns2.example.test']);
        $service->update(['domain' => 'demo.servernet.cloud']);
        $this->getJson($url)->assertOk()->assertJsonPath('status', 'managed');
        $service->update(['provision_status' => 'pending']);
        $this->getJson($url)->assertOk()->assertJsonPath('status', 'pending');
    }

    public function test_note_survives_call_end_rebuild_is_encrypted_and_rejects_stale_writes(): void
    {
        $call = $this->started('test-note', '09120003333');
        $user = $this->receptionist();
        $this->actingAs($user, 'web');
        $payload = ['caller_name'=>'نام آزمایشی', 'summary'=>'درخواست خرید آزمایشی', 'version'=>0];
        $this->postJson('/admin/reception/call/'.$call->id.'/note', $payload)
            ->assertOk()->assertJsonPath('note.version', 1);
        $this->assertSame('درخواست خرید آزمایشی', ReceptionCallNote::firstOrFail()->summary);
        $this->assertNotSame('درخواست خرید آزمایشی', DB::table('reception_call_notes')->value('summary'));
        $this->assertDatabaseHas('reception_call_notes', ['editor_user_id' => $user->id, 'version'=>1]);
        $this->postJson('/admin/reception/call/'.$call->id.'/note', $payload)->assertStatus(409);
        app(CallIngestor::class)->ingest([
            'EventType'=>'CallIncomingEnded','CallId'=>'test-note','CallReferenceId'=>'test-note','ClientReferenceId'=>'end-test-note',
            'CallerNumber'=>'09120003333','CalleeExtension'=>self::LINE,'Result'=>true,
            'DateTime'=>now()->addSeconds(25)->toIso8601String(),
            'StartDateTime'=>$call->started_at->toIso8601String(),'EndDateTime'=>now()->addSeconds(25)->toIso8601String(),
        ]);
        $this->getJson('/admin/reception/call/'.$call->id)->assertOk()->assertJsonPath('call.state','ended')
            ->assertJsonPath('note.summary','درخواست خرید آزمایشی');
        $this->getJson('/admin/reception/history')->assertOk()->assertJsonCount(1,'calls');
    }

    public function test_pin_only_caller_notes_are_saved_without_a_staff_account(): void
    {
        $call = $this->started('desk-note', '09120003333');
        $this->assertGuest('web');
        $this->postJson('/admin/reception/call/'.$call->id.'/note', [
            'caller_name' => 'آزمایشی', 'summary' => 'راهنمایی تماس', 'version' => 0,
        ])->assertOk()->assertJsonPath('note.version', 1);
        $this->assertDatabaseHas('reception_call_notes', ['editor_user_id' => null, 'version' => 1]);
    }

    private function pendingTransfer(): array
    {
        config()->set('services.cloud_phone.token', 'test-only');
        $this->freezeSecond();
        $call = $this->started('transfer-cdr', '09120003333');
        $leg = $call->started_at->copy()->addSeconds(25);
        app(CallIngestor::class)->ingest([
            'EventType' => 'CallIncomingStarted', 'CallId' => 'transfer-cdr', 'CallReferenceId' => 'transfer-cdr',
            'ClientReferenceId' => 'desk-leg', 'CallerNumber' => '09120003333', 'CalleeExtension' => self::LINE,
            'DateTime' => $leg->toIso8601String(), 'StartDateTime' => $leg->toIso8601String(),
            'CallEntryType' => 'Secretary',
        ]);
        $this->travel(6)->minutes();
        $row = [
            'extension' => '021'.self::LINE, 'direction' => 'Incoming', 'recordName' => 'transfer-cdr',
            'fromNumber' => '+989120003333', 'reportDispositionType' => 'Answered',
            'startTime' => $call->started_at->copy()->utc()->format('Y-m-d\TH:i:s'),
            'endTime' => $leg->copy()->utc()->format('Y-m-d\TH:i:s'),
            'duration' => '00:00:25', 'totalCallTime' => '00:04:36',
        ];
        return [$call->fresh(), $row];
    }

    public function test_two_stable_whole_call_reports_stop_the_desk_clock_and_late_webhooks_win(): void
    {
        [$call, $row] = $this->pendingTransfer();
        $this->started('different-line', '09120003333', '71000009');
        $report = ['totalCount' => 1, 'pageSize' => 80, 'data' => [$row]];
        Http::fake(['*/CustomerCallSearch' => Http::response($report)]);
        $uri = '/admin/reception/call/'.$call->id;
        $this->postJson($uri.'/note', ['summary' => 'test summary', 'version' => 0])->assertOk();
        $note = DB::table('reception_call_notes')->first();
        Http::assertNothingSent();
        $events = $call->events()->count();
        $this->getJson('/admin/reception/poll')->assertOk()->assertJsonCount(1, 'calls')
            ->assertJsonPath('calls.0.state', 'incoming');
        $this->getJson($uri)->assertOk()->assertJsonPath('call.state', 'incoming');
        Http::assertSentCount(1);
        Http::assertSent(fn ($request) => $request['recordName'] === 'transfer-cdr'
            && $request['extention'] === self::LINE && $request['directionType'] === 'Incoming');
        $this->travel(21)->seconds();
        $this->getJson('/admin/reception/poll')->assertOk()->assertJsonPath('calls.0.state', 'incoming');
        $this->getJson('/admin/reception/poll')->assertOk()->assertJsonPath('calls.0.state', 'ended')
            ->assertJsonPath('calls.0.duration_seconds', 276)->assertJsonPath('calls.0.ringing', false)
            ->assertJsonMissingPath('calls.0.recordName');
        $this->getJson('/admin/reception/history')->assertOk()->assertJsonPath('calls.0.state', 'ended');
        $this->getJson($uri)->assertOk()->assertJsonPath('note.summary', 'test summary')
            ->assertJsonPath('call.ended_at', $call->started_at->copy()->addSeconds(276)->toIso8601String());
        $history = app(\App\Services\CloudPhone\ReceptionCallRecovery::class);
        $this->assertNull($history->forHistory($call->fresh(), [])->ended_at);
        $this->assertSame(276, $history->forHistory($call->fresh(), [self::LINE])->duration_seconds);
        Http::assertSentCount(2);
        $this->assertNull($call->fresh()->ended_at);
        $this->assertNull($call->fresh()->answered);
        $this->assertSame($events, $call->events()->count());
        $this->assertEquals($note, DB::table('reception_call_notes')->first());
        $end = $call->started_at->copy()->addSeconds(280)->toIso8601String();
        app(CallIngestor::class)->ingest([
            'EventType' => 'CallIncomingEnded', 'CallId' => 'transfer-cdr', 'CallReferenceId' => 'transfer-cdr',
            'ClientReferenceId' => 'late-hangup', 'CallerNumber' => '09120003333', 'CalleeExtension' => self::LINE,
            'Result' => true, 'DateTime' => $end, 'EndDateTime' => $end,
            'StartDateTime' => $call->started_at->toIso8601String(),
        ]);
        $this->getJson($uri)->assertOk()->assertJsonPath('call.duration_seconds', 280)
            ->assertJsonPath('note.version', 1);
        Http::assertSentCount(2);
    }

    public function test_unconfirmed_or_ambiguous_reports_and_provider_failure_cannot_end_a_call(): void
    {
        [$call, $row] = $this->pendingTransfer();
        $bad = [
            ['totalCallTime' => '00:00:25'], ['totalCallTime' => '01:00:00'], ['totalCallTime' => 'bad'],
            ['recordName' => 'another-call'], ['extension' => '71000099'], ['direction' => 'Outgoing'],
            ['fromNumber' => '09120002222'], ['startTime' => '2001-01-01T10:00:00'], ['endTime' => null],
            ['reportDispositionType' => 'InProgress'], ['totalCallTime' => null],
        ];
        $cases = array_map(fn ($change) => [array_replace($row, $change)], $bad);
        $cases[] = [$row, $row];
        $cases[] = [];
        $seq = Http::sequence()->pushStatus(503);
        foreach ($cases as $rows) {
            for ($i = 0; $i < 2; $i++) {
                $seq->push(['pageSize' => 80, 'totalCount' => count($rows), 'data' => $rows]);
            }
        }
        foreach (['00:04:36', '00:04:58'] as $duration) {
            $seq->push(['pageSize' => 80, 'totalCount' => 1, 'data' => [array_replace($row, ['totalCallTime' => $duration])]]);
        }
        Http::fake(['*/CustomerCallSearch' => $seq]);
        $attempts = 2 * count($cases) + 3;
        for ($i = 0; $i < $attempts; $i++) {
            $this->getJson('/admin/reception/poll')->assertOk()->assertJsonPath('calls.0.state', 'incoming');
            $this->travel(31)->seconds();
        }
        Http::assertSentCount($attempts);
        $this->getJson('/admin/reception/call/'.$call->id.'/recording?check=1')->assertNotFound();
        $this->assertNull($call->fresh()->ended_at);
    }

    public function test_a_new_leg_discards_previous_cdr_samples_and_restores_the_live_clock(): void
    {
        [$call, $row] = $this->pendingTransfer();
        $row['reportDispositionType'] = 'MissedCalls';
        Http::fake(['*/CustomerCallSearch' => Http::response(['totalCount' => 1, 'pageSize' => 80, 'data' => [$row]])]);
        $this->getJson('/admin/reception/poll')->assertOk()->assertJsonPath('calls.0.state', 'incoming');
        $this->travel(21)->seconds();
        $this->getJson('/admin/reception/poll')->assertOk();
        $this->getJson('/admin/reception/poll')->assertOk()->assertJsonPath('calls.0.state', 'missed');
        app(CallIngestor::class)->ingest([
            'EventType' => 'CallIncomingStarted', 'CallId' => 'new-leg', 'CallReferenceId' => 'transfer-cdr',
            'ClientReferenceId' => 'late-start', 'CallerNumber' => '09120003333', 'CalleeExtension' => self::LINE,
            'DateTime' => now()->toIso8601String(), 'StartDateTime' => now()->toIso8601String(),
        ]);
        $this->getJson('/admin/reception/poll')->assertOk()->assertJsonPath('calls.0.state', 'incoming')
            ->assertJsonPath('calls.0.ended_at', null);
        Http::assertSentCount(2);
        $this->assertNull($call->fresh()->answered);
    }

    public function test_summary_report_scopes_encrypted_notes_and_matches_all_filters_in_tehran(): void
    {
        $this->travelTo(now()->setDate(2026, 9, 8)->setTime(1, 0));
        $this->customer('+989120002111', 'report@example.test');
        $this->actingAs($this->receptionist(), 'web');
        $call = $this->started('matched-report', '9120002111');
        $manual = $this->started('manual-report', '09120002222');
        $foreign = $this->started('foreign-report', '09120002222', '71000009');
        $old = $this->started('old-report', '09120002222');
        $outgoing = $this->started('outgoing-report', '09120002222');
        $this->started('no-note', '09120002222');
        $call->update(['started_at' => '2026-09-07 20:30:00']);
        $manual->update(['started_at' => '2026-09-07 20:29:59']);
        $old->update(['started_at' => now()->subDays(31)]);
        $outgoing->update(['direction' => 'outgoing']);
        foreach ([$foreign, $old, $outgoing, $manual, $call] as $entry) {
            ReceptionCallNote::create([
                'call_reference_id' => $entry->call_reference_id,
                'caller_name' => 'نام دستی', 'summary' => 'راهنمایی شماره ۴۲', 'version' => 1,
            ]);
        }
        $report = '/admin/reception/summaries';
        $this->postJson($report)->assertOk()->assertJsonPath('total', 2)
            ->assertJsonPath('items.0.name', 'آزمایشی نمونه')->assertJsonPath('items.0.matched', true)
            ->assertJsonPath('items.1.name', 'نام دستی')->assertJsonPath('items.1.matched', false)
            ->assertJsonMissingPath('items.0.caller_name')->assertJsonMissingPath('items.0.customer_id')
            ->assertJsonMissingPath('items.0.call_reference_id')->assertJsonMissingPath('items.0.balance_irt');
        $date = \App\Support\Jalali::format(...\App\Support\Jalali::fromGregorian(2026, 9, 8));
        $persian = strtr($date, array_combine(str_split('0123456789-'), mb_str_split('۰۱۲۳۴۵۶۷۸۹/')));
        $this->postJson($report, ['from' => $persian, 'to' => $date])
            ->assertOk()->assertJsonCount(1, 'items')->assertJsonPath('items.0.id', $call->id);
        $filters = ['from' => $persian, 'to' => $date, 'number' => '۰۹۱۲۰۰۰۲۱۱۱', 'name' => 'آزمايشي', 'summary' => 'راهنمايي شماره42'];
        $this->postJson($report, $filters)->assertOk()->assertJsonPath('total', 1)->assertJsonPath('items.0.id', $call->id);
        foreach (['name' => 'دیگر', 'number' => '555', 'summary' => 'غایب'] as $key => $value) {
            $this->postJson($report, array_replace($filters, [$key => $value]))->assertOk()->assertJsonPath('total', 0);
        }
        $this->postJson($report, ['from' => '۱۴۰۵/۱۳/۰۱'])->assertStatus(422);
        $this->postJson($report, ['from' => '1405/06/09', 'to' => '1405/06/08'])->assertStatus(422);
        $this->postJson('/admin/reception/call/'.$manual->id.'/note', [
            'caller_name' => 'نام اصلاحی', 'summary' => 'ویرایش موفق', 'version' => 1,
        ])->assertOk()->assertJsonPath('note.version', 2);
        $this->postJson($report, ['name' => 'اصلاحی'])->assertOk()->assertJsonPath('items.0.summary', 'ویرایش موفق');
        config()->set('reception.extensions', []);
        $this->postJson($report)->assertStatus(503);
    }

    public function test_summaries_filter_across_pages_before_paginating_and_reject_revoked_access(): void
    {
        foreach (range(1, 17) as $i) {
            $call = $this->started('page-'.$i, '09120002222');
            ReceptionCallNote::create([
                'call_reference_id' => $call->call_reference_id,
                'summary' => $i === 1 ? 'قدیمی' : 'تازه', 'version' => 1,
            ]);
        }
        $path = '/admin/reception/summaries';
        $this->postJson($path)->assertOk()->assertJsonCount(15, 'items')->assertJsonPath('has_more', true);
        $this->postJson($path, ['page' => 2])->assertOk()->assertJsonCount(2, 'items')->assertJsonPath('has_more', false);
        $this->postJson($path, ['summary' => 'قدیمی'])->assertOk()->assertJsonCount(1, 'items');
        $this->post('/admin/reception/logout');
        $this->postJson($path)->assertStatus(401);
        $this->getJson('/admin/reception/call/'.$call->id.'/tickets?page=1')->assertStatus(401);
    }

    public function test_only_exact_call_matches_receive_paginated_ticket_titles_and_times(): void
    {
        $customer = $this->customer('09120001111', 'support@example.test');
        $other = $this->customer('09120002222', 'other@example.test');
        $call = $this->started('desk-tickets', '09120001111');
        $foreign = $this->started('foreign-desk-tickets', '09120001111', '71000009');
        $none = $this->started('unknown-tickets', '09120003333');
        $empty = $this->started('empty-tickets', '09120002222');
        $detail = '/admin/reception/call/';
        $this->getJson($detail.$empty->id)->assertOk()->assertJsonPath('customer.tickets.total', 0);
        foreach (range(1, 8) as $i) {
            ($i === 8 ? $other : $customer)->tickets()->create([
                'subject' => 'subject-'.$i, 'department' => 'technical', 'priority' => 'normal', 'status' => 'open',
            ]);
        }
        $first = $this->getJson($detail.$call->id)->assertOk()->assertJsonPath('customer.tickets.total', 7)
            ->assertJsonCount(6, 'customer.tickets.items')->assertJsonPath('customer.tickets.items.0.subject', 'subject-7')
            ->assertJsonPath('customer.tickets.has_more', true);
        $this->assertSame(['subject', 'created_at'], array_keys($first->json('customer.tickets.items.0')));
        $this->assertNotEmpty($first->json('customer.tickets.items.0.created_at'));
        $this->getJson($detail.$call->id.'/tickets?page=2')->assertOk()->assertJsonCount(1, 'tickets.items')
            ->assertJsonPath('tickets.items.0.subject', 'subject-1')->assertJsonPath('tickets.has_more', false);
        foreach ([$none, $foreign] as $hidden) $this->getJson($detail.$hidden->id.'/tickets?page=1')->assertNotFound();
        $this->getJson($detail.$none->id)->assertOk()->assertJsonPath('customer', null);
    }
}
