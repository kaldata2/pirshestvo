@extends('mail.layout')
@section('title', __('shop.reset_subject'))
@section('content')
<p style="margin:0;">{{ __('shop.reset_mail') }}</p>
@include('mail.partials.button', ['url' => $url, 'label' => __('shop.reset_btn')])
@endsection
