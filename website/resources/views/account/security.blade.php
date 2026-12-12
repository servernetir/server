@extends('panel.layout')
@section('title', __('ui.sec_h').' — ServerNet')

@section('panel')

@include('account.partials.profile-heading', ['profileTab' => 'security'])
<div class="cw-security-stack">

@if(session('ok'))
  <div class="pnl-sec" style="border-color:var(--ok-line)">
    <div class="pnl-sec-b" style="color:var(--ok);font-size:13.5px;line-height:2">{{ \App\Support\PanelText::text(session('ok')) }}</div>
  </div>
@endif
@if($errors->any())
  <div class="pnl-sec" style="border-color:var(--danger-line)">
    <div class="pnl-sec-b" style="color:var(--danger);font-size:13.5px;line-height:2">
      @foreach($errors->all() as $e)<div>{{ \App\Support\PanelText::text($e) }}</div>@endforeach
    </div>
  </div>
@endif

{{-- ══ رمز عبور ══ --}}
<section class="pnl-sec" id="sec-pw">
  <div class="pnl-sec-h"><h2>{{ __('ui.sec_pw_h') }}</h2></div>
  <div class="pnl-sec-b">
    <p class="sec-note">{{ __('ui.sec_pw_note') }}</p>

    @if($pwReady)
      <form method="POST" action="{{ lroute('account.security.pw') }}" class="sec-form">
        @csrf
        <label>{{ __('ui.sec_pw_code') }}
          <input type="text" name="code" dir="ltr" inputmode="numeric" required autocomplete="one-time-code" placeholder="{{ __('ui.auth_code') }}">
        </label>
        <label>{{ __('ui.sec_pw_new') }}
          <input type="password" name="password" required minlength="8" placeholder="{{ __('ui.sec_min8') }}">
        </label>
        <label>{{ __('ui.sec_pw_repeat') }}
          <input type="password" name="password_confirmation" required>
        </label>
        <button class="pnl-btn primary" style="justify-content:center">{{ __('ui.sec_pw_submit') }}</button>
      </form>
    @else
      <form method="POST" action="{{ lroute('account.security.pw.start') }}">
        @csrf
        <p class="sec-note" style="margin-bottom:12px">{{ __('ui.sec_pw_sent', ['dest' => $customer->phone ? __('ui.sec_dest_mobile') : __('ui.sec_dest_email')]) }}</p>
        <button class="pnl-btn primary" style="justify-content:center">{{ $hasPassword ? __('ui.sec_pw_change') : __('ui.sec_pw_set') }}</button>
      </form>
    @endif
  </div>
</section>

