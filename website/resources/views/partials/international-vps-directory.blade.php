@php
    // Use the same monthly-quote eligibility as the public product sitemap.
    // Do not infer saleability from a location name or a placeholder price.
    $directoryLabels = \App\Models\CloudLocation::COUNTRIES;
    $directoryCountries = array_keys(app(\App\Services\Cloud\CountryVpsEligibility::class)->countries());
    $directoryCountries = array_values(array_filter($directoryCountries, fn ($iso) =>
        ! in_array($iso, ['IR', 'XX'], true) && isset($directoryLabels[$iso])
    ));
    sort($directoryCountries);
    $directoryLocale = app()->getLocale();
@endphp
<div id="international-vps-directory" class="reveal" aria-labelledby="international-vps-heading">
    <h3 id="international-vps-heading">{{ $directoryCopy['heading'] }}</h3>
    @if($directoryCountries === [])
        <p class="pt-empty">{{ $directoryCopy['empty'] }}</p>
    @else
        <div class="loc-strip">
            @foreach($directoryCountries as $iso)
                @php $label = $directoryLabels[$iso][$directoryLocale] ?? $directoryLabels[$iso]['en']; @endphp
                <a class="loc" data-vps-country="{{ $iso }}" href="{{ \App\Services\Cloud\CloudCountry::url($iso) }}">
                    <svg class="icon" aria-hidden="true"><use href="#i-globe"/></svg>
                    {{ str_replace(':country', $label, $directoryCopy['link']) }}
                </a>
            @endforeach
        </div>
    @endif
    <div class="loc-strip">
        <a class="loc" href="{{ lroute('cloud.index') }}"><svg class="icon" aria-hidden="true"><use href="#i-cloud"/></svg>{{ $directoryCopy['cloud'] }}</a>
        <a class="loc" href="{{ lroute('vps.hourly') }}"><svg class="icon" aria-hidden="true"><use href="#i-clock"/></svg>{{ $directoryCopy['hourly'] }}</a>
    </div>
</div>
