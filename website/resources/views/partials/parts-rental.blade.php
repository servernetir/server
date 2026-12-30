{{-- A rental does not promise a specific component. Keep the hardware quote separate. --}}
@php
    // Auction pages have their own seven registered routes outside the shared catalogue.
    $rentalLocale = app()->getLocale();
    $auctionUrl = in_array($rentalLocale, \App\Support\InternationalMarket::PILOT_LOCALES, true)
        ? \App\Http\Middleware\ConsoleHost::siteUrl(route($rentalLocale.'.dedicated.auction', [], false))
        : lroute('dedicated.auction');
    $rentalLinks = [
        'hour' => lroute('vps.hourly').'#hourly-calculator',
        'auction' => $auctionUrl.'#sn-auction',
    ];
    if ($rentalCategory === 'gpu') {
        $rentalLinks = ['gpu' => lroute('gpu').'#gpu-configure', 'hour' => $rentalLinks['hour']];
    } elseif (in_array($rentalCategory, ['disk', 'raid', 'storage'], true)) {
        $rentalLinks = ['storage' => lroute('cloud.location', ['location' => 'storage-box']).'#storage-offers',
            'auction' => $rentalLinks['auction']];
    }
@endphp
<nav class="sn-rental" aria-labelledby="sn-rental-label">
  <strong id="sn-rental-label">{{ __('parts-rental.heading') }}</strong>
  <div>
    @foreach($rentalLinks as $rentalKey => $rentalUrl)
      <a href="{{ $rentalUrl }}" data-growth-placement="parts-rental" data-growth-cta="product">
        <span>{{ __('parts-rental.'.$rentalKey) }}</span>
        <svg class="icon dir" aria-hidden="true"><use href="#i-arrow"/></svg>
      </a>
    @endforeach
  </div>
</nav>