{{-- ══ ورود دومرحله‌ای با اپلیکیشن ══ --}}
<section class="pnl-sec" id="sec-2fa">
  <div class="pnl-sec-h">
    <h2>{{ __('ui.tfa_h') }}</h2>
    <span class="sec-badge {{ $customer->hasTwoFactor() ? 'allow' : 'deny' }}">
      {{ $customer->hasTwoFactor() ? __('ui.tfa_state_on') : ($customer->twoFactorPending() ? __('ui.tfa_state_setup') : __('ui.tfa_state_off')) }}
    </span>
  </div>
  <div class="pnl-sec-b">
    <p class="sec-note">{{ __('ui.tfa_sub') }}</p>
    <p class="sec-note">{{ __('ui.tfa_apps') }}</p>

    {{-- کدهای بازیابی — فقط همین یک بار، درست بعد از ساخته‌شدن --}}
    @if(session('tfa_recovery'))
      <div class="sec-newtok">
        <b>{{ __('ui.tfa_recovery_h') }} — {{ __('ui.tfa_recovery_save') }}</b>
        <div class="tfa-codes">
          @foreach(session('tfa_recovery') as $rc)<code dir="ltr" class="copyable">{{ $rc }}</code>@endforeach
        </div>
        <small class="sec-note" style="margin:0">{{ __('ui.tfa_recovery_note') }}</small>
      </div>
    @endif

    @if($customer->twoFactorPending())
      {{-- حالت ۲: راز ساخته شده، منتظر تأیید --}}
      <div class="tfa-setup">
        <div class="tfa-qr">{!! $tfaQr !!}</div>
        <div class="tfa-setup-t">
          <p class="sec-note">{{ __('ui.tfa_scan') }}</p>
          <p class="sec-note" style="margin-top:10px">{{ __('ui.tfa_manual') }}</p>
          <code dir="ltr" class="tfa-secret copyable">{{ \App\Services\Security\Totp::formatSecret($tfaSecret) }}</code>

          <form method="POST" action="{{ lroute('account.security.2fa.confirm') }}" class="sec-form">
            @csrf
            <label>{{ __('ui.tfa_code') }}
              <input type="text" name="code" dir="ltr" inputmode="numeric" maxlength="6"
                     required autocomplete="one-time-code" autofocus
                     style="text-align:center;letter-spacing:8px;font-weight:700">
            </label>
            <button class="pnl-btn primary" style="justify-content:center">{{ __('ui.tfa_confirm') }}</button>
          </form>

          <form method="POST" action="{{ lroute('account.security.2fa.cancel') }}" style="margin-top:10px">
            @csrf<button type="submit" class="tfa-link">{{ __('ui.tfa_cancel') }}</button>
          </form>
        </div>
      </div>

    @elseif($customer->hasTwoFactor())
      {{-- حالت ۳: روشن --}}
      <p class="sec-note">{{ __('ui.tfa_on_since', ['date' => blog_date($customer->two_factor_confirmed_at)]) }}</p>

      <div class="tfa-recovery">
        <b>{{ __('ui.tfa_recovery_h') }}</b>
        <p class="sec-note">{{ __('ui.tfa_recovery_left', ['count' => fa_num($tfaLeft)]) }} {{ __('ui.tfa_recovery_regen_note') }}</p>
        <form method="POST" action="{{ lroute('account.security.2fa.recovery') }}" class="sec-form sec-inline">
          @csrf
          <label>{{ __('ui.tfa_code') }}
            <input type="text" name="code" dir="ltr" maxlength="24" required autocomplete="one-time-code">
          </label>
          <button class="pnl-btn" style="justify-content:center">{{ __('ui.tfa_recovery_regen') }}</button>
        </form>
      </div>

      <div class="tfa-off">
        <p class="sec-note">{{ __('ui.tfa_disable_note') }}</p>
        <form method="POST" action="{{ lroute('account.security.2fa.disable') }}" class="sec-form sec-inline"
              data-confirm="{{ __('ui.tfa_disable') }}" data-confirm-danger>
          @csrf
          <label>{{ __('ui.tfa_code') }}
            <input type="text" name="code" dir="ltr" maxlength="24" required autocomplete="one-time-code">
          </label>
          <button class="sec-revoke" type="submit">{{ __('ui.tfa_disable') }}</button>
        </form>
      </div>

    @else
      {{-- حالت ۱: خاموش --}}
      <form method="POST" action="{{ lroute('account.security.2fa.start') }}" style="margin-top:14px">
        @csrf<button class="pnl-btn primary" style="justify-content:center">{{ __('ui.tfa_enable') }}</button>
      </form>
    @endif
  </div>
</section>

