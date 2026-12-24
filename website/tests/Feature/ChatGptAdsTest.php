<?php

namespace Tests\Feature;

use App\Models\Customer;
use App\Models\Setting;
use App\Services\Studio\ChatGptAds;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;
use Tests\Feature\Concerns\AiGatewayFixture;
use Tests\TestCase;

class ChatGptAdsTest extends TestCase
{
    use RefreshDatabase, AiGatewayFixture;

    private const PAGE = '/account/studio/chatgpt-ads';
    private const SECRET = 'fake-only-not-a-credential';
    private Customer $customer;
    private array $calls = [];
    private array $account = [];
    private bool $block = false;
    private bool $timeout = false;
    private bool $badReport = false;

    protected function setUp(): void
    {
        parent::setUp();
        Storage::fake('local');
        Http::preventStrayRequests();
        Http::fake(function (Request $request) {
            $url = $request->url();
            $path = parse_url($url, PHP_URL_PATH);
            $this->calls[] = [$path, $request];
            if (! str_starts_with($url, 'https://api.ads.openai.com/v1/')
                || ! $request->hasHeader('Authorization', 'Bearer '.self::SECRET)) {
                return Http::response([], 401);
            }
            return match ($path) {
                '/v1/ad_account' => Http::response($this->account + [
                    'id'=>'adacct_test', 'status'=>'active', 'legal_name'=>'Example Ltd',
                    'url'=>'https://example.org/', 'currency_code'=>'USD', 'timezone'=>'UTC',
                    'review'=>['status'=>'approved'], 'account_integrity_review'=>['review'=>['status'=>'approved']],
                ]),
                '/v1/upload' => Http::response(['file_id'=>'file_123']),
                '/v1/campaigns' => $this->timeout ? Http::response(['error'=>self::SECRET], 504)
                    : Http::response(['id'=>'cmp_1','geographic_targeting_blocked'=>$this->block] + $request->data()),
                '/v1/ad_groups' => Http::response(['id'=>'group_1'] + $request->data()),
                '/v1/ads' => Http::response(['id'=>'ad_1'] + $request->data()),
                '/v1/ads/ad_1' => Http::response(['id'=>'ad_1','review_status'=>'in_review','status'=>'paused']),
                '/v1/campaigns/cmp_1/insights' => Http::response(['data'=>[[
                    'campaign_id'=>'cmp_1','campaign_impressions'=>10,'campaign_clicks'=>2,'campaign_spend'=>1.25,
                ]], 'has_more'=>$this->badReport]),
                default => Http::response([], 400),
            };
        });
        $this->sellableCatalog();
        [$this->customer] = $this->greenKey();
    }

    private function grant(array $replace = []): void
    {
        Setting::put('ads_partner_enabled', '1');
        Setting::putSecret('ads_account_'.$this->customer->id, json_encode($replace + [
            'client'=>$this->customer->id, 'account'=>'adacct_test','valid_until'=>time()+3600,
            'permission'=>'paused_review', 'key'=>self::SECRET, 'agreement_ref'=>'a', 'vetting_ref'=>'v',
            'authorization_ref'=>'x','legal_name'=>'Example Ltd','host'=>'example.org','currency'=>'USD',
            'timezone'=>'UTC','countries'=>['US'],'minimum'=>25,'maximum'=>100,
        ]));
    }

    private function data(): array
    {
        return [
            'name'=>'Pilot', 'title'=>'Example ad', 'body'=>'A short description',
            'url'=>'https://example.org/landing', 'image'=>'https://example.org/assets/square.jpg',
            'hints'=>"first\nsecond\nfirst", 'country'=>'US','budget'=>'25','consent'=>'1',
            'binding'=>ChatGptAds::forCustomer($this->customer)->binding(),
        ];
    }

    public function test_private_default_off_expiry_and_impersonation(): void
    {
        $this->get(self::PAGE)->assertRedirect();
        $this->actingAs($this->customer, 'customer')->get(self::PAGE)->assertNotFound();
        foreach ([['client'=>0], ['valid_until'=>time()-1], ['minimum'=>5], ['vetting_ref'=>''],
            ['authorization_ref'=>''], ['agreement_ref'=>''], ['permission'=>'live']] as $override) {
            $this->grant($override);
            $this->assertNull(ChatGptAds::forCustomer($this->customer));
        }
        $this->grant();
        $this->withSession(['impersonator_id'=>4])->post(self::PAGE, $this->data())->assertForbidden();
        $this->assertSame([], $this->calls);
    }

    public function test_panel_languages_and_no_credential_in_view(): void
    {
        $this->grant();
        $this->actingAs($this->customer, 'customer');
        foreach (['','/en','/tr'] as $prefix) {
            $this->get($prefix.self::PAGE)->assertOk()->assertSee('example.org')
                ->assertSee('cg-form')->assertSee('name="binding"', false)->assertDontSee(self::SECRET)
                ->assertDontSee('adacct_test')->assertDontSee('chatgpt_ads.headline');
        }
        foreach (['fa','en','tr','ar','az','fr','ru'] as $locale) {
            $this->assertSame(array_keys(__('chatgpt_ads', [], 'en')), array_keys(__('chatgpt_ads', [], $locale)));
        }
        $this->assertSame([], $this->calls);
    }

