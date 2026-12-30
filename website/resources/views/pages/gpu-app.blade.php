@extends('layouts.site')

@php
  $n = fn ($v) => app()->getLocale() === 'fa' ? fa_num((string) $v) : (string) $v;
  $words = ['model' => $model, 'hours' => $n($minHours)];
  $t = fn (string $key) => __('gpu-app.'.$key, $words);
  $own = fn (string $key) => $t($app.'.'.$key);
  $list = fn (string $key) => array_map(fn (string $line) => strtr($line, [':model' => $model, ':hours' => $n($minHours)]), (array) __('gpu-app.'.$key));
  $order = fn (array $row) => lroute('gpu').'?card='.rawurlencode($row['slug']).'&app='.$app.'#gpu-configure';
  $cheapest = collect($rows)->sortBy('hourly_raw')->first();
  $metaD = $cheapest ? __('gpu-app.'.$app.'.desc', $words + ['price' => $cheapest['hourly']]) : $own('desc_nop');
  $faq = $list($app.'.faq');
  $url = lroute('gpu.app', ['app' => $app]);
@endphp
@section('title', $own('title'))
@section('description', $metaD)

@section('content')
<script type="application/ld+json">{!! schema_ld(['itemListElement' => [
  ['@type' => 'ListItem', 'position' => 1, 'name' => __('ui.brand'), 'item' => lroute('home')],
  ['@type' => 'ListItem', 'position' => 2, 'name' => __('ui.gpu_h1'), 'item' => lroute('gpu')],
  ['@type' => 'ListItem', 'position' => 3, 'name' => $name, 'item' => $url],
]], 'BreadcrumbList') !!}</script>
<script type="application/ld+json">{!! schema_ld([
  'name' => $own('h1'), 'description' => $metaD, 'serviceType' => __('ui.gpu_h1'), 'url' => $url,
  'provider' => ['@id' => rtrim((string) config('app.url'), '/').'/#organization'],
], 'Service') !!}</script>
<script type="application/ld+json">{!! schema_ld(['mainEntity' => array_map(fn (array $pair) => [
  '@type' => 'Question', 'name' => $pair[0], 'acceptedAnswer' => ['@type' => 'Answer', 'text' => $pair[1]],
], array_chunk($faq, 2))], 'FAQPage') !!}</script>

<section class="section gcd">
  <div class="container">
    <nav class="blog-crumbs">
      <a href="{{ lroute('home') }}">{{ __('ui.brand') }}</a><span>/</span>
      <a href="{{ lroute('gpu') }}">{{ __('ui.gpu_h1') }}</a><span>/</span>
      <span><bdi dir="ltr">{{ $name }}</bdi></span>
    </nav>
    <h1>{{ $own('h1') }}</h1>
    <p class="gcd-lead">{{ $own('lead') }}</p>

    <h2 id="price">{{ $own('price_title') }}</h2>
    @if($rows)
      <div class="gcd-box"><table>
        <thead><tr><th scope="col">{{ $t('card') }}</th><th scope="col">{{ $t('vram') }}</th><th scope="col">{{ $own('fits') }}</th><th scope="col">{{ $t('hour') }}</th><th scope="col">{{ $t('day') }}</th></tr></thead>
        <tbody>
          @foreach($rows as $row)
            <tr><th scope="row"><a href="{{ $order($row) }}"><bdi dir="ltr">{{ $row['name'] }}</bdi></a></th>
              <td><bdi dir="ltr">{{ $row['vram'] }} GB</bdi></td>
              <td>@if($app === 'ollama')<bdi dir="ltr">{{ $row['model'] }}B</bdi>@else{{ $own('size_'.($row['vram'] < 12 ? 's' : ($row['vram'] < 24 ? 'm' : 'l'))) }}@endif</td>
              <td><b>{{ $row['hourly'] }}</b></td><td>{{ cloud_price($row['hourly_raw'] * 24) }}</td></tr>
          @endforeach
        </tbody>
      </table></div>
      <p class="gcd-note">{{ $own('fits_note') }}</p>
    @else
      <p>{{ $t('unlisted') }}</p>
    @endif
    <p class="gcd-actions">
      @if($cheapest)<a class="btn btn-primary" href="{{ $order(collect($rows)->firstWhere('vram', 12) ?? $cheapest) }}">{{ $own('configure') }}</a>@endif
      <a href="{{ lroute('gpu') }}">{{ $t('all_cards') }}</a>
    </p>

    <h2>{{ $t('includes_title') }}</h2>
    <ul>@foreach($list($app.'.includes') as $line)<li>{{ $line }}</li>@endforeach</ul>

    <h2>{{ $t('start_title') }}</h2>
    <ol>@foreach($list($app.'.steps') as $line)<li>{{ $line }}</li>@endforeach</ol>

    @if($app === 'ollama')
      <h2>{{ $own('api_title') }}</h2>
      <p>{{ $own('api_text') }}</p>
      <div class="gcd-box"><pre dir="ltr"><code>curl https://YOUR-SERVICE-ADDRESS/v1/chat/completions \
  -H "X-SN-Token: YOUR_TOKEN" \
  -H "Content-Type: application/json" \
  -d '{"model": "{{ $model }}", "messages": [{"role": "user", "content": "Hello"}]}'</code></pre></div>
      <p style="margin-top:20px">{{ $own('pull_text') }}</p>
      <div class="gcd-box"><pre dir="ltr"><code>curl https://YOUR-SERVICE-ADDRESS/api/pull \
  -H "X-SN-Token: YOUR_TOKEN" \
  -d '{"model": "MODEL_NAME"}'</code></pre></div>
    @elseif($app === 'jupyter')
      <h2>{{ $own('api_title') }}</h2>
      <p>{{ $own('api_text') }}</p>
      <div class="gcd-box"><pre dir="ltr"><code>import torch
print(torch.__version__, torch.cuda.get_device_name(0))
print(round(torch.cuda.get_device_properties(0).total_memory / 1e9), "GB")

# after each stage of your training loop
torch.save({"epoch": epoch, "model": model.state_dict()}, f"checkpoint-{epoch}.pt")</code></pre></div>
    @endif

    <h2>{{ $t('limits_title') }}</h2>
    <ul>@foreach($list('limits') as $line)<li>{{ $line }}</li>@endforeach</ul>

    <h2>{{ $t('faq_title') }}</h2>
    @foreach(array_chunk($faq, 2) as [$q, $a])
      <details class="gcd-box gcd-faq"><summary>{{ $q }}</summary><p>{{ $a }}</p></details>
    @endforeach
  </div>
</section>
@include('partials.gpu-guide-styles')
<style>
.gcd ul,.gcd ol{color:var(--muted);line-height:2;margin:0;padding-inline-start:22px;display:grid;gap:6px}
.gcd ul{list-style:disc}.gcd ol{list-style:decimal}
.gcd pre{margin:0;padding:12px 0;font-size:13px;line-height:1.8;overflow-x:auto;text-align:left}
.gcd .gcd-faq{padding:14px 20px;margin-bottom:10px}
.gcd-faq summary{cursor:pointer;font-weight:600;line-height:1.8}
.gcd .gcd-faq p{margin:10px 0 0}
</style>
@endsection
