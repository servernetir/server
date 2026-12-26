@extends($founderLayout ?? 'layouts.site')
@php
    $locale = app()->getLocale();
    $f = json_decode(file_get_contents(resource_path('content/founder.json')), true, 16, JSON_THROW_ON_ERROR)[$locale];
    $prefix = $locale === 'fa' ? '' : '/'.$locale;
    $site = 'https://servernet.cloud';
    $in = 'https://www.linkedin.com/in/ehsan-ir/';
    $self = $site.$prefix.'/founder';
    // The older checkout has no translated product routes for the four extra locales.
    $prefix = isset($founderLayout) ? '/en' : $prefix;
    $entity = [
        '@context'=>'https://schema.org','@type'=>'ProfilePage','url'=>$self,'inLanguage'=>$locale,
        'mainEntity'=>[
            '@type'=>'Person','@id'=>$site.'/founder#person','name'=>$f['name'],
            'alternateName'=>'Ehsan Ebrahimi','jobTitle'=>$f['role'],'url'=>$self,
            'sameAs'=>[$in], 'description'=>$f['bio'],
            'worksFor'=>['@type'=>'Organization','@id'=>$site.'/#organization','name'=>'ServerNet','url'=>$site],
        ],
    ];
    $seconds = ['fa'=>'ثانیه','ar'=>'ث','ru'=>'с','tr'=>'sn','az'=>'san'][$locale] ?? 's';
