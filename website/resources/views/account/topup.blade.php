@extends('panel.layout')
@section('title', __('ui.top_page_title'))

{{--
  افزایش اعتبار — بازطراحی ۱۸ آذر ۱۴۰۵ (درخواست کارفرما).
  کاربرِ سرورِ ساعتی از فروشگاه با `return` و `need` به این‌جا می‌آید؛ مبلغِ
  کسری پیشنهاد می‌شود و پس از پرداخت، صفحهٔ نتیجه دکمهٔ «ادامهٔ سفارش» دارد.
  کمترین مبلغ (فارسی) ۲۰۰٬۰۰۰ تومان است: PaymentController::MIN_TOPUP_IRT.
--}}

@section('panel')
@php
  $euroMode = app()->getLocale() !== 'fa';
  $isFa = ! $euroMode;
  $minAmount = $euroMode ? 5 : (! empty($trafficFunding) ? 1000 : \App\Http\Controllers\Account\PaymentController::MIN_TOPUP_IRT);
  $presets = $euroMode ? [5, 10, 25, 50, 100] : [200000, 500000, 1000000, 2000000, 5000000];
  $topupReturn = $topupReturn ?? null;
  $topupNeed = (int) ($topupNeed ?? 0);
  $suggest = (int) ($topupSuggest ?? 0);
  if ($euroMode && $suggest > 0) {
      $rate = cloud_eur_rate();
      $suggest = $rate > 0 ? max(5, (int) ceil($suggest / $rate)) : 0;
  }
  $prefill = old('amount', $trafficFunding['prefill_amount'] ?? ($suggest > 0 ? $suggest : ''));
  $fmt = fn ($v) => $euroMode ? '€'.number_format($v) : fa_num(number_format($v));
@endphp

