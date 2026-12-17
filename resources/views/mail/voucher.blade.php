@extends('mail.layout')
@php($v = $voucher)
@section('title', $forBuyer ? __('extra.voucher_mail_buyer', ['name' => $v->recipient_name ?: $v->recipient_email]) : __('extra.voucher_mail_from', ['name' => $v->buyer_name, 'sum' => money($v->amount_cents)]))
@section('content')
@if ($v->recipient_name && ! $forBuyer)<p style="margin:0 0 14px;">{{ $v->recipient_name }},</p>@endif
@if ($v->message)
<p style="margin:0 0 18px;padding:14px 16px;background-color:#F7F4EC;border-left:3px solid #D8B26A;font-family:Georgia,serif;font-style:italic;">{!! nl2br(e($v->message)) !!}</p>
@endif
<table role="presentation" width="100%" cellpadding="0" cellspacing="0" border="0"><tr><td align="center" bgcolor="#0E1D18" style="background-color:#0E1D18;padding:26px 16px;">
  <div style="font-family:Georgia,serif;font-size:15px;color:#D8B26A;letter-spacing:3px;">{{ mb_strtoupper(__('extra.voucher_title')) }}</div>
  <div style="font-family:Georgia,serif;font-size:40px;line-height:1.2;color:#EFE6D2;padding:8px 0;">{{ money($v->amount_cents) }}</div>
  <div style="font-family:'Segoe UI',Roboto,Arial,sans-serif;font-size:13px;color:#AEBAB1;">{{ __('extra.voucher_code') }}</div>
  <div style="font-family:Consolas,'Courier New',monospace;font-size:24px;font-weight:bold;letter-spacing:3px;color:#D8B26A;padding-top:4px;">{{ $v->code }}</div>
  @if ($v->expires_at)<div style="font-family:'Segoe UI',Roboto,Arial,sans-serif;font-size:13px;color:#AEBAB1;padding-top:10px;">{{ __('extra.voucher_valid', ['date' => $v->expires_at->format('d.m.Y')]) }}</div>@endif
</td></tr></table>
<p style="margin:18px 0 0;">{{ __('extra.voucher_how') }}</p>
@include('mail.partials.button', ['url' => lr('menu', [], $v->locale), 'label' => __('extra.voucher_mail_cta')])
@endsection
