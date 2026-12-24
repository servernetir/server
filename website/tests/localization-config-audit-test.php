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

$report = localizationConfigAuditReport(dirname(__DIR__), $real);
$expectedClassified = [
    'config/lookup.php' => 26,
    'config/servers.php' => 40,
    'config/servernet.php' => 2,
    'config/solutions.php' => 1,
];
foreach ($expectedClassified as $path => $expected) {
    $classification = $report['classified_files'][$path] ?? null;
    $counts = array_values(array_unique($classification['missing_by_locale'] ?? []));
    if (($classification['status'] ?? null) !== 'verified'
        || $counts !== [$expected]
        || ($classification['missing_evidence'] ?? ['missing']) !== []) {
        throw new RuntimeException("Guarded config classification drifted for $path");
    }
}
foreach (TARGET_LOCALES as $locale) {
    $classified = array_sum(array_column($report['classified_by_reason'], $locale));
    if ($report['raw_missing_by_locale'][$locale] !== $report['unclassified_missing_by_locale'][$locale] + $classified
        || $report['missing_by_locale'][$locale] !== $report['raw_missing_by_locale'][$locale]) {
        throw new RuntimeException("Config audit accounting or backward-compatible counter drifted for $locale");
    }
}
$drifted = $real;
$drifted['config/lookup.php'][] = [
    'line' => 999999,
    'legacy' => ['fa', 'en', 'tr'],
    'missing' => TARGET_LOCALES,
    'complete' => false,
];
$driftedReport = localizationConfigAuditReport(dirname(__DIR__), $drifted);
if ($driftedReport['classified_files']['config/lookup.php']['status'] !== 'stale') {
    throw new RuntimeException('A changed companion-config gap count must return to the unclassified backlog');
}
foreach (TARGET_LOCALES as $locale) {
    if ($driftedReport['unclassified_missing_by_locale'][$locale] !== $report['unclassified_missing_by_locale'][$locale] + 27) {
        throw new RuntimeException("Stale lookup classification was not restored conservatively for $locale");
    }
}
echo "Static config localization inventory passed; no config execution or database access.\n";