<div class="tu">

  {{-- ── سرِ صفحه: موجودی ── --}}
  <div class="tu-hero">
    <div class="tu-hero-glow" aria-hidden="true"></div>
    <div class="tu-hero-icon" aria-hidden="true"><svg class="icon"><use href="#i-coins"/></svg></div>
    <div class="tu-hero-txt">
      <h1>{{ __('ui.top_heading') }}</h1>
      <p>{{ __('topup.lead') }}</p>
    </div>
    <div class="tu-bal">
      <span>{{ __('ui.top_current_balance') }}</span>
      <b class="pnl-num" data-tu-balance="{{ (int) $balance }}">{{ cloud_price($balance) }}</b>
    </div>
  </div>

  @if($errors->any())
    <div class="tu-alert is-bad" role="alert">
      <svg class="icon"><use href="#i-info"/></svg>
      <div>@foreach($errors->all() as $e)<div>{{ \App\Support\PanelText::text($e) }}</div>@endforeach</div>
    </div>
  @endif

  {{-- ── آمده از سفارش: کسری و بازگشت ── --}}
  @if($topupReturn)
    <div class="tu-order" data-tu-order>
      <div class="tu-order-ic" aria-hidden="true"><svg class="icon"><use href="#i-rocket"/></svg></div>
      <div class="tu-order-txt">
        <b>{{ __('topup.order_title') }}</b>
        <p>
          @if($topupNeed > 0){{ __('topup.order_need', ['amount' => cloud_price($topupNeed)]) }} @endif
          {{ __('topup.order_back_note') }}
        </p>
      </div>
      <a class="tu-order-back" href="{{ $topupReturn }}">{{ __('topup.order_back') }}</a>
    </div>
  @endif

  @if(! empty($trafficFunding))
  <section class="pnl-sec" data-traffic-funding>
    <div class="pnl-sec-h"><h2>{{ __('traffic-funding.heading') }}</h2></div>
    <div class="pnl-sec-b">
      <p>{{ __('traffic-funding.service', ['service' => $trafficFunding['service']->name]) }}</p>
      <p>{{ __('traffic-funding.explanation') }}</p>
      <p>{{ __('traffic-funding.recommended', ['amount' => cloud_price($trafficFunding['recommended_irt'])]) }}</p>
      <p>{{ __('traffic-funding.resume_note') }}</p>
      <a class="pnl-btn" href="{{ lroute('account.cloud.show', $trafficFunding['service']) }}">{{ __('traffic-funding.back') }}</a>
    </div>
  </section>
  @endif

  <div class="tu-grid">
    {{-- ── فرمِ مبلغ ── --}}
    <form class="tu-card tu-form" method="POST" action="{{ lroute('account.topup.start') }}" data-tu-form
          data-min="{{ $minAmount }}" data-euro="{{ $euroMode ? 1 : 0 }}">
      @csrf
      @if(! empty($trafficFunding))
        <input type="hidden" name="traffic_service_id" value="{{ $trafficFunding['service']->id }}">
      @endif

      <div class="tu-step"><span>{{ $isFa ? '۱' : '1' }}</span>{{ __('ui.top_choose_amount') }}</div>

      <div class="tu-presets" role="group" aria-label="{{ __('ui.top_choose_amount') }}">
        @foreach($presets as $q)
          <button type="button" class="tu-chip @if($suggest > 0 && $q === $suggest) is-on @endif" data-v="{{ $q }}">
            <b>{{ $fmt($q) }}</b>
            <small>{{ $euroMode ? '' : __('topup.toman') }}</small>
          </button>
        @endforeach
      </div>

      @php
        $aiFundingCustomer = \Illuminate\Support\Facades\Auth::guard('customer')->user();
        $aiFundingTax = $aiFundingCustomer
          && \Illuminate\Support\Facades\Schema::hasTable('ai_projects')
          && $aiFundingCustomer->aiProjects()->exists()
            ? app(\App\Services\Ai\AiVat::class)->resolve($aiFundingCustomer) : null;
      @endphp

      <label for="amount-view" class="tu-label">{{ __('topup.custom') }} · {{ __('ui.top_amount_label') }}</label>
      <div class="tu-input">
        <input type="text" id="amount-view" dir="ltr" inputmode="numeric" required autocomplete="off"
               placeholder="{{ __('ui.top_amount_placeholder') }}" aria-describedby="tu-min">
        <span class="tu-cur">{{ $euroMode ? 'EUR' : __('topup.toman') }}</span>
      </div>
      <input type="hidden" name="amount" id="amount" value="{{ $prefill }}">
      <small id="tu-min" class="tu-min" data-tu-min>
        @if(empty($trafficFunding)){{ __('ui.top_min_note') }}@endif @if($euroMode) {{ __('ui.top_rate_note') }}@endif
      </small>
      @if($aiFundingTax !== null)
        <p data-ai-funding-tax class="tu-min">
          {{ __('ai.funding_usage_tax_note', ['percent' => \App\Services\Ai\AiPricing::bpToPercent($aiFundingTax['bp'])]) }}
          <a href="{{ lroute('account.ai') }}">{{ __('ai.history') }}</a>
        </p>
      @endif

      @unless($euroMode)
        <div class="tu-after" data-tu-after hidden>
          <span>{{ __('topup.after') }}</span>
          <b class="pnl-num" data-tu-after-v></b>
        </div>
      @endunless

      <button type="submit" class="tu-go" data-tu-go>
        <svg class="icon"><use href="#i-coins"/></svg>
        <span>{{ __('ui.top_continue_btn') }}</span>
        <svg class="icon tu-go-arrow"><use href="#i-arrow"/></svg>
      </button>
    </form>

    {{-- ── چه می‌شود؟ ── --}}
    <aside class="tu-card tu-how">
      <h2>{{ __('topup.how_title') }}</h2>
      <ol class="tu-steps">
        <li><span>{{ $isFa ? '۱' : '1' }}</span><div><b>{{ __('topup.how1') }}</b><p>{{ __('topup.how1_d') }}</p></div></li>
        <li><span>{{ $isFa ? '۲' : '2' }}</span><div><b>{{ __('topup.how2') }}</b><p>{{ __('topup.how2_d') }}</p></div></li>
        <li><span>{{ $isFa ? '۳' : '3' }}</span><div><b>{{ __('topup.how3') }}</b><p>{{ $topupReturn ? __('topup.how3_d_order') : __('topup.how3_d') }}</p></div></li>
      </ol>
      <ul class="tu-perks">
        <li><svg class="icon"><use href="#i-shield"/></svg>{{ __('topup.perk_safe') }}</li>
        <li><svg class="icon"><use href="#i-zap"/></svg>{{ __('topup.perk_instant') }}</li>
        <li><svg class="icon"><use href="#i-clock"/></svg>{{ __('topup.perk_hourly') }}</li>
      </ul>
    </aside>
  </div>
</div>

<style>
.tu{ display:flex; flex-direction:column; gap:18px; max-width:1040px }
.tu-hero{ position:relative; overflow:hidden; display:flex; align-items:center; gap:18px; flex-wrap:wrap;
  padding:24px 26px; border-radius:20px; border:1px solid var(--info-line);
  background:linear-gradient(135deg, rgba(34,211,238,.14), rgba(99,102,241,.12) 55%, rgba(16,185,129,.08)); }
.tu-hero-glow{ position:absolute; inset:-40% auto auto -10%; width:340px; height:340px; border-radius:50%;
  background:radial-gradient(circle, rgba(34,211,238,.28), transparent 65%); pointer-events:none; animation:tuGlow 9s ease-in-out infinite alternate }
