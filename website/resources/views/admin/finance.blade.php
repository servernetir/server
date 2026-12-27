@extends('admin.layout')
@section('title', __('finance_center.home'))
@section('nav_finance', 'on')
@section('content')
@include('admin.partials.finance-navigation')
@php
  $s = $summary;
  // کمک‌تابع نمایش تومان با جداکنندهٔ فارسی
  $t = fn ($n) => fa_num(number_format((int) $n)).' ت';
  $maxTrend = max(1, collect($trend)->flatMap(fn ($m) => [$m['revenue'], $m['expense']])->max() ?: 1);
  /*
   | ⚠️ نگاشت از `BusinessLedger` می‌آید، نه کپیِ محلی: رباتِ بله هم همین
   | دسته‌ها را نشان می‌دهد و دو نگاشت روزی از هم جدا می‌شوند.
   |
   | 🔴 کامنتِ Blade (`{{-- --}}`) داخلِ `@php` کار نمی‌کند: آن‌جا
   | PHP خالص است و نتیجه‌اش ParseError و ۵۰۰ روی کلِ صفحهٔ مالی بود.
   */
  $catLabels = \App\Services\Finance\BusinessLedger::CATEGORY_LABELS;

  // نامِ نوعِ ردیف. بالا تعریف می‌شود چون دو جا لازم است: جدولِ ردیف‌های اخیر
  // و بخشِ ارزی. دو تعریفِ جدا یعنی روزی یکی‌شان عوض شود و صفحه دو نام بگوید.
  $kindLabel = [
      'capital' => 'سرمایه', 'revenue' => 'درآمد', 'tax_collected' => 'مالیات گرفته',
      'expense' => 'هزینه', 'tax_paid' => 'مالیات داده', 'withdrawal' => 'برداشت',
      'refund' => 'بازگشت وجه',
      'expense_reversal' => 'برگشت هزینه', 'ai_rev_adjust' => 'اصلاح درآمد AI',
      'ai_tax_adjust' => 'اصلاح مالیات AI', 'ai_cost_adjust' => 'اصلاح هزینه AI',
      'hourly_refund' => 'برگشت مصرف ساعتی', 'fx_gain' => 'سود تسعیر تحقق‌یافته',
      'fx_loss' => 'زیان تسعیر تحقق‌یافته', 'fx_gain_rev' => 'برگشت سود تسعیر',
      'fx_loss_rev' => 'برگشت زیان تسعیر', 'identity_refund' => 'برگشت درآمد احراز هویت',
      'id_tax_refund' => 'برگشت مالیات احراز هویت',
  ];
@endphp

@if($errors->any())<div class="ad-note" style="border-color:#ff6b6b;color:#ff6b6b">{{ $errors->first() }}</div>@endif

@unless($ready)
  <div class="ad-note" style="border-color:#fbbf24;color:#fbbf24;line-height:2">
    جدول دفتر مالی هنوز روی این سرور ساخته نشده است. برای فعال شدن داشبورد،
    یک بار <a href="/system/migrate" style="color:#22d3ee">مهاجرت دیتابیس</a> را اجرا کنید.
    تا آن موقع اعداد صفر نمایش داده می‌شوند.
  </div>
@endunless

