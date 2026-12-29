@php
  $irImages = $osList->concat($appList)->unique('key')->values();
  $irTitle = static function ($image) {
      if (!$image) { return null; }
      $label = \App\Services\Customer\CloudPublicLabel::safe($image->label, 'سیستم‌عامل');
      $family = ['ubuntu'=>'Ubuntu', 'debian'=>'Debian', 'fedora'=>'Fedora', 'centos'=>'CentOS', 'rocky'=>'Rocky Linux', 'windows'=>'Windows Server'][$image->family ?? ''] ?? '';
      return $family && preg_match('/^[0-9]/', (string) $label) ? $family.' '.$label : $label;
  };
  $irCurrent = $irTitle($irImages->firstWhere('key', $inst->image_key));
  $irCanInstall = !$irLocked && !empty($reinstallToken) && ($caps['rebuild'] ?? false) && $irImages->isNotEmpty();
@endphp
<style>
.snh{--sn-mint:#72f2d5;--sn-tint:color-mix(in srgb,#18b7a4 9%,transparent);scroll-margin-top:100px;border:1px solid var(--line,#becad7);border-radius:20px;overflow:hidden;margin-block:22px;font-size:14px;line-height:1.9;container-type:inline-size}
.snh *{box-sizing:border-box}.snh :is(p,h2,h3,fieldset){margin:0}.snh :is(button,input){font:inherit}.snh-head{isolation:isolate;position:relative;background:radial-gradient(ellipse at 9% 120%,#185867,transparent 58%),linear-gradient(122deg,#103041,#101f39);color:#eafaff;padding:26px 28px;display:flex;align-items:center;justify-content:space-between;gap:12px}
.snh-head:before{content:"";position:absolute;inset:0;z-index:-1;background-image:radial-gradient(#85efdb55 .9px,transparent 1px);background-size:16px 16px;mask-image:linear-gradient(90deg,black,transparent 64%)}
.snh h2{font-size:clamp(19px,4cqw,26px);color:white;line-height:1.6;margin:4px 0}.snh-head p{font-size:13px;color:#d4e5f1}.snh-head small{color:var(--sn-mint);font-weight:750}.snh-art{width:150px;flex-shrink:0;overflow:visible}
.snh-body{padding:18px;display:grid;gap:12px}.snh details{border:1px solid var(--line,#c9d6dd);border-radius:14px;min-width:0}.snh details[open] summary{background:var(--sn-tint);border-radius:14px 14px 0 0}.snh summary{display:flex;cursor:pointer;padding:15px;align-items:center;gap:12px;list-style:none}.snh summary::-webkit-details-marker{display:none}.snh summary:after{content:"";width:8px;height:8px;border-block-end:2px solid currentColor;border-inline-start:2px solid currentColor;transform:rotate(45deg);margin-inline-start:auto;flex:none}.snh details[open] summary:after{transform:rotate(225deg)}
.snh .snh-badge{display:grid;place-items:center;flex:none;width:38px;height:38px;border-radius:12px;background:var(--sn-tint)}.snh summary svg{width:22px;height:22px;fill:none;stroke:currentColor;stroke-width:1.6;stroke-linecap:round;stroke-linejoin:round}.snh summary small{display:block;color:var(--dim);font-size:12px;line-height:1.7}
.snh-form{padding:18px;display:grid;gap:14px}.snh fieldset{border:0;padding:0;min-width:0}.snh legend{font-weight:bold;padding:0;margin-bottom:10px}.snh-grid{display:grid;grid-template-columns:repeat(auto-fit,minmax(min(100%,165px),1fr));gap:9px;max-height:315px;overflow-y:auto;padding:3px}
.snh-choice{display:flex;align-items:center;gap:9px;cursor:pointer;padding:12px;border:1px solid var(--line,#becad7);border-radius:12px;overflow-wrap:anywhere;line-height:1.6}.snh-choice b{font:600 14px/1.5 system-ui}.snh-choice:has(:checked){background:var(--sn-tint);border-color:#0aab96;box-shadow:0 0 0 1px #0aab96}.snh input:is([type=radio],[type=checkbox]){width:18px;height:18px;accent-color:#078578;flex:none;margin:0}
.snh-note,.snh-risk{padding:14px 16px;border-radius:12px;background:var(--sn-tint);line-height:2}.snh-risk{background:color-mix(in srgb,#e88e38 10%,transparent);border-inline-start:3px solid #e79242}.snh-check{display:flex;align-items:flex-start;gap:9px}.snh-check input{margin-top:5px!important}.snh-last{display:flex;align-items:end;gap:14px;flex-wrap:wrap}.snh-last label{flex:1;min-width:min(100%,190px)}.snh-last input{display:block;border:1px solid var(--line,#becad7);color:inherit;background:transparent;padding:9px 13px;border-radius:11px;width:100%;margin-top:4px}.snh .pnl-btn{width:fit-content;max-width:100%;white-space:normal;min-height:44px}.snh :focus-visible{outline:2px solid #168fc4;outline-offset:3px}.snh button:disabled{opacity:.55;cursor:wait}.snh-list{display:grid;gap:0;list-style:none;margin:0;padding:0}.snh-list li{display:flex;gap:12px;flex-wrap:wrap;justify-content:space-between;align-items:center;padding:11px 0;border-bottom:1px solid var(--line,#becad7)}.snh time{font-size:13px;color:var(--dim);font-variant-numeric:tabular-nums}
@container(max-width:520px){.snh-head{padding:20px}.snh-art{width:80px}.snh-body{padding:10px}.snh summary{padding:12px;gap:9px}.snh-form{padding:12px}.snh .pnl-btn{width:100%;justify-content:center}.snh summary small{font-size:11.5px}}
@container(max-width:355px){.snh-art{display:none}.snh .snh-badge{width:30px;height:34px}}
@media(prefers-reduced-motion:no-preference){.snh-art .snh-signal{animation:snhPulse 3s ease-in-out infinite alternate}.snh summary:after,.snh-choice{transition:all .2s ease}@keyframes snhPulse{from{opacity:.45}to{opacity:1}}}
</style>
<section class="snh" id="sn-recovery" dir="rtl" aria-labelledby="sn-operations">
  <header class="snh-head">
    <div><small>سرورنت ‌ / ‌ ابر ایران</small>
      <h2 id="sn-operations">نصب و بازیابی سرور</h2>
      <p>@if($irCurrent && !$irLocked)سیستم‌عامل فعلی ‌ <bdi dir="ltr">{{ $irCurrent }}</bdi>@elseمدیریت سیستم‌عامل و رویدادهای اخیر@endif</p>
    </div>
    <svg class="snh-art" viewBox="0 0 165 102" fill="none" stroke="#90d5e0" stroke-linejoin="round" aria-hidden="true">
      <path d="M8 75 78 39 154 73 84 100Z" stroke-dasharray="4 5" opacity=".6"/>
      @foreach([36,18,0] as $dy)
        <g transform="translate(0 {{ $dy }})"><path d="M29 27 80 4 136 26 84 49Z" fill="#204860"/>
        <path d="M29 27v11l55 23V49Z" fill="#132c49"/><path d="M84 49v12l52-24V26Z" fill="#12616b"/>
        <path d="M37 36l19 8" stroke-linecap="round" stroke-width="2"/><circle class="snh-signal" cx="123" cy="37" r="2" fill="#79ffca"/></g>
      @endforeach
      <path d="m68 26 10 5 18-10" stroke="#72f2d5" stroke-width="4" stroke-linecap="round"/>
    </svg>
  </header>
  <div class="snh-body">
    @if(($reinstallState ?? null) === 'pending')
      <p class="snh-note" role="status">درخواست ثبت شد. نتیجه را از سرور بررسی می‌کنیم. این صفحه خودکار به‌روز می‌شود. نیازی به ارسال دوباره نیست.</p>
    @elseif(in_array($reinstallState ?? null, ['review','access'], true))
      <div class="snh-risk" role="status">
        <p>{{ $reinstallState === 'review' ? 'نتیجهٔ عملیات هنوز تأیید نشده است. برای جلوگیری از آسیب به داده‌ها، عملیات جدید متوقف شد.' : 'نصب تأیید شد. برای ورود، رمز تازه تنظیم کنید یا از پشتیبانی کمک بگیرید.' }}</p>
        <a href="{{ lroute('account.ticket.new') }}" class="pnl-btn">درخواست بررسی از پشتیبانی</a>
      </div>
    @elseif($inRescue ?? false)
      <p class="snh-note">سرور در حالت نجات است. از کنسول مرورگر برای بررسی دیسک استفاده کنید و پس از تعمیر از این حالت خارج شوید.</p>
    @endif
    @if($irCanInstall)
    <details>
      <summary><span class="snh-badge"><svg viewBox="0 0 24 24"><path d="M4 3h16v13H4zM8 21h8m-4-5v5M9 8l2 2-2 2m4 0h3"/></svg></span>
        <span><strong>تغییر یا نصب دوبارهٔ سیستم‌عامل</strong><small>{{ fa_num($irImages->count()) }} گزینهٔ سازگار با این سرور ‌ · ‌ دیسک اصلی پاک می‌شود</small></span></summary>
      <form class="snh-form" method="post" action="{{ lroute('account.cloud.rebuild', $service) }}" autocomplete="off">
        @csrf
        <input type="hidden" name="reinstall_token" value="{{ $reinstallToken }}">
        <fieldset><legend>۱ ‌ / ‌ انتخاب نسخه</legend>
          <div class="snh-grid">
            @foreach($irImages as $irImage)
              <label class="snh-choice"><input type="radio" name="image" value="{{ $irImage->key }}" required>
                <span><b dir="ltr">{{ $irTitle($irImage) }}</b>
                @if($inst->image_key === $irImage->key)<small style="display:block">نسخهٔ فعلی</small>@endif</span>
              </label>
            @endforeach
          </div>
        </fieldset>
        <fieldset><legend>۲ ‌ / ‌ بررسی قبل از نصب</legend>
          <div class="snh-risk"><strong>این کار بازگشت‌پذیر نیست.</strong> تمام فایل‌ها، پایگاه‌های داده و تنظیمات روی دیسک اصلی حذف می‌شوند. پیش از نصب یک نسخهٔ پشتیبان خارج از سرور تهیه و بازیابی آن را آزمایش کنید. اتصال‌های فعال قطع می‌شوند و روش ورود ممکن است تغییر کند.</div>
        </fieldset>
        <label class="snh-check"><input type="checkbox" name="acknowledge" value="1" required>پاک شدن دیسک اصلی این سرور را می‌پذیرم و آمادهٔ نصب هستم.</label>
        <div class="snh-last">
          <label>۳ ‌ / ‌ برای تأیید، <bdi dir="ltr">DELETE</bdi> را بنویسید<input dir="ltr" type="text" name="confirm" pattern="DELETE" required maxlength="6" spellcheck="false" autocomplete="off"></label>
          <button type="submit" class="pnl-btn danger">پاک کردن دیسک و نصب</button>
        </div>
      </form>
    </details>
    @elseif(!$irLocked && $service->status === 'active' && ($reinstallState ?? null) !== 'access')
      <p class="snh-note">فعلاً نسخهٔ قابل نصب برای این سرور تأیید نشده است. <a href="{{ lroute('account.ticket.new') }}">درخواست بررسی سازگاری</a></p>
    @endif
    @if(($caps['rescue'] ?? false) && !empty($reinstallToken))
      <details @if($inRescue) open @endif>
        <summary><span class="snh-badge"><svg viewBox="0 0 24 24"><circle cx="12" cy="12" r="10"/><circle cx="12" cy="12" r="4"/><path d="m5 5 4 4m6 6 4 4m0-14-4 4m-6 6-4 4"/></svg></span>
        <span><strong>{{ $inRescue ? 'خروج از حالت نجات' : 'حالت نجات' }}</strong><small>بررسی مشکل راه‌اندازی از طریق کنسول مرورگر</small></span></summary>
        <form class="snh-form" method="post" action="{{ lroute('account.cloud.rescue', $service) }}">
          @csrf
          <input type="hidden" name="reinstall_token" value="{{ $reinstallToken }}">
          <input type="hidden" name="mode" value="{{ $inRescue ? 'exit' : 'enter' }}">
          <p>{{ $inRescue ? 'تغییرات ذخیره‌نشده در محیط موقت از بین می‌رود. سرور دوباره از دیسک اصلی راه‌اندازی می‌شود.' : 'سرور با یک محیط موقت بالا می‌آید. برای عیب‌یابی باید کار با کنسول و دیسک را بلد باشید. تغییر دستی فایل‌های دیسک اصلی دائمی است.' }}</p>
          <label class="snh-check"><input type="checkbox" name="confirm" value="1" required>قطع موقت سرویس و راه‌اندازی دوباره را تأیید می‌کنم.</label>
          <button class="pnl-btn" type="submit">{{ $inRescue ? 'بازگشت به سیستم‌عامل اصلی' : 'ورود به حالت نجات' }}</button>
        </form>
      </details>
    @endif
    <details data-history="{{ lroute('account.cloud.activity', $service) }}">
      <summary><span class="snh-badge"><svg viewBox="0 0 24 24"><path d="M3 9a9 9 0 1 1 1 9M3 3v6h6M12 8v5l3 2"/></svg></span>
        <span><strong>تاریخچهٔ عملیات</strong><small>آخرین رویدادهای سرور به وقت تهران</small></span></summary>
      <div class="snh-form"><p role="status" aria-live="polite"></p><ol class="snh-list"></ol><button class="pnl-btn" type="button">به‌روزرسانی</button></div>
    </details>
  </div>
</section>
<script>
(function(){
  const root=document.getElementById('sn-recovery');
  root.querySelectorAll('form').forEach(form=>form.addEventListener('submit',e=>{
    if(form.dataset.busy){ e.preventDefault();return; }
    form.dataset.busy='1';form.querySelector('button').disabled=true;
  }));
  const block=root.querySelector('[data-history]'), list=block.querySelector('ol'), status=block.querySelector('p'), button=block.querySelector('button');
  let done=false;
  async function refresh(){
    if(button.disabled)return;
    button.disabled=true;status.textContent='در حال دریافت رویدادها…';list.replaceChildren();
    try{
      const response=await fetch(block.dataset.history,{headers:{Accept:'application/json'},cache:'no-store'});
      if(!response.ok)throw Error();
      const data=await response.json(), clock=new Intl.DateTimeFormat('fa-IR',{timeZone:'Asia/Tehran',month:'long',day:'numeric',hour:'2-digit',minute:'2-digit'});
      data.items.forEach(row=>{
        const item=document.createElement('li'), title=document.createElement('span'), time=document.createElement('time');
        title.textContent=row.label+(row.success===false?' · ناموفق':row.success===true?' · موفق':'');
        time.dateTime=row.at;time.textContent=clock.format(new Date(row.at));item.append(title,time);list.append(item);
      });
      status.textContent=list.children.length?'':'رویدادی برای نمایش در دسترس نیست.';done=true;
    } catch { status.textContent='دریافت تاریخچه ممکن نشد. کمی بعد دوباره امتحان کنید.'; }
    finally {button.disabled=false;}
  }
  block.addEventListener('toggle',()=>{if(block.open&&!done)refresh()});
  button.addEventListener('click',refresh);
})();
</script>
