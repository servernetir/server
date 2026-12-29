@php
    $metalSection = empty($catalogRestricted) ? ($metalData ?? \App\Support\CountryDedicated::section((string) ($metalIso ?? ''))) : null;
@endphp
@if($metalSection)
@php
    $metalLabels = $metalSection['labels'];
    $metalArrow = in_array(app()->getLocale(), ['fa', 'ar'], true) ? '←' : '→';
@endphp
<section class="sn-cmetal" id="dedicated" aria-labelledby="sn-cmetal-heading">
  <div class="container">
    <div class="sn-cmetal-top">
      <h2 id="sn-cmetal-heading">{{ $metalSection['heading'] }}</h2>
      <a href="{{ $metalSection['all'] }}">{{ $metalLabels['full'] }} <bdi aria-hidden="true">{{ $metalArrow }}</bdi></a>
    </div>
    @if($metalSection['offers'])
      <div class="sn-cmetal-grid">
        @foreach($metalSection['offers'] as $metalRole => $metalOffer)
          <article class="sn-cmetal-card" data-metal-role="{{ $metalRole }}">
            <div class="sn-cmetal-topline">
              <span>
                <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" aria-hidden="true">
                  @if($metalRole === 'entry')
                    <rect x="3" y="4" width="18" height="7" rx="2"/><rect x="3" y="13" width="18" height="7" rx="2"/><path d="M7 7.5h2m-2 9h2"/>
                  @elseif($metalRole === 'compute')
                    <rect x="5" y="5" width="14" height="14" rx="3"/><rect x="9" y="9" width="6" height="6" rx="1"/><path d="M9 2v3m6-3v3M9 19v3m6-3v3M2 9h3m-3 6h3m14-6h3m-3 6h3"/>
                  @else
                    <rect x="2" y="6" width="20" height="11" rx="2"/><path d="M6 10v3m4-3v3m4-3v3m4-3v3M6 17v2m4-2v2m4-2v2m4-2v2"/>
                  @endif
                </svg>{{ $metalLabels[$metalRole] }}
              </span>
              <bdi>{{ $metalOffer['city'] }}</bdi>
            </div>
            <h3><bdi dir="ltr">{{ $metalOffer['model'] }}</bdi></h3>
            <p class="sn-cmetal-cpu"><bdi dir="ltr">{{ $metalOffer['cpu'] }}</bdi></p>
            <dl class="sn-cmetal-specs">
              <div><dt>{{ $metalLabels['cores'] }}</dt><dd><bdi>{{ $metalOffer['cores'] }}</bdi></dd></div>
              <div><dt>{{ $metalLabels['ram'] }}</dt><dd><bdi dir="ltr">{{ $metalOffer['ram'] }} GB</bdi></dd></div>
              <div><dt>{{ $metalLabels['disk'] }}</dt><dd><bdi dir="ltr">{{ $metalOffer['disk'] }}</bdi></dd></div>
              <div><dt>{{ $metalLabels['os'] }}</dt><dd><bdi dir="ltr">{{ $metalOffer['images'] }}</bdi></dd></div>
            </dl>
            <div class="sn-cmetal-price">
              <div><span>{{ $metalLabels['monthly'] }}</span><strong><bdi>{{ cloud_price($metalOffer['monthly']) }}</bdi></strong></div>
              <div><span>{{ __('dedicated_gpu.setup') }}</span><bdi>{{ $metalOffer['setup'] ? cloud_price($metalOffer['setup']) : $metalLabels['free'] }}</bdi></div>
            </div>
            <a class="sn-cmetal-buy" href="{{ $metalOffer['url'] }}" rel="nofollow" aria-label="{{ $metalLabels['buy'] }} {{ $metalOffer['model'] }} · {{ $metalOffer['city'] }}">
              {{ $metalLabels['buy'] }} <bdi aria-hidden="true">{{ $metalArrow }}</bdi>
            </a>
          </article>
        @endforeach
      </div>
    @else
      <p class="sn-cmetal-wait">{{ __('dedicated_gpu.quote_pending') }}</p>
    @endif
    <div class="sn-cmetal-foot">
      <p>{{ $metalLabels['terms'] }}</p>
      <a href="{{ $metalSection['auction'] }}">{{ $metalLabels['title'] }} <bdi aria-hidden="true">{{ $metalArrow }}</bdi></a>
    </div>
  </div>
