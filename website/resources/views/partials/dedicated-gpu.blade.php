<section id="gpu-dedicated" class="gpu-dedicated" aria-labelledby="gpu-dedicated-title">
  <style>
    .gpu-dedicated{margin:26px 0 0;scroll-margin-top:calc(var(--header-h, 90px) + 16px)}
    .gpu-dedicated-disclosure{border:1px solid rgba(34,211,238,.44);border-radius:18px;background:var(--surface);box-shadow:0 8px 36px rgba(34,211,238,.055)}
    .gpu-dedicated-toggle{
      display:grid;grid-template-columns:clamp(96px,12vw,140px) minmax(0,1fr) auto;
      gap:20px;align-items:center;padding:22px 24px;cursor:pointer;list-style:none;
      position:relative;isolation:isolate;overflow:hidden;border-radius:17px;
      background:linear-gradient(108deg,#102b43 0%,#101b32 44%,#1c193a 100%);color:#f3f8ff;
      overflow-wrap:anywhere;
    }
    .gpu-dedicated-toggle::before{
      content:"";position:absolute;z-index:-1;inset-block:0;inset-inline-start:0;width:36%;
      background:radial-gradient(ellipse,rgba(34,211,238,.16),transparent 68%),radial-gradient(#7dd3fc40 1px,transparent 1px) 0 0/12px 12px;
      mask-image:linear-gradient(90deg,#000,transparent);
    }
    [dir=rtl] .gpu-dedicated-toggle::before{transform:scaleX(-1)}
    .gpu-dedicated-toggle::after{
      content:"";position:absolute;top:0;left:0;width:48%;height:2px;
      background:linear-gradient(90deg,transparent,#67e8f9,#fff,#a78bfa,transparent);
    }
    .gpu-dedicated-toggle::-webkit-details-marker{display:none}
    .gpu-dedicated-toggle::marker{content:""}
    .gpu-dedicated-toggle:focus-visible{outline:3px solid var(--cyan);outline-offset:4px}
    .gpu-dedicated-art{display:block;width:100%;height:auto;transform:rotate(-7deg);filter:drop-shadow(0 8px 10px #02061780)}
    .gpu-dedicated-toggle-copy{display:grid;gap:4px;min-width:0}
    .gpu-dedicated-toggle-label{font-size:13px;line-height:1.65;font-weight:700;color:#67e8f9}
    .gpu-dedicated-toggle-title{font-size:clamp(18px,2.1vw,23px);line-height:1.55;font-weight:700;text-wrap:balance}
    .gpu-dedicated-toggle-teaser{font-size:14px;line-height:1.8;color:#c2d1e5}
    .gpu-dedicated-toggle-action{
      display:flex;align-items:center;justify-content:center;gap:10px;min-height:46px;
      max-width:240px;padding:10px 16px;border-radius:12px;border:1px solid #83e5ff;
      font-size:14px;line-height:1.65;text-align:center;font-weight:700;
      color:#07192d;background:linear-gradient(112deg,#67e8f9,#93c5fd);box-shadow:0 5px 22px #22d3ee26;
    }
    .gpu-dedicated-toggle-action svg{width:17px;height:17px;flex:none}
    .gpu-dedicated-toggle-close,.gpu-dedicated-disclosure[open]>.gpu-dedicated-toggle .gpu-dedicated-toggle-open{display:none}
    .gpu-dedicated-disclosure[open]>.gpu-dedicated-toggle .gpu-dedicated-toggle-close{display:inline}
    .gpu-dedicated-disclosure[open]>.gpu-dedicated-toggle{border-end-start-radius:0;border-end-end-radius:0}
    .gpu-dedicated-disclosure[open] .gpu-dedicated-toggle-action{color:#a5f3fc;background:#09172c;box-shadow:none}
    .gpu-dedicated-disclosure[open] .gpu-dedicated-toggle-action svg{transform:rotate(180deg)}
    .gpu-dedicated-toggle:is(:hover,:focus-visible) .gpu-dedicated-toggle-action{box-shadow:0 0 22px #22d3ee52}
    @media(prefers-reduced-motion:no-preference){
      .gpu-dedicated-toggle-action,.gpu-dedicated-toggle-action svg,.gpu-dedicated-art{transition:transform .28s ease,box-shadow .28s ease}
      .gpu-dedicated-toggle:is(:hover,:focus-visible) .gpu-dedicated-art{transform:rotate(-3deg) translateY(-3px)}
      .gpu-dedicated-disclosure[data-in-view] .gpu-dedicated-fan{animation:gpu-fan-spin 2.8s cubic-bezier(.2,.6,.3,1)}
      .gpu-dedicated-disclosure[data-in-view] .gpu-dedicated-toggle::after{animation:gpu-edge-light 2.2s ease-in-out}
      .gpu-dedicated-disclosure[open] .gpu-dedicated-body{animation:gpu-models-show .24s ease-out}
      @keyframes gpu-fan-spin{to{transform:rotate(720deg)}}
      @keyframes gpu-edge-light{50%{transform:translateX(110%)}}
      @keyframes gpu-models-show{from{opacity:.35;transform:translateY(-5px)}}
    }
    .gpu-dedicated-body{padding:16px 18px 18px;border-top:1px solid var(--line)}
    .gpu-dedicated-compare{display:grid;grid-template-columns:repeat(2,minmax(0,1fr));gap:12px}
    .gpu-dedicated-compare-item{border:1px solid var(--line);border-radius:12px;padding:14px;background:var(--surface-2);min-width:0}
    .gpu-dedicated-compare-item h3{margin:0 0 7px;font-size:15px;line-height:1.6;font-weight:650}
    .gpu-dedicated-compare-item p,.gpu-dedicated-head p,.gpu-dedicated-note{font-size:14px;line-height:1.9;color:var(--muted);margin:0}
    .gpu-dedicated-head{padding:20px 0 0}
    .gpu-dedicated-head h2{font-size:clamp(18px,2.4vw,24px);margin:4px 0 7px}
    .gpu-dedicated-kicker{color:var(--muted);font-weight:500;font-size:13px}
    .gpu-dedicated-grid{display:grid;grid-template-columns:repeat(auto-fit,minmax(min(100%, 285px),1fr));gap:14px;margin-top:14px}
    .gpu-dedicated-card{border:1px solid var(--line);border-radius:18px;padding:20px;background:var(--surface);display:flex;flex-direction:column;min-width:0}
    .gpu-dedicated-card h3{font-size:17px;margin:8px 0 6px;line-height:1.45}
    .gpu-dedicated-name{display:flex;justify-content:space-between;align-items:center;gap:10px;font-size:12px;color:var(--muted)}
    .gpu-dedicated-count{background:rgba(34,211,238,.1);border:1px solid rgba(34,211,238,.3);border-radius:999px;padding:4px 10px;color:var(--cyan);font-weight:700;white-space:nowrap}
    .gpu-dedicated-specs{margin:12px 0;display:grid;grid-template-columns:1fr 1fr;gap:12px 8px}
    .gpu-dedicated-specs div{min-width:0}
    .gpu-dedicated-specs dt{font-size:11px;color:var(--muted);margin-bottom:3px}
    .gpu-dedicated-specs dd{font-size:13px;font-weight:600;margin:0;overflow-wrap:anywhere}
    .gpu-dedicated-offers{margin-top:auto}
    .gpu-dedicated-offer{border-top:1px solid var(--line);padding:13px 0 0;margin-top:13px}
    .gpu-dedicated-offer h4{font-size:13px;margin:0 0 8px}
    .gpu-dedicated-price{color:var(--cyan);font-weight:750;font-size:19px;overflow-wrap:anywhere}
    .gpu-dedicated-sub{font-size:12px;color:var(--muted);display:flex;flex-wrap:wrap;justify-content:space-between;gap:5px;line-height:1.6;margin-top:7px}
    .gpu-dedicated-card .btn{display:flex;justify-content:center;margin-top:12px;width:100%;box-sizing:border-box}
    .gpu-dedicated-pending{display:block;line-height:1.7;font-size:12px;color:var(--muted);margin-top:10px}
    .gpu-dedicated-note{margin-top:16px;padding:14px 18px;border:1px solid var(--line);border-radius:12px;background:var(--surface)}
    @media(max-width:860px){
      .gpu-dedicated-toggle{grid-template-columns:90px minmax(0,1fr);gap:14px;padding:18px}
      .gpu-dedicated-toggle-action{grid-column:1/-1;max-width:none}
    }
    @media(max-width:560px){
      .gpu-dedicated-toggle{grid-template-columns:minmax(0,1fr) 78px;gap:10px;padding:16px}
      .gpu-dedicated-art{grid-column:2;grid-row:1}
      .gpu-dedicated-toggle-copy{display:contents}
      .gpu-dedicated-toggle-label{grid-column:1;grid-row:1;font-size:14px}
      .gpu-dedicated-toggle-title,.gpu-dedicated-toggle-teaser{grid-column:1/-1}
    }
    @media(max-width:680px){
      .gpu-dedicated-body{padding:14px}
      .gpu-dedicated-compare{grid-template-columns:minmax(0,1fr)}
    }
  </style>
  <details class="gpu-dedicated-disclosure" data-dedicated-gpu-disclosure>
    <summary class="gpu-dedicated-toggle">
      <svg class="gpu-dedicated-art" viewBox="0 0 152 88" width="152" height="88" fill="none" aria-hidden="true" focusable="false">
        <defs>
          <linearGradient id="dgpu-metal" x2="1" y2="1">
            <stop stop-color="#396790"/><stop offset=".47" stop-color="#10213c"/><stop offset="1" stop-color="#464184"/>
          </linearGradient>
          <path id="dgpu-blade" d="M-3-5Q-8-13 0-20Q7-21 12-16Q2-14 3-5Z" fill="#91e6ff"/>
          <g id="dgpu-rotor">
            <use href="#dgpu-blade"/><use href="#dgpu-blade" transform="rotate(60)"/>
            <use href="#dgpu-blade" transform="rotate(120)"/><use href="#dgpu-blade" transform="rotate(180)"/>
            <use href="#dgpu-blade" transform="rotate(240)"/><use href="#dgpu-blade" transform="rotate(300)"/>
          </g>
        </defs>
        <path d="M3 6H10V81" stroke="#a5d8ef" stroke-width="4" stroke-linecap="round"/>
        <path d="M14 13H134L144 23V62L135 71H14Z" fill="url(#dgpu-metal)" stroke="#99f6ff" stroke-width="2"/>
        <path d="M29 74H41M46 74H100" stroke="#fde68a" stroke-width="5" stroke-dasharray="3 1"/>
        <path d="M67 17H88L68 67M73 67H91L82 58" stroke="#a78bfa" stroke-width="2"/>
        <path d="M20 17H52M104 67H130" stroke="#67e8f9" stroke-width="2.5"/>
        <g transform="translate(47 42)">
          <circle r="24" fill="#07192d" stroke="#67e8f9"/>
          <use href="#dgpu-rotor" class="gpu-dedicated-fan"/>
          <circle r="6" fill="#163a59" stroke="#fff"/>
        </g>
        <g transform="translate(109 42)">
          <circle r="24" fill="#07192d" stroke="#c4b5fd"/>
          <use href="#dgpu-rotor" class="gpu-dedicated-fan"/>
          <circle r="6" fill="#163a59" stroke="#fff"/>
        </g>
      </svg>
      <span class="gpu-dedicated-toggle-copy">
        <span class="gpu-dedicated-toggle-label">{{ __('dedicated_gpu.title') }}</span>
        <span class="gpu-dedicated-toggle-title" id="gpu-dedicated-title">{{ __('dedicated_gpu.upgrade_question') }}</span>
        <span class="gpu-dedicated-toggle-teaser">{{ __('dedicated_gpu.upgrade_teaser') }}</span>
      </span>
      <span class="gpu-dedicated-toggle-action">
        <span class="gpu-dedicated-toggle-open">{{ __('dedicated_gpu.show_servers') }}</span>
        <span class="gpu-dedicated-toggle-close">{{ __('dedicated_gpu.hide_servers') }}</span>
        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true"><path d="m6 9 6 6 6-6" stroke-linecap="round" stroke-linejoin="round"/></svg>
      </span>
    </summary>
    <div class="gpu-dedicated-body">
      <div class="gpu-dedicated-compare" data-dedicated-gpu-comparison>
        <article class="gpu-dedicated-compare-item">
          <h3>{{ __('dedicated_gpu.hourly_option') }}</h3>
          <p>{{ __('dedicated_gpu.hourly_option_desc') }}</p>
        </article>
        <article class="gpu-dedicated-compare-item">
          <h3>{{ __('dedicated_gpu.physical_option') }}</h3>
          <p>{{ __('dedicated_gpu.physical_option_desc') }}</p>
        </article>
      </div>
      <div class="gpu-dedicated-head">
        <span class="gpu-dedicated-kicker">{{ __('dedicated_gpu.kicker') }} · NVIDIA Blackwell</span>
        <h2>{{ __('dedicated_gpu.title') }}</h2>
        <p>{{ __('dedicated_gpu.description') }}</p>
      </div>
      <div class="gpu-dedicated-grid">
    @foreach($dedicatedCards as $card)
      <article class="gpu-dedicated-card" data-dedicated-gpu-card>
        <div class="gpu-dedicated-name">
          <span dir="ltr">{{ $card['name'] }}</span>
          <span class="gpu-dedicated-count" dir="ltr">{{ $card['count'] }} × GPU</span>
        </div>
        <h3 dir="ltr">{{ $card['gpu'] }}</h3>
        <span class="gpu-dedicated-pending">{{ __('dedicated_gpu.physical') }}</span>
        <dl class="gpu-dedicated-specs">
          <div><dt>{{ __('dedicated_gpu.vram') }}</dt><dd dir="ltr">{{ $card['vram'] }} GB</dd></div>
          @if($card['count'] > 1)<div><dt>{{ __('dedicated_gpu.total_vram') }}</dt><dd dir="ltr">{{ $card['count'] * $card['vram'] }} GB</dd></div>@endif
          <div><dt>{{ __('dedicated_gpu.ram') }}</dt><dd dir="ltr">{{ $card['ram'] }} GB</dd></div>
          <div><dt>{{ __('dedicated_gpu.cores') }}</dt><dd dir="ltr">{{ $card['cores'] }} · {{ $card['cpu'] }}</dd></div>
          <div><dt>{{ __('dedicated_gpu.storage') }}</dt><dd dir="ltr">{{ $card['disk'] }}</dd></div>
        </dl>
        <span class="gpu-dedicated-pending">{{ __('dedicated_gpu.network') }}</span>
        <div class="gpu-dedicated-offers">
          @foreach($card['offers'] as $offer)
            <div class="gpu-dedicated-offer">
              <h4>{{ $offer['location'] }}</h4>
              @if($offer['monthly'])
                <div class="gpu-dedicated-price">{{ $offer['monthly'] }}</div>
                <span class="gpu-dedicated-pending">{{ __('dedicated_gpu.monthly') }}</span>
                <div class="gpu-dedicated-sub"><span>{{ __('dedicated_gpu.setup') }}</span><b>{{ $offer['setup'] }}</b></div>
                <div class="gpu-dedicated-sub"><span>{{ __('dedicated_gpu.first') }}</span><b>{{ $offer['first'] }}</b></div>
                @if($offer['url'])
                  <a class="btn btn-primary" href="{{ $offer['url'] }}">{{ __('dedicated_gpu.order') }}</a>
                @elseif($offer['delivery_unavailable'] ?? false)
                  <span class="gpu-dedicated-pending">{{ __('dedicated_gpu.delivery_unavailable') }}</span>
                @else
                  <span class="gpu-dedicated-pending">{{ __('dedicated_gpu.not_open') }}</span>
                @endif
              @else
                <span class="gpu-dedicated-pending">{{ __('dedicated_gpu.quote_pending') }}</span>
              @endif
            </div>
          @endforeach
        </div>
      </article>
    @endforeach
      </div>
      <p class="gpu-dedicated-note">{{ __('dedicated_gpu.notice') }}
        <a href="{{ $dedicatedReviewUrl ?? lroute('contact') }}">{{ __('dedicated_gpu.review_link') }}</a>
      </p>
    </div>
  </details>
  <script data-dedicated-gpu-anchor-script>
    (() => {
      const panel = document.querySelector('#gpu-dedicated [data-dedicated-gpu-disclosure]');
      if (!panel) return;
      const openFromHash = () => {
        if (window.location.hash === '#gpu-dedicated') panel.open = true;
      };
      openFromHash();
      // Run the short entrance only once, when the toggle is actually visible.
      if ('IntersectionObserver' in window && window.matchMedia('(prefers-reduced-motion: no-preference)').matches) {
        const observer = new IntersectionObserver(entries => {
          if (!entries.some(entry => entry.isIntersecting)) return;
          observer.disconnect();
          panel.setAttribute('data-in-view', '');
        });
        observer.observe(panel.querySelector('summary'));
      }
      window.addEventListener('hashchange', openFromHash);
      document.querySelectorAll('a[href="#gpu-dedicated"]').forEach(link => {
        link.addEventListener('click', event => {
          if (!event.defaultPrevented && !event.ctrlKey && !event.metaKey && !event.shiftKey && !event.altKey) {
            panel.open = true;
          }
        });
      });
    })();
  </script>
</section>
