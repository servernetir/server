@php
  $vpsOffer = in_array($purchaseKind, ['vps', 'hourly'], true);
  $cryptoDestination = $vpsOffer
      ? (\App\Http\Controllers\CryptoVpsController::alternates()[app()->getLocale()] ?? null)
      : null;
@endphp
<div class="sn-purchase-note" data-purchase="{{ $purchaseKind }}">
  <svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" aria-hidden="true"><path d="M12 2 3 6v6q0 6 9 10 9-4 9-10V6Z"/><path d="m8 12 3 3 5-6"/></svg>
  <div>
    @if($purchaseKind === 'python')
      @if(!empty($pythonMonthly))
        <strong data-monthly-base>{{ __('hosting-quote.monthly', ['price' => $pythonMonthly]) }}</strong>
      @endif
      <div>{{ __('hosting-quote.lead') }}</div>
    @else
      <strong>{{ __('crypto-vps.'.$purchaseKind.'_short') }}</strong>
    @endif
    <div>
      <a href="#order-requirements">{{ __('crypto-vps.checks') }}</a>
      @if($purchaseKind === 'python')
        <a href="#python-fit">{{ lc([
    'fa' => "کدام سرویس مناسب من است؟",
    'en' => "Which service fits my app?",
    'tr' => "Uygulamama hangi hizmet uygun?",
    'ru' => "Какой сервис подойдёт приложению?",
    'az' => "Tətbiqimə hansı xidmət uyğundur?",
    'ar' => "أي خدمة تناسب تطبيقي؟",
    'fr' => "Quel service pour mon application ?",
]) }}</a>
      @endif
      @if($cryptoDestination)
        <a href="{{ $cryptoDestination }}">{{ __('crypto-vps.buy') }}</a>
      @else
        <a href="{{ $purchaseKind === 'gpu' ? '#gpu-configure' : '#pricing' }}">{{ __('crypto-vps.plans') }}</a>
      @endif
    </div>
  </div>
</div>
@push('head')
<style>
.sn-purchase-note{display:inline-flex;align-items:flex-start;gap:12px;max-width:100%;margin-block-start:18px;padding:13px 16px;text-align:start;box-sizing:border-box;border:1px solid var(--line);border-inline-start:3px solid #21b7a3;border-radius:14px;background:var(--surface);font-size:14px;line-height:1.55;overflow-wrap:anywhere}
.sn-purchase-note svg{flex:none;color:#21b7a3}.sn-purchase-note strong{font-weight:600}.sn-purchase-note>div>div{display:flex;flex-wrap:wrap;column-gap:18px;margin-block-start:3px}
.sn-purchase-note a{display:inline-flex;align-items:center;color:inherit;text-decoration:underline;text-underline-offset:4px;min-height:32px;font-weight:600}
.sn-purchase-note a:focus-visible{outline:2px solid currentColor;outline-offset:3px}
@media(max-width:600px){.sn-purchase-note{padding:10px 12px;gap:8px;font-size:13px}.sn-purchase-note a{min-height:42px}}
</style>
@endpush