@if($ready)
  <style>
    #fin-manual .ad-input{display:block;width:100%;min-width:0;box-sizing:border-box;margin-top:5px}
    #fin-manual label{min-width:0}
    #fin-manual [hidden]{display:none}
    #fin-manual summary::marker{color:var(--accent,#0891b2)}
  </style>
  <details id="fin-manual" class="ad-panel" style="margin-bottom:16px" @if(old('kind')) open @endif>
    <summary class="ad-panel-h" style="cursor:pointer;display:list-item;padding:14px 18px">
      <strong>{{ __('finance_center.add_expense') }}</strong> · {{ __('finance_center.manual') }}
    </summary>
    <form method="post" action="{{ route('admin.finance') }}" class="fin-form">
      @csrf
      <input type="hidden" name="entry_key" value="{{ \Illuminate\Support\Str::uuid() }}">
      <div style="display:grid;grid-template-columns:repeat(auto-fit,minmax(min(100%,215px),1fr));gap:14px">
        <label>{{ __('finance_center.kind') }}
          <select name="kind" id="fin-kind" class="ad-input">
            @foreach(['expense','capital','withdrawal','tax_paid'] as $kind)
              <option value="{{ $kind }}" @selected(old('kind','expense') === $kind)>{{ $kindLabel[$kind] }}</option>
            @endforeach
          </select>
        </label>
        <label id="fin-cat-wrap">دستهٔ هزینه
          <select name="category" id="fin-category" class="ad-input">
            @foreach($categories as $c)
              <option value="{{ $c }}" @selected(old('category') === $c)>{{ $catLabels[$c] ?? $c }}</option>
            @endforeach
          </select>
        </label>
        <label>مبلغ (تومان)
          <input type="text" name="amount" id="fin-amount" class="ad-input" dir="ltr" inputmode="numeric" placeholder="۵۰۰٬۰۰۰" value="{{ is_scalar(old('amount')) ? old('amount') : '' }}" required>
        </label>
        <label>تاریخ
          <x-admin-jdate name="occurred_at" class="ad-input" :value="old('occurred_at', now('Asia/Tehran')->toDateString())" />
        </label>
      </div>
      <label>توضیح (اختیاری)
        <input type="text" name="note" class="ad-input" maxlength="255" value="{{ is_string(old('note')) ? old('note') : '' }}" placeholder="مثلاً اجارهٔ سرور، شمارهٔ فاکتور یا شرح پرداخت">
      </label>
      <div style="display:flex;gap:12px;flex-wrap:wrap;align-items:center;justify-content:space-between">
        <a href="{{ route('admin.accounting') }}#new_voucher">{{ __('finance_center.manual_note') }}</a>
        <button type="submit" class="fin-submit" style="margin:0;padding-inline:24px" data-expense="{{ __('finance_center.add_expense') }}" data-manual="{{ __('finance_center.manual') }}">{{ __('finance_center.add_expense') }}</button>
      </div>
    </form>
  </details>
@endif

@include('admin.partials.finance-periods')
@include('admin.partials.cloud-cost-watch')

{{-- ══ بازهٔ زمانی ══ --}}
<div class="ad-toolbar">
  <a class="ad-btn" href="{{ route('admin.accounting', $controls['dates'] ?? []) }}#new_voucher">{{ __('finance_center.record') }}</a>
  <a class="ad-btn" href="{{ route('admin.finance.export', request()->query()) }}">{{ __('finance.export') }}</a>
