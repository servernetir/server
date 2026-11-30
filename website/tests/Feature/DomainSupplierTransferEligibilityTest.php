<?php

namespace Tests\Feature;

use App\Models\{Customer, Domain, DomainQuote, DomainSupplierAccount, Invoice};
use App\Services\Domain\{DomainProcurement, DomainRegistrar, DomainTransfer, OpenProviderClient, TldGate};
use Illuminate\Foundation\Testing\RefreshDatabase;
use Mockery;
use Tests\TestCase;

class DomainSupplierTransferEligibilityTest extends TestCase
{
    use RefreshDatabase;

    private const LOCALES = ['fa', 'en', 'tr', 'ru', 'az', 'fr', 'ar'];

    private DomainProcurement $pricing;
    private DomainTransfer $transfer;
    private DomainSupplierAccount $destination;

    protected function setUp(): void
    {
        parent::setUp();
        config(['domain_suppliers.enabled' => true]);
        $this->destination = DomainSupplierAccount::create(['provider' => 'joker', 'environment' => 'production', 'label' => 'Explicit destination']);
        config(['domain_suppliers.transfer_account_id' => $this->destination->id]);
        $this->pricing = Mockery::mock(DomainProcurement::class);
        $this->pricing->shouldReceive('enabled')->andReturn(true);
        app()->instance(DomainProcurement::class, $this->pricing);
        $op = Mockery::mock(OpenProviderClient::class);
        $op->shouldNotReceive('check');
        $this->transfer = new DomainTransfer($op, new DomainRegistrar($op));
    }

    public function test_incoming_transfer_uses_explicit_destination_instead_of_global_openprovider(): void
    {
        $quote = new DomainQuote(['domain' => 'external.example', 'operation' => 'transfer']);
        $quote->id = 123;
        $this->pricing->shouldReceive('quoteTransfer')->once()->withArgs(fn ($name, $months, $account) => $name === 'external.example'
            && $months === 12 && $account->id === $this->destination->id)->andReturn($quote);
        $result = $this->transfer->eligibility('external', 'example');
        $this->assertTrue($result['ok']);
        $this->assertSame(123, $result['quote_id']);
    }

    public function test_no_configured_destination_is_an_actionable_unavailable_state(): void
    {
        config(['domain_suppliers.transfer_account_id' => null]);
        $this->pricing->shouldNotReceive('quoteTransfer');
        $originalLocale = app()->getLocale();
        try {
            foreach (self::LOCALES as $locale) {
                app()->setLocale($locale);
                $copy = require lang_path($locale.'/domain-suppliers.php');
                $this->assertSame([
                    'ok' => false,
                    'reason' => 'transfer_destination_required',
                    'message' => $copy['review_required'],
                ], $this->transfer->eligibility('external', 'example'), $locale);
            }
        } finally {
            app()->setLocale($originalLocale);
        }
    }

    public function test_legacy_rejections_use_native_preflight_messages_without_changing_the_transfer_gate(): void
    {
        $legacyPricing = Mockery::mock(DomainProcurement::class);
        $legacyPricing->shouldReceive('enabled')->andReturn(false);
        $legacyPricing->shouldNotReceive('quoteTransfer');
        app()->instance(DomainProcurement::class, $legacyPricing);
        TldGate::block('net', 'synthetic-gate');
        $owner = Customer::create(['email' => 'owner@example.test', 'password' => bcrypt('x'), 'status' => 'active']);
        Domain::create(['customer_id' => $owner->id, 'domain' => 'local.com', 'sld' => 'local', 'tld' => 'com', 'registrar' => 'openprovider', 'status' => 'active']);
        $invoiceCount = Invoice::count();
        $domainCount = Domain::count();

        $registrar = Mockery::mock(OpenProviderClient::class);
        foreach ([
            'lookup-error' => ['ok' => false, 'message' => 'synthetic-provider-detail'],
            'lookup-empty' => ['ok' => true, 'results' => []],
            'unused' => ['ok' => true, 'results' => [['status' => 'free']]],
            'local' => ['ok' => true, 'results' => [['status' => 'unavailable']]],
        ] as $label => $response) {
            $registrar->shouldReceive('check')->with([['name' => $label, 'extension' => 'com']])
                ->times(count(self::LOCALES))->andReturn($response);
        }
        $transfer = new DomainTransfer($registrar, new DomainRegistrar($registrar));
        $originalLocale = app()->getLocale();
        try {
            foreach (self::LOCALES as $locale) {
                app()->setLocale($locale);
                $copy = require lang_path($locale.'/domain-suppliers.php');
                foreach ([
                    ['unused', 'ir', 'tld_not_sold', 'tld_not_sold'],
                    ['unused', 'net', 'tld_blocked', 'tld_blocked'],
                    ['lookup-error', 'com', 'lookup_failed', 'lookup_failed'],
                    ['lookup-empty', 'com', 'lookup_failed', 'lookup_unclear'],
                    ['unused', 'com', 'not_registered', 'not_registered'],
                    ['local', 'com', 'already_ours', 'already_ours'],
                ] as [$label, $tld, $reason, $key]) {
                    $message = str_replace(':tld', $tld, $copy['transfer_preflight'][$key]);
                    $actual = $transfer->eligibility($label, $tld);
                    $this->assertSame(['ok' => false, 'reason' => $reason, 'message' => $message],
                        $actual, "$locale/$key");
                    $this->assertStringNotContainsString('synthetic-provider-detail', $actual['message']);
                }
            }
        } finally {
            app()->setLocale($originalLocale);
        }
        $this->assertDatabaseCount('invoices', $invoiceCount);
        $this->assertDatabaseCount('domains', $domainCount);
    }

    public function test_existing_local_domain_never_becomes_an_automatic_incoming_transfer(): void
    {
        $customer = Customer::create(['email' => 'local@example.test', 'phone' => '09123456789', 'password' => bcrypt('x'), 'status' => 'active']);
        Domain::create(['customer_id' => $customer->id, 'domain' => 'external.example', 'sld' => 'external', 'tld' => 'example', 'registrar' => 'openprovider', 'status' => 'active']);
        $this->pricing->shouldNotReceive('quoteTransfer');
        $this->assertSame('already_ours', $this->transfer->eligibility('external', 'example')['reason']);
    }

    public function test_transfer_quote_error_does_not_claim_domain_is_free_or_transferable(): void
    {
        $this->pricing->shouldReceive('quoteTransfer')->once()->andThrow(new \RuntimeException('private-provider-data'));
        $result = $this->transfer->eligibility('external', 'example');
        $this->assertFalse($result['ok']);
        $this->assertSame('transfer_eligibility_unconfirmed', $result['reason']);
        $this->assertStringNotContainsString('private-provider-data', $result['message']);
    }
}
