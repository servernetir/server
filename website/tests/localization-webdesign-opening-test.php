<?php

declare(strict_types=1);

// This literal public config has no application, provider or database side effects.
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
$locales = ['fa', 'en', 'tr', 'ru', 'az', 'fr', 'ar'];
$targets = array_slice($locales, 3);
$assert = static function (bool $ok, string $why): void {
    if (! $ok) {
        throw new RuntimeException($why);
    }
};
$maps = [];
$collect = static function (array $node, string $path) use (&$collect, &$maps): void {
    if (isset($node['fa'], $node['en'], $node['tr'])) {
        $maps[$path] = $node;
        return;
    }
    foreach ($node as $key => $value) {
        if (is_array($value)) {
            $collect($value, $path.'.'.$key);
        }
    }
};
foreach (['city', 'meta', 'hero', 'stats', 'problem', 'services'] as $section) {
    $collect($data[$section], $section);
}

$assert(count($maps) === 36, 'Expected exactly 36 locale maps in the opening sections');
foreach (['background', 'process', 'cta'] as $section) {
    $collect($data[$section], $section);
}
$faq = $data['faq'];
$assert(count($faq['items']) === 5, 'Original FAQ inventory changed');
$assert($faq['items'][1]['q']['en'] === 'How do payments work?', 'Payment FAQ moved');
unset($faq['items'][1]); // The payment terms belong to the separate pricing-copy batch.
$collect($faq, 'faq');

$assert(count($maps) === 67, 'Expected 36 opening and 31 follow-up locale maps');
$assert(count($data['background']['items']) === 3 && count($data['process']['items']) === 4, 'Original experience and process shape changed');
$assert(array_column($data['stats'], 'n') === ['15', '7', '3', 'ISO'], 'Original statistics changed');
$assert(count($data['problem']['items']) === 4 && count($data['services']['items']) === 4, 'Original card shape changed');
$tokens = static function (string $value): array {
    preg_match_all('~[0-9]+|\b(?:BPMN|ERP|VPS|EN|TR|FA|ISO|ProcessMaker|DevOps|LinkedIn)\b|\{[a-z_]+\}|:[a-z_]+(?=\s|$)|\*\*~u', $value, $matches);
    sort($matches[0], SORT_STRING);
    return $matches[0];
};
foreach ($maps as $path => $map) {
    $assert(array_values(array_intersect(array_keys($map), $locales)) === $locales, "{$path}: exact seven locale keys");
    foreach ($targets as $locale) {
        $fixture->locale = $locale;
        $value = $map[$locale];
        $assert(is_string($value) && trim($value) !== '', "{$path}/{$locale}: empty");
        $assert($value !== $map['en'], "{$path}/{$locale}: English fallback");
        $assert(strip_tags($value) === $value, "{$path}/{$locale}: unexpected HTML");
        $assert(! preg_match('~https?://|mailto:~i', $value), "{$path}/{$locale}: unexpected URL");
        $assert($tokens($value) === $tokens($map['en']), "{$path}/{$locale}: numeric or technical token drift");
        $assert(lc($map) === $value, "{$path}/{$locale}: resolved locale differs");
        $assert(($map[$fixture->getLocale()] ?? $map['en']) === $value, "{$path}/{$locale}: template locale selection differs");
    }
}
echo "Webdesign opening and follow-up: 67 maps, 268 native fields, exact locale resolution; no network or publication.\n";
