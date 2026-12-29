<div id="gp" data-type="{{ $type }}" data-locale="{{ $loc }}" data-copy="{{ json_encode($gp, JSON_UNESCAPED_UNICODE) }}">
  <section class="gp-console" aria-labelledby="gp-title">
  @include('partials.tools._suite-art')
    <div class="gp-sky" data-sn-region-group data-sn-nodes="{}" inert aria-hidden="true" dir="ltr">
      @include('partials.atlas-home-globe', [
        'atlasRouteCountries' => ['DE','US','FR','GB','JP','TR','CA','BR','IN','NL','SG','AU','SE','AE','KR','IT','ES','ZA'],
        'atlasDefault' => 'TR',
      ])
    </div>
    <div class="gp-orbit" aria-hidden="true" dir="ltr">
      @foreach(['de','ca','jp','tr','fr','az'] as $cc)
        <img src="/assets/flags/{{ $cc }}.svg" alt="" width="34" height="34">
      @endforeach
    </div>
    <div class="gp-copy">
      <nav class="gp-switch">
        <a href="{{ lroute('lookup','global-ping') }}" @if(!$webCheck) aria-current="page" @endif>
          <svg width="22" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><path d="M1 12h6l3-9 4 18 3-9h6"/></svg>
          {{ $webCopy['pingTab'] }}
        </a>
        <a href="{{ lroute('lookup','global-http') }}" @if($webCheck) aria-current="page" @endif>
          <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true"><circle cx="12" cy="12" r="10"/><ellipse cx="12" cy="12" rx="4" ry="10"/><path d="M2 12h20"/></svg>
          {{ $webCopy['webTab'] }}
        </a>
      </nav>
      <h1 id="gp-title">{{ $gp['h1a'] }} <span>{{ $gp['h1b'] }}</span></h1>
      <p>{{ $gp['lead'] }}</p>
      <form id="gp-form" data-endpoint="{{ lroute('api.lookup') }}">
        <label for="gp-host">{{ $gp['input'] }}</label>
        <div class="gp-bar">
          <input id="gp-host" type="text" dir="ltr" spellcheck="false" autocapitalize="off" autocomplete="off" placeholder="servernet.cloud" maxlength="255" @if($webCheck) aria-describedby="gp-hint" @endif required>
          <button type="submit"><svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><circle cx="12" cy="12" r="9"/><path d="m10 8 6 4-6 4z" fill="currentColor"/></svg>{{ $gp['start'] }}</button>
        </div>
      </form>
      <div class="gp-samples">{{ $gp['example'] }}
        <button type="button" dir="ltr">servernet.cloud</button><button type="button" dir="ltr">{{ $webCheck ? 'http://servernet.cloud' : '1.1.1.1' }}</button>
      </div>
      @if($webCheck)<small id="gp-hint">{{ $gp['hint'] }}</small>@endif
    </div>
  </section>
  <div class="gp-body">
  <div id="gp-message" role="status" aria-live="polite"></div>
  <section id="gp-results" hidden aria-labelledby="gp-results-title">
    <div class="gp-top">
      <h2 id="gp-results-title">{{ $gp['results'] }} <bdi dir="ltr" id="gp-target"></bdi></h2>
      <div id="gp-export"></div>
    </div>
    <div id="gp-stats"></div>
    <div class="gp-tools">
      <div id="gp-filters">
        @foreach(($webCheck ? ['all','yes','redirect','down','unknown'] : ['all','yes','partial','timeout','unknown']) as $key)
          <button type="button" data-filter="{{ $key }}" aria-pressed="{{ $key === 'all' ? 'true' : 'false' }}">{{ $gp[$key] }}</button>
        @endforeach
      </div>
      <input type="search" dir="auto" id="gp-search" aria-label="{{ $gp['search'] }}" placeholder="{{ $gp['search'] }}">
      <button type="button" id="gp-sort" aria-pressed="false">{{ $gp['fastest'] }} ↓</button>
    </div>
    <table aria-labelledby="gp-results-title">
      <thead><tr>
        @foreach(($webCheck ? ['place','status','code','time','ip'] : ['place','status','ratio','rtt','loss','ip']) as $key)
          <th scope="col">{{ $gp[$key] }}{{ $key === 'rtt' ? ' (ms)' : '' }}</th>
        @endforeach
      </tr></thead>
      <tbody></tbody>
    </table>
    <p id="gp-empty" hidden>{{ $gp['empty'] }}</p>
  </section>
  <nav class="gp-links">
    @if($webCheck)
      <a href="{{ lroute('lookup','global-ping') }}">{{ $webCopy['pingTab'] }} · ICMP</a>
    @else
      <a href="{{ lroute('lookup','global-http') }}">{{ $webCopy['webTab'] }} · HTTP</a>
    @endif
    <a href="{{ lroute('lookup','ping') }}">{{ $labels['ping'] }} · TCP</a>
    <a href="{{ lroute('lookup','a') }}">{{ $labels['a'] }} · DNS</a>
  </nav>
  </div>
</div>
