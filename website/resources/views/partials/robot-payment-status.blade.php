@php
    $fundingLocale = app()->getLocale();
    $state = data_get($fundingBill->supplier_quote,'state');
    $ordered = $state === 'ordered' && $fundingBill->status === 'paid';
    $retained = !$ordered && $fundingBill->status === 'paid'
        && ($state === 'credit_only' || now()->timestamp >= data_get($fundingBill->supplier_quote,'terms.expires'));
@endphp
<div role="status" data-robot-funding style="flex:1 0 100%;width:100%;margin-block:14px;padding:14px;border:1px solid var(--line);border-radius:14px;line-height:1.9;overflow-wrap:anywhere">
    @if($ordered)
        {{ \App\Support\RobotFundingCopy::queued($fundingLocale) }}
        <a class="btn btn-primary" href="{{ lroute('account.servers') }}">{{ \App\Support\RobotFundingCopy::servers($fundingLocale) }}</a>
    @elseif($retained)
        {{ \App\Support\RobotFundingCopy::credit($fundingLocale) }}
    @elseif(\App\Services\Cloud\RobotCheckout::closed($fundingBill))
        {{ __('ui.cvb_live_price_changed') }}
        <a class="btn btn-glass" href="{{ \App\Http\Middleware\ConsoleHost::siteUrl(($fundingLocale==='fa'?'':'/'.$fundingLocale).'/dedicated/auction') }}">{{ \App\Support\RobotAuctionCopy::forLocale($fundingLocale)['allOffers'] }}</a>
    @else
        {{ \App\Support\RobotFundingCopy::note($fundingLocale) }}
    @endif
</div>
