<?php

namespace Tests\Feature;

use App\Support\VisitorLanguage;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

final class VisitorLanguageTest extends TestCase
{
    use RefreshDatabase;

    public function test_defaults_for_supported_countries_and_manual_choice(): void
    {
        $policy = VisitorLanguage::settings();
        $this->assertTrue($policy['enabled']);
        foreach (['IR'=>'fa', 'TR'=>'tr', 'AZ'=>'az', 'FR'=>'fr', 'RU'=>'ru', 'IQ'=>'ar', 'SA'=>'ar',
            'AE'=>'ar', 'DE'=>'en', 'US'=>'en', 'AF'=>'en', 'TJ'=>'en', ''=>'en'] as $cc => $code) {
            $this->assertSame($code, VisitorLanguage::resolve('192.0.2.1', $cc));
        }
        $this->assertSame('en', VisitorLanguage::resolve('192.0.2.1', 'IR', 'en'));
        $this->assertSame('fa', VisitorLanguage::resolve('192.0.2.1', 'CA', 'fa'));
        $this->assertSame('en', VisitorLanguage::resolve('192.0.2.1', null, 'invalid'));
    }

    public function test_both_families_exact_endpoints_gaps_and_unavailable_data(): void
    {
        $previous = storage_path();
        $tmp = sys_get_temp_dir().'/visitor-country-'.bin2hex(random_bytes(6));
        $dir = $tmp.'/app/private/visitor-country';
        mkdir($dir, 0700, true);
        $this->app->useStoragePath($tmp);
        try {
            $this->assertNull(VisitorLanguage::country('192.0.2.1'));
            file_put_contents($dir.'/v4.bin', inet_pton('192.0.2.1').inet_pton('192.0.2.3').'IR'
                .inet_pton('192.0.2.9').inet_pton('192.0.2.10').'TR'
                .inet_pton('203.0.113.1').inet_pton('203.0.113.1').'FR');
            file_put_contents($dir.'/v6.bin', inet_pton('2001:db8::1').inet_pton('2001:db8::ff').'AZ');
            foreach (['192.0.2.1'=>'IR', '192.0.2.3'=>'IR', '192.0.2.8'=>null, '::ffff:192.0.2.9'=>'TR',
                '192.0.2.10'=>'TR', '203.0.113.1'=>'FR', '203.0.113.2'=>null, '2001:db8::1'=>'AZ',
                '2001:db8::ff'=>'AZ', '2001:db8::100'=>null, 'not-an-ip'=>null] as $ip => $cc) {
                $this->assertSame($cc, VisitorLanguage::country($ip));
            }
            file_put_contents($dir.'/v6.bin', 'broken');
            $this->assertNull(VisitorLanguage::country('2001:db8::2'));
        } finally {
            $this->app->useStoragePath($previous);
            (new \Illuminate\Filesystem\Filesystem)->deleteDirectory($tmp);
        }
    }

    public function test_recommendations_are_stateless_uncached_private_and_do_not_trust_direct_headers(): void
    {
        Http::preventStrayRequests();
        config(['pagecache.enabled' => true]);
        $policy = VisitorLanguage::settings();
        $this->assertContains('throttle:90,1,visitor-language:',
            app('router')->getRoutes()->getByName('language.recommendation')->gatherMiddleware());
        $policy['exceptions'] = ['198.51.100.40'=>'fa', '2001:db8:900::/64'=>'fa'];
        VisitorLanguage::save($policy);
        foreach ([
            ['192.0.2.1','IR','en'], ['198.51.100.40','DE','fa'], ['198.51.100.41','IR','en'],
            ['2001:db8:900::2','DE','fa'], ['2001:db8:901::2','TR','en'],
            ['173.245.48.5','TR','tr'], ['173.245.48.5','IR','fa'], ['173.245.48.5','XX','en'],
        ] as [$ip,$header,$language]) {
            $result = $this->withServerVariables(['REMOTE_ADDR'=>$ip])->getJson('/language/recommendation',
                ['CF-IPCountry'=>$header, 'X-Forwarded-For'=>'192.0.2.55', 'CF-Connecting-IP'=>'198.51.100.40']);
            $result->assertOk()->assertExactJson(['language'=>$language])->assertHeader('X-Robots-Tag','noindex, nofollow')
                ->assertHeaderMissing('X-Cache')->assertHeaderMissing('Set-Cookie');
            $this->assertTrue($result->headers->hasCacheControlDirective('no-store'));
            $this->assertTrue($result->headers->hasCacheControlDirective('private'));
        }
        $policy['enabled'] = false;
        VisitorLanguage::save($policy);
        $this->getJson('/language/recommendation')->assertExactJson(['language'=>null]);
        Http::assertNothingSent();
    }

    public function test_guest_html_is_stable_across_ips_and_locales_remain_reciprocal(): void
    {
        Http::preventStrayRequests();
        config(['pagecache.enabled'=>true, 'international-market.enabled_locales'=>'ru,az,fr,ar',
            'international-market.shared_home_locales'=>['ru','az','fr','ar']]);
        $root = 'https://servernet.cloud';
        $first = $this->withServerVariables(['REMOTE_ADDR'=>'192.0.2.12'])->get($root.'/');
        $first->assertOk()->assertSee('id="sn-language-hint"', false)->assertDontSee('192.0.2.12');
        $this->withServerVariables(['REMOTE_ADDR'=>'203.0.113.14'])->get($root.'/')
            ->assertOk()->assertHeader('X-Cache', 'HIT')->assertSee('id="sn-language-hint"', false);
        $paths = ['fa'=>'', 'tr'=>'/tr', 'en'=>'/en', 'ar'=>'/ar', 'fr'=>'/fr', 'ru'=>'/ru', 'az'=>'/az'];
        foreach ($paths as $language => $path) {
            $html = $this->get($root.$path)->assertOk()->assertSee('<html lang="'.$language.'"', false)
                ->assertSee('snet-language', false)->assertSee('rel="canonical" href="'.$root.$path.'"', false);
            if ($path !== '') {
                $html->assertDontSee('/language/recommendation', false)->assertDontSee('id="sn-language-hint"', false);
            }
            foreach ($paths + ['x-default'=>''] as $other => $otherPath) {
                $html->assertSee('hreflang="'.$other.'" href="'.$root.$otherPath.'"', false);
            }
            $this->assertSame(6, substr_count($html->getContent(), 'og:locale:alternate'));
        }
    }
}
