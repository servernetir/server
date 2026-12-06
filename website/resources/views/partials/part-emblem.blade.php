{{--
  نشانِ متحرکِ دسته — یک تصویرِ SVGِ درون‌خطی که هنگامِ دیده‌شدن «پر» می‌شود.
  بی‌جاوااسکریپت هم کامل دیده می‌شود (حالتِ نهایی پیش‌فرض است و انیمیشن فقط
  وقتی `.pv-emblem.is-in` شد اجرا می‌شود). هیچ منبعِ بیرونی ندارد ⇒ CSP امن.

  @param string $emblemCat    دستهٔ قطعه
  @param int    $emblemUnits  تعدادِ واحدهای روشن‌شونده (هسته برای CPU، تراشه برای RAM)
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
    $units = max(1, min(16, (int) ($emblemUnits ?? 8)));
@endphp
<svg class="pv-emb pv-emb-{{ $kind }}" viewBox="0 0 200 160" role="img" aria-hidden="true" focusable="false">
  <defs>
    <linearGradient id="pvE-metal" x1="0" y1="0" x2="1" y2="1"><stop offset="0" stop-color="#eef4f7"/><stop offset="1" stop-color="#9fb2bd"/></linearGradient>
    <linearGradient id="pvE-fill" x1="0" y1="1" x2="0" y2="0"><stop offset="0" stop-color="#22d3ee"/><stop offset="1" stop-color="#3b82f6"/></linearGradient>
    <linearGradient id="pvE-gold" x1="0" y1="0" x2="0" y2="1"><stop offset="0" stop-color="#f6d77a"/><stop offset="1" stop-color="#c79a2c"/></linearGradient>
  </defs>

  @if($kind === 'cpu')
    {{-- پایه‌ها --}}
    <g class="pv-e-pins" fill="url(#pvE-gold)">
      @for($i = 0; $i < 10; $i++)
        <rect x="{{ round(46 + $i * 11.4, 1) }}" y="12" width="5" height="10" rx="1.5" style="--i:{{ $i }}"/>
        <rect x="{{ round(46 + $i * 11.4, 1) }}" y="138" width="5" height="10" rx="1.5" style="--i:{{ $i }}"/>
        <rect x="32" y="{{ round(26 + $i * 11.4, 1) }}" width="10" height="5" rx="1.5" style="--i:{{ $i }}"/>
        <rect x="158" y="{{ round(26 + $i * 11.4, 1) }}" width="10" height="5" rx="1.5" style="--i:{{ $i }}"/>
      @endfor
    </g>
    <rect x="40" y="20" width="120" height="120" rx="10" fill="#0c5e4a" stroke="#18a07c" stroke-width="1.5"/>
    {{-- مسیرهای مدار --}}
    <g class="pv-e-traces" fill="none" stroke="#5eead4" stroke-width="1.4" stroke-linecap="round">
      <path d="M62 44 H50 V30"/><path d="M138 44 H150 V30"/><path d="M62 116 H50 V130"/><path d="M138 116 H150 V130"/>
      <path d="M80 40 V28"/><path d="M120 40 V28"/><path d="M80 120 V132"/><path d="M120 120 V132"/>
    </g>
    {{-- درپوشِ فلزی که از پایین پر می‌شود --}}
    <rect x="60" y="40" width="80" height="80" rx="7" fill="url(#pvE-metal)" stroke="#8ea3ae"/>
    <clipPath id="pvE-ihs"><rect x="60" y="40" width="80" height="80" rx="7"/></clipPath>
    <g clip-path="url(#pvE-ihs)">
      <rect class="pv-e-fill" x="60" y="40" width="80" height="80" fill="url(#pvE-fill)" opacity=".9"/>
    </g>
    {{-- هسته‌ها --}}
    @php $cols = (int) ceil(sqrt($units)); $rows = (int) ceil($units / $cols); $cw = 64 / $cols; $ch = 64 / $rows; @endphp
    <g class="pv-e-units">
      @for($i = 0; $i < $units; $i++)
        <rect x="{{ round(68 + ($i % $cols) * $cw + 1.5, 2) }}" y="{{ round(48 + intdiv($i, $cols) * $ch + 1.5, 2) }}"
              width="{{ round($cw - 3, 2) }}" height="{{ round($ch - 3, 2) }}" rx="2" style="--i:{{ $i }}"/>
      @endfor
    </g>
  @elseif($kind === 'ram')
    <rect x="12" y="44" width="176" height="62" rx="5" fill="#0c5e4a" stroke="#18a07c" stroke-width="1.5"/>
    <rect x="96" y="100" width="8" height="8" fill="#05070f"/>
    <g class="pv-e-pins" fill="url(#pvE-gold)">
      @for($i = 0; $i < 22; $i++)
        <rect x="{{ round(18 + $i * 7.6, 1) }}" y="106" width="4.6" height="10" rx="1" style="--i:{{ $i }}"/>
      @endfor
    </g>
    <g class="pv-e-units">
      @for($i = 0; $i < 8; $i++)
        <rect x="{{ round(20 + $i * 20.5, 1) }}" y="54" width="16" height="30" rx="2" style="--i:{{ $i }}"/>
      @endfor
    </g>
    <clipPath id="pvE-ram"><rect x="12" y="44" width="176" height="62" rx="5"/></clipPath>
    <g clip-path="url(#pvE-ram)"><rect class="pv-e-sweep" x="-60" y="44" width="40" height="62" fill="#fff" opacity=".18"/></g>
  @elseif($kind === 'disk')
    <rect x="44" y="18" width="112" height="124" rx="10" fill="url(#pvE-metal)" stroke="#8ea3ae"/>
    <rect x="56" y="30" width="88" height="40" rx="5" fill="#0f1a2b"/>
    <text x="100" y="55" text-anchor="middle" font-size="11" font-family="Arial,sans-serif" fill="#7dd3fc" letter-spacing="2">STORAGE</text>
    <g class="pv-e-units">
      @for($i = 0; $i < 6; $i++)
        <rect x="58" y="{{ round(80 + $i * 9, 1) }}" width="84" height="6" rx="3" style="--i:{{ $i }}"/>
      @endfor
    </g>
    <circle class="pv-e-led" cx="146" cy="132" r="3.2" fill="#34d399"/>
  @elseif($kind === 'net')
    <rect x="16" y="48" width="168" height="64" rx="6" fill="#0c5e4a" stroke="#18a07c" stroke-width="1.5"/>
    <g class="pv-e-units">
      @for($i = 0; $i < 4; $i++)
        <rect x="{{ round(28 + $i * 38, 1) }}" y="62" width="28" height="24" rx="3" style="--i:{{ $i }}"/>
      @endfor
    </g>
    <g class="pv-e-traces" fill="none" stroke="#5eead4" stroke-width="1.4"><path d="M24 100 H176"/></g>
    <g class="pv-e-pins" fill="url(#pvE-gold)">
      @for($i = 0; $i < 18; $i++)<rect x="{{ round(30 + $i * 8, 1) }}" y="112" width="5" height="9" rx="1" style="--i:{{ $i }}"/>@endfor
    </g>
  @elseif($kind === 'power')
    <rect x="40" y="22" width="120" height="116" rx="12" fill="url(#pvE-metal)" stroke="#8ea3ae"/>
    <clipPath id="pvE-pw"><rect x="40" y="22" width="120" height="116" rx="12"/></clipPath>
    <g clip-path="url(#pvE-pw)"><rect class="pv-e-fill" x="40" y="22" width="120" height="116" fill="url(#pvE-fill)" opacity=".85"/></g>
    <polygon class="pv-e-bolt" points="108,36 72,88 98,88 90,126 130,70 104,70" fill="#fff"/>
  @else
    <rect x="22" y="26" width="156" height="108" rx="10" fill="#0c5e4a" stroke="#18a07c" stroke-width="1.5"/>
    <g class="pv-e-traces" fill="none" stroke="#5eead4" stroke-width="1.4" stroke-linecap="round">
      <path d="M40 46 H80 V66"/><path d="M160 46 H120 V66"/><path d="M40 114 H80 V94"/><path d="M160 114 H120 V94"/>
    </g>
    <rect x="76" y="62" width="48" height="36" rx="5" fill="url(#pvE-metal)"/>
    <g class="pv-e-units">
      @for($i = 0; $i < 4; $i++)<rect x="{{ 82 + ($i % 2) * 19 }}" y="{{ 67 + intdiv($i, 2) * 14 }}" width="17" height="12" rx="2" style="--i:{{ $i }}"/>@endfor
    </g>
  @endif
</svg>
