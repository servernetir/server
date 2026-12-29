@php
  $birthdayCustomer = auth('customer')->user();
  $birthdayReward = $birthdayCustomer ? app(\App\Services\Birthday\BirthdayProgram::class)->current($birthdayCustomer) : null;
@endphp
@if($birthdayReward)
@php
  $birthdayExample = app(\App\Services\Birthday\BirthdayCosts::class)->example();
  $birthdayQuote = $birthdayExample ? app(\App\Services\Birthday\BirthdayCatalog::class)->cloud($birthdayExample, $birthdayCustomer) : null;
@endphp
<aside class="birthday-notice" data-birthday-notice="{{ $birthdayReward->id }}" role="status" aria-labelledby="birthday-title">
  <span class="birthday-notice-icon" aria-hidden="true">🎂</span>
  <div class="birthday-notice-body">
    <h2 id="birthday-title">{{ __('birthday.title', ['name' => app(\App\Services\Birthday\BirthdayProgram::class)->firstName($birthdayCustomer)]) }}</h2>
    <p>{{ __('birthday.notice') }}</p>
    <small>{{ __('birthday.valid_until') }}
      <time datetime="{{ $birthdayReward->expires_at->toIso8601String() }}">{{ blog_date($birthdayReward->expires_at->copy()->setTimezone('Asia/Tehran')->toDateString()) }} · {{ $birthdayReward->expires_at->copy()->setTimezone('Asia/Tehran')->format('H:i') }}</time>
      <bdi dir="ltr" data-birthday-seconds="{{ max(0, $birthdayReward->expires_at->timestamp - now()->timestamp) }}"></bdi>
    </small>
    @if($birthdayQuote)
    <div class="birthday-price">
      <span>{{ $birthdayExample->public_name }} · {{ \App\Models\Service::labelFor('monthly') }}</span>
      <s>{{ invoice_money($birthdayQuote['regular'], 'IRT') }}</s>
      <strong>{{ invoice_money($birthdayQuote['price'], 'IRT') }}</strong>
      <small>{{ __('birthday.tax_separate') }}</small>
    </div>
    @endif
  </div>
  <a class="pnl-btn" href="{{ $birthdayQuote ? lroute('account.cloud.store', ['plan' => $birthdayExample->slug, 'location' => $birthdayExample->location_code]) : lroute('account.store') }}">{{ __('birthday.shop') }}</a>
</aside>
<script defer src="{{ asset_ver('assets/js/birthday-clock.js') }}"></script>
@endif
