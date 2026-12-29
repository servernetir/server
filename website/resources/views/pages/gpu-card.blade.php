@extends('layouts.site')

@php
  $n = fn ($v) => app()->getLocale() === 'fa' ? fa_num((string) $v) : (string) $v;
  $words = ['card' => $spec['name'], 'vram' => $n($spec['vram'])];
  $t = fn (string $key) => __('gpu-card.'.$key, $words);
  $orderUrl = lroute('gpu').($offer ? '?card='.rawurlencode($offer['slug']) : '').'#gpu-configure';
  $metaD = $offer ? __('gpu-card.desc', $words + ['price' => $offer['hourly']]) : $t('desc_nop');
@endphp
@section('title', $t('title'))
@section('description', $metaD)

@section('content')
<script type="application/ld+json">{!! schema_ld(['itemListElement' => [
  ['@type' => 'ListItem', 'position' => 1, 'name' => __('ui.brand'), 'item' => lroute('home')],
  ['@type' => 'ListItem', 'position' => 2, 'name' => __('ui.gpu_h1'), 'item' => lroute('gpu')],
  ['@type' => 'ListItem', 'position' => 3, 'name' => $spec['name'], 'item' => lroute('gpu.card', ['card' => $card])],
]], 'BreadcrumbList') !!}</script>
<script type="application/ld+json">{!! schema_ld([
  'name' => $t('h1'), 'description' => $metaD, 'serviceType' => __('ui.gpu_h1'),
  'url' => lroute('gpu.card', ['card' => $card]),
  'provider' => ['@id' => rtrim((string) config('app.url'), '/').'/#organization'],
], 'Service') !!}</script>

