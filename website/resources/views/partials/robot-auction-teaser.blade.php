@php
    $auctionLang = app()->getLocale();
    $auctionText = \App\Support\RobotAuctionCopy::forLocale($auctionLang);
    $auctionPath = ($auctionLang === 'fa' ? '' : '/'.$auctionLang).'/dedicated/auction';
    $auctionCountry = in_array($marketCountry ?? '', ['de', 'fi'], true) ? $marketCountry : '';
    $auctionTarget = $auctionPath.($auctionCountry ? '?country='.$auctionCountry : '');
    $auctionSnapshot = app(\App\Services\Cloud\RobotAuction::class)->snapshot();
    $auctionPicks = collect($auctionSnapshot['live'] ? $auctionSnapshot['offers'] : [])
        ->filter(fn ($row) => !$auctionCountry || $row['country'] === $auctionCountry)
        ->sortBy('price')->take(3);
    $auctionMoney = fn ($price) => $auctionSnapshot['currency'] === 'IRT'
        ? fa_num(number_format($price)).' تومان' : '€'.number_format($price, 2);
@endphp
<aside class="sn-auction-picks" aria-label="{{ $auctionText['title'] }}">
    <div><h2>{{ $auctionText['title'] }}</h2><a href="{{ $auctionTarget }}">{{ $auctionText['allOffers'] }} <bdi>{{ in_array($auctionLang, ['fa', 'ar']) ? '←' : '→' }}</bdi></a></div>
    @if($auctionPicks->isNotEmpty())
    <div class="sn-auction-cards">
        @foreach($auctionPicks as $pick)
        <a href="{{ $auctionTarget.($auctionCountry ? '&' : '?').'offer='.rawurlencode((string) $pick['id']) }}">
            <small>{{ $auctionText[$pick['country']] }} · <bdi>{{ $pick['dc'] }}</bdi></small>
            <strong><bdi>{{ $pick['cpu'] }}</bdi></strong>
            <span dir="ltr">{{ $pick['ram'] }} GB RAM · {{ $pick['disk'] }}</span>
            <span>{{ $auctionText['monthly'] }} <bdi>{{ $auctionMoney($pick['price']) }}</bdi></span>
        </a>
        @endforeach
    </div>
    @else
        <p>{{ $auctionText['intro'] }}</p>
    @endif
</aside>
<style>
.sn-auction-picks{margin:28px auto;padding:clamp(16px,3vw,30px);max-width:1280px;width:calc(100% - 32px);box-sizing:border-box;background:linear-gradient(115deg,#14b8a609,transparent),var(--surface);border:1px solid var(--line);border-radius:20px;text-align:start}
.sn-auction-picks>div:first-child{display:flex;align-items:center;justify-content:space-between;flex-wrap:wrap;gap:12px}
.sn-auction-picks h2{margin:0;font-size:clamp(18px,2vw,24px)}
.sn-auction-picks a{color:var(--cyan);font-size:14px}
.sn-auction-picks p{margin:10px 0 0;color:var(--muted)}
.sn-auction-cards{display:grid;grid-template-columns:repeat(auto-fit,minmax(min(100%,255px),1fr));gap:12px;margin-top:18px}
.sn-auction-cards a{display:grid;gap:5px;border:1px solid var(--line);border-radius:14px;padding:17px;color:inherit;overflow-wrap:anywhere;line-height:1.75}
.sn-auction-cards a:hover,.sn-auction-cards a:focus-visible{border-color:var(--cyan)}
.sn-auction-cards small,.sn-auction-cards span[dir]{color:var(--muted)}
.sn-auction-cards span[dir]{text-align:match-parent}
.sn-auction-cards span:last-child bdi{color:var(--cyan);font-weight:700}
</style>
