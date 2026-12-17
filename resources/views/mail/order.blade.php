@extends('mail.layout')
@section('title', ($forAdmin ? 'Нова поръчка' : __('shop.mail_thanks')).' №'.$order->number)
@section('content')
@php($cell = 'padding:9px 0;border-bottom:1px solid #E8E4DA;font-size:15px;')
<p style="margin:0 0 18px;padding:14px 16px;background-color:#F7F4EC;border-left:3px solid #D8B26A;">
  <strong>{{ __('shop.delivery') }}:</strong> {{ $order->delivery_date->format('d.m.Y') }}, {{ $order->delivery_slot }}<br>
  {{ $order->delivery_method === 'pickup' ? __('shop.pickup') : $order->address }}
</p>
<table role="presentation" width="100%" cellpadding="0" cellspacing="0" border="0">
  @foreach ($order->items as $i)
    <tr><td style="{{ $cell }}">{{ $i->label() }}@foreach ($i->detailLines() as $d)<br><span style="color:#6b7a72;font-size:13px;">{{ $d['slot'] }}: {{ $d['product'] }}</span>@endforeach</td><td align="right" style="{{ $cell }}white-space:nowrap;">{{ money($i->total_cents) }}</td></tr>
  @endforeach
  @if ($order->discount_cents)<tr><td style="{{ $cell }}">{{ __('shop.discount') }}</td><td align="right" style="{{ $cell }}white-space:nowrap;">-{{ money($order->discount_cents) }}</td></tr>@endif
  <tr><td style="{{ $cell }}">{{ __('shop.delivery_fee') }}</td><td align="right" style="{{ $cell }}white-space:nowrap;">{{ money($order->delivery_cents) }}</td></tr>
  @if ($order->voucher_cents)<tr><td style="{{ $cell }}">{{ __('extra.voucher_line', ['code' => $order->voucher_code]) }}</td><td align="right" style="{{ $cell }}white-space:nowrap;">-{{ money($order->voucher_cents) }}</td></tr>@endif
  <tr><td style="padding:12px 0 0;font-size:17px;font-weight:bold;color:#0E1D18;">{{ __('shop.total') }}</td><td align="right" style="padding:12px 0 0;font-size:17px;font-weight:bold;color:#0E1D18;white-space:nowrap;">{{ money($order->total_cents) }}</td></tr>
</table>
@if ($forAdmin)
  <p style="margin:18px 0 0;">{{ $order->name }}, {{ $order->phone }}, {{ $order->email }}</p>
  @include('mail.partials.button', ['url' => url('/'.config('site.admin_path').'/orders/'.$order->id.'/edit'), 'label' => 'Отвори в панела'])
@elseif (setting('contact.phone'))
  <p style="margin:18px 0 0;color:#5E6B64;">{{ __('shop.mail_contact', ['phone' => setting('contact.phone', '')]) }}</p>
@endif
@endsection
