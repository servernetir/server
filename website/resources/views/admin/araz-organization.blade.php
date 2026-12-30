@extends('admin.layout')
@section('title','سازمان هوشمند آراز')
@section('nav_araz_organization','on')
@section('head')
<style>
#araz-org{--tint:var(--sn-ink,#63ddea);--ok:var(--sn-ok,#65dfb4);--attention:var(--sn-warn,#ffbb82);--blue:#94baff;--violet:#c3a9ff;--rose:#ffa4c3;container:org / inline-size;font-size:14px;line-height:1.85;text-align:start;font-variant-numeric:tabular-nums;color:var(--text);overflow-wrap:anywhere}
[data-theme=light] #araz-org{--blue:#2357ab;--violet:#6844ac;--rose:#a82d63}
#araz-org *{min-width:0}
#araz-org :focus-visible{outline:2px solid var(--tint);outline-offset:3px}
#araz-org :is(a,button,summary,select){cursor:pointer}
#araz-org :is(button,input,textarea,select,.ao-link){font:inherit;font-size:13px;border:1px solid var(--line2);border-radius:11px;min-height:42px;padding:8px 13px;background:var(--surface2);color:var(--text);max-width:100%}
#araz-org :is(button,.ao-link){display:inline-flex;align-items:center;justify-content:center;gap:7px;line-height:1.7;font-weight:600;text-align:center;text-decoration:none}
#araz-org :is(button,.ao-link,select):hover:not(:disabled){border-color:var(--tint)}
#araz-org .primary{background:var(--tint);color:var(--surface2);border-color:var(--tint)}
#araz-org button.primary:hover:not(:disabled){box-shadow:0 0 0 3px var(--sn-tint)}
#araz-org :disabled{opacity:.57;cursor:not-allowed}
#araz-org :is(h2,h3,p,dl,dd,form){margin:0}
#araz-org h2{font-size:18px;line-height:1.7}
#araz-org h3{font-size:17px}
#araz-org :is(.muted,dt,small){color:var(--muted);font-size:12px}
#araz-org :is(.row,.between,.identity){display:flex;align-items:center;flex-wrap:wrap;gap:10px}
#araz-org .between{justify-content:space-between}
#araz-org .identity{flex-wrap:nowrap;gap:13px}
#araz-org .box{background:var(--surface);border:1px solid var(--line2);border-radius:17px;padding:18px}
#araz-org .coordinator{padding:22px;background:radial-gradient(ellipse at 98% 0%,var(--sn-tint),transparent 65%),var(--surface)}
#araz-org .coordinator h2{font-size:21px}
#araz-org .badge{display:inline-flex;align-items:center;gap:6px;border-radius:20px;padding:3px 10px;font-size:12px;font-weight:600;color:var(--state,var(--muted));background:color-mix(in srgb,currentColor 10%,transparent)}
#araz-org .badge:before{content:'';width:6px;height:6px;border-radius:50%;background:currentColor}
#araz-org :is(.accepted,.on){--state:var(--ok)}
#araz-org :is(.revision,.blocked,.rejected,.unknown,.hold){--state:var(--attention)}
#araz-org :is(.running,.queued,.delegated){--state:var(--blue)}
#araz-org .symbol{width:44px;height:44px;color:var(--mark,var(--tint));display:grid;place-items:center;flex:none;border-radius:14px;background:color-mix(in srgb,currentColor 11%,transparent)}
#araz-org .symbol svg{width:24px;height:24px;fill:none;stroke:currentColor;stroke-width:1.7;stroke-linecap:round;stroke-linejoin:round}
#araz-org .coordinator .symbol{width:54px;height:54px;background:#103641;color:#87f4e3}
#araz-org .coordinator svg{width:34px;height:34px}
#araz-org .stats{display:grid;grid-template-columns:repeat(3,minmax(0,1fr));gap:15px;margin-top:20px;border-top:1px solid var(--line2);padding-top:16px}
#araz-org .accounting{padding-top:12px;display:flex;align-items:center;gap:6px 12px;flex-wrap:wrap}
#araz-org .accounting .hold{color:var(--attention)}
#araz-org .accounting a{color:var(--tint);text-underline-offset:4px}
#araz-org .stats dd{font-size:18px;font-size:clamp(18px,2.4cqw,26px);font-weight:700;line-height:1.65}
#araz-org .notice{font-size:13px;padding:12px 16px;margin-bottom:12px;border-inline-start:3px solid var(--tint);border-radius:10px;background:var(--sn-tint)}
#araz-org .heading{margin:26px 0 13px;scroll-margin-top:78px}
#araz-org .brief{display:grid;grid-template-columns:minmax(0,2fr) minmax(215px,1fr);align-items:end;gap:16px}
#araz-org #ao-privacy{grid-column:1/-1}
#araz-org .brief textarea{display:block;width:100%;margin-top:7px;resize:vertical;min-height:106px;unicode-bidi:plaintext}
#araz-org .brief select,#araz-org .brief button{width:100%;display:block;margin-top:7px}
#araz-org .brief button{min-height:52px}
#araz-org .grid{display:grid;grid-template-columns:repeat(auto-fit,minmax(min(100%,308px),1fr));gap:13px;align-items:start}
#araz-org .manager:is(.support,.seo){--mark:var(--ok)}
#araz-org .manager:is(.media,.infra){--mark:var(--violet)}
#araz-org .manager:is(.finance,.product){--mark:var(--blue)}
#araz-org .manager.social{--mark:var(--rose)}
#araz-org .manager .identity{flex:1}
#araz-org .numbers{display:grid;grid-template-columns:repeat(3,1fr);gap:8px;margin:17px 0 12px;padding:12px 10px;background:var(--surface2);border-radius:12px;text-align:center}
#araz-org .numbers div+div{border-inline-start:1px solid var(--line2)}
#araz-org .numbers dd{font-size:17px;font-weight:bold}
#araz-org .model{display:flex;align-items:baseline;gap:7px;font-size:13px}
#araz-org .model bdi{font:500 13px/1.65 system-ui,sans-serif}
#araz-org summary{display:flex;align-items:center;justify-content:space-between;gap:12px;list-style:none;padding:11px 0;font-size:13px}
#araz-org summary::-webkit-details-marker{display:none}
#araz-org summary:after{content:'';width:7px;height:7px;flex:none;border-inline-end:2px solid var(--muted);border-bottom:2px solid var(--muted);transform:rotate(-45deg);margin:0 2px}
#araz-org details[open]>summary:after{transform:rotate(135deg)}
#araz-org summary:hover,#araz-org .manager summary{color:var(--tint)}
#araz-org .controls{border-top:1px solid var(--line);padding-top:12px}
#araz-org .info{display:grid;grid-template-columns:auto minmax(0,1fr);gap:9px 16px;margin:3px 0 15px;font-size:13px}
#araz-org .schedule{background:var(--surface2);border-radius:11px;padding:12px;margin:12px 0}
#araz-org .schedule select{flex:auto}
#araz-org .filter{margin-bottom:13px}
#araz-org .filter select{flex:1 1 160px}
#araz-org .log{padding:0 17px}
#araz-org .log details+details{border-top:1px solid var(--line2)}
#araz-org .log summary{padding:15px 0}
#araz-org .event{display:grid;flex:1;align-items:center;grid-template-columns:minmax(115px,.8fr) minmax(0,3fr) minmax(140px,auto);gap:12px}
#araz-org .event .topic{display:-webkit-box;-webkit-line-clamp:2;-webkit-box-orient:vertical;overflow:hidden;white-space:pre-line}
#araz-org .log details[open] .topic{display:block}
#araz-org .event .stamp{font-size:12px;text-align:end;color:var(--muted)}
#araz-org .result{padding:15px;border-radius:12px;margin-bottom:12px;background:var(--surface2)}
#araz-org .result p{margin-top:5px;white-space:pre-wrap;unicode-bidi:plaintext}
#araz-org .result b{color:var(--tint)}
#araz-org .feed{margin-top:8px;padding:10px 0;border-top:1px solid var(--line);font-size:12px}
#araz-org .feed p{margin-top:5px}
#araz-org .attribution{margin-top:16px;text-align:end}
#araz-org .feedback{margin-bottom:15px}
#araz-org .empty{text-align:center;padding:25px 12px;color:var(--muted)}
@container org (max-width:860px){
 #araz-org .stats{grid-template-columns:repeat(3,minmax(0,1fr))}
 #araz-org .event{grid-template-columns:1fr auto}
 #araz-org .event .topic{grid-column:1/-1;grid-row:2}
}
@container org (max-width:620px){
 #araz-org .box{padding:14px}
 #araz-org .brief{grid-template-columns:1fr}
 #araz-org .coordinator h2{font-size:18px}
 #araz-org .coordinator .symbol{height:42px;width:42px}
 #araz-org .stats{grid-template-columns:1fr 1fr}
 #araz-org .stats div:last-child{grid-column:1/-1}
 #araz-org .event{display:flex;flex-direction:column;align-items:start;gap:5px}
 #araz-org .log summary{align-items:flex-start;flex-wrap:wrap}
 #araz-org .log summary:after{margin-top:10px}
 #araz-org .log .event{flex-basis:100%;order:1}
 #araz-org .log{padding:0 14px}
 #araz-org .info{gap:8px 10px}
 #araz-org :is(input,textarea,select){font-size:16px}
}
</style>
@endsection