</section>
<style>
.sn-cmetal{--cm-ink:#98c5ff;--cm-muted:#aebdd6;position:relative;color:var(--text);padding-block:clamp(26px,4vw,58px);scroll-margin-top:100px;text-align:start;overflow-wrap:anywhere}
html[data-theme="light"] .sn-cmetal{--cm-ink:#294fd0;--cm-muted:#495874}
.sn-cmetal-top,.sn-cmetal-foot,.sn-cmetal-topline,.sn-cmetal-price>div{display:flex;align-items:center;justify-content:space-between;gap:10px;flex-wrap:wrap}
.sn-cmetal-top{margin-block-end:18px}
.sn-cmetal h2,.sn-cmetal h3,.sn-cmetal p,.sn-cmetal dl,.sn-cmetal dd{margin:0}
.sn-cmetal h2{font:700 clamp(22px,2.4vw,32px)/1.45 var(--font-disp)}
.sn-cmetal a{display:inline-flex;align-items:center;gap:10px;min-height:44px;color:var(--cm-ink);font-size:14px;font-weight:650;line-height:1.5;text-decoration:none}
.sn-cmetal a bdi{font:600 19px/1 system-ui}
.sn-cmetal a:focus-visible{outline:3px solid var(--cm-ink);outline-offset:4px;border-radius:8px}
.sn-cmetal a:not(.sn-cmetal-buy):hover{text-decoration:underline;text-underline-offset:5px}
.sn-cmetal-grid{display:grid;grid-template-columns:repeat(3,minmax(0,1fr));gap:clamp(12px,1.5vw,20px)}
.sn-cmetal-card{display:flex;flex-direction:column;min-width:0;position:relative;isolation:isolate;border:1px solid var(--line-2);border-radius:20px;background:linear-gradient(140deg,rgba(59,130,246,.115),transparent 47%),var(--surface);padding:clamp(17px,1.75vw,25px)}
.sn-cmetal-card:before{content:"";height:80px;width:48%;position:absolute;inset:0 auto auto;inset-inline-end:0;inset-inline-start:auto;background:radial-gradient(circle at 50% 50%,currentColor 1px,transparent 1.1px) 0 0/10px 10px;mask-image:linear-gradient(to bottom,black,transparent);z-index:-1;opacity:.09;pointer-events:none}
.sn-cmetal-card[data-metal-role="compute"]{background:linear-gradient(140deg,rgba(112,101,246,.17),transparent 52%),var(--surface);border-color:rgba(120,134,255,.55)}
.sn-cmetal-topline,.sn-cmetal-specs dt,.sn-cmetal-price,.sn-cmetal p{font-size:14px;color:var(--cm-muted);line-height:1.75}
.sn-cmetal-topline span{display:flex;align-items:center;gap:7px;color:var(--cm-ink);font-weight:650}
.sn-cmetal-topline svg{flex:none}
.sn-cmetal-card h3{font:750 clamp(23px,2vw,29px)/1.2 var(--font-disp);margin-block:18px 4px}
.sn-cmetal-specs{display:grid;gap:8px;padding-block:16px}
.sn-cmetal-specs div{display:grid;grid-template-columns:minmax(0,27%) minmax(0,1fr);align-items:baseline;gap:10px}
.sn-cmetal-specs dd{text-align:end;font-size:14px;line-height:1.6;color:var(--text);font-weight:550}
.sn-cmetal-price{border-top:1px solid var(--line-2);margin-block-start:auto;padding-block:14px;text-align:start;font-variant-numeric:tabular-nums}
.sn-cmetal-price>div{row-gap:2px}
.sn-cmetal-price strong{font-size:clamp(18px,1.55vw,23px);color:var(--text);line-height:1.5}
.sn-cmetal a.sn-cmetal-buy{color:#fff;background:linear-gradient(105deg,#215bd2,#5242d0);padding:11px 16px;border-radius:12px;justify-content:space-between}
.sn-cmetal-foot{margin-top:17px;gap:12px 26px}
.sn-cmetal-foot p{flex:1 1 65ch}
.sn-cmetal :is(.sn-cmetal-foot p,.sn-cmetal-wait){font-size:13px}
@media(max-width:900px){.sn-cmetal-grid{grid-template-columns:1fr}.sn-cmetal-specs div{grid-template-columns:minmax(0,31%) minmax(0,1fr)}}
@media(prefers-reduced-motion:no-preference){
  .sn-cmetal-card,.sn-cmetal a bdi{transition:transform .2s ease,border-color .2s ease}
  .sn-cmetal-card:is(:hover,:focus-within){transform:translateY(-3px);border-color:var(--cm-ink)}
  .sn-cmetal a:hover bdi{transform:translateX(3px)}
  [dir="rtl"] .sn-cmetal a:hover bdi{transform:translateX(-3px)}
}
</style>
@endif
