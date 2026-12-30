@extends('admin.layout')
@section('title','بازاریابی و تبلیغات آراز')
@section('nav_araz_organization','on')
@section('head')
<style>
#sn-marketing{display:grid;grid-template-columns:minmax(0,1fr);gap:16px;--mk:var(--sn-ink,#57e6d3);--f:var(--text);--br:var(--line2);--sub:var(--muted);container:marketing/inline-size;color:var(--f);text-align:start;font-size:14px;line-height:1.9;overflow-wrap:anywhere}
#sn-marketing *{min-width:0;box-sizing:border-box}
#sn-marketing :is(h2,h3,p,form,figure,dl,dd){margin:0}
#sn-marketing h2{font-size:21px;line-height:1.65}
#sn-marketing h3{font-size:16px;line-height:1.8}
#sn-marketing :is(.sm,small,time){font-size:12px;color:var(--sub)}
#sn-marketing .rowm{display:flex;gap:10px;align-items:center;flex-wrap:wrap}
#sn-marketing .between{justify-content:space-between}
#sn-marketing :is(a,button,summary,select){cursor:pointer}
#sn-marketing :focus-visible{outline:2px solid var(--mk);outline-offset:3px}
#sn-marketing :is(button,input,textarea,select,.btnm){font:inherit;font-size:13px;border:1px solid var(--br);background:var(--surface2);color:var(--f);border-radius:11px;padding:8px 12px;min-height:42px;max-width:100%}
#sn-marketing :is(input:not([type=checkbox]),textarea,select){width:100%;margin-top:4px}
#sn-marketing textarea{resize:vertical;min-height:82px}
#sn-marketing :is(button,.btnm){display:inline-flex;justify-content:center;align-items:center;text-align:center;text-decoration:none;font-weight:bold}
#sn-marketing .go{color:var(--surface);background:var(--mk);border-color:var(--mk)}
#sn-marketing :is(a,button,summary):hover{border-color:var(--mk)}
#sn-marketing .danger{color:var(--sn-danger,#f78d8d)}
#sn-marketing a{color:var(--mk);text-decoration:none}
#sn-marketing .group{display:grid;grid-template-columns:repeat(2,minmax(0,1fr));gap:13px;align-items:start}
#sn-marketing .cols{grid-template-columns:minmax(0,1.15fr) minmax(0,1fr)}
#sn-marketing .boxm{background:var(--surface);border:1px solid var(--br);border-radius:18px;padding:18px}
#sn-marketing .stack{display:grid;grid-template-columns:minmax(0,1fr);gap:13px;align-content:start}
#sn-marketing .flag{display:inline-flex;gap:6px;align-items:center;border-radius:20px;padding:3px 11px;background:color-mix(in srgb,currentColor 10%,transparent);font-size:12px;font-weight:600;color:var(--sub)}
#sn-marketing .flag:is(.approved,.done){color:var(--sn-ok,#40c79d)}
#sn-marketing .flag:is(.changes,.stale,.withdrawn,.rejected){color:var(--sn-warn,#eb9b49)}
#sn-marketing .hint{padding:10px 14px;background:var(--sn-tint);border-inline-start:3px solid var(--mk);border-radius:10px;font-size:13px}
#sn-marketing .steps{display:grid;grid-template-columns:repeat(3,minmax(0,1fr));gap:10px}
#sn-marketing .step{color:var(--f);padding:13px 15px;border:1px solid var(--br);border-radius:14px;display:flex;align-items:center;justify-content:space-between;gap:6px;flex-wrap:wrap;background:var(--surface)}
#sn-marketing :is(.step,.datecell)[aria-current=page]{border-color:var(--mk);box-shadow:inset 0 0 0 1px var(--mk);background:var(--sn-tint)}
#sn-marketing .sum{display:grid;grid-template-columns:repeat(4,1fr);gap:10px}
#sn-marketing .sum>div{border:1px solid var(--br);border-radius:14px;background:var(--surface2);padding:12px}
#sn-marketing .sum b{font-size:19px;display:block}
#sn-marketing .sum small{display:block}
#sn-marketing .mark{display:flex;align-items:center;gap:7px;letter-spacing:-.7px;font:700 19px Arial,sans-serif}
#sn-marketing .prism{width:24px;height:24px;background:repeating-linear-gradient(0deg,var(--accent) 0 5px,transparent 5px 9px);transform:skew(-20deg);border-radius:4px}
#sn-marketing .cover{position:relative;isolation:isolate;overflow:hidden;background:var(--paper);color:var(--print);border-radius:15px;display:flex;flex-direction:column;justify-content:space-between;gap:24px;padding:clamp(16px,3cqw,35px);min-height:320px;line-height:1.65}
#sn-marketing .cover:before{content:"";position:absolute;inset:0;z-index:-1;background:radial-gradient(ellipse at 10% 12%,color-mix(in srgb,var(--accent) 20%,transparent),transparent 62%),linear-gradient(90deg,color-mix(in srgb,var(--accent) 6%,transparent) 1px,transparent 1px),linear-gradient(color-mix(in srgb,var(--accent) 6%,transparent) 1px,transparent 1px);background-size:auto,30px 30px,30px 30px}
#sn-marketing .cover.type:before{background:none}
#sn-marketing .cover strong{font-size:clamp(22px,3cqw,34px);line-height:1.65;color:var(--print);font-weight:800}
#sn-marketing .cover.type strong{font-size:clamp(25px,3.8cqw,43px)}
#sn-marketing .cover .accent{font-weight:bold;font-size:14px;color:var(--accent)}
#sn-marketing .engine{display:flex;gap:9px;justify-content:center;align-items:center;padding:16px 0;direction:ltr}
#sn-marketing .engine i{display:block;height:74px;width:23%;background:repeating-linear-gradient(90deg,transparent 0 6px,color-mix(in srgb,var(--accent) 31%,transparent) 6px 8px);border:2px solid var(--accent);border-radius:8px;transform:skewY(-13deg);box-shadow:5px 6px 0 color-mix(in srgb,var(--accent) 26%,transparent)}
#sn-marketing .engine b{background:var(--accent);color:var(--paper);padding:8px 13px;border-radius:9px;transform:skewY(-13deg);font:800 21px Arial}
#sn-marketing .choices{display:grid;grid-template-columns:repeat(2,minmax(0,1fr));gap:7px}
#sn-marketing .sample{display:flex;flex-direction:column;justify-content:center;gap:5px;align-items:center;text-align:center;padding:11px 6px;border-radius:10px;font-size:12px;border:1px solid var(--br)}
#sn-marketing .sample i{font-style:normal;display:inline-block;font-size:13px;font-weight:bold}
#sn-marketing .swatch{flex:1;padding:13px 8px;text-align:center;border-radius:11px;border:1px solid var(--br);font:700 13px monospace}
#sn-marketing .check{display:flex;align-items:start;gap:9px;font-size:13px}
#sn-marketing input[type=checkbox]{width:18px;height:18px;min-height:0;accent-color:var(--mk);flex:none;margin-top:3px}
#sn-marketing label{font-size:13px}
#sn-marketing summary{font-weight:700}
#sn-marketing details[open]>summary{margin-bottom:13px}
#sn-marketing .pre{white-space:pre-wrap;unicode-bidi:plaintext}
#sn-marketing .files{display:grid;gap:10px;grid-template-columns:repeat(auto-fit,minmax(min(150px,100%),1fr))}
#sn-marketing :is(img,video){max-width:100%;max-height:520px;object-fit:contain;display:block;margin:auto;border-radius:10px}
#sn-marketing .calendar{display:grid;grid-template-columns:repeat(auto-fit,minmax(min(190px,100%),1fr));gap:9px}
#sn-marketing .datecell{color:var(--f);background:var(--surface2);border:1px solid var(--br);border-radius:14px;padding:13px;display:flex;flex-direction:column;gap:7px}
#sn-marketing .datecell b{font-size:13px;line-height:1.8;flex:1}
#sn-marketing .datecell span{align-self:flex-start}
#sn-marketing .entry{border-top:1px solid var(--br);padding:13px 0;font-size:13px}
#sn-marketing button:disabled{opacity:.5;cursor:default}
#sn-marketing .slim{padding:12px;border-radius:13px;background:var(--surface2)}
#sn-marketing .artboards{display:grid;grid-template-columns:.87fr 1.24fr 1fr;gap:14px;align-items:start}
#sn-marketing .artboards figure{container-type:inline-size}
#sn-marketing .artboards figcaption{font-size:12px;line-height:1.75;margin-bottom:7px;display:flex;flex-wrap:wrap;justify-content:space-between;gap:2px 6px}
#sn-marketing .artboards figure:nth-child(1),#sn-marketing .artboards figure:nth-child(2){grid-row:span 2}
#sn-marketing .art{position:relative;overflow:hidden;isolation:isolate;color:var(--print);background:var(--paper);border:1px solid color-mix(in srgb,var(--print) 14%,transparent);border-radius:4cqw;padding:7cqw;display:flex;flex-direction:column;justify-content:space-between;line-height:1.5}
#sn-marketing .art::before,#sn-marketing .art::after{content:"";position:absolute;inset:0;pointer-events:none;z-index:-1}
#sn-marketing .art::before{background:radial-gradient(ellipse at 10% 70%,color-mix(in srgb,var(--accent) 25%,transparent),transparent 44%),radial-gradient(ellipse at 50% 0%,color-mix(in srgb,var(--print) 9%,transparent),transparent 53%)}
#sn-marketing .art::after{background:linear-gradient(125deg,transparent 30%,color-mix(in srgb,var(--accent) 15%,transparent),transparent 54%);mask-image:repeating-linear-gradient(90deg,black 0 1px,transparent 1px 3cqw)}
#sn-marketing .art .dc-top,#sn-marketing .art .dc-end{display:flex;align-items:center;justify-content:space-between;gap:2cqw}
#sn-marketing .art .dc-top{font:700 4.7cqw/1 Arial,sans-serif}
#sn-marketing .art .dc-top b{display:flex;align-items:center;gap:1.9cqw}
#sn-marketing .art .dc-top b::before{content:"";display:inline-block;width:4.7cqw;height:4.7cqw;background:linear-gradient(var(--accent) 0 22%,transparent 22% 39%,var(--accent) 39% 61%,transparent 61% 78%,var(--accent) 78%);transform:skew(-20deg)}
#sn-marketing .art .dc-top span{font:600 2.6cqw/1.2 monospace;letter-spacing:.3cqw;color:var(--accent)}
#sn-marketing .art .dc-head{font-size:8cqw;line-height:1.6;font-weight:900;color:var(--print)}
#sn-marketing .art .dc-head em{display:block;color:var(--accent);font-style:normal}
#sn-marketing .dc-console{position:relative;isolation:isolate;background:linear-gradient(145deg,color-mix(in srgb,var(--print) 11%,transparent),color-mix(in srgb,var(--paper) 76%,transparent));border:1px solid color-mix(in srgb,var(--print) 23%,transparent);border-radius:3.6cqw;padding:4cqw;box-shadow:0 3cqw 6cqw #0004,inset 0 1px #ffffff18;backdrop-filter:blur(8px)}
#sn-marketing .dc-legend,#sn-marketing .dc-option{display:flex;gap:2cqw;align-items:center}
#sn-marketing .dc-legend{justify-content:space-between;font-size:3.5cqw;font-weight:600;line-height:1.8}
#sn-marketing .dc-legend i{width:1.1cqw;height:1.1cqw;border-radius:50%;background:currentColor;box-shadow:2cqw 0,-2cqw 0;opacity:.5;margin-inline-end:2cqw}
#sn-marketing .dc-option{font:600 3.6cqw/1 Arial,sans-serif;border:1px solid color-mix(in srgb,var(--print) 15%,transparent);border-radius:2cqw;padding:2.6cqw 3cqw;margin-top:2cqw}
#sn-marketing .dc-option.active{color:var(--accent);background:color-mix(in srgb,var(--accent) 8%,transparent);border-color:color-mix(in srgb,var(--accent) 65%,transparent)}
#sn-marketing .dc-option::before{content:"";width:2.4cqw;height:2.4cqw;border-radius:50%;border:1px solid currentColor}
#sn-marketing .dc-option.active::before{background:currentColor;box-shadow:inset 0 0 0 .45cqw var(--paper)}
#sn-marketing .dc-option i{width:6cqw;height:3.5cqw;margin-inline-start:auto;background:repeating-linear-gradient(90deg,currentColor 0 .8cqw,transparent .8cqw 1.7cqw);opacity:.55}
#sn-marketing .dc-end{font-size:3.7cqw;font-weight:700}
#sn-marketing .dc-end b{color:var(--accent);font:500 6cqw/1 Arial,sans-serif}
#sn-marketing .art.story{padding-block:23cqw 33cqw}
#sn-marketing .art.story .dc-head{font-size:9cqw}
#sn-marketing .art.feed{padding-block:10cqw}
#sn-marketing .art.square .dc-head{font-size:7cqw}
#sn-marketing .art.wide{display:grid;grid-template-columns:1fr .9fr;gap:0 4cqw;padding:4.5cqw;align-items:center}
#sn-marketing .art.wide .dc-console{grid-column:2;grid-row:1/4;padding:2cqw}
#sn-marketing .art.wide .dc-head{font-size:4.5cqw}
#sn-marketing .art.wide .dc-top span{display:none}
#sn-marketing .art.wide .dc-top{font-size:3.7cqw}
#sn-marketing .art.wide .dc-legend,#sn-marketing .art.wide .dc-option{font-size:2.7cqw}
#sn-marketing .art.wide .dc-end{font-size:2.8cqw}
#sn-marketing .art.wide .dc-option{padding:2cqw}
#sn-marketing .cover.glass{background:radial-gradient(ellipse at top left,color-mix(in srgb,var(--accent) 18%,transparent),transparent 60%),var(--paper)}
#sn-marketing .cover.glass strong{border-radius:16px;background:color-mix(in srgb,var(--print) 6%,transparent);border:1px solid color-mix(in srgb,var(--print) 20%,transparent);padding:18px;backdrop-filter:blur(10px)}
@container marketing (max-width:880px){
 #sn-marketing .artboards{grid-template-columns:.85fr 1.2fr}
 #sn-marketing .artboards figure:nth-child(1),#sn-marketing .artboards figure:nth-child(2){grid-row:auto}
 #sn-marketing .cols{grid-template-columns:1fr}
 #sn-marketing .step{padding:11px}
}
@container marketing (max-width:570px){
 #sn-marketing .artboards{grid-template-columns:1fr}
 #sn-marketing .steps{grid-template-columns:1fr}
 #sn-marketing .sum{grid-template-columns:repeat(2,1fr)}
 #sn-marketing .group{grid-template-columns:1fr}
 #sn-marketing .boxm{padding:13px}
 #sn-marketing :is(input,textarea,select){font-size:16px}
 #sn-marketing .calendar{grid-template-columns:1fr}
 #sn-marketing .swatch{font-size:11px}
}
</style>
@endsection
@section('content')
@php
    $class=\App\Services\ArazOrg\Marketing::class;
    $here=fn($id)=>route('admin.araz-org',['marketing'=>1,'item'=>$id]);
    $post=route('admin.araz-org.action');
    $row=$all[$item];
    $v=$row['data'];
    $labels=['brand'=>'هویت برند','template'=>'قالب گرافیکی'];
    $format=$v['kind']??'';
    $isPost=$format!=='' && $format!=='ops';
    $brand=$all['brand']['data'];
    $layout=$all['template']['data']['layout'];
    // The preview is local to the two review screens. Never write on GET or silently apply it to a post.
    $reviewingDesign=isset($labels[$item]);
    $newBrand=$reviewingDesign && $all['brand']['status']==='changes' && $brand['palette']==='ocean';
    $newTemplate=$reviewingDesign && $all['template']['status']==='changes' && $layout==='demo';
    if ($newBrand) $brand=['palette'=>'carbon','tone'=>'precise'];
    if ($newTemplate) $layout='glass';
    $revision=($item==='brand' && $newBrand) || ($item==='template' && $newTemplate);
    [$palette,$paper,$accent,$ink]=$class::PALETTES[$brand['palette']];
    $approved=$row['status']==='approved';
    $calendar=array_diff_key($all,$labels);
    uasort($calendar,fn($a,$b)=>strcmp($a['data']['date'],$b['data']['date']));
    $posts=array_filter($calendar,fn($r)=>$r['data']['kind']!=='ops');
    $yes=count(array_filter($posts,fn($r)=>$r['status']==='approved'));
    $first=array_key_first(array_filter($posts,fn($r)=>$r['status']!=='approved'))??array_key_first($posts);
    $history=array_reverse($m['history']??[]);
    $date=fn($ts)=>fa_num(\Illuminate\Support\Carbon::createFromTimestamp($ts,'Asia/Tehran')->format('Y/m/d H:i'));
    $num=fn($n)=>$n===null?'نامعلوم':fa_num(number_format($n));
    $result=$m['results'][$item]??null;
    $stored=$result && $result['version']===$row['version']?$result['values']:[];
    $reports=array_filter($m['results']??[],fn($r,$k)=>isset($posts[$k]) && $posts[$k]['status']==='approved' && $r['version']===$posts[$k]['version'],ARRAY_FILTER_USE_BOTH);
    $total=static function($field) use($reports) {
        $nums=array_column(array_column($reports,'values'),$field);
        return !$nums || in_array(null,$nums,true)?null:array_sum($nums);
    };
    $mediaCost=0; $incomplete=false;
    foreach ($tasks as $task) {
        foreach ($task['calls'] as $c) { if (isset($c['cost_irt'])) $mediaCost+=$c['cost_irt']; else $incomplete=true; }
        if (isset($task['inflight'])) $incomplete=true;
    }
    $words=['approve'=>'تأیید','withdrawn'=>'لغو تأیید','changes'=>'درخواست اصلاح','rejected'=>'رد','save'=>'ویرایش','measure'=>'گزارش عملکرد','assign'=>'واگذاری','done'=>'انجام','reset'=>'بازنشانی سلیقه','clone'=>'ساخت پیش‌نویس'];