@section('content')
@php
    $postUrl = route('admin.araz-org.action');
    $orgUrl = route('admin.araz-org');
    $enabledCount = count(array_filter($roles, fn ($role) => $role['enabled']));
    $canDispatch = $active && $enabledCount > 0;
    $number = static fn ($value, $precision = 0) => $value === null ? '—' : fa_num(number_format($value, $precision, '٫', '٬'));
    $frequencies = [6=>'هر ۶ ساعت',12=>'هر ۱۲ ساعت',24=>'روزانه',48=>'هر دو روز',168=>'هفتگی'];
    $labels = [
        'queued'=>'در صف', 'running'=>'در حال بررسی', 'delegated'=>'واگذار شده', 'revision'=>'نیازمند اصلاح', 'accepted'=>'پذیرفته‌شده',
        'blocked'=>'متوقف در اجرا', 'rejected'=>'ردشده', 'cancelled'=>'لغوشده', 'unknown'=>'نتیجه نامعلوم',
    ];
    $trendLabels = ['current'=>'به‌روز', 'stale'=>'قدیمی', 'unavailable'=>'در دسترس نیست', 'undated_verify_original'=>'بدون تاریخ، نیازمند بررسی اصل خبر'];
    $brainLabels = ['none'=>'ثبت نشده', 'pending'=>'در انتظار ثبت', 'written'=>'ثبت شده'];
    $symbols = [
        'renewals'=>'M3 11a9 9 0 0 1 16-5l2 3m0-5v5h-5M21 13a9 9 0 0 1-16 5l-2-3m0 5v-5h5M12 7v5l3 2',
        'seo'=>'M3 11a8 8 0 1 0 16 0 8 8 0 1 0-16 0M17 17l5 5M7 14l3-4 2 2 3-4',
        'support'=>'M3 15v-3a9 9 0 1 1 18 0v4a5 5 0 0 1-5 5h-4M3 12h4v6H5a2 2 0 0 1-2-2zM21 12h-4v6h3',
        'finance'=>'M3 20h18M5 16v-4m6 4V9m6 7V6M3 8l7-3 3 1 6-4',
        'infra'=>'M12 2l8 3v6q0 7-8 11-8-4-8-11V5zM8 12l3 3 5-6',
        'social'=>'M3 10v4h5l11 5V5L8 10zM8 10v4l2 6H6l-2-6M22 10v4',
        'media'=>'M11 4a9 9 0 1 0 9 9h-9zM15 2v7h7a8 8 0 0 0-7-7zM8 9v.1M6 13v.1M9 17v.1',
        'product'=>'M12 2l9 5v10l-9 5-9-5V7zM3 7l9 5 9-5M12 12v10M7.5 4.5l9 5',
    ];
    $roleFilter = request()->query('manager');
    $stateFilter = request()->query('status');
    if (!is_string($roleFilter) || ($roleFilter !== 'auto' && !isset($roles[$roleFilter]))) $roleFilter = '';
    if (!is_string($stateFilter) || !isset($labels[$stateFilter])) $stateFilter = '';
    $visibleJobs = array_filter($jobs, fn ($job) =>
        (!$roleFilter || $job['role'] === $roleFilter) && (!$stateFilter || $job['state'] === $stateFilter)
    );
