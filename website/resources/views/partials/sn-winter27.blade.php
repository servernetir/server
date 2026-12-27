@if(!empty($occasion))
<div data-nosnippet id="sn-occasion" @if(empty($dashboard)) hidden @endif>
<style>
#sn-occasion{background:linear-gradient(112deg,#103756,#135752);color:white;padding:10px 18px;border-radius:16px;margin:0 0 16px;font-size:14px;text-align:center}
#sn-occasion b{color:#ffe49e;margin-inline:8px}
.sn-season-logo{position:relative}
.sn-season-logo:after{content:attr(data-season);position:absolute;inset-inline-start:-6px;top:-12px;font:20px/1.2 sans-serif;pointer-events:none}
#sn-occasion[popover]{position:fixed;inset:auto 0 24px;margin:auto;width:fit-content;max-width:90vw;pointer-events:none;border:0}
@media (hover:hover) and (pointer:fine) and (prefers-reduced-motion:no-preference){
@if(!empty($occasion['festive']))
body.sn-season-mouse,body.sn-season-mouse :is(a[href],button:enabled,[role="button"]){cursor:url("data:image/svg+xml,%3Csvg%20xmlns%3D%22http%3A%2F%2Fwww.w3.org%2F2000%2Fsvg%22%20width%3D%2232%22%20height%3D%2236%22%20viewBox%3D%220%200%2032%2036%22%3E%3Cdefs%3E%3ClinearGradient%20id%3D%22g%22%20x2%3D%221%22%20y2%3D%221%22%3E%3Cstop%20stop-color%3D%22%2363efaf%22%2F%3E%3Cstop%20offset%3D%221%22%20stop-color%3D%22%2300865e%22%2F%3E%3C%2FlinearGradient%3E%3C%2Fdefs%3E%3Cpath%20d%3D%22M13%2027h6v7h-6z%22%20fill%3D%22%23bc7746%22%20stroke%3D%22%23653e2c%22%2F%3E%3Cpath%20d%3D%22M16%205L8%2016h4L5%2023h5L2%2030Q16%2033%2030%2030L22%2023h5L20%2016h4Z%22%20fill%3D%22url(%23g)%22%20stroke%3D%22%23075a42%22%20stroke-width%3D%221.1%22%20stroke-linejoin%3D%22round%22%2F%3E%3Cpath%20d%3D%22M16%209L10%2016h4L7%2023h5L5%2029L14%2026L16%2017Z%22%20fill%3D%22%23adffde%22%20opacity%3D%22.3%22%2F%3E%3Cpath%20d%3D%22M9%2016Q16%2019%2023%2016M6%2023Q16%2027%2026%2023%22%20fill%3D%22none%22%20stroke%3D%22%23ffe9a0%22%20stroke-width%3D%221.2%22%2F%3E%3Ccircle%20cx%3D%2213%22%20cy%3D%2214%22%20r%3D%221.55%22%20fill%3D%22%23ff5365%22%2F%3E%3Ccircle%20cx%3D%2220%22%20cy%3D%2220%22%20r%3D%221.65%22%20fill%3D%22%23ffe56c%22%2F%3E%3Ccircle%20cx%3D%2211%22%20cy%3D%2224%22%20r%3D%221.5%22%20fill%3D%22%23ff6779%22%2F%3E%3Ccircle%20cx%3D%2220%22%20cy%3D%2228%22%20r%3D%221.6%22%20fill%3D%22%23a9d9ff%22%2F%3E%3Cpath%20d%3D%22M16%20.8l1.8%203.6%204%20.6-2.9%202.8.7%204-3.6-1.9-3.6%201.9.7-4L10.2%205l4-.6Z%22%20fill%3D%22%23ffdb58%22%20stroke%3D%22%23c88b20%22%20stroke-width%3D%22.7%22%2F%3E%3C%2Fsvg%3E") 16 1,auto}
body.sn-season-mouse :is(input,textarea,[contenteditable=true]){cursor:text}
body.sn-season-mouse input:not([type=text]):not([type=email]):not([type=search]):not([type=password]){cursor:auto}
@else
body.sn-season-mouse{cursor:url("data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg' width='26' height='26'%3E%3Cpath fill='%23163250' stroke='white' d='M1 1L2 21L7 16L11 24L15 22L11 14L18 14Z'/%3E%3Cpath fill='%23f8bd40' stroke='%237c5214' d='M20 1L21 5L25 6L21 7L20 11L19 7L15 6L19 5Z'/%3E%3C/svg%3E") 1 1,auto}
@endif
}
@if(!empty($occasion['hat']))
body.sn-holiday :is(.logo-mark,.pnl-avatar,.usr-av){position:relative;overflow:visible}
body.sn-holiday :is(.pnl-avatar,.usr-av)>img{border-radius:inherit}
body.sn-holiday :is(.logo-mark,.pnl-avatar,.usr-av):before,body.sn-holiday :is(.logo-mark,.pnl-avatar,.usr-av):after{content:"";position:absolute;z-index:3;pointer-events:none;left:13%;top:-39%;width:108%;aspect-ratio:900/717;background:url('/assets/sn-hat27.webp') center/contain no-repeat;transform:rotate(4deg);transform-origin:38% 72%}
body.sn-holiday :is(.logo-mark,.pnl-avatar,.usr-av):before{clip-path:polygon(0 0,100% 0,100% 48%,79% 57%,79% 72%,73% 83%,73% 100%,0 100%)}
body.sn-holiday :is(.logo-mark,.pnl-avatar,.usr-av):after{clip-path:polygon(78% 53%,93% 45%,100% 45%,100% 100%,70% 100%,70% 80%,78% 70%)}
@media (prefers-reduced-motion:no-preference){
body.sn-holiday :is(.logo-mark,.pnl-avatar,.usr-av):before{animation:snDrop .72s both}
body.sn-holiday :is(.logo-mark,.pnl-avatar,.usr-av):after{animation:snDrop .72s both,snSwing .8s .53s}
body.sn-holiday :is(.logo-mark,.pnl-avatar,.usr-av):hover:before,body.sn-holiday :is(.logo-mark,.pnl-avatar,.usr-av):hover:after{animation:snNod .45s}
@keyframes snDrop{0%{opacity:0;transform:translateY(-85%) rotate(-16deg)}65%{transform:translateY(7%) rotate(7deg)}85%{transform:translateY(-4%) rotate(2deg)}100%{transform:rotate(4deg)}}
@keyframes snSwing{0%,100%{rotate:0deg}25%{rotate:10deg}55%{rotate:-6deg}80%{rotate:3deg}}
@keyframes snNod{40%{transform:translateY(6%) rotate(-6deg)}75%{transform:translateY(-4%) rotate(7deg)}}
}
@endif
</style>
<b aria-hidden="true">{{ $occasion['icon'] }}</b>{{ $occasion['text'] }}<b aria-hidden="true">✦</b>
<script>
(()=>{
const box=document.currentScript.parentElement,logo=document.querySelector('#header .logo,.market-site-primary .logo');
const end={{ $occasion['end'] }}*1000;
let timer,hide,dispose=()=>{};
function show(){
 if(!box.showPopover || Date.now()>=end)return;
 if(!box.matches(':popover-open'))box.showPopover();clearTimeout(hide);hide=setTimeout(()=>box.hidePopover(),4200)
}
function check(){
 clearTimeout(timer);
 if(Date.now()<end){timer=setTimeout(check,Math.min(2147483000,end-Date.now()));return}
 dispose();clearTimeout(hide);box.remove();document.body.classList.remove('sn-season-mouse','sn-holiday');
 logo?.classList.remove('sn-season-logo');logo?.removeEventListener('pointerenter',show);logo?.removeEventListener('focus',show);
 window.removeEventListener('pageshow',check)
}
@if(empty($dashboard))
if(logo){
 @if(empty($occasion['hat']))
 logo.dataset.season=@json($occasion['icon']);logo.classList.add('sn-season-logo');
 @endif
 logo.addEventListener('pointerenter',show);logo.addEventListener('focus',show)
}
if(box.showPopover){
 box.popover='manual';box.hidden=false;
 try{const key='sn-occasion-'+end;if(!sessionStorage.getItem(key)){show();sessionStorage.setItem(key,'1')}}catch{}
}
@endif
@if($occasion['mouse'])
document.body.classList.add('sn-season-mouse');
@if(!empty($occasion['festive']))
const bursts=new Set(), reduce=matchMedia('(prefers-reduced-motion: reduce)');
function clearBursts(){for(const stop of bursts)stop()}
function celebrate(e){
 if(!e.isTrusted||e.button!==0||!e.detail||Date.now()>=end||reduce.matches||
    e.target.closest?.('input,textarea,select,[contenteditable],iframe,video,[role=textbox]'))return;
 if(bursts.size>=4)bursts.values().next().value();
 const c=document.createElement('canvas'),ctx=c.getContext('2d');
 if(!ctx)return;
 c.width=c.height=400;
 c.setAttribute('aria-hidden','true');
 c.style.cssText='position:fixed;pointer-events:none;z-index:2147483646;width:400px;height:400px;max-width:none;left:'+(e.clientX-200)+'px;top:'+(e.clientY-200)+'px';
 document.body.append(c);
 const colors=['#ff667d','#ffbd53','#67e9bb','#74b7ff','#f398da','#fff2a1','#64e4ee','#f58b60'];
 const rand=Math.random,start=performance.now();
 const particles=Array.from({length:34},(_,i)=>({
  angle:(i+rand()*.82)*Math.PI*2/34,r:60+rand()*90,delay:rand()*32,
  life:500+rand()*330,color:colors[i%8],w:1.3+rand()*1.6,len:4+rand()*9,
  drift:(rand()-.5)*26,spin:(rand()-.5)*.65
 }));
 let frame;
 function stop(){cancelAnimationFrame(frame);c.remove();bursts.delete(stop)}
 bursts.add(stop);
 ctx.lineCap='round';
 function draw(now){
  const age=now-start;
  if(age>862||reduce.matches)return stop();
  ctx.clearRect(0,0,400,400);
  if(age>=0&&age<210){
   ctx.globalAlpha=.5*(1-age/210);ctx.strokeStyle='#fff1ba';ctx.lineWidth=1.5;
   ctx.beginPath();ctx.arc(200,200,3+22*age/210,0,Math.PI*2);ctx.stroke()
  }
  for(const p of particles){
   const t=(age-p.delay)/p.life;
   if(t<0||t>=1)continue;
   const d=p.r*(1-(1-t)**3),a=p.angle+p.spin*t,l=p.len*(1-.48*t);
   const x=200+Math.cos(p.angle)*d+p.drift*t*t,y=200+Math.sin(p.angle)*d+34*t*t;
   ctx.globalAlpha=Math.min(1,(1-t)*2.5,t*18);ctx.lineWidth=p.w*(1-.46*t);ctx.strokeStyle=p.color;
   ctx.beginPath();ctx.moveTo(x,y);ctx.lineTo(x+Math.cos(a)*l,y+Math.sin(a)*l);ctx.stroke()
  }
  frame=requestAnimationFrame(draw)
 }
 frame=requestAnimationFrame(draw)
}
document.addEventListener('click',celebrate,{capture:true,passive:true});
document.addEventListener('visibilitychange',clearBursts);
dispose=()=>{
 document.removeEventListener('click',celebrate,true);
 document.removeEventListener('visibilitychange',clearBursts);
 clearBursts()
};
@endif
@endif
@if(!empty($occasion['hat']))
document.body.classList.add('sn-holiday');
@endif
window.addEventListener('pageshow',check);check()
})();
</script>
</div>
@endif
