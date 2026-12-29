@extends('layouts.site')
@php
  $t = $lcText;
  $u = trans('license-selector');
  $initial = $sku ?? 'cpanel';
  $lang = app()->getLocale();
  $prices = [];
  $orderText = trans('rc-license', [], $lang);
  $funds = \App\Services\Billing\RcCatalog::available();
  $rate = $funds !== null ? app(\App\Services\ExchangeRate::class)->toToman('USD') : null;
  if ($rate && $funds !== null) {
      foreach ($entries as $key=>$entry) {
          foreach ([1,3] as $months) {
              $retail = \App\Services\Billing\RcCatalog::retail($key, $months, $lang, $rate);
              $prices[$key][$months] = \App\Services\Billing\RcCatalog::display($retail);
          }
      }
      $t['status'] = $orderText['intro'];
      $t['title'] = $t['quote'] = $orderText['buy'];
      $t['intro'] = $orderText['intro'];
      $t['details'] = $u['guide'];
      $u['before'] = $u['test'];
      $u['invalid'] = $orderText['invalid'];
      $u['how'] = $orderText['buy'];
      $u['renew'] = $orderText['rate'].' '.$orderText['renewal'];
      $u['demo'] = $u['privacy'] = $orderText['manual'];
      $u['next'] = $orderText['next'];
      $u['addr'] = $orderText['addr'];
  }
  $main = $selected['components'][0] ?? $initial;
  $logos = array_flip(explode(' ', 'cpanel cpanel-dedicated cloudlinux litespeed whm-reseller jetbackup imunify360 plesk-linux-vps plesk-linux-dedicated directadmin directadmin-reseller whmsonic osm softaculous virtualizor whmcs sitepad cpguard litespeed-4-core litespeed-8-core litespeed-x-core wp-squared kernelcare backuply webuzo virtfusion'));
  $docs = [
      'cpanel'=>'https://docs.cpanel.net/installation-guide/install/',
      'plesk'=>'https://docs.plesk.com/en/release-notes/system-requirements/',
      'litespeed'=>'https://docs.litespeedtech.com/licenses/products/lsws/',
      'cloudlinux'=>'https://docs.cloudlinux.com/introduction/cloudlinux-os-editions/',
  ];
  $manual = $docs[explode('-', $main)[0]] ?? null;
  $imageUrl = asset('assets/img/license-shield-v2.webp');
  $heading = $selected ? $selected['label'] : $t['heading'];
  // The title promises a price only while the sales catalogue can show one.
  $titleKey = 'seo_'.($selected && $selected['components'] ? 'pack_' : '').(isset($prices[$sku ?? '']) ? 'buy' : 'quote');
  $pageTitle = $selected ? str_replace(':name', $heading, $t[$titleKey]) : ($prices ? $t['seo_hub'] : $t['title']);
  $summary = $selected ? $heading.' — '.$selected['description'] : $t['intro'];
  $trail = [[__('ui.brand'), lroute('home')], [$t['heading'], $directoryUrl]];
  if ($selected) $trail[] = [$heading, $pageUrl];
  $crumbs = [];
  foreach ($trail as $i => $step) $crumbs[] = ['@type'=>'ListItem','position'=>$i+1,'name'=>$step[0],'item'=>$step[1]];
  $info = ['@context'=>'https://schema.org','@type'=>$selected ? 'WebPage' : 'CollectionPage',
    'url'=>$pageUrl,'name'=>$pageTitle,'description'=>$summary,'inLanguage'=>app()->getLocale(),
    'breadcrumb'=>['@type'=>'BreadcrumbList','itemListElement'=>$crumbs]];
  if ($selected) {
    $info['mainEntity'] = ['@type'=>'Service','name'=>$heading,'serviceType'=>$t['single'],
      'description'=>$selected['description'],'url'=>$pageUrl,'provider'=>['@type'=>'Organization','name'=>'ServerNet']];
  } else {
    $list = [];
    foreach ($entries as $entry) $list[] = ['@type'=>'ListItem','position'=>count($list)+1,'name'=>$entry['label'],'url'=>$entry['url']];
    $info['mainEntity'] = ['@type'=>'ItemList','numberOfItems'=>count($list),'itemListElement'=>$list];
  }

  $questions = [
      $u['ask'] => $u['demo'], $t['question'] => $t['hint'], $u['cost'] => $u['renew'],
      $u['change'] => $u['move'], $t['terms'] => $t['notice'],
  ];
  if ($selected) {
      $questions = [str_replace(':name',$heading,$u['what']) => $u[$main].' '.$u['why']] + $questions;
  }
  $faq = ['@context'=>'https://schema.org','@type'=>'FAQPage','inLanguage'=>app()->getLocale(),
      'mainEntity'=>[]];
  foreach ($questions as $question => $answer) {
      $faq['mainEntity'][] = ['@type'=>'Question','name'=>$question,'acceptedAnswer'=>['@type'=>'Answer','text'=>$answer]];
  }
  $info['image'] = $imageUrl;
  $artClass = $logos[$main];
