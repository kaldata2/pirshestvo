@extends('theme::layout')
@section('title', __('shop.cart_title'))

@section('noindex', '1')
@section('content')
<section class="wrap page-head"><h1>{{ __('shop.cart_title') }}</h1></section>
<section class="wrap">
@if ($totals['lines']->isEmpty())
  <div class="empty"><p>{{ __('shop.cart_empty') }}</p><a href="{{ lr('menu') }}" class="btn btn-gold">{{ __('shop.continue_shopping') }}</a></div>
@else
  <div class="two-col">
    <div class="lines">
      @foreach ($totals['lines'] as $line)
        @php($field = $line->type === 'set' ? 'set' : 'product')
        <div class="line card">
          <a href="{{ $line->url }}" class="line-img">@if ($line->image)<img src="{{ $line->image }}" alt="">@endif</a>
          <div class="line-info">
            <a href="{{ $line->url }}" class="line-name">{{ $line->name }}</a>
            <span class="muted">{{ $line->unit }}@if ($line->type === 'set') · {{ trans_choice('extra.persons', $line->qty, ['n' => $line->qty]) }}@endif</span>
            @if ($line->details)<ul class="line-details">@foreach ($line->details as $d)<li><span>{{ $d['slot'] }}:</span> {{ $d['product'] }}</li>@endforeach</ul>@endif
          </div>
          @php($step = $line->type === 'set' ? 5 : 1)
          <form method="post" action="{{ lr('cart.update') }}" class="qty qty-sm">@csrf
            <input type="hidden" name="{{ $field }}" value="{{ $line->key }}">
            <button name="qty" value="{{ max($line->type === 'set' ? $line->package->min_persons : 0, $line->qty - $step) }}" aria-label="{{ __('extra.qty_minus') }}">−</button><span>{{ $line->qty }}</span><button name="qty" value="{{ $line->qty + $step }}" aria-label="{{ __('extra.qty_plus') }}">+</button>
          </form>
          <strong class="line-total">{{ money($line->total) }}</strong>
          <form method="post" action="{{ lr('cart.update') }}">@csrf<input type="hidden" name="{{ $field }}" value="{{ $line->key }}"><button name="qty" value="0" class="link-btn">{{ __('shop.remove') }}</button></form>
        </div>
      @endforeach

      @if ($upsell->isNotEmpty())
        <h2 class="sub">{{ __('shop.upsell') }}</h2>
        <div class="grid4 grid-small">@foreach ($upsell as $product)@include('theme::partials.product-card')@endforeach</div>
      @endif
    </div>

    <aside class="card summary">
      @php($free = (int) setting('mkt.free_delivery_cents', 0))
      @if ($free)
        <div class="progress"><span style="width:{{ min(100, round($totals['subtotal'] * 100 / $free)) }}%"></span></div>
        <p class="muted small">{{ $totals['subtotal'] >= $free ? __('shop.free_delivery_ok') : __('shop.free_delivery_left', ['sum' => money($free - $totals['subtotal'])]) }}</p>
      @endif
      @include('theme::partials.totals')
      @if ($totals['voucher'])
      <form method="post" action="{{ lr('cart.coupon') }}" class="coupon">@csrf<input type="hidden" name="remove_voucher" value="1"><span class="chip on">{{ $totals['voucher']->code }}</span><span class="muted small">{{ __('extra.voucher_balance', ['sum' => money($totals['voucher']->balance_cents)]) }}</span><button class="link-btn">{{ __('shop.coupon_remove') }}</button></form>
      @endif
      <form method="post" action="{{ lr('cart.coupon') }}" class="coupon">@csrf
        @if ($totals['coupon'])
          <input type="hidden" name="code" value=""><span class="chip on">{{ $totals['coupon']->code }}</span><button class="link-btn">{{ __('shop.coupon_remove') }}</button>
        @else
          <input name="code" class="input" placeholder="{{ __('shop.coupon') }}" value="{{ old('code') }}"><button class="btn btn-line btn-sm">{{ __('shop.coupon_apply') }}</button>
        @endif
      </form>
      @error('code')<p class="err">{{ $message }}</p>@enderror
      @if ($totals['subtotal'] < $totals['min_order'])<p class="err">{{ __('shop.min_order', ['sum' => money($totals['min_order'])]) }}</p>@endif
      <a href="{{ lr('checkout') }}" @class(['btn', 'btn-gold', 'btn-block', 'disabled' => $totals['subtotal'] < $totals['min_order']])>{{ __('shop.to_checkout') }}</a>
    </aside>
  </div>
@endif
</section>
@endsection
