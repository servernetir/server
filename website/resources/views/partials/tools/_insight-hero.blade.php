@php
    $domainMode = $slug === 'whois';
    $endpoint = route($routePrefix.($domainMode ? 'api.whois' : 'api.audit'));
    $button = __('ui.tl_'.$slug.'_btn');
    $modeNames = ['whois' => 'WHOIS', 'seo' => 'SEO'];
    $modeIcons = ['whois' => 'globe', 'seo' => 'trend'];
@endphp
<section class="ti-hero" aria-labelledby="ti-title">
  <div class="ti-night" aria-hidden="true"></div>
  <svg class="ti-art" viewBox="0 0 1440 340" preserveAspectRatio="xMidYMax slice" fill="none" aria-hidden="true" dir="ltr">
    <defs>
      <linearGradient id="ti-fade" x1="0" y1="0" x2="0" y2="1">
        <stop stop-color="white"/><stop offset=".53" stop-color="#999"/><stop offset="1"/>
      </linearGradient>
      <mask id="ti-mask"><rect width="1440" height="340" fill="url(#ti-fade)"/></mask>
      <linearGradient id="ti-stroke">
        <stop stop-color="var(--ti-a)" stop-opacity=".15"/><stop offset=".27" stop-color="var(--ti-a)"/>
        <stop offset=".5" stop-color="var(--ti-b)"/><stop offset=".73" stop-color="var(--ti-a)"/>
        <stop offset="1" stop-color="var(--ti-a)" stop-opacity=".15"/>
      </linearGradient>
      <radialGradient id="ti-halo">
        <stop stop-color="var(--ti-a)" stop-opacity=".6"/><stop offset="1" stop-color="var(--ti-b)" stop-opacity="0"/>
      </radialGradient>
      <g id="ti-point">
        <circle r="22" fill="url(#ti-halo)"/>
        <circle r="8" stroke="var(--ti-a)" stroke-opacity=".7"/><circle r="3.5" fill="var(--ti-a)"/>
      </g>
      @if($domainMode)
      <pattern id="ti-grid" width="7" height="7" patternUnits="userSpaceOnUse"><circle cx="2" cy="2" r="1.05" fill="var(--ti-a)" opacity=".48"/></pattern>
      <clipPath id="ti-planet"><ellipse cx="720" cy="1080" rx="1180" ry="932"/></clipPath>
      @endif
    </defs>
    @if($domainMode)
    <ellipse cx="720" cy="166" rx="580" ry="95" fill="url(#ti-halo)" opacity=".72"/>
    <g mask="url(#ti-mask)">
      <g clip-path="url(#ti-planet)">
        <rect width="1440" height="340" fill="var(--ti-deep)"/>
        <rect width="1440" height="340" fill="url(#ti-grid)"/>
        <g stroke="url(#ti-stroke)" opacity=".5">
        @for($k=0; $k<6; $k++)
          <ellipse cx="720" cy="{{ 1080 + $k * $k * 7 }}" rx="1180" ry="932"/>
        @endfor
        </g>
        <g stroke="var(--ti-a)" stroke-opacity=".28">
        @for($k=-13; $k<=13; $k++)
          <path d="M{{ 720 + $k * 51 }} 100 q{{ $k * 13 }} 102 {{ $k * 18 }} 254"/>
        @endfor
        </g>
      </g>
    </g>
    <ellipse cx="720" cy="1080" rx="1180" ry="932" stroke="url(#ti-stroke)" stroke-width="1.7"/>
    @foreach(['M66 305 Q225 62 449 197','M267 239 Q466 36 733 172','M733 172 Q997 80 1149 224','M971 190 Q1256 12 1393 310'] as $arc)
      <path d="{{ $arc }}" stroke="url(#ti-stroke)" opacity=".54"/>
      <path d="{{ $arc }}" class="ti-flow" pathLength="100" stroke="var(--ti-a)" stroke-width="2" style="animation-delay:-{{ $loop->index }}s"/>
    @endforeach
    @foreach([[267,239],[449,197],[733,172],[971,190],[1149,224]] as [$x,$y])
      <use href="#ti-point" x="{{ $x }}" y="{{ $y }}"/>
    @endforeach
    @else
    <g mask="url(#ti-mask)" stroke="url(#ti-stroke)">
      @for($k=0;$k<24;$k++)
      <path d="M-35 {{ 134+$k*6 }} C260 {{ 404-$k*12 }} 383 {{ 22+$k*17 }} 681 {{ 201+$k*4 }} S1095 {{ 362-$k*16 }} 1490 {{ 56+$k*9 }}" opacity="{{ .68-$k*.018 }}"/>
      @endfor
    </g>
    <path id="ti-graph" d="M0 280 L170 210 274 244 436 173 590 222 720 181 843 200 1050 126 1190 171 1383 70 1490 104" stroke="url(#ti-stroke)" stroke-width="2" pathLength="100"/>
    <use href="#ti-graph" class="ti-flow"/>
    @foreach([[170,210],[274,244],[436,173],[590,222],[720,181],[843,200],[1050,126],[1190,171],[1383,70]] as [$x,$y])
      <use href="#ti-point" x="{{ $x }}" y="{{ $y }}"/>
    @endforeach
    @endif
  </svg>
  <div class="ti-center">
    <nav class="ti-switch" aria-label="{{ __('ui.nav_tools') }}">
      @foreach($modeNames as $type => $name)
        <a href="{{ lroute('tools', $type) }}" data-mode="{{ $type }}" @if($slug===$type)aria-current="page"@endif>
          <svg class="icon" aria-hidden="true"><use href="#i-{{ $modeIcons[$type] }}"/></svg>{{ $name }}
        </a>
      @endforeach
    </nav>
    <h1 id="ti-title">{{ $insight['h'] }} <span>{{ $insight['accent'] }}</span></h1>
    <p id="ti-lead">{{ $seoDescription }}</p>
    <form id="{{ $slug }}-form" class="ti-form" data-endpoint="{{ $endpoint }}">
      <div>
        <svg class="icon" aria-hidden="true"><use href="#i-{{ $domainMode ? 'globe' : 'link' }}"/></svg>
        <input type="text" id="{{ $slug }}-input" dir="ltr" inputmode="url" aria-labelledby="ti-title" aria-describedby="ti-lead"
            autocomplete="off" spellcheck="false" autocapitalize="none" required maxlength="{{ $domainMode ? 1024 : 255 }}"
            placeholder="{{ $domainMode ? 'example.com' : 'https://example.com' }}">
      </div>
      <button type="submit">
        <svg class="icon" aria-hidden="true"><use href="#i-{{ $domainMode ? 'search' : 'gauge' }}"/></svg>
        <span class="tsb-label">{{ $button }}</span><span class="dr-spin" hidden></span>
      </button>
    </form>
    <div class="ti-samples">
      <span>{{ $insight['try'] }}</span>
      @foreach(['servernet.cloud', 'example.org'] as $example)
      <button type="button" dir="ltr" data-sample="{{ ($domainMode ? '' : 'https://').$example }}">{{ $example }}</button>
      @endforeach
    </div>
    <div class="ti-message" id="{{ $slug }}-stage" role="status" hidden></div>
    <div class="ti-message" id="{{ $slug }}-error" role="alert" hidden></div>
  </div>
  <a class="ti-guide-link" href="#tool-guide">{{ $insight['guide'] }}<svg class="icon" aria-hidden="true"><use href="#i-chev"/></svg></a>
  <button type="button" class="ti-play" aria-pressed="true" aria-label="{{ $insight['motion'] }}" title="{{ $insight['motion'] }}" hidden>
    <svg viewBox="0 0 20 20" aria-hidden="true"><path d="M5 4h3v12H5zM12 4h3v12h-3z"/><path d="M5 3l11 7-11 7z"/></svg>
  </button>
</section>
<script>window.TOOL_INSIGHT = @json($insight);</script>
