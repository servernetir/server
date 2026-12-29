<?php

namespace Tests\Feature;

use App\Models\{CloudImage, CloudLocation, CloudPlan, Customer, CustomerProfile, Invoice, Service, Setting};
use App\Services\Customer\{CloudPublicLabel, IranSalesVisibility, PersianCloudSales};
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Tests\Support\SeedsCatalogPricing;
use Tests\TestCase;

class PersianCloudSalesTest extends TestCase
{
    use RefreshDatabase, SeedsCatalogPricing;

    protected function setUp(): void
    {
        parent::setUp();
        Http::preventStrayRequests();
        config(['services.gtm.enabled' => false]);
        Setting::put('pricing_rate_override', '100000');
        $this->seedCatalogPricing();
        CloudLocation::create(['code' => 'ir-tehran', 'country' => 'IR', 'city' => 'Tehran', 'is_active' => true]);
        $this->plan('arvan', 'ir-tehran');
        CloudImage::create(['provider' => 'arvan', 'provider_ref' => 'fixture-image', 'key' => 'ubuntu-24.04',
            'kind' => 'os', 'family' => 'ubuntu', 'label' => 'Ubuntu 24.04', 'arch' => 'x86',
            'min_disk_gb' => 5, 'min_ram_mb' => 0, 'is_active' => true]);
    }

    private function plan(string $provider, string $location): CloudPlan
    {
        return CloudPlan::create([
            'provider' => $provider, 'provider_ref' => 'fixture-'.$provider.'-'.$location, 'provider_location' => $location,
            'location_code' => $location, 'public_name' => $provider === 'arvan' ? 'ArvanCloud 2C' : 'CV-2-4',
            'slug' => 'cv-2c-4g-40d-'.$location, 'vcpu' => 2, 'ram_mb' => 4096, 'disk_gb' => 40,
            'disk_type' => 'nvme', 'traffic_gb' => 1000, 'cpu_kind' => 'shared', 'arch' => 'x86',
            'cost_eur_cents' => $provider === 'arvan' ? 100 : 200, 'price_irt' => 500000,
            'price_eur_cents' => 500, 'is_active' => true, 'in_stock' => true,
        ]);
    }

    private function customer(string $locale): Customer
    {
        $customer = Customer::create(['email' => 'lang@example.test', 'phone' => '09000000000',
            'status' => 'active', 'locale' => $locale]);
        CustomerProfile::create(['customer_id' => $customer->id, 'is_default' => true,
            'type' => 'individual', 'status' => 'verified', 'email' => $customer->email, 'mobile' => $customer->phone]);
        $customer->identityVerification()->create([
            'national_id_enc' => 'synthetic', 'national_id_hash' => hash('sha256', $customer->email),
            'birth_date' => '1990-01-01', 'mobile' => $customer->phone, 'status' => 'verified', 'shahkar_matched' => true,
        ]);

        return $customer;
    }

    public function test_fa_guest_can_browse_without_buying_and_foreign_markets_cannot_see_rows_or_images(): void
    {
        app()->setLocale('fa');
        $this->assertTrue(PersianCloudSales::allows());
        $this->assertFalse(PersianCloudSales::canBuy(null));
        $this->assertSame('ServerNet VPS', CloudPlan::shelf('ir-tehran', storefront: true)->firstOrFail()->storefrontName());
        $this->assertSame('ServerNet VPS', CloudPublicLabel::safe('ابر آروان'));
        $this->assertSame('CV-2-4', CloudPublicLabel::safe('CV-2-4'));
        $this->assertCount(1, CloudImage::catalog(storefront: true));
        $locales = ['en', 'tr', 'az', 'ru', 'ar', 'fr'];
        foreach ($locales as $locale) {
            $this->assertFalse(IranSalesVisibility::allowsUrl('/'.$locale.'/vps/iran'));
        }
        foreach ($locales as $locale) {
            app()->setLocale($locale);
            $this->assertFalse(PersianCloudSales::allows());
            $this->assertCount(0, CloudPlan::offers('ir-tehran', storefront: true));
            $this->assertCount(0, CloudPlan::shelf('ir-tehran', storefront: true));
            $this->assertCount(0, CloudImage::catalog(storefront: true));
        }
        // Unscoped inventory is still available for owners and internal management.
        $this->assertCount(1, CloudImage::catalog());
        $this->assertCount(1, CloudPlan::shelf('ir-tehran'));
    }

