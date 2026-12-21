@php
    $deskManager = auth('web')->user()?->isAdmin();
    $deskLines = $deskManager ? \App\Http\Controllers\Admin\CallHistoryController::lines() : [];
    $deskRefs = $deskManager && \Illuminate\Support\Facades\Schema::hasTable('reception_call_notes')
        ? \App\Models\ReceptionCallNote::whereIn('call_reference_id', $calls->pluck('call_reference_id'))
            ->pluck('call_reference_id')->flip() : collect();
@endphp
<ol class="sn-timeline">
@foreach($calls as $call)
    @php
        if ($deskManager && ! $call->ended_at) {
            $call = app(\App\Services\CloudPhone\ReceptionCallRecovery::class)->forHistory($call, $deskLines);
        }
        $incoming = $call->direction === 'incoming';
        $deskAllowed = $deskManager && $incoming && in_array($call->callee_extension, $deskLines, true)
            && $call->started_at && ($profileId === null || ($call->isConfidentMatch() && (int) $call->customer_id === $profileId));
        $deskQuery = $profileId === null ? '' : '?customer='.$profileId;
        $duration = $call->duration_seconds;
    @endphp
    <li id="call-{{ $call->id }}">
        <div class="sn-call-line">
            <div class="sn-call-time">
                <svg class="icon"><use href="#i-phone"/></svg>
                <div><strong>{{ sdate_full($call->started_at) }}</strong>
                    <small>{{ ['incoming'=>'ورودی', 'outgoing'=>'خروجی'][$call->direction] ?? 'جهت نامشخص' }}
                        @if($duration !== null) · <bdi dir="ltr">{{ fa_num(gmdate($duration >= 3600 ? 'H:i:s' : 'i:s', $duration)) }}</bdi>@endif
                        @if($call->was_transferred) · منتقل شد @endif
                        @if($call->menu_name) · {{ $call->menu_name }} @endif
                        @if($call->initiation_source) · {{ $call->initiation_source }} @endif
                    </small>
                </div>
            </div>
            <div>
                @if($report ?? false)
                    @if($call->customer)
                        <a class="sn-desk-link" href="/admin/customers/{{ $call->customer->id }}#calls">{{ $call->customer->displayName() }}</a>
                    @elseif($call->match_confidence === 'many')
                        <span>چند مشتری خوردند</span>
                    @else
                        <span>ناشناس</span>
                    @endif
                @endif
                <small><bdi dir="ltr">{{ $call->caller_number ?: '—' }}</bdi>
                    @if($call->transferred_to_number) ← <bdi dir="ltr">{{ $call->transferred_to_number }}</bdi> @endif
                    @if($call->customer_id && !$call->isConfidentMatch()) · تطبیق نامطمئن @endif
                </small>
            </div>
            <span class="sn-state {{ $call->answered === false ? 'miss' : ($call->answered ? 'answered' : '') }}">
                {{ $call->answered === null ? ($call->ended_at || ($call->last_event_at ?? $call->started_at)?->lt(now()->subHours(2)) ? 'نتیجه نامشخص' : 'در جریان') : ($call->answered ? 'پاسخ داده شد' : 'بی‌پاسخ') }}
            </span>
        </div>
        @if($deskAllowed)
            <details class="sn-conversation" data-info="/admin/calls/{{ $call->id }}/desk{{ $deskQuery }}" data-audio="/admin/calls/{{ $call->id }}/audio{{ $deskQuery }}">
                <summary><svg class="icon"><use href="#i-headset"/></svg> جزئیات پذیرش
                    @if($deskRefs->has($call->call_reference_id))<span>یادداشت منشی</span>@endif
                    @if($call->ended_at && \Illuminate\Support\Str::isUuid($call->recording_id))<span>صدای ضبط‌شده</span>@endif
                </summary>
                <div class="sn-conversation-body" aria-live="polite"></div>
            </details>
        @endif
    </li>
