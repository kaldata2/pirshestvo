@extends('theme::layout')
@section('title', __('extra.voucher_thanks_title'))
@section('noindex', '1')
@section('content')
<section class="wrap auth">
  <div class="card center">
    <h1>{{ __('extra.voucher_thanks_title') }}</h1>
    @if ($voucher->status === 'active' || $voucher->status === 'used')
      <p>{{ __('extra.voucher_thanks') }}</p>
      <div class="voucher-box"><span class="muted">{{ __('extra.voucher_code') }}</span><strong>{{ $voucher->code }}</strong><span>{{ money($voucher->amount_cents) }}</span>@if ($voucher->expires_at)<span class="muted small">{{ __('extra.voucher_valid', ['date' => $voucher->expires_at->format('d.m.Y')]) }}</span>@endif</div>
      <p class="muted">{{ __('extra.voucher_how') }}</p>
    @else
      <p>{{ __('extra.voucher_pending') }}</p>
    @endif
    <a href="{{ lr('menu') }}" class="btn btn-gold">{{ __('extra.voucher_mail_cta') }}</a>
  </div>
</section>
@endsection
