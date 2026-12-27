@php
  $sku = $card['sku'];
  $state = $card['state'];
  $status = match ($state) {
    'active' => $card['soon'] ? $lp['due'] : $copy['active'],
    'invoice' => $card['date'] ? $lp['payRenew'] : $lp['await'],
    'expired','suspended' => $lp[$state],
    'paid' => $compact ? $lp['pending'] : $copy['paid'],
    default => $copy[$state] ?? $copy['review'],
  };
  $tone = in_array($state,['paid','dispatching']) ? 'pending' : $card['group'];
  $invoiceLink = route($prefix.'account.invoice',['invoice'=>$card['invoice'],'panel_lang'=>$lang]);
  $guideLink = 'https://servernet.cloud'.($lang === 'fa' ? '' : '/'.$lang).'/services/licenses/'.$sku;
  $idx = \App\Support\LicensePanel::mark($sku);
  $label = $names($sku);
  $dayLabel = $lang === 'fa' ? strtr((string) $card['days'], array_combine(range(0,9),preg_split('//u','۰۱۲۳۴۵۶۷۸۹',-1,PREG_SPLIT_NO_EMPTY))) : $card['days'];
  $page = $compact ? 1 + intdiv($lpRanks[$card['id']] ?? 0, 30) : 1;
  $manage = route($prefix.'account.licenses.show', ['panel_lang'=>$lang,'page'=>$page]).'#license-'.$card['id'];
@endphp
<article id="license-{{ $card['id'] }}" class="lp-card lp-{{ $tone }}" data-license-card data-group="{{ $card['group'] }}"
         data-search="{{ $label }} {{ $card['ip'] }}" aria-labelledby="lp-name-{{ $card['id'] }}">
  <div class="lp-heading">
    <span class="lp-brand" aria-hidden="true"><i style="background-position:{{ round($idx % 7 * 100 / 6, 5) }}% {{ round(intdiv($idx,7)*100/3, 5) }}%"></i></span>
    <div class="lp-name">
      <h2 id="lp-name-{{ $card['id'] }}"><bdi>{{ $label }}</bdi></h2>
      <span>{{ $guides[$card['months'] === 1 ? 'one' : 'three'] }}</span>
    </div>
    <span class="lp-badge"><i></i>{{ $status }}</span>
  </div>
  <div class="lp-ip">
    <svg class="icon" aria-hidden="true"><use href="#i-server"/></svg>
    <bdi dir="ltr" data-clarity-mask="true" data-hj-suppress>{{ $card['ip'] }}</bdi>
    <button type="button" data-lp-copy data-ok="{{ $lp['copied'] }}" data-manual="{{ $lp['select'] }}" aria-label="{{ $lp['copy'] }}" title="{{ $lp['copy'] }}" hidden>
      <svg class="icon" aria-hidden="true"><use href="#i-copy"/></svg>
    </button>
    <span class="lp-copy-note" role="status"></span>
  </div>
  <div class="lp-facts">
    <div><span>{{ $copy['total'] }}</span><strong><bdi>{{ invoice_money($card['amount'], $card['currency']) }}</bdi></strong></div>
    @if($card['date'])
      <div><span>{{ $copy['expires'] }}</span><strong><time dir="ltr" datetime="{{ $card['date'] }}">{{ $card['dueLabel'] }}</time></strong></div>
    @else
      <div><span>{{ $copy['invoice'] }}</span><strong><bdi>#{{ $card['invoice'] }}</bdi></strong></div>
    @endif
  </div>
  @if($card['valid'])
    <div class="lp-life">
      <span><svg class="icon" aria-hidden="true"><use href="#i-clock"/></svg>{{ $card['days'] ? str_replace(':n', $dayLabel, $lp['days']) : $lp['today'] }}</span>
      <div aria-hidden="true"><i style="width:{{ $card['progress'] }}%"></i></div>
    </div>
  @else
    <p class="lp-message"><svg class="icon" aria-hidden="true"><use href="#i-info"/></svg>
      {{ match ($state) {
        'invoice' => $lp['invoiceInfo'],
        'review' => $lp['review'],
        'expired','suspended' => $copy['expires'].' · '.$card['dueLabel'],
        default => $card['date'] ? $copy['dispatching'] : $lp['approval'],
      } }}
    </p>
  @endif
  <div class="lp-actions">
    @if($compact)
      <a class="lp-btn lp-primary" href="{{ $manage }}"><svg class="icon" aria-hidden="true"><use href="#i-key"/></svg>{{ $lp['manage'] }}</a>
    @elseif($card['renew'])
      <form action="{{ route($prefix.'account.licenses.renew',$card['id']) }}" method="post">
        @csrf
        <input type="hidden" name="panel_lang" value="{{ $lang }}">
        <button class="lp-btn lp-primary" type="submit"><svg class="icon" aria-hidden="true"><use href="#i-restore"/></svg>{{ $copy['renew'] }}</button>
      </form>
    @elseif(in_array($state,['review','suspended','expired']))
      <a class="lp-btn lp-primary" href="{{ route($prefix.'account.tickets',['panel_lang'=>$lang]) }}"><svg class="icon" aria-hidden="true"><use href="#i-headset"/></svg>{{ $lp['help'] }}</a>
    @elseif(in_array($state,['dispatching','paid']))
      <a class="lp-btn lp-primary" href="{{ route($prefix.'account.licenses.show',['panel_lang'=>$lang,'page'=>$licenses->currentPage(),'refresh'=>now()->timestamp]) }}#license-{{ $card['id'] }}"><svg class="icon" aria-hidden="true"><use href="#i-restore"/></svg>{{ $lp['refresh'] }}</a>
    @endif
    <a class="lp-btn {{ $state === 'invoice' && !$compact ? 'lp-primary':'' }}" href="{{ $invoiceLink }}"><svg class="icon" aria-hidden="true"><use href="#i-file"/></svg>{{ $copy['invoice'] }} <bdi>#{{ $card['invoice'] }}</bdi></a>
    @if(!$compact && $card['valid'] && !$card['renew'])
      <a class="lp-btn lp-tint" href="{{ $guideLink }}"><svg class="icon" aria-hidden="true"><use href="#i-book"/></svg>{{ $lp['guide'] }}</a>
    @endif
  </div>
  @if($compact)
    <details class="lp-extra" @if((int) session('svc_terminate_open') === $card['id'] || (int) old('termination_service_id') === $card['id']) open @endif>
      <summary>{{ $lp['more'] }}</summary>
      @include('account.partials.svc-actions', ['s'=>$s,'kind'=>'other','hideRenewal'=>true])
    </details>
  @endif
</article>
