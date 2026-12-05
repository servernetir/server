<section id="gpu-dedicated" class="gpu-dedicated" aria-labelledby="gpu-dedicated-title">
  <style>
    .gpu-dedicated{margin:26px 0 0;scroll-margin-top:calc(var(--header-h, 90px) + 16px)}
    .gpu-dedicated-disclosure{border:1px solid var(--line);border-radius:14px;background:var(--surface)}
    .gpu-dedicated-toggle{display:flex;align-items:center;justify-content:space-between;gap:16px;padding:16px 18px;cursor:pointer;list-style:none;border-radius:14px}
    .gpu-dedicated-toggle::-webkit-details-marker{display:none}
    .gpu-dedicated-toggle::marker{content:""}
    .gpu-dedicated-toggle:focus-visible{outline:2px solid var(--cyan);outline-offset:3px}
    .gpu-dedicated-toggle-copy{display:grid;gap:4px;min-width:0}
    .gpu-dedicated-toggle-title{font-size:16px;line-height:1.6;font-weight:600;color:var(--text)}
    .gpu-dedicated-toggle-teaser{font-size:14px;line-height:1.85;color:var(--muted)}
    .gpu-dedicated-toggle-action{display:flex;align-items:center;gap:9px;flex-shrink:0;font-size:14px;font-weight:500;color:var(--cyan)}
    .gpu-dedicated-toggle-action svg{width:17px;height:17px;flex:none}
    .gpu-dedicated-toggle-close,.gpu-dedicated-disclosure[open]>.gpu-dedicated-toggle .gpu-dedicated-toggle-open{display:none}
    .gpu-dedicated-disclosure[open]>.gpu-dedicated-toggle .gpu-dedicated-toggle-close{display:inline}
    .gpu-dedicated-disclosure[open]>.gpu-dedicated-toggle svg{transform:rotate(180deg)}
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
    @media(max-width:680px){
      .gpu-dedicated-toggle{align-items:flex-start;flex-direction:column;gap:10px;padding:14px}
      .gpu-dedicated-toggle-action{flex-shrink:1}
      .gpu-dedicated-body{padding:14px}
      .gpu-dedicated-compare{grid-template-columns:minmax(0,1fr)}
    }
  </style>
  <details class="gpu-dedicated-disclosure" data-dedicated-gpu-disclosure>
    <summary class="gpu-dedicated-toggle">
      <span class="gpu-dedicated-toggle-copy">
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
          <span class="gpu-dedicated-count" dir="ltr" role="img"
            aria-label="{{ str_replace(':count', (string) $card['count'], lc([
                'fa' => 'تعداد کارت‌های گرافیک: :count',
                'en' => 'Number of GPUs: :count',
                'tr' => 'GPU sayısı: :count',
                'ru' => 'Количество видеокарт: :count',
                'az' => 'Videokartların sayı: :count',
                'fr' => 'Nombre de GPU : :count',
                'ar' => 'عدد وحدات معالجة الرسومات: :count',
            ])) }}">{{ $card['count'] }} × GPU</span>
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
                <div class="gpu-dedicated-price"><bdi>{{ $offer['monthly'] }}</bdi></div>
                <span class="gpu-dedicated-pending">{{ __('dedicated_gpu.monthly') }}</span>
                <div class="gpu-dedicated-sub"><span>{{ __('dedicated_gpu.setup') }}</span><b><bdi>{{ $offer['setup'] }}</bdi></b></div>
                <div class="gpu-dedicated-sub"><span>{{ __('dedicated_gpu.first') }}</span><b><bdi>{{ $offer['first'] }}</bdi></b></div>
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
