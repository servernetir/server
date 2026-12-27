<?php

namespace Tests\Feature;

use App\Models\Customer;
use App\Support\LicenseDirectory;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

final class LicenseSelectorTest extends TestCase
{
    use RefreshDatabase;

    private const PICK = ['language'=>'en', 'license'=>'plesk-linux-vps', 'term'=>'3'];

    public function test_private_address_handoff_is_optional_and_expires(): void
    {
        Http::fake();
        $customer = Customer::create(['email'=>'draft@example.org','phone'=>'09121111111',
            'password'=>'test-only','status'=>'active','locale'=>'en']);
        $this->actingAs($customer, 'customer');
        $path = 'https://servernet.cloud/services/licenses/quote';
        $plain = $this->post($path, self::PICK)->assertStatus(303)->headers->get('Location');
        $this->assertSame('https://console.servernet.cloud/en/account/tickets/new?license=plesk-linux-vps&term=3&panel_lang=en', $plain);
        $draft = fn () => $this->post($path, self::PICK + ['server_ipv4'=>'8.8.8.8'])->assertStatus(303)->headers->get('Location');
        $link = $draft();
        $this->assertStringStartsWith($plain.'&draft=', $link);
        $this->assertStringNotContainsString('8.8.8.8', $link);
        $this->get($link)->assertOk()->assertSee('IPv4: 8.8.8.8')->assertSee('Plesk Linux VPS');
        $this->get($link)->assertOk()->assertDontSee('IPv4: 8.8.8.8');
        $later = $draft();
        $this->travel(11)->minutes();
        $this->get($later)->assertOk()->assertDontSee('IPv4: 8.8.8.8');
        $this->assertDatabaseCount('invoices', 0);
        $this->assertDatabaseCount('tickets', 0);
        $this->assertDatabaseCount('services', 0);
        Http::assertNothingSent();
    }

    public function test_invalid_parameters_never_redirect_to_checkout(): void
    {
        $path = '/services/licenses/quote';
        foreach (['term'=>'2','language'=>'other','license'=>['cpanel']] as $key=>$bad) {
            $this->post($path, [$key=>$bad] + self::PICK)->assertStatus(422);
        }
        foreach (['127.0.0.1','10.0.0.1','203.0.113.1','224.1.1.1','bad','::1',['x']] as $bad) {
            $this->assertFalse(LicenseDirectory::isPublicV4($bad));
        }
        $this->post($path, self::PICK + ['server_ipv4'=>'192.168.0.1'])
            ->assertRedirect('/en/services/licenses#builder')->assertSessionHas('invalid_license_ip');
    }

    public function test_all_locales_have_real_guidance_and_faq_markup(): void
    {
        $pilot = ['ru','az','ar','fr'];
        config(['international-market.home_only_locales'=>$pilot,'international-market.shared_products_locales'=>$pilot]);
        $keys = array_keys(require lang_path('en/license-selector.php'));
        foreach (['fa','tr','en',...$pilot] as $lang) {
            $text = require lang_path($lang.'/license-selector.php');
            $this->assertSame($keys, array_keys($text));
            foreach (LicenseDirectory::ITEMS as $id=>$row) {
                if ($row[1] !== 'bundle') $this->assertNotEmpty($text[$id]);
            }
            $base = ($lang === 'fa' ? '' : '/'.$lang).'/services/licenses';
            $html=$this->get($base)->assertOk()->assertSee('license-picker-v2.css')->getContent();
            $this->assertSame(33, substr_count($html,'type="radio" name="license"'));
            $page=$this->get($base.'/cpanel-vps-lite')->assertOk()->assertSee($text['cpanel'])->getContent();
            preg_match('~data-license-questions>(.*?)</script>~s',$page,$matches);
            $faq=json_decode($matches[1],true,512,JSON_THROW_ON_ERROR);
            $this->assertCount(6,$faq['mainEntity']);
            foreach ($faq['mainEntity'] as $entry) {
                $this->assertStringContainsString($entry['acceptedAnswer']['text'],html_entity_decode($page,ENT_QUOTES|ENT_HTML5));
            }
        }
    }
}
