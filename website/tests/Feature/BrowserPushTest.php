<?php

namespace Tests\Feature;

use App\Models\BrowserPushDelivery;
use App\Models\BrowserPushSubscription;
use App\Models\Customer;
use App\Models\Ticket;
use App\Services\Notify\BrowserPush\BrowserPushConfig;
use App\Services\Notify\BrowserPush\BrowserPushOutbox;
use App\Services\Notify\BrowserPush\BrowserPushSubscriptions;
use App\Services\Notify\BrowserPush\BrowserPushTransport;
use App\Services\Notify\BrowserPush\BrowserPushWorker;
use App\Services\Notify\BrowserPush\StandardWebPushTransport;
use App\Services\Notify\BrowserPush\WebPushEndpoint;
use App\Services\Notify\Notifier;
use App\Services\Ticket\TicketReplyService;
use GuzzleHttp\Psr7\Response;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Mail;
use Minishlink\WebPush\VAPID;
use Psr\Http\Client\ClientInterface;
use Psr\Http\Message\RequestInterface;
use Psr\Http\Message\ResponseInterface;
use Tests\TestCase;

class BrowserPushTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        Http::preventStrayRequests();
        Mail::fake();
        $this->mock(Notifier::class, fn ($mock) => $mock->shouldReceive('fire')->zeroOrMoreTimes());
        $keys = VAPID::createVapidKeys();
        config([
            'browser-push.enabled' => true,
            'browser-push.public_enabled' => true,
            'browser-push.public_key' => $keys['publicKey'],
            'browser-push.private_key' => $keys['privateKey'],
        ]);
    }

    private function customer(string $locale = 'fa'): Customer
    {
        return Customer::create([
            'email' => bin2hex(random_bytes(10)).'@example.invalid',
            'password' => 'test-only-password', 'status' => 'active', 'locale' => $locale,
        ]);
    }

    private function ticket(Customer $customer): Ticket
    {
        $ticket = $customer->tickets()->create([
            'subject' => 'Private fixture subject', 'department' => 'technical',
            'priority' => 'normal', 'status' => 'open',
        ]);
        $ticket->addMessage('customer', $customer->id, null, 'Private customer fixture');

        return $ticket;
    }

    private function subscription(string $suffix = 'fixture'): array
    {
        return [
            'endpoint' => 'https://fcm.googleapis.com/fcm/send/'.$suffix,
            'keys' => [
                'p256dh' => VAPID::createVapidKeys()['publicKey'],
                'auth' => rtrim(strtr(base64_encode(random_bytes(16)), '+/', '-_'), '='),
            ],
            'expirationTime' => null,
        ];
    }

    private function enroll(Customer $customer, string $suffix, string $locale = 'fa', ?string $token = null): BrowserPushSubscription
    {
        $token ??= bin2hex(random_bytes(32));
        app(BrowserPushSubscriptions::class)->enroll(
            $customer, WebPushEndpoint::normalize($this->subscription($suffix)), $token, $locale, null,
        );

        return BrowserPushSubscription::where('device_hash', hash('sha256', $token))->firstOrFail();
    }

    private function fakeTransport(array $results): object
    {
        $transport = new class($results) implements BrowserPushTransport
        {
            public array $calls = [];

            public function __construct(private array $results) {}

            public function send(array $subscription, array $payload, string $topic, int $ttl): ?int
            {
                $this->calls[] = compact('subscription', 'payload', 'topic', 'ttl');

                return array_shift($this->results);
            }
        };
        $this->app->instance(BrowserPushTransport::class, $transport);

        return $transport;
    }

    public function test_default_off_and_ticket_creation_only_flashes_the_offer(): void
    {
        $customer = $this->customer();
        config(['browser-push.enabled' => false]);
        $this->assertFalse(BrowserPushConfig::configured());
        $this->actingAs($customer, 'customer')->post('/account/tickets', [
            'subject' => 'Fixture', 'department' => 'technical', 'priority' => 'normal', 'body' => 'Fixture body',
        ])->assertRedirect()->assertSessionHas('browser_push_offer');
        $ticket = Ticket::where('customer_id', $customer->id)->firstOrFail();
        $this->get('/account/tickets/'.$ticket->id)->assertOk()->assertDontSee('data-browser-push', false);
        $this->assertDatabaseCount('browser_push_subscriptions', 0);
        $this->get('/account/notifications')->assertNotFound();
    }

    public function test_pilot_scope_is_enforced_at_enrollment_enqueue_and_delivery_time(): void
    {
        $pilot = $this->customer();
        $other = $this->customer();
        $this->enroll($pilot, 'pilot-fixture');
        $this->enroll($other, 'previously-consented-fixture');
        $pilotTicket = $this->ticket($pilot);
        $otherTicket = $this->ticket($other);
        $replies = app(TicketReplyService::class);
        // An old queued event must not bypass the now restricted pilot.
        $replies->post($otherTicket, null, null, 'Existing queued fixture');
        config(['browser-push.public_enabled' => false, 'browser-push.pilot_customer_ids' => (string) $pilot->id]);
        $replies->post($otherTicket, null, null, 'Outside pilot');
        $replies->post($pilotTicket, null, null, 'Pilot fixture');
        $this->assertDatabaseCount('browser_push_deliveries', 2);
        $payload = ['consent' => true, 'category' => 'ticket_reply', 'subscription' => $this->subscription('outside-pilot')];
        $this->actingAs($other, 'customer')->postJson('/account/browser-push/subscribe', $payload)->assertNotFound();
        $this->get('/account/notifications')->assertNotFound();
        $this->actingAs($pilot, 'customer')->get('/account/notifications')->assertOk();
        $transport = $this->fakeTransport([201]);
        $stats = app(BrowserPushWorker::class)->run();
        $this->assertSame(1, $stats['accepted']);
        $this->assertSame(1, $stats['suppressed']);
        $this->assertCount(1, $transport->calls);
        $this->assertSame('/account/tickets/'.$pilotTicket->id, $transport->calls[0]['payload']['path']);
    }

    public function test_offer_only_on_success_and_notifications_settings_are_localized(): void
    {
        $customer = $this->customer('en');
        $this->actingAs($customer, 'customer')->post('/en/account/tickets', [
            'subject' => 'Fixture', 'department' => 'technical', 'priority' => 'normal', 'body' => 'Fixture body',
        ])->assertRedirect()->assertSessionHas('browser_push_offer');
        $ticket = Ticket::where('customer_id', $customer->id)->firstOrFail();
        $this->get('/en/account/tickets/'.$ticket->id)->assertOk()->assertSee('data-mode="offer"', false)
            ->assertSee('Enable notifications');
        $this->get('/en/account/tickets/'.$ticket->id)->assertOk()->assertDontSee('data-mode="offer"', false);
        foreach (['fa' => '', 'en' => '/en', 'tr' => '/tr'] as $locale => $prefix) {
            $this->get($prefix.'/account/notifications')->assertOk()->assertSee('data-mode="settings"', false)
                ->assertSee(trans('browser-push.enable', [], $locale))
                ->assertSee('/console.webmanifest');
        }
        $expected = array_keys(require lang_path('en/browser-push.php'));
        foreach (BrowserPushConfig::LOCALES as $locale) {
            $this->assertSame($expected, array_keys(require lang_path($locale.'/browser-push.php')));
        }
    }

    public function test_explicit_consent_authentication_and_impersonation_are_required(): void
    {
        $payload = ['consent' => true, 'category' => 'ticket_reply', 'subscription' => $this->subscription()];
        $guest = $this->postJson('/account/browser-push/subscribe', $payload);
        $this->assertContains($guest->status(), [302, 401]);
        $this->assertDatabaseCount('browser_push_subscriptions', 0);
        $customer = $this->customer();
        $this->actingAs($customer, 'customer')->postJson('/account/browser-push/subscribe', ['subscription' => $payload['subscription']])
            ->assertUnprocessable();
        $this->withSession(['impersonator_id' => 1])->postJson('/account/browser-push/subscribe', $payload)->assertNotFound();
        $this->assertDatabaseCount('browser_push_subscriptions', 0);
    }

    public function test_push_mutations_and_live_reads_keep_the_existing_customer_web_middleware(): void
    {
        foreach (['account.browser-push.subscribe', 'account.browser-push.disable',
            'account.browser-push.disable-all', 'account.ticket.updates'] as $name) {
            foreach (['', 'en.', 'tr.'] as $prefix) {
                $route = app('router')->getRoutes()->getByName($prefix.$name);
                $this->assertNotNull($route);
                $middleware = $route->gatherMiddleware();
                $this->assertContains('web', $middleware);
                $this->assertContains('auth:customer', $middleware);
                $this->assertContains(\App\Http\Middleware\EnsureCustomerActive::class, $middleware);
                $this->assertContains(\App\Http\Middleware\EnforceCustomerIp::class, $middleware);
                $this->assertNotContains(\Illuminate\Foundation\Http\Middleware\PreventRequestForgery::class, $route->excludedMiddleware());
            }
        }
    }

    public function test_enrollment_is_device_scoped_and_encrypted_and_can_be_revoked(): void
    {
        $customer = $this->customer('en');
        $subscription = $this->subscription();
        $payload = ['consent' => true, 'category' => 'ticket_reply', 'subscription' => $subscription];
        $response = $this->actingAs($customer, 'customer')->postJson('/en/account/browser-push/subscribe', $payload)
            ->assertOk()->assertJsonPath('active', true)->assertJsonPath('devices', 1)
            ->assertCookie(BrowserPushSubscriptions::COOKIE);
        $cookie = $response->getCookie(BrowserPushSubscriptions::COOKIE);
        $this->assertTrue($cookie->isSecure());
        $this->assertTrue($cookie->isHttpOnly());
        $this->assertSame('', $cookie->getDomain() ?? '');
        $token = $cookie->getValue();
        $row = BrowserPushSubscription::firstOrFail();
        $this->assertSame('en', $row->locale);
        $this->assertSame($subscription['endpoint'], $row->subscription['endpoint']);
        $raw = DB::table('browser_push_subscriptions')->value('subscription');
        $this->assertStringNotContainsString($subscription['endpoint'], $raw);
        $this->assertStringNotContainsString($subscription['keys']['auth'], $raw);
        $this->assertStringNotContainsString($token, $row->device_hash);
        $this->assertSame(hash('sha256', $token), $row->device_hash);
        // Laravel's JSON test helper omits cookies unless credentials are
        // enabled; the browser uses fetch(credentials: 'same-origin').
        $this->withCredentials()->withCookie(BrowserPushSubscriptions::COOKIE, $token)
            ->getJson('/en/account/browser-push/status')->assertOk()->assertJsonPath('active', true);
        $this->postJson('/en/account/browser-push/subscribe', $payload)->assertOk()->assertJsonPath('devices', 1);

        $otherDevice = $this->enroll($customer, 'other-device', 'en');
        $otherAccount = $this->enroll($this->customer(), 'other-account');
        $this->deleteJson('/en/account/browser-push/device')->assertOk()->assertJsonPath('active', false)->assertJsonPath('devices', 1);
        $this->assertDatabaseMissing('browser_push_subscriptions', ['id' => $row->id]);
        $this->assertDatabaseHas('browser_push_subscriptions', ['id' => $otherDevice->id]);
        $this->deleteJson('/en/account/browser-push/all')->assertOk()->assertJsonPath('devices', 0);
        $this->assertDatabaseHas('browser_push_subscriptions', ['id' => $otherAccount->id]);
    }

    public function test_another_account_cannot_claim_an_existing_endpoint(): void
    {
        $first = $this->customer();
        $device = $this->enroll($first, 'shared-fixture');
        $this->actingAs($this->customer(), 'customer')->postJson('/account/browser-push/subscribe', [
            'consent' => true, 'category' => 'ticket_reply', 'subscription' => $device->subscription,
        ])->assertConflict()->assertJsonPath('code', 'subscription_conflict');
        $this->assertSame($first->id, $device->fresh()->customer_id);
    }

    public function test_logout_and_account_change_stop_only_that_browser(): void
    {
        $customer = $this->customer();
        $token = bin2hex(random_bytes(32));
        $current = $this->enroll($customer, 'logout-current', 'fa', $token);
        $keep = $this->enroll($customer, 'logout-keep');
        $this->actingAs($customer, 'customer')->withCookie(BrowserPushSubscriptions::COOKIE, $token)
            ->post('/logout')->assertRedirect();
        $this->assertDatabaseMissing('browser_push_subscriptions', ['id' => $current->id]);
        $this->assertDatabaseHas('browser_push_subscriptions', ['id' => $keep->id]);

        $again = $this->enroll($customer, 'switch', 'fa', $token);
        $request = Request::create('/login', 'POST', [], [BrowserPushSubscriptions::COOKIE => $token]);
        app(BrowserPushSubscriptions::class)->authChanged($request, $this->customer(), false);
        $this->assertDatabaseMissing('browser_push_subscriptions', ['id' => $again->id]);
        $this->assertDatabaseHas('browser_push_subscriptions', ['id' => $keep->id]);
    }

    public function test_endpoint_validation_accepts_only_supported_https_services_and_valid_keys(): void
    {
        foreach ([
            'https://fcm.googleapis.com/fcm/send/fixture',
            'https://updates.push.services.mozilla.com/wpush/v2/fixture',
            'https://web.push.apple.com/fixture',
            'https://wns2-am3p.notify.windows.com/w/?token=fixture',
        ] as $endpoint) {
            $this->assertTrue(WebPushEndpoint::allowed($endpoint));
        }
        foreach ([
            'http://fcm.googleapis.com/fcm/send/fixture',
            'https://example.invalid/fixture',
            'https://fcm.googleapis.com.example.invalid/fixture',
            'https://fcm.googleapis.com:444/fixture',
            'https://fcm.googleapis.com/fixture#fragment',
        ] as $endpoint) {
            $this->assertFalse(WebPushEndpoint::allowed($endpoint));
        }
        $customer = $this->customer();
        $invalid = $this->subscription();
        $invalid['keys']['auth'] = 'bad';
        $this->actingAs($customer, 'customer')->postJson('/account/browser-push/subscribe', [
            'consent' => true, 'category' => 'ticket_reply', 'subscription' => $invalid,
        ])->assertUnprocessable();
        $this->assertDatabaseCount('browser_push_subscriptions', 0);
    }

    public function test_only_committed_public_replies_to_customer_tickets_enqueue_once_for_each_consented_device(): void
    {
        $customer = $this->customer();
        $one = $this->enroll($customer, 'one');
        $two = $this->enroll($customer, 'two', 'tr');
        $this->enroll($this->customer(), 'other');
        $ticket = $this->ticket($customer);
        $replyService = app(TicketReplyService::class);
        $replyService->post($ticket, null, null, 'internal fixture', internal: true);
        $replyService->closeOnly($ticket);
        $this->assertDatabaseCount('browser_push_deliveries', 0);
        $reply = $replyService->post($ticket, null, null, 'Private fixture reply', close: true);
        // A second enqueue of the same committed event is a no-op.
        app(BrowserPushOutbox::class)->enqueueCommittedReply($reply->id);
        $this->assertDatabaseCount('browser_push_deliveries', 2);
        $this->assertDatabaseHas('browser_push_deliveries', ['event_id' => $reply->id, 'subscription_id' => $one->id]);
        $this->assertDatabaseHas('browser_push_deliveries', ['event_id' => $reply->id, 'subscription_id' => $two->id]);
        $staffStarted = $customer->tickets()->create(['subject' => 'Staff started', 'department' => 'technical', 'priority' => 'normal']);
        $replyService->post($staffStarted, null, null, 'Not a reply');
        $this->assertDatabaseCount('browser_push_deliveries', 2);

        DB::beginTransaction();
        try {
            $replyService->post($ticket, null, null, 'rolled-back reply');
        } finally {
            DB::rollBack();
        }
        $this->assertDatabaseCount('browser_push_deliveries', 2);
    }

    public function test_worker_sends_localized_generic_payload_and_never_the_ticket_content(): void
    {
        $customer = $this->customer('tr');
        $device = $this->enroll($customer, 'send-fixture', 'tr');
        $ticket = $this->ticket($customer);
        $reply = app(TicketReplyService::class)->post($ticket, null, null, 'PRIVATE_REPLY_CONTENT');
        $transport = $this->fakeTransport([201]);
        $worker = app(BrowserPushWorker::class);
        $this->assertSame(1, $worker->run()['accepted']);
        $this->assertSame(0, $worker->run()['accepted']);
        $this->assertCount(1, $transport->calls);
        $payload = $transport->calls[0]['payload'];
        $this->assertSame('ServerNet | Destek', $payload['title']);
        $this->assertSame('/tr/account/tickets/'.$ticket->id, $payload['path']);
        $this->assertSame('sn-ticket-reply-'.$reply->id, $payload['tag']);
        $json = json_encode($payload);
        $this->assertStringNotContainsString('PRIVATE_REPLY_CONTENT', $json);
        $this->assertStringNotContainsString('Private fixture subject', $json);
        $this->assertStringNotContainsString($customer->email, $json);
        $this->assertDatabaseHas('browser_push_deliveries', ['subscription_id' => $device->id, 'status' => 'accepted', 'attempts' => 1]);
    }

    public function test_confirmed_transient_failure_retries_unknown_is_not_replayed_and_expired_device_is_removed(): void
    {
        $customer = $this->customer();
        $device = $this->enroll($customer, 'retry');
        $ticket = $this->ticket($customer);
        app(TicketReplyService::class)->post($ticket, null, null, 'first');
        $transport = $this->fakeTransport([503, 201, null, 410]);
        $worker = app(BrowserPushWorker::class);
        $this->assertSame(1, $worker->run()['retry']);
        $this->assertSame(0, $worker->run()['accepted']);
        $this->travel(61)->seconds();
        $this->assertSame(1, $worker->run()['accepted']);
        $this->assertSame($transport->calls[0]['topic'], $transport->calls[1]['topic']);
        app(TicketReplyService::class)->post($ticket, null, null, 'second');
        $this->assertSame(1, $worker->run()['unknown']);
        $this->travel(10)->minutes();
        $worker->run();
        $this->assertCount(3, $transport->calls);
        app(TicketReplyService::class)->post($ticket, null, null, 'third');
        $this->assertSame(1, $worker->run()['expired']);
        $this->assertDatabaseMissing('browser_push_subscriptions', ['id' => $device->id]);
    }

    public function test_revoked_or_wrong_owner_deliveries_are_not_sent(): void
    {
        $customer = $this->customer();
        $device = $this->enroll($customer, 'owner-check');
        $otherTicket = $this->ticket($this->customer());
        $otherReply = app(TicketReplyService::class)->post($otherTicket, null, null, 'other');
        BrowserPushDelivery::create([
            'subscription_id' => $device->id, 'event' => 'ticket_reply', 'event_id' => $otherReply->id,
            'status' => 'pending', 'next_attempt_at' => now(),
        ]);
        $transport = $this->fakeTransport([]);
        $worker = app(BrowserPushWorker::class);
        $this->assertSame(1, $worker->run()['suppressed']);
        $ticket = $this->ticket($customer);
        app(TicketReplyService::class)->post($ticket, null, null, 'reply');
        $customer->forceFill(['session_version' => (int) $customer->session_version + 1])->save();
        $this->assertSame(1, $worker->run()['suppressed']);
        $this->assertCount(0, $transport->calls);
    }

    public function test_live_updates_only_include_new_visible_messages_for_the_ticket_owner(): void
    {
        $customer = $this->customer('en');
        $ticket = $this->ticket($customer);
        $initial = $ticket->messages()->max('id');
        $ticket->addMessage('staff', null, null, 'PRIVATE_INTERNAL_NOTE', internal: true);
        $reply = $ticket->addMessage('staff', null, null, '<b>Fixture reply</b>');
        $url = '/en/account/tickets/'.$ticket->id.'/updates?after='.$initial;
        $this->actingAs($this->customer(), 'customer')->getJson($url)->assertNotFound();
        $result = $this->actingAs($customer, 'customer')->getJson($url)->assertOk()
            ->assertJsonPath('count', 1)->assertJsonPath('last_id', (string) $reply->id);
        $html = $result->json('html');
        $this->assertStringContainsString('&lt;b&gt;Fixture reply&lt;/b&gt;', $html);
        $this->assertStringNotContainsString('PRIVATE_INTERNAL_NOTE', $html);
        $this->getJson('/en/account/tickets/'.$ticket->id.'/updates?after='.$reply->id)
            ->assertOk()->assertJsonPath('count', 0)->assertJsonPath('html', '');
    }

    public function test_real_locked_transport_encrypts_synthetic_payload_and_reads_response_without_network(): void
    {
        $client = new class implements ClientInterface
        {
            public array $requests = [];

            public function sendRequest(RequestInterface $request): ResponseInterface
            {
                $this->requests[] = $request;

                return new Response(201);
            }
        };
        $payload = ['title' => 'Synthetic test', 'body' => 'PRIVATE_TEST_PAYLOAD'];
        $result = (new StandardWebPushTransport($client))->send($this->subscription('transport-fixture'), $payload, 'fixture', 120);
        $this->assertSame(201, $result);
        $this->assertCount(1, $client->requests);
        $request = $client->requests[0];
        $this->assertSame('fcm.googleapis.com', $request->getUri()->getHost());
        $this->assertSame('aes128gcm', $request->getHeaderLine('Content-Encoding'));
        $this->assertNotSame('', $request->getHeaderLine('Authorization'));
        $this->assertStringNotContainsString('PRIVATE_TEST_PAYLOAD', (string) $request->getBody());
    }
}
