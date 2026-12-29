@php
    $sg = __('sales-guide', [], $documentLocale);
    $sgOptions = array_keys($salesGuide['links']);
@endphp
<section id="sg-guide" class="sg" aria-labelledby="sg-title" data-sg="{{ $salesGuide['group'] }}"
    @foreach(['prev','next','compare','only','reset','selected','pick','quote','others','jump','open','top'] as $sgKey)
        data-{{ $sgKey }}="{{ $sg[$sgKey] }}"
    @endforeach>
    <div class="sg-intro">
        <span class="sg-kicker"><svg aria-hidden="true" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7"><circle cx="12" cy="12" r="9"/><path d="M16 8l-2.6 5.4L8 16l2.6-5.4z"/></svg>{{ $sg['hint'] }}</span>
        <h2 id="sg-title">{{ $sg['heading'] }}</h2>
    </div>
    <div class="sg-choices" role="group" aria-labelledby="sg-title" hidden>
        @foreach($sgOptions as $sgKey)
        <button type="button" aria-controls="sg-{{ $sgKey }}" aria-pressed="{{ $loop->first ? 'true' : 'false' }}"><span aria-hidden="true"></span>{{ $sg[$sgKey][0] }}</button>
        @endforeach
    </div>
    <div class="sg-results">
        @foreach($salesGuide['links'] as $sgKey => $sgHref)
        <article class="sg-result" id="sg-{{ $sgKey }}">
            <h3>{{ $sg[$sgKey][0] }}</h3>
            <p>{{ $sg[$sgKey][1] }}</p>
            <a href="{{ $sgHref }}" data-growth-placement="sales-guide" data-growth-cta="product">
                <span>{{ $sgHref === '#main' ? $sg['top'] : (str_starts_with($sgHref, '#') ? $sg['jump'] : $sg['open']) }}</span>
                <svg aria-hidden="true" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M4 12h16m-7-7 7 7-7 7"/></svg>
            </a>
        </article>
        @endforeach
    </div>
</section>
@if(in_array($salesGuide['slug'], ['cloud/object-storage','cloud/block-storage','cloud/storage-box'], true))
<template id="sg-size-template">
    <div class="sg-sizing" data-fits="{{ $sg['fits'] }}" data-small="{{ $sg['small'] }}">
        <label for="sg-size">{{ $sg['size'] }}</label>
        <div><input id="sg-size" inputmode="decimal" type="text" maxlength="16" autocomplete="off" dir="ltr" aria-describedby="sg-size-note sg-size-error"><bdi></bdi></div>
        <small id="sg-size-note">{{ $sg['space'] }}</small>
        <small id="sg-size-error" role="alert" hidden>{{ $sg['invalid'] }}</small>
    </div>
</template>
@endif
