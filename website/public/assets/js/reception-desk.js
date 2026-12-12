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
    function chime() {
        if (audioContext?.state !== 'running') return;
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
    ringToggle?.addEventListener('click', async () => {
        if (ringToggle.disabled) return;
        ringToggle.disabled = true;
        try {
            if (alertsOn) {
                alertsOn = false;
                notification?.close();
            } else {
                const Audio = window.AudioContext || window.webkitAudioContext;
                if (Audio) {
                    audioContext ??= new Audio();
                    await audioContext.resume();
                    chime();
                }
                alertsOn = audioContext?.state === 'running';
                if ('Notification' in window) {
                    if (Notification.permission === 'default') await Notification.requestPermission();
                    alertsOn ||= Notification.permission === 'granted';
                }
            }
        } catch { alertsOn = audioContext?.state === 'running'; }
        finally {
            ringToggle.disabled = false;
            ringToggle.setAttribute('aria-pressed', String(alertsOn));
            ringToggle.textContent = alertsOn ? 'خاموش‌کردن زنگ و اعلان' : 'فعال‌کردن زنگ و اعلان';
        }
    });
    function updateRings(rows) {
        const ringing = rows.filter(row => row.ringing === true);
        const fresh = ringing.find(row => !activeRings.has(row.id));
        activeRings = new Set(ringing.map(row => row.id));
        if (!ringing.length) {
            document.title = usualTitle;
            notification?.close(); notification = null;
            return;
        }
        document.title = '☎ تماس ورودی | میز منشی';
        if (!fresh) return;
        $('recording-audio').pause();
        if (!alertsOn) return;
        chime();
        if (document.hidden && 'Notification' in window && Notification.permission === 'granted') {
            try {
                notification?.close();
                notification = new Notification('تماس ورودی سرورنت', {body:'برای پاسخ‌گویی میز منشی را باز کنید.', tag:'servernet-reception'});
                notification.onclick = () => { window.focus(); notification?.close(); };
            } catch { /* The case still displays the active call. */ }
        }
    }
    let playback = 0;
    function stopPlayback() {
        ++playback;
        const audio = $('recording-audio');
        if (!audio) return;
        audio.pause();
        audio.removeAttribute('src'); audio.load(); audio.hidden = true;
        $('recording-player').hidden = true;
    }
    $('recording-audio')?.addEventListener('error', () => {
        if ($('recording-audio').getAttribute('src')) {
            $('recording-status').textContent = 'پخش فایل ممکن نشد. دوباره روی پخش همین تماس بزنید.';
        }
    });
    async function playRecording(row) {
        stopPlayback();
        const seq = playback, audio = $('recording-audio'), status = $('recording-status');
        const url = detailUrl(row.id) + '/recording';
        const label = (row.number || 'شماره نامشخص') + '، ' + date(row.started_at);
        $('recording-player').hidden = false;
        $('recording-player').scrollIntoView({block:'nearest'});
        status.textContent = 'در حال دریافت ضبط ' + label;
        try {
            if (row.recording_status !== 'available') {
                const result = await request(url + '?check=1');
                if (seq !== playback) return;
                const listed = state.rows.find(item => item.id === row.id);
                if (listed) listed.recording_status = result.available ? 'available' : 'unavailable';
                list(state.rows);
                if (!result.available) { status.textContent = 'دفترشما برای این تماس فایل ضبط برنگرداند.'; return; }
            }
            status.textContent = 'ضبط تماس ' + label;
            audio.src = url; audio.hidden = false;
            await audio.play();
        } catch (error) {
            if (seq === playback) {
                status.textContent = error.name === 'NotAllowedError'
                    ? 'برای شروع، دکمهٔ پخش روی پخش‌کننده را بزنید.'
                    : 'دریافت ضبط تماس ممکن نشد. دوباره تلاش کنید.';
            }
        }
    }
    function clearDesk() {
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
                    if (state.selection !== id) select(id);
                });
            }
            const number = row.number || 'شماره نامشخص';
            const caption = label ? label + ' · ' + number : number;
            if (button.textContent !== caption) {
                button.replaceChildren(label ? label + ' · ' : '', make('bdi', number));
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
    inbox.addEventListener('toggle', checkHistory);
    function list(rows) {
        const host=$('calls'); host.replaceChildren();
        if (!rows.length) { host.append(make('p','هنوز تماسی در این بازه ثبت نشده است.','muted small'));return; }
        for(const row of rows) {
            const b=make('button',undefined,'call-item'+(row.id===state.selection?' current':''));b.type='button';
            const title=make('strong',row.number||'شماره نامشخص');title.dir='ltr';b.append(title);
            const line=make('span',undefined,'line');
            line.append(make('span',statuses[row.state]||'وضعیت نامشخص',row.state==='incoming'?'live-dot':'muted small'));
            line.append(make('span',row.match==='exact'?'شماره تطبیق دارد':row.match==='local'||row.match==='many'?'تطبیق مبهم':'ناشناس','small muted'));
            b.append(line,make('span',date(row.started_at),'small muted'));
            b.addEventListener('click',()=>select(row.id));
            const entry = make('div', undefined, 'history-entry');
            entry.append(b);
            if (row.ended_at && row.recording_status === 'unavailable') {
                entry.append(make('span', 'بدون فایل ضبط', 'muted small'));
            } else if (row.ended_at && ['ended','missed'].includes(row.state)) {
                const ready = row.recording_status === 'available';
                const play = make('button', ready ? '▶ پخش' : 'بررسی ضبط', 'secondary recording-play');
                play.type = 'button';
                play.setAttribute('aria-label', (ready ? 'پخش ضبط تماس ' : 'بررسی ضبط تماس ') + (row.number || '') + '، ' + date(row.started_at));
                play.addEventListener('click', () => playRecording(row));
                entry.append(play);
            }
            host.append(entry);
        }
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
    function renderServices(customer) {
        const host=$('services');host.replaceChildren();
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
        group('دامنه‌ها',customer.domains,customer.more_domains);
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
    async function select(id, discardDraft=false) {
        if (state.saving || !Number.isInteger(id) || id<1) return;
        if (state.selection !== id) clearAraz();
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
            if (!state.selection && (incoming || latest)) await select((incoming || latest).id);
            else if (openNew) await select(fresh.id);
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
    window.addEventListener('beforeunload',event=>{if(state.dirty||state.drafts.size||state.saving){event.preventDefault();event.returnValue='';}});
    $('security-open')?.addEventListener('click',()=> $('security-dialog').showModal());
    $('security-close')?.addEventListener('click',()=> $('security-dialog').close());
    $('security-form')?.addEventListener('submit',async e=>{e.preventDefault();try{const csrf=document.querySelector('meta[name=csrf-token]').content;const r=await request('/admin/reception/security/pin',{method:'POST',headers:{'Content-Type':'application/json','X-CSRF-TOKEN':csrf},body:JSON.stringify({current_pin:$('current-pin').value,new_pin:$('new-pin').value,new_pin_confirmation:$('new-pin-confirm').value})});$('security-state').textContent=r.message;$('security-form').reset();}catch(e){$('security-state').textContent=e.message;}});
    document.addEventListener('visibilitychange', () => { if (!document.hidden) poll(); });
    poll();window.setInterval(poll,4000);window.setInterval(renderClock,1000);
})();
