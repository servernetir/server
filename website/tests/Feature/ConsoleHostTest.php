<?php

namespace Tests\Feature;

use Tests\TestCase;

/**
 * مسیریابی کنسول: همهٔ پنل روی console.servernet.cloud.
 *
 * دو جهت:
 *   • دامنهٔ اصلی + مسیر پنلی → ۳۰۱ به کنسول
 *   • کنسول + مسیر غیرپنلی → ۳۰۱ به دامنهٔ اصلی
 */
class ConsoleHostTest extends TestCase
{
    private function on(string $host, string $uri, string $method = 'GET')
    {
        return $this->call($method, "http://{$host}{$uri}");
    }

    // ── www به دامنهٔ اصلی ──

    /**
     * 🔴 هر دو میزبان همان صفحه را سرو می‌کردند و canonical از میزبانِ درخواست
     * ساخته می‌شود، پس هر صفحه دو نسخهٔ ایندکس‌شدنیِ خودcanonical داشت.
     */
    public function test_www_redirects_to_the_apex(): void
    {
        $this->on('www.servernet.cloud', '/blog')
            ->assertRedirect('https://servernet.cloud/blog');
    }

    public function test_www_keeps_the_query_string(): void
    {
        $this->on('www.servernet.cloud', '/blog?page=3')
            ->assertRedirect('https://servernet.cloud/blog?page=3');
    }

    /** زبان‌ها هم باید حفظ شوند، نه اینکه همه به صفحهٔ اول بروند */
    public function test_www_keeps_the_locale_prefix(): void
    {
        $this->on('www.servernet.cloud', '/en/blog')
            ->assertRedirect('https://servernet.cloud/en/blog');
    }

    /** ⚠️ POST نباید ۳۰۱ شود: تغییرِ متد بدنه را دور می‌ریزد و فرم خالی می‌رسد */
    public function test_post_to_www_is_not_redirected(): void
    {
        $res = $this->on('www.servernet.cloud', '/blog', 'POST');

        $this->assertNotSame(301, $res->getStatusCode());
    }

    /**
     * 🔴 HEAD هم باید ۳۰۱ شود.
     *
     * `Route::get()` در لاراول HEAD را هم می‌گیرد. بی‌این، لینک‌سنج‌ها و
     * مانیتورهای آپ‌تایم و پروکسی‌ها `www` را منبعی زندهٔ ۲۰۰ ثبت می‌کردند
     * درحالی‌که مرورگر ۳۰۱ می‌گرفت — یعنی همان دوگانگیِ سئویی برای خزنده‌ها
     * دست‌نخورده می‌ماند.
     */
    public function test_head_to_www_is_redirected_like_get(): void
    {
        $this->on('www.servernet.cloud', '/blog', 'HEAD')
            ->assertRedirect('https://servernet.cloud/blog');
    }
    /** دامنهٔ اصلی خودش نباید حلقهٔ ریدایرکت بسازد */
    public function test_the_apex_itself_is_not_redirected(): void
    {
        $this->on('servernet.cloud', '/blog')->assertOk();
    }

    public function test_mail_host_public_pages_redirect_to_the_primary_host(): void
    {
        foreach (['/', '/en', '/about', '/official-channels', '/tr/blog/php-version-upgrade-guide', '/en/cloud/jp-tokyo', '/docs/file-permission-values'] as $path) {
            $this->on('mail.servernet.cloud', $path)
                ->assertRedirect('https://servernet.cloud'.$path);
        }

        $this->on('mail.servernet.cloud', '/en/blog?page=3')
            ->assertRedirect('https://servernet.cloud/en/blog?page=3');
        $this->on('mail.servernet.cloud', '/en/vps/hourly', 'HEAD')
            ->assertRedirect('https://servernet.cloud/en/vps/hourly');
    }

