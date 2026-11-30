<?php

declare(strict_types=1);

require dirname(__DIR__).'/scripts/localization-config-audit.php';

$fixture = <<<'FIXTURE'
<?php
return [
    'example' => [
        'fa' => 'text', 'en' => 'text', 'tr' => 'text',
        'ru' => 'text', 'ar' => 'text',
    ],
    'nested' => ['data' => ['fa' => env('NOT_READ'), 'en' => 'text', 'tr' => 'text']],
    'complete' => ['fa' => 'x', 'en' => 'x', 'tr' => 'x', 'ru' => 'x', 'az' => 'x', 'fr' => 'x', 'ar' => 'x'],
    'only_one' => ['fa' => 'not a locale map'],
];
FIXTURE;
$maps = configLocaleMaps($fixture);
if (count($maps) !== 3 || $maps[0]['missing'] !== ['az', 'fr'] || $maps[1]['missing'] !== TARGET_LOCALES || ! $maps[2]['complete']) {
    throw new RuntimeException('Config tokenizer failed to inventory exact nested locale-map keys');
}
if (str_contains(json_encode($maps, JSON_THROW_ON_ERROR), 'NOT_READ')) {
    throw new RuntimeException('Config values must never be emitted');
}
$real = localizationConfigAudit(dirname(__DIR__));
if (count($real) < 10 || ! isset($real['config/pages.php'], $real['config/catalog/cloud.php'])) {
    throw new RuntimeException('Expected actual public config locale maps to be inventoried');
}
echo "Static config localization inventory passed; no config execution or database access.\n";

// careers.php is a known public literal; unlike the general inventory, it can
// be loaded explicitly without bootstrapping Laravel or sending applications.
$careers = require dirname(__DIR__).'/config/careers.php';
$locales = ['fa', 'en', 'tr', ...TARGET_LOCALES];
// Exercise the actual presentation helper with a synthetic locale only.
// There is no Laravel application boot, HTTP request or applicant data.
$fixtureLocale = new class {
    public string $locale = 'en';

    public function getLocale(): string
    {
        return $this->locale;
    }
};
function app(): object
{
    global $fixtureLocale;

    return $fixtureLocale;
}
require_once dirname(__DIR__).'/app/helpers.php';
$assert = static function (bool $condition, string $message): void {
    if (! $condition) {
        throw new RuntimeException($message);
    }
};
$assert(count($careers['perks']) === 4, 'Careers: expected four existing benefits');
$assert(array_column($careers['positions'], 'slug') === [
    'linux-network-engineer', 'devops-sre', 'fullstack-developer',
    'technical-support', 'sales-account', 'content-seo',
], 'Careers: role slugs and ordering must remain unchanged');
$assert(count($real['config/careers.php']) === 10, 'Careers: expected ten public locale maps');
foreach ($real['config/careers.php'] as $map) {
    $assert($map['complete'], 'Careers: missing locale map');
}
foreach (['perks', 'positions'] as $section) {
    foreach ($careers[$section] as $index => $row) {
        if ($section === 'positions') {
            $assert($row['type'] === 'full', 'Careers: employment type must remain unchanged');
        }
        foreach ($locales as $locale) {
            $where = "Careers {$section}.{$index}.{$locale}";
            $copy = $row[$locale] ?? [];
            $fixtureLocale->locale = $locale;
            $assert(lc($row) === $copy, $where.' incorrect locale selected by lc()');
            $assert(array_keys($copy) === array_keys($row['en']), $where.' missing native fields');
            $assert(is_string($copy['t']) && trim($copy['t']) !== '', $where.' empty title');
            $assert(is_string($copy['d']) && trim($copy['d']) !== '', $where.' empty description');
            $assert(! str_contains($copy['t'], "'") && ! str_contains($copy['t'], '\\'), $where.' invalid form option literal');
            if ($locale !== 'en') {
                $assert($copy['t'] !== $row['en']['t'] && $copy['d'] !== $row['en']['d'], $where.' English fallback');
            }
            if ($section === 'positions') {
                $assert(count($copy['req']) === count($row['en']['req']), $where.' missing requirements');
                foreach ($copy['req'] as $requirement) {
                    $assert(is_string($requirement) && trim($requirement) !== '', $where.' empty requirement');
                }
                if ($row['slug'] === 'technical-support' && in_array($locale, TARGET_LOCALES, true)) {
                    $assert(str_contains($copy['req'][3], '24/7'), $where.' support shift coverage changed');
                }
            }
        }
    }
}
$careersView = (string) file_get_contents(dirname(__DIR__).'/resources/views/pages/careers.blade.php');
preg_match_all("/__\\('ui\\.([a-z_]+)'/", $careersView, $careersUiKeys);
$assert(count(array_unique($careersUiKeys[1])) >= 20, 'Careers: UI key inventory incomplete');
foreach ($locales as $locale) {
    $ui = require dirname(__DIR__).'/lang/'.$locale.'/ui.php';
    foreach ($careersUiKeys[1] as $key) {
        $assert(isset($ui[$key]) && is_string($ui[$key]) && trim($ui[$key]) !== '', "Careers: missing UI {$locale}.{$key}");
    }
}
echo "Careers public copy: 10 maps, 44 fields in each of seven locales, no submission or external service.\n";

