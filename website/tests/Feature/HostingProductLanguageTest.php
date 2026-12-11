<?php

namespace Tests\Feature;

use DOMDocument;
use DOMXPath;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Lang;
use Tests\TestCase;

class HostingProductLanguageTest extends TestCase
{
    use RefreshDatabase;

    public function test_shared_python_product_uses_native_chip_and_billing_label(): void
    {
        foreach ([
            '/hosting/python' => ['استقرار از Git', 'دورهٔ پرداخت'],
            '/en/hosting/python' => ['Git Deploy', 'Billing cycle'],
            '/tr/hosting/python' => ['Git ile dağıtım', 'Ödeme dönemi'],
        ] as $path => [$chip, $cycle]) {
            $response = $this->get($path)->assertOk()->assertViewIs('pages.hosting');
            $document = new DOMDocument;
            self::assertTrue($document->loadHTML('<?xml encoding="UTF-8">'.$response->getContent(), LIBXML_NONET | LIBXML_NOERROR | LIBXML_NOWARNING));
            $dom = new DOMXPath($document);

            self::assertSame([$chip], array_values(array_filter(
                array_map(static fn ($node) => trim($node->textContent), iterator_to_array(
                    $dom->query('//*[contains(concat(" ", normalize-space(@class), " "), " tech-chip ")]')
                )),
                static fn ($value) => str_contains($value, 'Git'),
            )), $path);
            self::assertSame($cycle, $dom->evaluate('string(//*[@role="group" and contains(concat(" ", normalize-space(@class), " "), " bill-toggle ")]/@aria-label)'));
            self::assertSame(1.0, $dom->evaluate('count(//*[@data-bill="monthly" and @type="button"])'));
            self::assertSame(1.0, $dom->evaluate('count(//*[@data-bill="yearly" and @type="button"])'));
        }
    }

    public function test_four_additional_locales_load_product_labels_without_fallback(): void
    {
        foreach ([
            'ru' => ['Развёртывание из Git', 'Расчётный период'],
            'az' => ['Git-dən yerləşdirmə', 'Ödəniş müddəti'],
            'fr' => ['Déploiement depuis Git', 'Période de facturation'],
            'ar' => ['النشر من Git', 'فترة الفوترة'],
        ] as $locale => [$chip, $cycle]) {
            self::assertSame($chip, Lang::get('hosting-product.git_deploy', [], $locale, fallback: false));
            self::assertSame($cycle, Lang::get('ui.cvb_s4', [], $locale, fallback: false));
        }
    }
}