{{-- ══ محدودسازی IP ══ --}}
<section class="pnl-sec" id="sec-ip">
  <div class="pnl-sec-h"><h2>{{ __('ui.sec_ip_h') }}</h2></div>
  <div class="pnl-sec-b">
    <p class="sec-note">{{ __('ui.sec_ip_note') }} {{ __('ui.sec_ip_current') }}: <b dir="ltr">{{ $currentIp }}</b></p>

    <form method="POST" action="{{ lroute('account.security.ipmode') }}">
      @csrf
      <div class="sec-modes">
        @foreach(['off'=>[__('ui.sec_ip_off'),__('ui.sec_ip_off_d')],'warn'=>[__('ui.sec_ip_warnl'),__('ui.sec_ip_warn_d')],'enforce'=>[__('ui.sec_ip_enf'),__('ui.sec_ip_enf_d')]] as $m => $info)
          <label class="sec-mode-opt {{ $ipMode === $m ? 'on' : '' }}">
            <input type="radio" name="mode" value="{{ $m }}" {{ $ipMode === $m ? 'checked' : '' }} onchange="this.form.submit()">
            <b>{{ $info[0] }}</b><small>{{ $info[1] }}</small>
          </label>
        @endforeach
      </div>
    </form>

    @if($ipMode === 'enforce')
      <p class="sec-warn">⚠️ {{ __('ui.sec_ip_enf_warn', ['ip' => $currentIp]) }}</p>
    @endif

    @if($ipRules->isNotEmpty())
      <div class="sec-rules">
        @foreach($ipRules as $r)
          <div class="sec-rule">
            <span class="sec-badge {{ $r->action === 'deny' ? 'deny' : 'allow' }}">{{ $r->action === 'deny' ? __('ui.sec_deny') : __('ui.sec_allow') }}</span>
            <span dir="ltr" class="sec-cidr">{{ $r->cidr }}</span>
            @if($r->label)<span class="sec-lbl">{{ $r->label }}</span>@endif
            <form method="POST" action="{{ lroute('account.security.ip.delete', $r) }}" data-confirm="{{ __('ui.sec_ip_del') }}" data-confirm-danger style="margin-inline-start:auto;display:flex">
              @csrf<button type="submit" class="sec-x" title="{{ __('ui.sec_deny') }}"><svg class="icon"><use href="#i-x"/></svg></button>
            </form>
          </div>
        @endforeach
      </div>
    @else
      <p class="sec-note" style="margin-top:12px">{{ __('ui.sec_ip_none') }}</p>
    @endif

    <form method="POST" action="{{ lroute('account.security.ip') }}" class="sec-form sec-inline">
      @csrf
      <label>{{ __('ui.sec_ip_field') }}
        <input type="text" name="cidr" dir="ltr" placeholder="1.2.3.4 / 1.2.3.0/24" required>
      </label>
      <label>{{ __('ui.sec_type') }}
        <select name="action"><option value="allow">{{ __('ui.sec_allow_opt') }}</option><option value="deny">{{ __('ui.sec_deny_opt') }}</option></select>
      </label>
      <label>{{ __('ui.sec_label') }}
        <input type="text" name="label" placeholder="{{ __('ui.sec_label_ph') }}" maxlength="64">
      </label>
      <button class="pnl-btn" style="justify-content:center">{{ __('ui.sec_add') }}</button>
    </form>
  </div>
</section>

