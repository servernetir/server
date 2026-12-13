<?php

namespace Tests\Feature;

use App\Http\Controllers\SiteController;
use DOMDocument;
use DOMXPath;
use Illuminate\Support\Facades\Route;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class ContactPageLanguageParityTest extends TestCase
{
    #[DataProvider('languages')]
    public function test_shared_contact_page_renders_local_copy_and_the_same_sections(
        string $locale, string $direction, string $caption, string $contactLabel,
    ): void {
        Route::get('/__test-contact-language', [SiteController::class, 'contact'])
            ->middleware(['web', 'locale:'.$locale]);

        $response = $this->get('/__test-contact-language')->assertOk()->assertViewIs('pages.contact');
        $document = new DOMDocument;
        self::assertTrue($document->loadHTML('<?xml encoding="UTF-8">'.$response->getContent(), LIBXML_NONET | LIBXML_NOERROR | LIBXML_NOWARNING));
        $dom = new DOMXPath($document);

        self::assertSame($locale, $dom->evaluate('string(/html/@lang)'));
        self::assertSame($direction, $dom->evaluate('string(/html/@dir)'));
        $display = '//div[@class="sn-contact-world"]/div[@class="sn-display-top"]';
        self::assertSame($caption, $dom->evaluate('string('.$display.'/span[1])'));
        self::assertSame($contactLabel, $dom->evaluate('string('.$display.'/span[2])'));
        self::assertSame(1.0, $dom->evaluate('count(//section[@id="form"]//form[@id="ct-form" and @data-endpoint])'));
        self::assertSame(1.0, $dom->evaluate('count(//section[@id="form"]//nav[@class="sn-contact-channels"]/a[starts-with(@href,"tel:")])'));
        self::assertSame(1.0, $dom->evaluate('count(//section[@id="form"]//nav[@class="sn-contact-channels"]/a[starts-with(@href,"mailto:")])'));

        $questions = $dom->query('//section[@id="faq"]//details/summary');
        $faqs = config('servernet.faqs');
        self::assertCount(count($faqs), $questions);
        foreach ($faqs as $index => $faq) {
            self::assertSame($faq[$locale]['q'], trim($questions->item($index)->textContent));
        }
    }

    public static function languages(): array
    {
        return [
            'fa' => ['fa', 'rtl', 'ارتباط از اینجا آغاز می‌شود', 'تماس با سرورنت'],
            'en' => ['en', 'ltr', 'CONNECTIONS START HERE', 'SERVERNET / CONTACT'],
            'tr' => ['tr', 'ltr', 'İletişim burada başlar', 'ServerNet / İletişim'],
            'ru' => ['ru', 'ltr', 'Связь начинается здесь', 'ServerNet / Контакты'],
            'az' => ['az', 'ltr', 'Əlaqə buradan başlayır', 'ServerNet / Əlaqə'],
            'fr' => ['fr', 'ltr', 'Le contact commence ici', 'ServerNet / Contact'],
            'ar' => ['ar', 'rtl', 'التواصل يبدأ هنا', 'ServerNet / اتصل بنا'],
        ];
    }
}