@endphp
@section('title', $f['name'].' | '.$f['role'])
@section('description', $f['bio'])
@section('ogType', 'profile')
@push('head')
<script type="application/ld+json">{!! json_encode($entity, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_HEX_TAG) !!}</script>
<style>
#snf{--ink:#f4f8ff;--fade:#b4c6de;--accent:#69e8d5;--rule:#283e58;--card:#101f34;--blue:#87bbff;max-width:1220px;margin:0 auto;padding:clamp(34px,6vw,82px) clamp(20px,4vw,48px) 60px;color:var(--ink);font:inherit;line-height:1.75;overflow-wrap:anywhere}
html[data-theme=light] #snf{--ink:#0b2947;--fade:#3a5368;--accent:#006961;--rule:#c9dbe9;--card:#f0f7fe;--blue:#13549c}
#snf *{box-sizing:border-box;min-width:0}
#snf :is(h1,h2,h3,p,figure){margin:0;color:inherit;max-width:none;text-align:start}
#snf p{color:var(--fade);font-size:clamp(1rem,1.3vw,1.09rem)}
#snf :is(h1,h2,h3){font-family:var(--font-disp,inherit);line-height:1.26;text-wrap:balance;font-weight:760}
#snf h1{font-size:clamp(2.42rem,5.55vw,4.5rem);margin-block:14px 20px}
#snf:dir(ltr) h1{letter-spacing:-.043em}
#snf h2{font-size:clamp(1.6rem,3vw,2.38rem);margin-block:10px 20px}
#snf h3{font-size:1.33rem;margin-block:14px}
#snf .snf-lead{font-size:clamp(1.09rem,1.64vw,1.3rem);max-width:53ch}
#snf .snf-grid{display:grid;grid-template-columns:1.2fr 1fr;align-items:center;gap:clamp(24px,5vw,72px)}
#snf .snf-k{color:var(--accent);font-weight:700;font-size:1rem;display:flex;align-items:center;gap:12px}
#snf .snf-k:before{content:'';width:30px;height:2px;flex-shrink:0;background:currentColor}
#snf .snf-visual{display:block;width:100%;margin:auto;max-width:480px;aspect-ratio:1/1}
#snf .snf-actions{display:flex;flex-wrap:wrap;gap:12px 23px;align-items:center;margin-top:27px}
#snf a{display:inline-flex;align-items:center;gap:9px;color:var(--blue);font-weight:700;text-decoration:underline;text-underline-offset:5px;text-decoration-thickness:1px}
#snf a:hover{color:var(--accent)}
#snf a:focus-visible,#snf input:focus-visible{outline:3px solid var(--blue);outline-offset:5px}
#snf .snf-cta{background:var(--ink);color:var(--card);padding:11px 19px;border-radius:10px;text-decoration:none}
#snf .snf-cta:hover{background:var(--accent)}
#snf .snf-block{border-top:1px solid var(--rule);margin-top:clamp(38px,5vw,72px);padding-top:clamp(30px,4vw,50px)}
#snf .snf-work{display:grid;grid-template-columns:1fr 1fr;gap:clamp(30px,6vw,80px);margin-top:28px}
#snf .snf-icon{color:var(--blue);display:block}
#snf .snf-essay{align-items:start;grid-template-columns:1fr 1.15fr}
#snf .snf-lab{margin-top:44px;background:var(--card);padding:clamp(20px,3.8vw,42px);border:1px solid var(--rule);border-radius:24px;grid-template-columns:1fr 1.07fr}
#snf .snf-row{display:flex;align-items:center;justify-content:space-between;gap:12px;font-size:1rem}
#snf .snf-row b{white-space:nowrap;flex-shrink:0;font:700 1.15rem/1.5 var(--font-body,system-ui)}
#snf input[type=range]{width:100%;height:34px;margin:7px 0 16px;accent-color:var(--accent);cursor:pointer;padding:0}
#snf .snf-track{background:var(--rule);border-radius:9px;margin:10px 0 18px;height:9px;overflow:hidden}
#snf .snf-track i{height:100%;display:block;background:var(--blue);border-radius:9px;transition:width .23s ease}
#snf .snf-track i[data-work]{background:var(--accent)}
#snf .snf-result{display:block;font-weight:700;color:var(--accent);line-height:1.65}
#snf .snf-note{font-size:.92rem;margin-top:14px}
#snf .snf-end{display:flex;flex-wrap:wrap;justify-content:space-between;gap:20px;align-items:center}
#snf .snf-end h2{max-width:32ch;margin:0;font-size:clamp(1.45rem,2.5vw,2rem)}
#snf .snf-dash{animation:snfdash 22s linear infinite}
@keyframes snfdash{to{stroke-dashoffset:-240}}
@media(max-width:850px){#snf .snf-grid,#snf .snf-work{grid-template-columns:1fr}#snf .snf-visual{max-width:315px}#snf .snf-essay{gap:0}#snf .snf-end{align-items:start}}
@media(prefers-reduced-motion:reduce){#snf .snf-dash{animation:none}#snf .snf-track i{transition:none}}
</style>
@endpush
@section('content')
<article id="snf" aria-labelledby="snf-name">
  @if(isset($founderLinks))
  <nav dir="ltr" style="display:flex;gap:16px;flex-wrap:wrap;margin-bottom:32px">
    @foreach($founderLinks as $code => $href)
      <a href="{{ $href }}" lang="{{ $code }}" hreflang="{{ $code }}" @if($code === $locale) aria-current="page" @endif>{{ strtoupper($code) }}</a>
    @endforeach
  </nav>
  @endif
  <div class="snf-grid">
    <div>
      <span class="snf-k">{{ $f['role'] }}</span>
      <h1 id="snf-name">{{ $f['name'] }}</h1>
      <p class="snf-lead">{{ $f['bio'] }}</p>
      <div class="snf-actions">
        <a class="snf-cta" href="{{ $in }}" rel="me noopener" target="_blank"><svg width="20" height="20" aria-hidden="true"><use href="#i-linkedin"/></svg>{{ $f['profile'] }} <span aria-hidden="true">↗</span></a>
        <a href="{{ $prefix }}/about">{{ $f['about'] }}</a>
      </div>
    </div>
    <svg class="snf-visual" viewBox="0 0 480 480" aria-hidden="true" dir="ltr" xmlns="http://www.w3.org/2000/svg">
      <defs>
        <radialGradient id="snf-glow"><stop stop-color="#1b718f"/><stop offset="1" stop-color="#08172d"/></radialGradient>
        <linearGradient id="snf-a" x2=".95" y2=".7"><stop stop-color="#b2fff1"/><stop offset=".52" stop-color="#54d7f0"/><stop offset="1" stop-color="#7399ff"/></linearGradient>
        <pattern id="snf-grid" width="17" height="17" patternUnits="userSpaceOnUse"><circle cx="2" cy="2" r="1" fill="#accfff" opacity=".29"/></pattern>
        <path id="snf-e" d="M142 166h86v24h-58v36h49v24h-49v37h58v24h-86z"/>
      </defs>
      <rect x="4" y="4" width="472" height="472" rx="68" fill="url(#snf-glow)"/>
      <rect x="4" y="4" width="472" height="472" rx="68" fill="url(#snf-grid)"/>
      <g fill="none" stroke="#61bedc" stroke-width="1">
        @for($i=0;$i<19;$i++)
        <ellipse cx="240" cy="240" rx="206" ry="115" transform="rotate({{ $i*7-72 }} 240 240)" opacity=".34"/>
        @endfor
        <circle cx="240" cy="240" r="209" stroke-dasharray="2 7"/>
        <ellipse cx="240" cy="240" rx="212" ry="131" transform="rotate(-32 240 240)" stroke="#bafbf2" stroke-width="2" class="snf-dash" stroke-dasharray="24 96"/>
      </g>
      <circle cx="240" cy="240" r="139" fill="#0c203c" fill-opacity=".92" stroke="#4aa5ce"/>
      <g fill="none" stroke="#5dcadd" opacity=".48">
        @for($i=1;$i<=6;$i++)
          <use href="#snf-e" x="{{ $i*1.7 }}" y="{{ $i*1.7 }}"/><use href="#snf-e" x="{{ 106+$i*1.7 }}" y="{{ $i*1.7 }}"/>
        @endfor
      </g>
      <g fill="url(#snf-a)"><use href="#snf-e"/><use href="#snf-e" x="106"/></g>
      <g fill="#98f7eb" stroke="#173d61" stroke-width="4">
        <circle cx="70" cy="352" r="8"/><circle cx="390" cy="104" r="8"/><circle cx="82" cy="127" r="6"/><circle cx="382" cy="370" r="6"/>
      </g>
      <g style="direction:ltr;unicode-bidi:isolate;text-anchor:start" fill="#a0d4f5" font-size="12" font-family="monospace" letter-spacing="3"><text x="39" y="50">SN / 01</text><text x="321" y="442">SERVERNET</text></g>
    </svg>
  </div>
  <section class="snf-block">
    <h2>{{ $f['craft'] }}</h2>
    <div class="snf-work">
      <div>
        <svg class="snf-icon" width="38" height="38" viewBox="0 0 40 40" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true"><rect x="3" y="5" width="34" height="12" rx="3"/><rect x="3" y="23" width="34" height="12" rx="3"/><path d="M9 11h4m-4 18h4m8-18h10M21 29h10M20 17v6"/></svg>
        <h3>{{ $f['cloud'] }}</h3><p>{{ $f['cloudText'] }}</p>
        <a style="margin-top:14px" href="{{ $prefix }}/gpu">{{ $f['gpu'] }}</a>
      </div>
      <div>
        <svg class="snf-icon" width="38" height="38" viewBox="0 0 40 40" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true"><path d="M4 35V5h6l2 15 12-9v9l12-9v24zM10 28h5m3 0h5m3 0h5"/></svg>
        <h3>{{ $f['plant'] }}</h3><p>{{ $f['plantText'] }}</p>
      </div>
    </div>
  </section>
  <section class="snf-block snf-grid snf-essay">
    <div><span class="snf-k">{{ $f['research'] }}</span><h2>{{ $f['thesis'] }}</h2></div>
    <p>{{ $f['thesisText'] }}</p>
  </section>
  <section class="snf-grid snf-lab" aria-labelledby="snf-lab-title">
    <div>
      <span class="snf-k">{{ $f['lab'] }}</span><h2 id="snf-lab-title">{{ $f['question'] }}</h2>
      <p>{{ $f['demo'] }}</p><p class="snf-note">{{ $f['note'] }}</p>
    </div>
    <div>
      <label class="snf-row" for="snf-load">{{ $f['batches'] }}<b data-count>90</b></label>
      <input id="snf-load" type="range" min="15" max="270" step="15" value="90" disabled>
      <div class="snf-row">{{ $f['work'] }}<b><span data-duration>30</span> {{ $seconds }}</b></div>
      <div class="snf-track"><i data-work style="width:33.333%"></i></div>
      <div class="snf-row">{{ $f['boot'] }}<b><span data-boot>45</span> {{ $seconds }}</b></div>
      <div class="snf-track"><i style="width:50%"></i></div>
      <output for="snf-load" class="snf-result" data-before="{{ $f['sooner'] }}" data-tie="{{ $f['equal'] }}" data-after="{{ $f['later'] }}">{{ $f['sooner'] }}</output>
    </div>
  </section>
  <div class="snf-block snf-end"><h2>{{ $f['invitation'] }}</h2><a class="snf-cta" href="{{ $prefix }}/contact">{{ $f['contact'] }}</a></div>
</article>
<script>
(()=>{
 const root=document.getElementById('snf'), get=q=>root.querySelector(q);
 const slider=get('#snf-load'), out=get('output'), fmt=new Intl.NumberFormat(document.documentElement.lang || 'en');
 function render(){
    const batches=Number(slider.value), duration=batches/3;
    get('[data-count]').textContent=fmt.format(batches);
    get('[data-duration]').textContent=fmt.format(duration);
    get('[data-boot]').textContent=fmt.format(45);
    get('[data-work]').style.width=(duration/90*100)+'%';
    out.textContent=out.dataset[duration<45?'before':duration>45?'after':'tie'];
 }
 slider.addEventListener('input',render);render();slider.disabled=false;
})();
</script>
@endsection
