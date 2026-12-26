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
            'alternateName'=>$f['displayName'],'jobTitle'=>$f['role'],'url'=>$self,
            'image'=>$site.'/assets/img/ehsan-ebrahimi-founding.webp', 'sameAs'=>[$in], 'description'=>$f['bio'],
            'worksFor'=>['@type'=>'Organization','@id'=>$site.'/#organization','name'=>'ServerNet','url'=>$site],
        ],
    ];
@endphp
@section('title', $f['name'].' | '.$f['role'])
@section('description', $f['bio'])
@section('ogType', 'profile')
@push('head')
<script type="application/ld+json">{!! json_encode($entity, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_HEX_TAG) !!}</script>
<style>
#snf{--fg:#f1f6ff;--muted:#aec1d6;--surface:#08121f;--border:#24364b;--link:#58c7ff;background:var(--surface);color:var(--fg);font-family:var(--font-body,system-ui),sans-serif;font-size:16px;line-height:1.55;text-align:start;overflow-wrap:anywhere;isolation:isolate}
html[data-theme=light] #snf{--fg:#081d37;--muted:#425a75;--surface:#f9fbfe;--border:#d1deeb;--link:#005fba}
#snf *,#snf *::before,#snf *::after{box-sizing:border-box;min-width:0}
#snf .dc-wrap{width:min(88%,1216px);margin-inline:auto}
#snf :is(h1,h2,p){color:inherit;text-align:start;margin:0;padding:0;max-width:none;letter-spacing:normal}
#snf :is(h1,h2){font-family:var(--font-disp,inherit);font-weight:750;text-wrap:balance}
#snf a{display:inline-flex;gap:12px;align-items:center;font-weight:650;font-size:15px;line-height:1.5;color:inherit;text-decoration:none}
#snf a:focus-visible{outline:3px solid #65ceff;outline-offset:4px}
#snf .dc-locales{display:flex;flex-wrap:wrap;gap:22px;padding-block:16px}
#snf .dc-locales [aria-current]{color:var(--link)}
#snf .dc-hero{position:relative;overflow:hidden;background:#030b17;color:#fff;isolation:isolate;padding:0;margin:0}
#snf .dc-aisle,#snf .dc-hero::before,#snf .dc-hero::after{position:absolute;inset:0;width:100%;height:100%;z-index:-3;object-fit:cover;pointer-events:none}
#snf .dc-hero::before{content:'';z-index:-2;background:linear-gradient(90deg,rgba(3,10,22,.98) 0%,rgba(3,13,28,.93) 28%,rgba(4,17,34,.76) 44%,rgba(3,15,33,.12) 68%,rgba(4,14,30,.19) 90%,rgba(4,13,28,.54)),linear-gradient(0deg,#0614288a,transparent 58%)}
#snf .dc-hero::after{content:'';z-index:1;background:linear-gradient(0deg,#071525d9,transparent 16%)}
#snf .dc-grid{position:relative;display:grid;grid-template-columns:54% 46%;min-height:clamp(504px,41.5vw,606px)}
#snf .dc-copy{position:relative;z-index:2;align-self:center;padding-block:clamp(62px,5.8vw,95px)}
#snf .dc-eyebrow{display:flex;align-items:center;gap:14px;color:#7ad9ff;font-weight:650;font-size:14px;line-height:1.5}
#snf .dc-eyebrow i{width:26px;height:13px;transform:skewX(-25deg);background:repeating-linear-gradient(90deg,#35bbff 0 5px,transparent 5px 10px);display:block}
#snf:dir(ltr) .dc-eyebrow{letter-spacing:.16em;text-transform:uppercase;font-size:12px}
#snf #snf-name{font-size:clamp(42px,5.16vw,76px);line-height:1.13;color:#fff;margin:21px 0 12px}
#snf:dir(ltr) #snf-name{letter-spacing:-.05em}
#snf:dir(rtl) #snf-name{line-height:1.42;margin:12px 0 6px}
#snf .dc-role{font-size:clamp(20px,1.66vw,26px);font-weight:540;line-height:1.52;color:#87cfff;text-wrap:balance}
#snf .dc-copy p{font-size:clamp(16px,1.26vw,19px);line-height:1.72;color:#d0dce9;margin-block:22px 32px;max-width:545px;text-wrap:pretty}
#snf:dir(rtl) p{line-height:2}
#snf .dc-actions,#snf .dc-links{display:flex;gap:14px;flex-wrap:wrap}
#snf .dc-actions a{justify-content:center;min-height:50px;border-radius:6px;padding:12px 22px;color:white}
#snf .dc-primary{background:#0860d9;border:1px solid #2286ff}
#snf .dc-primary:hover{background:#004fbf}
#snf .dc-secondary{background:#0816278c;border:1px solid #9bb9d799}
#snf .dc-secondary:hover{background:#173655;border-color:#a6ddff}
#snf .dc-portrait{position:relative;align-self:stretch}
#snf .dc-portrait img{display:block;position:absolute;inset-block-start:6%;left:50%;transform:translateX(-50%);height:118%;width:auto;max-width:none;filter:drop-shadow(0 10px 24px #020a1890)}
#snf:dir(rtl) :is(.dc-aisle,.dc-dir),#snf:dir(rtl) .dc-hero::before{transform:scaleX(-1)}
#snf:dir(rtl) .dc-portrait img{transform:translateX(-50%) scaleX(-1)}
#snf .dc-index{background:#0b1c31;border-block:1px solid #253b54;color:#f8fbff}
#snf .dc-index nav{display:grid;grid-template-columns:repeat(3,minmax(0,1fr))}
#snf .dc-index a{gap:18px;position:relative;min-height:95px;padding:20px clamp(20px,3vw,48px);font-size:clamp(15px,1.22vw,18px);font-weight:600;border-inline-start:1px solid #253b54}
#snf .dc-index a:last-child{border-inline-end:1px solid #253b54}
#snf .dc-index a:after{content:'';width:8px;height:8px;flex:none;border:solid #a2bcd5;border-width:0 1.5px 1.5px 0;transform:rotate(45deg);margin-inline-start:auto}
#snf .dc-index a:hover,#snf .dc-index a:focus-visible{background:#122c48;box-shadow:inset 0 -3px #39bcff}
#snf .dc-index svg{width:32px;height:32px;flex:none;stroke:#5fcdff;stroke-width:1.55;fill:none;stroke-linejoin:round}
#snf section{scroll-margin-block-start:160px;padding:0;margin:0}
#snf .dc-feature,#snf .dc-pair{display:grid;grid-template-columns:1fr 1fr;gap:9%;align-items:center;padding-block:clamp(48px,6.2vw,94px)}
#snf .dc-pair{border-top:1px solid var(--border);align-items:start;position:relative}
#snf .dc-pair:before{content:'';height:58%;width:1px;background:var(--border);position:absolute;top:21%;left:50%}
#snf .dc-tag{display:flex;align-items:center;gap:14px;font-size:14px;font-weight:650;color:var(--link)}
#snf .dc-tag bdi{font:500 13px/1.1 monospace;padding-inline-end:13px;border-inline-end:1px solid var(--border)}
#snf h2{font-size:clamp(26px,2.4vw,36px);line-height:1.3;margin:18px 0}
#snf:dir(ltr) h2{letter-spacing:-.03em}
#snf:dir(rtl) h2{line-height:1.6}
#snf .dc-pair h2{font-size:clamp(22px,1.9vw,29px)}
#snf section p{color:var(--muted);font-size:17px;line-height:1.82}
#snf .dc-links{gap:14px 30px;margin-top:24px;color:var(--link)}
#snf .dc-links a::after{content:'';width:7px;height:7px;border:solid currentColor;border-width:2px 2px 0 0;transform:rotate(45deg)}
#snf:dir(rtl) .dc-links a::after{transform:rotate(-135deg)}
#snf .dc-links a:hover{text-decoration:underline;text-underline-offset:5px}
#snf .dc-machine{background:radial-gradient(ellipse at 50% 45%,#104482,#07172c 71%);border:1px solid #24416a;overflow:hidden;border-radius:10px}
#snf .dc-machine svg{display:block;width:100%;height:auto}
@media(prefers-reduced-motion:no-preference){
 #snf .dc-flow{animation:dcFlow 6s linear infinite}
 @keyframes dcFlow{to{stroke-dashoffset:-256}}
 #snf a{transition:background .22s,border-color .22s,box-shadow .22s}
}
@media(max-width:1050px){
 #snf .dc-wrap{width:91%}
 #snf .dc-index a{gap:13px;padding:18px}
 #snf .dc-portrait img{height:108%;top:auto;bottom:-13%}
 #snf .dc-actions a{padding:10px 15px}
 #snf .dc-copy{padding-block:52px}
 #snf .dc-copy p{max-width:94%}
 #snf .dc-feature,#snf .dc-pair{gap:6%}
}
@media(max-width:800px){
 #snf .dc-wrap{width:min(89%,630px)}
 #snf .dc-grid{display:flex;flex-direction:column-reverse}
 #snf .dc-portrait{height:clamp(255px,70vw,355px)}
 #snf .dc-portrait img{top:6%;bottom:auto;height:143%}
 #snf .dc-aisle{height:clamp(320px,87vw,425px);object-position:70% 50%}
 #snf .dc-hero::before{background:#03132129}
 #snf .dc-hero::after{background:linear-gradient(transparent 62%,#030b17 100%);height:clamp(278px,74vw,375px)}
 #snf .dc-copy{align-self:stretch;padding:10px 0 36px;background:linear-gradient(transparent,#030b17 26px);text-align:center}
 #snf .dc-copy:before{content:'';position:absolute;inset:0 -16%;background:linear-gradient(transparent,#030b17 24px);z-index:-1}
 #snf .dc-eyebrow,#snf .dc-actions{justify-content:center}
 #snf .dc-copy #snf-name{font-size:clamp(33px,8.5vw,50px);margin:12px 0 5px;text-align:center}
 #snf .dc-role{font-size:clamp(17px,4.4vw,21px)}
 #snf .dc-copy p{margin:14px auto 23px;font-size:16px;line-height:1.72;text-align:center;max-width:510px}
 #snf .dc-actions{gap:10px}
 #snf .dc-actions a{min-height:46px;font-size:14px;padding:10px 13px;gap:9px}
 #snf .dc-index nav{width:100%}
 #snf .dc-index a{flex-direction:column;justify-content:flex-start;text-align:center;gap:10px;font-size:13px;padding:20px 8px;min-height:0}
 #snf .dc-index a:after{display:none}
 #snf .dc-index svg{width:26px;height:26px}
 #snf .dc-feature,#snf .dc-pair{grid-template-columns:1fr;gap:32px;padding:40px 0}
 #snf .dc-pair:before{display:none}
 #snf .dc-pair section+section{padding-top:32px;border-top:1px solid var(--border)}
 #snf section p{font-size:16px}
 #snf section{scroll-margin-block-start:180px}
}
@media(max-width:380px){
 #snf .dc-actions a{width:100%}
 #snf .dc-index a{font-size:12px}
}
</style>
@endpush
@section('content')
<article id="snf" aria-labelledby="snf-name">
  @if(isset($founderLinks))
    <nav class="dc-wrap dc-locales" dir="ltr">
      @foreach($founderLinks as $code => $href)
      <a href="{{ $href }}" lang="{{ $code }}" hreflang="{{ $code }}" @if($code === $locale) aria-current="page" @endif>{{ strtoupper($code) }}</a>
      @endforeach
    </nav>
  @endif
  <div class="dc-hero">
    <img class="dc-aisle" aria-hidden="true" alt="" src="/assets/img/founder-datacenter.webp" width="1942" height="809" fetchpriority="high">
    <div class="dc-wrap dc-grid">
      <div class="dc-copy">
        <div class="dc-eyebrow"><i aria-hidden="true"></i>{{ $f['leadership'] }}</div>
        <h1 id="snf-name">{{ $f['displayName'] }}</h1>
        <div class="dc-role">{{ $f['role'] }}</div>
        <p>{{ $f['bio'] }}</p>
        <div class="dc-actions">
          <a class="dc-primary" href="{{ $in }}" target="_blank" rel="noopener me" dir="ltr">
            <svg width="20" height="20" viewBox="0 0 24 24" fill="currentColor" aria-hidden="true"><path d="M20.5 0h-17A3.5 3.5 0 0 0 0 3.5v17A3.5 3.5 0 0 0 3.5 24h17a3.5 3.5 0 0 0 3.5-3.5v-17A3.5 3.5 0 0 0 20.5 0ZM7.5 20H4V9h3.5ZM5.75 7.4a2 2 0 1 1 0-4 2 2 0 0 1 0 4ZM20.5 20h-3.4v-5.45c0-1.3-.17-2.95-1.94-2.95-1.8 0-2.16 1.4-2.16 2.85V20H9.6V9h3.26v1.5h.06a3.6 3.6 0 0 1 3.29-1.8c3.5 0 4.29 2.15 4.29 5.2Z"/></svg>
            LinkedIn <svg width="16" height="16" viewBox="0 0 20 20" fill="none" stroke="currentColor" stroke-width="1.7" aria-hidden="true"><path d="M4 16 16 4M5 4h11v11"/></svg>
          </a>
          <a class="dc-secondary" href="{{ $prefix }}/contact">{{ $f['contact'] }}
            <svg class="dc-dir" width="19" height="19" viewBox="0 0 20 20" fill="none" stroke="currentColor" stroke-width="1.7" aria-hidden="true"><path d="M1 10h17m-7-7 7 7-7 7"/></svg>
          </a>
        </div>
      </div>
      <div class="dc-portrait">
        <img src="/assets/img/ehsan-ebrahimi-founding.webp" width="1024" height="1536" alt="{{ $f['name'] }}" fetchpriority="high">
      </div>
    </div>
  </div>
  <div class="dc-index">
    <nav class="dc-wrap">
      <a href="#snf-cloud">
        <svg viewBox="0 0 32 32" aria-hidden="true"><rect x="3" y="4" width="26" height="10" rx="2"/><rect x="3" y="18" width="26" height="10" rx="2"/><path d="M7 9h2m3 0h2m-7 14h2m3 0h2m5-14h6m-6 14h6"/></svg>
        <span>{{ $f['cloud'] }}</span>
      </a>
      <a href="#snf-plant">
        <svg viewBox="0 0 32 32" aria-hidden="true"><path d="M3 28V4h5l1 12 10-6v6l10-6v18ZM8 22h3m4 0h3m4 0h3"/></svg>
        <span>{{ $f['plant'] }}</span>
      </a>
      <a href="#snf-research">
        <svg viewBox="0 0 32 32" aria-hidden="true"><path d="m16 5 10 5v12l-10 5-10-5V10Zm0 0v11m10 6-10-6-10 6"/><g fill="#0b1c31"><circle cx="16" cy="5" r="3"/><circle cx="6" cy="10" r="2.6"/><circle cx="26" cy="10" r="2.6"/><circle cx="16" cy="16" r="3"/><circle cx="6" cy="22" r="2.6"/><circle cx="26" cy="22" r="2.6"/><circle cx="16" cy="27" r="2.6"/></g></svg>
        <span>{{ $f['research'] }}</span>
      </a>
    </nav>
  </div>
  <div class="dc-wrap">
    <section class="dc-feature" id="snf-cloud">
      <div>
        <div class="dc-tag"><bdi>01</bdi>{{ $f['cloud'] }}</div>
        <h2>{{ $f['cloudHeading'] }}</h2>
        <p>{{ $f['cloudText'] }}</p>
        <div class="dc-links">
          <a href="{{ $prefix }}/gpu">{{ $f['gpu'] }}</a>
          <a href="{{ $prefix }}/about">{{ $f['about'] }}</a>
        </div>
      </div>
      <div class="dc-machine" dir="ltr" aria-hidden="true">
        <svg viewBox="0 0 540 310" fill="none" xmlns="http://www.w3.org/2000/svg">
          <defs>
            <linearGradient id="dc-top" x2=".82" y2="1"><stop stop-color="#1b68c7"/><stop offset="1" stop-color="#0b2446"/></linearGradient>
            <linearGradient id="dc-side"><stop stop-color="#16396d"/><stop offset="1" stop-color="#07142b"/></linearGradient>
            <linearGradient id="dc-edge"><stop stop-color="#60f5ff"/><stop offset="1" stop-color="#217bff"/></linearGradient>
            <pattern id="dc-slots" width="8" height="4" patternUnits="userSpaceOnUse"><path d="M1 2h5" stroke="#5286b9" stroke-width="1.5"/></pattern>
            <pattern id="dc-mesh" width="80" height="40" patternUnits="userSpaceOnUse"><path d="M0 20 40 0 80 20 40 40Z" stroke="#539bff" stroke-width=".6" opacity=".3"/></pattern>
            <g id="dc-host" stroke-linejoin="round" stroke-width="1">
              <path d="M-132 0 0-66 132 0 0 66Z" fill="url(#dc-top)" stroke="#539fff"/>
              <path d="M-132 0 0 66V92L-132 26Z" fill="#0b1b32" stroke="#4378b3"/>
              <path d="M132 0 0 66V92L132 26Z" fill="url(#dc-side)" stroke="#36699e"/>
              <path d="M-125 8l84 42v14l-84-42zm250 0L42 50v14l83-42z" fill="url(#dc-slots)"/>
              <path d="M-33 57l23 11m20 0 23-11" stroke="#6cf5ff" stroke-width="3"/>
              <path d="M-131 0 0 66 131 0" stroke="url(#dc-edge)" stroke-width="2"/>
            </g>
            <path id="dc-trace" d="M0 64l93 47h45l78 39M0 110l120 60h56l65 32M0 246l83-42h52l52-26M0 284l124-62h42l52-26M70 310l116-58h24l52-26"/>
          </defs>
          <rect width="540" height="310" fill="url(#dc-mesh)"/>
          <g stroke="#3b8aff" opacity=".75"><use href="#dc-trace"/><use href="#dc-trace" transform="translate(540 0) scale(-1 1)"/></g>
          <g stroke="#61e2ff" stroke-width="2" stroke-dasharray="4 124" class="dc-flow"><use href="#dc-trace"/><use href="#dc-trace" transform="translate(540 0) scale(-1 1)"/></g>
          <g fill="#7ef7ff" stroke="#2276d4" stroke-width="2"><circle cx="93" cy="111" r="4"/><circle cx="457" cy="204" r="4"/><circle cx="120" cy="170" r="4"/><circle cx="354" cy="252" r="4"/></g>
          <path d="m113 204 157 78 157-78-157-78z" stroke="#3c99ff" stroke-dasharray="4 4"/>
          <use href="#dc-host" x="270" y="174"/><use href="#dc-host" x="270" y="132"/><use href="#dc-host" x="270" y="90"/>
          <g transform="matrix(1 .5 -1 .5 270 90)" stroke="#43daff">
            <rect x="-55" y="-55" width="110" height="110" stroke-dasharray="2 5" stroke-width="8"/>
            <rect x="-46" y="-46" width="92" height="92" rx="5" fill="#072554" stroke-width="2"/>
            <rect x="-36" y="-36" width="72" height="72" rx="4" fill="url(#dc-top)"/>
            <text text-anchor="middle" x="0" y="7" stroke="none" fill="#e1fcff" font-family="monospace" font-size="24" font-weight="bold">GPU</text>
          </g>
        </svg>
      </div>
    </section>
    <div class="dc-pair">
      <section id="snf-plant">
        <div class="dc-tag"><bdi>02</bdi>{{ $f['plant'] }}</div>
        <h2>{{ $f['plantHeading'] }}</h2>
        <p>{{ $f['plantText'] }}</p>
      </section>
      <section id="snf-research">
        <div class="dc-tag"><bdi>03</bdi>{{ $f['research'] }}</div>
        <h2>{{ $f['thesis'] }}</h2>
        <p>{{ $f['thesisText'] }}</p>
      </section>
    </div>
  </div>
</article>
@endsection