$speed = (require dirname(__DIR__).'/config/pages.php')['speed'];
$sample = 'curl -s -o /dev/null -w "%{time_starttransfer}" PAGE-URL';
foreach (TARGET_LOCALES as $locale) {
    if (array_keys($speed[$locale]) !== array_keys($speed['en']) || count($speed['sections']) !== 4) {
        throw new RuntimeException("Incomplete speed-report structure for $locale");
    }
    $maps = [[$speed['en'], $speed[$locale]]];
    foreach ($speed['sections'] as $section) {
        $maps[] = [$section['en'], $section[$locale]];
    }
    foreach ($maps as [$source, $target]) {
        if (array_keys($source) !== array_keys($target)) {
            throw new RuntimeException("Speed-report field drift for $locale");
        }
        foreach ($source as $key => $value) {
            preg_match_all('/[0-9]+/', $value, $before);
            preg_match_all('/[0-9]+/', $target[$key], $after);
            if ($before[0] !== $after[0] || trim($target[$key]) === '' || $target[$key] === $value
                || strip_tags($target[$key]) !== $target[$key]) {
                throw new RuntimeException("Speed-report copy or numeric drift for $locale/$key");
            }
        }
    }
    foreach ([$sample, 'X-Cache: HIT', 'X-Cache: BYPASS', 'cache-buster', 'ServerNet'] as $literal) {
        if (! str_contains($speed['sections'][1][$locale]['b'], $literal)) {
            throw new RuntimeException("Missing speed-report method literal for $locale");
        }
    }
}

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
$assert(count($real['config/careers.php']) === 11, 'Careers: expected ten listings and one application locale map');
foreach ($locales as $locale) {
    $application = $careers['application'][$locale] ?? [];
    $fixtureLocale->locale = $locale;
    $assert(lc($careers['application']) === $application, 'Careers: application fallback '.$locale);
    $assert(array_keys($application) === ['label', 'subject'], 'Careers: missing application fields '.$locale);
    $assert(substr_count($application['label'], ':position') === 1, 'Careers: role placeholder '.$locale);
    $assert(trim($application['subject']) !== '', 'Careers: empty subject '.$locale);
    foreach ($application as $key => $value) {
        $assert($locale === 'en' || $value !== $careers['application']['en'][$key], 'Careers: English application copy '.$locale);
    }
}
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
echo "Careers public copy: 11 maps, 46 fields in each of seven locales, no submission or external service.\n";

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
$assert(array_keys($recordCopy) === array_keys($lookup['types']), 'Every existing lookup detail page requires native copy');
$recordTextCount = 0;
$firstRecords = ['a', 'aaaa', 'mx', 'ns', 'txt', 'cname'];
$recordTokens = static function (string $text, string $record) use ($firstRecords): array {
    $terms = 'IPv4|IPv6|AAAA|MX|DNS|TTL|SPF/DKIM|Mail Exchange|ServerNet|Google';
    if (in_array($record, ['ns', 'txt', 'cname'], true)) {
        $terms .= '|www\.example\.com|example\.com|www|NS|TXT|CNAME|ALIAS|IP|CDN|SPF|DKIM|DMARC|Microsoft';
    }
    if (! in_array($record, $firstRecords, true)) {
        $terms = 'DNSSEC|DNSKEY|DS|AD|DNSBL|DNS|SOA|CAA|PTR|NS|SSL/TLS|SSL|TLS|HTTPS|HTTP|TCP|ICMP|IPv4|IPv6|IPs?|TTFB|TTL|SPF|DKIM|DMARC|MX|SSH|FTP|HSTS|CSP|XFO|X-Frame-Options|Content-Security-Policy|X-Content-Type-Options|Referrer-Policy|Permissions-Policy|frame-ancestors|nosniff|Report-Only|Core Web Vitals|LCP|CLS|TBT|WebP|Lighthouse|PageSpeed|Googlebot|Google|Gmail|Cloudflare|Quad9|Spamhaus|SpamCop|SORBS|ServerNet|DigiCert|CDN|SEO|check-host\.net|securityheaders\.com|example\.com|htaccess';
    }
    preg_match_all('~https?://[^\s]+|(?<![A-Za-z0-9_])(?:'.$terms.')(?![A-Za-z0-9_])|(?:[0-9]+\.){3}[0-9]+|[0-9]+|:[a-z_][a-z_0-9]*~u', $text, $matches);
    $tokens = array_values(array_unique(array_map(static fn (string $token): string => $token === 'IPs' ? 'IP' : $token, $matches[0])));
    sort($tokens, SORT_STRING);

    return $tokens;
};
foreach ($recordCopy as $record => $versions) {
    $assert(array_keys($versions) === TARGET_LOCALES, "Lookup $record detail locale inventory");
    $tool = $lookup['types'][$record];
    $reference = $tool['en'];
    unset($reference['t']);
    $localizedExample = in_array($record, ['blacklist', 'global-ping'], true);
    if (! $localizedExample) {
        unset($reference['placeholder']);
    }
    $sourceFields = flattenDictionary($reference);
    foreach (['fa', 'en', 'tr'] as $baseLocale) {
        $example = match ($record) {
            'cname' => 'www.example.com',
            'reverse' => '8.8.8.8',
            'redirects' => $baseLocale === 'tr' ? 'example.com/eski-sayfa' : 'example.com/old-page',
            'blacklist', 'global-ping' => 'example.com '.['fa' => 'یا', 'en' => 'or', 'tr' => 'veya'][$baseLocale].' 1.2.3.4',
            default => 'example.com',
        };
        $assert($tool[$baseLocale]['placeholder'] === $example,
            "Lookup $record/$baseLocale preserved input example");
    }
    foreach ($versions as $locale => $copy) {
        $assert(array_keys($copy) === array_keys($reference), "Lookup $record/$locale detail shape");
        $assert(count($copy['faq']) === count($reference['faq']), "Lookup $record/$locale FAQ length");
        $targetFields = flattenDictionary($copy);
        $assert(array_keys($targetFields) === array_keys($sourceFields), "Lookup $record/$locale field inventory");
        $assert(isset($navigation['labels'][$record][$locale]), "Lookup $record/$locale missing shared navigation title");
        if ($localizedExample) {
            $assert($copy['placeholder'] === 'example.com '.['ru' => 'или', 'az' => 'və ya', 'fr' => 'ou', 'ar' => 'أو'][$locale].' 1.2.3.4',
                "Lookup $record/$locale localized input example changed technical literals");
        }
        foreach ($targetFields as $field => $value) {
            $assert(is_string($value) && trim($value) !== '' && strip_tags($value) === $value && $value !== $sourceFields[$field],
                "Lookup $record/$locale/$field requires genuine plain-text copy");
            $assert(placeholders($value) === placeholders($sourceFields[$field]), "Lookup $record/$locale/$field placeholder drifted");
            if (in_array($record, $firstRecords, true) || ! in_array($field, ['h1a', 'h1b'], true)) {
                $assert($recordTokens($value, $record) === $recordTokens($sourceFields[$field], $record),
                    "Lookup $record/$locale/$field technical literal, numeric value or URL drifted");
            }
            // In these answers A denotes a record type, not the English article.
            if ($record === 'cname' && in_array($field, ['faq.1.q', 'faq.1.a', 'faq.2.a'], true)) {
                $assert(preg_match('/(?<![A-Za-z0-9_])A(?![A-Za-z0-9_])/u', $value) === 1,
                    "Lookup $record/$locale/$field missing the A record type");
            }
            $recordTextCount++;
        }
        // A natural heading can move an abbreviation between its two spans.
        // Retain all factual tokens across the complete rendered heading.
        $assert($recordTokens($copy['h1a'].' '.$copy['h1b'], $record) === $recordTokens($reference['h1a'].' '.$reference['h1b'], $record),
            "Lookup $record/$locale combined heading changed technical facts");
    }
}
echo "Native lookup detail fields: {$recordTextCount}; no tool submissions.\n";

