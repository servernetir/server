@php
try { $cw = app(\App\Services\Finance\CloudCostWatch::class)->report(); }
catch (\Throwable $e) { $cw = null; report($e); }
@endphp
<section id="cloud-cost-watch" class="ad-panel" dir="rtl" style="padding:18px;margin-block:16px">
  <div style="display:flex;align-items:center;justify-content:space-between;flex-wrap:wrap;gap:12px">
    <strong>کنترل هزینه و مغایرت سرورها</strong>
    <a href="/admin/errors">پایش و هشدارها ←</a>
  </div>
  @if(!$cw)
    <p role="alert">گزارش در دسترس نیست. جمع هزینه نامعلوم است.</p>
  @else
  @php
    $cwLabels = ['address'=>'اختلاف نشانی ماشین و پنل','ownership'=>'تعارض مالکیت یا اتصال قدیمی','local_only'=>'روشن طبق پنل، نیازمند بررسی مستقیم','running'=>'معلق ولی روشن','advanced'=>'دورهٔ پیش‌رفته بدون تطبیق','short'=>'سررسید زودتر زیرساخت',
      'unverified'=>'دوره نامعلوم','unknown'=>'وضعیت واقعی نامعلوم','stale'=>'رسید کهنه یا ناموجود','inactive'=>'اشتراک غیرفعال',
      'urgent'=>'کنترل فوری تمدید خودکار','review'=>'تأیید کلید تمدید','resumed'=>'روشن با وضعیت محلی خاموش',
      'orphan'=>'مالک نامشخص','hold'=>'تعلیق','closed'=>'بررسی آزادسازی','no_bill'=>'فاقد فاکتور جاری یا پرداختی',
      'overdue'=>'روشن با بدهی سررسیدشده','paid_check'=>'بررسی تحویل با سابقه پرداخت','monitor'=>'پایش ناقص'];
    $moneyWatch = fn ($c) => '€'.number_format($c / 100, 2);
    $cwState = ['partial'=>'پرداخت ناقص','cancelled'=>'لغو شده','terminated'=>'خاتمه‌یافته','error'=>'خطا','building'=>'در حال ساخت','deleted'=>'حذف شده','running'=>'روشن','off'=>'خاموش','suspended'=>'معلق','active'=>'فعال','unknown'=>'نامعلوم','paid'=>'پرداخت‌شده','unpaid'=>'پرداخت‌نشده'];
  @endphp
  <p style="font-size:12px;color:var(--muted)">وضعیت جاری {{ fa_num($cw['checked']) }} رکورد زیرساخت، مستقل از بازهٔ دفتر مالی · {{ now('Asia/Tehran')->format('Y-m-d H:i') }} تهران</p>
  <div style="display:grid;grid-template-columns:repeat(auto-fit,minmax(145px,1fr));gap:10px">
    @foreach(['نیازمند بررسی فوری'=>fa_num(collect($cw['rows'])->where('priority',0)->count()),
      'روشن تأییدشده در معرض هزینه'=>fa_num($cw['exposed']),'برآورد روزانه'=>$moneyWatch($cw['monthly']/30),
      'برآورد ۳۰ روزه'=>$moneyWatch($cw['monthly']),'پایش ناقص آروان'=>fa_num(count($cw['monitor']['issues'])).' از '.fa_num($cw['monitor']['checked'])] as $cwName=>$cwValue)
    <div style="background:rgba(60,144,191,.09);border-radius:14px;padding:14px;border-inline-start:3px solid {{ $loop->first ? '#e08b44' : '#309e99' }}">
      <small>{{ $cwName }}</small><strong style="display:block;font-size:21px;margin-top:6px">{{ $cwValue }}</strong>
    </div>
    @endforeach
  </div>
  <p style="font-size:12px">برآورد بر اساس نرخ پایهٔ پلن برای ماشین با روشن‌بودن تأییدشدهٔ معلق، بدهکار یا بدون مالک است. ترافیک و افزونه‌ها لحاظ نشده‌اند. این رقم زیان قطعی نیست. {{ fa_num($cw['missing']) }} مورد بدون نرخ از جمع کنار گذاشته شد.</p>
  <details style="margin-block:14px" id="cloud-internal-cost">
    <summary style="cursor:pointer;font-weight:700">زیرساخت داخلی · {{ fa_num($cw['internal_count']) }} منبع ·
      @if($cw['internal_count'] > $cw['internalMissing'])<bdi>{{ $moneyWatch($cw['internalMonthly']) }}</bdi> در ماه@else نرخ نامعلوم @endif
      · {{ fa_num($cw['internalMissing']) }} بدون برآورد</summary>
    <p style="font-size:12px;color:var(--muted)">برآورد از آخرین موجودی معتبر و نرخ پایه است. موارد بدون نرخ یا رسید معتبر در جمع لحاظ نشده‌اند. خاموشی به‌تنهایی توقف هزینه را تأیید نمی‌کند.</p>
    <div style="overflow:auto;max-height:360px" tabindex="0" aria-label="هزینه‌های داخلی">
      <table style="width:100%;font-size:13px;text-align:right;line-height:1.9" cellpadding="8">
        <thead><tr><th>ماشین</th><th>زیرساخت و شناسه</th><th>نقش</th><th>وضعیت و زمان تهران</th><th>برآورد ماهانه</th></tr></thead>
        <tbody>
        @foreach($cw['internal'] as $ci)
          <tr><td><bdi>{{ $ci['name'] }}</bdi>@if($ci['mismatch'])<br>اختلاف نشانی@endif</td>
          <td><bdi>{{ $ci['provider'] }} · {{ $ci['ref'] }}</bdi></td>
          <td>{{ \App\Models\InfraAsset::ROLES[$ci['role']] ?? $ci['role'] }}</td>
          <td>{{ $cwState[$ci['state']] ?? $ci['state'] }}<br><bdi>{{ $ci['observed']?->copy()->timezone('Asia/Tehran')->format('Y-m-d H:i') ?? '—' }}</bdi></td>
          <td><bdi>{{ $ci['cost'] === null ? 'نامعلوم' : $moneyWatch($ci['cost']) }}</bdi></td></tr>
        @endforeach
        </tbody>
      </table>
    </div>
  </details>
  @if($cw['conflicts'])
    <details style="margin-bottom:14px">
      <summary>مالکیت یا موجودی تأییدنشده · {{ fa_num(count($cw['conflicts'])) }} مورد خارج از جمع</summary>
      @foreach($cw['conflicts'] as $ca)
        <p><bdi>{{ $ca->provider }} · {{ $ca->provider_ref }}</bdi> · {{ $ca->name }} · {{ $ca->service_id ? 'سرویس #'.$ca->service_id : 'بدون سرویس' }} · وضعیت و مالک پیش از اقدام بررسی شود.</p>
      @endforeach
    </details>
  @endif
  <details id="cloud-customer-ledger" style="margin-bottom:16px">
    <summary style="cursor:pointer;font-weight:700">دفتر تطبیق ماشین‌ها و صورتحساب مشتری · {{ fa_num(count($cw['ledger'])) }}</summary>
    <div style="overflow:auto;max-height:460px" tabindex="0" aria-label="دفتر تطبیق">
      <table style="width:100%;min-width:790px;text-align:right;font-size:13px" cellpadding="8">
        <thead><tr><th>سرویس و مالک</th><th>ماشین</th><th>پنل و آخرین مشاهده</th><th>فاکتور</th><th>سررسید مشتری و تأمین‌کننده</th><th>نرخ پایه</th><th>نتیجه</th></tr></thead>
        <tbody>
        @foreach($cw['ledger'] as $cl)
          <tr><td>@if($cl['customer'])<a href="{{ route('admin.customer',$cl['customer']) }}">سرویس #{{ $cl['service'] }} · مشتری #{{ $cl['customer'] }}</a>@else مالک نامشخص @endif
              @if($cl['managed'])<br>مدیریت مالی ماشین@endif</td>
            <td><bdi>{{ $cl['provider'] }} · {{ $cl['ref'] ?? '—' }}</bdi></td>
            <td>{{ $cwState[$cl['state']] ?? $cl['state'] ?? '—' }} · {{ $cwState[$cl['local']] ?? $cl['local'] }}<br>
              @if(isset($cl['receipt']['power'])){{ $cwState[$cl['receipt']['power']] ?? 'نامعلوم' }} · {{ \Illuminate\Support\Carbon::createFromTimestamp($cl['receipt']['at'],'Asia/Tehran')->format('m-d H:i') }}
              @elseif($cl['observed']){{ $cwState[$cl['snapshot']] ?? $cl['snapshot'] }} · {{ $cl['observed']->copy()->timezone('Asia/Tehran')->format('m-d H:i') }}
              @else مشاهده نشده @endif</td>
            <td>@if($cl['bill'])#{{ $cl['bill']->id }} · {{ $cwState[$cl['bill']->status] ?? $cl['bill']->status }}
            @elseif($cl['mode']==='hourly')ساعتی @else — @endif</td>
            <td><bdi>{{ $cl['due'] ?? '—' }}</bdi><br><bdi>{{ $cl['remote'] ?? 'نامعلوم' }}</bdi></td>
            <td>{{ $cl['cost']>0 ? $moneyWatch($cl['cost']) : 'نامعلوم' }}</td>
            <td>{{ $cl['codes'] ? implode(' · ',array_map(fn($v)=>$cwLabels[$v]??$v,$cl['codes'])) : 'بدون هشدار ثبت‌شده' }}</td>
          </tr>
        @endforeach
        </tbody>
      </table>
    </div>
  </details>
  @foreach([0=>'فوری',1=>'نیازمند تطبیق',2=>'تعلیق‌های تحت نظر'] as $cwRank=>$cwTitle)
    @php($cwGroup=collect($cw['rows'])->where('priority',$cwRank))
    @if($cwGroup->isNotEmpty())
    <details @if($cwRank<2) open @endif style="margin-top:12px">
      <summary style="cursor:pointer;font-weight:700">{{ $cwTitle }} · {{ fa_num($cwGroup->count()) }}</summary>
      <div style="overflow:auto;max-height:430px">
      <table style="width:100%;font-size:13px;text-align:right;line-height:1.9" cellpadding="9">
        <thead><tr><th>سرویس</th><th>علت و اقدام</th><th>پنل / مشاهده</th><th>آخرین فاکتور پرداختی یا باز</th><th>سررسید مشتری / زیرساخت</th><th>پایه ماهانه</th></tr></thead>
        <tbody>
        @foreach($cwGroup as $cr)
          @php($cb=$cr['bill'])
          <tr>
            <td>@if($cr['customer'])<a href="{{ route('admin.customer',$cr['customer']) }}">#{{ $cr['service'] }}</a>@else ماشین #{{ $cr['instance'] }} @endif<br>{{ $cr['provider'] }} · <bdi>{{ $cr['ref'] ?? '—' }}</bdi></td>
            <td style="min-width:195px">{{ implode(' · ',array_map(fn($v)=>$cwLabels[$v]??$v,$cr['codes'])) }}
              @if($cr['monitor'])<br><small>{{ $cr['monitor']==='missing_enrollment'?'ثبت هویت و اتصال خصوصی بررسی شود':$cr['monitor'] }}</small>@endif
              @if($cr['risk'])<br><small>پیش از اقدام، مالکیت و رسید پرداخت را تطبیق دهید.</small>@endif
            </td>
            <td>{{ $cwState[$cr['state']]??$cr['state'] }} · {{ $cwState[$cr['local']]??$cr['local'] }}<br>
              {{ $cwState[$cr['receipt']['power']??'unknown']??'نامعلوم' }}
              @if(isset($cr['receipt']['at'])) {{ \Illuminate\Support\Carbon::createFromTimestamp($cr['receipt']['at'],'Asia/Tehran')->format('H:i') }} @endif
            </td>
            <td>@if($cb)#{{ $cb->id }} · {{ $cwState[$cb->status]??$cb->status }}<br><bdi>{{ number_format($cb->paid / (in_array($cb->currency_code,['EUR','USD'],true)?100:1),in_array($cb->currency_code,['EUR','USD'],true)?2:0) }} / {{ number_format($cb->total / (in_array($cb->currency_code,['EUR','USD'],true)?100:1),in_array($cb->currency_code,['EUR','USD'],true)?2:0) }} {{ $cb->currency_code }}</bdi>@else — @endif</td>
            <td><bdi>{{ $cr['due']??'—' }}</bdi><br><bdi>{{ $cr['remote']??'نامعلوم' }}</bdi>
              @if(isset($cr['receipt']['invoice']))<br>صدور احتمالی <bdi>{{ $cr['receipt']['invoice'] }}</bdi>@endif
            </td>
            <td>{{ $cr['cost']>0?$moneyWatch($cr['cost']):'نامعلوم' }}</td>
          </tr>
        @endforeach
        </tbody>
      </table></div>
    </details>
    @endif
  @endforeach
  @endif
</section>
