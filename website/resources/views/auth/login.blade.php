@extends('auth.shell')
@section('title', $loginLanguage->text('ui.auth_login_title').' — ServerNet')

@section('heading', $loginLanguage->text('ui.auth_login_title'))
@section('sub', $loginLanguage->text('ui.auth_login_sub'))

@section('form')
@include('auth.google-button')
<form method="POST" action="{{ lroute('login.start', $loginLanguage->parameters()) }}" class="auth-f" id="lf">
  @csrf
  <input type="hidden" name="method" id="lmethod" value="{{ old('method', 'mobile') }}">

  {{-- یک فیلد که بین موبایل و ایمیل جابه‌جا می‌شود — نامش همیشه identifier --}}
  <div class="auth-field">
    <label for="identifier" id="lid-label">{{ old('method') === 'email' ? $loginLanguage->text('ui.auth_email') : $loginLanguage->text('ui.auth_mobile') }}</label>
    <input type="{{ old('method') === 'email' ? 'email' : 'tel' }}" id="identifier" name="identifier" dir="ltr"
           inputmode="{{ old('method') === 'email' ? 'email' : ($loginLanguage->isPreview() ? 'tel' : 'numeric') }}"
           autocomplete="{{ old('method') === 'email' ? 'email' : 'tel' }}"
           placeholder="{{ old('method') === 'email' ? 'you@example.com' : $loginLanguage->text('ui.auth_mobile_ph') }}"
           value="{{ old('identifier') }}" required autofocus>
  </div>

  <button type="submit" class="auth-btn"><span class="spin"></span><span>{{ $loginLanguage->text('ui.auth_login_send_code') }}</span></button>

  <button type="button" class="auth-ghost" id="toggle" style="margin-top:4px">
    {{ old('method') === 'email' ? $loginLanguage->text('ui.auth_login_via_mobile') : $loginLanguage->text('ui.auth_login_via_email') }}
  </button>
</form>

<script>
(function () {
  var method = document.getElementById('lmethod'),
      input = document.getElementById('identifier'),
      label = document.getElementById('lid-label'),
      toggle = document.getElementById('toggle'),
      form = document.getElementById('lf');

  var T = {
    mobileLabel: @json($loginLanguage->text('ui.auth_mobile')),
    emailLabel:  @json($loginLanguage->text('ui.auth_email')),
    mobilePh:    @json($loginLanguage->text('ui.auth_mobile_ph')),
    viaEmail:    @json($loginLanguage->text('ui.auth_login_via_email')),
    viaMobile:   @json($loginLanguage->text('ui.auth_login_via_mobile')),
    mobileMode:  @json($loginLanguage->isPreview() ? 'tel' : 'numeric')
  };

  function apply() {
    var isEmail = method.value === 'email';
    input.type = isEmail ? 'email' : 'tel';
    input.inputMode = isEmail ? 'email' : T.mobileMode;
    input.autocomplete = isEmail ? 'email' : 'tel';
    input.placeholder = isEmail ? 'you@example.com' : T.mobilePh;
    label.textContent = isEmail ? T.emailLabel : T.mobileLabel;
    toggle.textContent = isEmail ? T.viaMobile : T.viaEmail;
    input.focus();
  }

  toggle.addEventListener('click', function () {
    method.value = method.value === 'email' ? 'mobile' : 'email';
    input.value = '';
    apply();
  });

  form.addEventListener('submit', function () {
    var b = this.querySelector('.auth-btn');
    b.classList.add('busy'); b.disabled = true;
  });
})();
</script>
@endsection

@section('assure')
  <div>
    <svg class="icon"><use href="#i-lock"/></svg>
    <span>{!! $loginLanguage->text('ui.auth_code_nostore') !!}</span>
  </div>
  <div>
    <svg class="icon"><use href="#i-shield"/></svg>
    <span>{!! $loginLanguage->text('ui.auth_secure') !!}</span>
  </div>
@endsection

@section('aside')
  @php
    $registrationParams = $loginLanguage->parameters('registration');
  @endphp
  {{ $loginLanguage->text('ui.auth_no_account') }}
  <a href="{{ lroute('register', $registrationParams) }}" @if($loginLanguage->isPreview()) hreflang="{{ $registrationParams['display'] ?? 'en' }}" @endif>{{ $loginLanguage->text('ui.auth_do_register') }}</a>
  @if($loginLanguage->isPreview() && $registrationParams === [])<br><small>{{ $loginLanguage->text('customer-login.english_signup') }}</small>@endif
@endsection