@endphp
<div id="sn-marketing" class="stack" dir="rtl" lang="fa">
    <div class="rowm between"><div><a href="{{ route('admin.araz-org') }}">سازمان آراز</a> / نیلا و درسا
        <h2>مدیریت بازاریابی و تبلیغات</h2></div>
        <div class="rowm"><span class="flag approved">تأیید دستی مالک</span><a class="btnm" href="#mk-calendar">تقویم</a><a class="btnm" href="#mk-style">سلیقهٔ من</a></div>
    </div>
    @if(session('org_status'))<p role="status" class="hint">{{ session('org_status') }}</p>@endif
    @if($errors->any())<div class="hint" role="alert">@foreach($errors->all() as $error)<p>{{ $error }}</p>@endforeach</div>@endif
    <nav class="steps" aria-label="مراحل تأیید">
        @foreach($labels as $key=>$name)
        <a href="{{ $here($key) }}" class="step" @if($item===$key) aria-current="page" @endif>
            <b>{{ $key==='brand'?'۱':'۲' }} · {{ $name }}</b><span class="flag {{ $all[$key]['status'] }}">{{ $class::STATES[$all[$key]['status']] }}</span>
        </a>
        @endforeach
        <a href="{{ $here($first) }}" class="step" @if($isPost) aria-current="page" @endif><b>۳ · بررسی هر پست</b><span class="flag">{{ fa_num($yes) }} از {{ fa_num(count($posts)) }}</span></a>
    </nav>
    @if($reviewingDesign && $layout==='glass')
        <section class="stack boxm" id="mk-formats" style="--paper:{{ $paper }};--accent:{{ $accent }};--print:{{ $ink }}">
            <div class="rowm between">
                <h3>قالب شیشه‌ای در چهار اندازه</h3>
                <span class="flag">{{ $palette }}</span>
            </div>
            @if($newBrand || $newTemplate)
                <p class="hint">این پیشنهاد بر اساس درخواست اصلاح آماده شده است. برای بررسی نهایی، ابتدا نسخهٔ پیشنهادی را در هر مرحله ذخیره کنید.</p>
            @endif
            <div class="artboards">
                @foreach($class::FRAMES as $mode=>[$label,$size,$ratio])
                    <figure data-frame="{{ $mode }}">
                        <figcaption><b>{{ $label }}</b><bdi dir="ltr">{{ $size }} px</bdi></figcaption>
                        <div class="art {{ $mode }}" style="aspect-ratio:{{ $ratio }}">
                            <div class="dc-top" dir="ltr"><b>ServerNet</b><span>GPU CLOUD</span></div>
                            <div class="dc-head">برای پروژهٔ شما<em>کدام GPU مناسب است؟</em></div>
                            <div class="dc-console">
                                <div class="dc-legend"><span>انتخاب محیط اجرا</span><i aria-hidden="true"></i></div>
                                <div class="dc-option active" dir="ltr">ComfyUI<i aria-hidden="true"></i></div>
                                <div class="dc-option" dir="ltr">Jupyter<i aria-hidden="true"></i></div>
                            </div>
                            <div class="dc-end">گزینه‌ها را مقایسه کنید<b aria-hidden="true">←</b></div>
                        </div>
                    </figure>
                @endforeach
            </div>
            <p class="sm">پنل انتخاب محیط در این طرح نمونهٔ گرافیکی است. برای هر پست، تصویر یا ویدیوی واقعی محصول و متن نهایی را جداگانه بررسی کنید.</p>
            @if($item==='brand')<a href="{{ $here('template') }}#mk-formats">مشاهدهٔ مرحلهٔ تأیید قالب‌ها ←</a>@endif
        </section>
    @endif
    <div class="group cols">
        <section class="stack boxm">
            <div class="rowm between"><h3>{{ $labels[$item]??$class::TYPES[$format] }}</h3>
                <span class="flag {{ $row['status'] }}">{{ $class::STATES[$row['status']] }} · نسخهٔ {{ fa_num($row['seq']+1) }}</span>
            </div>
            @if($format==='ops')
                <h2>{{ $v['title'] }}</h2><p>{{ $v['body'] }}</p><p class="hint">{{ $v['cta'] }}</p>
            @else
                <div class="cover {{ $item==='brand'?'type':$layout }}" style="--paper:{{ $paper }};--accent:{{ $accent }};--print:{{ $ink }}" dir="{{ in_array($v['locale']??'fa',['ar','fa'])?'rtl':'ltr' }}">
                    <div class="rowm between"><div class="mark" dir="ltr"><i class="prism" aria-hidden="true"></i> ServerNet</div><bdi class="accent">{{ strtoupper($v['product']??'gpu') }} / CLOUD</bdi></div>
                    @if($item!=='brand' && $layout==='demo')
                        <div class="engine" aria-hidden="true"><i></i><b>{{ strtoupper($v['product']??'gpu') }}</b><i></i></div>
                    @endif
                    <strong>{{ $v['title']??($layout==='glass'?'برای پروژهٔ شما کدام GPU مناسب است؟':($item==='brand'?'از اولین ایده تا اجرای پروژه':'این تصویر روی کدام دستگاه ساخته شد؟')) }}</strong>
                    @if($item!=='brand' && $layout==='steps')
                        <div class="rowm"><b class="accent">۰۱ انتخاب</b> ← <b class="accent">۰۲ اجرا</b> ← <b class="accent">۰۳ خروجی</b></div>
                    @endif
                    <div class="accent">{{ $v['cta']??($layout==='glass'?'گزینه‌ها را مقایسه کنید':($item==='brand'?'زیرساخت ابری سرورنت':'کارت مناسب پروژه‌ات را پیدا کن')) }}</div>
                </div>
                @if($item==='brand')
                    <div class="rowm" dir="ltr">@foreach([$paper,$accent,$ink] as $i=>$color)<bdi class="swatch" style="background:{{ $color }};color:{{ $i===0?$ink:$paper }}">{{ $color }}</bdi>@endforeach</div>
                    <p>{{ $palette }} · لحن {{ $class::TONES[$brand['tone']] }}</p>
                    <div class="choices">
                        @foreach($class::PALETTES as $pk=>$colors)
                            <div class="sample" style="background:{{ $colors[1] }};color:{{ $colors[3] }}"><i style="color:{{ $colors[2] }}">ServerNet</i>{{ $colors[0] }}</div>
                        @endforeach
                    </div>
                    <p class="slim">{{ ['warm'=>'برای ایدهٔ بعدی‌ات، اول ببین چقدر حافظه لازم داری.','precise'=>'پیش از انتخاب پردازنده، بیشینهٔ مصرف حافظهٔ مدل را اندازه بگیرید.','simple'=>'اول اندازهٔ تصویر را مشخص کنید. بعد کارت مناسب را انتخاب کنید.'][$brand['tone']] }}</p>
                    <p class="sm">نمونهٔ پیشنهادی برای شبکه‌های اجتماعی است. هیچ تغییری در برند اصلی سایت ایجاد نمی‌کند.</p>
                @elseif($item==='template')
                    <p>{{ $class::LAYOUTS[$layout] }} · {{ $palette }}</p>
                    <div class="choices">
                        @foreach($class::LAYOUTS as $lk=>$label)
                            <div class="sample" style="background:{{ $paper }};color:{{ $ink }}"><i dir="ltr" style="color:{{ $accent }}">{{ ['glass'=>'▣ Cloud','demo'=>'▤ GPU ▤','type'=>'Aa','steps'=>'01 · 02 · 03'][$lk] }}</i>{{ $label }}</div>
                        @endforeach
                    </div>
                    <p class="sm">قالب پایه برای کاور است. فایل و برش نهایی هر شبکه را جدا بررسی می‌کنید.</p>
                @else
                    <p class="sm">پیش‌نمایش کاور پیشنهادی · فایل نهایی را جداگانه بررسی کنید.</p>
                    <div class="rowm"><b>{{ $class::CHANNELS[$v['channel']] }}</b> · <bdi>{{ strtoupper($v['locale']) }}</bdi> · <bdi>{{ fa_num($v['date']) }}</bdi></div>
                    <p class="pre" dir="auto">{{ $v['caption'] }}</p><b dir="auto">{{ $v['cta'] }}</b>
                    <label>مقصد و لینک سنجش همین نسخه<input dir="ltr" readonly value="{{ $class::link($v,$item,$row['content']) }}"></label>
                    @if(!empty($v['assets']))
                        <div class="files">
                        @foreach($v['assets'] as $idx=>$asset)
                            @php($url=route('admin.araz-org',['marketing'=>1,'item'=>$item,'asset'=>$asset['hash']]))
                            <figure>
                            @if($asset['mime']==='video/mp4')<video controls playsinline preload="metadata" src="{{ $url }}"></video>
                            @else<img src="{{ $url }}" alt="تصویر {{ fa_num($idx+1) }}">@endif
                            <figcaption class="sm">فایل {{ fa_num($idx+1) }} · <bdi>{{ substr($asset['hash'],0,12) }}</bdi></figcaption></figure>
                        @endforeach
                        </div>
                    @else
                        <p class="hint">{{ $format==='linkedin'?'نسخهٔ متنی بدون پیوست':'هنوز فایل نهایی برای تأیید نداریم.' }}</p>
                    @endif
                @endif
            @endif
            @if($format)
                <div class="slim"><small>برنامهٔ داخلی · {{ $v['owner'] }}</small><p>{{ $v['body'] }}</p></div>
            @endif
            @if($format!=='ops')
                <details @if($revision) open @endif>
                    <summary>{{ $item==='brand'?'انتخاب رنگ و لحن دیگر':($item==='template'?'تغییر چیدمان قالب':'ویرایش متن، مقصد و فایل‌ها') }}</summary>
                    <form class="stack" method="post" action="{{ $post }}" enctype="multipart/form-data">
                        @csrf
                        <input type="hidden" name="action" value="marketing"><input type="hidden" name="item" value="{{ $item }}"><input type="hidden" name="version" value="{{ $stamp }}">
                        @if($item==='brand')
                            <label>ترکیب رنگ<select name="palette">
                                @foreach($class::PALETTES as $key=>$option)<option value="{{ $key }}" @selected($brand['palette']===$key)>{{ $option[0] }}</option>@endforeach
                            </select></label>
                            <label>لحن برند<select name="tone">
                                @foreach($class::TONES as $key=>$option)<option value="{{ $key }}" @selected($brand['tone']===$key)>{{ $option }}</option>@endforeach
                            </select></label>
                        @elseif($item==='template')
                            <label>چیدمان کاور<select name="layout">
                                @foreach($class::LAYOUTS as $key=>$option)<option value="{{ $key }}" @selected($layout===$key)>{{ $option }}</option>@endforeach
                            </select></label>
                        @else
                            <label>تیتر<input name="title" value="{{ $v['title'] }}" maxlength="120" required dir="auto"></label>
                            <label>متن پست<textarea rows="6" name="caption" required maxlength="1900" dir="auto">{{ $v['caption'] }}</textarea></label>
                            <label>دعوت به اقدام<input name="cta" value="{{ $v['cta'] }}" required maxlength="160" dir="auto"></label>
                            <div class="group">
                            @foreach(['channel'=>['شبکه',$class::CHANNELS],'locale'=>['زبان',['fa'=>'فارسی','en'=>'انگلیسی','tr'=>'ترکی','az'=>'آذری','fr'=>'فرانسوی','ru'=>'روسی','ar'=>'عربی']],'kind'=>['قالب محتوا',array_diff_key($class::TYPES,['ops'=>1])],'product'=>['محصول',['gpu'=>'GPU','vps'=>'VPS']]] as $field=>$options)
                                <label>{{ $options[0] }}<select name="{{ $field }}">
                                    @foreach($options[1] as $key=>$option)<option value="{{ $key }}" @selected($v[$field]===$key)>{{ $option }}</option>@endforeach
                                </select></label>
                            @endforeach
                            </div>
                            <label>روز پیشنهادی به میلادی<input type="date" name="date" required value="{{ $v['date'] }}"></label>
                            <label>جایگزینی تمام پیوست‌ها<input type="file" name="media[]" accept="image/jpeg,image/png,video/mp4" multiple></label>
                            <small>حداکثر ۶ فایل با رعایت محدودیت وب‌سرور. استوری یک فایل، برای ریلز یک MP4، برای اسلاید حداقل دو تصویر JPG یا PNG به ترتیب نمایش. یادداشت می‌تواند بدون تصویر باشد. فایل‌های قبلی در فضای خصوصی باقی می‌مانند. حداکثر حجم هر فایل در این صفحه {{ ini_get('upload_max_filesize') }} است، تا سقف ۱۶ مگابایت.</small>
                            @if(!empty($v['assets']))<label class="check"><input type="checkbox" name="clear" value="1">برداشتن همهٔ فایل‌ها از نسخهٔ جدید</label>@endif
                        @endif
                        <small>با ذخیره، این نسخه و تأییدهای وابسته به آن دوباره بررسی می‌شوند. تأیید فقط برای نسخهٔ ذخیره‌شده است.</small>
                        <button name="op" value="save" @if($revision) class="go" @endif>{{ $revision?'ذخیرهٔ پیشنهاد تازه برای بازبینی':'ذخیره برای بازبینی' }}</button>
                    </form>
                </details>
            @endif
        </section>
        <div class="stack">
            <section class="stack boxm">
                <div class="rowm between"><h3>{{ $format==='ops'?'وضعیت کار':'تصمیم شما' }}</h3>
                @if($row['at'])<time>{{ $date($row['at']) }}</time>@endif</div>
                @if($format==='ops')
                    @if($row['status']!=='done')
                    <form method="post" action="{{ $post }}">@csrf
                        <input type="hidden" name="action" value="marketing"><input type="hidden" name="item" value="{{ $item }}"><input type="hidden" name="version" value="{{ $stamp }}">
                        <button name="op" value="done">ثبت انجام کار داخلی</button>
                    </form>
                    @endif
                @else
                    @if(!$row['open'])
                        <p class="hint">اول <a href="{{ $here($all['brand']['status']==='approved'?'template':'brand') }}">{{ $all['brand']['status']==='approved'?'قالب گرافیکی':'هویت برند' }}</a> را تأیید کنید. درخواست اصلاح از همین حالا ممکن است.</p>
                    @elseif($approved)
                        <p class="hint">فقط همین نسخه تأیید شده است.
                        @if(!$isPost)<a href="{{ $here($item==='brand'?'template':$first) }}">بررسی مرحلهٔ بعد ←</a>@endif</p>
                    @elseif(in_array($row['status'],['changes','rejected'],true))
                        <p class="hint">ابتدا نسخهٔ اصلاح‌شده را ذخیره کنید.</p>
                    @endif
                    <form method="post" action="{{ $post }}" class="stack">@csrf
                        <input type="hidden" name="action" value="marketing"><input type="hidden" name="item" value="{{ $item }}"><input type="hidden" name="version" value="{{ $stamp }}">
                        <div>
                            <label>نظر خصوصی شما<textarea name="note" maxlength="400" placeholder="مثلاً فضای خالی بیشتر شود و متن رسمی‌تر باشد."></textarea></label>
                            <p class="sm">از برچسب‌ها برای بیان نتیجهٔ مطلوب استفاده کنید. فقط انتخاب‌های زیر برای پیشنهادهای بعدی نیلا و درسا استفاده می‌شوند. یادداشت شخصی در کنسول می‌ماند.</p>
                        </div>
                        <div class="group">
                        @foreach($class::TAGS as $group=>$choices)
                            <label>{{ ['voice'=>'لحن','length'=>'حجم متن','graphic'=>'گرافیک','hook'=>'شروع','closing'=>'پایان','visual'=>'نوع تصویر'][$group] }}
                            <select name="tags[{{ $group }}]"><option value="">بدون تغییر</option>
                            @foreach($choices as $key=>$label)<option value="{{ $key }}">{{ $label }}</option>@endforeach
                            </select></label>
                        @endforeach
                        </div>
                        @if($approved)
                            <button name="op" value="withdrawn" class="danger">پس گرفتن تأیید</button>
                        @else
                            @if($row['open'] && !in_array($row['status'],['changes','rejected'],true))
                                @if($item==='template' && $layout==='glass')
                                    <a href="#mk-formats">بازگشت به پیش‌نمایش‌ها</a>
                                    @foreach($class::FRAMES as $mode=>[$label,$size])
                                        <label class="check"><input type="checkbox" name="frames[]" value="{{ $mode }}">قالب {{ $label }} <bdi dir="ltr">{{ $size }}</bdi> را تأیید می‌کنم.</label>
                                    @endforeach
                                @endif
                                <label class="check"><input type="checkbox" name="checked" value="1">{{ $isPost?'نسخهٔ ذخیره‌شده، شبکه، متن، فایل‌ها و حقوق استفاده را بررسی کردم.':'نمونهٔ ذخیره‌شدهٔ همین صفحه را بررسی کردم.' }}</label>
                                <button class="go" name="op" value="approve">تأیید {{ $labels[$item]??'همین نسخهٔ پست' }}</button>
                            @endif
                            <div class="rowm"><button name="op" value="changes">درخواست اصلاح</button><button name="op" class="danger" value="rejected">رد این نسخه</button></div>
                        @endif
                    </form>
                @endif
                <small>این بخش فقط برای خروجی آراز است. پس از تأیید هم چیزی منتشر یا خریداری نمی‌شود. الزام تأیید دستی تاریخ انقضا ندارد.</small>
            </section>
            @if($isPost)
                <section class="boxm stack">
                    <h3>پیشنهادهای نیلا و درسا</h3>
                    <p class="sm">هزینهٔ ثبت‌شدهٔ پردازش این مأموریت‌ها {{ $num($mediaCost) }} تومان {{ $incomplete?'· بخشی نامعلوم است':'' }}</p>
                    @forelse(array_slice(array_reverse($tasks),0,4) as $task)
                        <div class="entry"><b>{{ $task['role']==='social'?'نیلا':'درسا' }}</b> · <time>{{ $task['created'] }}</time>
                        @if($task['state']==='accepted')<p class="pre">{{ $task['answer'] }}</p><small>نظر آراز · {{ $task['review'] }}</small>
                        @else<p class="sm">{{ $task['review']?:'در صف بررسی' }}</p>@endif</div>
                    @empty<p class="sm">هنوز پیشنهادی برای این روز تحویل نشده است. می‌توانید پیشنهاد پذیرفته‌شده را در ویرایش نسخه به کار ببرید.</p>@endforelse
                    @if(!$approved && $row['status']!=='rejected')
                    <form method="post" action="{{ $post }}">@csrf
                        <input type="hidden" name="action" value="marketing"><input type="hidden" name="item" value="{{ $item }}"><input type="hidden" name="version" value="{{ $stamp }}">
                        <button name="op" value="assign" @disabled(!$active)>درخواست پیشنهاد تازه از هر دو مدیر</button>
                        <p class="sm">مصرف مدل در درگاه ثبت می‌شود. مدیران فقط موضوع پایه، محصول، قالب، زبان، کانال و ترجیحات انتخابی را می‌بینند.</p>
                    </form>
                    @endif
                    <details><summary>ایجاد پیش‌نویس از روی این پست</summary>
                        <form class="stack" method="post" action="{{ $post }}">@csrf
                            <input type="hidden" name="action" value="marketing"><input type="hidden" name="item" value="{{ $item }}"><input type="hidden" name="version" value="{{ $stamp }}">
                            <label>تاریخ پیشنهادی<input name="date" required type="date" value="{{ $v['date'] }}"></label>
                            <button name="op" value="clone">ساخت نسخهٔ مستقل بدون فایل</button>
                        </form>
                    </details>
                </section>
            @endif
        </div>
    </div>
    <section class="boxm stack" id="mk-calendar">
        <div class="rowm between"><h2>تقویم محتوا</h2><p class="sm">{{ fa_num(count($posts)) }} محتوا شامل پست و استوری · {{ fa_num(count($calendar)-count($posts)) }} کار داخلی · زمان تهران</p></div>
        <p class="sm">تاریخ‌ها برای برنامه‌ریزی‌اند. زمان‌بندی خودکار انتشار خاموش است. هر کارت را برای دیدن متن و ثبت نظر باز کنید.</p>
        <div class="calendar">
        @foreach($calendar as $id=>$card)
            <a class="datecell" href="{{ $here($id) }}" @if($item===$id) aria-current="page" @endif>
                <div class="rowm between"><time dir="ltr">{{ fa_num($card['data']['date']) }}</time><small>{{ $class::TYPES[$card['data']['kind']] }}</small></div>
                <b>{{ $card['data']['title'] }}</b><small>{{ $card['data']['owner'] }}</small>
                <span class="flag {{ $card['status'] }}">{{ $class::STATES[$card['status']] }}</span>
            </a>
        @endforeach
        </div>
    </section>
    <section class="boxm stack">
        <h2>هزینه و بازده رسانه</h2>
        <p class="sm">فقط گزارش‌های دستی روی نسخه‌های فعلی تأییدشده · {{ fa_num(count($reports)) }} از {{ fa_num($yes) }} نسخه. تا تطبیق خرید و تحویل با لینک، فیلدهای نامعلوم را خالی بگذارید.</p>
        <div class="sum">
            @foreach(['visits'=>'نشست‌ها','buyers'=>'مشتری جدید','spend'=>'هزینهٔ رسانه به تومان'] as $key=>$title)<div><small>{{ $title }}</small><b>{{ $num($total($key)) }}</b></div>@endforeach
            <div><small>هزینهٔ جذب به تومان</small><b>{{ $num($total('buyers') && $total('spend')!==null ? round($total('spend')/$total('buyers')):null) }}</b></div>
        </div>
        @foreach($reports as $rid=>$report)
            @php($metrics=$report['values'])
            <div class="entry"><a href="{{ $here($rid) }}">{{ $all[$rid]['data']['title'] }}</a> · {{ $date($report['at']) }}
                <div class="rowm">@foreach($class::METRICS as $field=>$title)<small>{{ $title }} {{ $num($metrics[$field]) }}</small>@endforeach</div>
                <b>نتیجه پس از هزینهٔ رسانه {{ $num(isset($metrics['margin'],$metrics['spend'])?$metrics['margin']-$metrics['spend']:null) }} تومان</b>
            </div>
        @endforeach
        @if($isPost && $approved)
        <details open><summary>ثبت نتیجهٔ همین نسخه</summary>
            <form class="stack" method="post" action="{{ $post }}">@csrf
                <input type="hidden" name="action" value="marketing"><input type="hidden" name="item" value="{{ $item }}"><input type="hidden" name="version" value="{{ $stamp }}">
                <p class="sm">هر مشتری را فقط یک بار، با اولین سرویس تحویل‌شده و هزینهٔ مصرف پس از برگشت، در هفت روز پس از آخرین کلیک قابل تطبیق بشمارید. شارژ کیف پول و تمدید را حذف کنید. اعداد تجمعی را جایگزین کنید.</p>
                <div class="group">@foreach($class::METRICS as $field=>$title)<label>{{ $title }}<input type="number" dir="ltr" min="{{ $field==='margin'?-100000000000:0 }}" max="100000000000" name="stats[{{ $field }}]" value="{{ $stored[$field]??'' }}" placeholder="نامعلوم"></label>@endforeach</div>
                <button name="op" value="measure">ثبت گزارش این پست بدون تغییر حساب مالی</button>
            </form>
        </details>
        @endif
    </section>
    <div class="group">
        <section class="boxm stack" id="mk-style">
            <h3>سلیقهٔ من</h3>
            <div class="rowm">@forelse($style as $label)<span class="flag approved">{{ $label }}</span>@empty<p class="sm">هنوز ترجیحی ثبت نشده است.</p>@endforelse</div>
            <p class="sm">آخرین انتخاب شما در هر زمینه مبنای پیشنهاد بعدی و بازبینی آراز است. رنگ، لحن و چیدمان فقط بعد از تأیید همان مرحله به راهنما اضافه می‌شوند.</p>
            @if($item==='brand' && !empty($m['preferences']))
            <details><summary>بازنشانی ترجیحات</summary><form method="post" action="{{ $post }}">@csrf
                <input type="hidden" name="action" value="marketing"><input type="hidden" name="item" value="{{ $item }}"><input type="hidden" name="version" value="{{ $stamp }}">
                <label class="check"><input type="checkbox" name="checked" value="1" required>فقط برچسب‌های سلیقه پاک شوند و تأییدهای قبلی بمانند.</label>
                <button name="op" value="reset">بازنشانی</button>
            </form></details>
            @endif
            <details><summary>تاریخچهٔ تصمیم‌ها · {{ fa_num(count($history)) }}</summary>
                @forelse(array_slice($history,0,75) as $log)
                <div class="entry"><a href="{{ $here($log['item']) }}">{{ $words[$log['op']] }} · {{ $labels[$log['item']]??$all[$log['item']]['data']['title'] }}</a>
                    <time>{{ $date($log['at']) }}</time><p>{{ $log['note']??'' }}</p><small>{{ implode(' · ',$log['tags']??[]) }}</small>
                </div>
                @empty<p class="sm">هنوز تصمیمی ثبت نشده است.</p>@endforelse
            </details>
        </section>
        <section class="boxm stack">
            <h3>سرنخ‌های روز نیلا و درسا</h3>
            <small>منابع تخصصی گوگل، کروم و انویدیا · این‌ها سرنخ‌اند و آمار محبوبیت پست‌ها در شبکه‌های اجتماعی را نشان نمی‌دهند.</small>
            @foreach($observations as $feeds)
                @foreach($feeds as $feed)
                    <details><summary><bdi dir="ltr">{{ parse_url($feed['source'],PHP_URL_HOST) }}</bdi> · {{ $feed['state']==='current'?'به‌روز':'نیازمند بررسی' }}</summary>
                    @forelse(array_slice($feed['items'],0,3) as $story)<p class="slim" dir="auto">{{ $story['title']??'' }}</p>@empty<p class="sm">سرنخ تازه‌ای در دسترس نیست.</p>@endforelse
                    </details>
                @endforeach
            @endforeach
        </section>
    </div>
</div>
@endsection