    public function test_only_exact_public_identity_pages_are_consolidated_on_the_mail_host(): void
    {
        foreach (['', '/en', '/tr'] as $locale) {
            foreach (['identity-api', 'identity-api/docs', 'identity-api/terms'] as $path) {
                foreach (['GET', 'HEAD'] as $method) {
                    $uri = $locale.'/'.$path.'?source=legacy%20link';
                    $this->on('mail.servernet.cloud', $uri, $method)
                        ->assertStatus(301)->assertRedirect('https://servernet.cloud'.$uri);
                }
            }
        }
        foreach (['/identity-api/openapi.json', '/identity-api/private', '/identity-api/docs/private', '/identity-api/terms-admin', '/identity-api-extra', '/api/v1/identity/verify'] as $path) {
            $this->assertNotSame(301, $this->on('mail.servernet.cloud', $path)->getStatusCode(), $path);
        }
        foreach (['POST', 'PUT', 'PATCH', 'DELETE', 'OPTIONS'] as $method) {
            foreach (['/identity-api', '/identity-api/docs', '/identity-api/terms'] as $path) {
                $this->assertNotSame(301, $this->on('mail.servernet.cloud', $path, $method)->getStatusCode());
            }
        }
    }

    public function test_mail_host_keeps_nonmarketing_routes_and_unsafe_methods(): void
    {
        foreach (['/robots.txt', '/identity-api/openapi.json', '/order/python-1', '/en/account', '/api/status', '/autodiscover/autodiscover.xml'] as $path) {
            $this->assertNotSame(301, $this->on('mail.servernet.cloud', $path)->getStatusCode(), $path);
        }

        $this->assertNotSame(301, $this->on('mail.servernet.cloud', '/blog', 'POST')->getStatusCode());
        $this->assertNotSame(301, $this->on('mail.servernet.cloud', '/blog', 'OPTIONS')->getStatusCode());
        $this->assertNotSame(301, $this->on('mail.servernet.cloud', '/blog', 'TRACE')->getStatusCode());
    }

    public function test_mail_utility_and_company_pages_keep_path_query_and_language_on_the_primary_host(): void
    {
        foreach (['', '/en', '/tr'] as $prefix) {
            foreach (['lookup/global-http', 'lookup/global-ping', 'lookup/email', 'speed', 'dns-lookup', 'network-scan', 'privacy', 'terms', 'aup', 'sla', 'abuse', 'careers', 'contact', 'badge'] as $path) {
                foreach (['GET', 'HEAD'] as $method) {
                    $uri = $prefix.'/'.$path.'?source=legacy%20link&page=2';
                    $this->on('mail.servernet.cloud', $uri, $method)
                        ->assertStatus(301)->assertRedirect('https://servernet.cloud'.$uri);
                }
            }
        }
    }

    public function test_mail_endpoints_api_and_similar_prefixes_remain_outside_the_public_redirect(): void
    {
        foreach (['/webmail', '/mail', '/autoconfig/mail/config-v1.1.xml', '/autodiscover/autodiscover.xml',
            '/cpanel', '/v1/models', '/api/status', '/system/health', '/en/login', '/tr/admin',
            '/lookup-private', '/privacy-admin', '/contact-api', '/careers-admin'] as $path) {
            $this->assertNotSame(301, $this->on('mail.servernet.cloud', $path)->getStatusCode(), $path);
        }
        foreach (['POST', 'PUT', 'PATCH', 'DELETE', 'OPTIONS'] as $method) {
            foreach (['/lookup/global-ping', '/contact', '/abuse'] as $path) {
                $this->assertNotSame(301, $this->on('mail.servernet.cloud', $path, $method)->getStatusCode(), $method.' '.$path);
            }
        }
        $this->assertNotSame(301, $this->on('mail.servernet.cloud.example.test', '/privacy')->getStatusCode());
    }
    // ── دامنهٔ اصلی: مسیر پنلی به کنسول می‌رود ──

    public function test_main_host_redirects_login_to_console(): void
    {
        $this->on('servernet.cloud', '/login')
            ->assertRedirect('https://console.servernet.cloud/login');
    }

