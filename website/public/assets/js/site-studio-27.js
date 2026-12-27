(() => {
  'use strict';
  const root = document.querySelector('#snb');
  if (!root) return;
  // At narrow widths the language list can add a line to the fixed header.
  const header = document.querySelector('#header-wrap');
  if (header && 'ResizeObserver' in window) {
    new ResizeObserver(() => root.style.setProperty('--sb-head', header.offsetHeight + 'px')).observe(header);
  }
  const one = css => root.querySelector(css);
  const all = css => [...root.querySelectorAll(css)];
  const demos = JSON.parse(one('#sb-data').textContent);
  const brand = ['PANĀH','ORO','ORBIT'];
  const stage = one('#sb-stage'), slot = one('.sb-show'), zoom = one('.sb-zoom');
  const preview = one('.sb-site'), expand = one('.sb-max'), info = one('.sb-more');
  const prompt = one('textarea'), copy = one('.sb-copy'), status = one('.sb-status');
  let selected = 0;
  const drafts = demos.map(row => row[1]);

  // Decorative linework is generated once, outside the interactive content.
  function draw(target, kind, attrs) {
    const el = document.createElementNS('http://www.w3.org/2000/svg',kind);
    Object.entries(attrs).forEach(([k,v]) => el.setAttribute(k,v));
    target.appendChild(el);
  }
  let seed = 243;
  const rand = () => ((seed = seed * 16807 % 2147483647) / 2147483647);
  for (let i=0; i<123; i++) {
    const x=Math.round(rand()*1600),y=Math.round(rand()*860);
    if(i%16) draw(one('#sb-stars'),'circle',{cx:x,cy:y,r:i%12===0?1.85:.94,opacity:rand()*.63+.13,fill:'#c7e4ff'});
    else draw(one('#sb-stars'),'path',{d:'M0 -6 Q.3 -.4 5 0 Q.3 .4 0 6 Q-.3 .4 -5 0 Q-.3 -.4 0 -6Z',transform:'translate('+x+' '+y+')',fill:'#bde9ff',opacity:.56});
  }
  for (let i=0;i<49;i++) {
    draw(one('#sb-ribbon'),'path',{d:'M -40 '+(117+i*8.3)+' C 315 '+(1290-i*14)+' 659 '+(188+i*17.6)+' 1000 '+(565+i*4.6)+' S 1460 '+(670-i*7.1)+' 1700 '+(406+i*10.2),'stroke-width':i%12===1?1.5:.8,opacity:Math.max(.055,.31-Math.abs(24-i)*.012)});
  }
  function artwork(){
    const loop=one('#sb-loop');
    if (loop.childNodes.length) return;
    for(let i=0;i<122;i++) {
      const a=i/122*Math.PI*2;
      draw(loop,'ellipse',{cx:230+93*Math.cos(a),cy:195+80*Math.sin(a),rx:108,ry:26+41*(.5+.5*Math.sin(3*a)),transform:'rotate('+(i*360/122-34)+' '+(230+93*Math.cos(a))+' '+(195+80*Math.sin(a))+')'});
    }
  }

  function details(on) {
    preview.classList.toggle('sb-details',on);
    one('.sb-detail').hidden=!on;
    one('.sb-detail').textContent=on?demos[selected][5]:'';
    info.setAttribute('aria-expanded',String(on));
    info.querySelector('span').textContent=on?info.dataset.prev:demos[selected][4];
  }
  function updateCopy(){
    copy.disabled=!prompt.value.trim();
    status.textContent='';
    drafts[selected]=prompt.value;
  }
  function show(index) {
    if(!demos[index])return;
    selected=index;
    root.dataset.demo=String(index);
    const row=demos[index];
    stage.classList.remove('sb-sweep');
    all('[data-example]').forEach(el=>el.setAttribute('aria-pressed',String(Number(el.dataset.example)===index)));
    one('.sb-brand span').textContent=brand[index];
    one('.sb-request p').textContent=row[1];
    all('.sb-site-name span').forEach((el,i)=>{el.textContent=row[i+2]});
    if(index===2)artwork();
    all('.sb-shot,.sb-orbit').forEach((el,i)=>{
      if(i===index && el.dataset.src && !el.hasAttribute('src')) el.src=el.dataset.src;
      el.toggleAttribute('hidden',i!==index);
    });
    details(false);
    prompt.value=drafts[index];
    updateCopy();
    requestAnimationFrame(()=>requestAnimationFrame(()=>stage.classList.add('sb-sweep')));
  }
  all('[data-example]').forEach(button=>button.addEventListener('click',()=>show(Number(button.dataset.example))));
  all('[data-screen]').forEach(button=>button.addEventListener('click',()=>{
    stage.classList.toggle('sb-phone',button.dataset.screen==='phone');
    all('[data-screen]').forEach(other=>other.setAttribute('aria-pressed',String(button===other)));
  }));
  info.addEventListener('click',()=>details(!preview.classList.contains('sb-details')));
  expand.addEventListener('click',()=>{
    slot.style.minHeight=slot.offsetHeight+'px';
    zoom.appendChild(stage);
    zoom.showModal();
    one('.sb-close').focus();
  });
  function restore(){
    if (!zoom.contains(stage))return;
    slot.insertBefore(stage,zoom);
    slot.style.minHeight='';
    expand.focus({preventScroll:true});
  }
  zoom.addEventListener('close',restore);
  zoom.addEventListener('click',e=>{if(e.target===zoom)zoom.close()});
  one('.sb-close').addEventListener('click',()=>zoom.close());
  one('.sb-request a').addEventListener('click',()=>{
    if(zoom.open){zoom.close();restore()}
    prompt.focus({preventScroll:true});
  });
  prompt.addEventListener('input',updateCopy);
  copy.addEventListener('click',async()=>{
    if(!prompt.value.trim())return;
    const value=prompt.value;
    try{
      await navigator.clipboard.writeText(value);
      if(prompt.value===value)status.textContent=status.dataset.copied;
    }catch{
      prompt.focus();prompt.select();
      status.textContent=status.dataset.manual;
    }
  });
})();
