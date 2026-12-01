<section id="gpu-dedicated" class="gpu-dedicated" aria-labelledby="gpu-dedicated-title">
  <style>
    .gpu-dedicated{margin:52px 0 0;scroll-margin-top:calc(var(--header-h, 90px) + 16px)}
    .gpu-dedicated-head{padding:24px 26px;border:1px solid var(--line);border-radius:20px 20px 0 0;background:linear-gradient(135deg,rgba(34,211,238,.10),transparent)}
    .gpu-dedicated-head h2{font-size:clamp(23px,3vw,32px);margin:5px 0 9px}
    .gpu-dedicated-head p,.gpu-dedicated-note{font-size:14px;line-height:1.9;color:var(--muted);margin:0}
    .gpu-dedicated-kicker{color:var(--cyan);font-weight:700;letter-spacing:.02em;font-size:13px}
    .gpu-dedicated-grid{display:grid;grid-template-columns:repeat(auto-fit,minmax(min(100%, 300px),1fr));gap:16px;margin-top:16px}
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
  </style>
  <div class="gpu-dedicated-head">
    <span class="gpu-dedicated-kicker">{{ __('dedicated_gpu.kicker') }} · NVIDIA Blackwell</span>
    <h2 id="gpu-dedicated-title">{{ __('dedicated_gpu.title') }}</h2>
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
</section>
