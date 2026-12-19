@extends('theme::layout')
@section('title', __('extra.dz_title'))
@section('meta_title', __('seo.delivery_title'))
@section('description', __('seo.delivery_desc'))
@php($crumbs = [[__('shop.home'), lr('home')], [__('extra.dz_title'), lr('delivery')]])
@section('schema'){!! \App\Support\Seo::breadcrumbs($crumbs) !!}@endsection

@section('content')
@include('theme::partials.crumbs')
<section class="wrap page-head">
  <h1>{{ __('extra.dz_title') }}</h1>
  <p class="muted">{{ __('extra.dz_lead') }}</p>
</section>
<section @class(['wrap', 'dz-wrap', 'has-map' => $map])>
  <div class="dz-side">
    @if ($map)
    <form class="card fstep" onsubmit="return false">
      <h2 class="sub">{{ __('extra.dz_check') }}</h2>
      <label class="fld"><span>{{ __('shop.address') }}</span>
        <div class="coupon"><input class="input" name="address" data-addr-check="dz-out" placeholder="{{ __('shop.address_ph') }}" autocomplete="street-address"><button type="button" class="btn btn-gold btn-sm" data-addr-run>{{ __('extra.dz_check_btn') }}</button></div>
      </label>
      <p id="dz-out" class="dz-result" hidden aria-live="polite"></p>
    </form>
    @endif
    <div class="dz-list">
      @foreach ($zones as $z)
        <div class="card dz-zone">
          <div><strong>{{ $z->tr('name') }}</strong>@if ($z->radius_km)<small class="muted">{{ __('extra.dz_upto', ['km' => \App\Http\Controllers\DeliveryController::km((float) $z->radius_km)]) }}</small>@endif</div>
          <div class="dz-zone-r"><b>{{ $z->fee_cents ? money($z->fee_cents) : __('extra.dz_free') }}</b>
            @if ($z->free_from_cents)<small class="muted">{{ __('extra.dz_free_from', ['sum' => money($z->free_from_cents)]) }}</small>@endif
            @if ($z->min_order_cents)<small class="muted">{{ __('extra.dz_min', ['sum' => money($z->min_order_cents)]) }}</small>@endif</div>
        </div>
      @endforeach
      @if (setting('shop.pickup', true))<div class="card dz-zone"><div><strong>{{ __('shop.pickup') }}</strong><small class="muted">{{ \App\Support\LocalText::name(setting('contact.address')) ?: __('shop.pickup_text') }}</small></div><div class="dz-zone-r"><b>{{ __('extra.dz_free') }}</b></div></div>@endif
    </div>
    <p class="muted small">{{ __('extra.dz_outside_note') }} <a href="{{ lr('contacts') }}">{{ __('shop.nav_contacts') }}</a></p>
  </div>
  @if ($map)<div class="dz-mapcol">@include('theme::partials.delivery-map')</div>@endif
</section>
@include('theme::partials.address-check')
@endsection