// These public config values are constructed by a helper rather than literal
// locale-key arrays, so the generic tokenizer cannot establish their coverage.
// Verify both actual consumers and the shared locale selection without booting
// Laravel or reading live catalogue/customer records.
$equipment = require dirname(__DIR__).'/config/datacenter_content.php';
$parts = require dirname(__DIR__).'/config/parts_content.php';
$hardware = require dirname(__DIR__).'/config/hardware_shop.php';
$assert(array_keys($equipment) === ['storage', 'rack', 'ups', 'switch', 'pdu'], 'Datacenter: existing categories and order');
$equipmentNative = 0;
$equipmentMaps = 0;
$equipmentTokens = static function (string $text): array {
    preg_match_all('~HPE MSA|Dell PowerVault|Synology|QNAP|Cisco|MikroTik|APC|Eaton|SFP\+|C13/C19|(?<![A-Za-z0-9_])(?:SAN|NAS|RAID|UPS|PDU(?:s)?|SKU|PoE|DAC|SFP|VA|W|[0-9]+U|[0-9]+G)(?![A-Za-z0-9_])|[0-9]+(?:[.,][0-9]+)*~u', $text, $matches);
    $tokens = array_values(array_unique(array_map(static fn (string $token): string => $token === 'PDUs' ? 'PDU' : $token, $matches[0])));
    sort($tokens, SORT_STRING);

    return $tokens;
};
foreach ($equipment as $category => $content) {
    $assert(array_keys($content) === ['meta', 'intro', 'guide', 'faq'], "Datacenter {$category}: existing sections");
    $assert($parts[$category] === $content, "Datacenter {$category}: shared parts page config");
    $assert(count($content['guide']) === 2, "Datacenter {$category}: guide count");
    $assert(count($content['faq']) === ($category === 'storage' ? 2 : 1), "Datacenter {$category}: FAQ count");
    $maps = ['meta' => $content['meta'], 'intro' => $content['intro']];
    foreach ($content['guide'] as $index => $row) {
        $assert(array_keys($row) === ['h', 'p'], "Datacenter {$category}: guide shape");
        $assert($hardware['guides'][$category][$index] === ['title' => $row['h'], 'body' => $row['p']], "Datacenter {$category}: hardware guide config");
        $maps["guide.{$index}.h"] = $row['h'];
        $maps["guide.{$index}.p"] = $row['p'];
    }
    foreach ($content['faq'] as $index => $row) {
        $assert(array_keys($row) === ['q', 'a'], "Datacenter {$category}: FAQ shape");
        $maps["faq.{$index}.q"] = $row['q'];
        $maps["faq.{$index}.a"] = $row['a'];
    }
    foreach ($maps as $field => $versions) {
        $assert(array_keys($versions) === $locales, "Datacenter {$category}/{$field}: direct seven-locale map");
        $equipmentMaps++;
        foreach ($locales as $locale) {
            $fixtureLocale->locale = $locale;
            $value = $versions[$locale];
            $where = "Datacenter {$category}/{$field}/{$locale}";
            $assert(is_string($value) && trim($value) !== '' && strip_tags($value) === $value, "{$where}: plain text required");
            $assert(lc($versions) === $value, "{$where}: actual locale helper selection");
            if (! in_array($locale, TARGET_LOCALES, true)) {
                continue;
            }
            $assert($value !== $versions['en'], "{$where}: English fallback");
            $assert(placeholders($value) === placeholders($versions['en']), "{$where}: placeholder drift");
            $assert($equipmentTokens($value) === $equipmentTokens($versions['en']), "{$where}: numeric or technical token drift");
            $equipmentNative++;
        }
    }
}
$assert($equipmentMaps === 42 && $equipmentNative === 168, 'Datacenter: all existing native content fields');
echo "Native datacenter catalogue fields: {$equipmentMaps} maps and {$equipmentNative} new-locale values; both real config consumers use the same content.\n";

