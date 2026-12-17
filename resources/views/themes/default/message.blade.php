@extends('theme::layout')
@section('title', $title)
@section('noindex', '1')
@section('content')
<section class="wrap narrow done"><h1>{{ $title }}</h1><p class="lead">{{ $text }}</p><a href="{{ lr('home') }}" class="btn btn-gold">{{ config('site.brand') }}</a></section>
@endsection
