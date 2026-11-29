@php $pushOffer = ($pushMode ?? 'settings') === 'offer'; @endphp
<section class="sn-push-card pnl-sec" data-browser-push data-mode="{{ $pushOffer ? 'offer' : 'settings' }}"
         data-status-url="{{ lroute('account.browser-push.status') }}"
         data-subscribe-url="{{ lroute('account.browser-push.subscribe') }}"
         data-disable-url="{{ lroute('account.browser-push.disable') }}"
         data-disable-all-url="{{ lroute('account.browser-push.disable-all') }}"
         data-public-key="{{ config('browser-push.public_key') }}"
         data-csrf="{{ csrf_token() }}"
         data-confirm-all="{{ __('browser-push.confirm_all') }}"
         data-recovery="{{ __('browser-push.recovery') }}"
         @if($pushOffer) hidden @endif>
  <div class="sn-push-main">
    <div class="sn-push-icon" aria-hidden="true">
      <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round">
        <path d="M18 8a6 6 0 0 0-12 0c0 7-3 7-3 9h18c0-2-3-2-3-9M10 21h4"/>
      </svg><i></i>
    </div>
    <div class="sn-push-copy">
      <p class="sn-push-eyebrow">SERVERNET · {{ __('browser-push.channel') }}</p>
      <h2>{{ $pushOffer ? __('browser-push.offer_title') : __('browser-push.settings_title') }}</h2>
      <p>{{ __('browser-push.description') }}</p>
      <p class="sn-push-state" role="status" aria-live="polite">
        <span data-push-state="loading" @if($pushOffer) hidden @endif>{{ __('browser-push.loading') }}</span>
        <span data-push-state="inactive" hidden>{{ __('browser-push.inactive') }}</span>
        <span data-push-state="active" hidden>{{ __('browser-push.active') }}</span>
        <span data-push-state="blocked" hidden>{{ __('browser-push.blocked') }}</span>
        <span data-push-state="ios" hidden>{{ __('browser-push.ios') }}</span>
        <span data-push-state="unsupported" hidden>{{ __('browser-push.unsupported') }}</span>
        <span data-push-state="busy" hidden>{{ __('browser-push.busy') }}</span>
        <span data-push-state="error" hidden>{{ __('browser-push.error') }}</span>
        <span data-push-state="conflict" hidden>{{ __('browser-push.recovery') }}</span>
        <span data-push-state="limit" hidden>{{ __('browser-push.limit') }}</span>
        <span data-push-state="test" hidden>{{ __('browser-push.test_shown') }}</span>
      </p>
      @unless($pushOffer)
        <p class="sn-push-count" hidden data-push-device-count>{{ __('browser-push.devices') }}: <b dir="ltr"></b></p>
      @endunless
    </div>
  </div>
  <div class="sn-push-actions">
    <button type="button" class="pnl-btn primary" data-push-enable hidden>{{ __('browser-push.enable') }}</button>
    <button type="button" class="pnl-btn" data-push-reset hidden>{{ __('browser-push.reset') }}</button>
    @if($pushOffer)
      <button type="button" class="pnl-btn" data-push-later>{{ __('browser-push.later') }}</button>
      <a class="sn-push-settings-link" href="{{ lroute('account.notifications') }}">{{ __('browser-push.settings') }}</a>
    @else
      <button type="button" class="pnl-btn" data-push-test hidden
              data-test-title="{{ __('browser-push.test_title') }}" data-test-body="{{ __('browser-push.test_body') }}">{{ __('browser-push.test') }}</button>
      <button type="button" class="pnl-btn" data-push-disable hidden>{{ __('browser-push.disable') }}</button>
      <button type="button" class="pnl-btn" data-push-disable-all hidden>{{ __('browser-push.disable_all') }}</button>
    @endif
  </div>
  <p class="sn-push-privacy">{{ __('browser-push.privacy') }}</p>
  <noscript><p>{{ __('browser-push.unsupported') }}</p></noscript>
</section>
@once
<script src="{{ asset_ver('assets/js/browser-push.js') }}" defer></script>
@endonce