{{-- ══ پروژه‌های AI (M2) ══ --}}
<section class="pnl-sec" id="sec-ai">
  <div class="pnl-sec-h"><h2>{{ __('ui.sec_ai_h') }}</h2></div>
  <div class="pnl-sec-b">
    <p class="sec-note">{{ __('ai.budget_note') }}</p>

    @if($aiProjects->isNotEmpty())
      <div class="sec-tokens">
        @foreach($aiProjects as $pj)
          <div class="sec-token">
            <div class="sec-token-t">
              <b>{{ $pj->name }} <small class="sec-ai-slug" dir="ltr">{{ $pj->slug }}</small></b>
              <small>
                @if($pj->status === 'active')<span class="sec-chip ok">{{ __('ui.sec_ai_st_active') }}</span>
                @elseif($pj->status === 'disabled')<span class="sec-chip warn">{{ __('ui.sec_ai_st_disabled') }}</span>
                @else<span class="sec-chip">{{ __('ui.sec_ai_st_archived') }}</span>@endif
                @if($pj->budget_period === 'monthly')
                  <span class="sec-chip">{{ __('ui.sec_ai_budget_chip', ['budget' => fa_num(number_format((int) $pj->monthly_budget_irt))]) }}{{ $pj->budget_reset_day ? ' · '.__('ui.sec_ai_reset_chip', ['day' => fa_num($pj->budget_reset_day)]) : '' }}</span>
                @else
                  <span class="sec-chip">{{ __('ui.sec_ai_budget_none') }}</span>
                @endif
                <span class="sec-chip">{{ __('ui.sec_ai_keys_chip', ['n' => fa_num($pj->tokens()->usable()->count())]) }}</span>
              </small>
            </div>
            @if($pj->status !== 'archived')
              <form method="POST" action="{{ lroute('account.security.ai-project.update', $pj) }}" style="display:flex;gap:8px;margin-inline-start:auto">
                @csrf
                @if($pj->status === 'active')
                  <button type="submit" name="status" value="disabled" class="sec-link-btn">{{ __('ui.sec_ai_disable') }}</button>
                @else
                  <button type="submit" name="status" value="active" class="sec-link-btn">{{ __('ui.sec_ai_enable') }}</button>
                @endif
                <button type="submit" name="status" value="archived" class="sec-revoke">{{ __('ui.sec_ai_archive') }}</button>
              </form>
            @endif
          </div>
        @endforeach
      </div>
    @else
      <p class="sec-note" style="margin-top:12px">{{ __('ui.sec_ai_none') }}</p>
    @endif

    <form method="POST" action="{{ lroute('account.security.ai-project') }}" class="sec-form">
      @csrf
      <label>{{ __('ui.sec_ai_name') }}
        <input type="text" name="name" maxlength="120" required placeholder="{{ __('ui.sec_ai_name_ph') }}">
      </label>
      <label>{{ __('ui.sec_ai_slug') }}
        <input type="text" name="slug" dir="ltr" maxlength="120" placeholder="production-team">
        <small class="sec-note">{{ __('ui.sec_ai_slug_h') }}</small>
      </label>
      <label>{{ __('ui.sec_ai_budget') }}
        <input type="number" name="monthly_budget" min="1" class="ltr-num">
        <small class="sec-note">{{ __('ui.sec_ai_budget_h') }}</small>
      </label>
      <label>{{ __('ui.sec_ai_reset_day') }}
        <input type="number" name="budget_reset_day" min="1" max="28">
        <small class="sec-note">{{ __('ui.sec_ai_reset_day_h') }}</small>
      </label>
      <button class="pnl-btn" style="justify-content:center">{{ __('ui.sec_ai_create') }}</button>
    </form>
  </div>
</section>

