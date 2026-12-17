@extends('mail.layout')
@section('title', 'Ново съобщение от сайта')
@section('content')
<p style="margin:0 0 12px;"><strong>{{ $msg->name }}</strong><br>{{ $msg->email }}@if ($msg->phone), {{ $msg->phone }}@endif</p>
<p style="margin:0;padding:14px 16px;background-color:#F7F4EC;border-left:3px solid #D8B26A;">{!! nl2br(e($msg->message)) !!}</p>
@include('mail.partials.button', ['url' => url('/'.config('site.admin_path').'/messages'), 'label' => 'Отвори в панела'])
@endsection
