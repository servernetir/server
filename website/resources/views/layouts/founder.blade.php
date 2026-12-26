<!doctype html>
<html lang="{{ $locale }}" dir="{{ $locale === 'ar' ? 'rtl' : 'ltr' }}">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>@yield('title')</title>
<meta name="description" content="@yield('description')">
<link rel="canonical" href="{{ $altUrls[$locale] }}">
@foreach($altUrls as $lang => $url)
<link rel="alternate" hreflang="{{ $lang }}" href="{{ $url }}">
@endforeach
<link rel="alternate" hreflang="x-default" href="{{ $altUrls['fa'] }}">
<style>body{margin:0;background:#081324;color:#fff;font-family:system-ui,sans-serif}</style>
@stack('head')
</head>
<body>
@include('partials.icons')
<main id="main">@yield('content')</main>
</body>
</html>
