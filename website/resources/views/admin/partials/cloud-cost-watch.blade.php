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
    $cwLabels = ['local_only'=>'روشن طبق پنل، نیازمند بررسی مستقیم','running'=>'معلق ولی روشن','advanced'=>'دورهٔ پیش‌رفته بدون تطبیق','short'=>'سررسید زودتر زیرساخت',
      'unverified'=>'دوره نامعلوم','unknown'=>'وضعیت واقعی نامعلوم','stale'=>'رسید کهنه یا ناموجود','inactive'=>'اشتراک غیرفعال',
      'urgent'=>'کنترل فوری تمدید خودکار','review'=>'تأیید کلید تمدید','resumed'=>'روشن با وضعیت محلی خاموش',
      'orphan'=>'مالک نامشخص','hold'=>'تعلیق','closed'=>'بررسی آزادسازی','no_bill'=>'فاقد فاکتور جاری یا پرداختی',
      'overdue'=>'روشن با بدهی سررسیدشده','paid_check'=>'بررسی تحویل با سابقه پرداخت','monitor'=>'پایش ناقص'];
    $moneyWatch = fn ($c) => '€'.number_format($c / 100, 2);
    $cwState = ['running'=>'روشن','off'=>'خاموش','suspended'=>'معلق','active'=>'فعال','unknown'=>'نامعلوم','paid'=>'پرداخت‌شده','unpaid'=>'پرداخت‌نشده'];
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
            <td>@if($cr['customer'])<a href="{{ route('admin.customer',$cr['customer']) }}">#{{ $cr['service'] }}</a>@else ماشین داخلی #{{ $cr['instance'] }} @endif<br>{{ $cr['provider'] }}</td>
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
