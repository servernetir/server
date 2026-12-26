@php
    // Route names and slugs are editorial choices. Never build links from form data.
    [$topic, $toolProduct, $primary, $reading] = match ($slug) {
        'jalali-converter', 'date-difference', 'date-calculator', 'timestamp-converter' =>
            ['calendar', 'n8n', ['cloud.location', 'n8n'], ['blog', 'n8n-automation-for-business']],
        'age-calculator' =>
            ['birthday', null, ['webtools', 'date-difference'], null],
        'ip', 'ping', 'global-ping', 'speedtest' =>
            ['latency', 'vps', ['vps.hourly'], ['webtools', 'vps-hourly-vs-monthly']],
        'json-formatter', 'json-tree' =>
            ['payload', 'vps', ['vps.hourly'], ['hosting', 'python']],
        'vps-hourly-vs-monthly' =>
            ['compute', 'cloud', ['cloud.index'], ['blog', 'hourly-vs-monthly-billing']],
        'comfyui-gpu-cost' =>
            ['render', 'gpu', ['gpu'], ['blog', 'comfyui-hourly-gpu-guide']],
        'ai-token-cost' =>
            ['tokens', 'ai', ['ai.compare'], ['ai.docs']],
        'whois', 'domain-ideas' =>
            ['names', 'domain', ['domain.search'], ['blog', 'choosing-a-domain-extension']],
        'qr-generator', 'barcode-generator' =>
            ['domain', 'domain', ['domain.search'], null],
        'jwt-decoder', 'base64', 'hash-generator', 'uuid-generator', 'password-generator', 'byte-converter' =>
            ['vps', 'vps', ['vps.hourly'], null],
        default => in_array($catKey ?? '', ['web', 'design', 'image'], true) || $slug === 'seo'
            ? ['hosting', 'hosting', ['hosting', 'linux'], null]
            : ['project', 'project', ['hosting', 'linux'], null],
    };

    // International routes can fall back to English while a translation is offline.
    $localLink = static function (array $route): ?string {
        $language = app()->getLocale();
        $url = in_array($language, \App\Support\InternationalMarket::PILOT_LOCALES, true)
            ? \App\Support\InternationalMarket::sharedHomeLink($language, ...$route)
            : lroute(...$route);
        $path = parse_url($url, PHP_URL_PATH);
        if (!is_string($path) || $path === request()->getPathInfo()) {
            return null;
        }
        return \App\Support\InternationalMarket::localeFromPath($path) === $language ? $url : null;
    };
    $toolProductUrl = $localLink($primary);
    $readMore = $reading ? $localLink($reading) : null;
    $statusLink = $toolProduct ? $localLink(['status']) : null;
    $slaLink = $toolProduct ? $localLink(['sla']) : null;
@endphp

@if($toolProductUrl)
@push('head')
<link rel="stylesheet" href="{{ asset_ver('assets/css/tool-next-step.css') }}">
@endpush

<section class="tool-next-step" aria-labelledby="tool-next-step-title">
  <div>
    <p class="tool-next-step-label">{{ __($toolProduct ? 'tool-next-step.label' : 'tool-next-step.after_calculation') }}</p>
    <h2 id="tool-next-step-title">{{ __('tool-next-step.'.$topic.'.title') }}</h2>
    <p>{{ __('tool-next-step.'.$topic.'.description') }}</p>
    @if($readMore && $readMore !== $toolProductUrl)
      <p><a href="{{ $readMore }}" style="text-decoration:underline;text-underline-offset:3px">{{ __('tool-next-step.'.$topic.'.related') }}</a></p>
    @endif
  </div>
  <div class="tool-next-step-actions">
    @if($toolProduct)
    <a class="btn btn-primary" href="{{ $toolProductUrl }}"
       data-tool-product="{{ $toolProduct }}" data-tool-slug="{{ $slug }}">{{ __('tool-next-step.'.$topic.'.action') }}</a>
    @if($statusLink && $slaLink)
    <nav aria-label="{{ __('tool-next-step.service_information') }}">
      <a href="{{ $statusLink }}">{{ __('tool-next-step.status') }}</a>
      <span aria-hidden="true">·</span>
      <a href="{{ $slaLink }}">{{ __('tool-next-step.sla') }}</a>
    </nav>
    @endif
    @else
    <a class="btn btn-primary" href="{{ $toolProductUrl }}">{{ __('tool-next-step.'.$topic.'.action') }}</a>
    @endif
  </div>
</section>

<script>
(function () {
  var link = document.querySelector('[data-tool-product]');
  if (!link) return;
  link.addEventListener('click', function () {
    if (window.ServerNetAnalytics) {
      window.ServerNetAnalytics.track('tool_product_click', {
        tool_slug: link.dataset.toolSlug,
        product_family: link.dataset.toolProduct
      });
    }
  });
})();
</script>
@endif
