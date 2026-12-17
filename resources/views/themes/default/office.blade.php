@extends('theme::layout')
@section('title', __('shop.office_title'))
@section('meta_title', __('seo.office_title'))
@section('description', __('seo.office_desc'))
@section('schema'){!! \App\Support\Seo::service(__('seo.service_office'), __('seo.office_desc'), lr('office')) !!}{!! \App\Support\Seo::breadcrumbs([[__('shop.home'), lr('home')], [__('shop.office_title'), lr('office')]]) !!}@endsection

@section('content')
<section class="wrap page-head"><h1>{{ __('shop.office_title') }}</h1><p class="muted">{{ __('shop.office_lead') }}</p></section>
<section class="wrap grid3 paths">
  @foreach (['doc' => 'office_b1', 'truck' => 'office_b2', 'case' => 'office_b3'] as $icon => $k)
    <div class="card path"><span class="ico">@include('theme::partials.icon', ['name' => $icon])</span><h3>{{ __('shop.'.$k) }}</h3></div>
  @endforeach
</section>
@if ($products->isNotEmpty())
<section class="wrap block"><div class="grid4">@foreach ($products as $product)@include('theme::partials.product-card')@endforeach</div></section>
@endif
<section class="wrap block"><div class="calc calc-teaser"><div><h2>{{ __('shop.office_cta') }}</h2></div><a href="{{ lr('events') }}" class="btn btn-gold">{{ __('shop.hero_offer') }}</a></div></section>
@endsection