// The real PartsShopController supplies parts_content to the shared category
// view, including its meta description, guide, FAQ and FAQ structured data.
// Other hardware JSON content is independent; do not count it as covered.
$partsNative = 0;
$partsMaps = 0;
$partsTokens = static function (string $text): array {
    preg_match_all('~HPE|ProLiant|DDR[345]|Gen[0-9]+|RDIMM|LRDIMM|UDIMM|ECC|Xeon|CPU|NVIDIA|Tesla|P4|T4|A2|vGPU|GPU(?:s)?|Smart Carrier|Basic Carrier|iLO(?: Advanced)?|DIMM|(?<![A-Za-z0-9_])GB(?![A-Za-z0-9_])|[0-9]+(?:[.,][0-9]+)*~u', $text, $matches);
    $tokens = array_map(static fn (string $token): string => $token === 'GPUs' ? 'GPU' : $token, $matches[0]);
    sort($tokens, SORT_STRING);

    return $tokens;
};
// Grouped thousands may use a comma or a typographic space depending on the
// locale. Normalize only grouped integers, retaining the RAID level/model.
$diskRaidTokens = static function (string $text): array {
    preg_match_all('~RAID (?:10|[156])(?![0-9])|HPE|ProLiant|Gen[0-9]+|SSDs?|SAS|SATA|NVMe|IOPS|RAID|Smart Carrier|Basic Carrier|TLER|SMART|PCIe|HBAs?|Smart Array|P420i|P440ar|P408i(?:-a)?|MR416i|Windows Server|Linux|ext4|XFS|ZFS|Ceph|Storage Spaces|AROC|write-back|write-through|iLO|Cache Module|(?<![A-Za-z0-9_])TB(?![A-Za-z0-9_])|[0-9]{1,3}(?:[,\x{0020}\x{00a0}\x{202f}][0-9]{3})+(?![0-9])|[0-9]+~u', $text, $matches);
    $tokens = array_map(static function (string $token): string {
        return match ($token) {
            'SSDs' => 'SSD',
            'HBAs' => 'HBA',
            default => preg_match('~^[0-9]~', $token) === 1 ? preg_replace('~[,\x{0020}\x{00a0}\x{202f}]~u', '', $token) : $token,
        };
    }, $matches[0]);
    sort($tokens, SORT_STRING);

    return $tokens;
};
// Decimal commas are legitimate in several locales; keep model numbers,
// percentages, speed units and virtualisation ratios exact after normalization.
$cpuNicTokens = static function (string $text): array {
    preg_match_all('~HPE|ProLiant|Gen[0-9]+|Xeon(?: Scalable| 6)?|E5-[0-9]+|v[234]|LGA[0-9]+(?:-[0-9]+)?|ECC|GHz|TDP|DIMMs?|vCPUs?|FlexibleLOM|PCIe|RJ45|SFP\+|SFP28|GPU|LACP|TCP|Cat6a|DAC|(?<![A-Za-z0-9_])(?:W|Gb)(?![A-Za-z0-9_])|[0-9]+U|[0-9]+:[0-9]+|[0-9]+(?:[.,][0-9]+)?%?~u', $text, $matches);
    $tokens = array_map(static function (string $token): string {
        return match ($token) {
            'DIMMs' => 'DIMM',
            'vCPUs' => 'vCPU',
            default => preg_match('~^[0-9]~', $token) === 1 ? str_replace(',', '.', $token) : $token,
        };
    }, $matches[0]);
    sort($tokens, SORT_STRING);

    return $tokens;
};
// Power supply/chassis model identifiers, percentages, energy and bay sizes.
$psuChassisTokens = static function (string $text): array {
    preg_match_all('~HPE|ProLiant|Gen[0-9]+|Common Slot|Flex Slot|Platinum|GPU|iLO|PSU|DL[0-9]+|[Bb]arebone|SFF|LFF|IOPS|SSDs?|ECC|PCIe|[0-9]+U|(?<![A-Za-z0-9_])(?:W|kWh)(?![A-Za-z0-9_])|[0-9]+(?:[.,][0-9]+)?%?~u', $text, $matches);
    $tokens = array_map(static function (string $token): string {
        return match ($token) {
            'SSDs' => 'SSD',
            'Barebone' => 'barebone',
            default => preg_match('~^[0-9]~', $token) === 1 ? str_replace(',', '.', $token) : $token,
        };
    }, $matches[0]);
    sort($tokens, SORT_STRING);

    return $tokens;
};
$partsCategoryCounts = ['ram' => [3, 3], 'gpu' => [2, 1], 'other' => [2, 1], 'disk' => [3, 3], 'raid' => [3, 2], 'cpu' => [4, 3], 'nic' => [3, 2], 'psu' => [3, 2], 'chassis' => [3, 1]];
$literalCategories = array_keys(array_diff_key($parts, $equipment));
$expectedCategories = array_keys($partsCategoryCounts);
sort($literalCategories, SORT_STRING);
sort($expectedCategories, SORT_STRING);
$assert($literalCategories === $expectedCategories, 'Parts: all actual literal categories must be covered');
foreach ($partsCategoryCounts as $category => [$guideCount, $faqCount]) {
    $tokensForCategory = match ($category) {
        'disk', 'raid' => $diskRaidTokens,
        'cpu', 'nic' => $cpuNicTokens,
        'psu', 'chassis' => $psuChassisTokens,
        default => $partsTokens,
    };
    $content = $parts[$category];
    $assert(array_keys($content) === ['meta', 'intro', 'guide', 'faq'], "Parts {$category}: existing sections");
    $assert(count($content['guide']) === $guideCount && count($content['faq']) === $faqCount, "Parts {$category}: existing guide and FAQ counts");
    $maps = ['meta' => $content['meta'], 'intro' => $content['intro']];
    foreach ($content['guide'] as $i => $row) {
        $assert(array_keys($row) === ['h', 'p'], "Parts {$category}: guide shape");
        $maps["guide.{$i}.h"] = $row['h'];
        $maps["guide.{$i}.p"] = $row['p'];
    }
    foreach ($content['faq'] as $i => $row) {
        $assert(array_keys($row) === ['q', 'a'], "Parts {$category}: FAQ shape");
        $maps["faq.{$i}.q"] = $row['q'];
        $maps["faq.{$i}.a"] = $row['a'];
    }
    foreach ($maps as $field => $versions) {
        $assert(array_keys($versions) === $locales, "Parts {$category}/{$field}: direct seven-locale map");
        $partsMaps++;
        foreach ($locales as $locale) {
            $fixtureLocale->locale = $locale;
            $value = $versions[$locale];
            $where = "Parts {$category}/{$field}/{$locale}";
            $assert(is_string($value) && trim($value) !== '' && strip_tags($value) === $value, "{$where}: plain text required");
            $assert(lc($versions) === $value, "{$where}: actual locale helper selection");
            if (! in_array($locale, TARGET_LOCALES, true)) {
                continue;
            }
            $assert($value !== $versions['en'], "{$where}: English fallback");
            $assert(placeholders($value) === placeholders($versions['en']), "{$where}: placeholder drift");
            $assert($tokensForCategory($value) === $tokensForCategory($versions['en']), "{$where}: numerical or technical token drift");
            $partsNative++;
        }
    }
}
$assert($partsMaps === 106 && $partsNative === 424, 'Parts: all literal catalogue fields');
echo "Native literal parts catalogue fields: {$partsMaps} maps and {$partsNative} new-locale values; all nine literal categories, direct shared config selection.\n";

