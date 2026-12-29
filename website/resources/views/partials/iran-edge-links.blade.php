@if(app()->getLocale() === 'fa' && \App\Services\Customer\PersianCloudSales::allows() && !session()->has('impersonator_id'))
    @if($edgePlace === 'panel')
      <a href="{{ lroute('account.iran-edge.index') }}" class="{{ request()->routeIs('account.iran-edge.*') ? 'on' : '' }}">
        <svg class="icon" aria-hidden="true"><use href="#i-cloud"/></svg><span>فضای ابری و CDN ایران</span>
      </a>
    @elseif($edgePlace === 'catalog')
      <a href="{{ lroute('iran-edge.objects') }}">فضای ابری ایران</a>
      <a href="{{ lroute('iran-edge.cdn') }}">CDN ایران</a>
    @else
      <div style="display:flex;align-items:center;gap:8px;flex-wrap:wrap;margin:0 0 10px;font-weight:650;font-size:13px">
        <a style="border:1px solid var(--line);border-radius:11px;padding:7px 12px" href="{{ lroute('iran-edge.objects') }}">فضای ابری ایران</a>
        <a style="border:1px solid var(--line);border-radius:11px;padding:7px 12px" href="{{ lroute('iran-edge.cdn') }}">شبکه توزیع محتوا</a>
      </div>
    @endif
@endif
