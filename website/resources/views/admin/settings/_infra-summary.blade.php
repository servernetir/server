@php
  $watch = json_decode((string) \App\Models\Setting::get('araz_infra_watch_v1'), true);
  $recent = ($watch['at'] ?? 0) >= time()-1200 && ($watch['at'] ?? 0) <= time();
  $key = array_keys(\App\Services\Cloud\CloudManager::DRIVERS)[$infraStatus['number']-1] ?? '';
  $health = $recent ? ($watch['sales'][$key] ?? []) : [];
  $closed = $infraStatus['sales_disabled'] ?? false;
  $connected = $infraStatus['connected'] ?? null;
  $when = $infraStatus['checked_at'] ? \Illuminate\Support\Carbon::parse($infraStatus['checked_at'])->timezone('Asia/Tehran')->format('H:i') : null;
@endphp
<summary class="set-infra-summary" style="flex-wrap:wrap" aria-label="زیرساختِ {{ fa_num($infraStatus['number']) }} — {{ $infraStatus['name'] }}">
  <span class="set-infra-name"><span class="set-infra-number" aria-hidden="true">{{ fa_num($infraStatus['number']) }}</span><b>{{ $infraStatus['name'] }}</b></span>
  <span class="set-infra-status" data-state="{{ $infraStatus['state'] }}" @if($closed) style="color:var(--dim)" @endif>{{ $closed ? 'فروش غیرفعال' : $infraStatus['label'] }}</span>
  <span style="order:5;flex-basis:100%;font-size:12px;line-height:1.9;color:var(--dim)">
    <span style="color:var(--{{ $connected === true ? 'green' : ($connected === false ? 'red' : 'amber') }})">{{ $connected === true ? 'متصل' : ($connected === false ? 'آزمون اتصال ناموفق' : 'بدون آزمون معتبر') }}</span>
    @if($when) · ساعت {{ fa_num($when) }} تهران @endif
    @if(!$recent) · گزارش تازهٔ آراز در دسترس نیست
    @elseif($health)
      @unless($closed) · {{ fa_num($health['offers']) }} پلن قابل فروش @endunless
      @if($health['retry']) · <span style="color:var(--amber)">{{ fa_num($health['retry']) }} پلن در انتظار بازآزمایی قیمت</span> @endif
      @if($health['held']) · <span style="color:var(--amber)">{{ fa_num($health['held']) }} توقف خودکار تحویل</span> @endif
      @if(in_array($key,$watch['stuck'] ?? [],true)) · نیازمند بررسی بازیابی @endif
      · پایش آراز {{ fa_num(\Illuminate\Support\Carbon::createFromTimestamp($watch['at'],'Asia/Tehran')->format('H:i')) }}
    @endif
  </span>
</summary>
