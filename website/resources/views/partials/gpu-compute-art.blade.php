@php
  $gpuVisual = $gpuVisual ?? static fn (string $key, string $legacy): string => $legacy;
@endphp
<div class="gpu-compute-art" aria-hidden="true">
  <div class="gpu-art-caption"><span>{{ $gpuVisual('art_brand', 'SERVERNET / GPU CLOUD') }}</span><span>{{ $gpuVisual('art_compute', '01 — COMPUTE') }}</span></div>
  <svg class="gpu-compute-svg" viewBox="0 0 560 350" fill="none" focusable="false">
    <path d="m22 230 258-140 258 140-258 105Z" stroke="currentColor" opacity=".08"/>
    <path d="m78 215 202-108 202 108-202 83Z" stroke="currentColor" opacity=".14"/>
    <path class="gpu-art-flow" d="M58 115 183 182M502 115 377 182M280 281v48" stroke="currentColor" stroke-width="2" stroke-dasharray="5 12" opacity=".55"/>
    <path d="m156 183 124-61 124 61v33l-124 61-124-61Z" fill="var(--surface)" stroke="currentColor" stroke-opacity=".3"/>
    <path d="m156 183 124 61 124-61M280 244v33" stroke="currentColor" opacity=".4"/>
    <path d="m172 159 108-54 108 54v28l-108 54-108-54Z" fill="var(--surface)" stroke="currentColor" stroke-opacity=".5"/>
    <path d="m172 159 108 54 108-54M280 213v28" stroke="currentColor" opacity=".5"/>
    <g class="gpu-art-float">
      <path d="m197 129 83-42 83 42v27l-83 42-83-42Z" fill="var(--surface)" stroke="currentColor" stroke-width="1.5"/>
      <path d="m197 129 83 42 83-42-83-42Z" fill="currentColor" opacity=".12"/>
      <path d="m197 129 83 42 83-42M280 171v27" stroke="currentColor" opacity=".7"/>
      <text x="280" y="139" text-anchor="middle" fill="currentColor" font-family="system-ui,sans-serif" font-size="27" font-weight="700" letter-spacing="4">GPU</text>
    </g>
    <g stroke="currentColor" opacity=".4"><path d="m181 206 10 5m2-23 10 5m-10 19 10 5m2-23 10 5m-10 19 10 5m2-23 10 5m-10 19 10 5m2-23 10 5m-10 19 10 5"/><path d="m378 206-10 5m-2-23-10 5m10 19-10 5m-2-23-10 5m10 19-10 5m-2-23-10 5m10 19-10 5m-2-23-10 5m10 19-10 5"/></g>
  </svg>
  <div class="gpu-art-satellite gpu-art-satellite-a">@include('partials.gpu-app-art', ['art'=>'ollama'])<span>{{ $gpuVisual('language', 'LANGUAGE') }}</span></div>
  <div class="gpu-art-satellite gpu-art-satellite-b">@include('partials.gpu-app-art', ['art'=>'comfyui'])<span>{{ $gpuVisual('vision', 'VISION') }}</span></div>
  <div class="gpu-art-satellite gpu-art-satellite-c">@include('partials.gpu-app-art', ['art'=>'jupyter'])<span>{{ $gpuVisual('notebooks', 'NOTEBOOKS') }}</span></div>
  <div class="gpu-art-caption gpu-art-caption-bottom"><span>{{ $gpuVisual('art_caption', 'YOUR IDEAS. YOUR ENVIRONMENT.') }}</span><span>{{ $gpuVisual('ai_ml', 'AI / ML') }}</span></div>
</div>
