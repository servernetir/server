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
<form method="post" action="https://console.servernet.cloud/api/studio/bale/entry">
<input type="hidden" name="initData"></form>
<div id="fallback" hidden><a href="https://ble.ir/servernetbot" target="_blank" rel="noopener">باز کردن آراز در بله</a>
<a href="https://studio.servernet.cloud/" target="_blank" rel="noopener">ورود از مرورگر</a></div>
<script nonce="{{ $nonce }}" src="https://tapi.bale.ai/miniapp.js"></script>
<script nonce="{{ $nonce }}">
const webapp=window.Bale?.WebApp;
try{webapp?.ready();webapp?.expand()}catch{}
if(webapp?.initData && window.top===window.self){
    document.forms[0].elements.initData.value=webapp.initData;
    document.forms[0].submit();
}else{
    document.getElementById('status').textContent='برای ورود خودکار، آراز را در برنامهٔ بله روی گوشی باز کن. در مرورگر هم می‌توانی با حساب سرورنت وارد شوی.';
    document.getElementById('fallback').hidden=false;
}
</script>
<noscript>جاوااسکریپت را فعال کن یا به studio.servernet.cloud برو.</noscript>
@endif
</main></body></html>
