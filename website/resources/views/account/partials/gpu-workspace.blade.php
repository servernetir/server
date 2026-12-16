@php
    $origin = \App\Services\Cloud\GpuWorkspace::origin($service, $inst);
    $activeWorkspace = $origin && $canReveal && filled($inst->accessToken());
    $fullComfy = \App\Services\Cloud\GpuWorkspace::isFullComfy($inst);
@endphp

@if($inst->status !== 'running')
  @if($gpuUrl)<small dir="ltr" style="overflow-wrap:anywhere">{{ $gpuUrl }}</small>@endif
  <p class="cb-warn">{{ __($pendingGpuRestart ? 'ui.cs_gpu_restart_pending_access' : 'ui.cs_gpu_access_off') }}</p>
@elseif(! $activeWorkspace)
  <p class="cb-warn">{{ __('gpu-workspace.unavailable') }}</p>
  <a class="pnl-btn" href="{{ lroute('account.tickets') }}">{{ __('ui.srv_open_ticket') }}</a>
@else
<style>
#gpu-workspace{display:grid;gap:16px;min-width:0;font-size:13px;line-height:1.9;overflow-wrap:anywhere}
#gpu-workspace [hidden]{display:none!important}
#gpu-workspace .gw-hero{position:relative;display:grid;gap:15px;padding:clamp(16px,3vw,26px);border:1px solid var(--line);border-radius:18px;background:linear-gradient(115deg,rgba(14,165,233,.09),transparent 68%),var(--surface)}
#gpu-workspace .gw-row,#gpu-workspace .gw-brand,#gpu-workspace .gw-actions{display:flex;align-items:center;gap:12px;flex-wrap:wrap}
#gpu-workspace .gw-row{justify-content:space-between}
#gpu-workspace .gw-brand{gap:10px;font:600 19px/1.35 var(--font-disp,sans-serif);color:var(--text)}
#gpu-workspace .gw-brand svg{width:37px;height:40px}
#gpu-workspace .gw-samples{display:flex;gap:14px;flex-wrap:wrap;color:var(--muted);font:500 12px/1.7 ui-monospace,monospace;font-variant-numeric:tabular-nums}
#gpu-workspace .gw-samples b{color:var(--text);font-weight:600}
#gpu-workspace p{margin:0;color:var(--muted);font-size:13px;line-height:1.95}
#gpu-workspace .gw-actions{gap:9px;margin:0}
#gpu-workspace button{min-height:44px;white-space:normal;line-height:1.65;justify-content:center;cursor:pointer}
#gpu-workspace .gw-start{background:#087868;color:white;border:1px solid #087868;padding:11px 20px;box-shadow:0 3px 9px rgba(8,120,104,.14)}
#gpu-workspace .gw-start:hover{background:#066254}
#gpu-workspace button:disabled{opacity:.6;cursor:progress}
#gpu-workspace :focus-visible{outline:2px solid var(--info);outline-offset:3px}
#gpu-workspace .gw-info{display:grid;grid-template-columns:repeat(auto-fit,minmax(min(100%,225px),1fr));gap:12px}
#gpu-workspace details{min-width:0;padding:13px 15px;border:1px solid var(--line);border-radius:14px}
#gpu-workspace summary{cursor:pointer;line-height:1.9;color:var(--text);font-weight:600}
#gpu-workspace details[open] summary{margin-bottom:8px}
#gpu-workspace code{display:block;direction:ltr;unicode-bidi:isolate;text-align:left;background:var(--bg2);color:var(--text);padding:10px 12px;border:1px solid var(--line);border-radius:10px;overflow-wrap:anywhere;white-space:pre-wrap;user-select:all;line-height:1.7;font-size:12px;margin:9px 0}
#gpu-workspace .gw-output{border-inline-start:3px solid var(--info);padding-inline-start:12px}
#gpu-workspace .gw-status:empty{display:none}
#gpu-workspace .gw-status{color:var(--info);font-weight:500}
#gpu-workspace .gw-tip{font-size:12px;color:var(--muted)}
@media(max-width:600px){#gpu-workspace .gw-actions button{width:100%}#gpu-workspace .gw-row{gap:8px}#gpu-workspace .gw-samples{width:100%}}
</style>
<div id="gpu-workspace" data-origin="{{ $origin }}" data-wait="{{ __('gpu-workspace.wait') }}"
     data-copied="{{ __('gpu-workspace.copied') }}" data-error="{{ __('gpu-workspace.retry') }}"
     data-manual="{{ __('gpu-workspace.manual') }}" data-hidden="{{ __('gpu-workspace.hidden') }}">
  <div class="gw-hero">
    <div class="gw-row">
      <div class="gw-brand" dir="ltr">
        <svg viewBox="0 0 42 46" fill="currentColor" aria-hidden="true">
          <circle cx="32" cy="5" r="3.3" opacity=".65"/><circle cx="6" cy="10" r="2" opacity=".45"/>
          <circle cx="10" cy="41" r="3.4" opacity=".75"/>
          <path fill="#f37726" d="M2 19C5 3 36 2 40 19C30 10 13 10 2 19ZM2 26C6 43 36 42 40 26C30 35 13 35 2 26Z"/>
        </svg>
        <span>{{ $fullComfy ? 'ComfyUI · JupyterLab' : 'JupyterLab' }}</span>
      </div>
      <div class="gw-samples" dir="ltr" title="{{ __('gpu-workspace.sample') }}">
        <span>CPU <b data-usage="cpu">—</b></span><span>RAM <b data-usage="ram">—</b></span>
      </div>
    </div>
    <p>{{ __($fullComfy ? 'gpu.comfy_guide' : 'gpu-workspace.intro') }}</p>
    <form class="gw-actions" action="{{ lroute('account.cloud.reveal', $service) }}" method="post">
      @csrf
      <button type="submit" class="pnl-btn gw-start" data-act="launch">
        <svg class="icon" aria-hidden="true"><use href="#i-key"/></svg><span data-cta="{{ __('gpu-workspace.launch') }}">{{ __('gpu-workspace.show') }}</span>
      </button>
      <button type="button" class="pnl-btn" data-act="open" hidden>{{ __('gpu-workspace.open') }}</button>
      <button type="button" class="pnl-btn" data-act="password" hidden>{{ __('gpu-workspace.show') }}</button>
    </form>
    <p class="gw-status" role="status" aria-live="polite"></p>
    <div class="gw-output" data-value="password" hidden>
      <strong>{{ __('gpu-workspace.login') }}</strong>
      <code tabindex="0"></code>
      <div class="gw-actions">
        <button type="button" class="pnl-btn" data-copy-value>{{ __('ui.cs_pw_copy') }}</button>
        <button type="button" class="pnl-btn" data-hide>{{ __('ui.cs_pw_hide') }}</button>
      </div>
    </div>
    @if($password)
      <noscript>
        <strong>{{ __('gpu-workspace.login') }}</strong>
        <code>{{ $password }}</code>
        @if($fallbackGate = $inst->accessToken())
          <a rel="noopener noreferrer" href="{{ $origin }}/lab?sn_token={{ $fallbackGate }}">{{ __('gpu-workspace.open') }}</a>
        @endif
      </noscript>
    @endif
    <small class="gw-tip">{{ __('gpu-workspace.clipboard') }}</small>
  </div>
  <div class="gw-info">
    <details>
      <summary>{{ __('gpu-workspace.terminal') }}</summary>
      <p>{{ __('gpu-workspace.shell') }}</p>
      <code>nvidia-smi</code>
      @if(! ($gpuSsh = \App\Services\Cloud\GpuSshAccess::panel($service)))
        <p>{{ __('gpu-workspace.ssh') }}</p>
      @endif
    </details>
    <details>
      <summary>{{ __('gpu-workspace.files') }}</summary>
      <p>{{ __('gpu-workspace.transfer') }}</p>
    </details>
  </div>
  @if($gpuSsh)
    <details id="gpu-ssh" @if($gpuSsh['fingerprint'] || $errors->has('gpu_ssh')) open @endif>
      <summary>SSH / SFTP · {{ __('gpu-workspace.keyTitle') }}</summary>
      @error('gpu_ssh')<p role="alert">{{ $message }}</p>@enderror
      <form method="post" action="{{ lroute('account.cloud.gpu-ssh', $service) }}" autocomplete="off">
        @csrf
        @if($gpuSsh['fingerprint'])
          <p>{{ __('gpu-workspace.expires') }} <bdi dir="ltr">{{ gmdate('Y-m-d H:i:s', $gpuSsh['expires']) }}</bdi></p>
          <code>{{ $gpuSsh['fingerprint'] }}</code>
          <p>{{ __('gpu-workspace.pinHelp') }}</p>
          <code>{{ $gpuSsh['pin'] }}</code>
          <code>ssh -p {{ $gpuSsh['port'] }} {{ $gpuSsh['address'] }}</code>
          <code>sftp -P {{ $gpuSsh['port'] }} {{ $gpuSsh['address'] }}</code>
          <button type="submit" class="pnl-btn" name="action" value="revoke">{{ __('gpu-workspace.revoke') }}</button>
        @else
          <label data-public-file hidden style="display:block;margin:8px 0">
            {{ __('gpu-workspace.publicFile') }}
            <input type="file" accept=".pub" style="display:block;max-width:100%" dir="ltr">
          </label>
          <p role="alert" data-file-error hidden>{{ __('gpu-workspace.invalidKey') }}</p>
          <p>{{ __('gpu-workspace.keyHelp') }}</p>
          <code>ssh-keygen -lf ~/.ssh/id_ed25519.pub -E sha256</code>
          <label for="gpu-ssh-fingerprint" dir="ltr">SHA256</label>
          <input id="gpu-ssh-fingerprint" name="fingerprint" type="text" dir="ltr" spellcheck="false"
            maxlength="50" required pattern="SHA256:[A-Za-z0-9+\/]{43}" placeholder="SHA256:…"
            style="display:block;width:100%;min-width:0;margin:8px 0;padding:10px;box-sizing:border-box">
          <button type="submit" class="pnl-btn" name="action" value="allow">{{ __('gpu-workspace.allow') }}</button>
        @endif
      </form>
    </details>
  @endif
  <details>
    <summary>{{ __('gpu-workspace.api') }}</summary>
    <p>{{ __('gpu-workspace.apiHelp') }}</p>
    <code>{{ $origin }}</code>
    <button type="button" class="pnl-btn" data-act="api" hidden>{{ __('gpu-workspace.apiShow') }}</button>
    <div class="gw-output" data-value="api" hidden>
      <strong dir="ltr">X-SN-Token</strong>
      <code tabindex="0"></code>
      <div class="gw-actions">
        <button type="button" class="pnl-btn" data-copy-value>{{ __('gpu-workspace.copy') }}</button>
        <button type="button" class="pnl-btn" data-hide>{{ __('ui.cs_pw_hide') }}</button>
      </div>
    </div>
  </details>
  <p class="gw-tip">{{ __('gpu-workspace.backup') }}</p>
</div>
<script src="{{ asset_ver('assets/js/gpu-workspace.js') }}" defer></script>
@endif
