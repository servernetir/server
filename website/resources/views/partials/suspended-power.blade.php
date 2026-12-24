<span class="pnl-pill {{ ($powerReading['power'] ?? null) === 'running' ? 'warn' : 'mute' }}" data-observed-power="{{ $powerReading['power'] ?? 'unknown' }}" style="white-space:normal;flex-wrap:wrap;gap:4px">
  {{ __('cloud_ledger.machine') }} · <strong>{{ __('cloud_ledger.'.($powerReading['power'] ?? 'unknown')) }}</strong>
  @if(isset($powerReading['at']))
    <small><bdi dir="ltr">{{ \Illuminate\Support\Carbon::createFromTimestamp($powerReading['at'], 'Asia/Tehran')->format('m-d H:i') }}</bdi> {{ __('cloud_ledger.tehran') }}</small>
  @endif
</span>
