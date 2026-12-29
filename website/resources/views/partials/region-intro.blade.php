@php
  $rg = __('region');
  $alt = $iso === 'DE' ? 'FI' : 'DE';
  $prefix = $catalogLocale === 'fa' ? '' : '/'.$catalogLocale;
  $switchCountry = $prefix.'/vps/'.($alt === 'DE' ? 'germany' : 'finland');
  $other = \App\Models\CloudLocation::COUNTRIES[$alt][$catalogLocale] ?? \App\Models\CloudLocation::COUNTRIES[$alt]['en'];
  $direction = in_array($catalogLocale, ['fa','ar'], true) ? '←' : '→';
  $regionRows = collect($vpsRows)->filter(fn($r) => ($r['monthly'] ?? 0) > 0 && !empty($r['monthly_url']) && !empty($r['monthly_label']))->sortBy('monthly')->values();
  $cities = $regionRows->unique('location')->sortBy('city');
  $entry = $regionRows->first();
  $metalEntry = $regionMetal['offers']['entry'] ?? null;
  $options = $regionRows->map(fn($r) => [
    $r['cpu'], $r['ram_mb'], $r['location'], $r['name'], $r['city'],
    $r['cpu'].' vCPU · '.$r['ram'].' RAM · '.$r['disk'], $r['monthly_label'], $r['monthly_url'],
    $r['setup_label'] ?? '', $r['hourly_label'] ?? '', $r['hourly_url'] ?? ''
  ])->all();
@endphp
@include('partials.region-style')
<section data-region-hero class="rg-front" aria-labelledby="rg-title">
  <div class="container">
    <nav class="rg-nav" aria-label="{{ __('vps-guide.jump') }}">
      <a href="{{ lroute('home') }}">{{ __('ui.brand') }}</a><span>/</span><a href="{{ lroute('cloud.index') }}">{{ __('vps-catalog.catalog') }}</a><span>/</span><strong>{{ $country }}</strong>
    </nav>
    <div class="rg-hero">
      <div class="rg-heading">
        <div class="rg-locations">
          @include('partials.flag', ['flagSrc'=>$flag_svg,'flagEmoji'=>$flag,'flagSize'=>24,'flagEager'=>true])
          <bdi>{{ $country }}</bdi>
          @foreach($cities as $loc)<span>{{ $loc['city'] }}</span>@endforeach
        </div>
        <h1 id="rg-title">{{ $seo['h1'] }}</h1>
        <p>{{ $seo['intro'] }}</p>
        <div class="rg-actions">
          <a href="#pricing" class="rg-primary">{{ $rg['plans'] }} <bdi aria-hidden="true">↓</bdi></a>
          <a href="#dedicated">{{ $rg['physical'] }} <bdi aria-hidden="true">{{ $direction }}</bdi></a>
        </div>
        <a class="rg-switch" href="{{ $switchCountry }}">{{ str_replace(':other', $other, $rg['other']) }} <bdi aria-hidden="true">{{ $direction }}</bdi></a>
      </div>
      <div class="rg-art" aria-hidden="true">@include('partials.region-rack')</div>
      <div class="rg-metrics" data-plan-summary>
        <a href="#region-selector"><span>VPS · {{ $rg['from'] }}</span><strong><bdi>{{ $entry['monthly_label'] ?? '—' }}</bdi></strong>
          @if($entry)<small><bdi dir="ltr">{{ $entry['cpu'] }} vCPU · {{ $entry['ram'] }} RAM · {{ $entry['disk'] }}</bdi></small>@endif
        </a>
        <a href="#dedicated"><span>{{ $rg['physical'] }} · {{ $rg['from'] }}</span>
          <strong><bdi>{{ $metalEntry ? cloud_price($metalEntry['monthly']) : '—' }}</bdi></strong>
          @if($metalEntry)<small>{{ $rg['setup'] }} · <bdi>{{ $metalEntry['setup'] ? cloud_price($metalEntry['setup']) : $regionMetal['labels']['free'] }}</bdi></small>@endif
        </a>
        <a class="rg-auction" href="{{ $regionMetal['auction'] }}"><span>{{ $rg['auction_title'] }} <bdi aria-hidden="true">↗</bdi></span>
          <small>{{ $rg['auction_tip'] }}</small><strong>{{ $rg['go'] }} <bdi aria-hidden="true">{{ $direction }}</bdi></strong>
        </a>
      </div>
    </div>
    <nav class="rg-jump" aria-label="{{ __('vps-guide.jump') }}">
      @if($entry)<a href="#region-selector">{{ $rg['pick'] }}</a>@endif
      <a href="#pricing">{{ __('vps-guide.plans') }} <bdi>{{ fa_num(count($regionRows)) }}</bdi></a>
      <a href="#dedicated">{{ $rg['physical'] }}</a>
      @if($budgetOptions)<a href="#vps-budget">{{ $rg['billing'] }}</a>@endif
      <a href="#country-selection">{{ __('vps-guide.selection') }}</a>
      <a href="#vps-country-faq">{{ __('vps-guide.faq') }}</a>
      @if($budgetOptions && ($identityGuide = \App\Http\Controllers\VpsIdentityGuideController::link()))
        <a data-id-guide-link href="{{ $identityGuide }}">{{ __('vps-identity.link') }}</a>
      @endif
    </nav>
  </div>
