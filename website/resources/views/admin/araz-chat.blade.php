@php
    $clock=static fn($ts,$form='H:i')=>$ts?fa_num(\Illuminate\Support\Carbon::createFromTimestamp($ts,'Asia/Tehran')->format($form)):'—';
    $states=['queued'=>'در صف','running'=>'در حال بررسی','delegated'=>'منتظر گزارش مدیران','revision'=>'در حال اصلاح','accepted'=>'پاسخ آماده','blocked'=>'متوقف','rejected'=>'رد شده','cancelled'=>'لغو شد','unknown'=>'نتیجه نامعلوم'];
    $explain=[
        'queued'=>'پیام ثبت شد. آراز هنوز بررسی را شروع نکرده است.',
        'running'=>'آراز مشغول بررسی پیام و گزارش‌های مرتبط است.',
        'delegated'=>'پس از بازبینی گزارش‌ها، جمع‌بندی آراز اینجا نمایش داده می‌شود.',
        'revision'=>'گزارش برای اصلاح برگشته است.',
        'blocked'=>'بررسی متوقف شده است. جزئیات را در سابقهٔ مأموریت ببینید.',
        'unknown'=>'رسید اجرای قبلی مشخص نیست. پیش از پیگیری دوباره، نتیجه را بررسی کنید.',
    ];
    $support=$desk['cases'];
    $urgent=$support['metrics']['urgent_waiting']??0;
    $investigate=$support['metrics']['investigation_required']??null;
    $uncertainDelivery=$support['metrics']['delivery_uncertain']??null;
    $rolesInChat=$desk['people'];
    $pending=count(array_filter($desk['chats'],fn($j)=>in_array($j['state'],['queued','delegated','running','revision'],true)));
    $names=['awaiting_team'=>'منتظر پاسخ تیم','staff_last'=>'آخرین پاسخ از تیم','unknown_last'=>'پیام نامشخص'];
    $excerpt=static fn($value)=>\Illuminate\Support\Str::limit(preg_replace('/\s+/u',' ',trim($value??'')),82);
    $lastChat=null;
    foreach ($desk['chats'] as $entry) if (empty($entry['correction'])) $lastChat=$entry;
    $autoReply=($lastChat['state']??null)==='accepted' && ($lastChat['ack']??'')!=='reject' && \App\Services\ArazOrg\Roster::safe($lastChat['answer']??'') ? $lastChat['id'] : '';
