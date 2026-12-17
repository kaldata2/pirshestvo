@extends('mail.layout')
@php($loc = app()->getLocale())
@section('title', $campaign->tr('subject', $loc))
@section('content')
@foreach (preg_split("/\n\s*\n/", trim($campaign->tr('body', $loc))) as $block)
  @if (str_starts_with($block, '## '))
    <h2 style="margin:22px 0 10px;font-family:Georgia,serif;font-size:21px;font-weight:normal;color:#0E1D18;">{{ substr($block, 3) }}</h2>
  @elseif (preg_match('/^\[(.+)\]\((https?:\/\/\S+)\)$/u', trim($block), $m))
    @include('mail.partials.button', ['url' => $m[2], 'label' => $m[1]])
  @else
    <p style="margin:0 0 14px;line-height:1.6;">{!! nl2br(e($block)) !!}</p>
  @endif
@endforeach
<p style="margin:26px 0 0;font-size:12px;color:#7A857F;">{{ __('extra.newsletter_why', ['brand' => config('site.brand')]) }} <a href="{{ $unsubscribe }}" style="color:#7A857F;">{{ __('extra.newsletter_unsub') }}</a></p>
@endsection
