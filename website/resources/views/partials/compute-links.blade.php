@if(\App\Support\ComputeGuide::active())
  @php $regions = \App\Support\ComputeGuide::regions($showServices ? null : $vpsRows); @endphp
  @if($regions || $showServices)
    <nav class="container vps-workload-links" data-compute-links aria-label="{{ __('compute-guide.regions') }}" style="display:flex;align-items:center;gap:10px;flex-wrap:wrap;margin-block:24px">
      @if($regions)<strong>{{ __('compute-guide.regions') }}</strong>@endif
      @foreach($regions as $url => $region)
        <a class="btn btn-glass" href="{{ $url }}">{{ __('compute-guide.region', ['country' => $region]) }}</a>
      @endforeach
      @if($showServices)
        @foreach(['gpu', 'n8n'] as $target)
          @if($targetLink = \App\Support\ComputeGuide::destination($target))
            <a class="btn btn-glass" href="{{ $targetLink }}">{{ __('compute-guide.'.$target.'_title') }}</a>
          @endif
        @endforeach
      @endif
    </nav>
  @endif
@endif
