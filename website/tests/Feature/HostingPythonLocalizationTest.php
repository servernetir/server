<?php

namespace Tests\Feature;

use App\Http\Controllers\CatalogController;
use Illuminate\Support\Facades\Route;
use Tests\TestCase;

/** Guards the complete config-driven Python-hosting product and shared storefront render. */
class HostingPythonLocalizationTest extends TestCase
{
    private const ALL_LOCALES = ['fa', 'en', 'tr', 'ru', 'az', 'fr', 'ar'];

    private const NEW_LOCALES = ['ru', 'az', 'fr', 'ar'];

    protected function setUp(): void
    {
        parent::setUp();

        foreach (self::NEW_LOCALES as $locale) {
            $name = 'test.hosting-python.'.$locale;
            if (Route::has($name)) {
                continue;
            }

            // Exercise the same controller in the
            // isolated application only. No production route is registered.
            Route::middleware(['web', 'locale:'.$locale])
                ->get('/__test/hosting-python/'.$locale, [CatalogController::class, 'hosting'])
                ->defaults('slug', 'python')
                ->name($name);
        }
    }

    public function test_every_python_hosting_locale_map_has_native_seven_language_parity(): void
    {
        $maps = [];
        $this->collectLocaleMaps(config('hosting.products.python'), 'python', $maps);

        $this->assertCount(21, $maps, 'Keep every locale map in the Python-hosting product inside this audit.');
        foreach ($maps as $path => $map) {
            foreach (self::ALL_LOCALES as $locale) {
                $this->assertArrayHasKey($locale, $map, $path.'/'.$locale.' must not use lc() fallback.');
                $this->assertSame($this->shape($map['en']), $this->shape($map[$locale]), $path.'/'.$locale.' shape differs.');
                $this->assertNonEmptyStrings($map[$locale], $path.'/'.$locale);
            }

            foreach (self::NEW_LOCALES as $locale) {
                $this->assertNotSame($map['en'], $map[$locale], $path.'/'.$locale.' copies English.');
                $this->assertSame($this->urls($map['en']), $this->urls($map[$locale]), $path.'/'.$locale.' changes a URL.');
                $this->assertSame($this->placeholders($map['en']), $this->placeholders($map[$locale]), $path.'/'.$locale.' changes a placeholder.');
                $this->assertSame($this->htmlTags($map['en']), $this->htmlTags($map[$locale]), $path.'/'.$locale.' changes HTML structure.');
                $this->assertSame($this->numbers($map['en']), $this->numbers($map[$locale]), $path.'/'.$locale.' changes a numeric contract.');
            }
        }

        foreach (self::NEW_LOCALES as $locale) {
            $copy = implode("\n", config('hosting.products.python.chips'));
            $copy .= "\n".implode("\n", $this->strings(config('hosting.products.python.'.$locale)));
            $copy .= "\n".implode("\n", $this->strings(config('hosting.products.python.signature.'.$locale)));
            foreach (config('hosting.products.python.plans') as $plan) {
                foreach ($plan['specs'] as $spec) {
                    $copy .= "\n".(is_array($spec) ? $spec[$locale] : $spec);
                }
            }
            foreach (config('hosting.products.python.features') as $feature) {
                if (is_array($feature)) {
                    $copy .= "\n".implode("\n", $this->strings($feature[$locale]));
                }
            }
            foreach (config('hosting.products.python.faqs') as $faq) {
                if (is_array($faq)) {
                    $copy .= "\n".implode("\n", $this->strings($faq[$locale]));
                }
            }

            foreach (['Python', 'Django', 'Flask', 'FastAPI', 'SSH', 'pip', 'WSGI', 'ASGI/WSGI', 'MySQL/MariaDB', 'WebSocket', 'SSE', 'Celery', 'Phusion Passenger', 'a2wsgi', 'VPS', 'Redis', 'root', 'RAM', 'CPU', 'Git', 'cron', 'IP', 'NVMe', 'venv'] as $literal) {
                $this->assertStringContainsString($literal, $copy, $locale.' lost the technical literal '.$literal);
            }
        }

        $this->assertSame(
            ['Python 3.11 / 3.12', 'Django / Flask / FastAPI', 'SSH + pip + venv', 'Git Deploy', 'MySQL / MariaDB'],
            config('hosting.products.python.chips')
        );
    }

