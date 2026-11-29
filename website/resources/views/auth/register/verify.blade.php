@extends('auth.shell')
@section('title', $registrationLanguage->text('ui.auth_code_title').' — ServerNet')

@section('heading', $registrationLanguage->text('ui.auth_code_title'))
@section('sub')
  {!! $registrationLanguage->text('ui.auth_code_sub', ['dest' => '<b dir="ltr">'.e($masked).'</b>']) !!}
@endsection

@section('form')
@if(session('reg_notice'))
  <div style="margin-bottom:14px;padding:11px 14px;border-radius:11px;background:rgba(52,211,153,.08);border:1px solid rgba(52,211,153,.3);color:#2fae7d;font-size:13px;line-height:1.9">{{ session('reg_notice') }}</div>
@endif
<form method="POST" action="{{ lroute('register.verify', $registrationLanguage->parameters()) }}" class="auth-f" id="otp-form">
  @csrf
  <input type="hidden" name="code" id="code">

  <div class="auth-field">
    <label for="d1" class="visually-hidden">{{ $registrationLanguage->text('ui.auth_code') }}</label>
    {{-- شش خانهٔ جدا: خواندن و تصحیح یک رقم اشتباه ساده‌تر از یک فیلد بلند است --}}
    <div class="otp" id="otp" dir="ltr">
      @for($i = 1; $i <= 6; $i++)
        <input type="text" id="d{{ $i }}" inputmode="numeric" maxlength="1"
               autocomplete="{{ $i === 1 ? 'one-time-code' : 'off' }}"
               aria-label="{{ $registrationLanguage->text('ui.auth_code_digit', ['n' => fa_num($i)]) }}"
               {{ $i === 1 ? 'autofocus' : '' }}>
      @endfor
    </div>
    <small style="text-align:center">{{ $registrationLanguage->text($registrationLanguage->isPreview() && !empty($reg['sandbox']) ? 'customer-registration.sandbox_code' : 'ui.auth_code_ttl') }}</small>
  </div>

  <button type="submit" class="auth-btn"><span class="spin"></span><span>{{ $registrationLanguage->text('ui.auth_code_submit') }}</span></button>
</form>

<div class="auth-row">
  <form method="POST" action="{{ lroute('register.resend', $registrationLanguage->parameters()) }}">
    @csrf
    <button type="submit" class="auth-ghost" id="resend" disabled>
      {{ $registrationLanguage->text('ui.auth_resend') }} <span id="cd">({{ fa_num(60) }})</span>
    </button>
  </form>
  <a class="auth-ghost" href="{{ lroute('register', $registrationLanguage->parameters()) }}">
    {{ ($reg['channel'] ?? '') === 'sms' ? $registrationLanguage->text('ui.auth_change_mobile') : $registrationLanguage->text('ui.auth_change_email') }}
  </a>
</div>

{{-- منطقِ مشترک با صفحهٔ ورود — همان باگِ پرکردنِ خودکارِ iOS این‌جا هم بود.
     رفعِ یک‌جا در `public/assets/js/otp-input.js`، با تستِ node. --}}
<script src="{{ asset_ver('assets/js/otp-input.js') }}" defer></script>
@endsection

@section('assure')
  @unless($registrationLanguage->isPreview() && !empty($reg['sandbox']))
  <div>
    <svg class="icon"><use href="#i-lock"/></svg>
    <span>{!! $registrationLanguage->text('ui.auth_code_nostore') !!}</span>
  </div>
  <div>
    <svg class="icon"><use href="#i-clock"/></svg>
    <span>{!! $registrationLanguage->text('ui.auth_code_once') !!}</span>
  </div>
  @endunless
@endsection
