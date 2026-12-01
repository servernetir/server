@extends('panel.layout')
@section('title', __('browser-push.settings').' — ServerNet')

@section('panel')
@include('account.partials.profile-heading', ['profileTab' => 'notifications'])
@include('account.partials.browser-push', ['pushMode' => 'settings'])
@endsection