    public function test_foreign_account_cannot_use_a_fa_page_or_a_non_iranian_alias_and_shared_skus_stay_available(): void
    {
        app()->setLocale('fa');
        $this->actingAs($this->customer('en'), 'customer');
        request()->merge(['locale' => 'fa', 'language' => 'fa']);
        $this->assertFalse(PersianCloudSales::allows());
        $alias = $this->plan('arvan', 'de-frankfurt');
        $selection = ['plan' => $alias->slug, 'location' => $alias->location_code];
        $this->assertFalse(PersianCloudSales::allowsSelection($selection));
        $this->assertNull(CloudPlan::bestForSlug($alias->slug, includeArvan: false));
        $other = $this->plan('hetzner', 'de-frankfurt');
        $this->assertTrue(PersianCloudSales::allowsSelection($selection));
        $this->assertSame($other->id, CloudPlan::offers('de-frankfurt', storefront: true)->get($alias->slug)?->id);
        $this->assertSame($other->id, CloudPlan::shelf('de-frankfurt', storefront: true)->get($alias->slug)?->id);
    }

    public function test_account_request_and_verification_must_all_agree(): void
    {
        app()->setLocale('fa');
        $customer = $this->customer('fa');
        $this->assertTrue(PersianCloudSales::canBuy($customer));
        request()->attributes->set('api_customer', new Customer(['locale' => 'en']));
        $this->assertFalse(PersianCloudSales::canBuy($customer));
        request()->attributes->remove('api_customer');
        request()->attributes->set('account_display_language', 'tr');
        $this->assertFalse(PersianCloudSales::canBuy($customer));
        request()->attributes->remove('account_display_language');
        $customer->identityVerification()->update(['shahkar_matched' => false]);
        $this->assertFalse(PersianCloudSales::canBuy($customer));
    }

    public function test_iran_landing_and_navigation_use_persian_visibility_and_public_quotes_only(): void
    {
        $entry = ['route' => ['catalog', ['category' => 'vps', 'slug' => 'iran']]];
        $this->get('/vps/iran')->assertOk()->assertSee('id="ir-vps-picker"', false)
            ->assertSee('احراز هویت برای خرید')->assertDontSee('ArvanCloud')->assertDontSee('fixture-arvan');
        $this->assertTrue(IranSalesVisibility::allowsItem($entry, 'vps'));
        $this->get('/en/vps/iran')->assertNotFound();
        $this->get('/tr/vps/iran')->assertNotFound();
        $this->actingAs($this->customer('en'), 'customer');
        $this->get('/vps/iran')->assertNotFound();
        $this->assertFalse(IranSalesVisibility::allowsItem($entry, 'vps'));
        $this->assertFalse(IranSalesVisibility::allowsUrl('/vps/iran'));
        $this->assertTrue(IranSalesVisibility::allowsItem(['slug' => 'germany'], 'vps'));
        $this->assertDatabaseCount('invoices', 0);
        $this->assertDatabaseCount('services', 0);
    }

