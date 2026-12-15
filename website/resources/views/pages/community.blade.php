@extends('layouts.site')

@section('faOnly', true)
@section('title', __('community_page.meta_title'))
@section('description', __('community_page.meta_description'))

@push('head')
<link rel="stylesheet" href="{{ asset_ver('assets/css/community-product.css') }}">
<script src="{{ asset_ver('assets/js/community-gallery.js') }}" defer></script>
@endpush

@section('content')
<div class="sn-community">
  <script type="application/ld+json">{!! schema_ld([
      'name' => __('community_page.schema_name'),
      'description' => __('community_page.schema_description'),
      'serviceType' => __('community_page.schema_service_type'),
      'url' => lroute('community.show'),
      'provider' => ['@'.'type' => 'Organization', 'name' => __('community_page.schema_provider'), 'url' => lroute('home')],
  ], 'Service') !!}</script>

  <section class="community-hero" aria-labelledby="community-title">
    <div class="container">
      <div class="community-hero-copy">
        <p class="community-eyebrow"><span aria-hidden="true"></span>{{ __('community_intro.eyebrow') }}</p>
        <h1 id="community-title">{{ __('community_intro.title') }} <span>{{ __('community_intro.subtitle') }}</span></h1>
        <p class="community-lead">{{ __('community_intro.intro') }}</p>
        <div class="community-actions">
          <a class="btn btn-primary" href="#community-plans">{{ __('community_intro.choose') }}<svg class="icon" aria-hidden="true"><use href="#i-arrow"/></svg></a>
          <a class="btn btn-glass" href="#community-preview">{{ __('community_intro.preview') }}<svg class="icon" aria-hidden="true"><use href="#i-eye"/></svg></a>
        </div>
        <ul class="community-highlights" aria-label="{{ __('community_intro.features') }}">
          <li><svg class="icon" aria-hidden="true"><use href="#i-server"/></svg>{{ __('community_intro.hosting') }}</li>
          <li><svg class="icon" aria-hidden="true"><use href="#i-link"/></svg>{{ __('community_intro.address') }}</li>
          <li><svg class="icon" aria-hidden="true"><use href="#i-users"/></svg>{{ __('community_intro.admin') }}</li>
        </ul>
      </div>
      <div class="community-preview" id="community-preview" aria-labelledby="community-preview-title">
        <div class="community-preview-heading">
          <h2 id="community-preview-title">{{ __('community_intro.heading') }}</h2>
          <p>{{ __('community_intro.lead') }}</p>
        </div>
        <div class="community-gallery" data-community-gallery>
          <figure class="community-shot community-shot-main">
            <a href="{{ asset_ver('assets/images/community/community-chat.webp') }}" data-community-image data-caption="{{ __('community_intro.chat_caption') }}" aria-label="{{ __('community_intro.chat_zoom') }}">
              <img src="{{ asset_ver('assets/images/community/community-chat.webp') }}" width="1363" height="936" fetchpriority="high" decoding="async" alt="{{ __('community_intro.chat_alt') }}">
              <span class="community-shot-expand" aria-hidden="true"><svg class="icon"><use href="#i-eye"/></svg>{{ __('community_intro.view') }}</span>
            </a>
            <figcaption><span>{{ __('community_page.gallery_number_1') }}</span>{{ __('community_intro.chat_label') }}</figcaption>
          </figure>
          <figure class="community-shot community-shot-channels">
            <a href="{{ asset_ver('assets/images/community/community-channels.webp') }}" data-community-image data-caption="{{ __('community_intro.channels_caption') }}" aria-label="{{ __('community_intro.channels_zoom') }}">
              <img src="{{ asset_ver('assets/images/community/community-channels.webp') }}" width="1363" height="936" loading="lazy" decoding="async" alt="{{ __('community_intro.channels_alt') }}">
              <span class="community-shot-expand" aria-hidden="true"><svg class="icon"><use href="#i-eye"/></svg>{{ __('community_intro.view') }}</span>
            </a>
            <figcaption><span>{{ __('community_page.gallery_number_2') }}</span>{{ __('community_intro.channels_label') }}</figcaption>
          </figure>
          <figure class="community-shot community-shot-roles">
            <a href="{{ asset_ver('assets/images/community/community-roles.webp') }}" data-community-image data-caption="{{ __('community_intro.roles_caption') }}" aria-label="{{ __('community_intro.roles_zoom') }}">
              <img src="{{ asset_ver('assets/images/community/community-roles.webp') }}" width="1363" height="936" loading="lazy" decoding="async" alt="{{ __('community_intro.roles_alt') }}">
              <span class="community-shot-expand" aria-hidden="true"><svg class="icon"><use href="#i-eye"/></svg>{{ __('community_intro.view') }}</span>
            </a>
            <figcaption><span>{{ __('community_page.gallery_number_3') }}</span>{{ __('community_intro.roles_label') }}</figcaption>
          </figure>
        </div>
        <p class="community-preview-note">{{ __('community_page.preview_note') }}</p>
      </div>
    </div>
  </section>

  <section class="community-section community-downloads-section" id="community-downloads" aria-labelledby="community-downloads-title">
    <div class="container">
      <div class="community-section-heading">
        <span class="community-eyebrow">{{ __('community_download.eyebrow') }}</span>
        <h2 id="community-downloads-title">{{ __('community_download.title') }}</h2>
        <p>{{ __('community_download.intro') }}</p>
      </div>
      <div class="community-download-grid">
        <article class="community-download-card">
          <span class="community-download-icon" aria-hidden="true">▣</span>
          <div><h3>{{ __('community_download.windows_title') }}</h3><p>{{ __('community_download.windows_desc') }}</p></div>
          <div class="community-download-actions">
            <a class="btn btn-primary" href="https://api.fluxer.app/dl/desktop/stable/win32/x64/latest/setup" rel="noopener">{{ __('community_download.windows_x64') }}</a>
            <a class="community-download-secondary" href="https://api.fluxer.app/dl/desktop/stable/win32/arm64/latest/setup" rel="noopener">{{ __('community_download.windows_arm64') }}</a>
          </div>
        </article>
        <article class="community-download-card">
          <span class="community-download-icon" aria-hidden="true">▯</span>
          <div><h3>{{ __('community_download.android_title') }}</h3><p>{{ __('community_download.android_desc') }}</p></div>
          <div class="community-download-actions">
            <a class="btn btn-primary" href="https://play.google.com/store/apps/details?id=com.fluxer" target="_blank" rel="noopener noreferrer">{{ __('community_download.google_play') }}</a>
            <a class="community-download-secondary" href="https://github.com/fluxerapp/flutter_client/releases" target="_blank" rel="noopener noreferrer">{{ __('community_download.apk_official') }}</a>
          </div>
        </article>
        <article class="community-download-card community-download-web">
          <span class="community-download-icon" aria-hidden="true">↗</span>
          <div><h3>{{ __('community_download.web_title') }}</h3><p>{{ __('community_download.web_desc') }}</p></div>
          <div class="community-download-actions">
            <a class="btn btn-glass" href="https://web.fluxer.app/" target="_blank" rel="noopener noreferrer">{{ __('community_download.web_open') }}</a>
            <a class="community-download-secondary" href="https://fluxer.com/download" target="_blank" rel="noopener noreferrer">{{ __('community_download.download_guide') }}</a>
          </div>
        </article>
      </div>
      <nav class="community-download-note" aria-label="{{ __('community_download.other_aria') }}" style="display:flex;flex-wrap:wrap;justify-content:center;gap:12px 24px">
        <a class="community-download-secondary" href="https://pkgs.fluxer.com/desktop/stable/win32/x64/latest/portable" target="_blank" rel="noopener noreferrer">{{ __('community_download.portable_x64') }}</a>
        <a class="community-download-secondary" href="https://pkgs.fluxer.com/desktop/stable/win32/arm64/latest/portable" target="_blank" rel="noopener noreferrer">{{ __('community_download.portable_arm64') }}</a>
        <a class="community-download-secondary" href="https://fluxer.com/download/android" target="_blank" rel="noopener noreferrer">{{ __('community_download.apk_choose') }}</a>
        <a class="community-download-secondary" href="https://apps.apple.com/app/id6761338365" target="_blank" rel="noopener noreferrer">{{ __('community_download.ios') }}</a>
        <a class="community-download-secondary" href="https://pkgs.fluxer.com/desktop/stable/darwin/arm64/latest/dmg" target="_blank" rel="noopener noreferrer">{{ __('community_download.mac_silicon') }}</a>
        <a class="community-download-secondary" href="https://flathub.org/apps/app.fluxer.Fluxer" target="_blank" rel="noopener noreferrer">{{ __('community_download.linux_flatpak') }}</a>
      </nav>
      <p class="community-download-note">{{ __('community_download.join_note') }}</p>
    </div>
  </section>

  <section class="community-section community-plans-section" id="community-plans" aria-labelledby="community-plans-title">
    <div class="container">
      <div class="community-section-heading">
        <span class="community-eyebrow">{{ __('community_page.plans_eyebrow') }}</span>
        <h2 id="community-plans-title">{{ __('community_page.plans_title') }}</h2>
        <p>{{ __('community_page.plans_intro') }}</p>
      </div>
      @if(count($plans))
        <div class="community-plan-grid">
          @foreach($plans as $plan)
            @php
              $ramGb = (int) $plan['ram'];
              $tierTitle = $ramGb >= 8 ? __('community_page.tier_forum') : ($ramGb >= 4 ? __('community_page.tier_group') : __('community_page.tier_start'));
              $tierDescription = $ramGb >= 8 ? __('community_page.tier_forum_desc') : ($ramGb >= 4 ? __('community_page.tier_group_desc') : __('community_page.tier_start_desc'));
              $planHref = console_lroute('account.community.store', isset($plan['slug']) ? ['plan' => $plan['slug']] : []);
            @endphp
            <article class="community-plan{{ $ramGb === 4 ? ' community-plan-balanced' : '' }}{{ count($plans) === 1 ? ' community-plan-banner' : '' }}" aria-labelledby="community-plan-title-{{ $loop->index }}">
