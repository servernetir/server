@extends('panel.layout')
@section('title', __('ui.chk_title', ['name' => $product->displayName()]))

@section('panel')

<div class="pnl-head">
  <div>
    <h1 class="dash-h">{{ __('ui.chk_heading') }}</h1>
    <p>{{ __('ui.chk_subtitle') }}</p>
    {{-- تأییدِ دیداریِ «همان چیزی که انتخاب کردی» (UX ممیزی ۶) — فقط وقتی
         تحویلِ امضاشده از سایت آمده باشد؛ state حمل شده، نه دوباره پرسیده. --}}
    @if(!empty($handoffCycle))
    <p class="chk-handoff" style="margin-top:8px;font-size:13.5px;color:var(--cyan)">{{ __('ui.chk_handoff', ['cycle' => \App\Models\Service::labelFor($handoffCycle)]) }}</p>
    @endif
  </div>
</div>

@if($errors->any())
  <div class="pnl-sec" style="border-color:var(--danger-line)"><div class="pnl-sec-b" style="color:var(--danger);font-size:13.5px;line-height:2">@foreach($errors->all() as $e)<div>{{ \App\Support\PanelText::text($e) }}</div>@endforeach</div></div>
@endif

@php
  // ماتریسِ قیمت برای همهٔ ترکیب‌های (مکان × دوره) تا انتخابِ کاربر بدونِ رفت‌وبرگشت
  // به سرور، مبلغ‌ها را زنده به‌روز کند. مبلغِ نهایی هنگام ثبت، سمتِ سرور دوباره
  // محاسبه می‌شود — این‌ها فقط نمایشی‌اند.
  $lineTax  = fn (int $a) => (int) round($a * $product->tax_percent / 100);
  $setupFee = $product->effectiveSetup();
  $defCycle = in_array(config('billing.default_cycle'), $cycles, true) ? config('billing.default_cycle') : ($cycles[0] ?? 'monthly');
  $defCountry = old('country', $countries[0] ?? null);
  // ممیزی ۶ (SN-ORDER-001): دورهٔ منتقل‌شدهٔ امضاشده از سایت، پیش از پیش‌فرضِ config
  $defCycle = old('cycle', (isset($handoffCycle) && in_array($handoffCycle, $cycles, true)) ? $handoffCycle : $defCycle);

  $priceMatrix = [];
  foreach (($countries ?: [null]) as $cc) {
      foreach ($cycles as $cy) {
          $cyclePrice = $product->priceForCycle($cy, $cc);
          $priceMatrix[$cc ?: '-'][$cy] = [
              'cycle' => $cyclePrice,
              'first' => $cyclePrice + $setupFee + $lineTax($cyclePrice) + $lineTax($setupFee),
              'per'   => $product->monthlyEquivalent($cy, $cc),
              'save'  => $product->savingPct($cy),
          ];
      }
  }
  $initial = $priceMatrix[$defCountry ?: '-'][$defCycle] ?? reset($priceMatrix[array_key_first($priceMatrix)]);
@endphp