</div>
<form method="get" action="{{ route('admin.finance') }}" class="fin-filter ad-panel" style="padding:16px;display:flex;flex-wrap:wrap;gap:12px;align-items:end;margin-bottom:16px">
  <label>{{ __('finance.search') }}<input class="ad-input" name="q" value="{{ $filters['q'] ?? '' }}" maxlength="150"></label>
  <label>{{ __('finance.from') }}<x-admin-jdate class="ad-input" name="from" :value="$filters['from'] ?? ''" /></label>
  <label>{{ __('finance.to') }}<x-admin-jdate class="ad-input" name="to" :value="$filters['to'] ?? ''" /></label>
  <label>{{ __('finance.range') }}<select class="ad-input" name="range">@foreach(['all','month','year','custom'] as $r)<option value="{{ $r }}" @selected($range===$r)>{{ __('finance.range_'.$r) }}</option>@endforeach</select></label>
  <label>{{ __('finance.kind') }}<select name="kind" class="ad-input"><option value="">{{ __('finance.all') }}</option>@foreach($kindLabel as $k=>$label)<option value="{{ $k }}" @selected(($filters['kind']??'')===$k)>{{ $label }}</option>@endforeach</select></label>
  <label>{{ __('finance.category') }}<select name="category" class="ad-input"><option value="">{{ __('finance.all') }}</option>@foreach($filterCategories as $c)<option value="{{ $c }}" @selected(($filters['category']??'')===$c)>{{ $catLabels[$c]??$c }}</option>@endforeach</select></label>
  <label>{{ __('finance.currency') }}<select name="currency" class="ad-input"><option value="">{{ __('finance.all') }}</option>@foreach(['IRT','USD','EUR','TRY','USDT','IRR','GBP'] as $c)<option @selected(($filters['currency']??'')===$c)>{{ $c }}</option>@endforeach</select></label>
  <label>{{ __('finance.origin') }}<select name="origin" class="ad-input">@foreach(['all','auto','manual'] as $o)<option value="{{ $o }}" @selected(($filters['origin']??'all')===$o)>{{ __('finance.'.$o) }}</option>@endforeach</select></label>
  <button class="ad-btn" type="submit">{{ __('finance.apply') }}</button><a href="{{ route('admin.finance') }}">{{ __('finance.reset') }}</a>
</form>
<p class="ad-note">{{ __('finance.filtered_note') }}<br>{{ __('finance.report_limits') }}</p>

@if(isset($controls))
  @include('admin.partials.finance-center', ['fc' => $controls])
@else
  <p class="ad-note" role="alert">{{ __('finance_center.unavailable') }}</p>
@endif

<h2 id="ledger">{{ __('finance_center.ledger') }}</h2>
{{-- ══ چهار عدد اصلی ══ --}}
<div class="fin-kpis">
  <div class="fin-kpi">
    <span class="fin-kpi-l">خالص ثبت‌های دفتر</span>
    <b class="fin-kpi-v" style="color:{{ $s['cash'] >= 0 ? '#34d399' : '#ff6b6b' }}">{{ $t($s['cash']) }}</b>
    <small>موجودی بانک نیست؛ شارژ کیف پول و تسویه درگاه نیازمند تطبیق‌اند</small>
  </div>
  <div class="fin-kpi">
    <span class="fin-kpi-l">سود دفتری ثبت‌شده</span>
    <b class="fin-kpi-v" style="color:{{ $s['net_profit'] >= 0 ? '#34d399' : '#ff6b6b' }}">{{ $t($s['net_profit']) }}</b>
    <small>درآمد منهای هزینه · حاشیه {{ fa_num($s['margin']) }}٪</small>
  </div>
  <div class="fin-kpi">
    <span class="fin-kpi-l">بازده سرمایه (ROI)</span>
    <b class="fin-kpi-v" style="color:{{ $s['roi'] >= 0 ? '#22d3ee' : '#ff6b6b' }}">{{ $s['roi']===null?__('finance.undefined'):fa_num($s['roi']).'٪' }}</b>
    <small>سود دوره بر کل آورده ثبت‌شده تا پایان بازه؛ سالانه‌شده نیست</small>
  </div>
  <div class="fin-kpi">
    <span class="fin-kpi-l">مانده ارزش افزوده ثبت‌شده</span>
    <b class="fin-kpi-v" style="color:#fbbf24">{{ $t($s['tax_liability']) }}</b>
    <small>وصول‌شده منهای پرداخت قدیمی؛ بدهی قطعی مالیاتی نیست</small>
  </div>
</div>

