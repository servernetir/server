<?php

namespace Tests\Feature;

use App\Models\Customer;
use App\Models\Invoice;
use App\Models\Product;
use App\Support\InternationalMarket;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class CustomerFlowLanguageTest extends TestCase
{
    use RefreshDatabase;

    public static function languages(): array
    {
        return array_map(fn ($code) => [$code], array_keys(InternationalMarket::LANGUAGES));
    }

    #[\PHPUnit\Framework\Attributes\DataProvider('languages')]
    public function test_customer_pages_errors_and_return(string $lang): void
    {
        Http::preventStrayRequests();
        config(['international-market.console_store_locales' => InternationalMarket::PILOT_LOCALES]);
        $prefix = match ($lang) {'fa'=>'', 'tr'=>'/tr', default=>'/en'};
        $customer = Customer::create(['email'=>'flow@example.test','phone'=>'09123456789',
            'password'=>'test-only','status'=>'active','locale'=>'fa']);
        $this->actingAs($customer,'customer');
        $invoice = Invoice::create(['customer_id'=>$customer->id, 'kind'=>'service', 'currency_code'=>'IRT',
            'subtotal'=>250000, 'tax'=>0, 'total'=>250000, 'paid'=>0, 'status'=>'unpaid', 'issued_at'=>now()]);
        $base = $prefix.'/account';
        $this->get($base.'?panel_lang='.$lang)->assertOk();
        $server = \App\Models\Server::create(['name'=>'VPS-DE','type'=>'vps','country'=>'DE','status'=>'active']);
        Product::create(['name'=>'Fixed VPS DE','slug'=>'fixed-vps-de','category'=>'vps','server_id'=>$server->id,
            'base_price_eur'=>'2','cycle'=>'monthly','is_active'=>true]);
        $html = '<html lang="'.$lang.'"';
        foreach (['order/fixed-vps-de','services','hosting','servers','other','dns','profile','domains','bank','security','tickets','tickets/new',
            'invoices','invoices/'.$invoice->id,'topup','cloud-store','invoices/'.$invoice->id.'/print','api','ai','reseller'] as $path) {
            $r=$this->get($base.'/'.$path);
            $this->assertSame(200, $r->status(), $lang.'/'.$path.' '.$r->headers->get('location'));
            $this->assertStringContainsString($html,substr($r->getContent(),0,500),$lang.'/'.$path);
        }
        $this->get($base.'/verify')->assertRedirect(url($base.'/profile'));
        $this->get($base.'/invoices/'.$invoice->id.'/print')->assertSee('dir="'.locale_direction($lang).'"',false);
        $response = $this->from($base.'/topup')->post($base.'/topup', ['amount'=>'not numeric','panel_lang'=>'fa'])
            ->assertSessionHasErrors(['amount'=>trans('customer-flow.integer',[],$lang)]);
        $this->withCookie(config('session.cookie'), $response->getCookie(config('session.cookie'))->getValue());
        $this->get($base.'/topup')->assertSee(trans('customer-flow.integer',[],$lang));
        $this->assertSame(1,Invoice::count());
        $this->assertSame(trans('customer-flow.currency',[],$lang), \App\Support\PanelText::text(trans('customer-flow.currency',[],'fa')));
        $this->assertSame(trans('ui.cvb_mode_hourly',[],$lang), __('ui.cvb_mode_hourly'));
        foreach (['monthly','quarterly','semiannual','yearly'] as $cycle) {
            $this->assertSame(config('billing.cycles.'.$cycle.'.label.'.$lang), \App\Models\Service::labelFor($cycle));
        }
        $return=$this->get('/payment/callback/zarinpal?Authority=NOPE&panel_lang=tr')->assertOk();
        $return->assertSee($html,false)->assertSee(trans('panel.payment_unknown',[],$lang));
        $this->assertSame('unpaid',$invoice->fresh()->status);
        $this->assertSame('fa',$customer->fresh()->locale);
        foreach (['404','429','500','503'] as $error) {
            $this->assertStringContainsString($html,view('errors.'.$error)->render());
        }
        if (in_array($lang,InternationalMarket::PILOT_LOCALES,true)) {
            $product = new Product(['category'=>'shared','name'=>'محصول تستی']);
            $this->assertStringContainsString(trans('panel.category_shared',[],$lang),$product->displayName());
            $this->get('/en/account?panel_lang=en')->assertOk();
            $this->get('/'.$lang.'/account/cloud-store')->assertOk()->assertSessionHas('account.language.'.$customer->id,$lang);
            $this->get('/en/account/invoices')->assertSee($html,false);
        }
    }
}