@endphp
<div id="araz-org" lang="fa" dir="rtl">
    @if(session('org_status'))
        <p class="notice" role="status">{{ session('org_status') }}</p>
    @endif
    <section class="coordinator box" aria-labelledby="ao-lead">
        <div class="between">
            <div class="identity">
                <span class="symbol" aria-hidden="true">
                    <svg viewBox="0 0 36 36"><path d="M18 10v7m-12 6v-6h24v6M18 17v6"/>
                        <circle cx="18" cy="7" r="3.5"/><circle cx="6" cy="27" r="3.5"/><circle cx="18" cy="27" r="3.5"/><circle cx="30" cy="27" r="3.5"/>
                    </svg>
                </span>
                <div>
                    <div class="row"><h2 id="ao-lead">آراز، مدیر اجرایی</h2>
                        <span class="badge {{ $active ? 'on' : 'hold' }}">{{ $active ? 'واگذاری فعال' : 'واگذاری متوقف' }}</span>
                    </div>
                    <p class="muted">آخرین بررسی صف &nbsp; <bdi dir="ltr">{{ $lastTick ?? 'هنوز ثبت نشده' }}</bdi></p>
                    <p class="muted">آخرین ارتباط با هرمس و صف حافظه <bdi dir="ltr">{{ $lastBridge ?? 'هنوز ثبت نشده' }}</bdi> · آمار ۳۰ روز اخیر</p>
                </div>
            </div>
            <div class="row">
                <a class="ao-link primary" href="{{ route('admin.araz-org',['marketing'=>1]) }}">بازاریابی و تأیید پست‌ها</a>
                <a class="ao-link" href="#araz-chat">گفت‌وگو با آراز</a>
                <a class="ao-link" href="#araz-queue">وضعیت تیم و موانع</a>
                <a class="ao-link" href="#ao-jobs">سوابق مأموریت‌ها</a>
                <form method="post" action="{{ $postUrl }}">
                    @csrf
                    <input type="hidden" name="action" value="{{ $active ? 'pause' : 'start' }}">
                    <button type="submit">{{ $active ? 'توقف واگذاری‌ها' : 'شروع واگذاری‌ها' }}</button>
                </form>
            </div>
        </div>
        <dl class="stats">
            <div><dt>مدیران فعال در تنظیمات</dt><dd>{{ $number($enabledCount) }} <small>از {{ $number(count($roles)) }}</small></dd></div>
            <div><dt>در دست پیگیری</dt><dd><a href="#araz-queue" data-araz-open>{{ $number($desk['flow']['open']) }}</a> <small>پرونده</small></dd></div>
            <div><dt>در حال اجرا</dt><dd data-araz-progress>{{ $number($desk['flow']['running']) }}</dd></div>
            <div><dt>گزارش نهایی پذیرفته‌شده</dt><dd>{{ $number($desk['flow']['reports']) }}</dd></div>
            <div><dt>توکن‌های ثبت‌شده</dt><dd>{{ $number($usage['tokens'] ?? $totalTokens) }}</dd></div>
            <div><dt>هزینهٔ ثبت‌شده به تومان</dt><dd>{{ $number($usage['cost_irt'] ?? $totalCost) }}</dd></div>
        </dl>
        @isset($usage)
            <div class="accounting">
                <small>۳۰ روز اخیر · هزینهٔ {{ $number($usage['known_cost']) }} از {{ $number($usage['calls']) }} فراخوانی ثبت شده است.</small>
                @if($usage['missing_cost'] || $usage['missing_tokens'])
                    <small class="hold">جمع نهایی کامل نیست. {{ $number($usage['missing_cost']) }} هزینه و {{ $number($usage['missing_tokens']) }} شمارش توکن هنوز نامشخص است.</small>
                    <a href="{{ route('admin.araz-org', ['status'=>'unknown']) }}#ao-jobs">بررسی نتایج نامعلوم</a>
                @endif
            </div>
        @endisset
    </section>

    @include('admin.araz-chat',['desk'=>$desk,'fragment'=>false])
    <details class="box"><summary>واگذاری مستقیم به یک مدیر</summary>
    <section aria-labelledby="ao-new">
        <h2 class="heading" id="ao-new">مأموریت جدید</h2>
        @if(!$canDispatch)
            <p class="notice">{{ !$active ? 'برای سپردن کار، واگذاری‌ها را شروع کنید.' : 'برای سپردن کار، دست‌کم یک مدیر را فعال کنید.' }}</p>
        @endif
        <form class="box brief" method="post" action="{{ $postUrl }}">
            @csrf
            <input type="hidden" name="action" value="dispatch">
            <input type="hidden" name="request_id" value="{{ \Illuminate\Support\Str::uuid() }}">
            <div>
                <label for="ao-brief">هدف و نتیجهٔ مورد انتظار <small>· تا ۸۰۰ نویسه</small></label>
                <textarea id="ao-brief" name="brief" rows="3" maxlength="800" required aria-describedby="ao-privacy" @disabled(!$canDispatch)
                    placeholder="مثلاً برای افزایش فروش سرور آلمان، سه پیشنهاد با روش سنجش اثر هر کدام بده."></textarea>
            </div>
            <div>
                <label for="ao-role">مسئول مأموریت</label>
                <select id="ao-role" name="role" @disabled(!$canDispatch)>
                    <option value="auto">انتخاب مدیر توسط آراز</option>
                    @foreach($roles as $key => $r)
                        <option value="{{ $key }}" @disabled(!$r['enabled'])>{{ $r['name'] }} · {{ $r['title'] }}{{ $r['enabled'] ? '' : ' (متوقف)' }}</option>
                    @endforeach
                </select>
                <button class="primary" type="submit" @disabled(!$canDispatch)>سپردن کار به آراز</button>
            </div>
            <div class="muted" id="ao-privacy">
                پردازش ممکن است در مدل بیرونی انجام شود. فقط متن بی‌نام و بدون اطلاعات محرمانه، رمز یا مشخصات مشتری وارد کنید.
                آراز پیشنهاد مدیر را بازبینی می‌کند. پذیرش گزارش به‌تنهایی تغییری در سرویس‌ها ایجاد نمی‌کند.
            </div>
        </form>
    </section>

    </details>
    <section aria-labelledby="ao-team">
        <div class="between heading">
            <div>
                <h2 id="ao-team">مدیران تخصصی</h2>
                <p class="muted">آخرین بررسی منابع و بنچمارک‌ها &nbsp; <bdi dir="ltr">{{ $lastRefresh ?? 'هنوز ثبت نشده' }}</bdi></p>
            </div>
            <form method="post" action="{{ $postUrl }}">
                @csrf
                <input type="hidden" name="action" value="refresh">
                <button type="submit">درخواست به‌روزرسانی منابع</button>
            </form>
        </div>
        <div class="grid">
            @foreach($roles as $key => $r)
                <article class="manager box {{ $key }}" aria-labelledby="ao-{{ $key }}">
                    <div class="between">
                        <div class="identity">
                            <span class="symbol" aria-hidden="true"><svg viewBox="0 0 24 24"><path d="{{ $symbols[$key] ?? $symbols['product'] }}"/></svg></span>
                            <div><h3 id="ao-{{ $key }}">{{ $r['name'] }}</h3><div class="muted">{{ $r['title'] }}</div></div>
                        </div>
                        <span class="badge {{ !$r['enabled'] ? '' : ($active && empty($r['held']) ? 'on' : 'hold') }}">
                            {{ !$r['enabled'] ? 'غیرفعال' : (!$active ? 'توقف سراسری' : (!empty($r['held']) ? 'توقف نوبت خودکار' : 'فعال')) }}
                        </span>
                    </div>
                    <dl class="numbers">
                        <div><dt>پردازش صف مدیر</dt><dd>{{ $number($r['pending']) }}</dd></div>
                        <div><dt>تحویل</dt><dd>{{ $number($r['done']) }}</dd></div>
                        <div><dt>میانگین از ۱۰</dt><dd>{{ $number($r['mean'], 1) }}</dd></div>
                    </dl>
                    <div class="model"><small>مدل</small><bdi>{{ $r['model'] ?: 'هنوز انتخاب نشده' }}</bdi></div>
                    @if(!empty($r['held']))
                        <p class="feed"><a href="{{ route('admin.araz-org', ['manager'=>$key, 'status'=>'unknown']) }}#ao-jobs">بررسی مصرف نامعلوم</a> · درخواست قبلی تکرار نمی‌شود.</p>
                    @elseif($active && $r['enabled'] && !empty($r['due']))
                        <p class="muted">گزارش دوره‌ای بعد به وقت تهران <bdi dir="ltr">{{ \Illuminate\Support\Carbon::createFromTimestamp($r['due'],'Asia/Tehran')->format('Y-m-d H:i') }}</bdi></p>
                    @endif
                    @if($key==='finance')
                        <div id="ao-ledger" class="feed">
                            <a class="ao-link" href="{{ route('admin.araz-org', ['profit'=>30]) }}#ao-ledger">سود و زیان ۳۰ روز کامل گذشته</a>
                            @if($showProfit)
                                @if($ledger)
                                    <p class="muted">از <bdi>{{ $ledger['from'] }}</bdi> تا <bdi>{{ $ledger['to'] }}</bdi> به وقت تهران، مبالغ دفتر به تومان</p>
                                    <dl class="info">
                                        @foreach(['revenue'=>'درآمد پس از برگشت','other_income'=>'سایر درآمدها','expense'=>'هزینه','net_profit'=>'سود یا زیان ثبت‌شده'] as $field=>$caption)
                                            <dt>{{ $caption }}</dt><dd><bdi dir="ltr">{{ $number($ledger[$field]) }}</bdi></dd>
                                        @endforeach
                                    </dl>
                                    @if($ledger['unconverted'])
                                        <p class="badge hold">ثبت‌های ارزی این بازه در جمع تومانی نیامده‌اند.</p>
                                    @endif
                                    <p class="muted">فقط اسناد ثبت‌شده در دفتر مبنا هستند. مبلغ مالیات قطعی و جریان نقدی جداگانه بررسی می‌شوند.</p>
                                @else
                                    <p class="muted">اطلاعات کافی برای محاسبهٔ سود و زیان در دسترس نیست.</p>
                                @endif
                            @endif
                        </div>
                    @endif
                    <details>
                        <summary>تخصص و تنظیمات · {{ $frequencies[$r['interval']] ?? 'بدون برنامه' }}</summary>
                        <dl class="info">
                            <dt>تخصص</dt><dd>{{ $r['expertise'] }}</dd>
                            <dt>مأموریت</dt><dd>{{ $r['mission'] }}</dd>
                            <dt>معیار موفقیت</dt><dd>{{ $r['kpi'] }}</dd>
                            <dt>مبنای انتخاب مدل</dt><dd><bdi>{{ $r['source'] ?: 'نامشخص' }}</bdi></dd>
                            <dt>تاریخ مبنا</dt><dd><bdi dir="ltr">{{ $r['as_of'] ?: 'نامشخص' }}</bdi></dd>
                            <dt>مصرف ثبت‌شده</dt><dd>{{ $number($r['tokens']) }} توکن</dd>
                            <dt>هزینه به تومان</dt><dd>{{ $number($r['cost_irt']) }}</dd>
                        </dl>
                        <div class="feed">
                            <b>تمرین بعدی</b>
                            <p>{{ $r['coaching']['practice'] }}</p>
                            @foreach(['owner_endorsed_lessons'=>'تأیید شما و آراز','reviewed_lessons'=>'انتخاب آراز'] as $group=>$source)
                                @foreach($r['coaching'][$group] as $lesson)
                                    <p><small>{{ $source }} · {{ $number($lesson['age_days']) }} روز پیش</small><br>{{ $lesson['practice'] }}</p>
                                @endforeach
                            @endforeach
                            @foreach($r['coaching']['corrections'] as $tip)
                                <p><small>برای اصلاح</small><br>{{ $tip }}</p>
                            @endforeach
                        </div>
                        @if(!empty($r['trends']))
                            <b>پایش منابع تخصصی</b>
                            @foreach($r['trends'] as $feed)
                                <div class="feed">
                                    <div class="between">
                                        <bdi dir="ltr">{{ parse_url($feed['source'], PHP_URL_HOST) }}</bdi>
                                        <span class="badge {{ $feed['state'] === 'current' ? 'on' : 'hold' }}">{{ $trendLabels[$feed['state']] ?? 'نامشخص' }}</span>
                                    </div>
                                    <small>آخرین دریافت &nbsp; <bdi dir="ltr">{{ $feed['checked_at'] ?? '—' }}</bdi></small>
                                    @if($key==='finance' && ($feed['via']??null)==='hermes')
                                        <small> · دریافت از ایران با هرمس</small>
                                    @endif
                                    @foreach($feed['items'] as $item)
                                        <p dir="auto">{{ $item['title'] }} <small dir="ltr">{{ $item['published_at'] ?? '' }}</small>
                                        @if($key==='finance' && is_string($item['article']??null) && preg_match('/^[1-9][0-9]{0,8}$/D',$item['article']))
                                            <a href="https://www.intamedia.ir/news/articleType/ArticleView/ID/{{ $item['article'] }}" rel="noreferrer noopener" target="_blank">اصل خبر</a>
                                        @endif
                                        </p>
                                    @endforeach
                                </div>
                            @endforeach
                        @endif
                        <form class="schedule" method="post" action="{{ $postUrl }}">
                            @csrf
                            <input type="hidden" name="action" value="schedule">
                            <input type="hidden" name="role" value="{{ $key }}">
                            <label for="interval-{{ $key }}">فاصلهٔ مأموریت‌های دوره‌ای {{ $r['name'] }}</label>
                            <div class="row">
                                <select id="interval-{{ $key }}" name="interval">
                                    @foreach($frequencies as $hours => $frequency)
                                        <option value="{{ $hours }}" @selected((int)$r['interval'] === $hours)>{{ $frequency }}</option>
                                    @endforeach
                                </select>
                                <button type="submit" aria-label="ذخیرهٔ برنامهٔ {{ $r['name'] }}">ذخیره</button>
                            </div>
                        </form>
                    </details>
                    <div class="controls between">
                        <a class="ao-link" href="{{ route('admin.araz-org', ['manager'=>$key]) }}#ao-jobs">گزارش‌های {{ $r['name'] }}</a>
                        <form method="post" action="{{ $postUrl }}">
                            @csrf
                            <input type="hidden" name="role" value="{{ $key }}">
                            <input type="hidden" name="action" value="{{ $r['enabled'] ? 'disable' : 'enable' }}">
                            <button type="submit" aria-label="{{ $r['enabled'] ? 'توقف' : 'فعال‌سازی' }} {{ $r['name'] }}">
                                {{ $r['enabled'] ? 'توقف مدیر' : 'فعال‌سازی' }}
                            </button>
                        </form>
                    </div>
                </article>
            @endforeach
        </div>
    </section>

    <section aria-labelledby="ao-jobs-title">
        <div class="between heading" id="ao-jobs">
            <div>
                <h2 id="ao-jobs-title">مأموریت‌های اخیر</h2>
                <p class="muted">{{ $number(count($visibleJobs)) }} مورد از {{ $number(count($jobs)) }} مأموریت اخیر · هر ردیف را برای دیدن گزارش و نظر آراز باز کنید.</p>
            </div>
            <a class="ao-link" href="{{ route('admin.araz-org', ['manager'=>$roleFilter,'status'=>$stateFilter]) }}#ao-jobs">تازه‌سازی وضعیت</a>
        </div>
        <form class="row filter" method="get" action="{{ $orgUrl }}#ao-jobs">
            <select name="manager" aria-label="فیلتر مدیر">
                <option value="">همهٔ مدیران</option>
                <option value="auto" @selected($roleFilter === 'auto')>آراز · واگذاری</option>
                @foreach($roles as $key => $r)
                    <option value="{{ $key }}" @selected($roleFilter === $key)>{{ $r['name'] }} · {{ $r['title'] }}</option>
                @endforeach
            </select>
            <select name="status" aria-label="فیلتر وضعیت">
                <option value="">همهٔ وضعیت‌ها</option>
                @foreach($labels as $key => $label)
                    <option value="{{ $key }}" @selected($stateFilter === $key)>{{ $label }}</option>
                @endforeach
            </select>
            <button type="submit">اعمال فیلتر</button>
            @if($roleFilter || $stateFilter)
                <a class="ao-link" href="{{ $orgUrl }}#ao-jobs">حذف فیلتر</a>
            @endif
        </form>
        <div class="log box">
            @forelse($visibleJobs as $job)
                @php
                    $state = isset($labels[$job['state']]) ? $job['state'] : 'unknown';
                    $managerName = $job['role'] === 'auto' ? 'آراز · واگذاری' : ($roles[$job['role']]['name'] ?? 'نامشخص');
                    $ownerScore = $job['owner_score'] ?? null;
                @endphp
                <details>
                    <summary>
                        <span class="badge {{ $state }}">{{ $labels[$state] }}</span>
                        <span class="event">
                            <strong>{{ $managerName }}</strong>
                            <span class="topic" dir="auto">{{ $job['brief'] }}</span>
                            <span class="stamp"><bdi dir="ltr">{{ $job['created'] }}</bdi></span>
                        </span>
                    </summary>
                    <dl class="info">
                        <dt>شناسه</dt><dd><bdi dir="ltr">{{ $job['id'] }}</bdi></dd>
                        @if(!empty($job['parent']))
                            <dt>مأموریت اصلی</dt><dd><bdi dir="ltr">{{ $job['parent'] }}</bdi></dd>
                        @endif
                        <dt>مدل اجرا</dt><dd><bdi>{{ $job['model'] ?: '—' }}</bdi></dd>
                        @if($state==='unknown')
                            <dt>تطبیق مصرف</dt><dd>{{ !empty($job['lookup_available']) ? 'شناسهٔ پیگیری نزد سامانه محفوظ است.' : 'شناسهٔ پیگیری در دسترس نیست.' }} ارقام زیر فقط مصرف ثبت‌شده را نشان می‌دهند.</dd>
                        @endif
                        <dt>مصرف توکن</dt><dd>{{ $number($job['tokens']) }}</dd>
                        <dt>هزینه به تومان</dt><dd>{{ $number($job['cost_irt']) }}</dd>
                        <dt>امتیاز آراز از ۱۰</dt><dd>{{ $number($job['score'], 1) }}</dd>
                        <dt>ثبت در Brain</dt><dd>{{ $brainLabels[$job['brain']] ?? 'نامشخص' }}</dd>
                        @foreach($teams[$job['id']] ?? [] as $child)
                            <dt>{{ $child['name'] }}</dt><dd>{{ $labels[$child['state']] ?? 'نامشخص' }} · {{ $number($child['score'],1) }}</dd>
                        @endforeach
                        @foreach($job['assessments'] ?? [] as $turn)
                            <dt>ارزیابی {{ $number($loop->iteration) }}</dt>
                            <dd>{{ $number($turn['score'],1) }} از ۱۰ · {{ $labels[$turn['state']] ?? 'نامشخص' }}
                                @if($turn['repeated']) · پاسخ تکراری @endif
                                <br><small>{{ $number($turn['owner_lessons']) }} روش با تأیید شما و {{ $number($turn['reviewed_lessons']) }} روش از بازبینی آراز در اختیار مدیر بود.</small>
                                @foreach($turn['gaps'] as $gap)
                                    <br>{{ \App\Services\ArazOrg\Board::CORRECTIONS[$gap] ?? '' }}
                                @endforeach
                            </dd>
                        @endforeach
                    </dl>
                    @if($job['answer'])
                        <div class="result"><b>{{ $job['role'] === 'auto' ? 'جمع‌بندی آراز' : 'گزارش '.$managerName }}</b><p dir="auto">{{ $job['answer'] }}</p></div>
                    @endif
                    @if($job['review'])
                        <div class="result"><b>بازبینی آراز</b><p dir="auto">{{ $job['review'] }}</p></div>
                    @endif
                    @if(in_array($state, ['queued','revision'], true))
                        <form class="feedback" method="post" action="{{ $postUrl }}">
                            @csrf
                            <input type="hidden" name="action" value="cancel">
                            <input type="hidden" name="id" value="{{ $job['id'] }}">
                            <button type="submit">لغو این مأموریت</button>
                        </form>
                    @elseif($state === 'unknown' && empty($job['reconciled']))
                        <form class="feedback" method="post" action="{{ $postUrl }}">
                            @csrf
                            <input type="hidden" name="action" value="reconcile">
                            <input type="hidden" name="id" value="{{ $job['id'] }}">
                            <button type="submit">بررسی کردم، فقط نوبت‌های تازه ادامه پیدا کنند</button>
                        </form>
                    @elseif(!empty($job['reconciled']))
                        <p>ادامهٔ نوبت‌های تازه تأیید شده است. نتیجهٔ قبلی همچنان نامعلوم است و تکرار نمی‌شود.</p>
                    @elseif($state === 'accepted')
                        <form class="row feedback" method="post" action="{{ $postUrl }}">
                            @csrf
                            <input type="hidden" name="action" value="review">
                            <input type="hidden" name="id" value="{{ $job['id'] }}">
                            <label for="rating-{{ $loop->index }}">امتیاز شما به این گزارش</label>
                            <select id="rating-{{ $loop->index }}" name="score" required>
                                <option value="">از ۱۰</option>
                                @foreach(range(10,0) as $score)
                                    <option value="{{ $score }}" @selected($ownerScore !== null && (int)$ownerScore === $score)>{{ $number($score) }}</option>
                                @endforeach
                            </select>
                            <button type="submit">{{ $ownerScore === null ? 'ثبت امتیاز' : 'تغییر امتیاز' }}</button>
                        </form>
                    @endif
                </details>
            @empty
                <p class="empty">{{ $roleFilter || $stateFilter ? 'با این فیلتر مأموریتی پیدا نشد.' : 'هنوز مأموریتی ثبت نشده است.' }}</p>
            @endforelse
        </div>
    </section>
    <p class="muted attribution" lang="en" dir="ltr">Source: Artificial Analysis (artificialanalysis.ai) via OpenRouter (openrouter.ai/rankings).</p>
</div>
@endsection