<div class="fin-cols">

  {{-- ستون چپ: سود و زیان + سرمایه + مالیات --}}
  <div>
    {{-- صورت سود و زیان --}}
    <div class="ad-panel">
      <div class="ad-panel-h"><h2>سود و زیان</h2></div>
      <table class="fin-pl">
        <tr>
          <td>درآمد فروش</td>
          <td class="fin-num" style="color:#34d399">{{ $t($s['revenue']) }}</td>
          <td class="fin-src">از {{ fa_num($s['revenue_count']) }} پرداخت</td>
        </tr>
        <tr>
          <td>هزینه‌ها</td>
          <td class="fin-num" style="color:#ff6b6b">− {{ $t($s['expense']) }}</td>
          <td class="fin-src">{{ fa_num($s['expense_count']) }} ردیف</td>
        </tr>
        @if(($s['other_income']??0)!==0)<tr><td>{{ __('finance.other_income') }}</td><td class="fin-num">{{ $t($s['other_income']) }}</td><td></td></tr>@endif
        <tr class="fin-total">
          <td>سود خالص</td>
          <td class="fin-num" style="color:{{ $s['net_profit'] >= 0 ? '#34d399' : '#ff6b6b' }}">{{ $t($s['net_profit']) }}</td>
          <td class="fin-src">حاشیه {{ fa_num($s['margin']) }}٪</td>
        </tr>
      </table>

      {{-- تفکیک هزینه --}}
      @if($s['expense'] > 0)
        <div class="fin-cat">
          <div class="fin-cat-h">تفکیک هزینه</div>
          @foreach($s['by_category'] as $cat => $amt)
            @php $pct = round($amt / max(1, $s['expense']) * 100); @endphp
            <div class="fin-cat-row">
              <span>{{ $catLabels[$cat] ?? $cat }}</span>
              <span class="fin-cat-bar"><i style="width:{{ $pct }}%"></i></span>
              <span class="fin-num">{{ $t($amt) }}</span>
            </div>
          @endforeach
        </div>
      @endif

      {{--
        ردیف‌های ارزی — عمداً بیرونِ همهٔ عددهای بالا.

        اعدادِ سود و زیان فقط تومان‌اند، چون تاریخچهٔ نرخِ ارز نداریم و تبدیل
        حدس می‌شود. ولی تا امروز این ردیف‌ها هیچ‌جا دیده نمی‌شدند. این‌جا با
        واحدِ خودشان می‌آیند تا نه با تومان جمع شوند، نه ناپدید.
      --}}
      @if(! empty($s['by_currency']))
        <div class="fin-cat">
          <div class="fin-cat-h">ردیف‌های ارزی — جدا از اعداد بالا</div>
          @foreach($s['by_currency'] as $code => $kinds)
            @foreach($kinds as $kind => $amt)
              <div class="fin-cat-row">
                <span>{{ $kindLabel[$kind] ?? $kind }}</span>
                <span class="fin-cat-bar"></span>
                <span class="fin-num">{{ \App\Services\Finance\AccountingMoney::display($amt,$code) }}</span>
              </div>
            @endforeach
          @endforeach
          <div class="fin-cat-row" style="opacity:.7">
            <span style="font-size:12px">در سود، مالیات و نقدینگی بالا شمرده نشده‌اند — نرخِ تسعیر ثبت نمی‌شود.</span>
          </div>
        </div>
      @endif
    </div>

    {{-- سرمایه --}}
    <div class="ad-panel" style="margin-top:16px">
      <div class="ad-panel-h"><h2>سرمایه</h2></div>
      <table class="fin-pl">
        <tr><td>سرمایه‌گذاری‌شده</td><td class="fin-num" style="color:#8b5cf6">{{ $t($s['capital']) }}</td><td></td></tr>
        <tr><td>برداشت‌شده</td><td class="fin-num">− {{ $t($s['withdrawal']) }}</td><td></td></tr>
        <tr class="fin-total"><td>سرمایهٔ خالص در کسب‌وکار</td><td class="fin-num">{{ $t($s['net_capital']) }}</td><td></td></tr>
      </table>
    </div>

    {{-- مالیات --}}
    <div class="ad-panel" style="margin-top:16px">
      <div class="ad-panel-h"><h2>مالیات ارزش افزوده</h2></div>
      <table class="fin-pl">
        <tr><td>گرفته‌شده از مشتری</td><td class="fin-num" style="color:#fbbf24">{{ $t($s['tax_collected']) }}</td><td class="fin-src">خودکار از فاکتورها</td></tr>
        <tr><td>پرداخت‌شده به دولت</td><td class="fin-num">− {{ $t($s['tax_paid']) }}</td><td></td></tr>
        <tr class="fin-total"><td>بدهی به دولت</td><td class="fin-num" style="color:#fbbf24">{{ $t($s['tax_liability']) }}</td><td></td></tr>
      </table>
      <p style="padding:0 16px 14px;margin:0;font-size:12px;color:var(--dim);line-height:1.9">
        مالیات پول شما نیست؛ از مشتری می‌گیرید و به دولت می‌دهید. برای همین در «سود» نمی‌آید.
      </p>
    </div>
  </div>

  {{-- ستون راست: نمودار + ثبت دستی --}}
  <div>
    {{-- روند ماهانه --}}
    <div class="ad-panel">
      <div class="ad-panel-h"><h2>روند ۶ ماه اخیر</h2></div>
      <div class="fin-chart">
        @foreach($trend as $m)
          <div class="fin-bar-group" title="{{ $m['label'] }} · سود {{ $t($m['profit']) }}">
            <div class="fin-bars">
              <div class="fin-bar rev" style="height:{{ round($m['revenue'] / $maxTrend * 100) }}%"></div>
              <div class="fin-bar exp" style="height:{{ round($m['expense'] / $maxTrend * 100) }}%"></div>
            </div>
            <span class="fin-bar-x">{{ fa_num($m['label']) }}</span>
          </div>
        @endforeach
      </div>
      <div class="fin-legend">
        <span><i style="background:#34d399"></i> درآمد</span>
        <span><i style="background:#ff6b6b"></i> هزینه</span>
      </div>
    </div>


  </div>
