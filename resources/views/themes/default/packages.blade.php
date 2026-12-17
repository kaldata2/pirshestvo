@extends('theme::layout')
@section('title', __('extra.pkg_title'))
@section('meta_title', __('seo.packages_title'))
@section('description', __('seo.packages_desc'))
@php($crumbs = [[__('shop.home'), lr('home')], [__('extra.pkg_title'), lr('packages')]])
@section('schema'){!! \App\Support\Seo::breadcrumbs($crumbs) !!}{!! \App\Support\Seo::packageList($packages) !!}@endsection

@section('content')
@include('theme::partials.crumbs')
<section class="wrap page-head">
  <h1>{{ __('extra.pkg_title') }}</h1>
  <p class="muted">{{ __('extra.pkg_lead') }}</p>
</section>
<section class="wrap block">
  @if ($packages->isEmpty())
    <p class="empty">{{ __('extra.pkg_empty') }}</p>
  @else
    <div class="grid3">@foreach ($packages as $package)@include('theme::partials.package-card')@endforeach</div>
  @endif
  <div class="card pad pkg-how">
    <div><span class="num">1</span><strong>{{ __('extra.pkg_how1') }}</strong><span class="muted small">{{ __('extra.pkg_how1_t') }}</span></div>
    <div><span class="num">2</span><strong>{{ __('extra.pkg_how2') }}</strong><span class="muted small">{{ __('extra.pkg_how2_t') }}</span></div>
    <div><span class="num">3</span><strong>{{ __('extra.pkg_how3') }}</strong><span class="muted small">{{ __('extra.pkg_how3_t') }}</span></div>
  </div>
</section>
@endsection
