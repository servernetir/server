@extends('panel.layout')
@section('title', __('recovery.title'))
@push('head')
@if($recovery['pending'])<meta http-equiv="refresh" content="15">@endif
@endpush
@section('panel')
<section class="card" style="padding:24px">
  <h1>{{ __('recovery.title') }}</h1>
  <p><a href="{{ lroute('account.cloud.show', $service) }}">{{ __('recovery.back') }}</a></p>
  <p>{{ __('recovery.description') }}</p>
  <p role="note">{{ __('recovery.warning') }}</p>
  @if(session('error'))<p role="alert">{{ session('error') }}</p>@endif
  @if(session('success'))<p role="status">{{ session('success') }}</p>@endif
  @if($errors->any())<p role="alert">{{ $errors->first() }}</p>@endif
  @if($recovery['state'])<p role="status">{{ __('recovery.state_'.$recovery['state']) }}</p>@endif
  @if(!$recovery['available'])<p role="alert">{{ __('recovery.unavailable') }}</p>
  @elseif(!$recovery['points'])<p>{{ __('recovery.empty') }}</p>
  @elseif(!$recovery['pending'])
  <form method="post" action="{{ lroute('account.cloud.recovery.restore', $service) }}">
    @csrf
    <input type="hidden" name="request_id" value="{{ (string) \Illuminate\Support\Str::uuid() }}">
    <p><label for="recovery-point">{{ __('recovery.choose') }}</label></p>
    <select id="recovery-point" name="point" required>
      @foreach($recovery['points'] as $point)
      <option value="{{ $point['key'] }}">{{ gmdate('Y-m-d H:i:s', $point['time']) }} UTC</option>
      @endforeach
    </select>
    <p>{{ __('recovery.stop_first') }}</p>
    <p><label><input type="checkbox" name="acknowledge" value="1" required> {{ __('recovery.acknowledge') }}</label></p>
    <p><label for="recovery-confirm">{{ __('recovery.confirm') }}</label></p>
    <input id="recovery-confirm" name="confirm" autocomplete="off" dir="ltr" pattern="RESTORE" required>
    <p><button type="submit" class="btn">{{ __('recovery.restore') }}</button></p>
  </form>
  @endif
</section>
@endsection