    public function test_python_hosting_commercial_values_are_unchanged(): void
    {
        $identity = array_map(fn (array $plan): array => [
            'name' => $plan['name'],
            'pid' => $plan['pid'],
            'irt' => $plan['irt'],
            'eur' => $plan['eur'],
        ], config('hosting.products.python.plans'));

        $this->assertSame([
            ['name' => 'PY-5', 'pid' => 29, 'irt' => 490000, 'eur' => 4.90],
            ['name' => 'PY-10', 'pid' => 30, 'irt' => 690000, 'eur' => 6.90],
            ['name' => 'PY-25', 'pid' => 31, 'irt' => 990000, 'eur' => 9.90],
            ['name' => 'PY-50', 'pid' => 32, 'irt' => 1490000, 'eur' => 14.90],
            ['name' => 'PY-100', 'pid' => 67, 'irt' => 2490000, 'eur' => 24.90],
        ], $identity);
    }

    public function test_real_python_hosting_page_uses_shared_template_without_english_fallback(): void
    {
        $expected = [
            'ru' => ['Хостинг Python', 'для разработчиков.', 'Схема развёртывания Django', 'SSH аккаунта хостинга', 'Какие фреймворки поддерживаются?', 'Как выбрать тариф хостинга Python?'],
            'az' => ['Python hostinqi', 'tərtibatçılar üçün.', 'Django yerləşdirmə sxemi', 'Hostinq hesabına SSH girişi', 'Hansı freymvorklar dəstəklənir?', 'Python hostinq planını necə seçim?'],
            'fr' => ['Hébergement Python', 'conçu pour les développeurs.', 'Schéma de déploiement Django', 'SSH du compte d’hébergement', 'Quels frameworks sont pris en charge ?', 'Comment choisir une offre d’hébergement Python ?'],
            'ar' => ['استضافة Python', 'مصممة للمطورين.', 'مخطط نشر Django', 'SSH لحساب الاستضافة', 'ما أطر العمل المدعومة؟', 'كيف أختار خطة استضافة Python؟'],
        ];
        $englishFallback = [
            'Python Hosting',
            'made for developers.',
            'Django deployment outline',
            'Hosting-account SSH',
            'Which frameworks are supported?',
            'How do I choose a Python hosting plan?',
        ];

        foreach (self::NEW_LOCALES as $locale) {
            $response = $this->get('/__test/hosting-python/'.$locale)->assertOk()->assertViewIs('pages.hosting');
            $html = $response->getContent();
            $decoded = html_entity_decode($html, ENT_QUOTES | ENT_HTML5, 'UTF-8');
            $direction = $locale === 'ar' ? 'rtl' : 'ltr';

            $this->assertStringContainsString('<html lang="'.$locale.'" dir="'.$direction.'">', $html);
            $this->assertSame(1, substr_count($html, '<h1'));
            $this->assertSame(5, substr_count($html, '<article class="plan '));
            $this->assertSame(6, substr_count($html, '<div class="witem reveal"'));
            $this->assertSame(7, substr_count($html, '<details class="faq">'));
            $this->assertStringContainsString('class="sig-panel sig-term reveal"', $html);
            $this->assertStringContainsString('servernet ~', $html);
            foreach ($expected[$locale] as $copy) {
                $this->assertStringContainsString($copy, $decoded, $locale.' did not render '.$copy);
            }
            foreach ($englishFallback as $copy) {
                $this->assertStringNotContainsString($copy, $decoded, $locale.' rendered English fallback '.$copy);
            }
        }
    }

    public function test_no_unapproved_public_python_routes_are_enabled(): void
    {
        foreach (self::NEW_LOCALES as $locale) {
            $this->get('/'.$locale.'/hosting/python')->assertNotFound();
        }
    }

