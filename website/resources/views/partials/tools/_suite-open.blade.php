@push('head')
<link rel="stylesheet" href="{{ asset_ver('assets/css/tool-suite.css') }}">
<script defer src="{{ asset_ver('assets/js/tool-suite.js') }}"></script>
@endpush
@php
    $sxType = match ($suite) {
        'webtools' => 'CollectionPage',
        'remote', 'bpmn-designer' => 'WebPage',
        default => null,
    };
    $sxPage = ['name' => trim($__env->yieldContent('title')), 'url' => url()->current(),
        'inLanguage' => app()->getLocale(), 'description' => trim($__env->yieldContent('description'))];
    $sxCrumbs = ['itemListElement' => [
        ['@type' => 'ListItem', 'position' => 1, 'item' => lroute('home'), 'name' => __('ui.bl_home')],
        ['@type' => 'ListItem', 'position' => 2, 'item' => url()->current(), 'name' => $sxPage['name']],
    ]];
@endphp
@if($sxType)
<script type="application/ld+json">{!! schema_ld($sxPage, $sxType) !!}</script>
@endif
@if(!in_array($suite, ['solutions','ip','meet','app-builder','domain-ideas','speedtest'], true))
<script type="application/ld+json">{!! schema_ld($sxCrumbs, 'BreadcrumbList') !!}</script>
@endif
<div class="snx" data-snx="{{ $suite }}" data-copied="{{ $sx['copied'] }}">
