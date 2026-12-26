@php
    // A translated calculator may be deployed separately from the article.
    $calcLang = app()->getLocale();
    $calcTitle = config('webtools.categories.convert.tools.'.$calculatorSlug.'.'.$calcLang.'.t');
    $calcUrl = $calcTitle ? lroute('webtools', $calculatorSlug) : null;
@endphp
@if($calcUrl && \App\Support\InternationalMarket::localeFromPath(parse_url($calcUrl, PHP_URL_PATH)) === $calcLang)
<a href="{{ $calcUrl }}" class="{{ $calculatorClass }}">{{ $calcTitle }}</a>
@endif
