@extends('layouts.site')
@php
  $t = $lcText;
  $heading = $selected ? $selected['label'] : $t['heading'];
  $pageTitle = $selected ? $heading.' · '.$t['single'].' | '.$t['quote'] : $t['title'];
  $summary = $selected ? $heading.' — '.$selected['description'] : $t['intro'];
  $trail = [[__('ui.brand'), lroute('home')], [$t['heading'], $directoryUrl]];
  if ($selected) $trail[] = [$heading, $pageUrl];
  $crumbs = [];
  foreach ($trail as $i => $step) $crumbs[] = ['@type'=>'ListItem','position'=>$i+1,'name'=>$step[0],'item'=>$step[1]];
  $info = ['@context'=>'https://schema.org','@type'=>$selected ? 'WebPage' : 'CollectionPage',
    'url'=>$pageUrl,'name'=>$pageTitle,'description'=>$summary,'inLanguage'=>app()->getLocale(),
    'breadcrumb'=>['@type'=>'BreadcrumbList','itemListElement'=>$crumbs]];
  if ($selected) {
    $info['mainEntity'] = ['@type'=>'Service','name'=>$heading,'serviceType'=>$t['single'],
      'description'=>$selected['description'],'url'=>$pageUrl,'provider'=>['@type'=>'Organization','name'=>'ServerNet']];
  } else {
    $list = [];
    foreach ($entries as $entry) $list[] = ['@type'=>'ListItem','position'=>count($list)+1,'name'=>$entry['label'],'url'=>$entry['url']];
    $info['mainEntity'] = ['@type'=>'ItemList','numberOfItems'=>count($list),'itemListElement'=>$list];
  }