    public function test_customer_api_keeps_legacy_services_manageable_and_redacts_supplier_labels_without_rewriting_invoices(): void
    {
        $owner = $this->customer('en');
        $service = Service::create(['customer_id' => $owner->id, 'name' => 'VPS ArvanCloud', 'currency_code' => 'IRT',
            'price' => 500000, 'cycle' => 'monthly', 'status' => 'active', 'cloud_plan_id' => CloudPlan::firstOrFail()->id]);
        $invoice = Invoice::create(['customer_id' => $owner->id, 'service_id' => $service->id,
            'kind' => 'service', 'currency_code' => 'IRT', 'number' => 'FIXTURE-LEGACY',
            'subtotal' => 500000, 'tax' => 0, 'total' => 500000, 'paid' => 0, 'status' => 'unpaid']);
        $item = $invoice->items()->create(['title' => 'ابر آروان', 'description' => 'ArvanCloud',
            'quantity' => 1, 'unit_price' => 500000, 'line_total' => 500000, 'tax_rate_bp' => 0, 'tax_amount' => 0]);
        request()->attributes->set('api_customer', $owner);
        $api = app(\App\Http\Controllers\Api\CustomerApiController::class);
        $this->assertSame('ServerNet VPS', $api->service(request(), (string) $service->id)->getData(true)['data']['name']);
        $details = $api->invoice(request(), (string) $invoice->id)->getData(true)['data'];
        $this->assertSame('ServerNet VPS', $details['items'][0]['title']);
        $this->assertSame('ServerNet VPS', $details['items'][0]['description']);
        $this->assertSame(500000, $details['total']);
        $this->assertSame('ArvanCloud', $item->fresh()->description);
    }

    public function test_unpaid_initial_invoice_rechecks_locale_but_paid_and_renewing_services_are_unaffected(): void
    {
        $customer = $this->customer('en');
        $this->actingAs($customer, 'customer');
        $service = Service::create(['customer_id' => $customer->id, 'name' => 'VPS', 'currency_code' => 'IRT',
            'price' => 500000, 'cycle' => 'monthly', 'status' => 'pending', 'cloud_plan_id' => CloudPlan::firstOrFail()->id]);
        $invoice = Invoice::create(['customer_id' => $customer->id, 'service_id' => $service->id,
            'kind' => 'service', 'currency_code' => 'IRT', 'number' => 'FIXTURE-INITIAL',
            'subtotal' => 500000, 'tax' => 0, 'total' => 500000, 'paid' => 0, 'status' => 'unpaid']);
        foreach (['pay-credit', 'bank-transfer'] as $action) {
            $this->post('/account/invoices/'.$invoice->id.'/'.$action)->assertNotFound();
        }
        $this->assertSame(0, $invoice->fresh()->paid);
        $this->assertDatabaseCount('credit_ledger', 0);
        $settled = clone $invoice;
        $settled->forceFill(['status' => 'paid', 'paid' => $invoice->total]);
        PersianCloudSales::authorizeInitialInvoice($settled, null);
        $service->update(['status' => 'active']);
        PersianCloudSales::authorizeInitialInvoice($invoice, $customer);
        $this->assertSame('active', $service->fresh()->status);
        Http::assertNothingSent();
    }

    public function test_direct_foreign_browse_draft_and_both_payment_modes_are_blocked_before_billing(): void
    {
        $selection = ['location' => 'ir-tehran', 'plan' => 'cv-2c-4g-40d-ir-tehran',
            'image' => 'ubuntu-24.04', 'cycle' => 'monthly', 'locale' => 'fa'];
        $this->get('/tr/account/cloud-store?loc=ir-tehran')->assertNotFound();
        $this->post('/en/account/cloud-store/continue', $selection)->assertNotFound();
        $this->actingAs($this->customer('en'), 'customer');
        foreach (['cycle', 'hourly'] as $mode) {
            $this->post('/account/cloud-store', $selection + ['billing_mode' => $mode])->assertSessionHasErrors('plan');
        }
        $this->assertDatabaseCount('invoices', 0);
        $this->assertDatabaseCount('services', 0);
        $this->assertDatabaseCount('credit_ledger', 0);
        Http::assertNothingSent();
    }
}
