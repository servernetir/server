@php
    [$moreRoute, $moreLabel] = match ($orderKind) {
        'vps', 'n8n' => ['vps.hourly', 'hourly'],
        'gpu' => ['ai.home', 'ai'],
        'ai' => ['gpu', 'gpu'],
        default => ['cloud.index', 'cloud'],
    };
@endphp
<section class="sn-order-checks" id="order-requirements" aria-labelledby="sn-order-question">
  <div>
    <h2 id="sn-order-question">{{ __('order-checks.'.$orderKind.'_q', ['product' => $orderProduct ?? '']) }}</h2>
    <p>{{ __('order-checks.'.$orderKind.'_a') }}</p>
    <div class="sn-order-links">
      <a href="{{ lroute('contact') }}">{{ __('order-checks.contact') }}</a>
      <a href="{{ lroute($moreRoute) }}">{{ __('order-checks.'.$moreLabel) }}</a>
      @if(in_array($orderKind, ['vps', 'hourly', 'gpu', 'n8n'], true) && ($identityGuide = \App\Http\Controllers\VpsIdentityGuideController::link()))
        <a href="{{ $identityGuide }}" data-id-guide-link>{{ __('vps-identity.link') }}</a>
      @endif
    </div>
  </div>
  <div class="sn-order-info">
    <h3>{{ __('order-checks.signup') }}</h3>
    <p>{{ __('order-checks.details') }}</p>
    <h3>{{ __('order-checks.pay') }}</h3>
    <p>{{ __('order-checks.method') }}</p>
  </div>
</section>
<style>
.sn-order-checks{display:grid;grid-template-columns:minmax(0,1.15fr) minmax(0,1fr);align-items:center;gap:clamp(20px,3vw,42px);width:min(1080px,94%);box-sizing:border-box;margin:36px auto;padding:clamp(18px,3vw,34px);border:1px solid var(--line);border-radius:18px;background:var(--surface);text-align:start;overflow-wrap:anywhere;scroll-margin-block-start:110px}
.sn-order-checks h2,.sn-order-checks h3{margin:0;text-align:start;line-height:1.55;font-weight:700}
.sn-order-checks h2{font-size:clamp(19px,2vw,24px)}
.sn-order-checks h3{font-size:15px}
.sn-order-checks p{margin:7px 0 0;font-size:15px;line-height:1.85}
.sn-order-checks .sn-order-info{padding-inline-start:clamp(20px,3vw,34px);border-inline-start:1px solid var(--line)}
.sn-order-checks .sn-order-info p{font-size:14px}
.sn-order-checks p+h3{margin-block-start:16px}
.sn-order-links{display:flex;flex-wrap:wrap;gap:0 22px;margin-top:12px}
.sn-order-links a{display:inline-flex;align-items:center;min-height:44px;font-size:14px;font-weight:600;line-height:1.6;color:var(--cyan);text-decoration:underline;text-underline-offset:4px}
.sn-order-links a:focus-visible{outline:2px solid currentColor;outline-offset:3px}
@media(max-width:760px){.sn-order-checks{grid-template-columns:minmax(0,1fr);gap:14px}.sn-order-checks .sn-order-info{border-inline-start:0;padding-inline-start:0;border-top:1px solid var(--line);padding-top:16px}}
</style>