<div class="co-wrap">
  {{-- خلاصهٔ پکیج --}}
  <section class="pnl-sec co-summary">
    <div class="pnl-sec-h"><h2>{{ $product->displayName() }}</h2></div>
    <div class="pnl-sec-b">
      @if($product->description)<p class="co-desc">{{ \App\Support\PanelText::text($product->description) }}</p>@endif
      @if(!empty($product->specs))
        <ul class="co-specs">
          @foreach($product->specs as $spec)
            <li><svg class="icon"><use href="#i-check"/></svg><span>{{ \App\Support\PanelText::text($spec['label']) }}@if(!empty($spec['value'])): <b>{{ \App\Support\PanelText::text($spec['value']) }}</b>@endif</span></li>
          @endforeach
        </ul>
      @endif
      <div class="co-price-row">
        <span>{{ __('ui.chk_period_amount') }} <i id="sum-cyclename">{{ \App\Models\Service::labelFor($defCycle) }}</i></span>
        <b class="pnl-num" id="sum-cycle">{{ cloud_price($initial['cycle']) }}</b>
      </div>
      <div class="co-price-row">
        <span>{{ __('ui.chk_monthly_equiv') }}</span>
        <b class="pnl-num" id="sum-per">{{ cloud_price($initial['per']) }}</b>
      </div>
      @if($setupFee > 0)
        <div class="co-price-row"><span>{{ __('ui.chk_setup_fee') }}</span><b class="pnl-num">{{ cloud_price($setupFee) }}</b></div>
      @endif
      <div class="co-price-row"><span>{{ __('ui.chk_vat') }}</span><b class="pnl-num">{{ fa_num($product->tax_percent) }}{{ __('ui.cs_js_pct') }}</b></div>
      <div class="co-price-row" id="sum-domain-row" hidden><span>{{ __('hosting-domains.summary') }}</span><b class="pnl-num" id="sum-domain"></b></div>
      <div class="co-price-row co-total"><span>{{ __('ui.chk_pay_now') }}</span><b class="pnl-num" id="sum-first">{{ cloud_price($initial['first']) }}</b></div>
      <p class="co-note" id="sum-renew">{!! __('ui.chk_renew_note', ['cycle' => '<span>'.e(\App\Models\Service::labelFor($defCycle)).'</span>']) !!}</p>
    </div>
  </section>

  {{-- فرمِ سفارش --}}
  <section class="pnl-sec co-form">
    <div class="pnl-sec-h"><h2>{{ __('ui.chk_service_settings') }}</h2></div>
    <div class="pnl-sec-b">
      @if(in_array($product->category, ['vps', 'dedicated'], true))
      <p class="co-note" data-server-refund-policy role="note">{{ __('ui.server_no_refund_notice') }} <a href="{{ lroute('terms') }}">{{ __('ui.os_refund_policy') }}</a></p>
      @endif
      <form method="POST" action="{{ lroute('account.order.place', $product->slug) }}" id="co-form">
        @csrf

        {{-- ۱) محلِ سرور — لایسنس مکان ندارد، پس نه انتخابگر و نه هشدارِ «سرور نداریم» --}}
        @if($isLicense ?? false)
        @elseif(count($countries) === 0)
          <p class="co-warn">⚠️ {{ __('ui.chk_no_server_warn') }}</p>
        @elseif($isStorageProduct ?? false)
          <input type="hidden" name="country" value="{{ $defCountry }}">
          <p class="co-q">{{ __('storage.location') }}</p>
          <p class="co-note"><b>{{ __('storage.location_'.data_get($storageMeta, 'location')) }}</b> · <span dir="ltr">{{ strtoupper((string) data_get($storageMeta, 'location')) }}</span></p>
        @else
          <p class="co-q">{{ __('ui.chk_q_country') }}</p>
          <div class="co-opts co-locs">
            @foreach($countries as $cc)
              @php $loc = config('billing.locations.'.$cc, []); @endphp
              <label class="co-opt @if($cc === $defCountry) on @endif" data-loc="{{ $cc }}">
                <input type="radio" name="country" value="{{ $cc }}" @checked($cc === $defCountry) @if(count($countries) === 1) readonly @endif>
                {{-- مکانِ میزبانی از config می‌آید نه از cloud_locations، ولی کلیدِ
                     آرایه همان کدِ دوحرفیِ کشور است — پس همان جدولِ پرچمِ خودمیزبان. --}}
                <span class="co-flag">@include('partials.flag', ['flagSrc' => \App\Models\CloudLocation::flagSvgFor($cc), 'flagEmoji' => $loc['flag'] ?? '🌐', 'flagSize' => 24])</span>
                <span class="co-tt">
                  <b>{{ \App\Support\PanelText::text(lc($loc['label'] ?? []) ?: $cc) }}@if(filled(lc($loc['city'] ?? []))) — {{ \App\Support\PanelText::text(lc($loc['city'] ?? [])) }}@endif</b>
                  <small>{{ \App\Support\PanelText::text(lc($loc['note'] ?? [])) }}</small>
                </span>
              </label>
            @endforeach
          </div>
        @endif

        {{-- ۲) دورهٔ پرداخت --}}
        <p class="co-q">{{ __('ui.chk_q_cycle') }}</p>
        <div class="co-cycles">
          @foreach($cycles as $cy)
            @php $row = $priceMatrix[$defCountry ?: '-'][$cy] ?? null; @endphp
            <label class="co-cyc @if($cy === $defCycle) on @endif" data-cyc="{{ $cy }}">
              <input type="radio" name="cycle" value="{{ $cy }}" @checked($cy === $defCycle)>
              <span class="co-cyc-t">{{ \App\Models\Service::labelFor($cy) }}</span>
              <span class="co-cyc-p" data-p>{{ cloud_price($row['cycle'] ?? 0) }}</span>
              <span class="co-cyc-m" data-m>{{ __('ui.chk_per_month') }} {{ cloud_price($row['per'] ?? 0) }}</span>
              @if(($row['save'] ?? 0) > 0)
                <span class="co-cyc-save">{{ fa_num($row['save']) }}{{ __('ui.cs_js_pct') }} {{ __('ui.chk_cheaper') }}</span>
              @endif
            </label>
          @endforeach
        </div>

        @if($isLicense ?? false)
        {{-- ۳) آی‌پی لایسنس — به‌جای دامنه؛ شناسه‌ی سرویس همین IP است --}}
        <p class="co-q">{{ __('ui.chk_q_ip') }}</p>
        <div class="co-field">
          <label>{{ __('ui.chk_lbl_ip') }}
            <input type="text" name="license_ip" dir="ltr" placeholder="203.0.113.10" value="{{ old('license_ip') }}"
                   required inputmode="numeric" autocomplete="off" spellcheck="false"
                   pattern="\d{1,3}\.\d{1,3}\.\d{1,3}\.\d{1,3}">
          </label>
          <p class="co-note">{{ __('ui.chk_ip_note') }}</p>
        </div>
        @elseif($requiresDomain ?? true)
        {{-- ۳) دامنه — فقط محصولی که واقعاً برای تحویل به دامنه نیاز دارد --}}
        <p class="co-q">{{ __('ui.chk_q_domain') }}</p>

        <div class="co-opts">
          <label class="co-opt on" data-m="have">
            <input type="radio" name="domain_mode" value="have" checked>
            <span class="co-ic"><svg class="icon"><use href="#i-globe"/></svg></span>
            <span class="co-tt"><b>{{ __('ui.chk_dom_have_t') }}</b><small>{{ __('ui.chk_dom_have_d') }}</small></span>
          </label>
          <label class="co-opt" data-m="buy">
            <input type="radio" name="domain_mode" value="buy">
            <span class="co-ic"><svg class="icon"><use href="#i-tag"/></svg></span>
            <span class="co-tt"><b>{{ __('ui.chk_dom_buy_t') }}</b><small>{{ __('ui.chk_dom_buy_d') }}</small></span>
          </label>
          <label class="co-opt" data-m="subdomain">
            <input type="radio" name="domain_mode" value="subdomain">
            <span class="co-ic"><svg class="icon"><use href="#i-zap"/></svg></span>
            <span class="co-tt"><b>{{ __('ui.chk_dom_sub_t') }}</b><small>{{ __('ui.chk_dom_sub_d') }}</small></span>
          </label>
        </div>

        {{-- ورودی‌ها بر اساس انتخاب --}}
        <div class="co-field" data-for="have">
          <label>{{ __('ui.chk_lbl_your_domain') }}
            <input type="text" name="domain" dir="ltr" placeholder="your-domain.com" value="{{ old('domain') }}">
          </label>
        </div>
        <div class="co-field" data-for="buy" hidden>
          <label>{{ __('ui.chk_lbl_want_domain') }}
            <input type="text" name="domain_buy" dir="ltr" placeholder="new-domain.com" value="{{ old('domain_buy') }}">
          </label>
          @include('account.partials.hosting-domain-purchase', [
            'companyRegistrant' => app(\App\Services\Domain\DomainRegistrar::class)->companyRegistrantConfigured(),
          ])
        </div>
        <div class="co-field" data-for="subdomain" hidden>
          <label>{{ __('ui.chk_lbl_sub') }}
            {{-- کلِ کنترل یک «جزیرهٔ LTR» است: کاربر اول نام را می‌نویسد و بعد
                 .servernet.cloud در ادامه‌اش می‌آید — همان‌طور که یک دامنه خوانده
                 می‌شود. قبلاً input با dir=ltr داخلِ جریانِ RTL بود و متن از
                 پسوند جدا می‌افتاد. --}}
            <div class="co-sub" dir="ltr">
              <input type="text" name="subdomain" value="{{ old('subdomain') }}" placeholder="mysite"
                     minlength="3" maxlength="40" pattern="[A-Za-z0-9]([A-Za-z0-9-]*[A-Za-z0-9])?"
                     autocapitalize="off" autocomplete="off" spellcheck="false">
              <span>.{{ config('servernet.subdomain_zone', 'servernet.cloud') }}</span>
            </div>
          </label>
          @php $dnsAuto = app(\App\Services\Dns\CloudflareDns::class)->isConfigured(); @endphp
          <p class="co-note">
            @if($dnsAuto)
              ✅ {!! __('ui.chk_dns_auto') !!}
            @else
              {{ __('ui.chk_dns_manual') }}
            @endif
            {{ __('ui.chk_reserved_names') }}
          </p>
        </div>
        @endif

        <button type="submit" class="pnl-btn primary" style="justify-content:center;width:100%;margin-top:8px" @if(!($isLicense ?? false) && count($countries) === 0) disabled @endif>
          {{ __('ui.chk_continue_pay') }} — <span id="co-btn-total">{{ cloud_price($initial['first']) }}</span>
        </button>
        <p class="co-note" style="text-align:center">{{ __('ui.chk_proforma_note') }}</p>
      </form>
    </div>
  </section>
