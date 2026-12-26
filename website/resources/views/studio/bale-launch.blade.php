<!doctype html>
<html lang="fa" dir="rtl"><head>
<meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1,viewport-fit=cover">
<meta name="referrer" content="origin"><title>آراز | استودیو هوش مصنوعی سرورنت</title>
<style>
*{box-sizing:border-box}body{margin:0;min-height:100dvh;display:grid;place-items:center;background:radial-gradient(ellipse at 90% 0,#12485e,transparent 50%),#071829;color:#f4fbff;font:16px/1.9 Tahoma,sans-serif}
main{padding:28px;max-width:420px;width:100%}h1{font-size:24px;line-height:1.6;margin:.6em 0}p{color:#bfd4e2}small{letter-spacing:2px;color:#75ead2}
a,button{display:block;width:100%;background:#75ead2;color:#082639;text-decoration:none;text-align:center;font:inherit;padding:10px;border:0;border-radius:14px;cursor:pointer}a+a{margin-top:14px;background:#18354c;color:#e5f6fa}
svg{display:block;margin:0 0 32px}#fallback[hidden]{display:none}
</style></head>
<body><main>
<svg width="60" height="60" viewBox="0 0 60 60" aria-hidden="true"><path fill="#75ead2" d="M30 0Q33 27 60 30Q33 33 30 60Q27 33 0 30Q27 27 30 0"/><circle cx="50" cy="9" r="5" fill="white"/></svg>
<small dir="ltr">SERVERNET / ARAZ</small>
<h1>استودیو هوش مصنوعی سرورنت</h1>
<p id="status" role="status">در حال باز کردن فضای کار شما…</p>
@if ($ticket)
<form method="post" action="https://studio.servernet.cloud/auth/bale">
<input type="hidden" name="ticket" value="{{ $ticket }}"><button>ورود به استودیو</button></form>
<script nonce="{{ $nonce }}">document.forms[0].submit()</script>
@else
<form id="handoff" method="post" action="https://studio.servernet.cloud/auth/bale/embedded">
<input type="hidden" name="ticket" value=""></form>
<button id="connect" hidden>اتصال با شمارهٔ همین حساب بله</button>
<button id="back" hidden>بازگشت به گفت‌وگو</button>
<style>[hidden]{display:none!important}#back{background:#18354c;color:#e5f6fa;margin-top:12px}</style>
<script nonce="{{ $nonce }}" src="https://tapi.bale.ai/miniapp.js"></script>
<script nonce="{{ $nonce }}">
(() => {
  const status=document.getElementById('status'), connect=document.getElementById('connect'),
        back=document.getElementById('back'), form=document.getElementById('handoff');
  let app, pending, launched=false, poll;
  const message=(text, canConnect=false)=>{
    status.textContent=text;
    connect.hidden=!canConnect;
    back.hidden=false;
  };
  back.onclick=()=>{ if(app?.close)app.close();else history.back() };
  const stop=()=>{clearTimeout(poll);connect.disabled=false};
  function failed(error){
    stop();message('ورود تأیید نشد. مینی‌اپ را ببند و دوباره باز کن.'+(error?.status?' ('+error.status+')':''));
  }
  async function post(data){
    const registered=location.origin==='https://servernet.ir';
    const response=await fetch('https://servernet.cloud/bale/hermes/inline',{
      method:'POST',credentials:'omit',redirect:'error',referrerPolicy:'origin',
      headers:registered?{Accept:'application/json'}:{'Content-Type':'application/json',Accept:'application/json'},
      body:registered?new URLSearchParams(data):JSON.stringify(data)
    });
    if(!response.ok)throw Object.assign(new Error('launch'),{status:response.status});
    const result=await response.json();
    if(result.ticket && !launched){
      launched=true;stop();
      status.textContent='استودیوی شما آماده است…';
      connect.hidden=back.hidden=true;
      form.elements.ticket.value=result.ticket;
      form.submit();
    }
    return result;
  }
  async function check(left){
    if(launched)return;
    try{
      const result=await post({pending,action:'check'});
      if(launched)return;
      if(!result.waiting || left<=0){
        stop();message('اتصال کامل نشد. در گفت‌وگوی ربات «اتصال بله» را بزن یا از آراز راهنمایی بخواه.',true);
        return;
      }
      poll=setTimeout(()=>check(left-1),2000);
    }catch{failed()}
  }
  connect.onclick=async()=>{
    stop();connect.disabled=true;
    try{
      await post({pending,action:'contact'});
      if(launched)return;
      if(!app.requestContact){
        stop();message('در گفت‌وگو «اتصال بله» را بزن و شمارهٔ خودت را با دکمهٔ بله به اشتراک بگذار.');
        return;
      }
      status.textContent='منتظر تأیید بله هستم…';
      app.requestContact(()=>{});
      poll=setTimeout(()=>check(28),1000);
    }catch{failed()}
  };
  async function start(){
    for(let i=0;i<20;i++){
      app=window.Bale?.WebApp;
      if(app?.initData)break;
      await new Promise(resolve=>setTimeout(resolve,120));
    }
    try{app?.ready();app?.expand()}catch{}
    if(!app?.initData){
      message('اطلاعات ورود از بله نرسید. در گفت‌وگوی ربات /start را بفرست و روی «باز کردن استودیوی من» بزن.');
      return;
    }
    const result=await post({initData:app.initData});
    if(!launched && result.pending){
      pending=result.pending;
      message('با یک بار تأیید در بله، سرویس‌ها، تیکت‌ها، کیف پول و استودیوی حسابت اینجا در دسترس خواهند بود. برای قطع اتصال در گفت‌وگو /unlink را بفرست.',true);
    }
  }
  void start().catch(failed);
})();
</script>
@endif
</main></body></html>
