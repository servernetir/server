@php
  $sample = $budgetOptions[0];
  $example = $sample['row'];
  $hour = $sample['rates']['hourly'];
  $month = $sample['rates']['monthly'];
  $euro = static fn (int $cents) => '€'.\App\Support\ComputeGuide::decimal($cents);
@endphp
<section id="vps-budget" class="cg-budget" aria-labelledby="cg-heading">
  <div class="cg-inputs">
    <h2 id="cg-heading">{{ __('compute-guide.compare') }} · {{ $country }}</h2>
    <p>{{ __('compute-guide.tip_'.$iso) }}</p>
    <p data-static><bdi>{{ $example['city'] }} · {{ $example['name'] }} · {{ $example['ram'] }} RAM</bdi></p>
    <div data-controls hidden>
      <label for="cg-plan">{{ __('vps-catalog.plan') }}</label>
      <select id="cg-plan" data-native-select>
        @foreach($budgetOptions as $choice)
          @php $item = $choice['row']; @endphp
          <option value="{{ $loop->index }}" data-hour="{{ $choice['rates']['hourly'] }}" data-month="{{ $choice['rates']['monthly'] }}"
              data-hour-link="{{ $choice['orders']['hourly'] }}" data-month-link="{{ $choice['orders']['monthly'] }}">{{ $item['city'] }} · {{ $item['name'] }} · {{ $item['cpu'] }} vCPU · {{ $item['ram'] }} RAM · {{ $item['disk'] }}</option>
        @endforeach
      </select>
      <div class="cg-line"><label for="cg-range">{{ __('compute-guide.duration') }}</label><b id="cg-count" dir="ltr">24</b></div>
      <input type="range" id="cg-range" min="1" max="720" step="1" value="24">
      <div class="cg-presets">
        @foreach([1, 6, 24, 168, 720] as $duration)
          <button type="button" data-hours="{{ $duration }}" aria-pressed="{{ $duration === 24 ? 'true' : 'false' }}">{{ $duration }}</button>
        @endforeach
      </div>
    </div>
  </div>
  <div class="cg-receipt">
    <div class="cg-line"><span>{{ __('compute-guide.estimate') }}</span><bdi dir="ltr" data-equation>{{ $euro($hour) }} × 24</bdi></div>
    <output for="cg-plan cg-range" dir="ltr" aria-live="polite">{{ $euro(24 * $hour) }}</output>
    <dl>
      <div><dt>{{ __('compute-guide.day') }}</dt><dd dir="ltr" data-day>{{ $euro(24 * $hour) }}</dd></div>
      <div><dt>{{ __('compute-guide.week') }}</dt><dd dir="ltr" data-week>{{ $euro(168 * $hour) }}</dd></div>
      <div><dt>{{ __('vps-catalog.monthly_price') }}</dt><dd dir="ltr" data-monthly>{{ $euro($month) }}</dd></div>
    </dl>
    <p>{{ __('compute-guide.threshold') }} <bdi dir="ltr" data-threshold>{{ (int) ceil($month / $hour) }}</bdi></p>
    <div class="cg-actions">
      @foreach($sample['orders'] as $mode => $destination)
        <a rel="nofollow" href="{{ $destination }}" data-growth-cta="cloud-store" data-growth-placement="budget-{{ $mode }}" data-buy="{{ $mode }}">{{ __('vps-catalog.order_'.$mode) }} ↗</a>
      @endforeach
    </div>
  </div>
  <div class="cg-notes">
    <p>{{ __('compute-guide.caveat') }}</p>
    @if($cryptoLink = \App\Support\ComputeGuide::cryptoUrl())
      <p>{{ __('compute-guide.card') }} <a href="{{ $cryptoLink }}">{{ __('crypto-vps.buy') }} ↗</a></p>
    @endif
  </div>
