<?php

namespace Tests\Feature;

use App\Mail\TemplateMail;
use App\Models\Customer;
use App\Models\Product;
use App\Models\Server;
use App\Models\Service;
use App\Services\Billing\AutomaticHostingRenewal;
use App\Services\Billing\RenewalTerms;
use App\Services\Billing\ServiceRenewals;
use App\Services\Notify\CustomerNotifier;
use App\Services\ProductPricing;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Client\Factory;
use Illuminate\Mail\MailManager;
use Illuminate\Mail\Transport\ArrayTransport;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Mail;
use Tests\TestCase;

class AutomaticHostingRenewalTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        config(['billing.internal_service_ids' => []]);
        $this->travelTo(now()->setDate(2026, 11, 14)->startOfDay());
        Http::swap(new Factory);
        Http::preventStrayRequests();
        Mail::fake();
        $pricing = \Mockery::mock(ProductPricing::class)->makePartial();
        $pricing->shouldReceive('rate')->andReturn(100000);
        $this->app->instance(ProductPricing::class, $pricing);
    }

    private function fixtures(string $type = 'whm', string $status = 'active'): array
    {
        $c = Customer::create(['email' => uniqid().'@example.test', 'phone' => '0912'.random_int(1000000, 9999999),
            'password' => 'fixture', 'status' => 'active', 'locale' => 'fa']);
        $server = Server::create(['name' => 'Fixture', 'type' => $type, 'hostname' => 'panel.example.test',
            'username' => 'admin', 'api_token' => 'fixture', 'status' => 'active', 'country' => 'IR']);
        $p = Product::create(['name' => 'Fixture plan', 'slug' => 'fixture-hosting-'.uniqid(), 'category' => $type === 'directadmin' ? 'directadmin' : 'shared',
            'group' => $type === 'plesk' ? 'windows' : 'woocommerce', 'plan' => 'fixture-plan-'.uniqid(), 'currency_code' => 'IRT',
            'base_price_eur' => '5.90', 'base_setup_eur' => '8', 'tax_percent' => 10, 'cycle' => 'monthly', 'is_active' => true]);
        $s = Service::create(['customer_id' => $c->id, 'server_id' => $server->id, 'name' => $p->name,
            'plan' => $p->plan, 'domain' => 'fixture.example.test', 'username' => 'fixture', 'currency_code' => 'IRT',
            'cycle' => 'monthly', 'price' => 590000, 'tax_percent' => 10, 'status' => $status, 'provision_status' => 'done',
            'activated_at' => '2026-10-30', 'next_due_at' => $status === 'suspended' ? '2026-11-05' : '2026-11-30']);

        return [$s, $p];
    }

    public function test_both_directions_all_cycles_follow_manual_quote_and_one_increase_notice(): void
    {
        foreach (['monthly', 'quarterly', 'semiannual', 'yearly'] as $cycle) {
            foreach ([1, -1] as $direction) {
                Mail::fake();
                [$s, $p] = $this->fixtures();
                $now = $p->priceForCycle($cycle, 'IR');
                $s->update(['cycle' => $cycle, 'price' => $now - $direction * 110000, 'next_due_at' => '2026-11-18']);
                $q = app(ServiceRenewals::class)->options($s)[$cycle];
                $inv = RenewalTerms::ensureInvoice($s);
                $this->assertSame([$q['price'], $q['tax'], $q['total']], [$inv->subtotal, $inv->tax, $inv->total]);
                $this->assertSame($now, $s->fresh()->price);
                $this->assertSame('2026-11-18', $s->fresh()->next_due_at->toDateString());
                $this->assertSame($cycle, $s->fresh()->cycle);
                $this->assertStringContainsString('تومان', $inv->items()->sole()->description);
                $p->update(['base_price_eur' => '30']);
                $this->assertSame($inv->id, RenewalTerms::ensureInvoice($s)->id);
                $this->assertSame($q['total'], $inv->fresh()->total);
                app(AutomaticHostingRenewal::class)->recover();
                $this->assertSame(1, $s->invoices()->count());
                Mail::assertSentCount($direction > 0 ? 1 : 0);
                if ($direction > 0) {
                    Mail::assertSent(TemplateMail::class, fn ($m) => $m->hasTo($s->customer->email)
                        && str_contains($m->bodyHtml, fa_num(number_format($q['total'])))
                        && str_contains($m->bodyHtml, fa_num(number_format($s->total())))
                        && str_contains($m->bodyHtml, 'console.servernet.cloud')
                        && str_contains($m->title, 'افزایش'));
                }
            }
        }
    }

    public function test_only_after_commit_and_recover_queued_but_not_ambiguous_dispatch(): void
    {
        [$s] = $this->fixtures();
        $s->update(['price' => 130000]);
        DB::beginTransaction();
        RenewalTerms::ensureInvoice($s);
        Mail::assertNothingSent();
        DB::rollBack();
        $this->assertSame(130000, $s->fresh()->price);
        $this->assertSame(0, $s->invoices()->count());
        app(AutomaticHostingRenewal::class)->recover();
        Mail::assertNothingSent();

        $s->customer->update(['locale' => 'tr']);
        $inv = RenewalTerms::ensureInvoice($s);
        Mail::assertSent(TemplateMail::class, fn ($m) => $m->locale === 'tr'
            && str_contains($m->bodyHtml, '2026-11-30') && str_contains($m->bodyHtml, '/tr/'));
        Mail::fake();
        $meta = $s->fresh()->provision_meta;
        $meta['hosting_renewal_notice']['status'] = 'queued';
        $s->update(['provision_meta' => $meta]);
        app(AutomaticHostingRenewal::class)->recover();
        app(AutomaticHostingRenewal::class)->recover();
        Mail::assertSentCount(1);
        $meta['hosting_renewal_notice']['status'] = 'sending';
        $s->refresh()->update(['provision_meta' => $meta]);
        app(AutomaticHostingRenewal::class)->recover();
        Mail::assertSentCount(1);
        $inv->update(['status' => 'canceled']);
        $meta['hosting_renewal_notice']['status'] = 'queued';
        $s->refresh()->update(['provision_meta' => $meta]);
        app(AutomaticHostingRenewal::class)->recover();
        $this->assertSame('obsolete', $s->fresh()->provision_meta['hosting_renewal_notice']['status']);
        Mail::assertSentCount(1);
    }

    public function test_stale_worker_open_invoice_and_ambiguous_plan_cannot_reprice(): void
    {
        [$s,$p] = $this->fixtures();
        $s->update(['price' => 120000]);
        $p->replicate()->forceFill(['slug' => 'duplicate-match'])->save();
        $this->assertNull(app(AutomaticHostingRenewal::class)->quote($s));
        $s->fresh()->update(['next_due_at' => '2027-01-02']);
        $this->assertNull(RenewalTerms::ensureInvoice($s));
        $inv = RenewalTerms::ensureInvoice($s->fresh());
        $this->assertSame(120000, $inv->subtotal);
        $this->assertSame(120000, $s->fresh()->price);
        Mail::assertNothingSent();
    }

    public function test_no_unannounced_late_raise_or_invalid_fx_and_storage_excluded(): void
    {
        [$s,$p] = $this->fixtures();
        $s->update(['price' => 120000, 'next_due_at' => '2026-11-14']);
        $this->assertSame(120000, RenewalTerms::ensureInvoice($s)->subtotal);
        [$s,$p] = $this->fixtures();
        $p->update(['group' => 'backup']);
        $this->assertNull(app(AutomaticHostingRenewal::class)->quote($s));
        $p->update(['group' => 'wordpress', 'base_price_eur' => '0']);
        $this->assertNull(app(AutomaticHostingRenewal::class)->quote($s));
        $s->update(['billing_mode' => 'hourly']);
        $this->assertNull(RenewalTerms::ensureInvoice($s));
        Mail::assertNothingSent();
    }

    public function test_two_automatic_runs_apply_one_price_and_do_not_recharge(): void
    {
        [$s,$p] = $this->fixtures('plesk');
        $s->update(['price' => 250000, 'cycle' => 'quarterly', 'next_due_at' => '2026-11-17']);
        $this->artisan('services:renew-due')->assertSuccessful();
        $this->artisan('services:renew-due')->assertSuccessful();
        $inv = $s->invoices()->sole();
        $this->assertSame($p->priceForCycle('quarterly', 'IR'), $inv->subtotal);
        $this->assertSame('unpaid', $inv->status);
        $this->assertSame(0, $inv->payments()->count());
        Mail::assertSentCount(1);
    }

    public function test_seven_day_job_and_five_day_job_share_one_invoice_and_one_increase_email(): void
    {
        [$s,$p] = $this->fixtures();
        $s->update(['cycle' => 'semiannual', 'price' => 120000, 'next_due_at' => '2026-11-21']);
        $spy = \Mockery::mock(CustomerNotifier::class);
        $spy->shouldReceive('templated')->once()->andReturn(true);
        $this->app->instance(CustomerNotifier::class, $spy);
        $this->artisan('services:lifecycle')->assertSuccessful();
        $this->artisan('services:lifecycle')->assertSuccessful();
        $this->artisan('services:renew-due', ['--days' => 7])->assertSuccessful();
        $this->assertSame(7, $s->fresh()->reminder_stage);
        $this->assertSame($p->priceForCycle('semiannual', 'IR'), $s->invoices()->sole()->subtotal);
        Mail::assertSentCount(1);
    }

    public function test_unchanged_renewal_and_missing_recipient_do_not_trigger_mail(): void
    {
        [$s,$p] = $this->fixtures();
        $s->update(['price' => $p->priceForCycle('monthly', 'IR')]);
        $this->assertSame($s->total(), RenewalTerms::ensureInvoice($s)->total);
        [$s] = $this->fixtures();
        $s->update(['price' => 190000]);
        $s->customer->update(['email' => 'invalid']);
        $this->assertSame(190000, RenewalTerms::ensureInvoice($s)->subtotal);
        Mail::assertNothingSent();
    }

    public function test_real_mailable_renders_in_memory_and_accepted_notice_is_not_replayed(): void
    {
        config(['mail.mailers.smtp' => ['transport' => 'array']]);
        Mail::swap(new MailManager($this->app));
        $mailer = Mail::mailer('smtp');
        $this->assertInstanceOf(ArrayTransport::class, $mailer->getSymfonyTransport());
        [$s] = $this->fixtures();
        $s->customer->update(['locale' => 'en']);
        $s->update(['price' => 120000]);
        RenewalTerms::ensureInvoice($s);
        app(AutomaticHostingRenewal::class)->recover();
        $this->assertSame('accepted', $s->fresh()->provision_meta['hosting_renewal_notice']['status']);
        $email = $mailer->getSymfonyTransport()->messages()->sole()->getOriginalMessage();
        $this->assertStringContainsString('price increase', $email->getSubject());
        $this->assertStringContainsString('132,000', $email->getHtmlBody());
        $this->assertStringContainsString('2026-11-30', $email->getHtmlBody());
    }
}
