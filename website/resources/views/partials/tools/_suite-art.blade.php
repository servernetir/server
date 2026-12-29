@php
    $sxIcon = [
        'dns'=>'db', 'network'=>'shield', 'email'=>'mail', 'blacklist'=>'lock', 'pagespeed'=>'gauge',
        'ip'=>'globe', 'meet'=>'video', 'app-builder'=>'smartphone', 'domain-ideas'=>'sparkles',
        'speedtest'=>'zap', 'solutions'=>'box', 'webtools'=>'wrench', 'remote'=>'monitor', 'bpmn-designer'=>'layout',
    ];
@endphp
@if(isset($sxIcon[$suite]))
<div class="sx-scene" aria-hidden="true" dir="ltr">
    <svg viewBox="0 0 1600 300" preserveAspectRatio="none" fill="none">
        <defs>
            <linearGradient id="sx-light"><stop stop-color="var(--sx-a)"/><stop offset=".5" stop-color="var(--sx-b)"/><stop offset="1" stop-color="var(--sx-a)"/></linearGradient>
            <path id="sx-route" d="M-20 128 C285 -17 430 285 800 164 S1320 212 1620 52"/>
        </defs>
        <g stroke="url(#sx-light)">
            @for($i=0; $i<13; $i++)
                <path d="M-20 {{ 128+$i*8 }} C285 {{ -17+$i*15 }} 430 {{ 285-$i*9 }} 800 {{ 164+$i*5 }} S1320 {{ 212-$i*12 }} 1620 {{ 52+$i*14 }}" opacity="{{ 0.48-$i*.032 }}"/>
            @endfor
            <use href="#sx-route" class="sx-trace"/>
            <g opacity=".45">
                <path d="M0 25 L185 25 245 85H360L445 170H575 M1600 180H1440L1336 76H1240L1160 156H1060" stroke-dasharray="4 7"/>
                <circle cx="185" cy="25" r="6"/><circle cx="1336" cy="76" r="6"/>
            </g>
            <g fill="currentColor"><circle cx="360" cy="85" r="3"/><circle cx="1240" cy="76" r="3"/><circle cx="800" cy="164" r="4"/></g>
        </g>
    </svg>
</div>
<div class="sx-beacon" aria-hidden="true"><svg class="icon"><use href="#i-{{ $sxIcon[$suite] }}"/></svg></div>
@endif
<button type="button" class="sx-motion" hidden aria-pressed="true" aria-label="{{ $sx['motion'] }}" title="{{ $sx['motion'] }}">
    <svg width="20" height="20" viewBox="0 0 24 24" fill="currentColor" aria-hidden="true"><path d="M6 4h4v16H6zm8 0h4v16h-4z"/><path d="M6 3l14 9-14 9z"/></svg>
</button>
