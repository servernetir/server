@php
  // پلن‌های ماشین‌حساب: کارت‌های «ارزان‌ترینِ هر کشور» با همان شناسه (برای مقایسه و
  // فیلترِ کارت‌ها)، و پشتِ هرکدام اندازه‌های دیگرِ همان کشور — همهٔ کشورها در یک
  // لیستِ قابل‌جست‌وجو، گروه‌بندی‌شده به ترتیبِ کارت‌ها (ایران اول).
  $hvCalcPlans = [];
  $hvCalcRow = function (array $plan, int $id) {
      return ['id' => $id, 'name' => $plan['name'], 'city' => $plan['city'], 'country' => $plan['iso'], 'countryLabel' => $plan['country'], 'flag' => img_url($plan['flag_svg'] ?? null), 'ram' => $plan['ram_mb'], 'cpu' => $plan['vcpu'], 'disk' => $plan['disk'], 'diskType' => $plan['disk_type'], 'hourly' => $plan['hourly_minor'], 'monthly' => $plan['monthly_minor'], 'url' => $plan['buy_url']];
  };
  $hvExtraByIso = [];
  $hvFeaturedKeys = array_flip(array_column($featured, 'key'));
  foreach ($calcSamples ?? [] as $sample) {
      if (! isset($hvFeaturedKeys[$sample['key'] ?? ''])) $hvExtraByIso[$sample['iso']][] = $sample;
  }
  $hvNextId = count($featured);
  foreach ($featured as $key => $plan) {
      if (($plan['hourly_minor'] ?? 0) <= 0) continue;
      $hvCalcPlans[] = $hvCalcRow($plan, $key);
      foreach ($hvExtraByIso[$plan['iso']] ?? [] as $extra) {
          if (($extra['hourly_minor'] ?? 0) > 0) $hvCalcPlans[] = $hvCalcRow($extra, $hvNextId++);
      }
      unset($hvExtraByIso[$plan['iso']]);
  }
  // The store deduplicates sizes per city. The sample list groups by country.
  // Join only identical public checkout URLs to keep location, SKU and billing mode intact.
  $hvByOrder = array_flip(array_column($hvCalcPlans, 'url'));
  $hvRamByOrder = array_column($vpsRows ?? [], 'ram_mb', 'hourly_url');
  foreach ($store ?? [] as $nation) {
      foreach ($nation['cities'] as $city) {
          foreach ($city['plans'] as $offer) {
              $buy = $offer['buy'] ?? '';
              if ($buy === '' || ($offer['hourly'] ?? 0) <= 0) continue;
              if (!isset($hvByOrder[$buy])) {
                  $hvByOrder[$buy] = count($hvCalcPlans);
                  // Unknown RAM still has its original display label but is never recommended by size.
                  $hvCalcPlans[] = [
                      'id' => $hvNextId++, 'name' => $offer['name'], 'city' => $city['label'],
                      'country' => $nation['iso'], 'countryLabel' => $nation['label'], 'flag' => $nation['flag'],
                      'ram' => (int) ($hvRamByOrder[$buy] ?? 0), 'memory' => $offer['ram'],
                      'cpu' => $offer['cpu'], 'disk' => $offer['disk'], 'diskType' => '',
                      'hourly' => $offer['hourly'], 'monthly' => $offer['monthly'], 'url' => $buy,
                  ];
              }
              $at = $hvByOrder[$buy];
              if (($offer['monthly'] ?? 0) > 0 && !empty($offer['buy_monthly'])
                  && $hvCalcPlans[$at]['monthly'] === $offer['monthly']) {
                  $hvCalcPlans[$at]['monthlyUrl'] = $offer['buy_monthly'];
              }
          }
      }
  }
  $hvCalcPlans = collect($hvCalcPlans)->groupBy('country')->flatten(1)->values()->all();
  $hvCalcText = array_intersect_key($hvUx, array_flip(['hours', 'results', 'no_match', 'no_country', 'suggested', 'compare_limit', 'compare_empty', 'remove', 'price', 'resources', 'estimate', 'monthly', 'valid_hours', 'choose']));
  $hvCalcText['picker'] = array_intersect_key(__('vps-picker'), array_flip(['start', 'end', 'compare', 'budget', 'hourly', 'monthly', 'same', 'price']));
  $hvCalcText['per_hour'] = __('ui.hv_per_hour');
  $hvCalcConfig = ['locale' => app()->getLocale(), 'minor' => $isFa ? 1 : 100, 'minHours' => $minHours, 'plans' => $hvCalcPlans, 'text' => $hvCalcText];
  $hvFirst = $hvCalcPlans[0] ?? null;
  $hvMoney = fn ($amount) => $isFa ? fa_num(number_format($amount)).' تومان' : '€'.number_format($amount / 100, 2, '.', '');
  $hvPlanLabel = fn ($p) => $p['city'].' · '.$p['name'].' · '.($isFa ? fa_num($p['cpu']) : $p['cpu']).' vCPU / '.($p['memory'] ?? (($isFa ? fa_num($p['ram'] / 1024) : $p['ram'] / 1024).' GB')).' RAM';