<section class="section gcd">
  <div class="container">
    <nav class="blog-crumbs">
      <a href="{{ lroute('home') }}">{{ __('ui.brand') }}</a><span>/</span>
      <a href="{{ lroute('gpu') }}">{{ __('ui.gpu_h1') }}</a><span>/</span>
      <span><bdi dir="ltr">{{ $spec['name'] }}</bdi></span>
    </nav>
    <h1>{{ $t('h1') }}</h1>
    <p class="gcd-lead">{{ $t('lead') }}</p>

    <div class="gcd-box" id="price">
      <h2>{{ $t('price_title') }}</h2>
      @if($offer)
        <table>
          <thead><tr><th scope="col">{{ $t('duration') }}</th><th scope="col">{{ $t('cost') }}</th></tr></thead>
          <tbody>
            @foreach([1, 8, 24] as $hours)
              <tr><th scope="row">{{ $n($hours) }}</th><td><b>{{ cloud_price($offer['hourly_raw'] * $hours) }}</b></td></tr>
            @endforeach
          </tbody>
        </table>
        <p>{{ $t('machine') }}: {{ $n($offer['vcpu']) }} {{ $t('cpu') }} · {{ $n($offer['ram_gb']) }} {{ $t('ram') }} · {{ $n($offer['disk_gb']) }} {{ $t('disk') }}</p>
        @if($apps)<p>{{ $t('apps') }} <bdi dir="ltr">{{ implode(' · ', $apps) }}</bdi></p>@endif
      @else
        <p>{{ $t('unlisted') }}</p>
      @endif
      <p class="gcd-actions">
        @if($offer)<a class="btn btn-primary" href="{{ $orderUrl }}">{{ $t('configure') }}</a>@endif
        <a href="{{ lroute('gpu') }}">{{ $t('all_cards') }}</a>
      </p>
      @if($offer)<p class="gcd-note">{{ __('ui.gpu_min_credit', ['amount' => cloud_price($offer['hourly_raw'] * \App\Models\CloudPlan::HOURLY_START_MIN_HOURS)]) }}</p>@endif
      @if($offer && $offer['interruptible'])<p class="gcd-note"><b>{{ __('ui.gpu_warn_t') }}</b><br>{{ __('ui.gpu_warn_d') }}</p>@endif
    </div>

    <h2>{{ $t('use_title') }}</h2>
    <p>{{ __('gpu-card.use.'.$card) }}</p>

    <h2>{{ $t('specs_title') }}</h2>
    <div class="gcd-box"><table><tbody>
      <tr><th scope="row">{{ $t('arch') }}</th><td><bdi dir="ltr">{{ $spec['arch'] }}</bdi></td></tr>
      <tr><th scope="row">{{ $t('vram') }}</th><td><bdi dir="ltr">{{ $spec['vram'] }} GB</bdi></td></tr>
      <tr><th scope="row">{{ $t('mem_type') }}</th><td><bdi dir="ltr">{{ $spec['memory'] }}</bdi></td></tr>
      <tr><th scope="row">{{ $t('bandwidth') }}</th><td><bdi dir="ltr">{{ $spec['bandwidth'] }} GB/s</bdi></td></tr>
      <tr><th scope="row">{{ $t('cuda') }}</th><td><bdi dir="ltr">{{ number_format($spec['cuda']) }}</bdi></td></tr>
    </tbody></table></div>
    <p class="gcd-note">{{ $t('specs_note') }}</p>

    <h2>{{ $t('models_title') }}</h2>
    <p>{{ $t('models_text') }}</p>
    <div class="gcd-box"><table>
      <thead><tr><th scope="col">{{ $t('model') }}</th><th scope="col">{{ $t('bit4') }}</th><th scope="col">{{ $t('bit16') }}</th></tr></thead>
      <tbody>
        @foreach($models as $m)
          <tr><th scope="row"><bdi dir="ltr">{{ $m['size'] }}B</bdi></th>
            @foreach(['bit4', 'bit16'] as $bits)
              <td class="gcd-{{ $m[$bits]['state'] }}"><bdi dir="ltr">{{ $m[$bits]['gb'] }} GB</bdi><small>{{ $t($m[$bits]['state']) }}</small></td>
            @endforeach
          </tr>
        @endforeach
      </tbody>
    </table></div>

    <h2>{{ $t('compare_title') }}</h2>
    <div class="gcd-box"><table>
      <thead><tr><th scope="col">GPU</th><th scope="col">{{ $t('vram') }}</th><th scope="col">{{ $t('bandwidth') }}</th><th scope="col">{{ $t('price_hour') }}</th></tr></thead>
      <tbody>
        @foreach($specs as $slug => $other)
          <tr><th scope="row">@if($slug === $card)<bdi dir="ltr">{{ $other['name'] }}</bdi>@else<a href="{{ lroute('gpu.card', ['card' => $slug]) }}"><bdi dir="ltr">{{ $other['name'] }}</bdi></a>@endif</th>
            <td><bdi dir="ltr">{{ $other['vram'] }} GB</bdi></td>
            <td><bdi dir="ltr">{{ $other['bandwidth'] }} GB/s</bdi></td>
            <td>{{ $offers[$slug]['hourly'] ?? '—' }}</td></tr>
        @endforeach
      </tbody>
    </table></div>
  </div>
</section>
<style>
.gcd .container{max-width:860px}
.gcd h1{font-size:clamp(26px,4vw,38px);line-height:1.4;margin:18px 0 12px}
.gcd h2{font-size:20px;line-height:1.6;margin:44px 0 12px}
.gcd p{color:var(--muted);line-height:2;margin:0 0 14px}
.gcd .gcd-lead{font-size:16px;margin-bottom:26px}
.gcd-box{border:1px solid var(--line);border-radius:16px;background:var(--surface);padding:6px 20px;overflow-x:auto}
#price.gcd-box{padding:20px}
#price h2{margin:0 0 8px}
.gcd table{width:100%;border-collapse:collapse;font-size:14.5px}
.gcd th,.gcd td{padding:12px 10px;text-align:start;border-bottom:1px solid var(--line);line-height:1.7}
.gcd tbody tr:last-child>*{border-bottom:0}
.gcd thead th{color:var(--muted);font-size:13px}
.gcd td small{display:block;color:var(--muted);font-size:12.5px}
.gcd td.gcd-fits small{color:var(--cyan)}
.gcd .gcd-actions{display:flex;flex-wrap:wrap;align-items:center;gap:12px 24px;margin:18px 0 0}
.gcd-actions a:not(.btn),.gcd table a{color:var(--cyan);text-decoration:underline;text-underline-offset:5px}
.gcd .gcd-note{font-size:13.5px;margin:14px 0 0}
@media(max-width:560px){.gcd th,.gcd td{padding:11px 6px;font-size:13.5px}}
</style>
@endsection
