<?php

namespace Tests\Feature;

use App\Http\Controllers\WebToolsController;
use DOMDocument;
use DOMXPath;
use Illuminate\Support\Facades\Route;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class JalaliConverterFieldLocalizationTest extends TestCase
{
    #[DataProvider('localeLabels')]
    public function test_calendar_fields_have_native_names_and_keep_numeric_constraints(
        string $locale, string $direction, array $labels,
    ): void {
        Route::get('/__test-jalali-tool/{slug}', [WebToolsController::class, 'show'])
            ->middleware(['web', 'locale:'.$locale]);

        $response = $this->get('/__test-jalali-tool/jalali-converter')
            ->assertOk()
            ->assertViewIs('pages.webtool');
        $document = new DOMDocument;
        self::assertTrue($document->loadHTML('<?xml encoding="UTF-8">'.$response->getContent(), LIBXML_NONET | LIBXML_NOERROR | LIBXML_NOWARNING));
        $dom = new DOMXPath($document);

        self::assertSame($locale, $dom->evaluate('string(/html/@lang)'));
        self::assertSame($direction, $dom->evaluate('string(/html/@dir)'));

        $fields = [
            'jy' => ['1405', '1', '1700'],
            'jm' => ['1', '1', '12'],
            'jd' => ['1', '1', '31'],
            'gy' => ['2026', '622', '2322'],
            'gm' => ['3', '1', '12'],
            'gd' => ['21', '1', '31'],
        ];

        foreach (array_keys($fields) as $index => $id) {
            $input = '//input[@type="number" and @id="'.$id.'"]';
            self::assertSame(1.0, $dom->evaluate('count('.$input.')'));
            self::assertSame($labels[$index], $dom->evaluate('string('.$input.'/@aria-label)'));
            foreach (array_combine(['placeholder', 'min', 'max'], $fields[$id]) as $attribute => $value) {
                self::assertSame($value, $dom->evaluate('string('.$input.'/@'.$attribute.')'));
            }
        }
    }

    public static function localeLabels(): array
    {
        return [
            'fa' => ['fa', 'rtl', [
                'سال جلالی',
                'ماه جلالی',
                'روز ماه جلالی',
                'سال میلادی',
                'ماه میلادی',
                'روز ماه میلادی',
            ]],
            'en' => ['en', 'ltr', [
                'Jalali year',
                'Jalali month',
                'Jalali day of the month',
                'Gregorian year',
                'Gregorian month',
                'Gregorian day of the month',
            ]],
            'tr' => ['tr', 'ltr', [
                'Celali yılı',
                'Celali ayı',
                'Celali ayının günü',
                'Miladi yıl',
                'Miladi ay',
                'Miladi ayın günü',
            ]],
            'ru' => ['ru', 'ltr', [
                'Год по календарю Джалали',
                'Месяц по календарю Джалали',
                'День месяца по календарю Джалали',
                'Год по григорианскому календарю',
                'Месяц по григорианскому календарю',
                'День месяца по григорианскому календарю',
            ]],
            'az' => ['az', 'ltr', [
                'Cəlali təqvimi üzrə il',
                'Cəlali təqvimi üzrə ay',
                'Cəlali təqvimi üzrə ayın günü',
                'Qriqorian təqvimi üzrə il',
                'Qriqorian təqvimi üzrə ay',
                'Qriqorian təqvimi üzrə ayın günü',
            ]],
            'fr' => ['fr', 'ltr', [
                'Année du calendrier jalali',
                'Mois du calendrier jalali',
                'Jour du mois du calendrier jalali',
                'Année du calendrier grégorien',
                'Mois du calendrier grégorien',
                'Jour du mois du calendrier grégorien',
            ]],
            'ar' => ['ar', 'rtl', [
                'السنة في التقويم الجلالي',
                'الشهر في التقويم الجلالي',
                'اليوم من الشهر في التقويم الجلالي',
                'السنة في التقويم الميلادي',
                'الشهر في التقويم الميلادي',
                'اليوم من الشهر في التقويم الميلادي',
            ]],
        ];
    }
}
