<?php

declare(strict_types=1);

require_once dirname(__DIR__).'/app/helpers.php';

$fixture = new class {
    public string $locale = 'en';
    public function getLocale(): string { return $this->locale; }
};
function app(): object
{
    global $fixture;

    return $fixture;
}

$data = require dirname(__DIR__).'/config/webdesign.php';
$pricing = $data['pricing'];
$locales = ['fa', 'en', 'tr', 'ru', 'az', 'fr', 'ar'];
$targets = ['ru', 'az', 'fr', 'ar'];
$assert = static function (bool $ok, string $why): void {
    if (! $ok) {
        throw new RuntimeException($why);
    }
};
$maps = [];
$take = static function (array $map, string $path) use (&$maps, $locales, $assert): void {
    $assert(array_values(array_intersect(array_keys($map), $locales)) === $locales, "{$path}: exact seven locale keys");
    $maps[$path] = $map;
};

foreach (['kicker', 'h2', 'lead', 'discount_badge', 'discount_note'] as $key) {
    $take($pricing[$key], "pricing.{$key}");
}
foreach ($pricing['plans'] as $planIndex => $plan) {
    foreach (['name', 'for', 'time', 'cta'] as $key) {
        $take($plan[$key], "pricing.plans.{$planIndex}.{$key}");
    }
    foreach ($plan['features'] as $featureIndex => $feature) {
        $take($feature, "pricing.plans.{$planIndex}.features.{$featureIndex}");
    }
}
$take($pricing['care']['text'], 'pricing.care.text');
$assert(count($maps) === 34, 'Expected exactly 34 pricing locale maps');

$tokens = static function (string $value): array {
    preg_match_all('~\b(?:Core Web Vitals|SEO|ERP|ProcessMaker|BPMN|CTO|SSL)\b|\{[ab]\}|\*\*~u', $value, $matches);
    sort($matches[0], SORT_STRING);

    return $matches[0];
};
foreach ($maps as $path => $map) {
    foreach ($targets as $locale) {
        $fixture->locale = $locale;
        $value = $map[$locale];
        $assert(is_string($value) && trim($value) !== '', "{$path}/{$locale}: empty");
        $assert(mb_strtolower(trim($value)) !== mb_strtolower(trim($map['en'])), "{$path}/{$locale}: English fallback");
        $assert(strip_tags($value) === $value, "{$path}/{$locale}: unexpected HTML");
        $assert(! preg_match('~https?://|mailto:~i', $value), "{$path}/{$locale}: unexpected URL");
        $assert($tokens($value) === $tokens($map['en']), "{$path}/{$locale}: placeholder, Markdown or technical token drift");
        $assert(lc($map) === $value, "{$path}/{$locale}: resolved locale differs");
    }
}

$digits = static function (string $value): array {
    preg_match_all('~[0-9]+~', $value, $matches);

    return $matches[0];
};
$numericMaps = [
    'discount_badge' => [$pricing['discount_badge'], ['20']],
    'starter_pages' => [$pricing['plans'][0]['features'][0], ['6']],
    'starter_time' => [$pricing['plans'][0]['time'], ['2', '3', '30']],
    'business_pages' => [$pricing['plans'][1]['features'][0], ['15', '2', '3']],
    'business_time' => [$pricing['plans'][1]['time'], ['4', '5', '90']],
];
foreach ($numericMaps as $path => [$map, $expected]) {
    foreach ($targets as $locale) {
        $assert($digits($map[$locale]) === $expected, "{$path}/{$locale}: display numbers changed");
    }
}
$assert($pricing['discount_pct'] === 20, 'Discount percentage changed');
$assert($pricing['plans'][0]['price'] === ['irt' => 48_000_000, 'eur' => 1400], 'Starter price changed');
$assert($pricing['plans'][1]['price'] === ['irt' => 105_000_000, 'eur' => 2900], 'Business price changed');
$assert($pricing['plans'][2]['price'] === ['irt' => 260_000_000, 'eur' => 6500, 'from' => true], 'Custom price changed');
$assert($pricing['care']['hosting'] === ['irt' => 3_500_000, 'eur' => 90], 'Hosting care price changed');
$assert($pricing['care']['social'] === ['irt' => 18_000_000, 'eur' => 650], 'Social care price changed');

echo "Web-design pricing: 34 maps, 136 reviewed native fields; prices, placeholders, Markdown and technical tokens preserved.\n";
