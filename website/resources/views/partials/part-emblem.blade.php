{{--
  نشانِ شیشه‌ایِ متحرکِ دسته — یک تراشهٔ شیشه‌ای (glassmorphism) که روی چند
  لکهٔ رنگیِ شناور نشسته و هنگامِ دیده‌شدن با «مایعِ نور» پر می‌شود.
  فقط HTML و CSS است (بی‌تصویر و بی‌منبعِ بیرونی ⇒ CSP امن). بی‌جاوااسکریپت
  حالتِ نهایی کامل دیده می‌شود؛ انیمیشن فقط روی `.pv-anim.is-in` اجرا می‌شود.

  @param string $emblemCat    دستهٔ قطعه
  @param int    $emblemUnits  تعدادِ هسته‌ها (فقط برای پردازنده)
--}}
@php
    $kind = match ($emblemCat) {
        'cpu', 'gpu' => 'cpu',
        'ram' => 'ram',
        'disk', 'storage', 'raid' => 'disk',
        'nic', 'switch' => 'net',
        'psu', 'ups', 'pdu' => 'power',
        default => 'board',
    };
    $code = strtoupper(match ($emblemCat) {
        'disk', 'storage' => 'ssd',
        'switch' => 'net',
        default => (string) $emblemCat,
    });
    $cells = match ($kind) {
        'cpu' => max(1, min(16, (int) ($emblemUnits ?? 8))),
        'ram' => 8,
        'disk' => 5,
        'net' => 4,
        'power' => 0,
        default => 4,
    };
    $cols = match ($kind) {
        'ram' => 4,
        'disk' => 1,
        'net', 'board' => 2,
        default => (int) ceil(sqrt(max(1, $cells))),
    };
@endphp
<div class="pv-gem pv-gem-{{ $kind }}" aria-hidden="true">
  <i class="pv-gem-blob a"></i><i class="pv-gem-blob b"></i><i class="pv-gem-blob c"></i>
  <div class="pv-gem-tilt">
    <span class="pv-gem-pins"></span>
    <div class="pv-gem-plate">
      <span class="pv-gem-code">{{ $code }}</span>
      <div class="pv-gem-die">
        <span class="pv-gem-liquid"><i></i></span>
        @if($cells)
          <span class="pv-gem-cells" style="--cols:{{ $cols }}">
            @for($i = 0; $i < $cells; $i++)<i style="--i:{{ $i }}"></i>@endfor
          </span>
        @else
          <svg class="pv-gem-bolt" viewBox="0 0 24 24"><path d="M13 2 4 14h7l-1 8 9-12h-7z"/></svg>
        @endif
      </div>
      <span class="pv-gem-shine"></span>
    </div>
  </div>
</div>
