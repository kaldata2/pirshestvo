@extends('theme::layout')
@section('title', $album->tr('title'))
@section('meta_title', $album->tr('title').' - '.__('extra.gallery_title'))
@section('description', \Illuminate\Support\Str::limit(trim(($album->tr('description') ? rtrim($album->tr('description'), '.').'. ' : '').__('seo.gallery_desc')), 158))
@if ($cover = $album->coverUrl())@section('og_image', $cover)@endif
@php($crumbs = [[__('shop.home'), lr('home')], [__('extra.gallery_title'), lr('gallery')], [$album->tr('title'), lr('album', $album->slug)]])
@section('schema'){!! \App\Support\Seo::breadcrumbs($crumbs) !!}{!! \App\Support\Seo::gallery($album) !!}@endsection

@section('content')
@include('theme::partials.crumbs')
<section class="wrap page-head">
  <h1>{{ $album->tr('title') }}</h1>
  @if ($album->event_date || $album->tr('description'))<p class="muted">@if ($album->event_date){{ $album->event_date->format('d.m.Y') }}. @endif{{ $album->tr('description') }}</p>@endif
</section>
<section class="wrap photos" data-lightbox>
  @foreach ($album->photos as $p)
    <a href="{{ asset('storage/'.$p->path) }}" class="photo"><img src="{{ asset('storage/'.$p->path) }}" alt="{{ $p->tr('alt') ?: $album->tr('title') }}" loading="lazy"></a>
  @endforeach
</section>
<section class="wrap block center">@include('theme::partials.share', ['title' => $album->tr('title'), 'url' => lr('album', $album->slug)])<a href="{{ lr('events') }}" class="btn btn-gold">{{ __('shop.hero_offer') }}</a></section>
@include('theme::partials.lightbox')
@endsection