    public function test_python_fit_handoffs_are_explicit_and_do_not_use_persian_routes(): void
    {
        $labels = ['ru' => 'на английском', 'az' => 'ingilis dilində', 'fr' => 'en anglais', 'ar' => 'بالإنجليزية'];
        $routes = ['vps.hourly', 'gpu', 'domain.search'];
        foreach ($labels as $locale => $label) {
            $html = $this->get('/__test/hosting-python/'.$locale)->assertOk()->getContent();
            $this->assertMatchesRegularExpression('~<section[^>]+id="python-fit"[^>]*>.*?</section>~s', $html);
            preg_match('~<section[^>]+id="python-fit"[^>]*>.*?</section>~s', $html, $match);
            $section = $match[0];
            $this->assertSame(3, substr_count($section, 'data-handoff-lang="en"'));
            $this->assertSame(3, substr_count($section, e($label)));
            foreach ($routes as $route) {
                $this->assertStringContainsString('href="'.e(route('en.'.$route)).'"', $section);
            }
            $this->assertStringContainsString('href="#pricing"', $section);
        }
        foreach (['/hosting/python', '/en/hosting/python', '/tr/hosting/python'] as $path) {
            $html = $this->get($path)->assertOk()->assertViewIs('pages.hosting')->getContent();
            preg_match('~<section[^>]+id="python-fit"[^>]*>.*?</section>~s', $html, $match);
            $this->assertNotEmpty($match);
            $this->assertStringNotContainsString('data-handoff-lang="en"', $match[0]);
        }
    }

    public function test_workload_picker_uses_native_copy_and_never_advertises_incompatible_cards(): void
    {
        $base = require lang_path('en/workload.php');
        $cards = [
            ['slug' => 'notebooks', 'gpu' => 'Notebook GPU', 'gpu_count' => 1, 'apps' => ['gpu-jupyter'], 'hourly' => '€0.11'],
            ['slug' => 'images', 'gpu' => 'Art & Design', 'gpu_count' => 2, 'apps' => ['gpu-comfyui'], 'hourly' => '€0.22'],
        ];
        $apps = [
            'gpu-comfyui' => ['label' => 'ComfyUI'],
            'gpu-jupyter' => ['label' => 'Jupyter'],
            'gpu-ollama' => ['label' => 'Ollama'],
        ];
        foreach (self::ALL_LOCALES as $locale) {
            app()->setLocale($locale);
            $words = require lang_path($locale.'/workload.php');
            $this->assertSame(array_keys($base), array_keys($words));
            foreach ($words as $key => $line) {
                $this->assertIsString($line);
                $this->assertNotSame('', trim($line));
                $this->assertSame($this->placeholders($base[$key]), $this->placeholders($line));
                if ($locale !== 'en') {
                    $this->assertNotSame($base[$key], $line, $locale.'/'.$key);
                }
            }

            $gpu = view('partials.workload-picker', [
                'productType' => 'gpu', 'cards' => $cards, 'apps' => $apps, 'selectedCard' => $cards[0],
            ])->render();
            $this->assertStringContainsString(e($words['gpu_heading']), $gpu);
            $this->assertStringContainsString(e($words['art_help']), $gpu);
            $this->assertStringContainsString(e($words['code_help']), $gpu);
            $this->assertStringNotContainsString('data-fit-key="gpu-ollama"', $gpu);
            $this->assertStringNotContainsString('<form', $gpu);
            $this->assertStringNotContainsString('type="submit"', $gpu);
            $this->assertSame(2, substr_count($gpu, '<option '));
            $this->assertMatchesRegularExpression('~id="fit-card-art"[^>]*>\s*<option value="images"[^>]*>2 × Art &amp; Design · €0.22~u', $gpu);
            $this->assertMatchesRegularExpression('~id="fit-card-code"[^>]*>\s*<option value="notebooks"[^>]* selected>Notebook GPU · €0.11~u', $gpu);
            $this->assertSame('', trim(view('partials.workload-picker', [
                'productType' => 'gpu', 'cards' => [], 'apps' => $apps,
            ])->render()));
        }
    }

