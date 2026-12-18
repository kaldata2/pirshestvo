@php($bg = ! request()->is('en', 'en/*', 'de', 'de/*', 'fr', 'fr/*', 'tr', 'tr/*', 'ru', 'ru/*', 'uk', 'uk/*'))
@php($loc = $bg ? 'bg' : request()->segment(1))
<!doctype html>
<html lang="{{ $loc }}">
<head><meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1"><meta name="robots" content="noindex">
<link rel="icon" href="/favicon.svg" type="image/svg+xml">
<link rel="alternate icon" href="/favicon.ico">
<link rel="apple-touch-icon" href="/apple-touch-icon.png">
<title>{{ $code }} - {{ config('site.brand') }}</title>
<link rel="stylesheet" href="/fonts/fonts.css?v=1"><link rel="stylesheet" href="/themes/default/site.css"></head>
<body><main class="wrap narrow done" style="min-height:100vh;justify-content:center">
  <a href="/" class="brand" aria-label="{{ config('site.brand') }}">@include('partials.logo')</a>
  <span class="eyebrow">{{ $code }}</span>
  <h1>{{ __($code == 404 ? 'shop.err_404_title' : 'shop.err_title', [], $loc) }}</h1>
  <p class="lead">{{ __($code == 404 ? 'shop.err_404_text' : 'shop.err_text', [], $loc) }}</p>
  <div class="btns"><a href="{{ $bg ? '/' : '/'.$loc }}" class="btn btn-gold">{{ __('shop.back_home', [], $loc) }}</a><a href="{{ ($bg ? '' : '/'.$loc).'/menu' }}" class="btn btn-line">{{ __('shop.nav_menu', [], $loc) }}</a></div>
</main></body></html>