{{-- ══ دسترسی API ══ --}}
<section class="pnl-sec" id="sec-api">
  <div class="pnl-sec-h"><h2>{{ __('ui.sec_api_h') }}</h2></div>
  <div class="pnl-sec-b">
    <p class="sec-note">{{ __('ui.sec_api_note') }}</p>
    @if(\Illuminate\Support\Facades\Route::has('account.api'))<p><a href="{{ lroute('account.api') }}">{{ __('customer-api.title') }}</a></p>@endif

    @if(session('new_token'))
      <div class="sec-newtok">
        <b>{{ __('ui.sec_api_new') }}</b>
        <code dir="ltr" class="copyable" title="{{ __('ui.sec_copied') }}">{{ session('new_token') }}</code>
      </div>
    @endif

    @if($apiTokens->isNotEmpty())
      <div class="sec-tokens">
        @foreach($apiTokens as $t)
          <div class="sec-token">
            <div class="sec-token-t">
              <b>{{ $t->name }}</b>
              <small>{{ __('ui.sec_api_created') }} {{ stime($t->created_at) }}@if($t->last_used_at) · {{ __('ui.sec_api_lastuse') }} {{ stime($t->last_used_at) }}@else · {{ __('ui.sec_api_neveruse') }} @endif</small>
              @php
                /* دسترسی‌ها و محافظ‌ها روی خودِ کارت — بی‌این، کاربر نمی‌داند
                   کدام توکن اجازهٔ خرج‌کردن دارد و کدام محدود به IP است. */
                $tAb = array_values((array) ($t->abilities ?? []));
                $tCidr = array_values(array_filter((array) ($t->allowed_cidrs ?? [])));
              @endphp
              <small class="sec-token-meta">
                @foreach($tAb as $ab)
                  <span class="sec-chip @if(str_contains($ab, 'write') || (str_starts_with($ab, 'ai:') && $ab !== 'ai:models:read')) danger @endif" dir="ltr">{{ $ab }}</span>
                @endforeach
                @if($t->ai_project_id !== null)
                  <span class="sec-chip" dir="ltr">◈ {{ $t->aiProject?->slug ?? '—' }}</span>
                @endif
                @if($tCidr)
                  <span class="sec-chip ok">IP: {{ implode(' ', array_slice($tCidr, 0, 3)) }}{{ count($tCidr) > 3 ? ' …' : '' }}</span>
                @else
                  <span class="sec-chip warn">{{ __('ui.sec_api_anyip') }}</span>
                @endif
                @if($t->expires_at)
                  <span class="sec-chip">{{ __('ui.sec_api_expires') }} {{ stime($t->expires_at) }}</span>
                @endif
              </small>
            </div>
            <form method="POST" action="{{ lroute('account.security.token.delete', $t) }}" data-confirm="{{ __('ui.sec_api_revoke_c') }}" data-confirm-danger style="margin-inline-start:auto">
              @csrf<button type="submit" class="sec-revoke">{{ __('ui.sec_api_revoke') }}</button>
            </form>
          </div>
        @endforeach
      </div>
    @else
      <p class="sec-note" style="margin-top:12px">{{ __('ui.sec_api_none') }}</p>
    @endif

    <form method="POST" action="{{ lroute('account.security.token') }}" class="sec-form">
      @csrf
      <label>{{ __('ui.sec_api_name') }}
        <input type="text" name="name" placeholder="{{ __('ui.sec_api_name_ph') }}" maxlength="80" required>
      </label>

      {{--
        دسترسی‌ها: هیچ‌کدام پیش‌فرض تیک نخورده‌اند و نبودِ انتخاب یعنی «فقط
        خواندن». دسترسی‌ای که پول خرج می‌کند باید **انتخاب** شود، نه اینکه
        کسی ناخواسته صاحبش شود.
      --}}
      <div class="sec-abilities">
        <span class="sec-lbl">{{ __('ui.sec_api_scopes') }}</span>
        @foreach(\App\Models\CustomerApiToken::ABILITIES as $key => $desc)
          <label class="sec-chk">
            <input type="checkbox" name="abilities[]" value="{{ $key }}" @checked($key === 'read')>
            <span><code dir="ltr">{{ $key }}</code> — {{ $key==='verify:execute' ? (app()->getLocale()==='fa' ? 'ارسال رمز و کسر هزینه از اعتبار در تأیید موفق' : $desc) : (str_starts_with($key, 'cloud:') ? __('customer-api.scope_'.str_replace(':', '_', $key)) : __('panel.ability_'.str_replace(':', '_', $key))) }}</span>
          </label>
        @endforeach
      </div>

      {{--
        🔴 کلیدِ AI (M2): abilityهای `ai:*` تنها تیک‌آمیزند و هیچ‌کدام
        پیش‌فرض انتخاب نیستند؛ گره‌خوردن با پروژه آزادِ انتخابِ کاربر است —
        بدونِ هیچ انتخابِ AI، فرم هیچ تغییری در رفتارِ قدیمی توکن نمی‌دهد.
      --}}
      @if($aiProjects->contains('status', 'active'))
        <div class="sec-abilities">
          <span class="sec-lbl">{{ __('ui.sec_ai_scopes') }}</span>
          @foreach(['ai:models:read' => __('ai.scope_models'), 'ai:chat' => __('ai.scope_chat'), 'ai:embedding' => __('ai.scope_embedding'), 'ai:rerank' => __('ai.scope_rerank'), 'ai:native' => __('ai.scope_native')] as $key => $desc)
            <label class="sec-chk">
              <input type="checkbox" name="abilities[]" value="{{ $key }}">
              <span><code dir="ltr">{{ $key }}</code> — {{ $desc }}</span>
            </label>
          @endforeach
        </div>

        <label>{{ __('ui.sec_ai_project') }}
          <select name="ai_project_id">
            <option value="">{{ __('ui.sec_ai_project_none') }}</option>
            @foreach($aiProjects->where('status', 'active') as $pj)
              <option value="{{ $pj->id }}" dir="ltr">{{ $pj->name }} ({{ $pj->slug }})</option>
            @endforeach
          </select>
          <small class="sec-note">{{ __('ui.sec_ai_project_h') }}</small>
        </label>
        <label>{{ __('ai.daily_cap') }}
          <input type="number" name="daily_spend_cap_irt" min="1" max="9000000000000" dir="ltr">
        </label>
      @endif

      <label>{{ __('customer-api.service_ids') }}
        <input name="cloud_service_ids" dir="ltr" maxlength="1000" placeholder="123, 456">
        <small class="sec-note">{{ __('customer-api.service_ids_note') }}</small>
      </label>
      @include('account.partials.identity-token-fields')
      <label>{{ __('ui.sec_api_cidrs') }}
        <input type="text" name="cidrs" dir="ltr" placeholder="185.10.20.30, 2001:db8::/64" maxlength="500">
        <small class="sec-note">{{ __('ui.sec_api_cidrs_h') }}</small>
      </label>

      <label>{{ __('ui.sec_api_expiry') }}
        <input type="number" name="expires_days" min="1" max="1825"
               value="{{ (int) config('domain_reseller.limits.token_default_days', 365) }}">
        <small class="sec-note">{{ __('ui.sec_api_expiry_h') }}</small>
      </label>

      <button class="pnl-btn primary" style="justify-content:center">{{ __('ui.sec_api_create') }}</button>
    </form>

    <details class="sec-doc">
      <summary>{{ __('ui.sec_api_example') }}</summary>
      <pre dir="ltr">curl -H "Authorization: Bearer sn_..." \
     https://servernet.cloud/api/v1/me</pre>
      <p class="sec-note">{{ __('ui.sec_api_endpoints') }} <code dir="ltr">/api/v1/me</code> · <code dir="ltr">/api/v1/services</code> · <code dir="ltr">/api/v1/invoices</code> · <code dir="ltr">/api/v1/credit</code></p>
    </details>
  </div>