    public function test_python_terminal_translates_comments_but_keeps_literal_commands(): void
    {
        $lines = config('hosting.products.python.signature.lines');
        $this->assertSame(['c', 'p', 'c', 'w', 'c'], array_column($lines, 0));
        $this->assertSame('$ ssh user@ssh.example.com', $lines[1][1]);
        $this->assertSame('(venv) $ pip install -r requirements.txt', $lines[3][1]);

        foreach (self::ALL_LOCALES as $locale) {
            $path = match ($locale) {
                'fa' => '/hosting/python',
                'en', 'tr' => '/'.$locale.'/hosting/python',
                default => '/__test/hosting-python/'.$locale,
            };
            $html = $this->get($path)->assertOk()->assertViewIs('pages.hosting')->getContent();
            $words = require lang_path($locale.'/workload.php');
            $this->assertSame(1, substr_count($html, 'id="workload-picker"'));
            foreach (['python_heading', 'web_help', 'api_help', 'worker_help', 'plans', 'compare'] as $key) {
                $this->assertStringContainsString(e($words[$key]), $html);
            }
            $count = (string) count(config('hosting.products.python.plans'));
            $title = str_replace(':count', $locale === 'fa' ? fa_num($count) : $count, $words['python_title']);
            $this->assertStringContainsString(e($title), $html);
            $this->assertStringContainsString('href="#python-fit"', $html);
            preg_match('~<div class="terminal" aria-hidden="true">.*?</div>\s*</div>\s*</div>~s', $html, $match);
            $this->assertNotEmpty($match, $locale.' lost the shared terminal');
            $terminal = $match[0];
            foreach ([0 => ['SSH', 'Python'], 2 => ['Python'], 4 => ['WSGI']] as $index => $terms) {
                $copy = $lines[$index][1];
                $this->assertSame(self::ALL_LOCALES, array_keys($copy));
                $this->assertStringStartsWith('# ', $copy[$locale]);
                $this->assertStringContainsString(e($copy[$locale]), $terminal);
                foreach ($terms as $term) {
                    $this->assertStringContainsString($term, $copy[$locale]);
                }
                if ($locale !== 'en') {
                    $this->assertStringNotContainsString(e($copy['en']), $terminal);
                }
            }
            foreach ([1, 3] as $index) {
                $this->assertStringContainsString(e($lines[$index][1]), $terminal);
            }
            $this->assertSame(3, substr_count($terminal, 'dir="auto"'));
        }
    }

    private function collectLocaleMaps(array $node, string $path, array &$maps): void
    {
        if (array_key_exists('fa', $node) || array_key_exists('en', $node) || array_key_exists('tr', $node)) {
            $maps[$path] = $node;
        }

        foreach ($node as $key => $value) {
            if (is_array($value)) {
                $this->collectLocaleMaps($value, $path.'/'.$key, $maps);
            }
        }
    }

    private function shape(mixed $value): mixed
    {
        if (! is_array($value)) {
            return gettype($value);
        }

        return array_map(fn (mixed $leaf): mixed => $this->shape($leaf), $value);
    }

    private function assertNonEmptyStrings(mixed $value, string $path): void
    {
        if (! is_array($value)) {
            $this->assertIsString($value, $path.' must remain a string.');
            $this->assertNotSame('', trim($value), $path.' is empty.');

            return;
        }

        foreach ($value as $key => $leaf) {
            $this->assertNonEmptyStrings($leaf, $path.'/'.$key);
        }
    }

    private function strings(mixed $value): array
    {
        if (is_string($value)) {
            return [$value];
        }

        $strings = [];
        foreach ((array) $value as $leaf) {
            array_push($strings, ...$this->strings($leaf));
        }

        return $strings;
    }

    private function urls(mixed $value): array
    {
        preg_match_all('~(?:https?://)?(?:[a-z0-9-]+\.)+[a-z]{2,}(?:/[a-z0-9_./-]*)?~iu', implode("\n", $this->strings($value)), $matches);
        sort($matches[0]);

        return $matches[0];
    }

    private function placeholders(mixed $value): array
    {
        preg_match_all('/(?::[a-z_][a-z0-9_]*|\{\{[^}]+\}\})/iu', implode("\n", $this->strings($value)), $matches);
        sort($matches[0]);

        return $matches[0];
    }

    private function htmlTags(mixed $value): array
    {
        preg_match_all('/<\/?[a-z][^>]*>/iu', implode("\n", $this->strings($value)), $matches);
        sort($matches[0]);

        return $matches[0];
    }

    private function numbers(mixed $value): array
    {
        preg_match_all('/\d+(?:[.,]\d+)?/u', implode("\n", $this->strings($value)), $matches);
        sort($matches[0]);

        return $matches[0];
    }
}
