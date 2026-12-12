@extends('layouts.site')
@section('title','ServerNet Verify | '.$vc['title'])
@section('description',$vc['lead'])
@push('head')
<script type="application/ld+json">{!! json_encode(['@'.'context'=>'https://schema.org','@type'=>'WebPage','name'=>'ServerNet Verify | '.$vc['title'],'description'=>$vc['lead'],'inLanguage'=>$vl,'url'=>$verifyAlternates[$vl],'publisher'=>['@type'=>'Organization','name'=>'ServerNet']], JSON_UNESCAPED_UNICODE|JSON_HEX_TAG) !!}</script>
@endpush
@section('content')
<div class="container" style="padding-block:clamp(24px,4vw,70px)">
  @include('partials.verify')
</div>
@endsection
