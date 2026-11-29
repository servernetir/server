@php
  $birthdayCustomer = auth('customer')->user();
  $birthdayReward = $birthdayCustomer ? app(\App\Services\Birthday\BirthdayProgram::class)->current($birthdayCustomer) : null;
@endphp
@if($birthdayReward)
@php
  $birthdayDisplayLocale = ($dashboardLanguage ?? null)?->locale;
  $birthdayText = fn (string $key, array $params = []) => __('birthday.'.$key, $params, $birthdayDisplayLocale);
@endphp
<aside class="birthday-notice" data-birthday-notice="{{ $birthdayReward->id }}" role="status" aria-labelledby="birthday-title">
  <span class="birthday-notice-icon" aria-hidden="true">🎂</span>
  <div class="birthday-notice-body">
    <h2 id="birthday-title">{{ $birthdayText('title', ['name' => app(\App\Services\Birthday\BirthdayProgram::class)->firstName($birthdayCustomer, $birthdayDisplayLocale)]) }}</h2>
    <p>{{ $birthdayText('notice') }}</p>
    <small>{{ $birthdayText('valid_until') }}
      <time datetime="{{ $birthdayReward->expires_at->toIso8601String() }}">{{ blog_date($birthdayReward->expires_at->copy()->setTimezone('Asia/Tehran')->toDateString()) }} · {{ $birthdayReward->expires_at->copy()->setTimezone('Asia/Tehran')->format('H:i') }}</time>
    </small>
  </div>
  <a class="pnl-btn" href="{{ lroute('account.store') }}">{{ $birthdayText('shop') }}</a>
</aside>
@endif
