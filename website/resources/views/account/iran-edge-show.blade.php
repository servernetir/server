@extends('panel.layout')
@section('title','مدیریت سرویس ابری | سرورنت')
@push('panel-head')
  @include('partials.iran-edge-style')
@endpush
@section('panel')
@php
  $objects=$order->sku==='objects';
  $size=static fn($n)=>fa_num($n >= 1000000000 ? number_format($n/1000000000,2).' گیگابایت' : ($n>=1000000 ? number_format($n/1000000,2).' مگابایت' : ($n>=1000? number_format($n/1000,1).' کیلوبایت':number_format($n).' بایت')));
  $waiting=in_array($order->state,['queued','creating'],true);
@endphp
<div class="snedge ed-stack" dir="rtl">
  <nav class="ed-row"><a href="{{ lroute('account.iran-edge.index',['product'=>$order->sku]) }}">→ بازگشت به سرویس‌ها</a><small>سفارش {{ fa_num($order->id) }}</small></nav>
  @if(session('edge_success'))<div class="ed-tag ed-note" role="status">{{ session('edge_success') }}</div>@endif
  @if($errors->any())<div class="ed-note ed-warn" role="alert">{{ $errors->first() }}</div>@endif
  <section class="ed-box ed-blue ed-stack">
    <div class="ed-row"><strong>{{ $order->title() }}</strong>@include('partials.iran-edge-status',['edgeRow'=>$order])</div>
    <h1><bdi>{{ $order->input['label'] ?? $order->input['domain'] }}</bdi></h1>
    <div class="ed-row">
      <span>{{ fa_num(number_format($order->total())) }} تومان با مالیات</span>
      @if($order->paid_until)<span>پایان دوره ‌ {{ sdate($order->paid_until) }}</span>@endif
      @if($order->invoice_id)<a href="{{ lroute('account.invoice',$order->invoice_id) }}">مشاهدهٔ فاکتور ←</a>@endif
    </div>
    @if($renew)
      <form method="post" action="{{ lroute('account.iran-edge.quote') }}">@csrf
        <input type="hidden" name="sku" value="{{ $order->sku }}"><input type="hidden" name="renew" value="{{ $order->id }}">
        <button class="ed-btn">بررسی هزینهٔ تمدید ۳۰روزه</button>
      </form>
    @endif
  </section>
  @if($waiting)
    <section class="ed-box ed-stack" aria-live="polite">
      <h2>پرداخت شما ثبت شد</h2>
      <p>در حال بررسی و آماده‌سازی سرویس هستیم. نیازی به پرداخت دوباره نیست. پس از تأیید تحویل، فاکتور و ابزارهای مدیریت همین‌جا نمایش داده می‌شوند. اگر تحویل ظرف یک ساعت تأیید نشود، مبلغ به کیف پول برمی‌گردد.</p>
      <a class="ed-btn ed-lite" href="{{ lroute('account.iran-edge.show',$order->id) }}">بررسی وضعیت</a>
    </section>
    <script>setTimeout(function(){if(!document.hidden){location.reload()}},45000)</script>
  @elseif(!$order->usable())
    <div class="ed-note ed-warn">{{ in_array($order->state,['cancelled','refunded_review'],true) ? 'تحویل تأیید نشد و اعتبار برگشت خورد. برای پیگیری، شمارهٔ سفارش را در تیکت بنویسید.' : 'دورهٔ این سرویس به پایان رسیده است. برای پیگیری وضعیت با پشتیبانی تماس بگیرید.' }} <a href="{{ lroute('account.ticket.new') }}">ارسال تیکت</a></div>
  @elseif($unavailable)
    <div role="alert" class="ed-note ed-warn">وضعیت فعلی قابل دریافت نیست. چند دقیقهٔ دیگر صفحه را دوباره باز کنید.</div>
  @elseif(!$objects)
    <div class="ed-box ed-stack">
      <h2>اتصال زیردامنه به CDN</h2>
      <p>تنظیمات برای مبدأ <bdi>{{ $order->input['origin'] }}</bdi> ساخته شد. اگر رکورد قبلی دارید، پیش از تغییر از آن نسخه بردارید. رکورد زیر را در DNS دامنه ثبت کنید.</p>
      <div>نوع رکورد<code>CNAME</code></div>
      <div>نام<code>{{ $order->input['domain'] }}</code></div>
      <div>مقصد سرورنت<code>{{ $alias }}</code></div>
      <div class="ed-warn ed-note">تأیید سفارش به معنی انتقال ترافیک نیست. پس از انتشار DNS و صدور گواهی، بارگذاری امن زیردامنه را پیش از استفادهٔ عمومی بررسی کنید.</div>
    </div>
  @else
    <div class="ed-split">
      @foreach([['فضای مصرف‌شده',$order->used_bytes,config('iran_edge.capacity_bytes')],['دانلود مصرف‌شده',$order->egress_bytes,$order->egress_bytes_limit]] as [$label,$used,$limit])
        <div class="ed-box"><strong>{{ $label }}</strong><p>{{ $size($used) }} از {{ $size($limit) }}</p>
          <progress value="{{ $used }}" max="{{ max(1,$limit) }}" aria-label="{{ $label }}"></progress></div>
      @endforeach
    </div>
    <form class="ed-box ed-stack" id="edge-upload" method="post" enctype="multipart/form-data" action="{{ lroute('account.iran-edge.upload',$order->id) }}">
      @csrf
      <label>افزودن فایل خصوصی<input id="edge-file" type="file" name="file" required></label>
      <div class="ed-row"><small>حداکثر ۳۲ مگابایت برای هر فایل، بدون جاوااسکریپت ۲ مگابایت</small><button class="ed-btn" type="submit">بارگذاری فایل ↑</button></div>
      <progress hidden max="100" value="0" aria-label="پیشرفت بارگذاری"></progress>
      <span role="status" aria-live="polite"></span>
    </form>
    <section class="ed-box">
      <div class="ed-row"><h2>فایل‌های من ‌ · ‌ {{ fa_num(count($files)) }}</h2><a href="{{ lroute('account.iran-edge.show',$order->id) }}">تازه‌سازی</a></div>
      @forelse($files as $file)
        <div class="ed-row ed-file">
          <div><bdi>{{ $file['name'] }}</bdi><p>{{ $size($file['size']) }}</p></div>
          <form method="post" action="{{ lroute('account.iran-edge.download',[$order->id,$file['key']]) }}">@csrf
            <button type="submit" class="ed-btn ed-lite">دانلود ↓</button>
          </form>
          <details><summary>حذف</summary>
            <form class="ed-stack" method="post" action="{{ lroute('account.iran-edge.remove',[$order->id,$file['key']]) }}">@csrf @method('DELETE')
              <label class="ed-check"><input type="checkbox" name="confirm" value="1" required>حذف دائمی این فایل را تأیید می‌کنم.</label>
              <button type="submit" class="ed-btn ed-danger">حذف دائمی فایل</button>
            </form>
          </details>
        </div>
      @empty
        <p>هنوز فایلی ندارید. برای شروع، یک فایل از دستگاهتان انتخاب کنید.</p>
      @endforelse
    </section>
    <script>
    (() => {
        const form=document.getElementById('edge-upload'), info=form.querySelector('[role=status]'), meter=form.querySelector('progress');
        if(!window.XMLHttpRequest)return;
        form.addEventListener('submit',event=>{
            event.preventDefault();
            const file=form.elements.file.files[0], btn=form.querySelector('button');
            if(!file || btn.disabled)return;
            if(file.size===0 || file.size>{{ (int)config('iran_edge.max_file_bytes') }}){info.textContent='فایل باید غیرخالی و حداکثر ۳۲ مگابایت باشد.';return;}
            const chunk={{ \App\Services\Cloud\IranObjectsApi::CHUNK_BYTES }};
            const id=Array.from(crypto.getRandomValues(new Uint8Array(16)),b=>b.toString(16).padStart(2,'0')).join('');
            const send=offset=>{
                const end=Math.min(offset+chunk,file.size), xhr=new XMLHttpRequest();
                xhr.open('PUT',form.action);
                xhr.setRequestHeader('X-CSRF-TOKEN',form.elements._token.value);
                xhr.setRequestHeader('X-Upload-Name',encodeURIComponent(file.name));
                xhr.setRequestHeader('Content-Type','application/octet-stream');
                xhr.setRequestHeader('Accept','application/json');
                if(file.size>chunk){
                    xhr.setRequestHeader('X-Upload-Id',id);
                    xhr.setRequestHeader('X-Upload-Size',String(file.size));
                    xhr.setRequestHeader('X-Upload-Offset',String(offset));
                }
                xhr.timeout=120000;
                xhr.upload.onprogress=e=>{
                    if(e.lengthComputable){meter.value=100*(offset+e.loaded)/file.size;}
                };
                xhr.onloadend=()=>{
                    if(xhr.status===202 && end<file.size){send(end);return;}
                    if(xhr.status===204 && end===file.size){location.reload();return;}
                    btn.disabled=false;meter.hidden=true;
                    info.textContent='بارگذاری تأیید نشد. پیش از تلاش دوباره، فهرست را تازه و اندازهٔ فایل را بررسی کنید.';
                };
                xhr.send(file.slice(offset,end));
            };
            meter.value=0;meter.hidden=false;btn.disabled=true;info.textContent='در حال بارگذاری و بررسی فایل…';
            send(0);
        });
    })();
    </script>
  @endif
</div>
@endsection