</div>

{{-- ══ چرا مشتری‌ها می‌روند ══
     دادهٔ خودِ مشتری در لحظهٔ حذفِ سرور. کدِ پایدار ذخیره می‌شود، پس شمردنی است.
     ⚠️ اگر مهاجرت اجرا نشده باشد $churn خالی است و این بخش کامل غیب می‌شود —
        نه خطا، نه بخشِ نیمه‌کاره. --}}
@if($churn !== [])
  <div class="ad-panel fin-churn" style="margin-top:16px">
    <div class="ad-panel-h">
      <h2>چرا مشتری‌ها سرورشان را حذف می‌کنند</h2>
      <span style="font-size:12px;color:var(--dim)">
        {{ fa_num($churn['answered']) }} پاسخ از {{ fa_num($churn['total']) }} حذف
      </span>
    </div>

    @if($churn['total'] === 0)
      <p style="padding:20px;color:var(--dim)">هنوز هیچ سرویسی حذف نشده است.</p>
    @else
      <div class="fin-cat">
        @if($churn['rows'] === [])
          <div class="fin-cat-h">هیچ‌کس دلیلش را نگفته است. پرسش اختیاری است، پس این خودش یک عدد است نه خطا.</div>
        @else
          <div class="fin-cat-h">درصدها نسبت به پاسخ‌های داده‌شده است، نه کلِ حذف‌ها.</div>
          @foreach($churn['rows'] as $r)
            <div class="fin-cat-row">
              <span>{{ $r['label'] }}</span>
              <div class="fin-cat-bar"><i style="width:{{ $r['pct'] }}%"></i></div>
              <span class="fin-num">{{ fa_num($r['count']) }} · {{ fa_num($r['pct']) }}٪</span>
            </div>
          @endforeach
        @endif

        @if($churn['silent'] > 0)
          <div class="fin-cat-row" style="opacity:.65">
            <span>بی‌پاسخ (دلیلی انتخاب نشد)</span>
            <div class="fin-cat-bar"></div>
            <span class="fin-num">{{ fa_num($churn['silent']) }}</span>
          </div>
        @endif
      </div>

      @if($churn['notes']->isNotEmpty())
        <div class="fin-cat">
          <div class="fin-cat-h">توضیح‌های آزادِ اخیر</div>
          @foreach($churn['notes'] as $n)
            <p style="margin:0 0 8px;font-size:12.5px;line-height:1.8">
              <span style="color:var(--dim)">{{ $n->cancelled_at ? sdate($n->cancelled_at) : '—' }}
                @if($n->terminate_reason) · {{ \App\Models\Service::terminateReasonLabel($n->terminate_reason) }}@endif
                —</span>
              {{ $n->terminate_reason_note }}
            </p>
          @endforeach
        </div>
      @endif
    @endif
  </div>
