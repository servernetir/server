<?php

declare(strict_types=1);

require dirname(__DIR__).'/scripts/localization-page-audit.php';

function pageAuditExpect(bool $result, string $message): void
{
    if (! $result) {
        throw new RuntimeException($message);
    }
}

$fixture = scanLocalizationSurface(<<<'BLADE'
@extends('layouts.site')
@include('partials.header')
{{ __('ui.label') }} {{ __('storage') }} {{ __('ui.'.$dynamic) }}
{{ trans_choice('renewal.month_unit', 2) }} {{ lc($record) }}
{{ $isFa ? 'fa' : 'en' }}
{{-- {{ __('ui.comment_only') }} --}}
BLADE);
pageAuditExpect($fixture['references'] === ['ui.label', 'storage', 'renewal.month_unit'], 'Detect literals and whole groups; exclude comments and dynamic keys');
pageAuditExpect($fixture['dynamic_translation_calls'] === 1 && $fixture['localized_data_calls'] === 1 && $fixture['locale_branches'] === 1, 'Mark unresolved data/locale conditions');
$surface = combinedLocalizationSurface('page', ['page' => $fixture,
    'layouts.site' => scanLocalizationSurface("@include('partials.header') {{ __('ui.title') }}"),
    'partials.header' => scanLocalizationSurface("{{ __('ui.label') }}"),
]);
pageAuditExpect($surface['views_scanned'] === 3, 'Follow shared dependencies and deduplicate');
[$keys, $unknown] = expandLocalizationReferences($surface['references'], ['ui' => ['label' => 'Label', 'title' => 'Title'], 'storage' => ['title' => 'Storage', 'list.0' => 'One'], 'renewal' => ['month_unit' => 'months']]);
pageAuditExpect(count($keys) === 5 && $unknown === [], 'Whole-group references expand to all literal keys');
$report = localizationPageAudit(dirname(__DIR__), TARGET_LOCALES);
$realSurfaces = localizationSurfaces(dirname(__DIR__));
pageAuditExpect(isset($realSurfaces['panel.layout'], $realSurfaces['webtools.css-formatter'], $realSurfaces['pagination.servernet']), 'Customer panel dependencies, web tools and pagination must be inventoried');
pageAuditExpect(! isset($realSurfaces['admin.layout']) && ! isset($realSurfaces['mcp-admin.authorize']), 'Privileged surfaces are outside the customer translation inventory');
foreach ($report as $locale => $views) {
    pageAuditExpect(isset($views['pages.home']) && count($views) > 100, "$locale real frontend views must be scanned");
    pageAuditExpect($views['pages.home']['views_scanned'] > 1, "$locale shared layout dependencies must be included");
    pageAuditExpect($views['account.home']['views_scanned'] > 1 && ! in_array('panel.layout', $views['account.home']['unresolved_includes'], true), "$locale real customer layout dependencies must be included");
    foreach ($views as $view) {
        pageAuditExpect($view['publication_ready'] === false && $view['render_verified'] === false, 'A static check cannot activate or certify a page');
    }
}

echo "Static frontend localization inventory checks passed; no rendering or publishing performed.\n";
