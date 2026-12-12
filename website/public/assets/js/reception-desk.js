(() => {
    'use strict';
    const desk = document.getElementById('desk');
    if (!desk) return;
    const $ = id => document.getElementById(id);
    const fullscreenButton = $('fullscreen');
    if (fullscreenButton && document.fullscreenEnabled && document.documentElement.requestFullscreen) {
        const syncFullscreen = () => {
            const active = Boolean(document.fullscreenElement);
            fullscreenButton.setAttribute('aria-pressed', String(active));
            $('fullscreen-label').textContent = active ? 'خروج از تمام‌صفحه' : 'تمام‌صفحه';
        };
        fullscreenButton.hidden = false;
        document.addEventListener('fullscreenchange', syncFullscreen);
        syncFullscreen();
        fullscreenButton.addEventListener('click', async () => {
            try {
                if (document.fullscreenElement) await document.exitFullscreen();
                else await document.documentElement.requestFullscreen();
            } catch {
                notice('مرورگر اجازهٔ تغییر حالت تمام‌صفحه را نداد.', true);
            }
        });
    }
    const guide = $('faq-list')?.closest('details');
    if (guide && window.matchMedia('(min-width: 900px)').matches) guide.open = true;

    const fmt = new Intl.NumberFormat('fa-IR');
    const dateTime = new Intl.DateTimeFormat('fa-IR-u-ca-persian', {timeZone:'Asia/Tehran', dateStyle:'medium', timeStyle:'medium'});
    const dateOnly = new Intl.DateTimeFormat('fa-IR-u-ca-persian', {timeZone:'Asia/Tehran', dateStyle:'medium'});
    const statuses = {incoming:'تماس ورودی',ended:'پایان‌یافته',missed:'بی‌پاسخ',unknown:'پایان تأیید نشده',active:'فعال',awaiting_provision:'در انتظار تحویل',suspended:'معلق',expired:'منقضی',pending:'در انتظار',failed:'ناموفق',provision_failed:'خطای تحویل',transferring:'در حال انتقال'};
    const state = {rows:[], recent:[], selection:null, detail:null, loaded:false, dirty:false, saving:false, polling:false, page:0, more:false, drafts:new Map(), titles:new Map(), detailSeq:0, ready:false};
    const notice = (s,warn=false) => { $('notice').hidden=!s; $('notice').textContent=s; $('notice').classList.toggle('warn',warn); };
    const pill = (s,type) => { $('connection').textContent=s; $('connection').className='pill'+(type?' '+type:''); };
    const date = (v, only=false) => { const d = new Date(v); return v && Number.isFinite(d.getTime()) ? (only?dateOnly:dateTime).format(d) : '—'; };
    const money = n => Number.isSafeInteger(n) ? fmt.format(n)+' تومان' : 'نامشخص';
    const duration = n => {
        if (!Number.isFinite(n)) return '—';
        const s=Math.max(0,Math.floor(n));
        return [Math.floor(s/3600), Math.floor(s%3600/60), s%60].map(v=>String(v).padStart(2,'0')).join(':');
    };
    const detailUrl = id => desk.dataset.detail.replace(/\/0$/, '/'+String(Number(id)));
    const arazForm = $('araz-form');
    let arazRequest;
    function clearAraz() {
        arazRequest?.abort();
        arazRequest = null;
        if (!arazForm) return;
        arazForm.reset();
        $('araz-result').textContent = '';
        arazForm.querySelector('button').disabled = false;
    }
    const foldSearch = value => value.toLocaleLowerCase('fa').replace(/ي/g,'ی').replace(/ك/g,'ک').replace(/ؤ/g,'و')
        .replace(/[\u064b-\u065f]/g,'').replace(/[^\p{L}\p{N}]+/gu,' ').trim();
    const arazKey = value => foldSearch(value).replace(/ /g,'');
    $('araz-question')?.addEventListener('input', () => {
        arazRequest?.abort();
        arazRequest = null;
        arazForm.querySelector('button').disabled = false;
        $('araz-result').textContent = '';
    });
    arazForm?.addEventListener('submit', async event => {
        event.preventDefault();
        const field = $('araz-question'), result = $('araz-result');
        const question = field.value.trim();
        if (question.length < 3 || arazRequest) return;
        const key = arazKey(question);
        const quick = [...$('araz-examples').options].find(option => arazKey(option.value) === key);
        if (quick?.dataset.answer) {
            result.textContent = quick.dataset.answer;
            field.select();
            return;
        }
        const controller = new AbortController();
        arazRequest = controller;
        const button = arazForm.querySelector('button');
        button.disabled = true;
        result.textContent = 'آراز داره راهنما رو بررسی می‌کنه…';
        const clock = setTimeout(() => controller.abort(), 5200);
        try {
            const response = await request(arazForm.getAttribute('action'), {
                method:'POST', signal:controller.signal,
                headers:{'Content-Type':'application/json','X-CSRF-TOKEN':document.querySelector('meta[name=csrf-token]').content},
                body:JSON.stringify({question})
            });
            if (arazRequest === controller) {
                result.textContent = response.answer;
                field.select();
            }
        } catch (error) {
            if (arazRequest !== controller) return;
            result.textContent = error.auth || error.status === 419 ? 'برای ادامه دوباره وارد میز بشید.'
                : error.status === 429 ? 'تعداد سؤال‌ها زیاده. تا چند لحظهٔ دیگه از راهنمای پاسخ‌گویی استفاده کنید.'
                : 'پاسخ آراز نرسید. از راهنمای پاسخ‌گویی استفاده کنید یا درخواست بررسی کارشناس رو ثبت کنید.';
        } finally {
            clearTimeout(clock);
            if (arazRequest === controller) {
                arazRequest = null;
                button.disabled = false;
            }
        }
    });
    const usualTitle = document.title;
    let activeRings = new Set(), audioContext = null, alertsOn = false, notification = null;
    const ringToggle = $('ring-toggle');
    // The preference belongs to this desk browser. Audio and notification
    // permission are separate, transient capabilities and never overwrite it.
    const alertKey = 'servernet.reception.alerts.v1';
    const ringHint = make('span', '', 'small muted');
    ringHint.setAttribute('role', 'status');
    ringHint.hidden = true;
    ringToggle.after(ringHint);
    let storageFailed = false, waitingRing = null;
    function chime() {
        if (!alertsOn || audioContext?.state !== 'running') return;
        for (const [offset, frequency] of [[0, 660], [.2, 880]]) {
            const osc = audioContext.createOscillator(), volume = audioContext.createGain();
            const t = audioContext.currentTime + offset;
            osc.frequency.value = frequency;
            volume.gain.setValueAtTime(.001, t);
            volume.gain.exponentialRampToValueAtTime(.13, t + .025);
            volume.gain.exponentialRampToValueAtTime(.001, t + .18);
            osc.connect(volume); volume.connect(audioContext.destination);
            osc.start(t); osc.stop(t + .2);
        }
    }
    function renderAlerts() {
        ringToggle.setAttribute('aria-pressed', String(alertsOn));
        ringToggle.textContent = alertsOn ? 'خاموش‌کردن زنگ و اعلان' : 'فعال‌کردن زنگ و اعلان';
        const hints = [];
        if (storageFailed) hints.push('ذخیرهٔ تنظیم زنگ در این مرورگر ممکن نشد.');
        if (alertsOn) {
            if (!audioContext) hints.push('صدای زنگ در دسترس نیست.');
            else if (audioContext.state !== 'running') hints.push('برای شنیدن زنگ روی صفحه کلیک کنید.');
            if (!window.Notification || Notification.permission !== 'granted') hints.push('اعلان مرورگر مجاز نیست.');
        }
        ringHint.textContent = hints.join(' ');
        ringHint.hidden = !hints.length;
    }
    function soundStateChanged() {
        renderAlerts();
        if (alertsOn && audioContext?.state === 'running' && activeRings.has(waitingRing)) {
            waitingRing = null;
            chime();
        }
    }
    function startSound(preview = false) {
        if (!alertsOn) return;
        try {
            if (!audioContext || audioContext.state === 'closed') {
                const Audio = window.AudioContext || window.webkitAudioContext;
                audioContext = Audio ? new Audio() : null;
                if (audioContext) audioContext.onstatechange = soundStateChanged;
            }
            // A blocked resume can stay pending until the next gesture. Never
            // wait for it before saving the setting or allowing a manual mute.
            if (audioContext && audioContext.state !== 'running') {
                audioContext.resume().then(() => {
                    if (preview && !activeRings.size) chime();
                    soundStateChanged();
                }, renderAlerts);
            } else if (preview) chime();
        } catch { /* Notification delivery can still work without audio. */ }
        soundStateChanged();
    }
    function setAlerts(enabled, manual = false) {
        alertsOn = enabled;
        if (!enabled) {
            waitingRing = null;
            notification?.close();
            notification = null;
            renderAlerts();
            return;
        }
        startSound(manual);
        if (manual && window.Notification?.permission === 'default') {
            try { Promise.resolve(Notification.requestPermission()).then(renderAlerts, renderAlerts); }
            catch { renderAlerts(); }
        }
    }
    function restoreAlerts() {
        let value;
        try { value = localStorage.getItem(alertKey); }
        catch { return; }
        storageFailed = false;
        setAlerts(value === '1');
    }
    ringToggle.addEventListener('click', () => {
        const enabled = !alertsOn;
        try { localStorage.setItem(alertKey, enabled ? '1' : '0'); storageFailed = false; }
        catch { storageFailed = true; }
        setAlerts(enabled, true);
    });
    window.addEventListener('storage', e => {
        if (e.key === alertKey || e.key === null) restoreAlerts();
    });
    window.addEventListener('pageshow', e => { if (e.persisted) restoreAlerts(); });
    function unlockSound(e) {
        if (alertsOn && audioContext?.state !== 'running' && !ringToggle.contains(e.target)) startSound();
    }
    document.addEventListener('click', unlockSound, true);
    document.addEventListener('keydown', unlockSound, true);
    restoreAlerts();
    function updateRings(rows) {
        const ringing = rows.filter(row => row.ringing === true);
        const fresh = ringing.find(row => !activeRings.has(row.id));
        activeRings = new Set(ringing.map(row => row.id));
        if (!activeRings.has(waitingRing)) waitingRing = null;
        if (!ringing.length) {
            document.title = usualTitle;
            notification?.close(); notification = null;
            return;
        }
        document.title = '☎ تماس ورودی | میز منشی';
        if (!fresh) return;
        if (loadingTrack) stopPlayback(); else audio.pause();
        if (!alertsOn) return;
        waitingRing = fresh.id;
        startSound();
        // A visible desk can still be silent after a reload until the first
        // gesture. Use the existing permission for that gap as well.
        const needsNotice = document.hidden || audioContext?.state !== 'running';
        if (needsNotice && window.Notification?.permission === 'granted') {
            try {
                notification?.close();
                const body = document.hidden ? 'برای پاسخ‌گویی میز منشی را باز کنید.' : 'برای شنیدن زنگ روی صفحهٔ میز کلیک کنید.';
                notification = new Notification('تماس ورودی سرورنت', {body, tag:'servernet-reception'});
                notification.onclick = () => { window.focus(); notification?.close(); };
            } catch { /* The case still displays the active call. */ }
        }
    }
    const player = $('recording-player'), audio = $('recording-audio'), seek = $('audio-seek');
    let playback = 0, trackId = null, loadingTrack = false;
    const shortTime = seconds => Number.isFinite(seconds) ? duration(seconds).replace(/^00:/,'') : '--:--';
    function syncPlayer() {
        const ready = Number.isFinite(audio.duration) && audio.duration > 0;
        seek.disabled = !ready;
        seek.max = ready ? audio.duration : 1;
        seek.value = ready ? audio.currentTime : 0;
        seek.style.setProperty('--played', (ready ? 100*audio.currentTime/audio.duration : 0)+'%');
        $('audio-current').textContent = shortTime(audio.currentTime);
        $('audio-total').textContent = shortTime(audio.duration);
        const button = $('calls').querySelector('.history-entry[data-call="'+trackId+'"] .recording-play');
        if (button) labelPlay(button);
    }
    function labelPlay(button) {
        const current = Number(button.dataset.id) === trackId;
        const playing = current && !audio.paused && !audio.ended;
        const checking = current && loadingTrack;
        const label = checking ? 'در حال دریافت' : playing ? 'مکث' : button.dataset.ready === 'yes' || current ? 'پخش' : 'بررسی ضبط';
        button.disabled = checking;
        button.dataset.icon = playing ? 'pause' : 'play';
        button.textContent = label;
        button.setAttribute('aria-label', label + ' مکالمه ' + button.dataset.label);
    }
    for (const event of ['timeupdate','durationchange','loadedmetadata','play','playing','pause','ended']) {
        audio.addEventListener(event, syncPlayer);
    }
    seek.addEventListener('input', () => { if (!seek.disabled) audio.currentTime = Number(seek.value); });
    $('audio-speed').addEventListener('click', () => {
        const speeds = [1, 1.25, 1.5, 2];
        audio.playbackRate = speeds[(speeds.indexOf(audio.playbackRate) + 1) % speeds.length];
        $('audio-speed').textContent = audio.playbackRate + '×';
    });
    function stopPlayback() {
        ++playback;
        loadingTrack = false;
        audio.pause();
        audio.removeAttribute('src'); audio.load();
        audio.playbackRate = 1;
        $('audio-speed').textContent = '1×';
        $('recording-status').textContent = '';
        player.hidden = true;
        $('player-park').append(player);
        syncPlayer();
        trackId = null;
    }
    audio.addEventListener('error', () => {
        if (audio.getAttribute('src')) $('recording-status').textContent = 'پخش فایل ممکن نشد. دوباره تلاش کنید.';
        syncPlayer();
    });
    async function playRecording(row, entry) {
        if (trackId === row.id && !audio.paused) { audio.pause(); return; }
        if (trackId !== row.id || audio.error) {
            stopPlayback();
            trackId = row.id;
            entry.append(player);
        }
        const seq = playback, status = $('recording-status');
        const url = detailUrl(row.id) + '/recording';
        player.hidden = false;
        status.textContent = '';
        try {
            if (!audio.getAttribute('src')) {
                if (row.recording_status !== 'available') {
                    loadingTrack = true;
                    syncPlayer();
                    const result = await request(url + '?check=1');
                    if (seq !== playback) return;
                    const listed = state.rows.find(item => item.id === row.id);
                    if (listed) listed.recording_status = result.available ? 'available' : 'unavailable';
                    if (!result.available) { stopPlayback(); list(state.rows); return; }
                    list(state.rows);
                }
                if (seq !== playback) return;
                audio.src = url;
            }
            if (audio.ended) audio.currentTime = 0;
            await audio.play();
        } catch (error) {
            if (seq === playback && error.name !== 'AbortError') {
                status.textContent = error.name === 'NotAllowedError' ? 'برای شروع دوباره پخش را بزنید.' : 'دریافت ضبط تماس ممکن نشد. دوباره تلاش کنید.';
            }
        } finally {
            if (seq === playback) { loadingTrack = false; syncPlayer(); }
        }
    }
    function clearDesk() {
        closeReport(true);
        $('live-tickets').replaceChildren();$('hosting-results').replaceChildren();
        updateRings([]);
        state.recent = [];
        state.titles.clear();
        stopPlayback();
        clearAraz();
        state.ready=false;state.detailSeq++;state.rows=[];state.selection=null;state.detail=null;state.loaded=false;state.dirty=false;state.page=0;state.more=false;state.drafts.clear();
        renderSwitcher();
        $('calls').replaceChildren();$('pages').hidden=true;$('selected').hidden=true;$('empty').hidden=false;
        $('customer-name').textContent='';$('match-status').textContent='';$('greeting').textContent='';
        $('number').textContent='';$('started').textContent='';$('ended').textContent='';$('duration').textContent='—';$('last-event').textContent='';
        $('customer-data').hidden=true;$('balance').textContent='—';$('available').textContent='—';$('services').replaceChildren();
        resetNoteForm();$('save-state').textContent='';$('reload').hidden=true;
    }
    const authFailure = () => { clearDesk(); pill('نشست منقضی شده یا دسترسی قطع شده','error'); notice('برای ادامه دوباره وارد شوید.',true); };
    async function request(url, options={}) {
        const response = await fetch(url,{credentials:'same-origin',cache:'no-store',...options,headers:{'Accept':'application/json',...(options.headers||{})}});
        if (response.status===401 || response.status===403 || response.redirected) { authFailure(); const error=new Error('ورود مجدد لازم است.');error.auth=true;throw error; }
        const json = await response.json().catch(()=>({}));
        if (!response.ok) { const error=new Error(json.message||'خطا در دریافت اطلاعات');error.status=response.status;throw error; }
        return json;
    }
    function make(tag, text, cls) { const el=document.createElement(tag);if(text!==undefined)el.textContent=text;if(cls)el.className=cls;return el; }
    const callerName = $('caller-name');
    const manualLabel = $('name-label').textContent;
    function resetNoteForm() {
        callerName.value = '';
        callerName.readOnly = false;
        callerName.disabled = true;
        $('name-label').textContent = manualLabel;
        $('summary').value = '';
        $('summary').disabled = true;
        $('save').disabled = true;
    }
    function registeredName(detail) {
        return detail.match === 'exact' ? detail.customer?.name?.trim() : '';
    }
    // The profile name belongs to the current exact match only. Keep the
    // independently reported name in drafts and notes if the match changes.
    function reportedName() {
        if (!registeredName(state.detail)) return callerName.value;
        return state.drafts.get(state.selection)?.name ?? state.detail.note?.caller_name ?? '';
    }
    function storeDraft() {
        if (state.selection && state.loaded && state.dirty) {
            state.drafts.set(state.selection,{call:state.detail.call,name:reportedName(),summary:$('summary').value,version:state.drafts.get(state.selection)?.version??state.detail?.note?.version??0});
        }
    }
    // Keep active calls independent of the history page and key all edits by call ID.
    function renderSwitcher() {
        const host = $('call-switcher');
        const live = new Map(state.recent.filter(row => row.state === 'incoming')
            .reverse().map(row => [row.id, row]));
        const choices = new Map(live);
        for (const [id, draft] of state.drafts) {
            if (!choices.has(id)) choices.set(id, draft.call);
        }
        host.hidden = choices.size === 0 || (choices.size === 1 && choices.has(state.selection));
        if (host.hidden) {
            host.replaceChildren();
            return;
        }
        const numbers = [...choices.values()].map(row => row.number);
        const buttons = new Map([...host.children].map(button => [Number(button.dataset.id), button]));
        let index = 0;
        for (const [id, row] of choices) {
            const active = live.has(id);
            const duplicate = numbers.indexOf(row.number) !== numbers.lastIndexOf(row.number);
            let label = active ? '' : 'پیش‌نویس';
            if (active && !live.has(state.selection)) label = 'تماس در جریان';
            if (duplicate) label = (label || 'تماس') + ' ' + fmt.format(index + 1);
            let button = buttons.get(id);
            if (!button) {
                button = make('button');
                button.type = 'button';
                button.dataset.id = id;
                button.addEventListener('click', () => {
                    if (state.selection !== id) select(id,false,true);
                });
            }
            if (!active && !state.selection) label = 'پیش‌نویس '+fmt.format(index+1);
            const number = !active && !state.selection ? '' : row.number || 'شماره نامشخص';
            const caption = !number ? label : label ? label + ' · ' + number : number;
            if (button.textContent !== caption) {
                button.replaceChildren(...(number ? [label ? label + ' · ' : '', make('bdi', number)] : [label]));
            }
            button.className = 'secondary call-choice' + (active ? ' live-call' : '');
            button.setAttribute('aria-pressed', String(id === state.selection));
            button.setAttribute('aria-label', caption + '، ' + date(row.started_at));
            if (host.children[index] !== button) host.insertBefore(button, host.children[index] || null);
            index++;
        }
        for (const [id, button] of buttons) if (!choices.has(id)) button.remove();
    }
    const inbox = $('calls').closest('details');
    let checkingHistory = false, previousCheck = '', nextCheck = 0;
    async function checkHistory() {
        if (!inbox.open || checkingHistory || !state.rows.some(row => row.ended_at && row.recording_status === 'unchecked')) return;
        const page = state.page;
        const key = page + '/' + state.rows.map(row => row.id).join(',');
        if (key === previousCheck && Date.now() < nextCheck) return;
        checkingHistory = true;
        previousCheck = key;
        nextCheck = Date.now() + 60000;
        try {
            const result = await request(desk.dataset.history + '?recordings=1&page=' + (page || 1));
            if (state.page !== page || !inbox.open) return;
            const statuses = new Map(result.calls.map(row => [row.id, row.recording_status]));
            for (const row of state.rows) {
                if (statuses.has(row.id)) row.recording_status = statuses.get(row.id);
            }
            list(state.rows);
        } catch { /* Individual lookup is available when the provider is temporarily offline. */ }
        finally { checkingHistory = false; }
    }
    inbox.addEventListener('toggle', () => { if (inbox.open) checkHistory(); else if (trackId !== null) stopPlayback(); });
    function list(rows) {
        const host = $('calls');
        if (trackId !== null && !rows.some(row => row.id === trackId && row.ended_at && row.recording_status !== 'unavailable')) stopPlayback();
        if (!rows.length) {
            host.replaceChildren(make('p','هنوز تماسی در این بازه ثبت نشده است.','muted small'));
            return;
        }
        // Keep the audio node mounted across polls. Rebuilding the parent stops media in Chrome.
        const ids = new Set(rows.map(row => row.id));
        for (const entry of [...host.children]) if (!ids.has(Number(entry.dataset.call))) entry.remove();
        rows.forEach((row,index) => {
            let entry = host.querySelector('.history-entry[data-call="'+row.id+'"]');
            if (!entry) {
                entry = make('div', undefined, 'history-entry');
                entry.dataset.call = row.id;
                const button = make('button', undefined, 'call-item');
                button.type = 'button';
                button.addEventListener('click', () => select(row.id, false, true));
                entry.append(button);
            }
            if (host.children[index] !== entry) host.insertBefore(entry, host.children[index] || null);
            const b = entry.querySelector('.call-item');
            entry.classList.toggle('current', row.id === state.selection);
            b.setAttribute('aria-pressed', String(row.id === state.selection));
            const title = make('strong',row.number || 'شماره نامشخص');
            title.dir = 'ltr';
            const main = make('span', undefined, 'line');
            main.append(title, make('span', statuses[row.state] || 'وضعیت نامشخص', row.state==='incoming'?'live-dot':'muted small'));
            const details = make('span', undefined, 'line');
            details.append(make('span',row.match==='exact'?'شماره تطبیق دارد':row.match==='local'||row.match==='many'?'تطبیق مبهم':'ناشناس','small muted'),
                make('span', date(row.started_at), 'small muted'));
            b.replaceChildren(main, details);
            let play = entry.querySelector('.recording-play');
            if (row.ended_at && row.recording_status === 'unavailable') {
                b.append(make('span','بدون فایل ضبط','no-audio muted'));
                play?.remove();
            } else if (row.ended_at && ['ended','missed'].includes(row.state)) {
                if (!play) {
                    play = make('button',undefined,'secondary recording-play');
                    play.type = 'button';
                    play.dataset.id = row.id;
                    play.addEventListener('click', () => {
                        const current = state.rows.find(item => item.id === row.id);
                        if (current) playRecording(current, entry);
                    });
                    entry.insertBefore(play, b.nextSibling);
                }
                play.dataset.ready = row.recording_status === 'available'?'yes':'no';
                play.dataset.label = (row.number || '')+'، '+date(row.started_at);
                labelPlay(play);
            } else play?.remove();
        });
        checkHistory();
    }
    function renderClock() {
        const call = state.recent.find(row => row.id === state.selection)
            || state.rows.find(row => row.id === state.selection)
            || state.detail?.call || state.drafts.get(state.selection)?.call;
        if (!call) {
            for (const id of ['number', 'started', 'ended', 'state', 'duration', 'time-label']) $(id).textContent = '';
            return;
        }
        const status = call.state === 'incoming' ? 'تماس در جریان' : statuses[call.state] || 'وضعیت نامشخص';
        if ($('state').textContent !== status) $('state').textContent = status;
        $('state').className='pill'+(call.state==='incoming'?' live':'');
        $('number').textContent=call.number||'شماره نامشخص';
        $('started').textContent='شروع تماس: '+date(call.started_at)+' (تهران)';
        $('ended').textContent=call.ended_at?'پایان تماس: '+date(call.ended_at):'';
        let seconds=call.duration_seconds;
        if(call.state==='incoming' && call.started_at) seconds=(Date.now()-new Date(call.started_at).getTime())/1000;
        if(call.state==='unknown') seconds=null;
        $('duration').textContent=duration(seconds);
        $('time-label').textContent=call.state==='incoming'?'از شروع تماس':'مدت ثبت‌شده تماس';
    }
    function renderServices(customer,host=$('services')) {
        host.replaceChildren();
        const group=(title,rows,more)=>{
            host.append(make('p',title,'small muted'));
            if(rows===null){host.append(make('p','اطلاعات در دسترس نیست.','muted'));return;}
            if(!rows.length){host.append(make('p','موردی ثبت نشده است.','muted small'));return;}
            for(const s of rows){
                const row=make('div',undefined,'service');
                row.append(make('strong',s.name),make('span',statuses[s.status]||s.status,'pill'));
                if(s.due_at)row.append(make('span','سررسید ثبت‌شده: '+date(s.due_at,true),'due'));
                host.append(row);
            }
            if(more)host.append(make('p','موارد بیشتر در پرونده مشتری؛ به پشتیبانی ارجاع شود.','muted small'));
        };
        group('سرویس‌ها',customer.services,customer.more_services);
        if (host===$('services')) group('دامنه‌ها',customer.domains,customer.more_domains);
    }
    function renderTickets(host, data, callId) {
        const heading = make('h3', 'تیکت‌های مشتری');
        const head = make('div', undefined, 'ticket-head');
        host.hidden = false;
        host.replaceChildren(head);
        head.append(heading);
        if (!data || !Array.isArray(data.items)) {
            host.append(make('p','دریافت فهرست تیکت‌ها ممکن نشد.','muted small'));
            return;
        }
        head.append(make('span',fmt.format(data.total)+' تیکت','pill'));
        if (data.total === 0) {
            host.append(make('p','این مشتری هنوز تیکتی ثبت نکرده است.','muted small'));
            return;
        }
        const items = make('ul', undefined, 'ticket-list');
        for (const ticket of data.items) {
            const item = make('li');
            const title = make('span',ticket.subject || 'بدون عنوان');
            title.dir = 'auto';
            item.append(title, make('time',date(ticket.created_at),'small muted'));
            items.append(item);
        }
        host.append(items);
        if (data.has_more || data.page > 1) {
            const nav = make('div',undefined,'history-nav');
            for (const [label,page,disabled] of [['قبلی',data.page-1,data.page===1],['بعدی',data.page+1,!data.has_more]]) {
                const b = make('button',label,'secondary');
                b.type = 'button';
                b.disabled = disabled;
                b.addEventListener('click',async () => {
                    const buttons = [...nav.children];
                    const previous = buttons.map(button => button.disabled);
                    buttons.forEach(button => button.disabled = true);
                    try {
                        const result = await request(detailUrl(callId)+'/tickets?page='+page);
                        if (host.contains(nav)) renderTickets(host, result.tickets, callId);
                    } catch (e) {
                        if (e.auth || !host.contains(nav)) return;
                        if (e.status === 404) { host.replaceChildren(make('p','اطلاعات تیکت‌ها در دسترس نیست.')); return; }
                        buttons.forEach((button,i) => button.disabled = previous[i]);
                        nav.setAttribute('aria-label','دریافت ناموفق بود، دوباره تلاش کنید.');
                    }
                });
                nav.append(b);
            }
            host.append(nav);
        }
    }

    const report = $('summaries'), filters = $('report-filters'), caseDialog = $('report-case');
    let reportSeq = 0, caseSeq = 0, reportPage = 1, applied = {}, reportAbort;
    let editing = null, caseDirty = false, caseSaving = false, serverOffset = 0;
    const postJson = (body,signal) => ({
        method:'POST', signal, body:JSON.stringify(body),
        headers:{'Content-Type':'application/json','X-CSRF-TOKEN':document.querySelector('meta[name=csrf-token]').content}
    });
    function reportDates() {
        const options = new Intl.DateTimeFormat('fa-IR-u-ca-persian',{timeZone:'Asia/Tehran',year:'numeric',month:'2-digit',day:'2-digit'});
        for (const select of [$('report-from'),$('report-to')]) {
            select.options.length = 1;
            for (let i=0; i<=30; i++) {
                const parts = options.formatToParts(new Date(Date.now()+serverOffset-86400000*i));
                const value = ['year','month','day'].map(name=>parts.find(p=>p.type===name).value).join('/');
                select.add(new Option(value+(i===0?' • امروز':i===1?' • دیروز':''),value));
            }
        }
    }
    function renderReport(data) {
        reportPage = data.page;
        const body = $('report-body');
        body.replaceChildren();
        $('report-count').textContent = fmt.format(data.total)+' خلاصه';
        $('report-message').textContent = data.items.length ? '' : 'خلاصه‌ای با این مشخصات پیدا نشد.';
        $('report-scroll').hidden = !data.items.length;
        $('report-pages').hidden = data.page === 1 && !data.has_more;
        $('report-prev').disabled = data.page === 1;
        $('report-next').disabled = !data.has_more;
        $('report-page').textContent = 'صفحهٔ '+fmt.format(data.page);
        for (const item of data.items) {
            const tr = make('tr');
            const cell = (label, text, cls) => {
                const td = make('td',text,cls);
                td.dataset.label = label;
                tr.append(td);
                return td;
            };
            cell('تاریخ و ساعت',date(item.started_at),'report-date');
            cell('شماره تماس').append(make('bdi', item.number || 'نامشخص'));
            cell('نام و نام خانوادگی',item.name || 'ثبت نشده','report-name');
            cell('درخواست و راهنمایی انجام‌شده',item.summary,'report-text');
            const actions = cell('عملیات',undefined,'report-actions');
            const action = (label,mode) => {
                const b = make('button',label,'secondary');
                b.type = 'button';
                b.addEventListener('click',()=>openCase(item.id,mode));
                actions.append(b);
            };
            if (item.matched) action('پروفایل','profile');
            action('ویرایش','edit');
            body.append(tr);
        }
        $('report-scroll').scrollTop = 0;
    }
    async function loadReport(page=1, feedback='') {
        if (!report.open) return;
        const seq = ++reportSeq;
        reportAbort?.abort();
        reportAbort = new AbortController();
        $('report-body').replaceChildren();
        $('report-count').textContent = '';
        $('report-message').textContent = 'در حال دریافت خلاصه‌ها…';
        $('report-scroll').hidden = $('report-pages').hidden = true;
        try {
            const result = await request(desk.dataset.report, postJson({...applied,page},reportAbort.signal));
            if (seq!==reportSeq || !report.open) return;
            renderReport(result);
            if (feedback) $('report-message').textContent = feedback;
        } catch (e) {
            if (seq===reportSeq && !e.auth && e.name!=='AbortError') {
                $('report-message').textContent = e.status===422 ? e.message : 'دریافت گزارش ممکن نشد. دوباره تلاش کنید.';
            }
        }
    }
    function applyReport() {
        applied = Object.fromEntries(new FormData(filters));
        loadReport();
    }
    filters.addEventListener('submit',e=>{ e.preventDefault(); applyReport(); });
    $('report-reset').addEventListener('click',()=>{ filters.reset(); applyReport(); });
    $('report-prev').addEventListener('click',()=>loadReport(reportPage-1));
    $('report-next').addEventListener('click',()=>loadReport(reportPage+1));
    for (const [button,days] of [['report-today',1],['report-week',7]]) {
        $(button).addEventListener('click',()=>{
            $('report-from').selectedIndex = days;
            $('report-to').selectedIndex = 1;
            applyReport();
        });
    }
    function resetCase() {
        ++caseSeq;
        caseDirty = false;
        caseSaving = false;
        editing = null;
        $('case-form').reset();
        $('case-form').hidden = $('case-profile').hidden = $('case-reload').hidden = true;
        $('case-name').readOnly = false;
        $('case-save').disabled = $('case-summary').disabled = $('case-name').disabled = false;
        for (const id of ['case-when','case-contact','case-message','case-services','case-balance','case-available','case-tickets']) $(id).replaceChildren();
    }
    function confirmDiscard() {
        return !caseSaving && (!caseDirty || window.confirm('تغییرات ذخیره نشده است. از ویرایش خارج می‌شوید؟'));
    }
    function closeCase(force=false) {
        if (!force && !confirmDiscard()) return false;
        resetCase();
        if (caseDialog.open) caseDialog.close();
        return true;
    }
    async function openCase(id,mode) {
        resetCase();
        const seq = caseSeq;
        if (!caseDialog.open) caseDialog.showModal();
        $('report-case-title').textContent = mode==='edit'?'ویرایش خلاصه تماس':'پروفایل مشتری';
        $('case-message').textContent = 'در حال دریافت پرونده…';
        try {
            const d = await request(detailUrl(id));
            if (seq!==caseSeq || !caseDialog.open) return;
            if (d.call?.id!==id || !d.note) throw new Error('خلاصهٔ تماس در دسترس نیست.');
            const name = registeredName(d);
            $('case-contact').append(make('strong', name || d.note.caller_name || 'نام ثبت نشده'),make('bdi',d.call.number || 'شماره نامشخص'));
            $('case-when').textContent = date(d.call.started_at);
            $('case-message').textContent = '';
            if (mode==='profile') {
                if (!d.customer || d.match!=='exact') throw new Error('تطبیق شماره با مشتری تأیید نشد.');
                $('case-profile').hidden = false;
                $('case-balance').textContent = money(d.customer.balance_irt);
                $('case-available').textContent = money(d.customer.available_irt);
                renderServices(d.customer,$('case-services'));
                renderTickets($('case-tickets'),d.customer.tickets,id);
                return;
            }
            if (state.drafts.has(id) || (state.selection===id && state.saving)) throw new Error('برای این تماس روی میز پیش‌نویس باز است. ابتدا آن را ذخیره کنید.');
            editing = d;
            $('case-form').hidden = false;
            $('case-name').readOnly = !!name;
            $('case-name').value = name || d.note.caller_name || '';
            $('case-summary').value = d.note.summary;
            $('case-summary').focus();
        } catch (e) { if (seq===caseSeq && !e.auth) $('case-message').textContent = e.message; }
    }
    $('case-form').addEventListener('input',()=>{ caseDirty=true; });
    $('case-form').addEventListener('submit',async e=>{
        e.preventDefault();
        if (!editing || caseSaving) return;
        const summary = $('case-summary').value.trim();
        if (!summary) { $('case-message').textContent='متن خلاصه را بنویسید.'; return; }
        const {call,note} = editing;
        const caller_name = registeredName(editing) ? note.caller_name : $('case-name').value.trim();
        const seq = caseSeq;
        caseSaving = true;
        $('case-save').disabled = $('case-close').disabled = $('case-summary').disabled = $('case-name').disabled = true;
        $('case-message').textContent = 'در حال ذخیره…';
        try {
            const r = await request(detailUrl(call.id)+'/note',postJson({summary,caller_name,version:note.version}));
            if (seq!==caseSeq) return;
            if (state.selection===call.id && state.detail && !state.dirty) {
                state.detail.note = r.note;
                $('summary').value = r.note.summary;
                if (!callerName.readOnly) callerName.value = r.note.caller_name || '';
                $('save-state').textContent = 'ذخیره شده: '+date(r.note.updated_at);
            }
            closeCase(true);
            loadReport(reportPage,'تغییرات خلاصه تماس ذخیره شد.');
        } catch (e) {
            if (seq!==caseSeq || e.auth) return;
            $('case-message').textContent = e.message;
            $('case-reload').hidden = e.status!==409;
        } finally {
            $('case-close').disabled=false;
            if (seq===caseSeq) {
                caseSaving=false;
                $('case-summary').disabled = $('case-name').disabled = false;
                $('case-save').disabled = !$('case-reload').hidden;
            }
        }
    });
    $('case-reload').addEventListener('click',()=>{ if (editing && confirmDiscard()) openCase(editing.call.id,'edit'); });
    $('case-close').addEventListener('click',()=>closeCase());
    caseDialog.addEventListener('cancel',e=>{ e.preventDefault(); closeCase(); });
    const reportHash = '#summaries';
    function openReport() {
        if (report.open) return;
        if (trackId!==null) stopPlayback();
        reportDates();
        filters.reset();
        report.showModal();
        applyReport();
    }
    function closeReport(force=false) {
        if (!closeCase(force)) return false;
        ++reportSeq;
        reportAbort?.abort();
        report.close();
        filters.reset();
        applied = {};
        $('report-body').replaceChildren();
        $('report-message').textContent = '';
        if (location.hash===reportHash) window.history.replaceState(null,'',location.href.split('#')[0]);
        return true;
    }
    $('report-back').addEventListener('click',()=>closeReport());
    report.addEventListener('cancel',e=>{ e.preventDefault(); closeReport(); });
    window.addEventListener('hashchange',()=>{
        if (location.hash===reportHash) openReport();
        else if (report.open && !closeReport()) location.hash=reportHash;
    });
    for (const link of document.querySelectorAll('.report-link')) {
        link.addEventListener('click',e=>{
            e.preventDefault();
            if (location.hash!==reportHash) location.hash=reportHash;
            openReport();
        });
    }
    function releaseCase() {
        storeDraft();
        ++state.detailSeq;
        state.selection = null;
        state.detail = null;
        state.loaded = state.dirty = false;
        state.reviewUntil = 0;
        $('empty').hidden = false;
        $('selected').hidden = $('customer-data').hidden = $('hosting-panel').hidden = $('reload').hidden = true;
        $('honorific').value = '';
        $('account-fold').open = false;
        resetNoteForm();
        for (const id of ['number','started','ended','duration','state','time-label','match-status','greeting','customer-name','save-state','services','hosting-results','live-tickets','balance','available']) $(id).replaceChildren();
        for (const card of $('calls').querySelectorAll('.history-entry.current')) {
            card.classList.remove('current');
            card.querySelector('.call-item').setAttribute('aria-pressed','false');
        }
        renderSwitcher();
    }
    function expireCase() {
        if (!state.selection || state.saving || state.recent.some(row=>row.state==='incoming')) return;
        const row = state.recent.find(r=>r.id===state.selection) || state.rows.find(r=>r.id===state.selection) || state.detail?.call;
        if (!row || row.state==='incoming') return;
        const releaseAt = row.ended_at ? Date.parse(row.ended_at) + 60000 - serverOffset : 0;
        if (Date.now() >= Math.max(releaseAt, state.reviewUntil || 0)) releaseCase();
    }
    function renderGreeting() {
        const customer = state.detail?.customer;
        if (!customer) {
            $('greeting').textContent = 'سلام سرورنت بفرمایید';
            return;
        }
        const surname = customer.surname?.trim();
        const title = $('honorific').value || 'آقا/خانم';
        const clean = value => value.replace(/ي/g, 'ی').replace(/ك/g, 'ک');
        const address = surname ? ' ' + title + ' ' + clean(surname) : '';
        $('greeting').textContent = 'سلام وقتتون بخیر' + address + '، در خدمتتون هستیم.';
    }
    $('honorific').addEventListener('change', () => {
        state.titles.set(state.selection, $('honorific').value);
        renderGreeting();
    });

    const dnsLabels = {
        correct: 'نیم‌سرورها درست تنظیم شده‌اند.',
        mismatch: 'نیم‌سرورهای فعلی با تنظیمات این هاست متفاوت‌اند.',
        missing: 'برای این دامنه نیم‌سروری در پاسخ DNS دیده نشد.',
        managed: 'زیردامنه را سرورنت مدیریت می‌کند.',
        pending: 'در انتظار تحویل هاست',
        unconfigured: 'نیم‌سرورهای این هاست هنوز مشخص نیست. به پشتیبانی ارجاع دهید.',
        unknown: 'نتیجهٔ استعلام مشخص نیست. کمی بعد دوباره بررسی کنید.'
    };
    function showDns(row, dns) {
        row.replaceChildren(make('p', dnsLabels[dns.status] || dnsLabels.unknown, 'dns-status'));
        row.dataset.status = dns.status;
        if (!['mismatch','missing'].includes(dns.status) || !dns.expected?.length) return;
        row.append(make('p', 'برای اتصال مستقیم به این هاست، این نیم‌سرورها را در پنل ثبت دامنه تنظیم کنید:', 'small'));
        for (const name of dns.expected) {
            const ns = make('code', name); ns.dir = 'ltr'; row.append(ns);
        }
        row.append(make('p', 'اگر مشتری از CDN یا DNS جداگانه استفاده می‌کند، پیش از تغییر به پشتیبانی ارجاع دهید.', 'small muted'));
    }
    async function renderHosting(services, sequence) {
        const root = $('hosting-results');
        root.replaceChildren();
        $('hosting-panel').hidden = !services.length;
        const callUrl = detailUrl(state.selection);
        for (const service of services) {
            const entry = make('div', undefined, 'dns-entry');
            const title = make('strong', service.domain || service.name);
            title.dir = 'auto';
            const result = make('div', 'در حال بررسی…', 'dns-result');
            entry.append(title, result);
            root.append(entry);
        }
        async function check(service, row) {
            try {
                const dns = await request(callUrl+'/hosting/'+service.id+'/dns');
                if (sequence === state.detailSeq) showDns(row, dns);
            } catch (error) {
                if (sequence === state.detailSeq && !error.auth) showDns(row, {status:'unknown'});
            }
        }
        // Keep DNS out of the call and notes path and bound resolver concurrency.
        for (const [index, service] of services.entries()) {
            if (sequence !== state.detailSeq) return;
            const row = root.children[index].lastElementChild;
            await check(service, row);
            if (sequence !== state.detailSeq) return;
            if (row.dataset.status === 'unknown') {
                const retry = make('button', 'بررسی دوباره', 'secondary');
                retry.type = 'button';
                retry.addEventListener('click', async () => {
                    retry.disabled = true;
                    await check(service, row);
                    if (sequence === state.detailSeq && row.dataset.status === 'unknown') {
                        retry.disabled = false;
                        row.append(retry);
                    }
                });
                row.append(retry);
            }
        }
    }

    let partsSearchVersion = 0;
    const purchaseInfo = 'برای استعلام، پارت‌نامبر، عکس یا اسم قطعه رو در واتساپ یا بله به شمارهٔ ۰۹۱۴۲۲۲۳۳۴۳ بفرستید.';
    function catalogLink(title, path) {
        const link = make('a', title);
        link.href = 'https://servernet.cloud/parts' + path;
        link.target = '_blank';
        link.rel = 'noopener noreferrer';
        return link;
    }
    $('parts-search')?.addEventListener('submit', async event => {
        event.preventDefault();
        const input = $('faq-search');
        const query = input.value.trim();
        const output = $('parts-matches');
        const version = ++partsSearchVersion;
        output.hidden = false;
        output.replaceChildren();
        if (foldSearch(query).length < 2) {
            output.append(make('p', 'برای پیدا کردن مدل، حداقل دو حرف از اسم یا شمارهٔ قطعه رو وارد کنید.', 'small'));
            input.focus();
            return;
        }

        const allResults = catalogLink('نتایج کامل فروشگاه', '?q='+encodeURIComponent(query)+'#part-results');
        output.append(make('p', 'در حال جست‌وجوی قطعات…', 'muted small'));
        try {
            const url = event.currentTarget.dataset.deskUrl + '?part_query=' + encodeURIComponent(query);
            const data = await request(url);
            if (version !== partsSearchVersion) return;
            output.replaceChildren(make('p', data.total ? fmt.format(data.total)+' مدل در کاتالوگ' : 'مدلی با این مشخصات پیدا نشد.'));
            if (data.items.length) {
                const list = make('ul');
                for (const part of data.items) {
                    const row = make('li');
                    row.append(catalogLink(part.name, '/'+encodeURIComponent(part.category)+'/'+encodeURIComponent(part.slug)));
                    list.append(row);
                }
                output.append(list);
            }
        } catch (error) {
            if (version !== partsSearchVersion) return;
            output.replaceChildren(make('p', error.auth ? 'برای ادامه دوباره وارد میز شوید.' : 'جست‌وجوی مدل فعلاً در دسترس نیست.'));
        }
        output.append(make('p', purchaseInfo, 'small'), allResults);
    });

    const entries = Array.from($('faq-list').children, item => ({
        item, text: foldSearch(item.dataset.topic+' '+item.textContent), topic: foldSearch(item.dataset.topic)
    }));
    $('faq-search').addEventListener('input', event => {
        ++partsSearchVersion;
        if ($('parts-matches')) { $('parts-matches').hidden = true; $('parts-matches').replaceChildren(); }
        const terms = foldSearch(event.target.value).split(' ').filter(Boolean);
        const contains = (text, term) => term.length <= 2 ? (' '+text+' ').includes(' '+term+' ') : text.includes(term);
        const ranked = [];
        for (const entry of entries) {
            const visible = terms.every(term => contains(entry.text, term));
            entry.item.hidden = !visible;
            if (!visible) entry.item.open = false;
            else ranked.push({item: entry.item, score: terms.filter(term => contains(entry.topic, term)).length});
        }
        ranked.sort((a,b) => b.score-a.score);
        for (const entry of ranked) $('faq-list').append(entry.item);
        $('faq-empty').hidden = ranked.length > 0;
    });
    function renderDetail(draft) {
        const d=state.detail,c=d.customer;
        $('customer-name').textContent=c?(c.name||'مشتری با نام ثبت‌نشده'):'تماس‌گیرنده ناشناس';
        const matchStatus = $('match-status');
        matchStatus.textContent = !c && (d.match === 'many' || d.match === 'local')
            ? 'شماره مبهم؛ اطلاعات مشتری نمایش داده نمی‌شود' : '';
        matchStatus.hidden = !matchStatus.textContent;
        $('honorific').value=state.titles.get(state.selection) || '';
        $('honorific').hidden=!c?.surname;
        renderGreeting();
        renderHosting(c?.hosting || [], state.detailSeq);
        $('customer-data').hidden=!c;
        $('live-tickets').replaceChildren();
        if (c) renderTickets($('live-tickets'),c.tickets,d.call.id);
        if(c){$('balance').textContent=money(c.balance_irt);$('available').textContent=money(c.available_irt);renderServices(c);}
        else {$('balance').textContent='—';$('available').textContent='—';$('services').replaceChildren();}
        const name = registeredName(d);
        callerName.readOnly = Boolean(name);
        callerName.value = name || (draft?.name ?? d.note?.caller_name ?? '');
        $('name-label').textContent = name ? 'نام و نام خانوادگی مشتری' : manualLabel;
        $('summary').value=draft?.summary??d.note?.summary??'';
        state.dirty=!!draft;
        $('save-state').textContent=draft?'پیش‌نویس ذخیره‌نشده':(d.note?'ذخیره شده: '+date(d.note.updated_at):'');
        $('reload').hidden=true;
        $('save').disabled=false;
        renderClock();
    }
    async function select(id, discardDraft=false, review=false) {
        if (state.saving || !Number.isInteger(id) || id<1) return;
        if (state.selection !== id) clearAraz();
        state.reviewUntil = review || discardDraft ? Date.now()+60000 : 0;
        $('live-tickets').replaceChildren();
        if (!discardDraft) storeDraft();
        else state.drafts.delete(id);
        const seq=++state.detailSeq; state.selection=id;state.detail=null;state.loaded=false;state.dirty=false;
        renderSwitcher();
        $('empty').hidden=true;$('selected').hidden=false;
        $('account-fold').open=false;$('honorific').hidden=true;$('hosting-results').replaceChildren();
        $('customer-name').textContent='در حال بررسی…';$('customer-data').hidden=true;
        $('match-status').textContent='';$('greeting').textContent='در حال تطبیق شماره…';
        resetNoteForm();
        $('save-state').textContent='در حال دریافت پرونده…';$('reload').hidden=true;list(state.rows);renderClock();
        try {
            const d=await request(detailUrl(id));
            if(seq!==state.detailSeq)return;
            if (d.call?.id !== id) throw new Error('پروندهٔ تماس مطابقت ندارد.');
            state.detail=d;state.loaded=true;callerName.disabled=false;$('summary').disabled=false;
            renderDetail(state.drafts.get(id));
            if(state.drafts.has(id) && state.drafts.get(id).version!==(d.note?.version??0)){
                $('save').disabled=true;$('reload').hidden=false;$('save-state').textContent='تعارض نسخه؛ پیش‌نویس را کپی و نسخه سرور را بازخوانی کنید.';
            }
        }catch(e){if(seq===state.detailSeq){$('customer-name').textContent='پرونده در دسترس نیست';$('save-state').textContent=e.message;$('reload').hidden=false;}}
    }
    async function poll() {
        if(state.polling)return;
        state.polling=true;
        try {
            const data=await request(desk.dataset.poll);
            state.ready=!!data.ready;
            if(!data.ready){clearDesk();pill('راه‌اندازی ناقص','error');notice(data.message||'میز پذیرش آماده نیست.',true);return;}
            pill('متصل','live');
            const serverTime = Date.parse(data.server_time);
            if (Number.isFinite(serverTime)) serverOffset = serverTime - Date.now();
            const fresh = data.calls.find(row => row.ringing === true && !activeRings.has(row.id));
            updateRings(data.calls);
            state.recent = data.calls;
            const currentLive = data.calls.some(row => row.id === state.selection && row.state === 'incoming');
            const openNew = fresh && !currentLive && !state.dirty && !state.saving;
            if (openNew) {
                state.page = 0;
                $('pages').hidden = true;
            }
            const incoming=data.calls.find(r=>r.state==='incoming');
            const latest=data.calls[0];
            $('last-event').textContent=latest?.last_event_at?'آخرین رویداد ثبت‌شده: '+date(latest.last_event_at):'هنوز رویدادی دریافت نشده است.';
            if (state.page === 0) {
                state.rows = data.calls;
                list(state.rows);
            }
            notice('');
            for (const hint of document.querySelectorAll('.live-hint')) hint.hidden = !incoming;
            const recentEnd = latest?.ended_at && Date.parse(latest.ended_at)+60000 > Date.now()+serverOffset;
            if (!state.selection && (incoming || recentEnd)) await select((incoming || latest).id);
            else if (openNew) await select(fresh.id);
            expireCase();
            renderSwitcher();
            renderClock();
        }catch(e){if(e.auth)return;pill('ارتباط پنل نامطمئن','error');notice('به‌روزرسانی تماس ناموفق بود. اطلاعات نمایش‌داده‌شده ممکن است قدیمی باشد.',true);}
        finally{state.polling=false;}
    }
    async function history(page) {
        if(state.saving)return;
        try{
            const data=await request(desk.dataset.history+'?page='+page);
            state.page=data.page;state.more=data.has_more;state.rows=data.calls;
            $('pages').hidden=false;$('page-number').textContent='صفحه '+fmt.format(page);
            $('prev').disabled=page===1;$('next').disabled=!data.has_more;list(state.rows);
        }catch(e){notice(e.message,true);}
    }
    $('recent').addEventListener('click',()=>{state.page=0;$('pages').hidden=true;poll();});
    $('older').addEventListener('click',()=>history(1));
    $('prev').addEventListener('click',()=>{if(state.page>1)history(state.page-1);});
    $('next').addEventListener('click',()=>{if(state.more)history(state.page+1);});
    $('note-form').addEventListener('input',()=>{ state.reviewUntil=Date.now()+60000; });
    callerName.addEventListener('input',()=>{state.dirty=true;storeDraft();$('save-state').textContent='پیش‌نویس ذخیره‌نشده';});
    $('summary').addEventListener('input',()=>{state.dirty=true;storeDraft();$('save-state').textContent='پیش‌نویس ذخیره‌نشده';});
    $('reload').addEventListener('click',()=>{
        if(state.selection && (!state.dirty || window.confirm('نسخه تازه از سرور خوانده شود؟ ابتدا متن پیش‌نویس را کپی کنید.')))select(state.selection,true);
    });
    $('note-form').addEventListener('submit',async e=>{
        e.preventDefault();if(!state.loaded||!state.detail||state.saving||!state.ready)return;
        const id=state.selection;
        const summary=$('summary').value.trim();if(!summary)return;
        const version=state.drafts.get(id)?.version??state.detail.note?.version??0;
        if(version!==(state.detail.note?.version??0)){$('save').disabled=true;$('reload').hidden=false;$('save-state').textContent='تعارض نسخه؛ پیش‌نویس را کپی و نسخه سرور را بازخوانی کنید.';return;}
        const seq=state.detailSeq;
        const csrf=document.querySelector('meta[name=csrf-token]').content;
        state.saving=true;$('save').disabled=true;callerName.disabled=true;$('summary').disabled=true;$('save-state').textContent='در حال ذخیره…';
        try{
            const data=await request(detailUrl(id)+'/note',{method:'POST',headers:{'Content-Type':'application/json','X-CSRF-TOKEN':csrf},body:JSON.stringify({caller_name:reportedName(),summary,version})});
            if(seq!==state.detailSeq)return;
            state.detail.note=data.note;state.drafts.delete(id);state.dirty=false;renderSwitcher();$('save-state').textContent='خلاصه تماس ذخیره شد: '+date(data.note.updated_at);
        }catch(e){if(seq===state.detailSeq){$('save-state').textContent=e.message;if(e.status===409)$('reload').hidden=false;}}
        finally{state.saving=false;if(seq===state.detailSeq){$('save').disabled=!$('reload').hidden;callerName.disabled=false;$('summary').disabled=false;}}
    });
    window.addEventListener('beforeunload',event=>{if(state.dirty||state.drafts.size||state.saving||caseDirty||caseSaving){event.preventDefault();event.returnValue='';}});
    $('security-open')?.addEventListener('click',()=> $('security-dialog').showModal());
    $('security-close')?.addEventListener('click',()=> $('security-dialog').close());
    $('security-form')?.addEventListener('submit',async e=>{e.preventDefault();try{const csrf=document.querySelector('meta[name=csrf-token]').content;const r=await request('/admin/reception/security/pin',{method:'POST',headers:{'Content-Type':'application/json','X-CSRF-TOKEN':csrf},body:JSON.stringify({current_pin:$('current-pin').value,new_pin:$('new-pin').value,new_pin_confirmation:$('new-pin-confirm').value})});$('security-state').textContent=r.message;$('security-form').reset();}catch(e){$('security-state').textContent=e.message;}});
    document.addEventListener('visibilitychange', () => { if (!document.hidden) poll(); });
    poll().then(()=>{ if (state.ready && location.hash===reportHash) openReport(); });
    window.setInterval(poll,4000);
    window.setInterval(()=>{expireCase();renderClock();},1000);
})();
