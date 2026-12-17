@extends('mail.layout')
@section('title', 'Ново запитване за събитие')
@section('content')
@php($row = 'padding:9px 0;border-bottom:1px solid #E8E4DA;font-size:15px;')
<table role="presentation" width="100%" cellpadding="0" cellspacing="0" border="0">
  <tr><td width="150" style="{{ $row }}color:#7A857F;">Събитие</td><td style="{{ $row }}">{{ \App\Support\Labels::EVENT_TYPES[$inquiry->event_type] ?? $inquiry->event_type }}, {{ $inquiry->guests }} гости</td></tr>
  <tr><td style="{{ $row }}color:#7A857F;">Обслужване</td><td style="{{ $row }}">{{ \App\Support\Labels::SERVICE_STYLES[$inquiry->service_style] ?? '-' }}</td></tr>
  <tr><td style="{{ $row }}color:#7A857F;">Ориентировъчно</td><td style="{{ $row }}font-weight:bold;">{{ money($inquiry->estimate_cents) }}</td></tr>
  <tr><td style="{{ $row }}color:#7A857F;">Дата</td><td style="{{ $row }}">{{ $inquiry->event_date?->format('d.m.Y') ?? '-' }} {{ $inquiry->event_time }}</td></tr>
  <tr><td style="{{ $row }}color:#7A857F;">Място</td><td style="{{ $row }}">{{ $inquiry->venue ?? '-' }}</td></tr>
  <tr><td style="{{ $row }}color:#7A857F;">Клиент</td><td style="{{ $row }}">{{ $inquiry->name }} {{ $inquiry->company ? '('.$inquiry->company.')' : '' }}<br>{{ $inquiry->phone }}, {{ $inquiry->email }}</td></tr>
</table>
@if ($inquiry->message)<p style="margin:16px 0 0;">{{ $inquiry->message }}</p>@endif
@include('mail.partials.button', ['url' => url('/'.config('site.admin_path').'/event-inquiries/'.$inquiry->id.'/edit'), 'label' => 'Отвори в панела'])
@endsection
