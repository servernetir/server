@if(!empty($occasion))
<div data-nosnippet id="sn-occasion" @if(empty($dashboard)) hidden @endif>
<style>
#sn-occasion{background:linear-gradient(112deg,#103756,#135752);color:white;padding:10px 18px;border-radius:16px;margin:0 0 16px;font-size:14px;text-align:center}
#sn-occasion b{color:#ffe49e;margin-inline:8px}
.sn-season-logo{position:relative}
.sn-season-logo:after{content:attr(data-season);position:absolute;inset-inline-start:-6px;top:-12px;font:20px/1.2 sans-serif;pointer-events:none}
#sn-occasion[popover]{position:fixed;inset:auto 0 24px;margin:auto;width:fit-content;max-width:90vw;pointer-events:none;border:0}
@media (hover:hover) and (pointer:fine) and (prefers-reduced-motion:no-preference){
body.sn-season-mouse{cursor:url("data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg' width='26' height='26'%3E%3Cpath fill='%23163250' stroke='white' d='M1 1L2 21L7 16L11 24L15 22L11 14L18 14Z'/%3E%3Cpath fill='%23f8bd40' stroke='%237c5214' d='M20 1L21 5L25 6L21 7L20 11L19 7L15 6L19 5Z'/%3E%3C/svg%3E") 1 1,auto}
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
let timer,hide;
function show(){
 if(!box.showPopover || Date.now()>=end)return;
 if(!box.matches(':popover-open'))box.showPopover();clearTimeout(hide);hide=setTimeout(()=>box.hidePopover(),4200)
}
function check(){
 clearTimeout(timer);
 if(Date.now()<end){timer=setTimeout(check,Math.min(2147483000,end-Date.now()));return}
 clearTimeout(hide);box.remove();document.body.classList.remove('sn-season-mouse','sn-holiday');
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
@endif
@if(!empty($occasion['hat']))
document.body.classList.add('sn-holiday');
@endif
window.addEventListener('pageshow',check);check()
})();
</script>
</div>
@endif