$blog = require dirname(__DIR__).'/config/blog.php';
$docs = require dirname(__DIR__).'/config/docs.php';
$categoryFields = 0;
$sectionFields = 0;
foreach ($blog['categories'] as $key => $row) {
    $assert(array_keys($row) === ['icon', 'accent', ...$locales], 'Blog '.$key.' locale map or metadata drifted');
    foreach (TARGET_LOCALES as $locale) {
        $fixtureLocale->locale = $locale;
        $copy = $row[$locale];
        $assert(lc($row) === $copy && is_string($copy) && trim($copy) !== '' && $copy !== $row['en'],
            "Blog $key/$locale requires native category copy");
        $assert(strip_tags($copy) === $copy, "Blog $key/$locale must be plain text");
        $categoryFields++;
    }
}
foreach ($docs['sections'] as $key => $row) {
    $assert(array_keys($row) === ['icon', ...$locales], 'Docs '.$key.' locale map or icon drifted');
    foreach (TARGET_LOCALES as $locale) {
        $fixtureLocale->locale = $locale;
        $copy = $row[$locale];
        $assert(lc($row) === $copy && array_keys($copy) === ['t', 'd'], "Docs $key/$locale requires a native title and description");
        foreach ($copy as $field => $value) {
            $assert(is_string($value) && trim($value) !== '' && $value !== $row['en'][$field],
                "Docs $key/$locale/$field may not fall back to English");
            $assert(strip_tags($value) === $value, "Docs $key/$locale/$field must be plain text");
            preg_match_all('/DNS|SSL|WordPress|Kubernetes|CDN|ServerNet/', $row['en'][$field], $expectedTerms);
            preg_match_all('/DNS|SSL|WordPress|Kubernetes|CDN|ServerNet/', $value, $actualTerms);
            $assert($expectedTerms[0] === $actualTerms[0], "Docs $key/$locale/$field technical name drifted");
            $sectionFields++;
        }
    }
}
echo "Public blog category fields: {$categoryFields}; public documentation section fields: {$sectionFields}.\n";

$hubs = require dirname(__DIR__).'/config/toolhub.php';
$nativeHubTexts = 0;
$hubTokens = static function (string $text): array {
    // ASCII boundaries also match protocol names joined to an Arabic conjunction.
    preg_match_all('~https?://[^\s]+|(?<![A-Za-z0-9_])(?:DNS-over-HTTPS|DNSSEC|DNS|SSL|PTR|AAAA|A|MX|NS|TXT|CNAME|SOA|CAA|IP|SPF|SSH|HTTPS|HTTP|FTP|Google)(?![A-Za-z0-9_])|[0-9]+|:[a-z_][a-z_0-9]*~u', $text, $matches);
    $tokens = array_values(array_unique($matches[0]));
    sort($tokens, SORT_STRING);

    return $tokens;
};
foreach ($hubs as $key => $hub) {
    $assert(count($hub['en']['faq']) === 3, "Lookup $key FAQ shape drifted");
    foreach (TARGET_LOCALES as $locale) {
        $fixtureLocale->locale = $locale;
        $copy = $hub[$locale];
        $assert($copy === lc($hub) && array_keys($copy) === array_keys($hub['en']), "Lookup $key/$locale shape or fallback");
        $assert($copy['placeholder'] === 'example.com', "Lookup $key/$locale altered the example domain");
        $source = flattenDictionary($hub['en']);
        $target = flattenDictionary($copy);
        $assert(array_keys($source) === array_keys($target), "Lookup $key/$locale field/FAQ structure changed");
        unset($target['placeholder']);
        foreach ($target as $field => $value) {
            $assert(is_string($value) && trim($value) !== '' && $value !== $source[$field] && strip_tags($value) === $value,
                "Lookup $key/$locale/$field requires genuine plain-text copy");
            $assert($hubTokens($source[$field]) === $hubTokens($value), "Lookup $key/$locale/$field technical literal drifted");
            $nativeHubTexts++;
        }
    }
}
echo "Native lookup hub text fields: {$nativeHubTexts}; no network checks submitted.\n";