// The hardware guidance JSON is loaded by the real hardware_shop config.
// Its shared copy and hardware guides are distinct from the parts category
// introductions above. Cover every copy and kind entry, not a sample.
$guidanceSource = json_decode(file_get_contents(dirname(__DIR__).'/database/catalog/hardware-guidance-20261014.json'), true, 512, JSON_THROW_ON_ERROR);
$assert(count($guidanceSource['copy']) === 23 && count($guidanceSource['kinds']) === 11, 'Hardware guidance: copy and kind inventory');
$assert($hardware['copy'] === $guidanceSource['copy'] && $hardware['kinds'] === $guidanceSource['kinds'], 'Hardware guidance: real config source');
$guidanceMaps = [];
foreach (['copy', 'kinds'] as $section) {
    foreach ($hardware[$section] as $key => $versions) {
        $guidanceMaps[$section.'.'.$key] = $versions;
    }
}
$reviewedGuideCounts = ['cpu' => 3, 'ram' => 3, 'disk' => 3, 'raid' => 2, 'nic' => 2, 'psu' => 2, 'server' => 3, 'gpu' => 2, 'cooling' => 2, 'motherboard' => 2, 'caddy' => 2, 'rail' => 2, 'riser' => 2, 'battery' => 2, 'sfp' => 2, 'licence' => 2, 'accessory' => 2, 'cable' => 2, 'other' => 2, 'chassis' => 3, 'storage' => 3];
$assert(array_keys($guidanceSource['guides']) === array_keys($reviewedGuideCounts), 'Hardware guidance: every JSON guide category must be covered');
$assert(array_keys($hardware['guides']) === array_values(array_unique(array_merge(array_keys($reviewedGuideCounts), array_keys($equipment)))), 'Hardware guidance: effective guide inventory including datacenter overrides');
foreach ($reviewedGuideCounts as $category => $expected) {
    $assert(count($guidanceSource['guides'][$category]) === $expected, "Hardware guidance {$category}: guide inventory");
    // The datacenter config deliberately replaces the raw storage guide.
    // Audit the original JSON as well as the actual effective config.
    $effectiveGuide = isset($equipment[$category])
        ? array_map(static fn (array $row): array => ['title' => $row['h'], 'body' => $row['p']], $equipment[$category]['guide'])
        : $guidanceSource['guides'][$category];
    $assert($hardware['guides'][$category] === $effectiveGuide, "Hardware guidance {$category}: effective config source");
    foreach ($guidanceSource['guides'][$category] as $index => $row) {
        $assert(array_keys($row) === ['title', 'body'], "Hardware guidance {$category}: guide shape");
        foreach ($row as $field => $versions) {
            $guidanceMaps["guides.{$category}.{$index}.{$field}"] = $versions;
        }
    }
}
$guideTokens = static function (string $text): array {
    preg_match_all('~Fibre Channel|Ethernet|VMs?|CPUs?|RAM|BIOS|TDP|ECC|DDR[345]|LRDIMM|RDIMM|UDIMM|IOPS|TB|SSD|SAS|SATA|NVMe|SFF|LFF|RAID|HBAs?|OS|NICs?|PCIe|FLR|FlexibleLOM|RJ45|SFP|DAC|PSUs?|GPUs?|AC/DC|PDUs?|UPS|VRAM|CUDA|Smart/Basic Carriers|(?<![A-Za-z0-9_])U(?![A-Za-z0-9_])|AI|IA|[0-9]+(?:[.,][0-9]+)?~u', $text, $matches);
    $tokens = array_map(static fn (string $token): string => $token === 'IA' ? 'AI' : rtrim($token, 's'), $matches[0]);
    sort($tokens, SORT_STRING);

    return $tokens;
};
$guidanceNative = 0;
foreach ($guidanceMaps as $key => $versions) {
    $assert(array_keys($versions) === $locales, "Hardware guidance {$key}: seven direct locale keys");
    foreach ($locales as $locale) {
        $fixtureLocale->locale = $locale;
        $value = $versions[$locale];
        $where = "Hardware guidance {$key}/{$locale}";
        $assert(is_string($value) && trim($value) !== '' && strip_tags($value) === $value, "{$where}: nonempty plain text");
        $assert(lc($versions) === $value, "{$where}: direct locale selection");
        if (in_array($locale, TARGET_LOCALES, true)) {
            $assert($value !== $versions['en'], "{$where}: English copy");
            $assert(placeholders($value) === placeholders($versions['en']), "{$where}: placeholder drift");
            if (str_starts_with($key, 'guides.')) {
                $assert($guideTokens($value) === $guideTokens($versions['en']), "{$where}: technical token drift");
            }
            $guidanceNative++;
        }
    }
}
$assert(count($guidanceMaps) === 130 && $guidanceNative === 520, 'Hardware guidance: all JSON copy, kinds and guide fields');
echo "Native JSON hardware guidance fields: 130 maps and {$guidanceNative} new-locale values; all raw maps and effective guide inventory verified.\n";
