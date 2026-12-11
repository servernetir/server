<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PythonHostingSeoTest extends TestCase
{
    use RefreshDatabase;

    public function test_python_purchase_pages_explain_runtime_fit_and_link_to_real_alternatives(): void
    {
        foreach ([
            'fa' => ['', 'هاست پایتون یا سرور مجازی؟'],
            'en' => ['/en', 'Python hosting or a VPS?'],
            'tr' => ['/tr', 'Python hosting mi VPS mi?'],
        ] as [$prefix, $heading]) {
            $html = $this->get($prefix.'/hosting/python')->assertOk()->getContent();

            $this->assertStringContainsString($heading, $html);
            $this->assertStringContainsString('href="'.url($prefix.'/vps/hourly').'"', $html);
            $this->assertStringContainsString('href="'.url($prefix.'/gpu').'"', $html);
            $this->assertStringContainsString('href="'.url($prefix.'/domains').'"', $html);
            $this->assertStringContainsString('WebSocket', $html);
            $this->assertStringContainsString('MySQL/MariaDB', $html);
        }

        $turkish = $this->get('/tr/hosting/python')->getContent();
        $this->assertMatchesRegularExpression('~<title>[^<]*Python Hosting Satın Al~u', $turkish);

        $english = $this->get('/en/hosting/python')->assertOk()->getContent();
        $this->assertMatchesRegularExpression('~<title>[^<]*Buy Python Hosting~u', $english);
        $this->assertStringContainsString('Root access and arbitrary system-package installation are not included.', $english);
        $this->assertStringContainsString('How do I choose a Python hosting plan?', $english);
        $this->assertStringNotContainsString('no commands are locked away', $english);
        $this->assertStringNotContainsString('Successfully installed django-5.2', $english);

        $hourly = $this->get('/vps/hourly')->assertOk()->getContent();
        $this->assertStringContainsString('href="'.url('/hosting/python').'"', $hourly);
    }

    public function test_python_runtime_copy_is_native_and_terminal_commands_keep_their_direction(): void
    {
        $product = config('hosting.products.python');
        $faq = collect($product['faqs'])->first(fn ($entry) => is_array($entry)
            && str_contains($entry['en']['q'], 'background workers'));
        $this->assertNotNull($faq);

        foreach ([
            'fa' => 'پردازش‌های پس‌زمینهٔ مداوم',
            'en' => 'persistent workers',
            'tr' => 'sürekli çalışan arka plan işlemleri',
            'ru' => 'постоянно работающих фоновых процессов',
            'az' => 'daim işləyən fon prosesləri',
            'fr' => 'processus d’arrière-plan persistants',
            'ar' => 'عمليات المعالجة المستمرة في الخلفية',
        ] as $locale => $expected) {
            $this->assertStringContainsString($expected, $product[$locale]['hero_d']);
            $this->assertStringContainsString('Celery', $faq[$locale]['a']);
            if ($locale !== 'en') {
                $this->assertStringNotContainsString('worker', $faq[$locale]['q'].' '.$faq[$locale]['a']);
            }

            app()->setLocale($locale);
            $html = view('partials.sig-term', ['sig' => $product['signature']])->render();
            $this->assertStringContainsString('<span dir="ltr">servernet ~ </span>', $html);
            $this->assertStringContainsString('<div class="ln p" dir="ltr">$ ssh user@ssh.example.com</div>', $html);
            $this->assertStringContainsString('<div class="ln w" dir="ltr">(venv) $ pip install -r requirements.txt</div>', $html);
            $this->assertStringContainsString('<div class="ln c" dir="auto">'.e($product['signature']['lines'][0][1][$locale]).'</div>', $html);
        }
    }
}
