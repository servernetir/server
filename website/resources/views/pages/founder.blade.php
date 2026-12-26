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
            'image'=>$site.'/assets/img/ehsan-ebrahimi-founding.webp', 'sameAs'=>[$in], 'description'=>$f['bio'],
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
@media(max-width:850px){#snf .snf-grid,#snf .snf-work{grid-template-columns:1fr}#snf .snf-visual{max-width:315px}#snf .snf-essay{gap:0}#snf .snf-end{align-items:start}}
@media(prefers-reduced-motion:reduce){#snf .snf-dash{animation:none}#snf .snf-track i{transition:none}}
#snf{padding:0;max-width:none}
#snf .snf-lower{max-width:1220px;margin:auto;padding:1px clamp(20px,4vw,48px) 65px}
#snf [id]{scroll-margin-top:155px}
#snf .snf-paper{
 --ink:#1d1b19;--card:#fff;--fade:#37342e;--accent:#ac301a;--blue:#292522;
 color:var(--ink);background-color:#f6f3eb;background-image:radial-gradient(#73421f0e .8px,transparent 1px);background-size:4px 4px;overflow:hidden;
}
#snf .snf-stage{position:relative;margin:auto;max-width:1440px;container-type:inline-size;display:grid;grid-template-columns:29% 42% 29%;grid-template-rows:auto auto;align-items:center}
#snf .snf-stage [hidden]{display:none!important}
#snf .snf-art{grid-column:1/-1;grid-row:1;pointer-events:none}
#snf .snf-type{display:block;width:100%;height:auto;overflow:visible}
#snf .snf-type text{font-family:"Arial Black",Arial,Helvetica,sans-serif;font-weight:900;letter-spacing:-.043em;direction:ltr}
#snf .snf-portrait{position:absolute;height:auto;bottom:-1px;left:50%;transform:translateX(-50%);width:36%;max-height:87%;object-fit:contain;object-position:center bottom;filter:drop-shadow(7px 5px 6px #30241d1c)}
#snf .snf-intro{grid-column:1;grid-row:2;margin:2.5cqw -2.5cqw 3.6cqw 3.8cqw}
#snf .snf-role{font-size:clamp(.83rem,1.14cqw,1.05rem);font-weight:680;display:flex;align-items:center;gap:8px;color:#962e17;line-height:1.55}
#snf .snf-role:before{content:'';background:#f44a28;width:9px;height:9px;border-radius:100%;flex:none}
#snf #snf-name{font-size:clamp(1.48rem,2.38cqw,2.14rem);margin:10px 0 12px;letter-spacing:normal}
#snf .snf-intro[dir=ltr] #snf-name{letter-spacing:-.045em}
#snf .snf-intro p{line-height:1.65;font-size:clamp(.95rem,1.26cqw,1.13rem)}
#snf .snf-intro .snf-actions{margin-top:19px;gap:14px;font-size:clamp(.8rem,1.1cqw,1rem)}
#snf .snf-intro .snf-cta{border-radius:26px;padding:10px 16px}
#snf .snf-shelf{grid-column:3;grid-row:1;align-self:start;justify-self:center;display:grid;justify-items:center;margin:1.5cqw 0 0 3cqw}
#snf .snf-volumes{perspective:700px}
#snf .snf-book{display:flex;position:relative;flex-direction:column;justify-content:space-between;align-items:stretch;width:10cqw;height:12.8cqw;padding:1cqw 0 .4cqw;gap:0;transform:rotateZ(8deg) rotateY(-19deg);transform-style:preserve-3d;border-radius:2px 6px 6px 2px;background:linear-gradient(90deg,#0002,transparent 5%,#0001 7%,#fff5 8%,transparent 10%),#ff6944;color:#221c18;text-decoration:none;box-shadow:-1px 3px #8f4e3b,3px 7px 0 -2px #f7eada,4px 8px 0 -2px #4e3229,7px 13px 15px #52311d35;transition:transform .35s ease}
#snf .snf-book:nth-child(2){background-color:#b8c5ef}
#snf .snf-book:nth-child(3){background-color:#bdd9b4}
#snf .snf-book:hover{transform:rotateZ(-3deg) rotateY(5deg) translateY(-4px);color:#171717}
#snf .snf-book small{display:flex;justify-content:space-between;font:600 .85cqw/1 monospace;margin:0 10% 0 15%}
#snf .snf-book strong{margin:0 9% 0 15%;display:block;font-size:1.5cqw;line-height:1.1;overflow-wrap:anywhere}
#snf:lang(ru) .snf-book strong{font-size:.87cqw}
#snf .snf-book svg{width:93%;margin-left:auto;height:auto;overflow:hidden;flex:none}
#snf .snf-switch{display:flex;gap:.45cqw;align-items:center;margin-top:.7cqw;font:600 clamp(10px,.87cqw,13px)/1 monospace}
#snf .snf-stage button{background:none;color:inherit;padding:0;cursor:pointer;border:none;display:grid;place-items:center;line-height:1}
#snf .snf-switch button{font:400 22px/1 Arial;width:44px;height:40px}
#snf .snf-switch button:hover{color:var(--accent)}
#snf .snf-stage button:focus-visible{outline:2px solid #252222;outline-offset:3px}
#snf .snf-letter{grid-column:3;grid-row:2;width:89%;margin:2cqw 0 3cqw -1cqw;transform:rotate(-4deg);background:#fffef9;box-shadow:0 2px 2px #39230c10,2px 8px 22px #4127031a;position:relative;padding:1.7cqw 1.8cqw 1.1cqw}
#snf .snf-letter:before{content:'';width:30%;height:1.6cqw;position:absolute;top:-.8cqw;left:37%;background:#dfc99e82;transform:rotate(8deg)}
#snf .snf-byline{display:flex;align-items:center;justify-content:space-between;font-size:clamp(.72rem,1cqw,.95rem);font-weight:700;gap:5px;border-bottom:1px solid #cdc5b9;padding-bottom:7px}
#snf .snf-byline span{font:500 11px/1 monospace;white-space:nowrap}
#snf .snf-letter p{min-height:6.6em;margin-top:8px;font:italic 500 clamp(.97rem,1.47cqw,1.32rem)/1.32 Georgia,serif;color:#332c26}
#snf .snf-letter[dir=rtl] p{font:500 clamp(.94rem,1.26cqw,1.19rem)/1.8 var(--font-body,sans-serif);min-height:7.2em}
#snf .snf-sign{display:flex;align-items:center;justify-content:space-between;font:italic 1.7rem/1 "Segoe Script","Brush Script MT",Georgia,serif;letter-spacing:-.065em}
#snf .snf-stage .snf-seal{width:48px;height:48px;transform:rotate(13deg);background:radial-gradient(#a32617,#ce3925 54%,#8c2619 59%,#de4833 65%,#ad281a 71%);border-radius:49% 53% 52% 45%;box-shadow:2px 3px 4px #46130045;color:#ffe4c5;font:700 19px/1 Georgia,serif;letter-spacing:-.1em;text-shadow:0 2px #5d1e16;transition:transform .3s ease}
#snf .snf-stage .snf-seal:hover{transform:rotate(-9deg) scale(1.08)}
@media(prefers-reduced-motion:no-preference){
 #snf .snf-book{animation:snfTurn .45s ease-out}
 #snf .snf-portrait{animation:snfRise .7s ease-out}
 @keyframes snfTurn{from{transform:rotateY(70deg);opacity:.2}}
 @keyframes snfRise{from{translate:0 22px;opacity:0}}
}
#snf .snf-mobiletype{display:none}
@media(max-width:980px){
 #snf .snf-stage{grid-template-columns:40% 60%;padding-bottom:32px;row-gap:25px}
 #snf .snf-art{position:relative;background:linear-gradient(transparent 65%,#e7e2d766);border-bottom:1px solid #d5cfbf;padding:4% 0 25%;overflow:hidden}
 #snf .snf-type{display:none}
 #snf .snf-mobiletype{display:block}
 #snf .snf-portrait{width:42%;max-height:none;bottom:-5%;left:50%}
 #snf .snf-intro{grid-column:1/-1;margin:0 6%;max-width:670px;justify-self:center}
 #snf .snf-shelf{grid-column:1;grid-row:3;align-self:center;margin:0}
 #snf .snf-book{width:23cqw;height:31cqw;max-width:148px;max-height:191px;padding:10% 0 5%}
 #snf .snf-book small{font-size:clamp(9px,2.3cqw,14px)}
 #snf .snf-book strong{font-size:clamp(13px,3.4cqw,23px)}
 #snf:lang(ru) .snf-book strong{font-size:min(2.1cqw,13px)}
 #snf .snf-switch{margin-top:8px;gap:0}
 #snf .snf-letter{grid-column:2;grid-row:3;margin:10px auto 10px 1%;padding:4cqw;max-width:350px;transform:rotate(-2deg)}
 #snf .snf-letter:before{height:15px;top:-7px}
 #snf .snf-letter p{min-height:8em}
 #snf .snf-letter[dir=rtl] p{min-height:10em}
 #snf .snf-sign{margin-top:8px;font-size:1.33rem}
 #snf .snf-byline span{font-size:9px}
}
@media(max-width:380px){
 #snf .snf-stage{grid-template-columns:100%}
 #snf .snf-letter{grid-column:1;grid-row:4;margin:auto}
 #snf .snf-book{width:125px;height:165px}
 #snf .snf-book strong{font-size:17px}
 #snf:lang(ru) .snf-book strong{font-size:11px}
}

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
  @php $reading = in_array($locale, ['fa','ar']) ? 'rtl' : 'ltr'; @endphp
  <div class="snf-paper">
    <div class="snf-stage" dir="ltr">
      <div class="snf-art">
        <svg class="snf-type" viewBox="0 0 1200 440" aria-hidden="true" direction="ltr">
          <defs>
            <g id="snf-type-lines">
              <text x="30" y="214" font-size="255" textLength="838" lengthAdjust="spacingAndGlyphs">EHSAN</text>
              <text x="30" y="416" font-size="250" textLength="1125" lengthAdjust="spacingAndGlyphs">EBRAHIMI</text>
            </g>
            <clipPath id="snf-ink"><circle data-spot cx="109" cy="142" r="0"/></clipPath>
          </defs>
          <use href="#snf-type-lines" stroke="#262321" stroke-width="1.7" fill="none"/>
          <use href="#snf-type-lines" fill="#ef4425" clip-path="url(#snf-ink)"/>
        </svg>
        <svg class="snf-type snf-mobiletype" viewBox="0 0 1200 513" aria-hidden="true" direction="ltr" stroke="#262321" stroke-width="2.2" fill="none">
          <text x="30" y="238" font-size="290" textLength="1115" lengthAdjust="spacingAndGlyphs">EHSAN</text>
          <text x="30" y="484" font-size="290" textLength="1115" lengthAdjust="spacingAndGlyphs">EBRAHIMI</text>
        </svg>
        <img class="snf-portrait" src="/assets/img/ehsan-ebrahimi-founding.webp" alt="{{ $f['name'] }}" width="1024" height="1536" fetchpriority="high">
      </div>
      <div class="snf-intro" dir="{{ $reading }}">
        <span class="snf-role">{{ $f['role'] }}</span>
        <h1 id="snf-name">{{ $f['name'] }}</h1>
        <p>{{ $f['bio'] }}</p>
        <div class="snf-actions">
          <a class="snf-cta" href="{{ $in }}" rel="me noopener" target="_blank">{{ $f['profile'] }} <span aria-hidden="true">↗</span></a>
          <a href="{{ $prefix }}/about">{{ $f['about'] }}</a>
        </div>
      </div>
      <div class="snf-shelf" role="group" aria-label="{{ $f['selected'] }}">
        <div class="snf-volumes" aria-live="polite">
          @foreach(['cloud','plant','research'] as $j => $anchor)
            <a class="snf-book" href="#snf-{{ $anchor }}" aria-label="{{ $f['explore'].' · '.$f['cover'.($j+1)] }}" @if($j) hidden @endif>
              <small>SN / 0{{ $j+1 }} <span>↗</span></small>
              <strong dir="{{ $reading }}">{{ $f['cover'.($j+1)] }}</strong>
              <svg viewBox="0 0 150 102" fill="none" stroke="currentColor" stroke-width="1.15" aria-hidden="true">
                @for($i=0;$i<15;$i++)
                  @if($j===0)
                    <path d="M7 {{ 31+$i*3 }}l68 -27 68 27 -68 26z"/>
                  @elseif($j===1)
                    <path d="M{{ 2+$i*10 }} 101q-42 -46 0 -49t0 -51"/>
                  @else
                    <ellipse cx="75" cy="51" rx="59" ry="15" transform="rotate({{ $i*9-65 }} 75 51)"/>
                  @endif
                @endfor
              </svg>
            </a>
          @endforeach
        </div>
        <div class="snf-switch" hidden>
          <button type="button" aria-label="{{ $f['prev'] }}" data-prev>←</button>
          <span data-vol>01 / 03</span>
          <button type="button" aria-label="{{ $f['next'] }}" data-next>→</button>
        </div>
      </div>
      <div class="snf-letter" dir="{{ $reading }}">
        <div class="snf-byline">{{ $f['journal'] }}<span dir="ltr" data-page>01 / 03</span></div>
        <p data-lines data-second="{{ $f['note2'] }}" data-third="{{ $f['note3'] }}" aria-live="polite">{{ $f['note1'] }}</p>
        <div class="snf-sign" dir="ltr"><span aria-hidden="true">Ehsan</span><button hidden class="snf-seal" type="button" aria-label="{{ $f['nextNote'] }}" title="{{ $f['nextNote'] }}">EE</button></div>
      </div>
    </div>
  </div>
  <div class="snf-lower">
  <section class="snf-block" id="snf-work">
    <h2>{{ $f['craft'] }}</h2>
    <div class="snf-work">
      <div id="snf-cloud">
        <svg class="snf-icon" width="38" height="38" viewBox="0 0 40 40" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true"><rect x="3" y="5" width="34" height="12" rx="3"/><rect x="3" y="23" width="34" height="12" rx="3"/><path d="M9 11h4m-4 18h4m8-18h10M21 29h10M20 17v6"/></svg>
        <h3>{{ $f['cloud'] }}</h3><p>{{ $f['cloudText'] }}</p>
        <a style="margin-top:14px" href="{{ $prefix }}/gpu">{{ $f['gpu'] }}</a>
      </div>
      <div id="snf-plant">
        <svg class="snf-icon" width="38" height="38" viewBox="0 0 40 40" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true"><path d="M4 35V5h6l2 15 12-9v9l12-9v24zM10 28h5m3 0h5m3 0h5"/></svg>
        <h3>{{ $f['plant'] }}</h3><p>{{ $f['plantText'] }}</p>
      </div>
    </div>
  </section>
  <section class="snf-block snf-grid snf-essay" id="snf-research">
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
  </div>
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
 const stage=get('.snf-stage'), spot=get('[data-spot]'), art=get('.snf-type');
 const reduce=matchMedia('(prefers-reduced-motion: reduce)');
 const books=Array.from(root.querySelectorAll('.snf-book')), page=get('[data-lines]');
 const notes=[page.textContent,page.dataset.second,page.dataset.third];
 let vol=0, note=0, tick;
 const counter=i=>'0'+(i+1)+' / 03';
 function turn(step){
   books[vol].hidden=true;
   vol=(vol+step+books.length)%books.length;
   books[vol].hidden=false;
   get('[data-vol]').textContent=counter(vol);
 }
 function write(){
   clearInterval(tick);
   const full=notes[note], chars=Array.from(full);
   page.setAttribute('aria-label',full);
   if(reduce.matches){page.textContent=full;return}
   let i=0;
   page.setAttribute('aria-busy','true');
   page.textContent='';
   tick=setInterval(()=>{
     page.textContent+=chars[i++];
     if(i===chars.length){clearInterval(tick);page.removeAttribute('aria-busy')}
   },19);
 }
 get('.snf-switch').hidden=false;
 get('[data-next]').addEventListener('click',()=>turn(1));
 get('[data-prev]').addEventListener('click',()=>turn(-1));
 get('.snf-seal').hidden=false;
 get('.snf-seal').addEventListener('click',()=>{
   note=(note+1)%notes.length;
   get('[data-page]').textContent=counter(note);
   write();
 });
 if('IntersectionObserver' in window){
   const observer=new IntersectionObserver(entries=>{
     if(entries[0].isIntersecting){observer.disconnect();write()}
   });
   observer.observe(page);
 }
 if(matchMedia('(hover:hover) and (pointer:fine)').matches){
   stage.addEventListener('pointermove',ev=>{
     if(reduce.matches)return;
     const m=art.getScreenCTM();
     if(!m)return;
     const p=new DOMPoint(ev.clientX,ev.clientY).matrixTransform(m.inverse());
     spot.setAttribute('cx',p.x);spot.setAttribute('cy',p.y);spot.setAttribute('r',118);
   });
   stage.addEventListener('pointerleave',()=>spot.setAttribute('r',0));
 }

})();
</script>
@endsection