</div>

<style>
.co-wrap{ display:grid; grid-template-columns:1fr 1fr; gap:16px; align-items:start; }
@media(max-width:760px){ .co-wrap{ grid-template-columns:1fr; } }
.co-desc{ font-size:13px; color:var(--muted); line-height:2; margin:0 0 12px; }
.co-specs{ list-style:none; margin:0 0 14px; padding:0; display:flex; flex-direction:column; gap:8px; }
.co-specs li{ display:flex; align-items:flex-start; gap:8px; font-size:13px; color:var(--muted); }
.co-specs .icon{ width:15px; height:15px; color:var(--ok); flex:0 0 auto; margin-top:2px; }
.co-specs b{ color:var(--text); }
.co-price-row{ display:flex; justify-content:space-between; align-items:center; padding:9px 0; font-size:13px; color:var(--muted); border-top:1px solid var(--line); }
.co-price-row b{ color:var(--text); font-size:14px; }
.co-total{ border-top:2px solid var(--line); margin-top:4px; }
.co-total span{ color:var(--text); font-weight:600; }
.co-total b{ font-size:17px; color:var(--brand); }
.co-q{ font-size:13.5px; color:var(--text); margin:0 0 12px; }
.co-opts{ display:flex; flex-direction:column; gap:10px; margin-bottom:14px; }
.co-opt{ display:flex; align-items:center; gap:12px; cursor:pointer; border:1.5px solid var(--line); border-radius:13px; padding:12px 14px; transition:.16s; }
/* رادیو را «پنهانِ دیداری» می‌کنیم نه display:none — با display:none از ترتیبِ
   Tab حذف می‌شد و کاربرِ صفحه‌کلید نمی‌توانست انتخاب کند. */