@endphp
@section('title', $pageTitle.' — ServerNet')
@section('description', $summary)
@section('canonical', $pageUrl)
@push('head')
<script type="application/ld+json" data-license-schema>{!! json_encode($info, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_QUOT | JSON_HEX_APOS | JSON_THROW_ON_ERROR) !!}</script>
<style>
.snl{max-width:1280px;margin:auto;padding:clamp(22px,4vw,58px) 5% 72px;line-height:1.75;--edge:rgba(110,145,172,.32);--wash:rgba(87,160,197,.065);overflow-wrap:anywhere}
.snl *{box-sizing:border-box}.snl [hidden]{display:none!important}.snl a{color:inherit;text-decoration:none}
.snl nav,.snl-row,.snl-tags{display:flex;align-items:center;gap:10px;flex-wrap:wrap}
.snl nav{font-size:.87rem;margin-bottom:20px}.snl nav a:hover,.snl-tags a:hover{text-decoration:underline}
.snl-cover{background:radial-gradient(ellipse at 85% 20%,#105165,transparent 58%),linear-gradient(120deg,#091c37,#112e49);color:#fff;border-radius:26px;padding:clamp(22px,4vw,50px);display:grid;grid-template-columns:1fr minmax(140px,24%);align-items:center;gap:18px}
.snl-cover h1{color:white;font-size:clamp(1.7rem,3.8vw,3rem);line-height:1.43;margin:.35em 0;letter-spacing:normal}
.snl-cover p{max-width:68ch;color:#e0eefa;margin:0 0 16px}.snl-cover small,.snl-cover a.snl-back{color:#8bf2da;font-weight:650}
.snl-cover svg{max-width:100%;margin:auto;width:215px}.snl-cover .snl-row a{background:#96f4d8;color:#052f34;border-radius:13px;font-weight:700;padding:11px 16px}.snl-cover .snl-row a+a{background:#eff9ff}
.snl-row a:hover {box-shadow:0 0 0 3px #68bfa6}.snl :focus-visible{outline:3px solid #23afa9;outline-offset:3px}
.snl-status{border-inline-start:3px solid #18b498;padding:10px 16px;background:var(--wash);margin:22px 0;font-size:.95rem}
.snl-find{display:flex;gap:16px;flex-wrap:wrap;align-items:center;margin:26px 0}.snl-find input{flex:1 1 270px;min-width:0;background:var(--wash);padding:14px 18px;font:inherit;color:inherit;border:1px solid var(--edge);border-radius:16px}
.snl-tags button,.snl-tags a,.snl-tags span{font:inherit;font-size:.88rem;color:inherit;background:var(--wash);border:1px solid var(--edge);padding:7px 13px;border-radius:13px;cursor:pointer}
.snl-tags button[aria-pressed=true],.snl-tags button:hover{background:#11566b;color:white}.snl-tags span{cursor:default}
.snl h2{margin:36px 0 14px;font-size:1.28rem}.snl h2 small{font-weight:400;opacity:.72}
.snl-grid{display:grid;grid-template-columns:repeat(auto-fit,minmax(min(100%,290px),1fr));gap:15px}
.snl .snl-card{border:1px solid var(--edge);border-radius:20px;padding:21px;display:flex;flex-direction:column;background:linear-gradient(125deg,var(--wash),transparent);min-width:0}
.snl-card:hover{border-color:#13b69b;box-shadow:0 8px 26px #137e9b18}
.snl-card h3{display:flex;gap:11px;align-items:center;font-size:1.1rem;line-height:1.48;margin:0}
.snl-card i{font:700 14px/40px system-ui;min-width:40px;text-align:center;border-radius:12px;background:#d3f7ef;color:#075c59}
.snl-card:nth-child(3n+2) i{background:#e2ecfe;color:#234e9c}.snl-card:nth-child(3n) i{background:#ede5ff;color:#6332b3}
.snl-card p,.snl details p{font-size:.93rem;margin:14px 0 18px;opacity:.88}.snl-card strong{margin-top:auto;border-top:1px solid var(--edge);padding-top:12px;font-size:.88rem;display:flex;justify-content:space-between}
.snl details{border-top:1px solid var(--edge);padding:14px 0}.snl summary{cursor:pointer;font-weight:650}
@media(max-width:670px){.snl-cover{grid-template-columns:1fr}.snl-cover svg{display:none}.snl-cover .snl-row a{width:100%;text-align:center}.snl-tags{gap:7px}.snl .snl-card{padding:17px}}
@media(prefers-reduced-motion:no-preference){.snl-card{transition:box-shadow .2s,border-color .2s}}
</style>
@endpush
@section('content')
<div class="snl" data-license-directory>
  <nav aria-label="{{ $t['heading'] }}">
    @foreach($trail as [$title,$href])
      @if($loop->last)<span aria-current="page">{{ $title }}</span>@else<a href="{{ $href }}">{{ $title }}</a><span aria-hidden="true">/</span>@endif
    @endforeach
  </nav>
  <section class="snl-cover">
    <div>
      <small>{{ $selected ? $t['single'].' · '.$t[$selected['group']] : 'ServerNet / '.$t['quote'] }}</small>
      <h1>{{ $heading }}</h1>
      <p>{{ $selected['guide'] ?? $t['intro'] }}</p>
      <div class="snl-row">
        @forelse($requests as $term => $href)
          <a rel="nofollow" href="{{ $href }}">{{ $t['quote'] }} · {{ $t[$term] }}</a>
        @empty
          <a href="#pricing">{{ $t['all'] }} · {{ count($entries) }} ↓</a>
          <a href="#bundle">{{ $t['bundle'] }} ↓</a>
        @endforelse
      </div>
    </div>
    <svg viewBox="0 0 200 180" aria-hidden="true" fill="none" stroke="#99eee3" stroke-width="2">
      <g stroke-opacity=".22"><circle cx="100" cy="90" r="87"/><circle cx="100" cy="90" r="69"/></g>
      @foreach([36,76,116] as $y)
        <g transform="translate(24,{{ $y }})"><rect rx="10" width="128" height="31" fill="#153953"/><circle cx="16" cy="15" r="3" fill="#8dffd4"/><path d="M32 15h35m24-6v12m10-12v12m10-12v12"/></g>
      @endforeach
      <path d="M144 78l36 14v24q0 26-36 45-36-19-36-45V92z" fill="#115c68" stroke-width="3"/><path d="M128 116l12 12 21-24" stroke="white" stroke-width="6" stroke-linecap="round" stroke-linejoin="round"/>
    </svg>
  </section>
  <p class="snl-status">{{ $t['status'] }}</p>
  @if($selected)
    @if($selected['components'])
      <h2>{{ $t['includes'] }}</h2>
      <div class="snl-tags" dir="ltr">
        @foreach($selected['components'] as $component)
          @if(isset($entries[$component]))<a href="{{ $entries[$component]['url'] }}">{{ $entries[$component]['label'] }}</a>@else<span>TuxCare</span>@endif
        @endforeach
      </div>
    @endif
  @else
    <div id="pricing">
      <div class="snl-find" hidden>
        <input type="search" aria-label="{{ $t['search'] }}" placeholder="{{ $t['search'] }}" autocomplete="off">
        <output aria-live="polite">{{ count($entries) }}</output>
        <div class="snl-tags">
          @foreach(['all', ...\App\Support\LicenseDirectory::GROUPS] as $code)
            <button type="button" data-filter="{{ $code }}" aria-pressed="{{ $code==='all'?'true':'false' }}">{{ $t[$code] }}</button>
          @endforeach
        </div>
      </div>
      <p hidden data-empty>{{ $t['empty'] }}</p>
      @foreach(\App\Support\LicenseDirectory::GROUPS as $code)
        @php $subset = array_filter($entries, fn($item) => $item['group']===$code); @endphp
        <section id="{{ $code }}" data-group="{{ $code }}">
          <h2>{{ $t[$code] }} <small>· {{ count($subset) }}</small></h2>
          <div class="snl-grid">
            @foreach($subset as $id=>$item)
              <a class="snl-card" data-sku="{{ $id }}" href="{{ $item['url'] }}">
                <h3><i aria-hidden="true">{{ $code==='bundle' ? '+' : strtoupper(substr($item['label'],0,2)) }}</i><bdi>{{ $item['label'] }}</bdi></h3>
                <p @if($code==='bundle') dir="auto" @endif>{{ $item['description'] }}</p>
                <strong>{{ $t['details'] }}<span aria-hidden="true">{{ in_array(app()->getLocale(),['fa','ar']) ? '←' : '→' }}</span></strong>
              </a>
            @endforeach
          </div>
        </section>
      @endforeach
    </div>
    <script>
    (function(){
      const root=document.querySelector('[data-license-directory]'), bar=root.querySelector('.snl-find');
      const search=bar.querySelector('input'), buttons=bar.querySelectorAll('button');
      const normalize=s=>s.toLowerCase().replace(/[\s‌\-_.]/g,'');
      let filter='all';
      function update(){
        const q=normalize(search.value); let n=0;
        root.querySelectorAll('[data-group]').forEach(section=>{
          let count=0;
          section.querySelectorAll('[data-sku]').forEach(card=>{
            card.hidden=(filter!=='all' && filter!==section.dataset.group) || !normalize(card.dataset.sku+' '+card.textContent).includes(q);
            if(!card.hidden) count++;
          });
          section.hidden=count===0; n+=count;
        });
        bar.querySelector('output').textContent=n;
        root.querySelector('[data-empty]').hidden=n!==0;
        buttons.forEach(el=>el.setAttribute('aria-pressed',String(el.dataset.filter===filter)));
      }
      buttons.forEach(el=>el.addEventListener('click',()=>{filter=el.dataset.filter;update()}));
      root.querySelectorAll('.snl-cover a').forEach(el=>el.addEventListener('click',()=>{filter='all';search.value='';update()}));
      search.addEventListener('input',update);bar.hidden=false;
    })();
    </script>
  @endif
  <section id="faq">
    <details open><summary>{{ $t['question'] }}</summary><p>{{ $t['hint'] }}</p></details>
    <details open><summary>{{ $t['terms'] }}</summary><p>{{ $t['notice'] }}</p></details>
  </section>
  @if($selected)
    <h2>{{ $t['related'] }}</h2>
    <div class="snl-tags">
      <a href="{{ $directoryUrl }}">{{ $t['heading'] }}</a>
      @foreach($entries as $id=>$item)
        @if($id!==$sku && ($item['group']===$selected['group'] || in_array($sku,$item['components'],true)))
          <a href="{{ $item['url'] }}">{{ $item['label'] }}</a>
        @endif
      @endforeach
    </div>
  @endif
</div>
@endsection