    public function test_panel_writes_are_rejected_on_the_marketing_host(): void
    {
        $this->post('https://servernet.cloud/admin/login', ['email' => 'synthetic@example.test', 'password' => 'synthetic'])
            ->assertNotFound();
        $this->post('https://servernet.cloud/account/profile', ['name' => 'synthetic'])->assertNotFound();
    }

    public function test_main_host_redirects_register_to_console(): void
    {
        $this->on('servernet.cloud', '/register')
            ->assertRedirect('https://console.servernet.cloud/register');
    }

    public function test_main_host_redirects_account_to_console(): void
    {
        $this->on('servernet.cloud', '/account/tickets')
            ->assertRedirect('https://console.servernet.cloud/account/tickets');
    }

    public function test_main_host_redirects_admin_to_console(): void
    {
        $this->on('servernet.cloud', '/admin/finance')
            ->assertRedirect('https://console.servernet.cloud/admin/finance');
    }

    public function test_main_host_keeps_marketing_pages(): void
    {
        // بلاگ و ابزار روی دامنهٔ اصلی می‌مانند
        $this->on('servernet.cloud', '/blog')->assertOk();
    }

    public function test_a_post_to_main_login_is_not_redirected(): void
    {
        // POST نباید ۳۰۱ شود (بدنه گم می‌شود)؛ فرم‌ها روی کنسول رندر می‌شوند
        $r = $this->on('servernet.cloud', '/login', 'POST');
        $this->assertNotSame(301, $r->getStatusCode());
    }

    // ── کنسول: مسیر غیرپنلی به دامنهٔ اصلی می‌رود ──

    public function test_console_redirects_blog_to_main(): void
    {
        $this->on('console.servernet.cloud', '/blog')
            ->assertRedirect('https://servernet.cloud/blog');
    }

    public function test_console_root_redirects_to_login_for_guests(): void
    {
        $this->on('console.servernet.cloud', '/')->assertRedirect();
    }

    public function test_console_allows_login(): void
    {
        // ورود روی کنسول باید مستقیم کار کند، نه ریدایرکت
        $this->on('console.servernet.cloud', '/login')->assertOk();
    }

    public function test_console_allows_admin_login(): void
    {
        $this->on('console.servernet.cloud', '/admin/login')->assertOk();
    }

    public function test_console_pages_are_noindex(): void
    {
        $this->on('console.servernet.cloud', '/login')
            ->assertHeader('X-Robots-Tag', 'noindex, nofollow');
    }

    public function test_console_ai_posts_reach_the_existing_auth_gate_without_a_redirect(): void
    {
        \Illuminate\Support\Facades\Http::preventStrayRequests();

        foreach (['chat/completions', 'embeddings', 'rerank', 'inference'] as $path) {
            $this->postJson('https://console.servernet.cloud/v1/'.$path, [])
                ->assertStatus(401)->assertJsonPath('error.code', 'invalid_token')
                ->assertHeaderMissing('Location');
        }

        $this->getJson('https://console.servernet.cloud/v1/models')
            ->assertStatus(401)->assertJsonPath('error.code', 'invalid_token')
            ->assertHeaderMissing('Location');
    }

    public function test_console_keeps_chat_method_json_and_bearer_header(): void
    {
        \Illuminate\Support\Facades\Route::post('/v1/console-host-fixture',
            fn (\Illuminate\Http\Request $request) => response()->json([
                'method' => $request->method(), 'payload' => $request->json()->all(),
                'bearer' => $request->bearerToken(), 'query' => $request->query('trace'),
            ]));

        $payload = ['model' => 'fixture-only', 'messages' => [['role' => 'user', 'content' => 'سلام']]];
        $this->withToken('synthetic-routing-fixture')
            ->postJson('https://console.servernet.cloud/v1/console-host-fixture?trace=fixture', $payload)
            ->assertOk()->assertExactJson(['method' => 'POST', 'payload' => $payload,
                'bearer' => 'synthetic-routing-fixture', 'query' => 'fixture'])
            ->assertHeaderMissing('Location');
    }
}
