@extends('layouts.site')
@php
    $prefix = ['blog' => 'bl', 'docs' => 'dc', 'knowledge' => 'kb'][$section];
    $groups = $section === 'knowledge' ? $copy['groups'] : [$section => $copy['groups'][$section]];
    if (isset($groups['blog'])) {
        $translatedPosts = collect(app(\App\Services\BlogRepository::class)->index())
            ->mapWithKeys(fn (array $post) => [$post['slug'] => [$post['title'], $post['excerpt']]])
            ->all();
        $groups['blog'] = $translatedPosts + $groups['blog'];
    }
    if (isset($groups['docs'])) {
        foreach (app(\App\Services\DocsRepository::class)->tree() as $chapter) {
            foreach ($chapter['items'] as $item) {
                $groups['docs'][$item['slug']] ??= [$item['title'], ''];
            }
        }
    }

@endphp
@section('title', __('ui.'.$prefix.'_title').' — '.__('ui.brand'))
@section('description', __('ui.'.$prefix.'_sub'))
@section('content')
<section class="hero hero-sub docs-hero" style="padding-bottom:34px">
    <div class="container">
        <h1>{{ __('ui.'.$prefix.'_h1a') }} <span class="grad">{{ __('ui.'.$prefix.'_h1b') }}</span></h1>
        <p class="hero-lead">{{ __('ui.'.$prefix.'_sub') }}</p>
        <div class="docs-search">
            <svg class="icon" aria-hidden="true"><use href="#i-search"/></svg>
            <input id="reading-query" type="search" placeholder="{{ $copy['search'] }}" aria-label="{{ $copy['search'] }}">
        </div>
    </div>
</section>
<div class="container" style="padding-bottom:64px">
    @foreach($groups as $kind => $articles)
        <section class="section" data-reading-group style="padding-block:24px">
            <h2>{{ $copy[$kind] }}</h2>
            <div class="docs-cards" style="margin-block:24px">
                @foreach($articles as $slug => [$title, $intro])
                    @php
                        $translated = \App\Support\LocalizedPublicDetails::link(app()->getLocale(), $kind, [$slug]);
                        $articleUrl = $translated ?? route('en.'.$kind, $slug);
                        $articleLabel = $translated ? __('ui.kb_read') : $copy['read'];
                    @endphp
                    <article class="docs-card" data-reading-card>
                        <h3>{{ $title }}</h3>
                        @if($intro !== '')
                            <p style="line-height:1.85;margin-block:12px">{{ $intro }}</p>
                        @endif
                        <a class="buy" hreflang="{{ $translated ? app()->getLocale() : 'en' }}" href="{{ $articleUrl }}" aria-label="{{ $title }} · {{ $articleLabel }}">{{ $articleLabel }} <svg class="icon dir" aria-hidden="true"><use href="#i-arrow"/></svg></a>
                    </article>
                @endforeach
            </div>
            <a class="btn btn-glass" hreflang="en" href="{{ route('en.'.$kind.'.index') }}">{{ $copy['more'] }} · {{ $copy[$kind] }}</a>
        </section>
    @endforeach
    <p id="reading-empty" role="status" hidden>{{ $copy['empty'] }}</p>
</div>
<script>
document.getElementById('reading-query').addEventListener('input', function () {
    const normalize = value => value.normalize('NFKC').toLocaleLowerCase(document.documentElement.lang).trim();
    const term = normalize(this.value);
    let count = 0;
    document.querySelectorAll('[data-reading-group]').forEach(group => {
        let matches = 0;
        group.querySelectorAll('[data-reading-card]').forEach(card => {
            const show = normalize(card.textContent).includes(term);
            card.style.display = show ? '' : 'none';
            if (show) matches++;
        });
        group.hidden = !matches;
        count += matches;
    });
    document.getElementById('reading-empty').hidden = count > 0;
});
</script>
@endsection