@endphp
@section('title', $pageTitle.' — ServerNet')
@section('description', $summary)
@section('canonical', $pageUrl)
@section('image', $imageUrl)
@push('head')
<link rel="stylesheet" href="{{ asset('assets/css/license-picker-v2.css') }}">
<script type="application/ld+json" data-license-schema>{!! json_encode($info, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_QUOT | JSON_HEX_APOS | JSON_THROW_ON_ERROR) !!}</script>
<script type="application/ld+json" data-license-questions>{!! json_encode($faq, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_QUOT | JSON_HEX_APOS | JSON_THROW_ON_ERROR) !!}</script>
<script src="{{ asset('assets/js/license-picker-v2.js').($prices ? '?rc=2' : '') }}" defer></script>
@endpush
@section('content')
<div class="snl" data-license-directory>
  <nav aria-label="{{ $t['heading'] }}">
    @foreach($trail as [$title,$href])
      @if($loop->last)<bdi aria-current="page">{{ $title }}</bdi>@else<a href="{{ $href }}">{{ $title }}</a><span aria-hidden="true">/</span>@endif
    @endforeach
  </nav>
  <section class="lc-cover">
    <div>
      <small><i aria-hidden="true"></i> ServerNet · {{ $selected ? $t[$selected['group']] : $t['quote'] }}</small>
      <h1>{{ $heading }}</h1>
      <p>{{ $selected['guide'] ?? $t['intro'] }}</p>
      <div class="lc-actions">
        <a href="#builder">{{ $selected ? $t['quote'] : $u['picker'] }} <span aria-hidden="true">↓</span></a>
        <a href="#guide">{{ $u['read'] }}</a>
        <a href="#faq">{{ $u['faq'] }}</a>
      </div>
    </div>
    <div class="lc-illustration">
      <img src="{{ $imageUrl }}" fetchpriority="high" width="870" height="580" alt="{{ $t['heading'] }}">
      @if($selected)<div class="lc-float" aria-hidden="true"><i class="lc-mark lm-{{ $artClass }}"></i></div>@endif
    </div>
  </section>
  <section id="builder" aria-label="{{ $u['picker'] }}">
    <form method="post" action="{{ route($prices ? 'licenses.start' : 'licenses.draft') }}" autocomplete="off"
      @if($prices) data-prices="{{ json_encode($prices) }}" data-unavailable="{{ $orderText['quote'] }}" data-next="{{ $orderText['next'] }}" data-quote="{{ route('licenses.draft') }}" @endif>
      @csrf
      <input type="hidden" name="language" value="{{ app()->getLocale() }}">
      <div class="lc-head">
        <h2>{{ $selected ? $t['quote'].' · '.$heading : $u['picker'] }}</h2>
        @unless($selected)
          <div class="lc-search" hidden>
            <input type="search" aria-label="{{ $t['search'] }}" placeholder="{{ $t['search'] }}" maxlength="100">
            <output aria-live="polite">{{ count($entries) }}</output>
          </div>
        @endunless
      </div>
      <p class="lc-info">{{ $t['status'] }}</p>
      <div id="pricing">
        @if($selected)
          <input type="hidden" name="license" value="{{ $sku }}">
        @else
          <div class="lc-tags lc-filters" hidden>
            @foreach(['all', ...\App\Support\LicenseDirectory::GROUPS] as $code)
              <button type="button" data-filter="{{ $code }}" aria-pressed="{{ $code==='all'?'true':'false' }}">{{ $t[$code] }}@if($code==='bundle') · 7 @endif</button>
            @endforeach
          </div>
          <div class="lc-empty" hidden><p>{{ $t['empty'] }}</p><button type="button">{{ $u['clear'] }}</button></div>
          @foreach(['item','bundle'] as $type)
            <section class="lc-set" @if($type==='bundle') id="bundle" @endif>
              <h3>{{ $type==='bundle' ? $t['bundle'] : $u['per'] }} <span>{{ $type==='bundle' ? 7 : 26 }}</span></h3>
              <div class="lc-grid">
                @foreach($entries as $id=>$item)
                  @continue(($item['group']==='bundle') !== ($type==='bundle'))
                  @php $mark = $logos[$item['components'][0] ?? $id]; @endphp
                  <div class="lc-tile" data-sku="{{ $id }}" data-group="{{ $item['group'] }}" data-info="{{ $item['description'] }}">
                    <label>
                      <input type="radio" name="license" value="{{ $id }}" @checked($id===$initial)>
                      <i class="lc-mark lm-{{ $mark }}" aria-hidden="true"></i>
                      <bdi>{{ $item['label'] }}</bdi>
                      @if($type==='bundle')<small>{{ $t['includes'] }} · {{ count($item['components']) }}</small>@endif
                    </label>
                    <a href="{{ $item['url'] }}" aria-label="{{ $u['guide'].' · '.$item['label'] }}">{{ $u['guide'] }} <span aria-hidden="true">↗</span></a>
                  </div>
                @endforeach
              </div>
            </section>
          @endforeach
        @endif
      </div>
      <a class="lc-jump" href="#selection" hidden><bdi></bdi> · {{ $u['next'] }} ↓</a>
      <aside class="lc-tray" id="selection">
        <div class="lc-choice" aria-live="polite">
          <div><small>{{ $u['item'] }}</small><bdi data-picked>{{ $entries[$initial]['label'] }}</bdi>
            @if($prices)<output data-total dir="auto" style="display:block;font-weight:700;font-variant-numeric:tabular-nums;overflow-wrap:anywhere">{{ $prices[$initial][1] }}</output>@endif
          </div>
          @unless($selected)<a data-guide href="{{ $entries[$initial]['url'] }}">{{ $t['details'] }}</a>@endunless
        </div>
        <label class="lc-term">{{ $u['term'] }}
          <select name="term" data-native-select>
            <option value="1">{{ $t['one'] }}</option><option value="3">{{ $t['three'] }}</option>
          </select>
        </label>
        <label class="lc-ip">{{ $u['addr'] }}
          <input dir="ltr" type="text" @required(!empty($prices)) name="server_ipv4" maxlength="15" inputmode="decimal" autocomplete="off" placeholder="IPv4" aria-describedby="lc-help" data-error="{{ $u['invalid'] }}">
        </label>
        <button type="submit"><span data-next-text>{{ $u['next'] }}</span> <span aria-hidden="true">↗</span></button>
        <small id="lc-help">{{ $u['privacy'] }}</small>
        @if(session('invalid_license_ip'))<strong role="alert">{{ $u['invalid'] }}</strong>@endif
      </aside>
      @unless($selected)<p class="lc-detail" data-summary>{{ $entries[$initial]['description'] }}</p>@endunless
    </form>
  </section>
  <article id="guide">
    <div class="lc-head">
      <h2>{{ $u['read'] }}@if($selected) · <bdi>{{ $heading }}</bdi>@endif</h2>
      @if($selected && $manual)<a href="{{ $manual }}" rel="noopener noreferrer" target="_blank">{{ $u['docs'] }} ↗</a>@endif
    </div>
    @if($selected && $selected['components'])
      <p>{{ $u['bundle'] }}</p>
      <h3>{{ $t['includes'] }} · {{ count($selected['components']) }}</h3>
      <div class="lc-chapters">
        @foreach($selected['components'] as $component)
          @if(isset($entries[$component]))
            <a href="{{ $entries[$component]['url'] }}"><bdi>{{ $entries[$component]['label'] }} ↗</bdi><p>{{ $entries[$component]['guide'] }}</p></a>
          @else
            <div><bdi>TuxCare</bdi><p>{{ $t['includes'] }} · {{ $heading }}</p></div>
          @endif
        @endforeach
      </div>
    @endif
    @if($selected)
      <div class="lc-chapters">
        <div><h3>{{ $u['use'] }}</h3><p>{{ $u[$entries[$main]['group']] }}</p></div>
        <div><h3>{{ $u['test'] }}</h3><p>{{ $u[$main] }}</p></div>
        <div><h3>{{ $u['before'] }}</h3><p>{{ $u['policy'] }}</p></div>
      </div>
      <h2>{{ $u['versus'] }}</h2>
      <div class="lc-compare">
        @foreach($entries as $id=>$item)
          @if($id!==$sku && ($item['group']===$selected['group'] || in_array($sku,$item['components'],true)))
            <a href="{{ $item['url'] }}"><bdi>{{ $item['label'] }} ↗</bdi><span>{{ $item['description'] }}</span></a>
          @endif
        @endforeach
      </div>
    @else
      <div class="lc-chapters">
        @foreach(\App\Support\LicenseDirectory::GROUPS as $code)
          <div><h3>{{ $t[$code] }}</h3><p>{{ $u[$code] }}</p>
          <div class="lc-tags">
            @foreach($entries as $id=>$item)
              @if($item['group']===$code)<a href="{{ $item['url'] }}">{{ $item['label'] }}</a>@endif
            @endforeach
          </div></div>
        @endforeach
      </div>
    @endif
    <h2>{{ $u['how'] }}</h2>
    <ol class="lc-flow">
      <li><b>{{ $u['picker'] }}</b><p>{{ $t['hint'] }}</p></li>
      <li><b>{{ $u['next'] }}</b><p>{{ $u['demo'] }}</p></li>
      <li><b>{{ $prices ? $orderText['renew'] : $t['quote'] }}</b><p>{{ $u['renew'] }}</p></li>
    </ol>
  </article>
  <section id="faq">
    <h2>{{ $u['faq'] }}</h2>
    @foreach($questions as $question=>$answer)
      <details @if($loop->first) open @endif><summary>{{ $question }}</summary><p>{{ $answer }}</p></details>
    @endforeach
  </section>
  <div class="lc-bottom">
    <strong>{{ $heading }}</strong>
    <div class="lc-actions">
      @forelse($requests as $term => $href)
        <a rel="nofollow" href="{{ $href }}">{{ $orderText['quote'] }} · {{ $t[$term] }}</a>
      @empty
        <a href="#builder">{{ $u['picker'] }} ↑</a>
      @endforelse
      @if($selected)<a href="{{ $directoryUrl }}">{{ $t['heading'] }}</a>@endif
    </div>
  </div>
</div>
@endsection