@endforeach
</ol>
@if($deskManager)
<script>
(() => {
    const message = (parent, tag, content) => {
        const node = document.createElement(tag);
        node.textContent = content;
        parent.append(node);
        return node;
    };
    const get = async url => {
        const res = await fetch(url, {headers:{Accept:'application/json'},cache:'no-store',redirect:'error'});
        if (!res.ok) throw new Error(String(res.status));
        return res.json();
    };
    for (const panel of document.querySelectorAll('.sn-conversation')) {
        const body = panel.querySelector('.sn-conversation-body');
        if (location.hash==='#'+panel.closest('li').id) panel.open=true;
        panel.addEventListener('toggle', async () => {
            if (!panel.open) { body.querySelector('audio')?.pause(); return; }
            if (panel.dataset.loading) return;
            panel.dataset.loading = '1';
            body.textContent = 'در حال دریافت جزئیات…';
            try {
                const {note,recording,transcript} = await get(panel.dataset.info);
                body.replaceChildren();
                if (note) {
                    message(body,'strong',['یادداشت منشی',note.editor,note.time].filter(Boolean).join(' · '));
                    if (note.name) message(body,'small','نام اعلام‌شده · '+note.name);
                    message(body,'p',note.summary).dir = 'auto';
                } else message(body,'p','یادداشتی ثبت نشده است.');
                if (recording === 'pending') { message(body,'small','پایان تماس هنوز ثبت نشده است.'); return; }
                if (recording === 'unavailable') message(body,'small','در بررسی قبلی ضبطی پیدا نشد.');
                if (recording === 'available' || transcript) {
                    const draft=message(body,'div','');
                    const label=message(draft,'strong','متن پیشنهادی مکالمه · نیازمند بازبینی');
                    const copy=message(draft,'p','');
                    copy.dir='auto'; copy.style.whiteSpace='pre-line';
                    const status=message(draft,'small','');
                    const button=message(draft,'button','تبدیل صدای فارسی به متن');
                    button.type='button';
                    let state=transcript||{part:0};
                    const show=()=>{
                        copy.textContent=state.text||'';
                        button.hidden=!!(state.done || state.pending);
                        if(button.hidden) button.style.display='none';
                        if(state.part) button.textContent='ادامهٔ تبدیل';
                        status.textContent=state.pending ? 'نتیجهٔ درخواست قبلی نامشخص است. برای جلوگیری از هزینهٔ تکراری متوقف شد.' :
                            state.done ? (state.text ? 'متن ماشینی است. نام‌ها و عددها را با صدا تطبیق دهید.' : 'گفتاری شناسایی نشد.') :
                            'استودیو · Whisper Large v3 · پردازش در DeepInfra · حداکثر ۱۵ دقیقه';
                    };
                    show();
                    button.addEventListener('click',async()=>{
                        if(button.disabled || !confirm('صدای همین تماس برای تبدیل به متن به DeepInfra ارسال می‌شود. در صورت داشتن مجوز پردازش ادامه دهید. هزینه از اعتبار شرکت است.'))return;
                        button.disabled=true;
                        try{
                            while(!state.done && !state.pending && panel.open) {
                                const i=state.part;
                                status.textContent='پردازش بخش '+(i+1).toLocaleString('fa-IR')+'…';
                                const url=panel.dataset.info.replace('/desk','/transcript');
                                const res=await fetch(url,{method:'POST',redirect:'error',cache:'no-store',
                                    headers:{'X-CSRF-TOKEN':document.querySelector('meta[name=csrf-token]').content,
                                        Accept:'application/json','Content-Type':'application/json'},
                                    body:JSON.stringify({part:i,accept:true})});
                                if(!res.ok)throw Error();
                                state=await res.json();
                                show();
                                if(!state.pending && !state.done && !(state.part>i))throw Error();
                            }
                        } catch {
                            status.textContent='تبدیل متوقف شد. برای بررسی نتیجه صفحه را تازه کنید.';
                            return;
                        }
                        button.disabled=false;
                    });
                }
                const play = message(body,'button',recording === 'available' ? 'پخش مکالمه' : 'بررسی و پخش ضبط');
                play.type = 'button';
                play.className = 'btn btn-glass';
                const status = message(body,'small','');
                play.onclick = async () => {
                    play.disabled = true;
                    status.textContent = 'در حال دریافت صدا…';
                    try {
                        const url = new URL(panel.dataset.audio,location.origin);
                        if (recording !== 'available') {
                            url.searchParams.set('check','1');
                            await get(url);
                        }
                        if (!panel.open) { play.disabled=false; status.textContent=''; return; }
                        const audio = document.createElement('audio');
                        audio.controls = true;
                        audio.preload = 'none';
                        audio.setAttribute('aria-label','صدای مکالمه');
                        audio.src = panel.dataset.audio;
                        audio.onplaying = () => {
                            if (!panel.open) { audio.pause(); return; }
                            document.querySelectorAll('.sn-conversation audio').forEach(el => {if (el !== audio) el.pause();});
                        };
                        audio.onerror = () => {
                            status.textContent = 'دریافت صدا ممکن نشد. دوباره تلاش کنید.';
                            audio.remove(); play.hidden = false; play.disabled = false;
                        };
                        body.append(audio); play.hidden=true; status.textContent='';
                        audio.play().catch(()=>{});
                    } catch (e) {
                        status.textContent = e.message === '404' ? 'ضبطی برای این تماس پیدا نشد.' : 'دریافت صدا ممکن نشد.';
                        play.disabled=false;
                    }
                };
            } catch (e) {
                body.textContent = e.message === '404' ? 'تطبیق تماس با پرونده تأیید نشد.' : 'دریافت جزئیات ممکن نشد. بخش را ببندید و دوباره باز کنید.';
                delete panel.dataset.loading;
            }
        });
    }
    document.querySelectorAll('.ct-tab:not([data-tab="calls"])').forEach(tab => tab.addEventListener('click', () =>
        document.querySelectorAll('.sn-conversation').forEach(panel => panel.open=false)));
})();
</script>
@endif
