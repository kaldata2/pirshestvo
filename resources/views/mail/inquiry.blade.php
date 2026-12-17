<div style="font-family:Arial,sans-serif;max-width:560px;margin:auto">
  <h2>Ново запитване: {{ \App\Support\Labels::EVENT_TYPES[$inquiry->event_type] ?? $inquiry->event_type }}, {{ $inquiry->guests }} гости</h2>
  <p>{{ \App\Support\Labels::SERVICE_STYLES[$inquiry->service_style] ?? '' }}, ориентировъчно {{ money($inquiry->estimate_cents) }}<br>
  Дата: {{ $inquiry->event_date?->format('d.m.Y') ?? '-' }} {{ $inquiry->event_time }}<br>Място: {{ $inquiry->venue ?? '-' }}</p>
  <p>{{ $inquiry->name }} {{ $inquiry->company ? '('.$inquiry->company.')' : '' }}<br>{{ $inquiry->phone }}, {{ $inquiry->email }}</p>
  <p>{{ $inquiry->message }}</p>
  <p><a href="{{ url('/'.config('site.admin_path').'/event-inquiries/'.$inquiry->id.'/edit') }}">Отвори в админ панела</a></p>
</div>