@endphp
@if(!$fragment)
<style>
#araz-chat{scroll-margin-top:78px;margin-block:22px;display:grid;grid-template-columns:minmax(0,1.9fr) minmax(290px,1fr);grid-template-areas:"head head" "feed aside" "form aside" "queue queue";grid-template-rows:auto max-content 1fr auto;gap:0 14px;align-items:start}
#araz-chat .ac-queue{grid-area:queue;margin-top:12px}
#araz-chat>[data-chat-feed]{display:contents}
#araz-chat [hidden]{display:none!important}
#araz-chat .ac-head{grid-area:head;margin-bottom:12px}
#araz-chat .ac-feed{grid-area:feed;border-radius:20px 20px 0 0;padding:0;overflow:hidden;background:var(--surface2)}
#araz-chat .ac-side{grid-area:aside;display:grid;gap:12px;align-content:start}
#araz-chat .ac-form{grid-area:form;display:grid;gap:10px;border-top:none;padding:12px;border-radius:0 0 20px 20px}
#araz-chat .ac-bar{display:flex;align-items:center;gap:10px;padding:13px 15px;background:linear-gradient(115deg,var(--surface),var(--sn-tint));border-bottom:1px solid var(--line2)}
#araz-chat .ac-bar .symbol{border-radius:50%}
#araz-chat .ac-bar small{display:block}
#araz-chat .ac-bar button{margin-inline-start:auto}
#araz-chat .ac-stream{height:clamp(290px,52dvh,600px);overflow:auto;scrollbar-width:thin;padding:12px 16px;overscroll-behavior:contain}
#araz-chat .ac-stream article+article{margin-top:22px}
#araz-chat .ac-msg{padding:10px 14px;border:1px solid var(--line2);border-radius:18px 4px 18px 18px;background:var(--surface);margin:7px 0;width:fit-content;max-width:96%}
#araz-chat .ac-mine{background:var(--sn-tint);border-radius:4px 18px 18px 18px;max-width:85%;margin-inline-start:auto;margin-bottom:13px}
#araz-chat .ac-mine img{display:block;width:180px;max-width:100%;height:100px;border-radius:10px;object-fit:contain;margin-block:6px;background:var(--surface)}
#araz-chat .ac-answer{white-space:pre-wrap;unicode-bidi:plaintext;line-height:2;margin-block:4px}
#araz-chat .ac-meta{display:flex;align-items:center;flex-wrap:wrap;gap:7px;font-size:12px}
#araz-chat .ac-meta>b,#araz-chat details[open]>summary,#araz-chat a{color:var(--tint)}
#araz-chat details[open]>summary .ac-short,#araz-chat details:not([open])>summary .ac-long{display:none}
#araz-chat .ac-quote{border-inline-start:3px solid var(--tint);padding-inline-start:8px;display:block;margin:4px 0}
#araz-chat .ac-hello{padding:28px 8px;max-width:54ch;margin:auto;text-align:center;line-height:2}
#araz-chat .ac-hello b{display:block;font-size:18px;margin-block:8px}
#araz-chat .ac-hello .row{justify-content:center;margin-top:18px}
#araz-chat details{border-top:1px solid var(--line2);font-size:13px}
#araz-chat summary{font-weight:600;line-height:1.9}
#araz-chat .ac-inbox{padding-inline:14px;background:var(--surface)}
#araz-chat .ac-cards{max-height:300px;overflow:auto;scrollbar-width:thin}
#araz-chat .ac-case{border-top:1px solid var(--line2);padding:8px 0;font-size:13px}
#araz-chat [data-scroll="tickets"]{max-height:min(65vh,640px);overscroll-behavior:contain}
#araz-chat .ac-case .ac-plan{border-inline-start:3px solid var(--tint);padding:5px 10px;margin-block:8px;overflow-wrap:anywhere;line-height:1.9}
#araz-chat .ac-case .ac-plan summary{display:flex;justify-content:space-between;gap:6px;flex-wrap:wrap;cursor:pointer}
#araz-chat .ac-case .ac-plan summary::before{content:'＋';color:var(--tint)}
#araz-chat .ac-case .ac-plan[open] summary::before{content:'−'}
#araz-chat .ac-count{display:grid;grid-template-columns:repeat(3,1fr);gap:8px;text-align:center;padding:12px 0}
#araz-chat .ac-count b{display:block;font-size:21px;line-height:1.55}
#araz-chat .ac-hot{color:var(--attention)}
#araz-chat .ac-progress{display:flex;align-items:center;gap:8px;color:var(--tint);font-size:12px;margin:6px 0}
#araz-chat .ac-progress:before{content:"";width:7px;height:7px;flex:none;border-radius:50%;background:currentColor}
#araz-chat .ac-preview{display:block;color:var(--text);font-weight:400;line-height:2;margin-block:6px;overflow-wrap:anywhere}
#araz-chat .ac-priority{display:block;padding:7px 14px;font-size:12px;background:var(--sn-tint);border-bottom:1px solid var(--line2);line-height:1.9}
#araz-chat .ac-form textarea{display:block;border:none;background:transparent;min-height:44px;width:100%;resize:none;max-height:160px;padding:8px 10px;font-size:16px;line-height:1.75;unicode-bidi:plaintext}
#araz-chat .ac-field{display:flex;align-items:end;gap:4px;border:1px solid var(--line2);border-radius:17px;background:var(--surface2);padding:4px}
#araz-chat .ac-field:focus-within{border-color:var(--tint)}
#araz-chat .ac-field textarea:focus{outline:none}
#araz-chat .ac-field .primary{min-height:44px;border-radius:13px;flex:none}
#araz-chat .ac-attach{flex:none;display:grid;place-items:center;cursor:pointer;width:44px;height:44px;position:relative;border-radius:12px}
#araz-chat .ac-attach:hover,#araz-chat .ac-attach:focus-within{background:var(--sn-tint);color:var(--tint)}
#araz-chat .ac-attach input{position:absolute;inset:0;opacity:0;width:100%;cursor:pointer;padding:0}
#araz-chat .ac-side .badge{font-size:11px}
#araz-chat :is(.ac-tools button,.ac-option,button[data-reply],button[data-clear],button[data-remove]){font-size:12px;padding:5px 9px;min-height:36px}
#araz-chat .ac-tools{display:flex;align-items:center;flex-wrap:wrap;gap:6px}
#araz-chat .ac-tools button{border-color:transparent;background:transparent;color:var(--muted)}
#araz-chat .ac-tools button:hover,#araz-chat button[data-reply]{color:var(--tint);background:var(--sn-tint)}
#araz-chat .ac-tools button[value=reject]:hover{color:var(--rose)}
#araz-chat .ac-hint{font-size:12px;line-height:1.9;color:var(--muted)}
#araz-chat [data-context] small{flex:1}
#araz-chat [data-context],#araz-chat [data-picture]{background:var(--sn-tint);border-radius:10px;padding:4px 9px}
#araz-chat [data-context] button,#araz-chat [data-picture] button{flex:none}
#araz-chat .ac-form details{border-top:none}
#araz-chat .ac-form summary{padding:0;font-size:12px;color:var(--muted)}
#araz-chat[data-room]{grid-template-columns:minmax(0,1fr);grid-template-areas:"head" "feed" "form"}
#araz-chat[data-room] :is(.ac-side,.ac-queue){display:none}
#araz-chat[data-room] .ac-stream{height:max(280px,calc(100dvh - 410px))}
@container org (max-width:820px){
 #araz-chat{grid-template-columns:minmax(0,1fr);grid-template-areas:"head" "feed" "form" "aside" "queue"}
 #araz-chat .ac-side{margin-top:14px}
 #araz-chat .ac-stream{padding:10px;height:clamp(245px,44dvh,470px)}
 #araz-chat .ac-form{padding:9px}
 #araz-chat .ac-msg{max-width:100%;padding:8px 11px}
 #araz-chat .ac-mine{max-width:91%}
 #araz-chat .ac-bar{padding:10px}
 #araz-chat .ac-bar .symbol{width:34px;height:34px}
 #araz-chat .ac-option{font-size:16px}
}
@media(pointer:coarse){#araz-chat .ac-desktop{display:none}#araz-chat .ac-tools button{min-height:44px}}
</style>
<section id="araz-chat" aria-labelledby="ac-title" data-poll="{{ route('admin.araz-org',['chat'=>1,'fragment'=>1]) }}">
    <div class="between ac-head">
        <h2 id="ac-title">گفت‌وگو با آراز</h2>
        <div class="row"><small data-sync role="status">خصوصی · فقط مالک</small><button type="button" data-refresh>تازه‌سازی</button></div>
    </div>
@endif
<div data-chat-feed data-enabled="{{ $desk['chatOpen']?'yes':'no' }}" data-pending="{{ $pending }}" data-auto="{{ $autoReply }}">
    <div class="ac-feed box">
        <div class="ac-bar">
            <span class="symbol" aria-hidden="true"><svg viewBox="0 0 24 24"><path d="M7 17l-4 4V7a4 4 0 0 1 4-4h10a4 4 0 0 1 4 4v6a4 4 0 0 1-4 4zM8 9h8M8 13h5"/></svg></span>
            <div><b>آراز و تیم شما</b><small>{{ $pending?fa_num($pending).' گفت‌وگو در جریان':'آخرین اجرای پایش · '.$clock($desk['pulse']) }}</small></div>
            <button type="button" data-wide aria-pressed="false">نمای متمرکز</button>
        </div>
        <div class="ac-priority" data-priority role="status" @if(!$urgent && !$investigate && !$uncertainDelivery) hidden @endif>
            @if($urgent)
                <b class="ac-hot">{{ fa_num($urgent) }} تیکت با اولویت بالا یا فوری منتظر تیم است.</b>
            @endif
            @if($investigate)
                <span>{{ fa_num($investigate) }} تیکت نیاز به بررسی فنی دارد.</span>
            @endif
            @if($uncertainDelivery)
                <span>تحویل پاسخ {{ fa_num($uncertainDelivery) }} تیکت نامشخص است. پیش از ارسال مجدد بررسی کنید.</span>
            @endif
            @if($urgent || $investigate || $uncertainDelivery)
                <a href="{{ url('/admin/tickets') }}">مشاهدهٔ صف</a>
                <small> · {{ $clock($desk['monitor']['support']['at']) }} تهران</small>
            @endif
        </div>
        <div class="ac-stream" data-scroll="chat" role="log" aria-live="polite" aria-label="پیام‌ها و نتیجهٔ واگذاری" tabindex="0">
            @forelse($desk['chats'] as $id=>$msg)
                @php
                    $isCorrection=!empty($msg['correction']);
                    $isTemplate=($msg['marketing_item']??null)==='template';
                    $parts=$desk['parts'][$id]??[];
                    $ongoing=in_array($msg['state'],['queued','delegated','running','revision'],true);
                    $readyCount=count(array_filter($parts,fn($p)=>$p['state']==='accepted'));
                    $answer=$msg['answer']??$msg['review']??$explain[$msg['state']]??$states[$msg['state']]??'در انتظار بررسی';
                    $canReply=$msg['state']==='accepted' && !empty($msg['answer']);
                @endphp
                <article data-thread="{{ $id }}" @if(!empty($msg['receipt'])) data-receipt="{{ $msg['receipt'] }}" @endif>
                    <div class="ac-msg ac-mine">
                        <div class="ac-meta">
                            <b>{{ $isCorrection?($isTemplate?'اصلاح قالب‌های گرافیکی':'اصلاح هویت برند'):(!empty($msg['reply_to'])?'پیگیری شما':'شما') }}</b>
                            @if(isset($rolesInChat[$msg['mention']??'']))<b>&#64;{{ $rolesInChat[$msg['mention']]['name'] }}</b>@endif
                            <small><bdi>{{ $clock($msg['at'],'m/d H:i') }}</bdi></small>
                        </div>
                        @if(!empty($msg['reply_to']) && ($origin=$desk['chats'][$msg['reply_to']]??$desk['updates'][$msg['reply_to']]??null))
                            <small class="ac-quote">{{ $excerpt($origin['answer']??'') }}</small>
                        @endif
                        @if(!empty($msg['picture']))
                            <a href="{{ route('admin.araz-org',['picture'=>$id]) }}" target="_blank" rel="noopener noreferrer"><img src="{{ route('admin.araz-org',['picture'=>$id]) }}" alt="مشاهدهٔ تصویر خصوصی" loading="lazy" decoding="async"></a>
                        @endif
                        <div class="ac-answer" dir="auto">{{ $msg['brief'] }}</div>
                    </div>
                    <div class="ac-meta"><b>آراز</b><span class="badge {{ $msg['state'] }}">{{ $msg['phase']??$states[$msg['state']]??'نامشخص' }}</span>
                        @if(!empty($msg['finished']))<small><bdi>{{ $clock($msg['finished']) }}</bdi></small>@endif
                    </div>
                    <div class="ac-msg">
                        @if($ongoing && $parts)
                            <div class="ac-progress">{{ fa_num($readyCount) }} از {{ fa_num(count($parts)) }} گزارش پذیرفته شده</div>
                        @endif
                        @foreach($parts as $part)
                            @php
                                $partReady=$part['state']==='accepted' && !empty($part['answer']);
                                $partLabel=($rolesInChat[$part['role']]['name']??'مدیر').' · '.($part['phase']??$states[$part['state']]??'نامشخص');
                            @endphp
                            @if(isset($part['phase']))
                                <div class="ac-hint">{{ $partLabel }}</div>
                            @else
                                <details data-key="report-{{ $part['id'] }}">
                                    <summary>{{ $partLabel }}
                                        @if($ongoing && $partReady)
                                            <span class="ac-short ac-preview" dir="auto">{{ \Illuminate\Support\Str::limit($part['answer'],245) }}</span>
                                        @endif
                                    </summary>
                                    <div class="ac-answer" dir="auto">{{ $partReady?$part['answer']:($part['review']??'در انتظار بررسی آراز') }}</div>
                                </details>
                            @endif
                        @endforeach
                        @if($ongoing && $parts)
                            <small class="ac-hint">{{ $readyCount?'گزارش پذیرفته‌شده را می‌توانید همین حالا باز کنید.':'گزارش هر مدیر پس از بازبینی همین‌جا نمایش داده می‌شود.' }}</small>
                        @elseif(mb_strlen($answer)>620)
                            <details data-key="long-{{ $id }}"><summary><span class="ac-short">{{ \Illuminate\Support\Str::limit($answer,235) }} · متن کامل</span><span class="ac-long">نمایش کوتاه</span></summary>
                                <div class="ac-answer" dir="auto">{{ $answer }}</div>
                            </details>
                        @else
                            <div class="ac-answer" dir="auto">{{ $answer }}</div>
                        @endif
                        @if($isCorrection)
                            <a href="{{ route('admin.araz-org',['marketing'=>1,'item'=>$isTemplate?'template':'brand']) }}">مشاهدهٔ نسخه و ثبت نظر</a>
                        @endif
                    </div>
                    @if($canReply)
                        <div class="ac-tools">
                            <button type="button" data-reply="{{ $id }}" data-preview="{{ $excerpt($answer) }}">پاسخ</button>
                            @if(!$isCorrection)
                                <button type="button" data-reply="{{ $id }}" data-revise data-preview="{{ $excerpt($answer) }}">درخواست اصلاح</button>
                                @if(in_array($msg['ack']??null,['approve','reject'],true))
                                    <small>{{ $msg['ack']==='approve'?'پاسخ را تأیید کردید':'پاسخ را رد کردید' }}</small>
                                @else
                                    <form method="post" class="ac-tools" data-ack action="{{ route('admin.araz-org.action') }}">
                                        @csrf
                                        <input type="hidden" name="action" value="ack">
                                        <input type="hidden" name="id" value="{{ $id }}">
                                        <button type="submit" name="ack" value="approve">تأیید پاسخ</button>
                                        <button type="submit" name="ack" value="reject">رد پاسخ</button>
                                    </form>
                                @endif
                            @endif
                        </div>
                    @endif
                </article>
            @empty
                <div class="ac-hello">
                    <b>امروز چه چیزی را پیگیری کنیم؟</b>
                    آراز از مدیران مرتبط گزارش می‌گیرد و جمع‌بندی را همین‌جا می‌آورد.
                    <div class="row">
                        <button type="button" data-fill="رها کدام تیکت‌ها را در اولویت می‌گذارد و چند مورد منتظر پاسخ ماست؟">صف پشتیبانی</button>
                        <button type="button" data-fill="از نیلا و درسا بخواه پیشنهاد تازه برای قالب پست و استوری را با توجه به بازخورد من مقایسه کنند.">بازبینی برند</button>
                        <button type="button" data-fill="از کاوه و آیلین وضعیت پایداری و ریسک تمدید را بگیر و اولویت امروز را بگو.">ریسک‌های امروز</button>
                    </div>
                </div>
            @endforelse
        </div>
        <details data-key="inbox" class="ac-inbox">
            <summary>گزارش‌های رسیده به آراز · {{ fa_num(count($desk['updates'])) }} مورد اخیر</summary>
            <div class="ac-cards" data-scroll="inbox">
            @forelse($desk['updates'] as $id=>$msg)
                <details data-key="news-{{ $id }}"><summary>{{ $rolesInChat[$msg['role']]['name']??'آراز' }} · {{ !empty($msg['signal'])?'تغییر وضعیت':(!empty($msg['periodic'])?'گزارش دوره‌ای':'جمع‌بندی') }} · {{ $states[$msg['state']]??'نامشخص' }} · <bdi>{{ $clock($msg['at'],'m/d H:i') }}</bdi></summary>
                    <div class="ac-answer">{{ $msg['answer']??$msg['review']??'در انتظار بررسی' }}</div>
                    @if(isset($msg['answer']))<button type="button" data-reply="{{ $id }}" data-preview="{{ $excerpt($msg['answer']) }}">پیگیری با آراز</button>@endif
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
                            <small @if($card['side']==='awaiting_team' && in_array($card['priority'],['urgent','high'],true)) class="ac-hot" @endif>اولویت {{ ['urgent'=>'فوری','high'=>'بالا','normal'=>'عادی','low'=>'کم'][$card['priority']] }} · {{ $card['minutes']===null?'زمان نامعلوم':fa_num($card['minutes']).' دقیقه از آخرین پیام' }}</small>
                            @if(!empty($card['reports']))
                                <div class="between"><b>مسئول پیگیری · رها</b><small>{{ $card['handoff'] }}</small></div>
                                <div class="{{ $card['blocked'] ? 'ac-hot' : 'ac-progress' }}">{{ $card['decision'] }}</div>
                                <small>بازبینی آراز · {{ fa_num($card['done']) }} از {{ fa_num(count($card['reports'])) }} گزارش پذیرفته شد</small>
                                @foreach($card['reports'] as $report)
                                    <details class="ac-plan" data-key="case-{{ $card['id'] }}-{{ $loop->index }}">
                                        <summary><b>{{ $report['name'] }}</b><span>{{ ['waiting'=>'منتظر ارجاع','paused'=>'مدیر متوقف است','unknown'=>'رسید نامعلوم','accepted'=>'پیشنهاد تأیید شد','blocked'=>'نیازمند بررسی','rejected'=>'نیازمند اصلاح'][$report['state']]??$states[$report['state']]??'نامشخص' }}</span></summary>
                                        <small>{{ $report['task'] }}</small>
                                        @if($report['answer'])<p>{{ $report['answer'] }}</p>@endif
                                        @if($report['reason'])<p class="ac-hot">{{ $report['reason'] }}</p>@endif
                                    </details>
                                @endforeach
                                <small>گزارش‌ها پیشنهاد داخلی‌اند. ارسال پاسخ و رفع مشکل جداگانه بررسی می‌شوند.</small>
                            @endif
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
                    @if(isset($mon['last']) && $mon['last']['state']!=='accepted')
                        <div class="ac-quote">
                            <b>{{ $states[$mon['last']['state']]??'نامشخص' }} · <bdi>{{ $clock($mon['last']['at'],'m/d H:i') }}</bdi></b>
                            <p>{{ $excerpt($mon['last']['brief']) }}</p>
                            @if(!empty($mon['last']['review']))<small>{{ $mon['last']['review'] }}</small>@endif
                        </div>
                    @endif
                    @if(isset($mon['accepted']['answer']))
                        <b>آخرین گزارش پذیرفته‌شده · <bdi>{{ $clock($mon['accepted']['finished']??$mon['accepted']['at'],'m/d H:i') }}</bdi></b>
                        <div class="ac-answer">{{ $mon['accepted']['answer'] }}</div>
                        @if(!$mon['accepted']['parent'])<button type="button" data-reply="{{ $mon['accepted']['id'] }}" data-preview="{{ $excerpt($mon['accepted']['answer']) }}">پیگیری با آراز</button>@endif
                    @endif
                </details>
            @endforeach
        </div>
        @if(isset($desk['gateway']))
            @php
                $gateway=$desk['gateway'];
                $lastCall=$gateway['latest'];
            @endphp
            <div class="box" data-araz-gateway>
                <div class="between"><h3>درگاه هوش مصنوعی سرورنت</h3><small dir="ltr">AI Gateway</small></div>
                @if($lastCall)
                    <p class="ac-meta">آخرین پاسخ مدل
                        <bdi>{{ $lastCall['provider']??'مسیر ثبت‌نشده' }}</bdi>
                        <bdi>{{ $clock($lastCall['at'],'H:i:s') }}</bdi>
                        @if($lastCall['ms']!==null)
                            <span>{{ fa_num(number_format($lastCall['ms']/1000,1)) }} ثانیه</span>
                        @endif
                    </p>
                @endif
                @if($gateway['incident'])
                    <p class="ac-hint">آراز از ساعت <bdi>{{ $clock($gateway['incident'],'m/d H:i') }}</bdi> به‌دلیل خطای اعتبار، OpenRouter را تا تأیید رفع مشکل کنار گذاشته است. فقط مسیرهای مجاز دیگر بررسی می‌شوند.</p>
                @elseif(!empty($desk['backupRoute']))
                    <p class="ac-hint">چند پاسخ نامعلوم ثبت شده است. آراز فعلاً مسیرهای دیگر را بررسی می‌کند.</p>
                @endif
                @if($gateway['unresolved'])
                    <p class="ac-hint">{{ fa_num($gateway['unresolved']) }} مأموریت منتظر بررسی رسید است. درخواست نامعلوم خودکار تکرار نمی‌شود.</p>
                @endif
                <details data-key="gateway-usage">
                    <summary>{{ fa_num($gateway['completed']) }} پاسخ مدل در ۲۴ ساعت گذشته</summary>
                    <small>برای {{ fa_num($gateway['receipts']) }} پاسخ، شناسهٔ پیگیری ثبت شده است. زمان هر فراخوانی از ارسال تا دریافت پاسخ محاسبه می‌شود. یک گفت‌وگو می‌تواند چند فراخوانی داشته باشد.</small>
                </details>
            </div>
        @endif
    </aside>
    <div class="ac-queue">
        @include('admin.araz-queue', ['flow'=>$desk['flow']])</div>
</div>
@if(!$fragment)
    <form class="ac-form box" action="{{ route('admin.araz-org.action') }}" method="post" enctype="multipart/form-data">
        @csrf
        <input type="hidden" name="action" value="chat">
        <input type="hidden" name="request_id" value="{{ \Illuminate\Support\Str::uuid() }}">
        <input type="hidden" name="reply_to" value="">
        <div class="between" data-context hidden><small></small><button type="button" data-clear>موضوع تازه</button></div>
        <div class="between" data-picture hidden><small></small><button type="button" data-remove>حذف تصویر</button></div>
        <div class="between">
            <select class="ac-option" name="mention" aria-label="انتخاب مدیر برای مشورت با آراز">
                <option value="">&#64; انتخاب مدیر</option>
                @foreach($rolesInChat as $roleId=>$person)
                    <option value="{{ $roleId }}" data-person="{{ $person['name'] }}">{{ $person['name'] }} · {{ $person['title'] }}</option>
                @endforeach
            </select>
            <small data-availability>{{ $desk['chatOpen']?'':'ارسال متوقف است. وضعیت مدیران و رسیدها را بررسی کنید.' }}</small>
            <button type="button" class="ac-option" data-bottom hidden>آخرین پیام ↓</button>
        </div>
        <div class="ac-field">
            <label class="ac-attach" title="پیوست خصوصی، تصویر تا ۵ مگابایت">
                <svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" aria-hidden="true"><path d="M20 11l-8 8a6 6 0 0 1-8-8l9-9a4 4 0 0 1 6 6l-9 9a2 2 0 0 1-3-3l8-8"/></svg>
                <input type="file" name="picture" accept="image/png,image/jpeg,image/webp" aria-label="پیوست تصویر خصوصی تا ۵ مگابایت">
            </label>
            <textarea id="ac-message" name="brief" rows="1" required maxlength="800" aria-label="پیام به آراز" placeholder="پیام به آراز…" dir="auto" aria-describedby="ac-privacy"></textarea>
            <button type="submit" class="primary" @disabled(!$desk['chatOpen'])>ارسال</button>
        </div>
        <p data-result role="status" hidden></p>
        <button type="button" class="ac-option" data-separate hidden>ادامهٔ ویرایش به‌عنوان پیام جدا</button>
        <div class="between">
            <small id="ac-privacy">بدون نشانی، اطلاعات مشتری یا رمز. پردازش پیام هزینه دارد.</small>
            <small class="ac-desktop"><bdi>Enter</bdi> ارسال · <bdi>Shift + Enter</bdi> سطر بعد</small>
            <small data-length hidden></small>
        </div>
        <details>
            <summary>حریم خصوصی و حافظهٔ گفت‌وگو</summary>
            <p class="ac-hint">آراز با توجه به آخرین پاسخ ادامه می‌دهد. برای تغییر مسیر «موضوع تازه» را بزنید. متن و حداکثر شش پاسخ پیشین به مدل می‌رسند. پیوست خصوصی فقط برای خودتان ذخیره می‌شود و مدل آن را نمی‌بیند. گزارش‌های پذیرفته‌شده برای ثبت در Brain فرستاده می‌شوند. تأیید پاسخ فقط نظر شما دربارهٔ همین پاسخ است. انتشار محتوا و ارسال به مشتری تأیید جداگانه می‌خواهند.</p>
        </details>
    </form>
</section>
<script>
(function(){
    'use strict';
    const root=document.getElementById('araz-chat');
    const find=selector=>root.querySelector(selector);
    const form=find('form.ac-form'), fields=form.elements, input=fields.brief, file=fields.picture;
    const context=find('[data-context]'), result=find('[data-result]'), sync=find('[data-sync]');
    const send=form.querySelector('button[type="submit"]'), jump=find('[data-bottom]'), separate=find('[data-separate]');
    const feed=()=>find('[data-chat-feed]'), stream=()=>find('[data-scroll="chat"]');
    const status=(text,error=false)=>{
        result.textContent=text;
        result.hidden=!text;
        result.className=error?'ac-hot':'ac-hint';
    };
    let sending=false, follow=true, etag='', failures=0, timer, reading=null, forceBottom=false;
    let uncertain=null;
    // Keep this in memory only. Reconcile a lost acknowledgement with an
    // authenticated GET, never by automatically repeating a chargeable POST.
    const snapshot=()=>({id:fields.request_id.value,text:input.value,manager:fields.mention.value,
        reply:fields.reply_to.value,image:file.files[0]});
    const unchanged=p=>p.id===fields.request_id.value && p.text===input.value &&
        p.manager===fields.mention.value && p.reply===fields.reply_to.value && p.image===file.files[0];
    async function receiptTag(id){
        try{
            const bytes=new TextEncoder().encode('chat-'+id);
            const hash=await crypto.subtle.digest('SHA-256',bytes);
            return Array.from(new Uint8Array(hash),n=>n.toString(16).padStart(2,'0')).join('');
        }catch{return '';}
    }
    const advanceRequest=()=>{
        uncertain=null;
        separate.hidden=true;
        send.textContent='ارسال';
        fields.request_id.value=crypto.randomUUID();
    };
    const delivered=packet=>{
        const keepDraft=!unchanged(packet);
        advanceRequest();
        if(!keepDraft){
            input.value='';file.value='';fields.mention.value='';
            setPicture();resize();selectReply('','');follow=true;forceBottom=true;
        }
        status(keepDraft?'پیام قبلی ثبت شد. ویرایش شما برای پیام بعدی حفظ شد.':'پیام ثبت شد.');
    };
    // Keep an unsubmitted resource request intact across manager updates.
    const edited=el=>Array.from(el.querySelectorAll('input:not([type="hidden"]),textarea,select')).some(n=>{
        if(n.tagName==='SELECT') return Array.from(n.options).some(o=>o.selected!==o.defaultSelected)&&
            (n.selectedIndex!==0||Array.from(n.options).some(o=>o.defaultSelected));
        if(['radio','checkbox'].includes(n.type)) return n.checked!==n.defaultChecked;
        return n.value!==n.defaultValue;
    });
    const scrollEnd=()=>{
        stream().scrollTop=stream().scrollHeight;
        jump.hidden=true;
    };
    const nearEnd=e=>e.scrollHeight-e.scrollTop-e.clientHeight<48;
    const resize=()=>{
        input.style.height='auto';
        input.style.height=Math.min(160,input.scrollHeight)+'px';
        const left=input.maxLength-input.value.length;
        find('[data-length]').hidden=left>100;
        find('[data-length]').textContent=left.toLocaleString('fa-IR')+' نویسه باقی مانده';
    };
    const selectReply=(id,preview,revise=false)=>{
        fields.reply_to.value=id;
        context.hidden=!id;
        context.querySelector('small').textContent=(revise?'درخواست اصلاح «':'در ادامهٔ «')+preview+'»';
    };
    const continueThread=()=>{
        // Never redirect an in-progress draft to a different message during a refresh.
        if(!follow||input.value||file.files.length||fields.mention.value||sending||uncertain) return;
        const id=feed().dataset.auto;
        const button=Array.from(root.querySelectorAll('[data-reply]')).find(el=>el.dataset.reply===id);
        selectReply(button?id:'',button?.dataset.preview||'');
    };
    const availability=()=>{
        const enabled=feed().dataset.enabled==='yes';
        send.disabled=!enabled||sending;
        find('[data-availability]').textContent=!enabled?'ارسال متوقف است. وضعیت مدیران و رسیدهای معلق را بررسی کنید.':
            !fields.reply_to.value&&+feed().dataset.pending?'این پیام موضوع تازه‌ای است.':'';
    };
    const setPicture=()=>{
        const note=find('[data-picture]');
        const image=file.files[0];
        const invalid=image&&(!['image/png','image/jpeg','image/webp'].includes(image.type)||image.size>5*1024*1024);
        if(invalid) {
            file.value='';
            status('یک تصویر PNG، JPG یا WebP تا ۵ مگابایت انتخاب کنید.',true);
        }
        note.hidden=!file.files.length;
        if(!note.hidden) note.querySelector('small').textContent=image.name+' · خصوصی، مدل تصویر را نمی‌بیند';
    };
    const updateRoom=()=>{
        const active=root.hasAttribute('data-room'), wide=find('[data-wide]');
        wide.setAttribute('aria-pressed',String(active));
        wide.textContent=active?'نمای عادی':'نمای متمرکز';
    };
    const toggleRoom=()=>{
        const bottom=nearEnd(stream());
        root.toggleAttribute('data-room');
        updateRoom();
        if(bottom) scrollEnd();
        root.scrollIntoView({block:'start'});
    };
    root.addEventListener('click',event=>{
        const el=event.target.closest('button');
        if(!el||sending||el.closest('.ac-queue')) return;
        if(el===separate && uncertain){
            separate.hidden=true;
            if(!unchanged(uncertain)){
                advanceRequest();
                follow=false;
                status('پیام قبلی ممکن است ثبت شده باشد. متن ویرایش‌شده هنوز ارسال نشده است.');
                input.focus();
            }
            return;
        }
        if(el.hasAttribute('data-refresh')) refresh(true);
        if(el.hasAttribute('data-wide')) toggleRoom();
        if(el===jump) scrollEnd();
        if(el.hasAttribute('data-remove')){file.value='';setPicture();}
        if(el.dataset.reply){
            follow=false;
            const revise=el.hasAttribute('data-revise');
            const preview=el.dataset.preview||'گزارش مدیر';
            selectReply(el.dataset.reply,preview,revise);
            if(revise&&!input.value) input.value='لطفاً این پاسخ را اصلاح کن. ';
            resize();availability();input.focus();
        }
        if(el.hasAttribute('data-clear')||el.dataset.fill){
            follow=false;
            selectReply('','');
            fields.mention.value='';
            if(el.dataset.fill&&!input.value) input.value=el.dataset.fill;
            resize();availability();input.focus();
        }
    });
    root.addEventListener('scroll',event=>{
        if(event.target===stream()) jump.hidden=nearEnd(event.target);
    },true);
    root.addEventListener('keydown',e=>{
        if(e.key==='Escape'&&root.hasAttribute('data-room')&&!e.isComposing) toggleRoom();
    });
    input.addEventListener('keydown',e=>{
        if(e.key!=='Enter'||e.isComposing||e.keyCode===229||e.shiftKey||e.altKey) return;
        if(matchMedia('(pointer:coarse)').matches&&!e.ctrlKey&&!e.metaKey) return;
        e.preventDefault();
        if(!e.repeat&&!send.disabled) form.requestSubmit();
    });
    function parseMention(final=false){
        if(input.value.includes('@')){
            // A typed manager name selects the same allowlisted role as the menu.
            const match=(input.value+(final?' ':'')).match(/(^|\s)@([^\s،؟.!]+)(?=[\s،؟.!])/u);
            const person=match&&Array.from(fields.mention.options).find(o=>o.dataset.person===match[2]);
            if(person&&(!fields.mention.value||fields.mention.value===person.value)){
                fields.mention.value=person.value;
                const start=match.index+match[1].length;
                input.setRangeText('',start,start+1,'preserve');
            }
        }
    }
    input.addEventListener('input',e=>{
        if(!e.isComposing) parseMention();
        resize();
    });
    input.addEventListener('paste',e=>{
        const image=Array.from(e.clipboardData?.files||[]).find(f=>f.type.startsWith('image/'));
        if(!image||file.files.length||!window.DataTransfer) return;
        e.preventDefault();
        const transfer=new DataTransfer();
        transfer.items.add(image);
        file.files=transfer.files;
        setPicture();
    });
    file.addEventListener('change',setPicture);
    const headers={'X-Requested-With':'XMLHttpRequest'};
    const network={mode:'same-origin',credentials:'same-origin',redirect:'error',cache:'no-store'};
    function schedule(){
        clearTimeout(timer);
        if(document.hidden||sending||reading) return;
        const pending=Number(feed().dataset.pending)>0 || (uncertain && Date.now()<uncertain.until);
        const delay=failures?Math.min(90000,5000*2**failures):(pending?2200:30000);
        timer=setTimeout(()=>refresh(),delay);
    }
    function updateCounters(response){
        for(const [name,selector] of [['X-Araz-Open','[data-araz-open]'],['X-Araz-Progress','[data-araz-progress]']]){
            const value=response.headers.get(name);
            if(value!==null&&/^\d+$/.test(value)){
                document.querySelectorAll(selector).forEach(n=>n.textContent=Number(value).toLocaleString('fa-IR'));
            }
        }
    }
    function render(next){
        const old=feed(), log=stream(), incoming=next.querySelector('[data-scroll="chat"]');
        if(!incoming) throw Error();
        const positions=new Map(Array.from(old.querySelectorAll('[data-scroll]'),n=>[n.dataset.scroll,n.scrollTop]));
        const bottom=nearEnd(log);
        const first=Array.from(log.children).find(n=>n.getBoundingClientRect().bottom>=log.getBoundingClientRect().top);
        const offset=first?.getBoundingClientRect().top;
        const toggles=new Map(Array.from(old.querySelectorAll('details[data-key]'),n=>[n.dataset.key,n.open]));
        for(const n of next.querySelectorAll('details')) if(toggles.has(n.dataset.key)) n.open=toggles.get(n.dataset.key);
        // Keep unchanged turns in place. A heartbeat must not re-announce the entire history or reload private images.
        const items=new Map(Array.from(log.children,n=>[n.dataset.thread,n]));
        const latest=Array.from(incoming.children);
        if(uncertain?.tag && latest.some(n=>n.dataset.receipt===uncertain.tag)){
            delivered(uncertain);
        }
        const ids=new Set(latest.map(n=>n.dataset.thread));
        for(const [id,n] of items) if(!ids.has(id)) n.remove();
        let changed=false;
        for(const node of latest){
            const existing=items.get(node.dataset.thread);
            if(!existing){log.append(node);changed=true;}
            else if(!existing.isEqualNode(node)){
                const key=existing.querySelector('summary:focus')?.parentElement?.dataset.key;
                existing.replaceWith(node);
                if(key) Array.from(node.querySelectorAll('summary')).find(n=>n.parentElement.dataset.key===key)?.focus({preventScroll:true});
                changed=true;
            }
        }
        Object.assign(old.dataset,next.dataset);
        const label=next.querySelector('.ac-bar small').textContent;
        if(find('.ac-bar small').textContent!==label) find('.ac-bar small').textContent=label;
        let deferred=false;
        for(const selector of ['[data-priority]','.ac-side','.ac-inbox','.ac-queue']){
            const current=find(selector), newer=next.querySelector(selector);
            if(!current||!newer) continue;
            if(current.isEqualNode(newer)) continue;
            if(current.matches(':focus-within')||edited(current)) deferred=true;
            else current.replaceWith(newer);
        }
        for(const n of old.querySelectorAll('[data-scroll]')){
            if(n!==log) n.scrollTop=positions.get(n.dataset.scroll)||0;
        }
        if(bottom||forceBottom) scrollEnd();
        else{
            if(first?.isConnected) log.scrollTop+=first.getBoundingClientRect().top-offset;
            else log.scrollTop=positions.get('chat')||0;
            if(changed) jump.hidden=false;
        }
        forceBottom=false;
        continueThread();availability();
        return !deferred;
    }
    function busyReading(){
        const selected=window.getSelection();
        return (selected&&!selected.isCollapsed&&root.contains(selected.anchorNode))||
            document.activeElement.matches('#araz-chat .ac-stream :is(button,a)');
    }
    async function refresh(manual=false){
        clearTimeout(timer);
        if(document.hidden||sending||reading||(!manual&&busyReading())){schedule();return;}
        const aborter=new AbortController();
        reading=aborter;
        const timeout=setTimeout(()=>aborter.abort(),12000);
        try{
            const r=await fetch(root.dataset.poll,{...network,headers:{...headers,...(etag&&!manual?{'If-None-Match':etag}:{})},signal:aborter.signal});
            if(!r.ok&&r.status!==304) throw Error();
            if(r.status!==304){
                const next=new DOMParser().parseFromString(await r.text(),'text/html').querySelector('[data-chat-feed]');
                if(!next) throw Error();
                if(reading!==aborter||sending||(!manual&&busyReading())) return;
                etag=render(next)?(r.headers.get('ETag')||''):'';
            }
            updateCounters(r);
            sync.textContent='آخرین دریافت · '+new Date().toLocaleTimeString('fa-IR',{timeZone:'Asia/Tehran'});
            failures=0;
        }catch(e){
            if(reading===aborter){
                failures++;
                sync.textContent='دریافت ناموفق بود. تلاش دوباره خودکار است.';
            }
        }finally{
            clearTimeout(timeout);
            if(reading===aborter){reading=null;schedule();}
        }
    }
    document.addEventListener('visibilitychange',()=>{
        clearTimeout(timer);
        if(!document.hidden) refresh();
    });
    window.addEventListener('online',()=>refresh());
    root.addEventListener('submit',async e=>{
        const source=e.target, chat=source===form;
        if(!chat&&!source.matches('form[data-ack]')) return;
        e.preventDefault();
        if(sending) return;
        if(chat&&!input.value.trim()){input.focus();status('متن پیام را بنویسید.',true);return;}
        if(chat) parseMention(true);
        if(chat&&input.value.includes('@')){status('مدیر را از فهرست انتخاب کنید و نشانی یا مشخصات شخصی را ننویسید.',true);return;}
        if(chat && uncertain && !unchanged(uncertain)){
            separate.hidden=false;
            status('رسید قبلی هنوز مشخص نیست. برای تلاش دوباره متن، مدیر، پاسخ و پیوست قبلی را حفظ کنید. برای پیام جدا ابتدا ویرایش را تأیید کنید.',true);
            return;
        }
        const packet=chat?snapshot():null;
        const body=new FormData(source);
        if(chat&&!file.files.length) body.delete('picture');
        if(!chat){
            if(!e.submitter) return;
            body.set('ack',e.submitter.value);
        }
        const attempt=new AbortController(), timeout=setTimeout(()=>attempt.abort(),30000);
        sending=true;
        clearTimeout(timer);
        reading?.abort();
        reading=null;
        const controls=Array.from(root.querySelectorAll('.ac-form :is(button,textarea,select,input[type="file"]),[data-ack] button')).filter(n=>!n.disabled);
        controls.forEach(n=>n.disabled=true);
        status(chat?'در حال ارسال پیام…':'در حال ثبت نظر…');
        let success=false;
        try{
            const response=await fetch(source.getAttribute('action'),{...network,method:'POST',headers:{...headers,Accept:'application/json'},body,signal:attempt.signal});
            const data=await response.json().catch(()=>null);
            if(!response.ok){
                const messages={403:'دسترسی به گفت‌وگو ممکن نیست.',409:'وضعیت تغییر کرده است. پیام‌ها را به‌روز کنید و موضوع را دوباره انتخاب کنید.',
                    413:'حجم تصویر بیش از حد مجاز است.',419:'نشست پایان یافته است. صفحه را دوباره باز کنید.',422:data?.errors?.mention?'مدیر انتخاب‌شده فعلاً امکان دریافت مأموریت ندارد.':
                        (data?.errors?.picture?'تصویر قابل پذیرش نیست. قالب و حجم آن را بررسی کنید.':'متن را بررسی کنید. نشانی و اطلاعات حساس مجاز نیست.'),
                    429:'کمی صبر کنید و دوباره امتحان کنید.'};
                if(!messages[response.status]) throw Error();
                if(chat&&response.status===409&&!uncertain) advanceRequest();
                status(messages[response.status],true);
                return;
            }
            if(!data||!/^[a-f0-9]{24}$/.test(data.id)) throw Error();
            if(chat) delivered(packet);
            else status('نظر شما دربارهٔ پاسخ ثبت شد.');
            success=true;
        }catch(error){
            // Ambiguous delivery: preserve the same request UUID and draft on retry.
            if(chat){
                uncertain={...packet,tag:await receiptTag(packet.id),until:Date.now()+24000};
                send.textContent='تلاش دوباره';
                status('رسید به دست نرسید. ثبت پیام را بررسی می‌کنم. برای ارسال مجدد با همان شناسه، پیام را تغییر ندهید و «تلاش دوباره» را بزنید.',true);
            }else status('رسید نظر به دست نرسید. وضعیت پاسخ را دوباره بررسی کنید.',true);
        }finally{
            clearTimeout(timeout);
            controls.forEach(n=>n.disabled=false);
            sending=false;
            availability();
            if(chat&&success&&!matchMedia('(pointer:coarse)').matches) input.focus({preventScroll:true});
            await refresh(true);
            if(success&&!failures) status('');
        }
    });
    scrollEnd();continueThread();availability();resize();setPicture();schedule();
})();
</script>
@endif
