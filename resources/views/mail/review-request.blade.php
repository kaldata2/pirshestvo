@extends('mail.layout')
@section('title', __('extra.rq_title'))
@section('content')
<p style="margin:0 0 14px;">{{ __('extra.rq_hello', ['name' => \Illuminate\Support\Str::before($order->name, ' ') ?: $order->name]) }}</p>
<p style="margin:0 0 18px;">{{ __('extra.rq_text', ['date' => $order->delivery_date->format('d.m.Y')]) }}</p>
<table role="presentation" width="100%" cellpadding="0" cellspacing="0" border="0"><tr><td align="center" style="padding:6px 0 4px;">
  <table role="presentation" cellpadding="0" cellspacing="0" border="0"><tr>
  @for ($i = 1; $i <= 5; $i++)
    <td style="padding:0 4px;"><a href="{{ \App\Mail\ReviewRequestMail::link($order, $i) }}" style="display:block;width:46px;height:46px;line-height:46px;text-align:center;font-size:28px;color:#D8B26A;text-decoration:none;border:1px solid #E5DCC5;border-radius:10px;" title="{{ $i }}/5">&#9733;</a></td>
  @endfor
  </tr></table>
  <div style="font-family:'Segoe UI',Roboto,Arial,sans-serif;font-size:13px;color:#6b7a72;padding-top:8px;">{{ __('extra.rq_tap') }}</div>
</td></tr></table>
@include('mail.partials.button', ['url' => $url, 'label' => __('extra.rq_cta')])
<p style="margin:16px 0 0;font-size:13px;color:#6b7a72;">{{ __('extra.rq_note') }}</p>
@endsection
