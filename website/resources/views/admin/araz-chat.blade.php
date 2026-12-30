@php
    $clock=static fn($ts,$form='H:i')=>$ts?fa_num(\Illuminate\Support\Carbon::createFromTimestamp($ts,'Asia/Tehran')->format($form)):'—';
    $states=['queued'=>'در صف','running'=>'در حال بررسی','delegated'=>'منتظر گزارش مدیران','revision'=>'در حال اصلاح','accepted'=>'آماده','blocked'=>'نیازمند بررسی','rejected'=>'رد شده','cancelled'=>'لغو شد','unknown'=>'نتیجه نامعلوم'];
    $support=$desk['cases'];
    $rolesInChat=$desk['people'];
    $pending=count(array_filter($desk['chats'],fn($j)=>in_array($j['state'],['queued','delegated','running','revision'],true)));
    $names=['awaiting_team'=>'منتظر پاسخ تیم','staff_last'=>'آخرین پاسخ از تیم','unknown_last'=>'پیام نامشخص'];
@endphp
@if(!$fragment)
<style>
#araz-chat{scroll-margin-top:78px;margin-block:22px;display:grid;grid-template-columns:minmax(0,1.55fr) minmax(290px,1fr);grid-template-areas:"head head" "feed aside" "form aside";gap:12px;align-items:start}
#araz-chat>[data-chat-feed]{display:contents}
#araz-chat .ac-head{grid-area:head}#araz-chat .ac-feed{grid-area:feed}#araz-chat .ac-side{grid-area:aside}#araz-chat .ac-form{grid-area:form}
#araz-chat :is(.ac-feed,.ac-side,.ac-form){display:grid;gap:12px;align-content:start}
#araz-chat .ac-stream{max-height:min(55vh,550px);overflow:auto;scrollbar-width:thin;padding-inline-end:6px;overscroll-behavior:contain}
#araz-chat .ac-msg{padding:14px 16px;border:1px solid var(--line2);border-radius:16px 16px 4px 16px;background:var(--surface2);margin:8px 0;white-space:pre-wrap;line-height:2}
#araz-chat .ac-mine{background:var(--sn-tint);border-radius:16px 16px 16px 4px;width:fit-content;max-width:90%;margin-inline-start:auto}
#araz-chat .ac-answer{white-space:pre-wrap;line-height:2;margin-block:6px}
#araz-chat .ac-hello{padding:18px 0;max-width:54ch}
#araz-chat .ac-hello b{display:block;color:var(--tint);font-size:19px;margin-bottom:8px}
#araz-chat details{border-top:1px solid var(--line2);padding:9px 0;font-size:13px}
#araz-chat summary{font-weight:600;line-height:2.1}
#araz-chat details[open]>summary,#araz-chat a{color:var(--tint)}
#araz-chat .ac-cards{max-height:310px;overflow:auto;scrollbar-width:thin}
#araz-chat .ac-case{border-top:1px solid var(--line2);padding:8px 0;font-size:13px}
#araz-chat .ac-count{display:grid;grid-template-columns:repeat(3,1fr);gap:8px;text-align:center;padding:12px 0}
#araz-chat .ac-count b{display:block;font-size:21px;line-height:1.55}
#araz-chat .ac-hot{color:var(--attention)}
#araz-chat .ac-form textarea{width:100%;resize:vertical;min-height:84px;font-size:15px;line-height:1.9}
#araz-chat .ac-form [hidden]{display:none}
#araz-chat .ac-form .primary{padding-inline:24px}
#araz-chat .ac-side .badge{font-size:11px}
#araz-chat button[data-reply]{min-height:36px;font-size:12px;color:var(--tint);padding:4px 10px}
#araz-chat .ac-hint{font-size:12px;line-height:1.9;color:var(--muted)}
@container org (max-width:820px){#araz-chat{grid-template-columns:minmax(0,1fr);grid-template-areas:"head" "feed" "form" "aside"}#araz-chat .box{padding:13px}#araz-chat .ac-hello{padding:8px 0}}
</style>
<section id="araz-chat" aria-labelledby="ac-title" data-poll="{{ route('admin.araz-org',['chat'=>1,'fragment'=>1]) }}">
    <div class="between ac-head"><h2 id="ac-title">گفت‌وگو با آراز</h2>
        <div class="row"><small data-sync role="status">خصوصی · فقط مالک</small><button type="button" data-refresh>تازه‌سازی</button></div>
    </div>
@endif
<div data-chat-feed data-enabled="{{ $desk['chatOpen']?'yes':'no' }}">
    <div class="ac-feed box">
        <div class="between"><b>آراز و تیم شما</b><small>{{ $pending?fa_num($pending).' گفت‌وگو در جریان':'آخرین اجرای پایش · '.$clock($desk['pulse']) }}</small></div>
        <div class="ac-stream" data-scroll="chat" role="log" aria-live="polite" aria-label="پیام‌ها و نتیجهٔ واگذاری" tabindex="0">
            @forelse($desk['chats'] as $id=>$msg)
                <article>
                    <div class="between"><small>{{ !empty($msg['reply_to'])?'پیگیری شما':'شما' }} · <bdi>{{ $clock($msg['at'],'m/d H:i') }}</bdi></small>
                        <span class="badge {{ $msg['state'] }}">{{ $states[$msg['state']]??'نامشخص' }}</span>
                    </div>
                    @if(!empty($msg['reply_to']) && ($origin=$desk['chats'][$msg['reply_to']]??$desk['updates'][$msg['reply_to']]??null))
                        <small>در ادامهٔ {{ \Illuminate\Support\Str::limit($origin['answer']??'',72) }}</small>
                    @endif
                    <div dir="auto" class="ac-msg ac-mine">{{ $msg['brief'] }}</div>
                    @foreach($desk['parts'][$id]??[] as $part)
                        <details data-key="report-{{ $part['id'] }}"><summary>{{ $rolesInChat[$part['role']]['name'] }} · {{ $states[$part['state']]??'نامشخص' }}</summary>
                            <div class="ac-answer">{{ $part['answer']??$part['review']??'در انتظار بررسی آراز' }}</div>
                        </details>
                    @endforeach
                    <div class="between"><b>آراز</b><small>{{ $clock($msg['finished']??null) }}</small></div>
                    <div class="ac-msg" dir="auto">{{ $msg['answer']??$msg['review']??'پیام در صف بررسی است. می‌توانید این صفحه را ببندید و بعداً برگردید.' }}</div>
                    @if(isset($msg['answer']))<button type="button" data-reply="{{ $id }}">ادامهٔ گفت‌وگو</button>@endif
                </article>
            @empty
                <div class="ac-hello"><b>امروز چه چیزی را پیگیری کنیم؟</b>
                درخواستت را بنویس. آراز از مدیران مرتبط گزارش می‌گیرد و بعد از بازبینی، جمع‌بندی را همین‌جا می‌آورد.</div>
            @endforelse
        </div>
        <details data-key="inbox">
            <summary>گزارش‌های رسیده به آراز · {{ fa_num(count($desk['updates'])) }} مورد اخیر</summary>
            <div class="ac-cards" data-scroll="inbox">
            @forelse($desk['updates'] as $id=>$msg)
                <details data-key="news-{{ $id }}"><summary>{{ $rolesInChat[$msg['role']]['name']??'آراز' }} · {{ !empty($msg['signal'])?'تغییر وضعیت':(!empty($msg['periodic'])?'گزارش دوره‌ای':'جمع‌بندی') }} · {{ $states[$msg['state']]??'نامشخص' }} · <bdi>{{ $clock($msg['at'],'m/d H:i') }}</bdi></summary>
                    <div class="ac-answer">{{ $msg['answer']??$msg['review']??'در انتظار بررسی' }}</div>
                    @if(isset($msg['answer']))<button type="button" data-reply="{{ $id }}">پیگیری با آراز</button>@endif
                </details>
            @empty
                <small>هنوز گزارشی نرسیده است.</small>
            @endforelse
            </div>
        </details>
    </div>
    <aside class="ac-side">
        <div class="box">
            <div class="between"><h3>صف پشتیبانی رها</h3><small>{{ $clock($desk['monitor']['support']['at']) }} تهران</small></div>
            @if($support)
                <div class="ac-count">
                    <div><b>{{ fa_num($support['metrics']['open']) }}</b><small>تیکت باز</small></div>
                    <div><b class="{{ $support['metrics']['awaiting_team']?'ac-hot':'' }}">{{ fa_num($support['metrics']['awaiting_team']) }}</b><small>منتظر تیم</small></div>
                    <div><b>{{ fa_num($support['metrics']['staff_last']) }}</b><small>تیم پاسخ داده</small></div>
                </div>
                <div class="ac-hint">آخرین پیام عمومی ملاک است. {{ fa_num($support['metrics']['follow_up_6h']) }} مورد برای پیگیری پس از ۶ ساعت و {{ fa_num($support['metrics']['unknown_last']) }} مورد با وضعیت نامشخص.</div>
                <details data-key="tickets" @if($support['metrics']['awaiting_team']) open @endif>
                    <summary>اولویت و گام بعدی هر تیکت</summary>
                    <div class="ac-cards" data-scroll="tickets">
                    @forelse($support['cards'] as $card)
                        <div class="ac-case">
                            <div class="between"><a href="{{ url('/admin/tickets/'.$card['id']) }}">تیکت {{ fa_num($card['id']) }}</a><b>{{ $names[$card['side']] }}</b></div>
                            <small>{{ ['urgent'=>'فوری','high'=>'بالا','normal'=>'عادی','low'=>'کم'][$card['priority']] }} · {{ $card['minutes']===null?'زمان نامعلوم':fa_num($card['minutes']).' دقیقه از آخرین پیام' }}</small>
                            <p>{{ $card['step'] }}</p>
                        </div>
                    @empty
                        <small>در آخرین بررسی تیکت بازی وجود نداشت.</small>
                    @endforelse
                    @if(count($support['cards'])<$support['metrics']['open'])<a href="{{ url('/admin/tickets') }}">نمایش همهٔ تیکت‌ها</a>@endif
                    </div>
                </details>
            @else
                <p class="ac-hint">وضعیت تازهٔ صف در دسترس نیست. <a href="{{ url('/admin/tickets') }}">بررسی تیکت‌ها</a></p>
            @endif
        </div>
        <div class="box">
            <div class="between"><h3>وضعیت مدیران</h3><small>آخرین بررسی · تهران</small></div>
            @foreach($rolesInChat as $key=>$person)
                @php
                    $mon=$desk['monitor'][$key];
                @endphp
                <details data-key="team-{{ $key }}">
                    <summary>{{ $person['name'] }} · <span class="badge {{ $mon['fresh']?'on':'hold' }}">{{ $mon['status'] }}</span> <bdi>{{ $clock($mon['at']) }}</bdi></summary>
                    <small>{{ $person['title'] }} · پایش هر {{ fa_num(\App\Services\ArazOrg\Desk::PERIODS[$key]/60) }} دقیقه</small>
                    @if($mon['due'])<p class="ac-hint">نوبت دوره‌ای بعدی <bdi>{{ $clock($mon['due'],'m/d H:i') }}</bdi></p>@endif
                    @if(isset($mon['accepted']['answer']))
                        <b>آخرین گزارش پذیرفته‌شده · <bdi>{{ $clock($mon['accepted']['finished']??$mon['accepted']['at'],'m/d H:i') }}</bdi></b>
                        <div class="ac-answer">{{ $mon['accepted']['answer'] }}</div>
                        @if(!$mon['accepted']['parent'])<button type="button" data-reply="{{ $mon['accepted']['id'] }}">پیگیری با آراز</button>@endif
                    @endif
                </details>
            @endforeach
        </div>
    </aside>
</div>
@if(!$fragment)
    <form class="ac-form box" action="{{ route('admin.araz-org.action') }}" method="post">
        @csrf
        <input type="hidden" name="action" value="chat">
        <input type="hidden" name="request_id" value="{{ \Illuminate\Support\Str::uuid() }}">
        <input type="hidden" name="reply_to" value="">
        <div class="row" data-context hidden><small></small><button type="button" data-clear>موضوع تازه</button></div>
        <div class="row">
            <button type="button" data-fill="رها کدام تیکت‌ها را در اولویت می‌گذارد و چند مورد منتظر پاسخ ماست؟">صف پشتیبانی</button>
            <button type="button" data-fill="از نیلا و درسا بخواه پیشنهاد تازه برای قالب پست و استوری را با توجه به بازخورد من مقایسه کنند.">بازبینی برند</button>
            <button type="button" data-fill="از کاوه و آیلین وضعیت پایداری و ریسک تمدید را بگیر و اولویت امروز را بگو.">ریسک‌های امروز</button>
        </div>
        <label for="ac-message">پیام به آراز</label>
        <textarea id="ac-message" name="brief" rows="3" required maxlength="800" placeholder="بدون اطلاعات مشتری، نشانی یا مشخصات محرمانه بنویسید…" dir="auto"></textarea>
        <div class="between"><small data-availability>{{ $desk['chatOpen']?'هر پیام تازه موضوع مستقلی است.':'وضعیت توقف مدیران و رسیدهای معلق را بررسی کنید.' }}</small>
            <button type="submit" class="primary" @disabled(!$desk['chatOpen'])>ارسال به آراز</button>
        </div>
        <p class="ac-hint">برای حفظ زمینه از «ادامهٔ گفت‌وگو» استفاده کنید. تا سه پاسخ قبلی همراه پیام به درگاه مدل می‌رود. پردازش هزینه دارد و گزارش‌های پذیرفته‌شده در Brain ثبت می‌شوند. ارسال به مشتری و انتشار محتوا نیاز به تأیید جداگانه دارند.</p>
    </form>
</section>
<script>
(function(){
    const root=document.getElementById('araz-chat'), form=root.querySelector('form.ac-form'), input=form.elements.brief;
    const find=s=>root.querySelector(s), sync=find('[data-sync]'), context=find('[data-context]');
    let fetching=false;
    const setContext=(id,title)=>{
        form.elements.reply_to.value=id;
        context.hidden=!id;
        context.querySelector('small').textContent=title;
        input.focus();
    };
    find('[data-scroll="chat"]').scrollTop=1e7;
    root.addEventListener('click',event=>{
        const el=event.target.closest('button');
        if(!el) return;
        if(el.hasAttribute('data-refresh')) refresh(true);
        if(el.dataset.reply) {
            const answer=el.closest('details,article').querySelector('.ac-answer:last-of-type,.ac-msg[dir],.ac-answer');
            const title=el.previousElementSibling?.textContent || answer?.textContent || '';
            setContext(el.dataset.reply,'در ادامهٔ «'+title.trim().slice(0,80)+'…»');
        }
        if(el.hasAttribute('data-clear')) setContext('','');
        if(el.dataset.fill){input.value=el.dataset.fill;input.focus();}
    });
    input.addEventListener('keydown',e=>{if((e.ctrlKey||e.metaKey)&&e.key==='Enter'&&!form.querySelector('[type=submit]').disabled) form.requestSubmit();});
    async function refresh(manual=false){
        if(fetching||document.hidden) return;
        const old=find('[data-chat-feed]');
        if(!manual && (old.matches(":focus-within") && document.activeElement.matches("button,a") || !window.getSelection().isCollapsed)) return;
        fetching=true;
        const cancel=new AbortController(), timer=setTimeout(()=>cancel.abort(),12000);
        try{
            const r=await fetch(root.dataset.poll,{cache:'no-store',credentials:'same-origin',mode:'same-origin',redirect:'error',headers:{'X-Requested-With':'XMLHttpRequest'},signal:cancel.signal});
            if(!r.ok) throw Error();
            const next=new DOMParser().parseFromString(await r.text(),'text/html').querySelector('[data-chat-feed]');
            if(!next) throw Error();
            const positions=new Map(Array.from(old.querySelectorAll('[data-scroll]'),n=>[n.dataset.scroll,[n.scrollTop,n.scrollHeight-n.clientHeight-n.scrollTop<35]]));
            const toggles=new Map(Array.from(old.querySelectorAll('details'),n=>[n.dataset.key,n.open]));
            for(const n of next.querySelectorAll('details')) if(toggles.has(n.dataset.key)) n.open=toggles.get(n.dataset.key);
            if(old.innerHTML!==next.innerHTML){
                old.replaceWith(next);
                for(const n of next.querySelectorAll('[data-scroll]')){
                    const [pos,bottom]=positions.get(n.dataset.scroll)||[0,false];
                    n.scrollTop=n.dataset.scroll==='chat'&&bottom?n.scrollHeight:pos;
                }
            }
            const enabled=next.dataset.enabled==='yes';
            form.querySelector('[type=submit]').disabled=!enabled;
            find('[data-availability]').textContent=enabled?'برای ارسال، کنترل و اینتر را بزنید.':'وضعیت توقف مدیران و رسیدهای معلق را بررسی کنید.';
            sync.textContent='آخرین دریافت · '+new Date().toLocaleTimeString('fa-IR',{timeZone:'Asia/Tehran'});
        }catch(e){ sync.textContent='دریافت ناموفق بود. صفحه را دوباره باز کنید.'; }
        finally{clearTimeout(timer);fetching=false;}
    }
    setInterval(refresh,20000);
    document.addEventListener('visibilitychange',()=>{if(!document.hidden) refresh();});
})();
</script>
@endif