@endif

{{-- ══ آخرین ردیف‌ها ══ --}}
<div class="ad-panel" style="margin-top:16px">
  <div class="ad-panel-h"><h2>آخرین رویدادها</h2></div>
  @if($recent->isEmpty())
    <p style="padding:20px;color:var(--dim)">هنوز رویدادی ثبت نشده. با «ثبت رویداد مالی» شروع کنید یا منتظر اولین پرداخت مشتری بمانید.</p>
  @else
    <table class="ad-table">
      <thead><tr><th>تاریخ</th><th>نوع</th><th>شرح</th><th>منبع</th><th class="fin-num">مبلغ</th><th></th></tr></thead>
      <tbody>
        @foreach($recent as $e)
          <tr>
            <td dir="ltr">{{ sdate($e->occurred_at) }}</td>
            <td>{{ $kindLabel[$e->kind] ?? $e->kind }}{{ $e->category ? ' · '.($catLabels[$e->category] ?? $e->category) : '' }}</td>
            <td>{{ $e->note ?: '—' }}</td>
            <td>{{ $e->isAuto() ? 'خودکار' : 'دستی' }}</td>
            <td class="fin-num" style="color:{{ $e->direction === 'in' ? '#34d399' : '#ff6b6b' }}">
              {{ $e->direction === 'in' ? '+' : '−' }} {{ \App\Services\Finance\AccountingMoney::display($e->amount, $e->currency_code) }}
            </td>
            <td>
              @unless($e->isAuto())
                <form method="post" action="/admin/finance/{{ $e->id }}/delete" data-confirm="حذف این ردیف؟" data-confirm-danger>
                  @csrf<button type="submit" style="background:none;border:0;color:#ff6b6b;cursor:pointer">حذف</button>
                </form>
              @endunless
            </td>
          </tr>
        @endforeach
      </tbody>
    </table>
  @endif
</div>

@if($recent instanceof \Illuminate\Contracts\Pagination\Paginator)<div style="padding:16px">{{ $recent->links() }}</div>@endif
@include('admin.partials.finance-styles')

<script>
(function () {
  var kind = document.getElementById('fin-kind');
  if (!kind) return;
  var category = document.getElementById('fin-category');
  var submit = kind.form.querySelector('button[type="submit"]');
  function sync() {
    var expense = kind.value === 'expense';
    document.getElementById('fin-cat-wrap').hidden = !expense;
    category.disabled = !expense;
    submit.textContent = expense ? submit.dataset.expense : submit.dataset.manual;
  }
  kind.addEventListener('change', sync);
  sync();

  // Format only valid integers. Never strip signs or decimals. The visible input is submitted as-is.
  var amount = document.getElementById('fin-amount');
  amount.addEventListener('blur', function () {
    var raw = this.value.trim().replace(/[۰-۹٠-٩]/g, function (d) { return d.charCodeAt(0) & 15; });
    if (/^[0-9]{1,13}$/.test(raw)) {
      this.value = Number(raw).toLocaleString('fa-IR');
    }
  });
})();
</script>

@endsection