</section>

<style>
.sec-note{ font-size:13px; color:var(--muted); line-height:2; margin:0 0 6px }
.sec-form{ display:flex; flex-direction:column; gap:12px; margin-top:14px; max-width:420px }
.sec-form.sec-inline{ flex-flow:row wrap; align-items:flex-end; max-width:none }
.sec-form label{ display:flex; flex-direction:column; gap:6px; font-size:12.5px; color:var(--muted); flex:1; min-width:150px }
.sec-form input, .sec-form select{ background:var(--surface); border:1px solid var(--line); border-radius:10px; padding:10px 12px; font:inherit; font-size:13px; color:var(--text) }
.sec-warn{ font-size:12.5px; color:var(--warn); background:var(--warn-bg); border:1px solid var(--warn-line); border-radius:11px; padding:11px 14px; line-height:2; margin:12px 0 }
.sec-modes{ display:grid; grid-template-columns:repeat(3,1fr); gap:10px; margin:12px 0 }
@media(max-width:560px){ .sec-modes{ grid-template-columns:1fr } }
.sec-mode-opt{ cursor:pointer; border:1.5px solid var(--line); border-radius:13px; padding:12px 14px; display:flex; flex-direction:column; gap:3px; transition:.16s }
.sec-mode-opt input{ display:none }
.sec-mode-opt b{ font-size:13px; color:var(--text) }
.sec-mode-opt small{ font-size:11px; color:var(--muted) }
.sec-mode-opt.on{ border-color:var(--info); background:var(--info-bg) }
.sec-rules{ display:flex; flex-direction:column; gap:8px; margin:12px 0 }
.sec-rule{ display:flex; align-items:center; gap:10px; border:1px solid var(--line); border-radius:11px; padding:9px 12px; background:var(--surface) }
.sec-badge{ font-size:11px; font-weight:700; border-radius:20px; padding:3px 10px; flex:none }
.sec-badge.allow{ color:var(--ok); background:var(--ok-bg) }
.sec-badge.deny{ color:var(--danger); background:var(--danger-bg) }
.sec-cidr{ font-size:13px; color:var(--text); font-variant-numeric:tabular-nums }
.sec-lbl{ font-size:12px; color:var(--muted) }
.sec-x{ background:var(--danger-bg); border:1px solid var(--danger-line); color:var(--danger); border-radius:8px; padding:6px 8px; cursor:pointer; line-height:0; display:grid; place-items:center }
.sec-x .icon{ width:14px; height:14px }
.sec-newtok{ border:1px solid var(--ok-line); background:var(--ok-bg); border-radius:12px; padding:13px 15px; margin:12px 0; display:flex; flex-direction:column; gap:8px }
.sec-newtok b{ font-size:12.5px; color:var(--ok) }
.sec-newtok code{ direction:ltr; background:var(--surface); border:1px solid var(--line); border-radius:8px; padding:9px 12px; font-size:12.5px; word-break:break-all; cursor:copy; color:var(--text) }
.sec-tokens{ display:flex; flex-direction:column; gap:8px; margin:12px 0 }
.sec-token{ display:flex; align-items:center; gap:12px; border:1px solid var(--line); border-radius:11px; padding:11px 14px; background:var(--surface) }
.sec-token-t{ display:flex; flex-direction:column; gap:2px; min-width:0 }
.sec-token-t b{ font-size:13px; color:var(--text) }
.sec-token-t small{ font-size:11px; color:var(--dim) }
.sec-revoke{ background:var(--danger-bg); border:1px solid var(--danger-line); color:var(--danger); border-radius:9px; padding:8px 13px; font:inherit; font-size:12.5px; font-weight:600; cursor:pointer; flex:none }
.sec-link-btn{ background:none; border:0; color:var(--muted); font:inherit; font-size:12.5px; cursor:pointer; text-decoration:underline; padding:0 }
.sec-ai-slug{ color:var(--dim); font-weight:400; margin-inline-start:6px }
.ltr-num{ direction:ltr }
.sec-doc{ margin-top:16px; border-top:1px solid var(--line); padding-top:12px }
.sec-doc summary{ cursor:pointer; font-size:13px; color:var(--info) }
.sec-doc pre{ direction:ltr; background:var(--surface); border:1px solid var(--line); border-radius:10px; padding:12px 14px; font-size:12px; overflow-x:auto; margin:10px 0; color:var(--text) }
.tfa-setup{ display:flex; flex-wrap:wrap; gap:20px; align-items:flex-start; margin-top:14px }
.tfa-setup-t{ flex:1; min-width:250px }
.tfa-qr{ background:#fff; border:1px solid var(--line); border-radius:12px; padding:10px; line-height:0; flex:none }
.tfa-qr svg{ width:170px; height:170px; display:block }
.tfa-secret{ display:inline-block; direction:ltr; background:var(--surface); border:1px solid var(--line); border-radius:8px; padding:9px 12px; font-size:13px; letter-spacing:1px; cursor:copy; color:var(--text) }
.tfa-codes{ display:grid; grid-template-columns:repeat(auto-fill,minmax(140px,1fr)); gap:8px }
.tfa-codes code{ direction:ltr; text-align:center; background:var(--surface); border:1px solid var(--line); border-radius:8px; padding:9px 6px; font-size:13px; letter-spacing:1px; cursor:copy; color:var(--text) }
.tfa-recovery, .tfa-off{ margin-top:16px; border-top:1px solid var(--line); padding-top:14px }
.tfa-recovery b{ font-size:13px; color:var(--text) }
.tfa-link{ background:none; border:0; color:var(--muted); font:inherit; font-size:12.5px; cursor:pointer; padding:0; text-decoration:underline }
.copyable{ cursor:copy }
</style>
<script>
document.querySelectorAll('.copyable').forEach(function (el) {
  el.addEventListener('click', function () {
    var t = (this.textContent || '').trim();
    if (navigator.clipboard) navigator.clipboard.writeText(t);
    if (window.snToast) snToast(@json(__('ui.sec_copied')), 'ok');
  });
});
</script>
</div>
@endsection
