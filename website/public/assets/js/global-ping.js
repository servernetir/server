(() => {
  'use strict';
  const root = document.getElementById('gp');
  if (!root) return;
  const $ = sel => root.querySelector(sel);
  const t = JSON.parse(root.dataset.copy);
  const {esc, actionsBar, wireActions} = window.SNLookup;
  const locale = root.dataset.locale;
  const names = Intl.DisplayNames && new Intl.DisplayNames(locale, {type:'region'});
  const fmt = new Intl.NumberFormat(locale, {maximumFractionDigits:1, minimumFractionDigits:1});
  const num = new Intl.NumberFormat(locale);
  const pct = new Intl.NumberFormat(locale, {style:'percent'});
  const form = $('#gp-form'), host = $('#gp-host'), submit = form.querySelector('button[type=submit]');
  const filters = $('#gp-filters'), search = $('#gp-search'), sort = $('#gp-sort');
  const message = $('#gp-message'), result = $('#gp-results');
  let data, filter = 'all', fastest = false, busy = false;
  const state = r => r.state === 'ok' ? (r.recv < r.sent ? 'partial' : 'full')
    : r.state === 'timeout' ? 'timeout' : r.state === 'error' ? 'error' : busy ? 'pending' : 'unknown';
  const country = r => names && /^[a-z]{2}$/.test(r.cc) ? names.of(r.cc.toUpperCase()) : r.country;
  const ratio = (a,b) => '<bdi dir="ltr">'+num.format(a)+' / '+num.format(b)+'</bdi>';
  const faCities = {Tehran:'تهران', Shiraz:'شیراز', Isfahan:'اصفهان', Qom:'قم', Baku:'باکو',
    Frankfurt:'فرانکفورت', Istanbul:'استانبول', Paris:'پاریس', London:'لندن', Vienna:'وین', Berlin:'برلین',
    Amsterdam:'آمستردام', Moscow:'مسکو', Vancouver:'ونکوور', Nuremberg:'نورنبرگ', Mumbai:'بمبئی'};
  function row(r) {
    const status = state(r), cc = /^[a-z]{2}$/.test(r.cc) ? r.cc : 'xx';
    const city = locale === 'fa' && Object.hasOwn(faCities,r.city) ? faCities[r.city] : r.city;
    const field = (key, value) => '<td data-label="'+esc(t[key])+'">'+value+'</td>';
    const rtt = r.avg == null ? '—' : '<bdi dir="ltr">'+fmt.format(r.min)+' / <strong>'+fmt.format(r.avg)+'</strong> / '+fmt.format(r.max)+' ms</bdi>';
    const dots = r.sent ? '<span aria-hidden="true" class="gp-dots" dir="ltr">'+
      Array.from({length:Math.min(r.sent,8)}, (_,i)=>i<r.recv?'<i class="hit"></i>':'<i></i>').join('')+'</span>' : '';
    return '<tr><th scope="row"><div class="gp-place"><img width="28" height="28" alt="" src="/assets/flags/'+cc+'.svg"><div>'+
      esc(country(r))+'<small><bdi>'+esc(city)+'</bdi> · <bdi>'+esc(r.node)+'</bdi></small></div></div></th>'+
      field('status','<span class="gp-state '+status+'">'+esc(t[status])+'</span>')+
      field('ratio',r.sent?'<span class="gp-ratio">'+ratio(r.recv,r.sent)+dots+'</span>':'—')+
      field('rtt',rtt)+field('loss',r.loss==null?'—':pct.format(r.loss/100))+
      field('ip','<bdi dir="ltr">'+esc(r.ip||'—')+'</bdi>')+'</tr>';
  }
  function draw() {
    if (!data) return;
    const q = search.value.trim().toLocaleLowerCase(locale);
    const rows = data.rows.filter(r => {
      const match = filter === 'all' || (filter === 'yes' && r.state === 'ok') ||
        (filter === 'unknown' && ['pending','error'].includes(r.state)) || filter === state(r);
      return match && [country(r), r.country, r.cc, r.city, r.node, faCities[r.city], r.ip]
        .join(' ').toLocaleLowerCase(locale).includes(q);
    });
    if (fastest) rows.sort((a,b)=>(a.avg ?? Infinity)-(b.avg ?? Infinity));
    $('tbody').innerHTML = rows.map(row).join('');
    $('#gp-empty').hidden = rows.length > 0;
  }
  function show() {
    result.hidden = false;
    $('#gp-target').textContent = data.domain;
    const rows = data.rows;
    const stats = {probes:rows.length,countries:new Set(rows.map(r=>r.cc)).size,
      yes:rows.filter(r=>r.state==='ok').length, timeout:rows.filter(r=>r.state==='timeout').length};
    stats[busy?'pending':'unknown'] = rows.length - stats.yes - stats.timeout;
    if (busy) {
      stats.pending = rows.filter(r=>r.state==='pending').length;
      if (rows.some(r=>r.state==='error')) stats.error = rows.filter(r=>r.state==='error').length;
    }
    $('#gp-stats').innerHTML = Object.entries(stats).map(([k,v])=>'<div class="'+k+'"><strong>'+num.format(v)+'</strong>'+esc(t[k])+'</div>').join('');
    draw();
    if (busy) message.textContent = t.running+' '+num.format(data.answered)+' / '+num.format(data.nodes);
    else {
      const box = $('#gp-export');
      box.innerHTML = actionsBar();
      const {ticket, ...report} = data;
      wireActions(box, report, 'ping-'+data.domain);
      message.textContent = [!stats.yes && stats.timeout ? t.silent : '', stats.unknown ? t.incomplete : ''].filter(Boolean).join(' ');
    }
  }
  $('tbody').addEventListener('error', e => {
    if (e.target.tagName === 'IMG' && !e.target.src.endsWith('/xx.svg')) e.target.src='/assets/flags/xx.svg';
  },true);
  filters.addEventListener('click', e=>{
    if (!e.target.dataset.filter) return;
    filter = e.target.dataset.filter;
    filters.querySelectorAll('button').forEach(b=>b.setAttribute('aria-pressed', b===e.target));
    draw();
  });
  sort.addEventListener('click',()=>{fastest=!fastest;sort.setAttribute('aria-pressed', fastest);draw()});
  search.addEventListener('input',draw);
  $('.gp-samples').addEventListener('click',e=>{
    if (e.target.tagName==='BUTTON' && !busy) {host.value=e.target.textContent;host.focus()}
  });
  async function request(query, ticket) {
    const ctrl = new AbortController();
    const timer = setTimeout(()=>ctrl.abort(), 35000);
    try {
      const res = await fetch(form.dataset.endpoint, {method:'POST', signal:ctrl.signal,
        headers:{Accept:'application/json','Content-Type':'application/json',
          'X-CSRF-TOKEN':document.querySelector('meta[name=csrf-token]')?.content || ''},
        body:JSON.stringify({type:'global-ping',live:true,query,ticket})});
      if (res.status===419) throw Error('refresh');
      if (res.status===429) throw Error('limited');
      if (res.status===422) throw Error('invalid');
      if (!res.ok) throw Error('failed');
      const d = await res.json();
      if (!d.ok || !d.rows?.length) throw Error(['invalid_domain','empty'].includes(d.error)?'invalid':'failed');
      return d;
    } finally {clearTimeout(timer)}
  }
  form.addEventListener('submit',async e=>{
    e.preventDefault();
    if (busy) return;
    const query = host.value.trim();
    if (!query) {message.textContent=t.invalid;return}
    busy=true; data=null; submit.disabled=host.readOnly=true;
    result.hidden=true; $('#gp-export').replaceChildren(); search.value='';
    filters.querySelector('[data-filter=all]').click();
    form.setAttribute('aria-busy','true');
    message.textContent=t.running;
    let failure;
    try {
      data = await request(query);
      for (let n=0;data.ticket && n<7;n++) {
        show();
        await new Promise(resolve=>setTimeout(resolve,n<2?2600:3500));
        data = await request(query,data.ticket);
      }
    } catch (err) {
      failure = ['refresh','limited','invalid'].includes(err.message)?t[err.message]:t.failed;
    } finally {
      busy=false; submit.disabled=host.readOnly=false;
      form.removeAttribute('aria-busy');
      message.textContent='';
      if (data) show();
      if (failure) message.textContent=failure;
    }
  });
})();
