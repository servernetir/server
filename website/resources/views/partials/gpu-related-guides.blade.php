@php
    $gpuAvailableGuides = array_filter($gpuGuideLinks, static function (string $slug) use ($gpuDecisionPosts): bool {
        return isset($gpuDecisionPosts[$slug]) && empty($gpuDecisionPosts[$slug]['untranslated']);
    }, ARRAY_FILTER_USE_KEY);
@endphp
@if($gpuAvailableGuides)
<aside class="growth-guides" aria-label="{{ $gpuText('gpu.related_label') }}">
  <h2>{{ $gpuText('gpu.related_heading') }}</h2>
  <ul>
    @foreach($gpuAvailableGuides as $guideSlug => $guideLabel)
      <li><a href="{{ lroute('blog', $guideSlug) }}" hreflang="en">{{ $gpuDecision[$guideLabel].$gpuEnglishSuffix }}</a></li>
    @endforeach
  </ul>
</aside>
<style>
.growth-guides{margin:28px auto;padding:22px;max-width:1080px;border:1px solid var(--line);border-radius:16px;background:var(--surface);overflow-wrap:anywhere}
.growth-guides h2{font-size:20px;margin:0 0 12px}.growth-guides ul{padding-inline-start:22px;display:grid;gap:12px}.growth-guides a{color:var(--cyan);text-decoration:underline;text-underline-offset:4px;line-height:1.9}.growth-guides a:focus-visible{outline:2px solid currentColor;outline-offset:4px}
</style>
@endif
