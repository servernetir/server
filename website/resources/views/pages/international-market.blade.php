@extends('layouts.site')

@php
    use App\Support\InternationalMarket;

    $page = $marketContent['pages'][$marketPage];
    $marketTitle = $page['title'].' | ServerNet';
    $organizationId = rtrim(config('app.url'), '/').'/#organization';
    $schema = [
        'name' => $marketTitle,
        'description' => $page['description'],
        'url' => $marketCanonical,
        'inLanguage' => $marketLocale,
        'publisher' => ['@type' => 'Organization', '@id' => $organizationId, 'name' => 'ServerNet'],
    ];
@endphp

@section('title', $marketTitle)
@section('description', $page['description'])
@section('canonical', $marketCanonical)

@push('head')
    <link rel="stylesheet" href="{{ asset_ver('assets/css/international-market-shared.css') }}">
    <script type="application/ld+json">{!! schema_ld($schema, 'WebPage') !!}</script>
@endpush

@section('content')
    <div id="market-content" class="market container">
        <section class="market-hero">
            <div class="market-hero-content">
                <p class="market-eyebrow">{{ $page['eyebrow'] }}</p>
                <h1>{{ $page['title'] }}</h1>
                <p class="market-description">{{ $page['description'] }}</p>
                <p class="market-lead">{{ $page['lead'] }}</p>
                @if($marketPage === 'gpu')
                    <p class="market-handoff"><a href="#gpu-storage-disclosure">{{ __('gpu.faq6_q', [], $marketLocale) }}</a></p>
                @endif
                <a class="btn btn-primary market-cta" href="{{ $marketCatalogUrl }}">{{ $page['catalog_cta'] ?? $marketContent['catalog_cta'] }} <span aria-hidden="true">↗</span></a>
                <p class="market-handoff">{{ $marketContent['catalog_note'] }}</p>
            </div>
            <div class="market-graphic" aria-hidden="true">
                <div class="market-orb"><span></span><span></span><span></span><span></span></div>
                <div class="market-graphic-label">SERVERNET <span>·</span> CLOUD</div>
            </div>
        </section>
        <section class="market-points" aria-label="{{ $page['title'] }}">
            @foreach($page['sections'] as $index => $point)
                <article class="market-point">
                    <span class="market-index" aria-hidden="true">{{ str_pad((string) ($index + 1), 2, '0', STR_PAD_LEFT) }}</span>
                    <h2>{{ $point['title'] }}</h2>
                    <p>{{ $point['body'] }}</p>
                </article>
            @endforeach
        </section>
        @if($marketPage === 'gpu')
            @include('partials.dedicated-gpu', ['dedicatedCards' => $dedicatedCards ?? []])
        @endif
        <section class="market-related">
            <h2>{{ $marketPage === 'home' ? $marketContent['product_heading'] : $marketContent['related_heading'] }}</h2>
            <div class="market-grid">
                @foreach($marketContent['pages'] as $key => $other)
                    @continue($key === 'home' || $key === $marketPage)
                    <article class="market-card">
                        <p class="market-eyebrow">{{ $other['eyebrow'] }}</p>
                        <h3><a href="{{ InternationalMarket::url($marketLocale, $key) }}">{{ $other['title'] }}</a></h3>
                        <p>{{ $other['description'] }}</p>
                        <a class="market-detail" href="{{ InternationalMarket::url($marketLocale, $key) }}">{{ $marketContent['details'] }} <span aria-hidden="true">↗</span></a>
                    </article>
                @endforeach
            </div>
        </section>
        <section class="market-faq">
            <h2>{{ $marketContent['faq_heading'] }}</h2>
            @foreach($page['faq'] as $question)
                <article class="market-answer">
                    <h3>{{ $question['q'] }}</h3>
                    <p>{{ $question['a'] }}</p>
                </article>
            @endforeach
            @if($marketPage === 'gpu')
                <article class="market-answer" id="gpu-storage-disclosure">
                    <h3>{{ __('gpu.faq6_q', [], $marketLocale) }}</h3>
                    <p>{{ __('gpu.faq6_a', [], $marketLocale) }}</p>
                    @if(config('gpu_idle.enabled', false))
                        <p>{{ __(config('gpu_idle.enforce', false) ? 'gpu-idle.hourly_policy' : 'gpu-idle.preview_policy', [], $marketLocale) }}</p>
                    @endif
                </article>
            @endif
        </section>
    </div>
@endsection
