@extends('theme::layout')
@section('title', __('shop.contacts_title'))

@section('content')
<section class="wrap page-head"><h1>{{ __('shop.contacts_title') }}</h1></section>
<section class="wrap grid3 paths">
  <div class="card path"><span class="ico">@include('theme::partials.icon', ['name' => 'glass'])</span><h3>{{ __('shop.phone') }}</h3><p>@if ($p = setting('contact.phone'))<a href="tel:{{ preg_replace('/\s+/', '', $p) }}">{{ $p }}</a>@else - @endif</p></div>
  <div class="card path"><span class="ico">@include('theme::partials.icon', ['name' => 'doc'])</span><h3>{{ __('shop.write_us') }}</h3><p>@if ($m = setting('contact.email'))<a href="mailto:{{ $m }}">{{ $m }}</a>@else - @endif</p></div>
  <div class="card path"><span class="ico">@include('theme::partials.icon', ['name' => 'truck'])</span><h3>{{ __('shop.hours') }}</h3><p>{{ setting('contact.hours', '-') }}</p><p class="muted">{{ setting('contact.address') }}</p></div>
</section>
@endsection