@endphp
<section class="section hv-sec hv-explorer" id="hourly-calculator" aria-labelledby="hourly-calculator-title">
  <div class="container">
    <div class="hv-sec-h"><span class="hv-eyebrow">{{ $hvUx['eyebrow'] }}</span><h2 id="hourly-calculator-title">{{ $hvUx['title'] }}</h2><p>{{ $hvUx['intro'] }}</p></div>
    @if($hvFirst)
    <div class="hv-estimator" data-hourly-enhance hidden>
      <div class="hv-estimator-controls">
        <label for="hourly-plan" id="hourly-plan-label">{{ __('vps-picker.plan') }}</label>
        {{-- انتخابگرِ بومی منبعِ مقدار است؛ کمبوباکسِ قابل‌جست‌وجو (پرچم + قیمت) فقط نمایش است --}}
        <div class="hv-combo" data-hv-combo>
          <select id="hourly-plan" data-native-select>
            @foreach(collect($hvCalcPlans)->groupBy('country') as $hvGroup)
              <optgroup label="{{ $hvGroup[0]['countryLabel'] }}">@foreach($hvGroup as $p)<option value="{{ $p['id'] }}">{{ $hvPlanLabel($p) }}</option>@endforeach</optgroup>
            @endforeach
          </select>
          <button type="button" class="hv-combo-btn" data-hv-combo-button aria-haspopup="listbox" aria-expanded="false" aria-labelledby="hourly-plan-label" hidden><img data-hv-combo-flag alt="" aria-hidden="true" width="22" height="22" hidden><span data-hv-combo-text></span><i class="hv-combo-caret" aria-hidden="true"></i></button>
          <div class="hv-combo-pop" data-hv-combo-pop hidden>
            <input type="search" autocomplete="off" placeholder="{{ $hvLive['plan_search'] }}" aria-label="{{ $hvLive['plan_search'] }}" data-hv-combo-search>
            <ul role="listbox" aria-labelledby="hourly-plan-label" data-hv-combo-list></ul>
            <p class="hv-combo-empty" data-hv-combo-empty hidden>{{ $hvUx['no_match'] }}</p>
          </div>
        </div>
        <div class="hv-hours-heading">
          <label for="hourly-hours" id="hourly-hours-label">{{ $hvUx['duration'] }}</label>
          <div><input id="hourly-hours" type="text" inputmode="numeric" autocomplete="off" value="24" aria-describedby="hourly-hours-error"><span>{{ $hvUx['hours'] }}</span></div>
        </div>
        <p class="hv-field-error" id="hourly-hours-error" role="alert" hidden>{{ __('vps-picker.range') }}</p>
        <div class="hv-range" data-hv-range style="--hv-p:{{ round((24 - 1) / 719 * 100, 3) }}%;--hv-f:{{ round((24 - 1) / 719, 5) }}">
          <output class="hv-range-bubble" id="hourly-hours-out" for="hourly-range" aria-hidden="true"><b>{{ $isFa ? fa_num(24) : 24 }}</b> {{ $hvUx['hours'] }}</output>
          <input id="hourly-range" type="range" min="1" max="720" step="1" value="24" aria-labelledby="hourly-hours-label" aria-valuetext="{{ $isFa ? fa_num(24) : 24 }} {{ $hvUx['hours'] }}">
        </div>
        <div class="hv-presets" role="group" aria-label="{{ $hvUx['presets'] }}">@foreach([1, 6, 24, 72, 168, 720] as $hours)<button type="button" data-hourly-preset="{{ $hours }}" aria-pressed="{{ $hours === 24 ? 'true' : 'false' }}">{{ $isFa ? fa_num($hours) : $hours }} {{ $hvUx['hours'] }}</button>@endforeach</div>
        <p class="hv-small">{{ __('vps-picker.note') }} <a href="{{ $storeUrl }}" rel="nofollow">{{ $hvUx['all_plans'] }}</a></p>
      </div>
      <div class="hv-estimator-result">
        <p class="hv-estimate-label" id="hv-estimate-label">{{ $hvUx['estimate'] }}</p>
        <output id="hourly-total" for="hourly-plan hourly-range" aria-live="polite">{{ $hvMoney($hvFirst['hourly'] * 24) }}</output>
        <dl class="hv-quote-details"><div><dt>{{ $hvUx['credit'] }}</dt><dd id="hourly-credit">{{ $hvMoney($hvFirst['hourly'] * $minHours) }}</dd></div><div id="hourly-monthly-row"><dt>{{ $hvUx['monthly'] }}</dt><dd id="hourly-monthly">{{ $hvMoney($hvFirst['monthly']) }}</dd></div><div id="hourly-break-row"><dt>{{ $hvUx['break_even'] }}</dt><dd id="hourly-break"></dd></div></dl>
        <div class="hv-cost-chart" data-cost-chart hidden>
          <b>{{ __('vps-picker.price') }}</b>
          <div><span>{{ __('ui.hv_per_hour') }}</span><i><i data-cost-hours></i></i></div>
          <div><span>{{ __('vps-catalog.per_month') }}</span><i><i data-cost-month></i></i></div>
          <p data-cost-delta></p>
        </div>
        <p class="hv-small" id="hourly-break-note">{{ $hvUx['break_note'] }}</p>
        <div class="hv-order-options">
          <a class="hv-buy" id="hourly-order" href="{{ $hvFirst['url'] }}" rel="nofollow">{{ __('vps-catalog.order_hourly') }}</a>
          <a class="hv-buy hv-buy-alt" id="hourly-order-monthly" rel="nofollow" hidden>{{ __('vps-catalog.order_monthly') }}</a>
        </div>
        <p class="hv-small">{{ $hvUx['cost_note'] }}</p>
      </div>
    </div>
    <noscript><p class="hv-note">{{ __('vps-picker.note') }} <a href="#plans">{{ $hvUx['jump_plans'] }}</a></p></noscript>

    @else
    <p class="hv-note">{{ $hvUx['no_match'] }} <a href="{{ $storeUrl }}" rel="nofollow">{{ $hvUx['all_plans'] }}</a></p>
    @endif
    <script type="application/json" id="hourly-explorer-config">{!! json_encode($hvCalcConfig, JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT) !!}</script>
    <div class="hv-billing-notes"><p>{{ $hvUx['credit_note'] }}</p><p>{{ $hvUx['stop_note'] }}</p></div>
    <div class="hv-scenario-wrap" data-hourly-enhance hidden>
      <h3>{{ $hvUx['usage'] }}</h3><p class="hv-small">{{ $hvUx['usage_note'] }}</p>
      <div class="hv-scenarios">@foreach($hvUx['scenarios'] as $s)<button type="button" data-hourly-scenario="{{ $s['id'] }}" data-ram="{{ $s['ram'] }}" data-cpu="{{ $s['cpu'] }}" aria-pressed="false"><strong>{{ $s['title'] }}</strong><span>{{ $s['text'] }}</span><small dir="ltr">{{ $s['cpu'] }} vCPU · {{ $s['ram'] / 1024 }} GB RAM+</small></button>@endforeach</div>
      <p id="hourly-suggestion" role="status" aria-live="polite"></p>
    </div>
  </div>
</section>