$lookup = require dirname(__DIR__).'/config/lookup.php';
$navigation = require dirname(__DIR__).'/config/lookup-navigation.php';
$assert(array_keys($navigation['labels']) === array_keys($lookup['types']), 'Lookup navigation must include exactly the existing tool slugs');
$assert(array_keys($navigation['groups']) === array_keys($lookup['groups']), 'Lookup navigation must include exactly the existing group slugs');
$labelCount = 0;
foreach ($navigation as $map => $entries) {
    foreach ($entries as $key => $entry) {
        $assert(array_keys($entry) === TARGET_LOCALES, "Lookup $map/$key locale inventory");
        $source = $map === 'groups' ? $lookup['groups'][$key]['en'] : $lookup['types'][$key]['en']['t'];
        foreach (TARGET_LOCALES as $locale) {
            $fixtureLocale->locale = $locale;
            $text = $entry[$locale];
            $assert(is_string($text) && trim($text) !== '' && $text !== $source && strip_tags($text) === $text,
                "Lookup $map/$key/$locale must have native plain-text copy");
            $assert(lc($entry) === $text, "Lookup $map/$key/$locale must be present directly");
            preg_match_all('/Core Web Vitals|(?<![A-Za-z])(?:DNSSEC|DNS|SSL|TTFB|AAAA|A|MX|NS|TXT|CNAME|SOA|CAA)(?![A-Za-z])/u', $text, $actual);
            preg_match_all('/Core Web Vitals|(?<![A-Za-z])(?:DNSSEC|DNS|SSL|TTFB|AAAA|A|MX|NS|TXT|CNAME|SOA|CAA)(?![A-Za-z])/u', $source, $expected);
            $assert($actual[0] === $expected[0], "Lookup $map/$key/$locale protocol or metric changed");
            $labelCount++;
        }
    }
}
echo "Native lookup navigation fields: {$labelCount}; tool rules and input metadata unchanged.\n";

$recordCopy = require dirname(__DIR__).'/config/lookup-record-copy.php';
$assert(array_keys($recordCopy) === ['a', 'aaaa', 'mx', 'ns', 'txt', 'cname'], 'Reviewed record copy scope changed');
$recordTextCount = 0;
$recordTokens = static function (string $text, bool $extended): array {
    $terms = 'IPv4|IPv6|AAAA|MX|DNS|TTL|SPF/DKIM|Mail Exchange|ServerNet|Google';
    if ($extended) {
        $terms .= '|www\.example\.com|example\.com|www|NS|TXT|CNAME|ALIAS|IP|CDN|SPF|DKIM|DMARC|Microsoft';
    }
    preg_match_all('~https?://[^\s]+|(?<![A-Za-z0-9_])(?:'.$terms.')(?![A-Za-z0-9_])|(?:[0-9]+\.){3}[0-9]+|[0-9]+|:[a-z_][a-z_0-9]*~u', $text, $matches);
    $tokens = array_values(array_unique($matches[0]));
    sort($tokens, SORT_STRING);

    return $tokens;
};
foreach ($recordCopy as $record => $versions) {
    $assert(array_keys($versions) === TARGET_LOCALES, "Lookup $record detail locale inventory");
    $tool = $lookup['types'][$record];
    $reference = $tool['en'];
    unset($reference['t'], $reference['placeholder']);
    $sourceFields = flattenDictionary($reference);
    $extended = in_array($record, ['ns', 'txt', 'cname'], true);
    foreach (['fa', 'en', 'tr'] as $baseLocale) {
        $assert($tool[$baseLocale]['placeholder'] === ($record === 'cname' ? 'www.example.com' : 'example.com'),
            "Lookup $record/$baseLocale preserved input example");
    }
    foreach ($versions as $locale => $copy) {
        $assert(array_keys($copy) === array_keys($reference), "Lookup $record/$locale detail shape");
        $assert(count($copy['faq']) === count($reference['faq']), "Lookup $record/$locale FAQ length");
        $targetFields = flattenDictionary($copy);
        $assert(array_keys($targetFields) === array_keys($sourceFields), "Lookup $record/$locale field inventory");
        $assert(isset($navigation['labels'][$record][$locale]), "Lookup $record/$locale missing shared navigation title");
        foreach ($targetFields as $field => $value) {
            $assert(is_string($value) && trim($value) !== '' && strip_tags($value) === $value && $value !== $sourceFields[$field],
                "Lookup $record/$locale/$field requires genuine plain-text copy");
            $assert($recordTokens($value, $extended) === $recordTokens($sourceFields[$field], $extended),
                "Lookup $record/$locale/$field technical literal, numeric value or URL drifted");
            // In these answers A denotes a record type, not the English article.
            if ($record === 'cname' && in_array($field, ['faq.1.q', 'faq.1.a', 'faq.2.a'], true)) {
                $assert(preg_match('/(?<![A-Za-z0-9_])A(?![A-Za-z0-9_])/u', $value) === 1,
                    "Lookup $record/$locale/$field missing the A record type");
            }
            $recordTextCount++;
        }
    }
}
echo "Native DNS record detail fields: {$recordTextCount}; no tool submissions.\n";
