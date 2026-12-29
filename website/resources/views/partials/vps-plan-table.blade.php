@once
@push('head')
@php $vpsCatalogCss = app(\App\Services\PublicPageStyles::class)->auxiliary('assets/css/vps-catalog.css'); @endphp
@if($vpsCatalogCss !== null)
<style id="public-page-vps-catalog-css">{!! $vpsCatalogCss !!}</style>
@else
<link rel="stylesheet" href="{{ asset_ver('assets/css/vps-catalog.css') }}">
@endif
<script src="{{ asset_ver('assets/js/vps-catalog.js') }}" defer></script>
@endpush
@endonce
<div class="vpsc-catalog" data-vps-catalog data-vps-size="8">
  @if($catalogRestricted ?? false)
  <div class="vpsc-info" data-vps-access-notice>
    <h2>{{ __('country-seo.restricted.heading') }}</h2>
    <p>{{ __('ui.iran_gate_blocked') }}</p>
    <p>{{ __('country-seo.restricted.access_note') }}</p>
    <p><a class="btn btn-primary" href="{{ lroute('login') }}">{{ __('ui.auth_do_login') }}</a> <a class="btn btn-glass" href="{{ lroute('contact') }}">{{ __('ui.nav_contact') }}</a></p>
  </div>
  @else
  <div class="section-head"><span class="badge">{{ __('vps-catalog.live') }}</span><h2>{{ __('vps-catalog.plans') }}</h2><p>{{ __('vps-picker.tip') }}</p></div>
  @if($vpsRows)
  <div class="vpsc-modes" role="group" aria-label="{{ __('vps-catalog.billing') }}" data-vps-modes hidden>
    @foreach(['' => 'all', 'hourly' => 'hourly', 'monthly' => 'monthly_only'] as $mode => $label)
      <button type="button" data-vps-mode="{{ $mode }}" aria-pressed="{{ $mode === '' ? 'true' : 'false' }}">{{ __('vps-catalog.'.$label) }}</button>
    @endforeach
  </div>
  <form class="vpsc-filters" data-vps-filters role="search">
    <label>{{ __('vps-catalog.search') }}<input type="search" data-vps-search placeholder="{{ __('vps-catalog.search_hint') }}"></label>
    @if($hourlyPage)<label>{{ __('vps-catalog.country') }}<select data-native-select data-vps-country><option value="">{{ __('vps-catalog.all') }}</option>@foreach(collect($vpsRows)->unique('country')->sortBy('country_label') as $r)<option value="{{ $r['country'] }}">{{ $r['country_label'] }}</option>@endforeach</select></label>@endif
    <label>{{ __('vps-catalog.city') }}<select data-native-select data-vps-city><option value="">{{ __('vps-catalog.all') }}</option>@foreach(collect($vpsRows)->unique('location')->sortBy('city') as $r)<option value="{{ $r['location'] }}" data-country="{{ $r['country'] }}">{{ $r['city'] }}</option>@endforeach</select></label>
    <label>{{ __('vps-catalog.cpu') }}<select data-native-select data-vps-cpu><option value="">{{ __('vps-catalog.all') }}</option>@foreach(collect($vpsRows)->pluck('cpu')->unique()->sort() as $cpu)<option value="{{ $cpu }}">{{ fa_num($cpu) }} vCPU</option>@endforeach</select></label>
    <label>{{ __('vps-catalog.ram') }}<select data-native-select data-vps-ram><option value="">{{ __('vps-catalog.all') }}</option>@foreach(collect($vpsRows)->unique('ram_mb')->sortBy('ram_mb') as $r)<option value="{{ $r['ram_mb'] }}">{{ $r['ram'] }}</option>@endforeach</select></label>
    @if(collect($vpsRows)->contains('unmetered', true))<label>{{ __('vps-catalog.traffic_filter') }}<select data-native-select data-vps-traffic><option value="">{{ __('vps-catalog.all') }}</option><option value="unmetered">{{ __('vps-catalog.unmetered_only') }}</option></select></label>@endif
    <label>{{ __('vps-catalog.billing') }}<select data-native-select data-vps-billing><option value="">{{ __('vps-catalog.all') }}</option><option value="hourly">{{ __('vps-catalog.hourly') }}</option><option value="monthly">{{ __('vps-catalog.monthly_only') }}</option></select></label>
    <label>{{ __('vps-catalog.sort') }}<select data-native-select data-vps-sort><option value="monthly">{{ __('vps-catalog.monthly_price') }}</option><option value="hourly" @selected($hourlyPage)>{{ __('vps-catalog.hourly_price') }}</option><option value="cpu">{{ __('vps-catalog.cpu') }}</option><option value="ram">{{ __('vps-catalog.ram') }}</option></select></label>
    <button class="vpsc-reset" type="button" data-vps-reset hidden>{{ __('vps-picker.clear') }}</button>
  </form>
  <div class="vpsc-toolbar"><span data-vps-count data-vps-range="{{ __('vps-picker.count') }}" data-vps-count-template="{{ __('vps-catalog.count_filtered') }}" role="status" aria-live="polite">{{ __('vps-catalog.count', ['n' => fa_num(count($vpsRows))]) }}</span><small>{{ __('vps-catalog.scroll') }}</small></div>
  <div class="vpsc-table-wrap" role="region" tabindex="0" aria-label="{{ __('vps-catalog.plans') }}">
  <table class="vpsc-table plan-table"><thead><tr>
    <th>{{ __('vps-catalog.plan') }}</th><th>{{ __('vps-catalog.location') }}</th><th>{{ __('vps-catalog.cpu') }}</th><th>{{ __('vps-catalog.ram') }}</th><th>{{ __('vps-catalog.disk') }}</th><th>{{ __('vps-catalog.traffic') }}</th><th>{{ __('vps-catalog.monthly_price') }}</th><th>{{ __('vps-catalog.hourly_price') }}</th><th>{{ __('vps-catalog.order') }}</th>
  </tr></thead><tbody id="vpsc-results">
  @foreach($vpsRows as $r)
  @if($loop->index === 50)</tbody><template data-vps-rest>@endif
  <tr data-vps-row data-unmetered="{{ ($r['unmetered'] ?? false) ? 1 : 0 }}" data-country="{{ $r['country'] }}" data-city="{{ $r['location'] }}" data-monthly="{{ $r['monthly'] }}" data-hourly="{{ $r['hourly'] }}" data-cpu="{{ $r['cpu'] }}" data-ram="{{ $r['ram_mb'] }}">
    <th scope="row"><b dir="ltr">{{ $r['name'] }}</b><small>{{ $r['cpu_kind'] }} · <span dir="ltr">{{ $r['arch'] }}</span></small></th>
    <td><span>@include('partials.flag', ['flagSrc' => $r['flag_svg'], 'flagEmoji' => $r['flag'], 'flagSize' => 18]) {{ $r['country_label'] }}</span><small>{{ $r['city'] }}</small></td>
    <td class="vpsc-resource"><span class="vpsc-caption">{{ __('vps-catalog.cpu') }}</span><bdi>{{ fa_num($r['cpu']) }} vCPU</bdi></td>
    <td class="vpsc-resource"><span class="vpsc-caption">{{ __('vps-catalog.ram') }}</span><bdi dir="ltr">{{ $r['ram'] }}</bdi></td>
    <td class="vpsc-resource"><span class="vpsc-caption">{{ __('vps-catalog.disk') }}</span><bdi dir="ltr">{{ $r['disk'] }}</bdi></td>
    <td class="vpsc-traffic"><span class="vpsc-caption">{{ __('vps-catalog.traffic') }}</span>{{ $r['traffic'] }}</td>
    <td class="vpsc-price"><b>{{ $r['monthly_label'] }}</b><small>{{ __('vps-catalog.per_month') }}</small>@if($r['setup_label'])<small>{{ __('vps-catalog.setup', ['price' => $r['setup_label']]) }}</small>@endif</td>
    <td class="vpsc-price">@if($r['hourly'] > 0)<b>{{ $r['hourly_label'] }}</b><small>{{ __('vps-catalog.per_hour') }}</small>@else<span class="vpsc-monthly-only">{{ $r['unavailable_label'] }}</span>@endif</td>
    @php
      // Domestic pricing uses the existing local checkout pair. International
      // links continue to come from ComputeGuide with their console locale.
      $vpsHourlyTarget = $dualOrders[$loop->index]['hourly'] ?? null;
      if (!$hourlyPage && app()->getLocale() === 'fa' && ($indexable ?? false)
          && $r['country'] !== 'IR' && empty($r['verification_url'])
          && $r['hourly'] > 0 && !empty($r['monthly_url']) && !empty($r['hourly_url'])) {
          $vpsHourlyTarget = $r['hourly_url'];
      }
    @endphp
    <td>@if(!$hourlyPage && $vpsHourlyTarget && !empty($r['monthly_url']))
      <div style="display:grid;gap:6px" data-order-modes>
        @foreach(['monthly' => $r['monthly_url'], 'hourly' => $vpsHourlyTarget] as $cycle => $destination)
          <a class="btn {{ $cycle === 'monthly' ? 'btn-primary' : 'btn-glass' }}" href="{{ $destination }}" rel="nofollow" data-growth-cta="cloud-store" data-growth-placement="country-{{ $cycle }}">{{ __('vps-catalog.order_'.$cycle) }}</a>
        @endforeach
      </div>
    @elseif($hourlyPage && $r['hourly_url'])<a class="btn btn-primary" href="{{ $r['hourly_url'] }}" rel="nofollow">{{ __('vps-catalog.order_hourly') }}</a>@elseif($r['monthly_url'])<a class="btn {{ $hourlyPage ? 'btn-glass' : 'btn-primary' }}" href="{{ $r['monthly_url'] }}" rel="nofollow">{{ __('vps-catalog.order_monthly') }}</a>@elseif($r['verification_url'] ?? null)<a class="btn btn-primary" href="{{ $r['verification_url'] }}" rel="nofollow">{{ __('ui.iran_purchase_verify') }}</a>@else<small>{{ __('ui.iran_gate_blocked') }}</small>@endif</td>
  </tr>
  @endforeach
  @if(count($vpsRows) > 50)</template>@else</tbody>@endif</table></div>
  <p class="vpsc-empty" data-vps-empty hidden>{{ __('vps-catalog.no_results') }}</p>
  <div class="vpsc-pages" data-vps-pages hidden>
    <button type="button" aria-controls="vpsc-results" data-vps-prev>{{ __('vps-picker.previous') }}</button>
    <span data-vps-index dir="ltr"></span>
    <button type="button" aria-controls="vpsc-results" data-vps-more hidden>{{ __('vps-picker.next') }}</button>
  </div>
  <p class="vpsc-footnote">{{ __('vps-catalog.tax_note') }}</p>
  @else<p class="vpsc-empty">{{ __('vps-catalog.unavailable') }}</p>@endif
  @endif
</div>
