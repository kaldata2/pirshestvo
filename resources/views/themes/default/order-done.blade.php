@extends('theme::layout')
@section('title', __('shop.done_title'))

@section('noindex', '1')
@section('content')
<section class="wrap narrow done">
  <span class="ico big">@include('theme::partials.icon', ['name' => 'glass'])</span>
  <h1>{{ __('shop.done_title') }}</h1>
  <p class="lead">{{ $order->payable() ? __('shop.done_wait_text', ['number' => $order->number]) : __('shop.done_text', ['number' => $order->number, 'email' => $order->email]) }}</p>
  <p>{{ __('shop.done_when', ['date' => $order->delivery_date->format('d.m.Y'), 'slot' => $order->delivery_slot]) }}</p>
  @if ($order->status === 'cancelled' && $order->payment_status === 'pending')
    <p class="err">{{ __('shop.done_cancelled') }}</p>
  @elseif ($order->deposit_cents)
    <p class="{{ $order->payment_status === 'deposit' ? 'good' : 'card pad' }}">{{ $order->payment_status === 'deposit' ? __('shop.done_deposit_paid', ['sum' => money($order->deposit_cents)]) : __('shop.done_deposit_due', ['sum' => money($order->deposit_cents)]).' IBAN: '.setting('pay.iban', '-') }}</p>
    <p class="muted">{{ __('shop.rest_on_delivery') }}: {{ money($order->total_cents - $order->deposit_cents) }}</p>
  @elseif ($order->payment_method === 'card')
    <p class="{{ $order->payment_status === 'paid' ? 'good' : 'err' }}">{{ $order->payment_status === 'paid' ? __('shop.done_paid') : ($order->payable() ? __('shop.done_pay_hint') : __('shop.done_unpaid')) }}</p>
  @elseif ($order->payment_method === 'bank')
    <p class="card pad">{{ __('shop.done_bank', ['number' => $order->number, 'iban' => setting('pay.iban', '-')]) }}</p>
  @endif
  @if (session('error'))<p class="err">{{ session('error') }}</p>@endif
  @if ($order->payable())
    <form method="post" action="{{ lr('order.pay', $order->number) }}?k={{ $order->accessKey() }}" class="pay-again">
      @csrf
      <button class="btn btn-gold btn-lg">{{ __('shop.pay_now', ['sum' => money($order->deposit_cents ?: $order->total_cents)]) }}</button>
    </form>
  @endif
  <div class="card pad">
    @foreach ($order->items as $i)<div class="sum-line"><span>{{ $i->label() }}@foreach ($i->detailLines() as $d)<small class="muted d-block">{{ $d['slot'] }}: {{ $d['product'] }}</small>@endforeach</span><span>{{ money($i->total_cents) }}</span></div>@endforeach
    @if ($order->voucher_cents)<div class="sum-line"><span>{{ __('extra.voucher_line', ['code' => $order->voucher_code]) }}</span><span>-{{ money($order->voucher_cents) }}</span></div>@endif
    <div class="sum-line grand"><span>{{ __('shop.total') }}</span><span>{{ money($order->total_cents) }}</span></div>
  </div>
  <a href="{{ lr('menu') }}" class="btn {{ $order->payable() ? 'btn-line' : 'btn-gold' }}">{{ __('shop.continue_shopping') }}</a>
</section>
@push('scripts')
<script>try{var k='pir-p-{{ $order->number }}';if(!localStorage.getItem(k)){localStorage.setItem(k,'1');pirTrack('Purchase',{!! json_encode(['value' => $order->total_cents / 100, 'event_id' => $order->number, 'qty' => $order->items->sum('qty')], JSON_HEX_TAG | JSON_UNESCAPED_UNICODE) !!})}}catch(e){}</script>
@endpush
@endsection
