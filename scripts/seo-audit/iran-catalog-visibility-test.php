<?php

// Standalone regression test: real catalog and gate classes, only locale lookup faked.
// Never bootstrap Laravel, connect to a database, or call a provider.
namespace App\Services\Customer {
    function app(): object
    {
        return new class {
            public function getLocale(): string
            {
                return $GLOBALS['fixtureLocale'];
            }
        };
    }
}

namespace {
    use App\Services\Customer\IranSalesGate;
    use App\Services\Customer\IranSalesVisibility;

    require __DIR__.'/../../website/app/Services/Customer/IranSalesGate.php';
    require __DIR__.'/../../website/app/Services/Customer/IranSalesVisibility.php';

    $foreign = ['en', 'tr', 'ru', 'az', 'fr', 'ar'];
    $domestic = ['/vps/iran', '/dedicated/iran', '/dedicated/iran-infrastructure', '/hosting/iran', '/cloud/ir-tehran'];
    $international = ['/vps/germany', '/dedicated/finland', '/hosting/iranian', '/cloud/de-fsn', '/cloud/ireland'];
    $passed = 0;
    $failed = 0;
    $check = static function (bool $expected, bool $actual, string $label) use (&$passed, &$failed): void {
        if ($expected === $actual) {
            $passed++;
        } else {
            $failed++;
            if ($failed <= 5) {
                fwrite(STDERR, "FAIL: $label\n");
            }
        }
    };
    foreach (array_merge(['fa'], $foreign) as $locale) {
        $GLOBALS['fixtureLocale'] = $locale;
        foreach ($domestic as $path) {
            $check($locale === 'fa', IranSalesVisibility::allowsUrl($path), "$locale unprefixed $path");
            foreach ($foreign as $prefix) {
                $url = 'https://servernet.cloud/'.$prefix.$path;
                $check(false, IranSalesVisibility::allowsUrl($url), "$locale $url");
                $check(false, IranSalesVisibility::allowsItem(['href' => $url]), "$locale menu $url");
            }
        }
        foreach ($foreign as $prefix) {
            foreach ($international as $path) {
                $check(true, IranSalesVisibility::allowsUrl('/'.$prefix.$path), "$locale international /$prefix$path");
            }
            foreach (['location', 'loc', 'country'] as $key) {
                $check(false, IranSalesVisibility::allowsUrl('/'.$prefix.'/cloud?'.$key.'=IR'), "$locale query $prefix $key");
            }
        }
        $check(false, IranSalesVisibility::allowsUrl('/%72u/vps/iran'), "$locale percent encoded locale");
        $check(false, IranSalesVisibility::allowsUrl('/AR/VPS/IRAN'), "$locale uppercase locale");
        $check(true, IranSalesVisibility::allowsUrl('/france/vps/iran'), "$locale prefix boundary");
        $check(true, IranSalesVisibility::allowsUrl('/ru/vps/iranian'), "$locale slug boundary");
        $check($locale === 'fa', IranSalesVisibility::allowsUrl('/cloud?location=IR'), "$locale unprefixed query");
        $check(true, IranSalesGate::blocksIranFor(null), "$locale guest gate remains closed");
        $check(false, IranSalesGate::openToUnverified(), "$locale legacy setting cannot open gate");
    }
    echo json_encode(['passed' => $passed, 'failed' => $failed], JSON_THROW_ON_ERROR).PHP_EOL;
    exit($failed === 0 ? 0 : 1);
}
