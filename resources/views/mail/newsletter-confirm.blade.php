@extends('mail.layout')
@section('title', __('shop.confirm_subject'))
@section('preheader', __('shop.confirm_text'))
@section('content')
<p style="margin:0;padding:0;line-height:1.6;">{{ __('shop.confirm_text') }}</p>
@include('mail.partials.button', ['url' => lr('newsletter.confirm', $sub->token, $sub->locale), 'label' => __('shop.confirm_btn')])
@endsection
