<div id="gp" class="container" data-locale="{{ $loc }}" data-copy="{{ json_encode($gp, JSON_UNESCAPED_UNICODE) }}">
  <section class="gp-console" aria-labelledby="gp-title">
    <div class="gp-copy">
      <div class="gp-kicker"><svg viewBox="0 0 42 20" width="42" aria-hidden="true"><path d="M1 10h10l4-7 6 15 5-12 3 4h12" stroke="currentColor" fill="none" stroke-width="2"/></svg> ICMP <span>·</span> {{ __('ui.nav_free') }}</div>
      <h1 id="gp-title">{{ $gp['h1a'] }} <span>{{ $gp['h1b'] }}</span></h1>
      <p>{{ $gp['lead'] }}</p>
      <form id="gp-form" data-endpoint="{{ lroute('api.lookup') }}">
        <label for="gp-host">{{ $gp['input'] }}</label>
        <div class="gp-bar">
          <input id="gp-host" type="text" dir="ltr" spellcheck="false" autocapitalize="off" autocomplete="off" placeholder="servernet.cloud" maxlength="255" required>
          <button type="submit"><svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><circle cx="12" cy="12" r="9"/><path d="m10 8 6 4-6 4z" fill="currentColor"/></svg>{{ $gp['start'] }}</button>
        </div>
      </form>
      <div class="gp-samples">{{ $gp['example'] }}
        <button type="button" dir="ltr">servernet.cloud</button><button type="button" dir="ltr">1.1.1.1</button>
      </div>
      <small>{{ $gp['privacy'] }}</small>
    </div>
    <div class="gp-orbit" aria-hidden="true" dir="ltr">
      <svg viewBox="0 0 340 300" fill="none">
        <defs>
          <radialGradient id="gp-sphere" cx=".28" cy=".2" r=".86"><stop stop-color="#127bb0" stop-opacity=".48"/><stop offset="1" stop-color="#071832" stop-opacity=".25"/></radialGradient>
          <linearGradient id="gp-ray"><stop stop-color="#589bff"/><stop offset="1" stop-color="#69ffe0"/></linearGradient>
        </defs>
        <g stroke="#6dc6ff" stroke-opacity=".27">
          <circle cx="170" cy="150" r="141" stroke-dasharray="2 7"/>
          <circle cx="170" cy="150" r="114" fill="url(#gp-sphere)"/>
          <g transform="rotate(-18 170 150)">
            <ellipse cx="170" cy="150" rx="45" ry="114"/><ellipse cx="170" cy="150" rx="88" ry="114"/>
            <ellipse cx="170" cy="150" rx="114" ry="34"/><ellipse cx="170" cy="150" rx="96" ry="84"/>
            <path d="M56 150H284M170 36V264"/>
          </g>
          <ellipse cx="170" cy="150" rx="163" ry="63" transform="rotate(-28 170 150)"/>
        </g>
        <path class="gp-lines" d="M38 193Q64 68 173 148Q225 8 291 86M95 55Q163 53 173 148Q286 124 252 241M173 148Q154 243 92 244" stroke="url(#gp-ray)" stroke-width="2"/>
        <circle class="gp-beacon" cx="173" cy="148" r="19" stroke="#52ffe5"/><circle cx="173" cy="148" r="8" fill="#6ffff0"/>
      </svg>
      @foreach(['ir','de','tr','az','ca'] as $cc)
        <img src="/assets/flags/{{ $cc }}.svg" alt="" width="34" height="34">
      @endforeach
    </div>
  </section>
  <div id="gp-message" role="status" aria-live="polite"></div>
  <section id="gp-results" hidden aria-labelledby="gp-results-title">
    <div class="gp-top">
      <h2 id="gp-results-title">{{ $gp['results'] }} <bdi dir="ltr" id="gp-target"></bdi></h2>
      <div id="gp-export"></div>
    </div>
    <div id="gp-stats"></div>
    <div class="gp-tools">
      <div id="gp-filters">
        @foreach(['all','yes','partial','timeout','unknown'] as $key)
          <button type="button" data-filter="{{ $key }}" aria-pressed="{{ $key === 'all' ? 'true' : 'false' }}">{{ $gp[$key] }}</button>
        @endforeach
      </div>
      <input type="search" dir="auto" id="gp-search" aria-label="{{ $gp['search'] }}" placeholder="{{ $gp['search'] }}">
      <button type="button" id="gp-sort" aria-pressed="false">{{ $gp['fastest'] }} ↓</button>
    </div>
    <table aria-labelledby="gp-results-title">
      <thead><tr>
        @foreach(['place','status','ratio','rtt','loss','ip'] as $key)
          <th scope="col">{{ $gp[$key] }}{{ $key === 'rtt' ? ' (ms)' : '' }}</th>
        @endforeach
      </tr></thead>
      <tbody></tbody>
    </table>
    <p id="gp-empty" hidden>{{ $gp['empty'] }}</p>
  </section>
  <nav class="gp-links"><a href="{{ lroute('lookup','global-http') }}">{{ $gp['web'] }} · HTTP</a><a href="{{ lroute('lookup','ping') }}">{{ $labels['ping'] }} · TCP</a><a href="{{ lroute('lookup','a') }}">{{ $labels['a'] }} · DNS</a></nav>
</div>