@keyframes tuGlow{ to{ transform:translate(40px,30px) scale(1.1) } }
.tu-hero-icon{ position:relative; width:56px; height:56px; border-radius:16px; display:grid; place-items:center;
  background:linear-gradient(135deg, #22D3EE, #6366F1); color:#fff; box-shadow:0 10px 28px rgba(34,211,238,.35) }
.tu-hero-icon .icon{ width:28px; height:28px }
.tu-hero-txt{ position:relative; flex:1; min-width:220px }
.tu-hero-txt h1{ margin:0 0 4px; font-size:22px }
.tu-hero-txt p{ margin:0; color:var(--muted); font-size:13px; line-height:1.9 }
.tu-bal{ position:relative; display:flex; flex-direction:column; gap:2px; padding:12px 18px; border-radius:14px;
  background:var(--surface-2); border:1px solid var(--line); min-width:180px }
.tu-bal span{ font-size:11.5px; color:var(--muted) }
.tu-bal b{ font-size:22px; font-family:var(--font-disp) }

.tu-alert{ display:flex; gap:10px; align-items:flex-start; padding:12px 16px; border-radius:14px; font-size:13.5px; line-height:2 }
.tu-alert.is-bad{ background:var(--danger-bg); border:1px solid var(--danger-line); color:var(--danger) }
.tu-alert .icon{ flex:none; margin-top:6px }

.tu-order{ display:flex; align-items:center; gap:14px; flex-wrap:wrap; padding:14px 18px; border-radius:16px;
  background:var(--ok-bg); border:1px solid var(--ok-line) }
.tu-order-ic{ width:40px; height:40px; border-radius:12px; display:grid; place-items:center; background:var(--ok); color:#fff; flex:none }
.tu-order-txt{ flex:1; min-width:220px }
.tu-order-txt b{ display:block; font-size:14px }
.tu-order-txt p{ margin:2px 0 0; font-size:12.5px; color:var(--muted); line-height:1.9 }
.tu-order-back{ font-size:12.5px; font-weight:600; color:var(--ok); text-decoration:none; white-space:nowrap }
.tu-order-back:hover{ text-decoration:underline }

.tu-grid{ display:grid; grid-template-columns:minmax(0,1.45fr) minmax(0,1fr); gap:18px; align-items:start }
@media (max-width:860px){ .tu-grid{ grid-template-columns:1fr } }
.tu-card{ background:var(--surface); border:1px solid var(--line); border-radius:18px; padding:22px }
.tu-form{ display:flex; flex-direction:column; gap:14px }
.tu-step{ display:flex; align-items:center; gap:10px; font-weight:700; font-size:15px }
.tu-step span, .tu-steps li > span{ width:26px; height:26px; border-radius:50%; display:grid; place-items:center; flex:none;
  font-size:12.5px; background:var(--info-bg); color:var(--info); border:1px solid var(--info-line) }

.tu-presets{ display:grid; grid-template-columns:repeat(auto-fit,minmax(92px,1fr)); gap:10px }
.tu-chip{ position:relative; display:flex; flex-direction:column; align-items:center; gap:2px; padding:14px 8px; cursor:pointer;
  border-radius:14px; border:1px solid var(--line); background:var(--surface-2); color:var(--text); font:inherit;
  transition:transform .15s ease, border-color .15s ease, background .15s ease, box-shadow .15s ease }
.tu-chip b{ font-size:15.5px; font-variant-numeric:tabular-nums }
.tu-chip small{ font-size:11px; color:var(--muted) }
.tu-chip:hover{ transform:translateY(-2px); border-color:var(--info-line) }
.tu-chip.is-on{ border-color:var(--info); background:var(--info-bg); box-shadow:0 0 0 3px rgba(34,211,238,.15) }
.tu-chip.is-on::after{ content:"✓"; position:absolute; top:6px; inset-inline-end:8px; font-size:11px; color:var(--info) }

.tu-label{ font-size:12.5px; font-weight:600; margin-top:4px }
.tu-input{ display:flex; align-items:center; border:1px solid var(--line-2, var(--line)); border-radius:14px;
  background:var(--surface-2); transition:border-color .15s ease, box-shadow .15s ease }
.tu-input:focus-within{ border-color:var(--info); box-shadow:0 0 0 3px rgba(34,211,238,.15) }
.tu-input input{ flex:1; min-width:0; border:0; background:transparent; padding:14px 16px; font:inherit; font-size:20px;
  color:var(--text); font-variant-numeric:tabular-nums; letter-spacing:.03em; outline:none }
.tu-cur{ padding:0 16px; font-size:12.5px; color:var(--muted) }
.tu-min{ display:block; font-size:11.5px; color:var(--dim); line-height:1.85; margin:0 }
.tu-min.is-bad{ color:var(--danger) }
.tu-after{ display:flex; justify-content:space-between; align-items:center; padding:12px 14px; border-radius:12px;
  background:var(--ok-bg); border:1px dashed var(--ok-line); font-size:13px }
.tu-after b{ font-size:16px; color:var(--ok) }

.tu-go{ display:flex; align-items:center; justify-content:center; gap:10px; padding:15px 18px; border:0; border-radius:14px;
  cursor:pointer; font:inherit; font-weight:700; font-size:15px; color:#fff;
  background:linear-gradient(135deg, #06B6D4, #6366F1); box-shadow:0 12px 26px rgba(99,102,241,.28);
  transition:transform .15s ease, box-shadow .15s ease, opacity .15s ease }
.tu-go:hover{ transform:translateY(-1px); box-shadow:0 16px 32px rgba(99,102,241,.36) }
.tu-go[disabled]{ opacity:.5; cursor:not-allowed; transform:none }
.tu-go-arrow{ transition:transform .2s ease }
[dir="rtl"] .tu-go-arrow{ transform:scaleX(-1) }
.tu-go:hover .tu-go-arrow{ transform:translateX(3px) }
[dir="rtl"] .tu-go:hover .tu-go-arrow{ transform:scaleX(-1) translateX(3px) }

.tu-how h2{ margin:0 0 14px; font-size:15px }
.tu-steps{ list-style:none; margin:0; padding:0; display:flex; flex-direction:column; gap:14px }
.tu-steps li{ display:flex; gap:12px }
.tu-steps b{ font-size:13.5px }
.tu-steps p{ margin:2px 0 0; font-size:12.5px; color:var(--muted); line-height:1.9 }
.tu-perks{ list-style:none; margin:18px 0 0; padding:14px 0 0; border-top:1px solid var(--line); display:flex; flex-direction:column; gap:9px }
.tu-perks li{ display:flex; gap:8px; align-items:center; font-size:12.5px; color:var(--muted) }
.tu-perks .icon{ color:var(--ok); flex:none }
@media (prefers-reduced-motion:reduce){ .tu-hero-glow{ animation:none } .tu-chip, .tu-go, .tu-go-arrow{ transition:none } }
</style>

<script>
(function () {
  var form = document.querySelector('[data-tu-form]');
  if (!form) return;
  var view = document.getElementById('amount-view'), real = document.getElementById('amount');
  var go = form.querySelector('[data-tu-go]'), minNote = form.querySelector('[data-tu-min]');
  var after = form.querySelector('[data-tu-after]'), afterV = form.querySelector('[data-tu-after-v]');
  var balEl = document.querySelector('[data-tu-balance]');
  var fa = form.dataset.euro !== '1', min = Number(form.dataset.min) || 0;
  var balance = balEl ? Number(balEl.dataset.tuBalance) || 0 : 0;
  var chips = form.querySelectorAll('.tu-chip');
  var faDigits = function (s) { return s.replace(/[0-9]/g, function (d) { return '۰۱۲۳۴۵۶۷۸۹'[d]; }); };
  var toEn = function (s) {
    return s.replace(/[۰-۹]/g, function (d) { return d.charCodeAt(0) - 1776; })
            .replace(/[٠-٩]/g, function (d) { return d.charCodeAt(0) - 1632; });
  };
  var money = function (n) { var t = Number(n).toLocaleString('en-US'); return fa ? faDigits(t) + ' تومان' : t; };
  // fa: نمایش با رقمِ فارسی؛ en/tr: رقمِ لاتین. ارسال همیشه عددِ خام است
  function render(n) {
    real.value = n || '';
    var shown = n ? Number(n).toLocaleString('en-US') : '';
    view.value = fa ? faDigits(shown) : shown;
    var v = Number(n) || 0, ok = v >= min;
    chips.forEach(function (c) { c.classList.toggle('is-on', Number(c.dataset.v) === v); });
    if (go) go.disabled = !ok;
    if (minNote) minNote.classList.toggle('is-bad', v > 0 && !ok);
    if (after) {
      after.hidden = !ok;
      if (ok && afterV) afterV.textContent = money(balance + v);
    }
  }
  view.addEventListener('input', function () {
    render(toEn(this.value).replace(/[^0-9]/g, '').slice(0, 12));
  });
  chips.forEach(function (b) {
    b.addEventListener('click', function () { render(this.dataset.v); });
  });
  render(real.value);
})();
</script>
@endsection
