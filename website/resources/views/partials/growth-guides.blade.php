@php
    $growthIndex = collect($growthPosts ?? app(\App\Services\BlogRepository::class)->index())->keyBy('slug');
    $growthEnglish = $editorialHandoff ?? false;
    $growthLinks = [];
    foreach (config('growth.'.($growthPage ?? ''), []) as $growthLink) {
        if (isset($growthLink['post'])) {
            $growthPost = $growthIndex->get($growthLink['post']);
            if (! $growthPost || ! empty($growthPost['untranslated'])) { continue; }
            $growthLinks[] = ['href' => lroute('blog', $growthLink['post']), 'title' => $growthPost['title'], 'en' => $growthEnglish];
        } else {
            $href = $growthEnglish
                ? \App\Http\Middleware\ConsoleHost::siteUrl(route('en.'.$growthLink['route'], $growthLink['parameters'] ?? [], false))
                : lroute($growthLink['route'], $growthLink['parameters'] ?? []);
            $title = $growthEnglish && $growthLink['route'] === 'gpu' ? __('vps-hourly-public.related_gpu') : lc($growthLink['title']);
            $growthLinks[] = ['href' => $href, 'title' => $title, 'en_destination' => $growthEnglish];
        }
    }
@endphp
@if($growthLinks)
<aside class="growth-guides" aria-label="{{ $growthEnglish ? __('vps-hourly-public.related_label') : lc(['fa' => 'راهنما و انتخاب مرتبط', 'en' => 'Related guides and options', 'tr' => 'İlgili rehberler ve seçenekler']) }}">
  <h2>{{ $growthEnglish ? __('vps-hourly-public.related_heading') : lc(['fa' => 'برای قدم بعدی', 'en' => 'Your next step', 'tr' => 'Sonraki adımınız']) }}</h2>
  <ul>@foreach($growthLinks as $growthLink)<li><a href="{{ $growthLink['href'] }}" @if(($growthLink['en'] ?? false) || ($growthLink['en_destination'] ?? false)) hreflang="en" @endif @if($growthLink['en'] ?? false) lang="en" @endif>{{ $growthLink['title'] }}@if(($growthLink['en'] ?? false) || ($growthLink['en_destination'] ?? false)) <small lang="en">(EN)</small>@endif</a></li>@endforeach</ul>
</aside>
<style>
.growth-guides{margin:28px auto;padding:22px;max-width:1080px;border:1px solid var(--line);border-radius:16px;background:var(--surface);overflow-wrap:anywhere}
.growth-guides h2{font-size:20px;margin:0 0 12px}.growth-guides ul{padding-inline-start:22px;display:grid;gap:12px}.growth-guides a{color:var(--cyan);text-decoration:underline;text-underline-offset:4px;line-height:1.9}.growth-guides a:focus-visible{outline:2px solid currentColor;outline-offset:4px}
</style>
@endif
