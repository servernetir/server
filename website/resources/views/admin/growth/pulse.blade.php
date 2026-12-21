@php
    $today = $pulse['today'];
    $published = $today['blog'] + $today['kb'];
    $gsc = $pulse['search'];
    $engine = $pulse['auto'];
    $lastRun = $supervisor['latest_run']['growth_desk']['observed_at'] ?? null;
    $fresh = $lastRun && now()->diffInMinutes(\Illuminate\Support\Carbon::parse($lastRun),true)<120;
    $stage = $pulse['daily']['stage'] ?? null;
    $peak = max(1,collect($pulse['days'])->max(fn($day)=>$day['kb']+$day['blog']));
    $gWeek = $gsc['week'];
@endphp
<style>
.gr-board{display:grid;gap:14px;min-width:0;margin:0 0 25px;line-height:1.75;overflow-wrap:anywhere}
.gr-hero,.gr-panels>section,.gr-schedule{padding:18px;border:1px solid var(--border,#ffffff20);border-radius:18px;background:var(--card,rgba(128,140,165,.055));min-width:0}
.gr-board h2,.gr-board p{margin:0}.gr-board h2{font-size:16px}.gr-board small,.gr-board p,.gr-schedule time{font-size:12px;color:var(--muted)}
.gr-hero{position:relative;overflow:hidden;background:linear-gradient(112deg,#123b46,#0e273b 59%,#121e34);color:#fff;border:0;padding:22px}
.gr-hero small,.gr-hero p{color:#bbd1df}.gr-hero h2{font-size:21px;color:#fff}.gr-hero strong{font-size:27px;color:#70ead5;line-height:1.5}
.gr-row,.gr-kpis,.gr-chart,.gr-schedule a,.gr-schedule li{display:flex;align-items:center;gap:10px;justify-content:space-between;flex-wrap:wrap}
.gr-row>a,.gr-schedule a,.gr-panels a{color:var(--sn-ink);font-size:12px;text-decoration:none}
.gr-kpis{margin-top:18px;display:grid;grid-template-columns:repeat(4,minmax(0,1fr))}
.gr-kpis div{display:grid;gap:2px;background:#ffffff0b;border:1px solid #ffffff1a;border-radius:12px;padding:12px}
.gr-panels{display:grid;gap:14px;grid-template-columns:repeat(3,minmax(0,1fr))}
.gr-panels>section{display:flex;flex-direction:column;gap:9px}
.gr-panels b{font-size:13px}.gr-line{border-top:1px solid var(--border,#8595ab33);padding-top:8px;font-size:13px}
.gr-chart{flex-wrap:nowrap;align-items:flex-end;gap:6px;direction:rtl}
.gr-chart div{display:grid;justify-items:center;gap:3px;flex:1;font-size:12px}
.gr-chart i{display:block;width:min(24px,90%);border-radius:6px 6px 2px 2px;background:linear-gradient(#35c8b3,#168f99)}
.gr-hero .gr-pill{border-radius:50px;padding:4px 12px;color:#a6f6e2;background:#36b89820;font-size:12px}
.gr-hero .gr-pill.warn{color:#ffdc91;background:#ffbc5530}
.gr-schedule summary{cursor:pointer;font-size:13px;font-weight:700}
.gr-schedule ul{list-style:none;padding:0;margin:10px 0}
.gr-schedule li,.gr-schedule a{padding:8px 0;border-top:1px solid var(--border,#8595ab33);font-size:13px}
.gr-schedule li span{flex:1;min-width:120px}.gr-board a:hover{text-decoration:underline}
@media(max-width:1180px){.gr-panels{grid-template-columns:repeat(2,minmax(0,1fr))}.gr-panels>section:last-child{grid-column:1/-1}}
@media(max-width:680px){.gr-panels{grid-template-columns:minmax(0,1fr)}.gr-kpis{grid-template-columns:repeat(2,minmax(0,1fr))}.gr-hero,.gr-panels>section,.gr-schedule{padding:14px}.gr-hero strong{font-size:23px}.gr-kpis div{padding:9px}}
</style>
<section class="gr-board" aria-label="کارنامهٔ روزانه">
 <div class="gr-hero">
   <div class="gr-row">
    <div><small>{{ sdate_full(now()) }} · ساعت تهران</small><h2>امروز چه چیزی منتشر شد؟</h2></div>
    <span class="gr-pill {{ !$supervisor['active'] || !$fresh ? 'warn' : '' }}">{{ !$supervisor['active'] ? 'نظارت آراز متوقف است' : ($fresh ? 'آراز هر ۸ بخش را بررسی کرده' : 'گزارش تازهٔ آراز در دسترس نیست') }}</span>
   </div>
   <div class="gr-kpis">
    <div><small>انتشار امروز</small><strong>{{ fa_num($published) }}</strong><small>{{ fa_num($today['blog']) }} مقاله و {{ fa_num($today['kb']) }} راهنما</small></div>
    <div><small>با هر هفت زبان</small><strong>{{ fa_num($today['complete']) }} از {{ fa_num($published) }}</strong><small>عنوان و متن مستقل در هر زبان</small></div>
    <div><small>برنامهٔ امروز</small><strong>{{ fa_num($pulse['upcoming']->count()) }}</strong><small>مطلب باقی‌مانده در تقویم</small></div>
    <div><small>منتظر تصمیم شما</small><strong>{{ fa_num($desk['counts']['ai_growth']['waiting_editor'] ?? 0) }}</strong><small>پیش‌نویس در مرحلهٔ بررسی</small></div>
   </div>
 </div>
 <div class="gr-panels">
   <section>
    <h2>هفت روز کامل گذشته</h2>
    <p>{{ fa_num($pulse['weekFull']) }} مطلب هفت‌زبانه از {{ fa_num($pulse['week']) }} انتشار</p>
    <div class="gr-chart" aria-label="تعداد انتشار روزانه">
    @foreach($pulse['days'] as $day)
     @php($total=$day['kb']+$day['blog'])
     <div title="{{ sdate_full($day['date']) }} · {{ fa_num($day['blog']) }} مقاله و {{ fa_num($day['kb']) }} راهنما">
      <b>{{ fa_num($total) }}</b><i style="height:{{ max(1,round(77*$total/$peak)) }}px"></i>
      <small>{{ ['ی','د','س','چ','پ','ج','ش'][$day['date']->dayOfWeek] }}</small>
     </div>
    @endforeach
    </div>
    <p class="gr-line">هر مقاله یا راهنما فقط یک بار شمرده می‌شود.</p>
   </section>
   <section>
    <div class="gr-row"><h2>ورودی از جست‌وجوی گوگل</h2><a href="/admin/ai-growth/google-discovery">گزارش ایندکس ←</a></div>
    @if($gWeek)
     <small>۷ روز منتهی به {{ fa_num($gWeek['end']) }} در مقایسه با هفتهٔ قبل · کل سایت</small>
     @foreach(['clicks'=>'کلیک','impressions'=>'نمایش'] as $field=>$metric)
      <div class="gr-row"><b>{{ fa_num(number_format($gWeek['periods'][1][$field])) }} {{ $metric }}</b><small>قبل {{ fa_num(number_format($gWeek['periods'][0][$field])) }}</small></div>
     @endforeach
    @else
      <p>{{ $gsc['connected'] ? 'آمار کامل دو هفته هنوز دریافت نشده است.' : 'اتصال به سرچ کنسول لازم است.' }}</p>
    @endif
    <div class="gr-line">
       @if($gsc['inspected'])<b>{{ fa_num($gsc['pass']) }} نشانی تأییدشده از {{ fa_num($gsc['inspected']) }} بررسی</b>
       @else<b>هنوز نتیجهٔ بررسی هفت‌زبانه نداریم</b>@endif
       <p>در گزارش‌های اخیر · {{ fa_num($gsc['urls']-$gsc['inspected']) }} نشانی هنوز بررسی نشده‌اند. {{ $gsc['enabled'] ? '' : 'پیگیری خاموش است.' }}</p>
    </div>
   </section>
   <section>
    <div class="gr-row"><h2>آراز چه می‌کند؟</h2><a href="/admin/ai-growth?tab=automation">گزارش اجرا ←</a></div>
    <b>خبر روز · {{ !$pulse['studio'] ? 'خاموش' : (['blocked'=>'متوقف در کنترل تولید','waiting_translations'=>'منتظر تکمیل ترجمه','waiting_source'=>'در جست‌وجوی منبع','published'=>'منتشر شده','queued'=>'در حال تولید'][$stage] ?? 'فعال، در انتظار اجرا') }}</b>
    <p>{{ fa_num($pulse['news']) }} خبر منتشرشده امروز. انتشار طبق تقویم جداگانه ادامه دارد.</p>
    <div class="gr-line"><b>پیش‌نویس پیشنهادی · {{ ($engine['operating_state']==='backlog_full') ? 'صف پر است' : ($engine['active'] ? 'روشن' : 'خاموش') }}</b>
    <p>{{ fa_num($engine['backlog']) }} رکورد در صف تولید و بررسی، شامل نسخه‌های میانی. <a href="/admin/ai-growth?status=review">بررسی مطالب آماده</a></p></div>
    <p class="gr-line">پیگیری خودکار فروش {{ $pulse['outreach'] ? 'روشن' : 'خاموش' }} است. آراز صف را پایش می‌کند.</p>
   </section>
 </div>
 <details class="gr-schedule" open>
  <summary>تقویم امروز و تازه‌ترین انتشارها</summary>
  <ul>
   @foreach($pulse['upcoming'] as $item)
    <li><time>{{ fa_num($item['at']->format('H:i')) }}</time>
    <span>{{ $item['title'] ?: 'عنوان فارسی ناقص' }}</span>
    <small>{{ $item['missing'] ? 'ناقص در '.implode('، ',$item['missing']) : '۷ زبان آماده' }} · {{ $item['at']->isPast() ? 'موعد رسیده' : 'زمان‌بندی شده' }}</small></li>
   @endforeach
  </ul>
  @forelse($pulse['latest'] as $entry)
   <a target="_blank" rel="noopener" href="{{ $entry['url'] }}"><b>{{ $entry['title'] }} ↗</b><small>{{ sdate_full($entry['at']) }} · {{ fa_num($entry['languages']) }} زبان</small></a>
  @empty<p>در این بازه مطلبی منتشر نشده است.</p>@endforelse
 </details>
</section>
