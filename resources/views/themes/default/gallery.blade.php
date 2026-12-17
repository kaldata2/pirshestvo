@extends('theme::layout')
@section('title', __('extra.gallery_title'))
@section('meta_title', __('seo.gallery_title'))
@section('description', __('seo.gallery_desc'))
@php($crumbs = [[__('shop.home'), lr('home')], [__('extra.gallery_title'), lr('gallery')]])
@section('schema'){!! \App\Support\Seo::breadcrumbs($crumbs) !!}@endsection

@section('content')
@include('theme::partials.crumbs')
<section class="wrap page-head">
  <h1>{{ __('extra.gallery_title') }}</h1>
  <p class="muted">{{ __('extra.gallery_lead') }}</p>
</section>
<section class="wrap albums">
  @forelse ($albums as $a)
    <a href="{{ lr('album', $a->slug) }}" class="card album">
      @if ($cover = $a->coverUrl())<img src="{{ $cover }}" alt="{{ $a->tr('title') }}" loading="lazy">@endif
      <span class="album-txt"><strong>{{ $a->tr('title') }}</strong><span class="muted">@if ($a->event_date){{ $a->event_date->format('d.m.Y') }} · @endif{{ trans_choice('extra.gallery_photos', $a->photos->count(), ['n' => $a->photos->count()]) }}</span></span>
    </a>
  @empty
    <p class="empty">{{ __('extra.gallery_empty') }}</p>
  @endforelse
</section>
@endsection