    public function test_refuses_untrusted_inputs_and_hidden_control_fields(): void
    {
        $this->grant();
        $ads = ChatGptAds::forCustomer($this->customer);
        foreach ([['binding'=>'stale'],['country'=>'XX'], ['budget'=>'24'], ['budget'=>'101'], ['consent'=>'0'],
            ['url'=>'https://example.org@somewhere.test'], ['image'=>'https://example.org.attacker.test/a.png'],
            ['url'=>'http://example.org'], ['hints'=>str_repeat('a',91)], ['key'=>'other'], ['status'=>'active']] as $bad) {
            try {
                $ads->submit($bad + $this->data());
                $this->fail('Invalid input accepted');
            } catch (ValidationException $e) {
                $this->assertNotEmpty($e->errors());
            }
        }
        $this->assertSame([], $this->calls);
    }

    public function test_remote_account_must_match_before_any_write(): void
    {
        $this->grant();
        $this->actingAs($this->customer, 'customer');
        foreach ([['id'=>'other'], ['review'=>['status'=>'in_review']], ['url'=>'https://other.example'],
            ['currency_code'=>'EUR'], ['account_integrity_review'=>['review'=>['status'=>'rejected']]],
            ['legal_name'=>'Other Ltd'], ['status'=>'disabled']] as $mismatch) {
            $this->account = $mismatch;
            try {
                ChatGptAds::forCustomer($this->customer)->submit($this->data());
                $this->fail('Invalid account accepted');
            } catch (\RuntimeException $error) {
                $this->assertSame('account_check', $error->getMessage());
            }
        }
        $this->assertSame(['/v1/ad_account'], array_values(array_unique(array_column($this->calls,0))));
    }

    public function test_all_entities_paused_retry_once_and_report_belongs_to_single_customer(): void
    {
        $this->grant();
        $this->actingAs($this->customer, 'customer');
        $this->post(self::PAGE,$this->data())->assertRedirect()->assertSessionHas('ads_result','sent');
        $this->post(self::PAGE,$this->data())->assertSessionHas('ads_result','sent');
        $this->assertSame(['/v1/ad_account','/v1/upload','/v1/campaigns','/v1/ad_groups','/v1/ads'], array_column($this->calls,0));
        $ids = [];
        foreach ([2,3,4] as $i) {
            $request = $this->calls[$i][1];
            $this->assertSame('POST', $request->method());
            $this->assertSame('paused',$request['status']);
            $ids[] = $request->header('Idempotency-Key')[0];
        }
        $this->assertCount(3,array_unique($ids));
        $this->assertSame(25000000,$this->calls[2][1]['budget']['daily_spend_limit_micros']);
        $this->assertSame(['US'],$this->calls[2][1]['targeting']['locations']['countries']);
        $this->assertSame(['first','second'],$this->calls[3][1]['context_hints']);
        $this->assertSame('file_123',$this->calls[4][1]['creative']['file_id']);
        $key = array_key_first(ChatGptAds::forCustomer($this->customer)->recent());
        $report = self::PAGE.'/'.$key;
        $this->get($report)->assertOk()->assertSee('1.25')->assertSee('in_review')->assertDontSee(self::SECRET);
        $url = urldecode($this->calls[7][1]->url());
        $this->assertStringContainsString('fields[]=campaign.impressions',$url);
        $this->assertStringContainsString('time_ranges[]=',$url);
        $this->badReport = true;
        $this->get($report)->assertStatus(503)->assertDontSee('1.25');
        $count = count($this->calls);
        [$this->customer] = $this->greenKey();
        $this->grant(['account'=>'adacct_another']);
        $this->actingAs($this->customer, 'customer')->get($report)->assertStatus(503);
        $this->assertCount($count,$this->calls);
    }

    public function test_no_retry_after_ambiguous_write_or_geographic_block(): void
    {
        $this->grant();
        $this->actingAs($this->customer, 'customer');
        foreach ([true,false] as $timeout) {
            $this->timeout = $timeout;
            $this->block = ! $timeout;
            $data = ['name'=>$timeout ? 'timeout' : 'geo'] + $this->data();
            $this->post(self::PAGE,$data)->assertSessionHas('ads_result','hold');
            $this->post(self::PAGE,$data)->assertSessionHas('ads_result','hold');
        }
        $this->post(self::PAGE,$this->data())->assertStatus(429);
        $this->assertCount(6,$this->calls);
        $this->assertSame(['campaign','campaign'], array_column(ChatGptAds::forCustomer($this->customer)->recent(),'phase'));
        $this->get(self::PAGE)->assertOk()->assertDontSee(self::SECRET);
    }
}
