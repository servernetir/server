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
 clearTimeout(hide);box.remove();document.body.classList.remove('sn-season-mouse');
 logo?.classList.remove('sn-season-logo');logo?.removeEventListener('pointerenter',show);logo?.removeEventListener('focus',show);
 window.removeEventListener('pageshow',check)
}
@if(empty($dashboard))
if(logo){
 logo.dataset.season=@json($occasion['icon']);logo.classList.add('sn-season-logo');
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
window.addEventListener('pageshow',check);check()
})();
</script>
</div>
@endif