</section>
@if($entry)
<section class="container rg-choose" id="region-selector" aria-labelledby="rg-selector-title" hidden>
  <div>
    <h2 id="rg-selector-title">{{ $rg['finder'] }}</h2>
    <p>{{ $rg['instruction'] }}</p>
    <div class="rg-controls">
      <label>{{ __('vps-catalog.city') }}
        <select data-native-select data-rg-city>
          @if(count($cities)>1)<option value="">{{ $rg['cities'] }}</option>@endif
          @foreach($cities as $loc)<option value="{{ $loc['location'] }}">{{ $loc['city'] }}</option>@endforeach
        </select>
      </label>
      <label>{{ $rg['cpu'] }}
        <select data-native-select data-rg-cpu dir="ltr">
          @foreach($regionRows->pluck('cpu')->unique()->sort() as $cores)<option value="{{ $cores }}">{{ $cores }} vCPU</option>@endforeach
        </select>
      </label>
      <label>{{ $rg['ram'] }}
        <select data-native-select data-rg-ram dir="ltr">
          @foreach($regionRows->unique('ram_mb')->sortBy('ram_mb') as $memory)<option value="{{ $memory['ram_mb'] }}">{{ $memory['ram'] }}</option>@endforeach
        </select>
      </label>
    </div>
  </div>
  <div class="rg-match" aria-live="polite" aria-atomic="true">
    <p data-rg-empty hidden>{{ $rg['empty'] }}</p>
    <div data-rg-quote>
      <div class="rg-quote-top"><bdi data-rg-model></bdi><bdi data-rg-place></bdi></div>
      <bdi dir="ltr" data-rg-spec></bdi>
      <p data-rg-fee>{{ $rg['setup'] }} · <bdi></bdi></p>
      <div class="rg-buys">
        <a data-rg-month rel="nofollow"><span>{{ __('vps-catalog.order_monthly') }}</span><bdi></bdi></a>
        <a data-rg-hour rel="nofollow"><span>{{ __('vps-catalog.order_hourly') }}</span><bdi></bdi></a>
      </div>
    </div>
  </div>
</section>
<script>
(()=>{
  const root=document.getElementById('region-selector');
  if(!root) return;
  const plans=@json($options);
  const find=key=>root.querySelector('[data-rg-'+key+']');
  const render=()=>{
    const city=find('city').value;
    const cpu=Number(find('cpu').value),ram=Number(find('ram').value);
    const row=plans.find(p=>p[0]>=cpu && p[1]>=ram && (!city||city===p[2]));
    find('quote').hidden=!row;
    find('empty').hidden=!!row;
    if(!row){find('month').removeAttribute('href');find('hour').removeAttribute('href');return}
    find('model').textContent=row[3];find('place').textContent=row[4];find('spec').textContent=row[5];
    const fee=find('fee');fee.hidden=!row[8];fee.querySelector('bdi').textContent=row[8];
    for (const [el,price,url] of [[find('month'),row[6],row[7]],[find('hour'),row[9],row[10]]]) {
      el.hidden=!(price&&url);
      if(!el.hidden) {el.setAttribute('href',url);el.querySelector('bdi').textContent=price}
      else el.removeAttribute('href');
    }
  };
  root.addEventListener('change',render);
  render();root.hidden=false;
})();
</script>
@endif
