@php
    $seoMeta = \App\Support\AuditViewData::meta();
@endphp
@include('partials.tools._insight-hero')
@include('partials.tools._audit-results', ['reportMode' => false])

<section class="ti-dimensions ti-width" aria-labelledby="ti-categories">
  <h2 id="ti-categories">{{ __('ui.tl_seo_t') }}</h2>
  <ul>
    @foreach($seoMeta['cats'] as $category)
    <li>
      <svg class="icon" aria-hidden="true"><use href="#i-{{ $category['icon'] }}"/></svg>
      <b>{{ $category['t'] }}</b>
      <small>{{ $category['who'] }}</small>
    </li>
    @endforeach
  </ul>
</section>
<script>window.SEO_META = @json($seoMeta);</script>