.co-opt input, .co-cyc input{ position:absolute; width:1px; height:1px; opacity:0; margin:0; pointer-events:none; }
.co-opt:has(input:focus-visible), .co-cyc:has(input:focus-visible){ outline:2px solid #22D3EE; outline-offset:2px; }
.co-opt.on{ border-color:var(--brand); background:rgba(34,211,238,.06); }
.co-ic{ width:36px; height:36px; border-radius:10px; display:grid; place-items:center; background:var(--surface); border:1px solid var(--line); flex:0 0 auto; }
.co-ic .icon{ width:17px; height:17px; color:var(--info); }
.co-tt{ display:flex; flex-direction:column; gap:1px; }
.co-tt b{ font-size:13.5px; color:var(--text); }
.co-tt small{ font-size:11.5px; color:var(--muted); }
.co-field label{ display:flex; flex-direction:column; gap:6px; font-size:12.5px; color:var(--muted); }
.co-field input{ background:var(--surface); border:1px solid var(--line); border-radius:11px; padding:11px 13px; font:inherit; font-size:14px; color:var(--text); }
/* جزیرهٔ LTR: نام اول (چپ)، پسوند چسبیده در ادامه (راست) */
.co-sub{ display:flex; align-items:stretch; gap:0; }
.co-sub input{ flex:1; min-width:0; border-radius:11px 0 0 11px; text-align:left; }
.co-sub span{ display:flex; align-items:center; white-space:nowrap; background:var(--surface-2);
  border:1px solid var(--line); border-left:0; border-radius:0 11px 11px 0; padding:0 12px; font-size:13px; color:var(--muted); }
.co-sub:focus-within input{ outline:2px solid #22D3EE; outline-offset:-2px; }
.co-note{ font-size:12px; color:var(--muted); line-height:1.9; margin:10px 0 0; }
.co-warn{ font-size:13px; color:var(--warn); line-height:2; margin:0 0 12px; }
.co-price-row i{ font-style:normal; color:var(--text); }
.co-price-row[hidden]{ display:none!important; }

/* محلِ سرور */
.co-flag{ font-size:24px; line-height:1; width:36px; text-align:center; flex:0 0 auto; }

/* دورهٔ پرداخت — کارتی، با معادلِ ماهانه و برچسبِ تخفیف */
.co-cycles{ display:grid; grid-template-columns:repeat(2,1fr); gap:10px; margin-bottom:16px; }
@media(max-width:420px){ .co-cycles{ grid-template-columns:1fr; } }
.co-cyc{ position:relative; display:flex; flex-direction:column; gap:2px; cursor:pointer;
  border:1.5px solid var(--line); border-radius:13px; padding:12px 13px; transition:border-color .16s, background .16s; }
.co-cyc.on{ border-color:#22D3EE; background:rgba(34,211,238,.06); }
.co-cyc-t{ font-size:13px; font-weight:700; color:var(--text); }
.co-cyc-p{ font-size:15px; font-weight:700; color:var(--text); font-variant-numeric:tabular-nums; }
.co-cyc-m{ font-size:11px; color:var(--muted); font-variant-numeric:tabular-nums; }
.co-cyc-save{ position:absolute; top:-9px; inset-inline-end:10px; font-size:10.5px; font-weight:700;
  color:#04121a; background:linear-gradient(135deg,#34D399,#22D3EE); padding:2px 8px; border-radius:20px; }
.co-cyc.on .co-cyc-p{ color:#22D3EE; }
</style>
@php $priceJson = $priceMatrix; $cycleLabels = collect($cycles)->mapWithKeys(fn ($c) => [$c => \App\Models\Service::labelFor($c)])->all(); @endphp
<script>
(function(){
  // ── انتخابِ دامنه (رادیوهای domain_mode) ──
  var domOpts  = document.querySelectorAll('.co-opt[data-m]');
  var fields   = document.querySelectorAll('.co-field');
  document.querySelectorAll('.co-opt[data-m] input').forEach(function(r){
    r.addEventListener('change', function(){
      domOpts.forEach(function(o){ o.classList.remove('on'); });
      this.closest('.co-opt').classList.add('on');
      fields.forEach(function(f){ f.hidden = f.getAttribute('data-for') !== r.value; });
    });
  });

  // ── قیمتِ زنده بر اساس (مکان × دوره) ──
  var PRICES = @json($priceJson);
  var LABELS = @json($cycleLabels);
  var faN = function(x){ return String(x).replace(/[0-9]/g, function(g){ return '۰۱۲۳۴۵۶۷۸۹'[g]; }); };
  // ارز زبان‌محور مثلِ سرورساز: فارسی «تومان»، en/tr «€» با نرخِ زنده. money()
  // خودش واحد را می‌چسبانَد؛ « تومان»ِ دستی نزن (وگرنه en/tr هم تومان می‌شد).
  var CUR = { fa: {{ app()->getLocale() === 'fa' ? 'true' : 'false' }}, rate: {{ cloud_eur_rate() }}, perB: @json(__('ui.cvb_per_before')), perA: @json(__('ui.cvb_per_after')) };
  var comma = function(n){ return Math.round(n || 0).toString().replace(/\B(?=(\d{3})+(?!\d))/g, ','); };
  var money = function(n){
    if (CUR.fa) { return faN(comma(n)) + ' تومان'; }
    if (CUR.rate > 0) { return '€' + ((n || 0) / CUR.rate).toFixed(2); }
    return comma(n);
  };

  var pick = function(){
    var c = document.querySelector('input[name="country"]:checked');
    var y = document.querySelector('input[name="cycle"]:checked');
    var key = (c && c.value) ? c.value : '-';
    var bucket = PRICES[key] || PRICES['-'] || PRICES[Object.keys(PRICES)[0]] || {};
    return { cycle: y ? y.value : null, row: y ? bucket[y.value] : null, bucket: bucket };
  };

  var set = function(id, txt){ var el = document.getElementById(id); if (el) el.textContent = txt; };

  var domainExtra = 0;
  document.getElementById('co-form').addEventListener('servernet:hosting-domain-price', function (event) {
    var amount = event.detail && event.detail.total_toman;
    domainExtra = Number.isSafeInteger(amount) && amount > 0 ? amount : 0;
    var row = document.getElementById('sum-domain-row'); if (row) row.hidden = domainExtra === 0;
    set('sum-domain', money(domainExtra)); render();
  });
  var render = function(){
    var s = pick();
    // کارت‌های دوره را با قیمتِ مکانِ انتخابی به‌روز کن
    document.querySelectorAll('.co-cyc').forEach(function(card){
      var row = s.bucket[card.getAttribute('data-cyc')];
      if (!row) return;
      var p = card.querySelector('[data-p]'), m = card.querySelector('[data-m]');
      if (p) p.textContent = money(row.cycle);
      if (m) m.textContent = CUR.perB + money(row.per) + CUR.perA;
    });
    if (!s.row) return;
    set('sum-cycle', money(s.row.cycle));
    set('sum-per',   money(s.row.per));
    set('sum-first', money(s.row.first + domainExtra));
    set('co-btn-total', money(s.row.first + domainExtra));
    set('sum-cyclename', LABELS[s.cycle] || '');
    var rn = document.querySelector('#sum-renew span');
    if (rn) rn.textContent = LABELS[s.cycle] || '';
  };

  // انتخابِ کارتیِ مکان و دوره
  document.querySelectorAll('.co-locs input[name="country"]').forEach(function(r){
    r.addEventListener('change', function(){
      document.querySelectorAll('.co-locs .co-opt').forEach(function(o){ o.classList.remove('on'); });
      this.closest('.co-opt').classList.add('on');
      render();
    });
  });
  document.querySelectorAll('.co-cyc input[name="cycle"]').forEach(function(r){
    r.addEventListener('change', function(){
      document.querySelectorAll('.co-cyc').forEach(function(o){ o.classList.remove('on'); });
      this.closest('.co-cyc').classList.add('on');
      render();
    });
  });

  render();

  // Privacy-safe GA4 funnel: product choices only; never domain, IP or customer data.
  var analyticsItem={
    item_id:@json($product->slug),
    item_name:@json($product->displayName()),
    item_category:@json((string) $product->category),
    quantity:1
  };
  var analyticsParams=function(stage){
    var selection=pick();
    var country=document.querySelector('input[name="country"]:checked');
    var domainMode=document.querySelector('input[name="domain_mode"]:checked');
    var eventItem=Object.assign({},analyticsItem,{
      item_variant:selection.cycle||'',
      location_id:country?country.value:''
    });
    return {
      funnel_stage:stage,
      billing_cycle:selection.cycle||'',
      server_location:country?country.value:'',
      domain_mode:domainMode?domainMode.value:'',
      ecommerce:{items:[eventItem]}
    };
  };
  if(window.ServerNetAnalytics){
    window.ServerNetAnalytics.track('checkout_progress',analyticsParams('service_configuration'));
  }
  document.querySelectorAll('#co-form input[type="radio"]').forEach(function(radio){
    radio.addEventListener('change',function(){
      if(window.ServerNetAnalytics){window.ServerNetAnalytics.track('configure_product',analyticsParams('configuration_changed'));}
    });
  });
  var orderForm=document.getElementById('co-form');
  if(orderForm){
    orderForm.addEventListener('submit',function(){
      if(window.ServerNetAnalytics){window.ServerNetAnalytics.track('add_to_cart',analyticsParams('configuration_complete'));}
    });
  }
})();
</script>
@endsection
