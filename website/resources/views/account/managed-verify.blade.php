@extends('panel.layout')
@section('title','ServerNet Verify')
@section('panel')
@include('partials.verify')
@if($legacy)
  <a class="pnl-btn" href="{{ route('account.identity') }}">{{ $vc['legacy'] }} ↗</a>
@endif
@endsection
