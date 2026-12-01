<?php

declare(strict_types=1);

use Illuminate\Filesystem\Filesystem;
use Illuminate\Translation\FileLoader;
use Illuminate\Translation\Translator;

require dirname(__DIR__).'/vendor/autoload.php';
require dirname(__DIR__).'/scripts/localization-coverage.php';

$lang = dirname(__DIR__).'/lang';
$loader = new FileLoader(new Filesystem(), $lang);
$expected = [
    'fa' => [
        'records' => [0 => '۰ رکورد', 1 => '۱ رکورد', 2 => '۲ رکورد', 12 => '۱۲ رکورد'],
        'unit' => 'ماه',
        'single' => 'یک ماه استفاده از سرویس، یک پرداخت',
        'multiple' => [2 => '۲ ماه استفاده از سرویس، یک پرداخت', 12 => '۱۲ ماه استفاده از سرویس، یک پرداخت'],
    ],
    'tr' => [
        'records' => [0 => '0 kayıt', 1 => '1 kayıt', 2 => '2 kayıt', 12 => '12 kayıt'],
        'unit' => 'ay',
        'single' => 'Tek ödemeyle bir aylık hizmet',
        'multiple' => [2 => 'Tek ödemeyle 2 aylık hizmet', 12 => 'Tek ödemeyle 12 aylık hizmet'],
    ],
];
$check = static function ($actual, $expected, string $label): void {
    if ($actual !== $expected) {
        throw new RuntimeException($label.': expected '.var_export($expected, true).', got '.var_export($actual, true));
    }
};
foreach ($expected as $locale => $cases) {
    foreach (['dns', 'renewal'] as $group) {
        $reference = loadDictionary("$lang/en/$group.php");
        $candidate = loadDictionary("$lang/$locale/$group.php");
        $check(compareDictionaries($reference, $candidate), ['missing' => [], 'extra' => [], 'invalid' => []], "$locale/$group structure");
    }
    $translator = new Translator($loader, $locale);
    // No fallback: the actual Laravel translator selects from local files.
    $translator->setFallback($locale);
    foreach ($cases['records'] as $number => $label) {
        $replacement = $locale === 'fa' ? strtr((string) $number, ['0' => '۰', '1' => '۱', '2' => '۲']) : (string) $number;
        $check($translator->choice('dns.list.records', $number, ['n' => $replacement]), $label, "$locale/$number records");
    }
    foreach ([1, 2, 12] as $number) {
        $replacement = $locale === 'fa' ? strtr((string) $number, ['1' => '۱', '2' => '۲']) : (string) $number;
        $check($translator->choice('renewal.month_unit', $number), $cases['unit'], "$locale/$number unit");
        $check($translator->choice('renewal.period_caption', $number, ['months' => $replacement]), $number === 1 ? $cases['single'] : $cases['multiple'][$number], "$locale/$number caption");
    }
}
echo "Customer plural localization: 6 corrected entries, 20 Laravel choice checks and 4 direct dictionary comparisons.\n";
