@extends('auth.shell')
@section('title', $registrationLanguage->text('ui.auth_reg_title').' — ServerNet')

@section('heading', $registrationLanguage->text('ui.auth_reg_title'))
@section('sub', $registrationLanguage->text('ui.auth_reg_sub'))

@section('form')
@include('auth.google-button', ['phoneImport' => !$iranian && config('google-auth.phone_enabled')])
@if(session('reg_notice'))
  <div style="margin-bottom:14px;padding:11px 14px;border-radius:11px;background:rgba(34,211,238,.08);border:1px solid rgba(34,211,238,.28);color:#22a5bd;font-size:13px;line-height:1.9">{{ session('reg_notice') }}</div>
@endif
<form method="POST" action="{{ lroute('register.start', $registrationLanguage->parameters()) }}" class="auth-f" novalidate>
  @csrf

  <div class="auth-field">
    <label id="lbl-type">{{ $registrationLanguage->text('ui.auth_acct_type') }}</label>
    <div class="auth-pick" role="radiogroup" aria-labelledby="lbl-type">
      <input type="radio" name="type" id="t-ind" value="individual" {{ old('type', 'individual') === 'individual' ? 'checked' : '' }}>
      <label for="t-ind"><b>{{ $registrationLanguage->text('ui.auth_individual') }}</b><span>{{ $registrationLanguage->text('ui.auth_individual_d') }}</span></label>

      <input type="radio" name="type" id="t-co" value="company" {{ old('type') === 'company' ? 'checked' : '' }}>
      <label for="t-co"><b>{{ $registrationLanguage->text('ui.auth_company') }}</b><span>{{ $registrationLanguage->text('ui.auth_company_d') }}</span></label>
    </div>
  </div>

  @unless($iranian)
  <div class="auth-field">
    <label for="first_name">{{ $registrationLanguage->text('ui.auth_first_name') }}</label>
    <input type="text" id="first_name" name="first_name" autocomplete="given-name"
           maxlength="100" value="{{ old('first_name') }}" required>
  </div>
  <div class="auth-field">
    <label for="last_name">{{ $registrationLanguage->text('ui.auth_last_name') }}</label>
    <input type="text" id="last_name" name="last_name" autocomplete="family-name"
           maxlength="100" value="{{ old('last_name') }}" required>
  </div>
  @endunless

  @if($iranian)
  <div class="auth-field" data-check="mobile">
    <label for="phone">{{ $registrationLanguage->text('ui.auth_mobile') }}</label>
    <input type="tel" id="phone" name="phone" dir="ltr" inputmode="numeric"
           autocomplete="tel" placeholder="{{ $registrationLanguage->text('ui.auth_mobile_ph') }}" value="{{ old('phone') }}"
           required aria-describedby="hint-phone">
    <span class="msg">{{ $registrationLanguage->text('ui.auth_mobile_bad') }}</span>
    <small id="hint-phone">{{ $registrationLanguage->text('ui.auth_mobile_hint') }}</small>
  </div>
  @else
  <div class="auth-field">
    <label for="phone">{{ $registrationLanguage->text('ui.auth_mobile') }}</label>
    <input type="tel" id="phone" name="phone" dir="ltr" inputmode="tel"
           autocomplete="tel" placeholder="{{ $registrationLanguage->isPreview() ? $registrationLanguage->text('ui.auth_mobile_ph') : '+90 5xx xxx xx xx' }}" value="{{ old('phone', session('google_registration.phone')) }}"
           required aria-describedby="hint-phone">
    <small id="hint-phone">{{ $registrationLanguage->text('ui.auth_mobile_intl_hint') }}</small>
    @if(session('google_registration') && config('google-auth.phone_enabled'))
      <a href="{{ lroute('google.phone', $registrationLanguage->parameters()) }}" style="display:block;margin-top:8px">{{ $registrationLanguage->text('google.phone_import') }}</a>
      <small>{{ $registrationLanguage->text('google.phone_note') }}</small>
    @endif
  </div>
  @endif

  <div class="auth-field" data-check="email">
    <label for="email">{{ $registrationLanguage->text('ui.auth_email') }}</label>
    <input type="email" id="email" name="email" dir="ltr"
           autocomplete="email" placeholder="you@example.com" value="{{ session('google_registration.email', old('email')) }}" {{ session('google_registration') ? 'readonly' : '' }}
           required aria-describedby="hint-email">
    <span class="msg">{{ $registrationLanguage->text('ui.auth_email_bad') }}</span>
    <small id="hint-email">{{ $registrationLanguage->text('ui.auth_email_hint') }}</small>
  </div>

  @php
      $englishDoc = $registrationLanguage->isPreview() ? ' hreflang="en"' : '';
      $registrationTermsLink = '<a href="'.e($registrationLanguage->legalUrl('terms')).'"'.$englishDoc.' target="_blank" rel="noopener">'.e($registrationLanguage->text('auth_notice.terms')).'</a>';
      $registrationTermsNotice = $registrationLanguage->text('auth_notice.registration_terms', ['terms' => $registrationTermsLink]);
  @endphp
  <p class="auth-legal-notice" style="font-size:13px;line-height:1.9">{!! $registrationTermsNotice !!}</p>
  @if($registrationLanguage->isPreview())
    <p class="auth-legal-notice">{{ $registrationLanguage->text('customer-registration.legal_english') }}</p>
  @endif
  <button type="submit" class="auth-btn"><span class="spin"></span><span>{{ session('google_registration') && !$iranian ? $registrationLanguage->text('google.continue_registration') : $registrationLanguage->text('ui.auth_send_code') }}</span></button>
</form>
@endsection

@section('assure')
  <div>
    <svg class="icon"><use href="#i-shield"/></svg>
    <span>{!! $registrationLanguage->text('ui.auth_secure') !!}</span>
  </div>
  <div>
    <svg class="icon"><use href="#i-mail"/></svg>
    <span>{!! $registrationLanguage->text('ui.auth_email_private') !!}</span>
  </div>
@endsection

@section('aside')
  {{ $registrationLanguage->text('ui.auth_have_account') }} <a href="{{ lroute('login', $registrationLanguage->parameters('login')) }}">{{ $registrationLanguage->text('ui.auth_do_login') }}</a>
@endsection