</section>
<style>
.cg-budget{scroll-margin-block-start:100px;display:grid;grid-template-columns:minmax(0,1.15fr) minmax(0,1fr);gap:clamp(18px,3vw,32px);border:1px solid #599aff4d;background:linear-gradient(125deg,#4a8afa0d,#24c7ae09);padding:clamp(16px,3vw,30px);border-radius:24px;margin-block:0 24px;overflow-wrap:anywhere;line-height:1.55}
.cg-budget h2{margin:0;font-size:clamp(1.25rem,2.1vw,1.75rem);line-height:1.35}.cg-budget p{margin:9px 0;line-height:1.7}.cg-budget [hidden]{display:none!important}.cg-budget select{display:block;width:100%;min-width:0;max-width:100%;background:#fff;color:#12294a;border:1px solid #8eabc9;border-radius:12px;font:inherit;padding:10px;margin:6px 0 16px;text-overflow:ellipsis}
.cg-budget input{display:block;width:100%;margin:0;min-height:40px;accent-color:#2872e4;cursor:pointer}.cg-line,.cg-actions,.cg-presets{display:flex;align-items:center;justify-content:space-between;gap:8px;flex-wrap:wrap}
.cg-presets button,.cg-actions a{font:inherit;font-weight:650;flex:1 1 auto;padding:9px 6px;min-height:44px;border-radius:12px;cursor:pointer;background:transparent;color:inherit;border:1px solid #7096c588;text-align:center}.cg-presets button[aria-pressed=true]{background:#205bc5;color:white}
.cg-receipt{padding:clamp(16px,2.5vw,26px);border-radius:18px;background:radial-gradient(ellipse at 98% 0%,#1c4963,transparent 70%),#10203e;color:#f4f8ff;font-variant-numeric:tabular-nums}.cg-receipt output{display:block;font-size:clamp(2rem,4vw,3rem);letter-spacing:-.03em;color:#71f1dc;font-weight:750;text-align:start;line-height:1.4}.cg-receipt dl{margin:10px 0}.cg-receipt dl>div{display:flex;align-items:baseline;gap:10px;justify-content:space-between;border-top:1px solid #fff2;padding:6px 0}.cg-receipt dd{margin:0;font-weight:700}
.cg-receipt p{font-size:.91rem;color:#c5dbf5}.cg-actions a{color:white;white-space:normal}.cg-actions a:first-child{background:#83f0d7;color:#09273d}.cg-actions a:hover,.cg-budget .cg-notes a{text-decoration:underline;text-underline-offset:.2em}.cg-budget :focus-visible{outline:3px solid #eba52a;outline-offset:3px}
.cg-budget .cg-notes{grid-column:1/-1;background:none;color:inherit;padding:0;margin:0;font-size:.94rem}.cg-budget .cg-notes p{margin:2px 0}
@media(max-width:800px){.cg-budget{grid-template-columns:minmax(0,1fr)}.cg-presets{gap:4px}.cg-actions a{flex-basis:100%}}
</style>
<script>
(() => {
  const box = document.getElementById('vps-budget');
  const get = selector => box.querySelector(selector);
  const plan = get('#cg-plan'), range = get('#cg-range');
  const buttons = box.querySelectorAll('button[data-hours]');
  const money = n => '€' + (n / 100).toFixed(2);
  function refresh() {
    const current = plan.options[plan.selectedIndex].dataset;
    const h = Number(current.hour), m = Number(current.month), count = Number(range.value);
    get('#cg-count').textContent = count;
    get('[data-equation]').textContent = money(h) + ' × ' + count;
    get('output').textContent = money(h * count);
    get('[data-day]').textContent = money(h * 24);
    get('[data-week]').textContent = money(h * 168);
    get('[data-monthly]').textContent = money(m);
    get('[data-threshold]').textContent = Math.ceil(m / h);
    get('[data-buy="hourly"]').href = current.hourLink;
    get('[data-buy="monthly"]').href = current.monthLink;
    buttons.forEach(b => b.setAttribute('aria-pressed', String(b.dataset.hours === range.value)));
  }
  buttons.forEach(b => b.addEventListener('click', () => { range.value = b.dataset.hours; refresh(); }));
  range.addEventListener('input', refresh);
  plan.addEventListener('change', refresh);
  window.addEventListener('pageshow', refresh);
  refresh();
  get('[data-controls]').hidden = false;
  get('[data-static]').hidden = true;
})();
</script>
