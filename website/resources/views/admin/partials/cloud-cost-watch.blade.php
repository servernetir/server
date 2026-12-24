@php
try { $cw = app(\App\Services\Finance\CloudCostWatch::class)->report(); }
catch (\Throwable $e) { $cw = null; report($e); }
@endphp
<section id="cloud-cost-watch" class="ad-panel" dir="{{ in_array(app()->getLocale(), ['fa','ar'], true) ? 'rtl' : 'ltr' }}" style="padding:18px;margin-block:16px">
  <div style="display:flex;align-items:center;justify-content:space-between;flex-wrap:wrap;gap:12px">
    <strong>{{ __('cloud_ledger.title') }}</strong>
    <a href="/admin/errors">{{ __('cloud_ledger.alerts') }} {{ in_array(app()->getLocale(), ['fa','ar'], true) ? '←' : '→' }}</a>
  </div>
  @if(!$cw)
    <p role="alert">{{ __('cloud_ledger.unavailable') }}</p>
  @else
  @php
    $cwNumber = fn ($n) => app()->getLocale() === 'fa' ? fa_num($n) : $n;
    $cwLabels = ['address'=>__('cloud_ledger.address'),'ownership'=>__('cloud_ledger.ownership'),'local_only'=>__('cloud_ledger.local_only'),'running'=>__('cloud_ledger.running_issue'),'advanced'=>__('cloud_ledger.advanced'),'short'=>__('cloud_ledger.short'),
      'unverified'=>__('cloud_ledger.unverified'),'unknown'=>__('cloud_ledger.unknown_issue'),'stale'=>__('cloud_ledger.stale'),'inactive'=>__('cloud_ledger.inactive'),
      'urgent'=>__('cloud_ledger.urgent'),'review'=>__('cloud_ledger.review'),'resumed'=>__('cloud_ledger.resumed'),
      'orphan'=>__('cloud_ledger.orphan'),'hold'=>__('cloud_ledger.hold'),'closed'=>__('cloud_ledger.closed'),'no_bill'=>__('cloud_ledger.no_bill'),
      'overdue'=>__('cloud_ledger.overdue'),'paid_check'=>__('cloud_ledger.paid_check'),'monitor'=>__('cloud_ledger.monitor')];
    $moneyWatch = fn ($c) => '€'.number_format($c / 100, 2);
    $cwState = ['partial'=>__('cloud_ledger.partial'),'cancelled'=>__('cloud_ledger.cancelled'),'terminated'=>__('cloud_ledger.terminated'),'error'=>__('cloud_ledger.error'),'building'=>__('cloud_ledger.building'),'deleted'=>__('cloud_ledger.deleted'),'running'=>__('cloud_ledger.running'),'off'=>__('cloud_ledger.off'),'suspended'=>__('cloud_ledger.suspended'),'active'=>__('cloud_ledger.active'),'unknown'=>__('cloud_ledger.unknown'),'paid'=>__('cloud_ledger.paid'),'unpaid'=>__('cloud_ledger.unpaid')];
  @endphp
  <p style="font-size:12px;color:var(--muted)">{{ __('cloud_ledger.snapshot') }} {{ $cwNumber($cw['checked']) }} {{ __('cloud_ledger.independent') }} · {{ now('Asia/Tehran')->format('Y-m-d H:i') }} {{ __('cloud_ledger.tehran') }}</p>
  <div style="display:grid;grid-template-columns:repeat(auto-fit,minmax(145px,1fr));gap:10px">
    @foreach([__('cloud_ledger.priority')=>$cwNumber(collect($cw['rows'])->where('priority',0)->count()),
      __('cloud_ledger.exposed')=>$cwNumber($cw['exposed']),__('cloud_ledger.daily')=>$moneyWatch($cw['monthly']/30),
      __('cloud_ledger.monthly')=>$moneyWatch($cw['monthly']),__('cloud_ledger.arvan')=>$cwNumber(count($cw['monitor']['issues'])).' '.__('cloud_ledger.of').' '.$cwNumber($cw['monitor']['checked'])] as $cwName=>$cwValue)
    <div style="background:rgba(60,144,191,.09);border-radius:14px;padding:14px;border-inline-start:3px solid {{ $loop->first ? '#e08b44' : '#309e99' }}">
      <small>{{ $cwName }}</small><strong style="display:block;font-size:21px;margin-top:6px">{{ $cwValue }}</strong>
    </div>
    @endforeach
  </div>
  <p style="font-size:12px">{{ __('cloud_ledger.method') }} {{ $cwNumber($cw['missing']) }} {{ __('cloud_ledger.excluded') }}</p>
  <details style="margin-block:14px" id="cloud-internal-cost">
    <summary style="cursor:pointer;font-weight:700">{{ __('cloud_ledger.internal') }} · {{ $cwNumber($cw['internal_count']) }} {{ __('cloud_ledger.resources') }} ·
      @if($cw['internal_count'] > $cw['internalMissing'])<bdi>{{ $moneyWatch($cw['internalMonthly']) }}</bdi> {{ __('cloud_ledger.per_month') }}@else {{ __('cloud_ledger.no_rate') }} @endif
      · {{ $cwNumber($cw['internalMissing']) }} {{ __('cloud_ledger.unpriced') }}</summary>
    <p style="font-size:12px;color:var(--muted)">{{ __('cloud_ledger.internal_method') }}</p>
    <div style="overflow:auto;max-height:360px" tabindex="0" aria-label="{{ __('cloud_ledger.internal_cost') }}">
      <table style="width:100%;font-size:13px;text-align:start;line-height:1.9" cellpadding="8">
        <thead><tr><th>{{ __('cloud_ledger.machine') }}</th><th>{{ __('cloud_ledger.provider_key') }}</th><th>{{ __('cloud_ledger.role') }}</th><th>{{ __('cloud_ledger.observation') }}</th><th>{{ __('cloud_ledger.estimate') }}</th></tr></thead>
        <tbody>
        @foreach($cw['internal'] as $ci)
          <tr><td><bdi>{{ $ci['name'] }}</bdi>@if($ci['mismatch'])<br>{{ __('cloud_ledger.mismatch') }}@endif</td>
          <td><bdi>{{ $ci['provider'] }} · {{ $ci['ref'] }}</bdi></td>
          <td>{{ in_array($ci['role'], ['internal','staging','reserve','decommission'], true) ? __('cloud_ledger.role_'.$ci['role']) : $ci['role'] }}</td>
          <td>{{ $cwState[$ci['state']] ?? $ci['state'] }}<br><bdi>{{ $ci['observed']?->copy()->timezone('Asia/Tehran')->format('Y-m-d H:i') ?? '—' }}</bdi></td>
          <td><bdi>{{ $ci['cost'] === null ? __('cloud_ledger.unknown') : $moneyWatch($ci['cost']) }}</bdi></td></tr>
        @endforeach
        </tbody>
      </table>
    </div>
  </details>
  @if($cw['conflicts'])
    <details style="margin-bottom:14px">
      <summary>{{ __('cloud_ledger.conflicts') }} · {{ $cwNumber(count($cw['conflicts'])) }} {{ __('cloud_ledger.outside') }}</summary>
      @foreach($cw['conflicts'] as $ca)
        <p><bdi>{{ $ca->provider }} · {{ $ca->provider_ref }}</bdi> · {{ $ca->name }} · {{ $ca->service_id ? __('cloud_ledger.service').' #'.$ca->service_id : __('cloud_ledger.unlinked') }} · {{ __('cloud_ledger.check_owner') }}</p>
      @endforeach
    </details>
  @endif
  <details id="cloud-customer-ledger" style="margin-bottom:16px">
    <summary style="cursor:pointer;font-weight:700">{{ __('cloud_ledger.ledger') }} · {{ $cwNumber(count($cw['ledger'])) }}</summary>
    <div style="overflow:auto;max-height:460px" tabindex="0" aria-label="{{ __('cloud_ledger.ledger_label') }}">
      <table style="width:100%;min-width:790px;text-align:start;font-size:13px" cellpadding="8">
        <thead><tr><th>{{ __('cloud_ledger.owner') }}</th><th>{{ __('cloud_ledger.machine') }}</th><th>{{ __('cloud_ledger.observed') }}</th><th>{{ __('cloud_ledger.invoice') }}</th><th>{{ __('cloud_ledger.dates') }}</th><th>{{ __('cloud_ledger.base_rate') }}</th><th>{{ __('cloud_ledger.result') }}</th></tr></thead>
        <tbody>
        @foreach($cw['ledger'] as $cl)
          <tr><td>@if($cl['customer'])<a href="{{ route('admin.customer',$cl['customer']) }}">{{ __('cloud_ledger.service') }} #{{ $cl['service'] }} · {{ __('cloud_ledger.customer') }} #{{ $cl['customer'] }}</a>@else {{ __('cloud_ledger.orphan') }} @endif
              @if($cl['managed'])<br>{{ __('cloud_ledger.managed') }}@endif</td>
            <td><bdi>{{ $cl['provider'] }} · {{ $cl['ref'] ?? '—' }}</bdi></td>
          @if($cl['provider'] === 'vpstc' && $cl['state'] === 'suspended')
            <td>{{ $cwState['suspended'] }}<br>
              @include('partials.suspended-power', ['powerReading' => \App\Services\Cloud\CloudSuspensionAudit::displayPower($cl['receipt'] ?? null)])
            </td>
          @else
            <td>{{ $cwState[$cl['state']] ?? $cl['state'] ?? '—' }} · {{ $cwState[$cl['local']] ?? $cl['local'] }}<br>
              @if(isset($cl['receipt']['power'])){{ $cwState[$cl['receipt']['power']] ?? __('cloud_ledger.unknown') }} · {{ \Illuminate\Support\Carbon::createFromTimestamp($cl['receipt']['at'],'Asia/Tehran')->format('m-d H:i') }}
              @elseif($cl['observed']){{ $cwState[$cl['snapshot']] ?? $cl['snapshot'] }} · {{ $cl['observed']->copy()->timezone('Asia/Tehran')->format('m-d H:i') }}
              @else {{ __('cloud_ledger.not_seen') }} @endif</td>
          @endif
            <td>@if($cl['bill'])#{{ $cl['bill']->id }} · {{ $cwState[$cl['bill']->status] ?? $cl['bill']->status }}
            @elseif($cl['mode']==='hourly'){{ __('cloud_ledger.hourly') }} @else — @endif</td>
            <td><bdi>{{ $cl['due'] ?? '—' }}</bdi><br><bdi>{{ $cl['remote'] ?? __('cloud_ledger.unknown') }}</bdi></td>
            <td>{{ $cl['cost']>0 ? $moneyWatch($cl['cost']) : __('cloud_ledger.unknown') }}</td>
            <td>{{ $cl['codes'] ? implode(' · ',array_map(fn($v)=>$cwLabels[$v]??$v,$cl['codes'])) : __('cloud_ledger.no_alert') }}</td>
          </tr>
        @endforeach
        </tbody>
      </table>
    </div>
  </details>
  @foreach([0=>__('cloud_ledger.urgent_list'),1=>__('cloud_ledger.review_list'),2=>__('cloud_ledger.hold_list')] as $cwRank=>$cwTitle)
    @php($cwGroup=collect($cw['rows'])->where('priority',$cwRank))
    @if($cwGroup->isNotEmpty())
    <details @if($cwRank<2) open @endif style="margin-top:12px">
      <summary style="cursor:pointer;font-weight:700">{{ $cwTitle }} · {{ $cwNumber($cwGroup->count()) }}</summary>
      <div style="overflow:auto;max-height:430px">
      <table style="width:100%;font-size:13px;text-align:start;line-height:1.9" cellpadding="9">
        <thead><tr><th>{{ __('cloud_ledger.service') }}</th><th>{{ __('cloud_ledger.reason') }}</th><th>{{ __('cloud_ledger.local_remote') }}</th><th>{{ __('cloud_ledger.last_bill') }}</th><th>{{ __('cloud_ledger.customer_supplier') }}</th><th>{{ __('cloud_ledger.monthly_rate') }}</th></tr></thead>
        <tbody>
        @foreach($cwGroup as $cr)
          @php($cb=$cr['bill'])
          <tr>
            <td>@if($cr['customer'])<a href="{{ route('admin.customer',$cr['customer']) }}">#{{ $cr['service'] }}</a>@else {{ __('cloud_ledger.machine') }} #{{ $cr['instance'] }} @endif<br>{{ $cr['provider'] }} · <bdi>{{ $cr['ref'] ?? '—' }}</bdi></td>
            <td style="min-width:195px">{{ implode(' · ',array_map(fn($v)=>$cwLabels[$v]??$v,$cr['codes'])) }}
              @if($cr['monitor'])<br><small>{{ $cr['monitor']==='missing_enrollment'?__('cloud_ledger.enrollment'):$cr['monitor'] }}</small>@endif
              @if($cr['risk'])<br><small>{{ __('cloud_ledger.verify') }}</small>@endif
            </td>
          @if($cr['provider'] === 'vpstc' && $cr['state'] === 'suspended')
            <td>{{ $cwState['suspended'] }}<br>
              @include('partials.suspended-power', ['powerReading' => \App\Services\Cloud\CloudSuspensionAudit::displayPower($cr['receipt'] ?? null)])
            </td>
          @else
            <td>{{ $cwState[$cr['state']]??$cr['state'] }} · {{ $cwState[$cr['local']]??$cr['local'] }}<br>
              {{ $cwState[$cr['receipt']['power']??'unknown']??__('cloud_ledger.unknown') }}
              @if(isset($cr['receipt']['at'])) {{ \Illuminate\Support\Carbon::createFromTimestamp($cr['receipt']['at'],'Asia/Tehran')->format('H:i') }} @endif
            </td>
          @endif
            <td>@if($cb)#{{ $cb->id }} · {{ $cwState[$cb->status]??$cb->status }}<br><bdi>{{ number_format($cb->paid / (in_array($cb->currency_code,['EUR','USD'],true)?100:1),in_array($cb->currency_code,['EUR','USD'],true)?2:0) }} / {{ number_format($cb->total / (in_array($cb->currency_code,['EUR','USD'],true)?100:1),in_array($cb->currency_code,['EUR','USD'],true)?2:0) }} {{ $cb->currency_code }}</bdi>@else — @endif</td>
            <td><bdi>{{ $cr['due']??'—' }}</bdi><br><bdi>{{ $cr['remote']??__('cloud_ledger.unknown') }}</bdi>
              @if(isset($cr['receipt']['invoice']))<br>{{ __('cloud_ledger.issue_date') }} <bdi>{{ $cr['receipt']['invoice'] }}</bdi>@endif
            </td>
            <td>{{ $cr['cost']>0?$moneyWatch($cr['cost']):__('cloud_ledger.unknown') }}</td>
          </tr>
        @endforeach
        </tbody>
      </table></div>
    </details>
    @endif
  @endforeach
  @endif
</section>
