@php
  $deck = [];
  foreach ($product['plans'] as $i => $plan) {
      $sku = $slug.'-'.($i+1);
      if (($iranPurchaseRestricted ?? false) || !isset($orderable[$sku]) || isset($restrictedProducts[$sku]) || !empty($plan['iran_restricted'])
          || !\App\Support\HostingCheckout::family($sku) || !empty($plan['contact']) || !empty($plan['quote'])
          || (site_price_toman($plan) ?? 0) <= 0 || (!$isFa && cloud_eur_rate() <= 0)) continue;
      $deck[] = [
          'name' => $plan['name'], 'price' => site_price($plan),
          'specs' => array_values(array_map(fn($line) => is_array($line) ? lc($line) : $line, array_slice($plan['specs'] ?? [], 0, 3))),
          'link' => \App\Support\HostingCheckout::summaryLink($sku),
      ];
  }
  $guideKey = in_array($slug, ['python','linux','windows','wordpress','woocommerce','backup','email'], true) ? $slug : 'reseller';
@endphp
<div class="hs-copy">
  <div class="hs-kicker"><span></span>{{ lc($product)['t'] }}</div>
  <h1>{{ lc($product)['hero_t'] }} <span class="grad">{{ lc($product)['hero_g'] }}</span></h1>
  <p class="hs-intro">{{ lc($product)['hero_d'] }}</p>
  @if($pythonMonthly)
    <strong data-monthly-base>{{ __('hosting-store.monthly', ['price' => $pythonMonthly]) }}</strong>
  @endif
  <div class="hs-actions">
    <a class="btn btn-primary" href="#pricing">{{ __('hosting-store.choose') }}<svg class="icon dir"><use href="#i-arrow"/></svg></a>
    @if($slug === 'python')
    <a class="btn btn-glass" href="#python-fit">{{ __('hosting-store.studio') }}</a>
    @endif
    @if(in_array($slug, ['python','linux','wordpress','woocommerce','backup','email','windows'],true))
    <a href="#order-requirements">{{ __('crypto-vps.checks') }}</a>
    @endif
  </div>
  <div class="chip-row">
    @foreach($product['chips'] as $chip)
      @if($slug === 'python' && $chip === 'Django / Flask / FastAPI')
        @php $chip = 'Django / Flask · WSGI'; @endphp
      @endif
      <span class="tech-chip"><svg class="icon"><use href="#i-check"/></svg>{{ $slug === 'python' && $chip === 'Git Deploy' ? __('hosting-product.git_deploy') : ($productLabels[$chip] ?? $chip) }}</span>
    @endforeach
  </div>
</div>
@if($deck)
<div class="hs-config" data-hosting-console>
  <div class="hs-config-title"><span>{{ __('hosting-store.explore') }}</span><span aria-hidden="true"><i></i><i></i><i></i></span></div>
  <div class="hs-display">
    <svg class="hs-stack" viewBox="0 0 240 220" fill="none" aria-hidden="true">
      <defs>
        <linearGradient id="hs-skin" x2="1" y2="1"><stop stop-color="#175480"/><stop offset="1" stop-color="#092138"/></linearGradient>
        <linearGradient id="hs-edge"><stop stop-color="#4b91ff"/><stop offset="1" stop-color="#39f8dd"/></linearGradient>
        <g id="hs-layer" stroke-linejoin="round">
          <path fill="#081c35" stroke="url(#hs-edge)" d="M23 60v19l97 47 97-47V60"/>
          <path fill="url(#hs-skin)" stroke="url(#hs-edge)" d="M23 60l97-46 97 46-97 46z"/>
          <path stroke="#427baa" d="M42 60l78-37 78 37-78 37z M120 106v20"/>
          <path stroke="#32fbd9" stroke-linecap="round" stroke-width="3" d="M39 77l2 1m6 3 2 1m6 3 2 1"/>
          <path stroke="#49bfff" stroke-width="2" d="M140 106l59-29"/>
        </g>
      </defs>
      <path stroke="#1c5f86" d="M0 140l120 60 120-60M0 160l120 60 120-60M120 30v164"/>
      <use href="#hs-layer" y="68"/><use href="#hs-layer" y="35"/>
      <g class="hs-float"><use href="#hs-layer"/><path stroke="#a3fff5" stroke-width="4" stroke-linecap="round" stroke-linejoin="round" d="M100 52l-17 8 17 8m40-16 17 8-17 8m-13-23-14 30"/></g>
    </svg>
    <div class="hs-output" aria-live="polite" aria-atomic="true">
      <b dir="ltr">{{ $deck[0]['name'] }}</b>
      <strong>{{ $deck[0]['price'] }} <small>{{ __('ui.mo') }}</small></strong>
      <ul>@foreach($deck[0]['specs'] as $spec)<li dir="auto">{{ $spec }}</li>@endforeach</ul>
    </div>
  </div>
  <div class="hs-selector" role="group" aria-label="{{ __('hosting-store.planhint') }}" hidden>
    @foreach($deck as $i => $entry)<button type="button" dir="auto" data-option="{{ $i }}" aria-pressed="{{ $i===0 ? 'true' : 'false' }}">{{ $entry['name'] }}</button>@endforeach
  </div>
  <a class="btn btn-primary hs-buy" href="{{ $deck[0]['link'] }}">{{ __('hosting-store.order', ['plan'=>$deck[0]['name']]) }}</a>
</div>
<script>
(() => {
  const panel = document.currentScript.previousElementSibling;
  const options = panel.querySelector('.hs-selector');
  const plans = @json($deck);
  const text = @json(__('hosting-store.order'));
  options.hidden = false;
  options.addEventListener('click', event => {
    const button = event.target.closest('button');
    if (!button) return;
    const plan = plans[Number(button.dataset.option)];
    if (!plan) return;
    for (const item of options.children) item.setAttribute('aria-pressed', String(item === button));
    panel.querySelector('.hs-output b').textContent = plan.name;
    panel.querySelector('.hs-output strong').firstChild.textContent = plan.price+' ';
    panel.querySelector('ul').replaceChildren(...plan.specs.map(spec => {
      const row = document.createElement('li'); row.dir='auto'; row.textContent=spec; return row;
    }));
    const buy = panel.querySelector('.hs-buy');
    buy.href = plan.link;
    buy.textContent = text.replace(':plan', plan.name);
  });
})();
</script>
@else
<aside class="hs-advice"><h2>{{ __('hosting-store.studio') }}</h2><p>{{ __('hosting-store.'.$guideKey) }}</p></aside>
@endif
