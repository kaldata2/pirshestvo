@extends('theme::layout')
@section('title', __('extra.acc_order_title', ['number' => $order->number]))
@section('noindex', '1')
@section('content')
@php($crumbs = [[__('shop.account'), lr('account')], ['#'.$order->number, lr('account.order', $order->number)]])
@include('theme::partials.crumbs')
<section class="wrap page-head acc-head">
  <div>
    <h1>{{ __('extra.acc_order_title', ['number' => $order->number]) }}</h1>
    <p class="muted">{{ __('extra.acc_ordered_on', ['date' => $order->created_at->timezone(config('app.timezone'))->format('d.m.Y, H:i')]) }}</p>
  </div>
  <form method="post" action="{{ lr('reorder', $order->number) }}">@csrf<button class="btn btn-gold">@include('theme::partials.icon', ['name' => 'cart', 'size' => 18]){{ __('shop.reorder') }}</button></form>
</section>

<section class="wrap">
  {{-- Докъде е стигнала поръчката --}}
  @if ($order->status === 'cancelled')
    <p class="flash flash-bad" style="margin-top:0">{{ __('shop.order_status.cancelled') }}</p>
  @else
    @php($steps = ['new', 'confirmed', 'preparing', 'delivering', 'done'])
    @php($at = array_search($order->status, $steps, true))
    <ol class="ostep" aria-label="{{ __('extra.acc_progress') }}">
      @foreach ($steps as $i => $st)
        <li @class(['done' => $i < $at, 'now' => $i === $at])><span class="ostep-dot">@if ($i < $at)@include('theme::partials.icon', ['name' => 'check', 'size' => 14])@else{{ $i + 1 }}@endif</span><span>{{ __('shop.order_status.'.$st) }}</span></li>
      @endforeach
    </ol>
  @endif
</section>

<section class="wrap two-col">
  <div class="steps-form">
    <div class="card fstep">
      <h2 class="sub">{{ __('extra.acc_items') }}</h2>
      @foreach ($order->items as $i)
        <div class="oitem">
          @php($img = $i->package?->imageUrl() ?? $i->product?->imageUrl())
          <span class="line-img">@if ($img)<img src="{{ $img }}" alt="">@endif</span>
          <div>
            @if ($i->package)<a href="{{ lr('package', $i->package->slug) }}" class="line-name">{{ $i->label() }}</a>
            @elseif ($i->product)<a href="{{ lr('product', $i->product->slug) }}" class="line-name">{{ $i->label() }}</a>
            @else<span class="line-name">{{ $i->label() }}</span>@endif
            @if ($lines = $i->detailLines())<ul class="line-details">@foreach ($lines as $d)<li><span>{{ $d['slot'] }}:</span> {{ $d['product'] }}</li>@endforeach</ul>@endif
          </div>
          <strong class="line-total">{{ money($i->total_cents) }}</strong>
        </div>
      @endforeach
    </div>

    <div class="card fstep">
      <h2 class="sub">{{ __('shop.step_delivery') }}</h2>
      <dl class="odl">
        <dt>{{ __('shop.date') }}</dt><dd>{{ $order->delivery_date->format('d.m.Y') }}, {{ $order->delivery_slot }}</dd>
        @if ($order->delivery_method === 'pickup')
          <dt>{{ __('shop.pickup') }}</dt><dd>{{ \App\Support\LocalText::name(setting('contact.address')) ?: __('shop.pickup_text') }}</dd>
        @else
          <dt>{{ __('shop.address') }}</dt><dd>{{ $order->address }}@if ($order->address_details)<br><span class="muted">{{ $order->address_details }}</span>@endif</dd>
          @if ($order->zone)<dt>{{ __('shop.zone') }}</dt><dd>{{ $order->zone->tr('name') }}</dd>@endif
        @endif
        <dt>{{ __('shop.step_payment') }}</dt><dd>{{ __('shop.pay_'.$order->payment_method) }} · {{ __('extra.pay_status.'.$order->payment_status) }}</dd>
        @if ($order->notes)<dt>{{ __('shop.notes') }}</dt><dd>{{ $order->notes }}</dd>@endif
      </dl>
    </div>
  </div>

  <aside class="card summary">
    <h2 class="sub">{{ __('shop.summary') }}</h2>
    <div class="sum-line"><span>{{ __('shop.subtotal') }}</span><span>{{ money($order->subtotal_cents) }}</span></div>
    @if ($order->discount_cents)<div class="sum-line"><span>{{ __('shop.discount') }}@if ($order->coupon_code) ({{ $order->coupon_code }})@endif</span><span>-{{ money($order->discount_cents) }}</span></div>@endif
    <div class="sum-line"><span>{{ __('shop.delivery_fee') }}</span><span>{{ $order->delivery_cents ? money($order->delivery_cents) : __('extra.dz_free') }}</span></div>
    @if ($order->voucher_cents)<div class="sum-line"><span>{{ __('extra.voucher_line', ['code' => $order->voucher_code]) }}</span><span>-{{ money($order->voucher_cents) }}</span></div>@endif
    <div class="sum-line grand"><span>{{ __('shop.total') }}</span><span>{{ money($order->total_cents) }}</span></div>
    @if ($order->deposit_cents)<p class="muted small" style="margin:0">{{ __('shop.rest_on_delivery') }}: {{ money($order->total_cents - $order->deposit_cents) }}</p>@endif
    <form method="post" action="{{ lr('reorder', $order->number) }}">@csrf<button class="btn btn-gold btn-block">{{ __('shop.reorder') }}</button></form>
    <a href="{{ lr('account') }}" class="btn btn-line btn-block">{{ __('extra.acc_back') }}</a>
  </aside>
</section>
@endsection