@if(count($plans) === 1)
              <div class="community-plan-banner-art" aria-hidden="true">
                <img class="community-plan-art-main" src="{{ asset_ver('assets/images/community/community-chat.webp') }}" alt="" loading="lazy" decoding="async">
                <img class="community-plan-art-channels" src="{{ asset_ver('assets/images/community/community-channels.webp') }}" alt="" loading="lazy" decoding="async">
                <img class="community-plan-art-roles" src="{{ asset_ver('assets/images/community/community-roles.webp') }}" alt="" loading="lazy" decoding="async">
                <span>{{ __('community_page.banner_label') }}</span>
              </div>
            @endif
            <div class="community-plan-content">              <div class="community-plan-top"><span class="community-plan-location"><span aria-hidden="true"></span>{{ __('community_page.location_iran') }}</span>@if($ramGb === 4)<span class="community-plan-tag">{{ __('community_page.balanced') }}</span>@endif</div>
              <h3 id="community-plan-title-{{ $loop->index }}">{{ $tierTitle }}</h3>
              <p class="community-plan-description">{{ $tierDescription }}</p>
              <p class="community-plan-code"><bdi>{{ $plan['name'] }}</bdi></p>
              <dl class="community-plan-specs">
                <div><dt>{{ __('community_page.ram_label') }}</dt><dd><bdi>{{ $plan['ram'] }}</bdi></dd></div>
                <div><dt>{{ __('community_page.cpu_label') }}</dt><dd>{{ __('community_page.cpu_value', ['count' => fa_num($plan['cpu'])]) }}</dd></div>
                <div><dt>{{ __('community_page.storage_label') }}</dt><dd><bdi>{{ $plan['disk'] }}</bdi></dd></div>
              </dl>
              <div class="community-plan-price">@if($plan['monthly'] > 0)<strong>{{ cloud_price($plan['monthly']) }}</strong> <span>{{ __('community_page.per_month') }}</span>@else<strong>{{ __('community_page.not_monthly') }}</strong>@endif</div>
              <p class="community-plan-term">{{ __('community_page.term') }}</p>
              <a class="btn {{ $ramGb === 4 ? 'btn-primary' : 'btn-glass' }}" href="{{ $planHref }}">{{ __('community_page.choose_plan', ['title' => $tierTitle]) }}<svg class="icon" aria-hidden="true"><use href="#i-arrow"/></svg></a>
              <p class="community-plan-included"><svg class="icon" aria-hidden="true"><use href="#i-check"/></svg>{{ __('community_page.included') }}</p>
            
            </div>
          </article>
          @endforeach
        </div>
        <p class="community-price-note">{{ __('community_page.price_note') }}</p>
      @else
        <div class="community-empty" role="status"><h3>{{ __('community_page.empty_title') }}</h3><p>{{ __('community_page.empty_body') }}</p><a class="btn btn-glass" href="{{ lroute('contact') }}">{{ __('community_page.empty_contact') }}</a></div>
      @endif
    </div>
  </section>

  <section class="community-section" id="community-delivery" aria-labelledby="community-delivery-title">
    <div class="container">
      <div class="community-section-heading"><span class="community-eyebrow">{{ __('community_page.delivery_eyebrow') }}</span><h2 id="community-delivery-title">{{ __('community_page.delivery_title') }}</h2><p>{{ __('community_page.delivery_intro') }}</p></div>
      <div class="community-feature-grid">
        <article class="community-feature"><span class="community-feature-icon" aria-hidden="true"><svg class="icon"><use href="#i-link"/></svg></span><h3>{{ __('community_page.address_title') }}</h3><p>{{ __('community_page.address_body') }}</p></article>
        <article class="community-feature"><span class="community-feature-icon" aria-hidden="true"><svg class="icon"><use href="#i-users"/></svg></span><h3>{{ __('community_page.admin_title') }}</h3><p>{{ __('community_page.admin_body') }}</p></article>
        <article class="community-feature"><span class="community-feature-icon" aria-hidden="true"><svg class="icon"><use href="#i-mic"/></svg></span><h3>{{ __('community_page.voice_title') }}</h3><p>{{ __('community_page.voice_body') }}</p></article>
      </div>
      <ol class="community-steps" aria-label="{{ __('community_page.steps_aria') }}">
        <li><span>{{ __('community_page.step_1_number') }}</span><div><h3>{{ __('community_page.step_1_title') }}</h3><p>{{ __('community_page.step_1_body') }}</p></div></li>
        <li><span>{{ __('community_page.step_2_number') }}</span><div><h3>{{ __('community_page.step_2_title') }}</h3><p>{{ __('community_page.step_2_body') }}</p></div></li>
        <li><span>{{ __('community_page.step_3_number') }}</span><div><h3>{{ __('community_page.step_3_title') }}</h3><p>{{ __('community_page.step_3_body') }}</p></div></li>
      </ol>
    </div>
  </section>

  <section class="community-section community-guide-section" id="community-seo-guide" aria-labelledby="community-seo-guide-title">
    <div class="container community-guide">
      <div><span class="community-eyebrow">{{ __('community_page.guide_eyebrow') }}</span><h2 id="community-seo-guide-title">{{ __('community_page.guide_title') }}</h2><p>{{ __('community_page.guide_body_1') }}</p><p>{{ __('community_page.guide_body_2') }}</p></div>
      <aside class="community-guide-card" aria-labelledby="community-existing-title"><svg class="icon" aria-hidden="true"><use href="#i-users"/></svg><h3 id="community-existing-title">{{ __('community_page.bot_title') }}</h3><p>{{ __('community_page.bot_before') }} <a href="{{ lroute('catalog', ['category' => 'vps', 'slug' => 'discord']) }}">{{ __('community_page.bot_link') }}</a> {{ __('community_page.bot_after') }}</p><h3>{{ __('community_page.existing_title') }}</h3><p>{{ __('community_page.existing_body') }}</p><a href="{{ lroute('blog', ['slug' => 'iranian-discord-servers']) }}">{{ __('community_page.existing_link') }}<svg class="icon" aria-hidden="true"><use href="#i-arrow"/></svg></a></aside>
    </div>
  </section>

  <section class="community-section" aria-labelledby="community-faq">
    <div class="container">
      <div class="community-section-heading"><span class="community-eyebrow">{{ __('community_page.faq_eyebrow') }}</span><h2 id="community-faq">{{ __('community_page.faq_title') }}</h2><p>{{ __('community_page.faq_intro') }}</p></div>
      <div class="community-faq-grid">
        <details class="community-faq-item"><summary>{{ __('community_page.faq_1_q') }}<span aria-hidden="true">+</span></summary><p>{{ __('community_page.faq_1_a') }}</p></details>
        <details class="community-faq-item"><summary>{{ __('community_page.faq_2_q') }}<span aria-hidden="true">+</span></summary><p>{{ __('community_page.faq_2_a') }}</p></details>
        <details class="community-faq-item"><summary>{{ __('community_page.faq_3_q') }}<span aria-hidden="true">+</span></summary><p>{{ __('community_page.faq_3_a') }}</p></details>
        <details class="community-faq-item"><summary>{{ __('community_page.faq_4_q') }}<span aria-hidden="true">+</span></summary><p>{{ __('community_page.faq_4_a') }}</p></details>
        <details class="community-faq-item"><summary>{{ __('community_page.faq_5_q') }}<span aria-hidden="true">+</span></summary><p>{{ __('community_page.faq_5_a') }}</p></details>
        <details class="community-faq-item"><summary>{{ __('community_page.faq_6_q') }}<span aria-hidden="true">+</span></summary><p>{{ __('community_page.faq_6_a') }}</p></details>
      </div>
      <div class="community-closing"><div><h2>{{ __('community_page.closing_title') }}</h2><p>{{ __('community_page.closing_body') }}</p></div><a class="btn btn-primary" href="#community-plans">{{ __('community_page.closing_cta') }}<svg class="icon" aria-hidden="true"><use href="#i-arrow"/></svg></a></div>
    </div>
  </section>

  <dialog class="community-lightbox" data-community-lightbox aria-labelledby="community-lightbox-caption">
    <div class="community-lightbox-bar"><p id="community-lightbox-caption"></p><button type="button" class="community-lightbox-close" data-community-close aria-label="{{ __('community_intro.close_image') }}">{{ __('community_intro.close') }}<span aria-hidden="true">×</span></button></div>
    <img data-community-full-image alt="" width="1363" height="936">
    <div class="community-lightbox-controls"><button type="button" data-community-previous aria-label="{{ __('community_intro.previous_image') }}">{{ locale_direction() === 'rtl' ? '→' : '←' }} <span>{{ __('community_intro.previous') }}</span></button><span data-community-position aria-live="polite"></span><button type="button" data-community-next aria-label="{{ __('community_intro.next_image') }}"><span>{{ __('community_intro.next') }}</span> {{ locale_direction() === 'rtl' ? '←' : '→' }}</button></div>
  </dialog>
</div>
@include('partials.growth-cta')
@endsection
