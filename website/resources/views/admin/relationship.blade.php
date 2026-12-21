@extends('admin.layout')
@section('title','ارتباط با مشتری '.fa_num($customer->id))
@section('nav_customers','on')
@section('content')
@php
$labels=['call'=>'تماس','ticket'=>'تیکت','mail'=>'ایمیل'];
$signalsFa=['possible_complaint'=>'احتمال نارضایتی','callback_requested'=>'درخواست تماس','billing_question'=>'مسئلهٔ مالی','service_problem'=>'مشکل سرویس','purchase_question'=>'درخواست خرید'];
@endphp
<style>
.rh-grid{display:grid;grid-template-columns:minmax(0,1.8fr) minmax(262px,1fr);align-items:start;gap:18px}
.rh-grid>*{min-width:0}.rh-grid h2{font-size:16px;margin:6px 0}
.rh-grid small,.rh-grid time,.rh-grid p{line-height:1.9;font-size:12px;color:var(--muted)}
.rh-row{display:flex;align-items:center;gap:9px;justify-content:space-between;flex-wrap:wrap}
.rh-grid form{display:grid;gap:10px;margin:12px 0}
.rh-grid :is(input,select,button){border:1px solid var(--border,#8194af55);background:var(--bg);color:inherit;border-radius:10px;font:inherit;padding:9px;min-width:0;max-width:100%}
.rh-grid form :is(input,select){display:block;width:100%;margin-top:5px}
.rh-grid button{cursor:pointer}.rh-grid button[aria-pressed=true],.rh-grid form button{background:#196b65;color:white}
.rh-grid :is(p,b,summary,span,a){overflow-wrap:anywhere;white-space:normal}
.rh-grid a{color:var(--sn-ink)}.rh-grid aside{padding:17px}
.rh-list{list-style:none;padding-inline-start:18px;border-inline-start:2px solid #4693a359;margin-inline-start:7px}
.rh-list li{position:relative;padding:14px;border:1px solid var(--border,#8595ab33);border-radius:14px;margin-bottom:12px;background:var(--card,#8e9ba30b)}
.rh-list li:before{content:"";position:absolute;inset-inline-start:-25px;top:24px;width:10px;height:10px;background:#269d91;box-shadow:0 0 0 4px #269d9122;border-radius:50%}
.rh-list li[data-channel=ticket]:before{background:#9176d1}.rh-list li[data-channel=mail]:before{background:#ca985f}
.rh-list p,.rh-list details{margin:6px 0;white-space:pre-wrap;overflow-wrap:anywhere}
.rh-list summary{cursor:pointer;font-size:13px}.rh-tag{display:inline-block;font-size:12px;border-radius:8px;padding:3px 8px;background:var(--sn-tint);color:var(--sn-ink);margin:2px}
@media(max-width:850px){.rh-grid{grid-template-columns:minmax(0,1fr)}.rh-grid aside{grid-row:1}}
</style>
<div class="sn-shortcuts" style="margin-bottom:18px">
 <a href="/admin/customers/{{ $customer->id }}">پروندهٔ مشتری</a>
 <a href="/admin/customers/{{ $customer->id }}#calls">صدا و یادداشت منشی</a>
 <a href="/admin/calendar">تقویم پیگیری</a>
</div>
<div class="rh-grid">
 <section>
  <h2>ارتباط‌های ۹۰ روز گذشته</h2>
  <p>تا ۵۰ مورد از هر مسیر، به‌ترتیب آخرین ارتباط · ساعت تهران</p>
  <div class="rh-row" style="justify-content:flex-start">
  @foreach(['all'=>'همه']+$labels as $key=>$name)
   <button type="button" data-channel-choice="{{ $key }}" aria-pressed="{{ $key==='all'?'true':'false' }}">{{ $name }} · {{ fa_num($key==='all'?$events->count():$events->where('kind',$key)->count()) }}</button>
  @endforeach
  </div>
  <ol class="rh-list">
   @foreach($events as $entry)
    <li data-channel="{{ $entry['kind'] }}">
     <div class="rh-row"><span class="rh-tag">{{ $labels[$entry['kind']] }}</span><time>{{ sdate_full(\Illuminate\Support\Carbon::parse($entry['at'])) }}</time></div>
     <b dir="auto">{{ $entry['title'] }}</b>
     @if($entry['kind']==='call' && $entry['summary'])<details><summary>یادداشت منشی</summary><p dir="auto">{{ $entry['summary'] }}</p></details>
     @elseif($entry['summary'])<p dir="auto">{{ $entry['summary'] }}</p>@endif
     @if(!empty($entry['transcript']))<details><summary>متن خودکار · نیازمند بازبینی</summary><p dir="auto">{{ $entry['transcript'] }}</p></details>@endif
     <div class="rh-row">
      <div>@foreach($entry['signals'] as $signal=>$flag)<span class="rh-tag">{{ $signalsFa[$signal] }}</span>@endforeach</div>
      <a href="{{ $entry['url'] }}">{{ ['call'=>'جزئیات و صدا','ticket'=>'مشاهدهٔ تیکت','mail'=>'صندوق ایمیل'][$entry['kind']] }} ←</a>
     </div>
    </li>
   @endforeach
  </ol>
  <p id="rh-none" @if($events->count()) hidden @endif>در این بخش ارتباطی ثبت نشده است.</p>
  @unless($mailReady)<p>برای نمایش ایمیل‌ها، نشانی یکتا و تأییدشدهٔ مشتری لازم است.</p>@endunless
 </section>
 <aside class="sn-priority">
  <h2>جمع‌بندی آراز · ۷ روز گذشته</h2>
  @forelse($signals as $signal)<span class="rh-tag">{{ $signalsFa[$signal] }}</span>@empty<p>موضوعی برای پیگیری شناسایی نشد.</p>@endforelse
  <p>این برچسب‌ها از کلمات یادداشت، متن تماس و عنوان تیکت و ایمیل استخراج شده‌اند. قبل از اقدام، اصل گفتگو را بخوانید.</p>
  <h2>پیگیری‌های باز</h2>
  @forelse($tasks as $task)
   <p><b>{{ $task->title }}</b><br>{{ $task->user?->name }} · {{ fa_num($task->event_date->format('Y-m-d')) }} {{ $task->event_date->format('Y-m-d') < now('Asia/Tehran')->toDateString() ? ' · معوق' : '' }}</p>
  @empty<p>پیگیری بازی ندارید.</p>@endforelse
  <form method="post" action="/admin/customers/{{ $customer->id }}/history/tasks">
   @csrf
   <label>موضوع<select name="topic">@foreach($topics as $v=>$t)<option value="{{ $v }}">{{ $t }}</option>@endforeach</select></label>
   <label>مسئول<select name="owner">@foreach($staff as $person)<option value="{{ $person->id }}" @selected($person->id===auth('web')->id())>{{ $person->name }}</option>@endforeach</select></label>
   <label>موعد پیگیری (میلادی)<input type="date" name="day" required min="{{ now('Asia/Tehran')->toDateString() }}" value="{{ now('Asia/Tehran')->toDateString() }}"></label>
   <button>ثبت در تقویم داخلی</button>
   <small>پیامی به مشتری ارسال نمی‌شود.</small>
  </form>
 </aside>
</div>
<script>
for(const button of document.querySelectorAll('[data-channel-choice]')) {
    button.addEventListener('click',()=>{
        const choice=button.dataset.channelChoice;
        document.querySelectorAll('[data-channel-choice]').forEach(x=>x.setAttribute('aria-pressed',String(x===button)));
        const entries=[...document.querySelectorAll('.rh-list [data-channel]')];
        entries.forEach(x=>x.hidden=choice!=='all' && x.dataset.channel!==choice);
        document.getElementById('rh-none').hidden=entries.some(x=>!x.hidden);
    });
}
</script>
@endsection
