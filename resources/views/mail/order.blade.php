<div style="font-family:Arial,sans-serif;max-width:560px;margin:auto;color:#1b1b1b">
  <h2 style="color:#0E1D18">{{ $forAdmin ? 'Нова поръчка' : __('shop.mail_thanks') }} #{{ $order->number }}</h2>
  <p>{{ __('shop.delivery') }}: {{ $order->delivery_date->format('d.m.Y') }}, {{ $order->delivery_slot }}<br>
  {{ $order->delivery_method === 'pickup' ? __('shop.pickup') : $order->address }}</p>
  <table style="width:100%;border-collapse:collapse">
    @foreach ($order->items as $i)
      <tr><td style="padding:6px 0;border-bottom:1px solid #eee">{{ $i->qty }} × {{ $i->product?->tr('name') ?? $i->name }}</td><td style="text-align:right;border-bottom:1px solid #eee">{{ money($i->total_cents) }}</td></tr>
    @endforeach
    @if ($order->discount_cents)<tr><td style="padding:6px 0">{{ __('shop.discount') }}</td><td style="text-align:right">-{{ money($order->discount_cents) }}</td></tr>@endif
    <tr><td style="padding:6px 0">{{ __('shop.delivery_fee') }}</td><td style="text-align:right">{{ money($order->delivery_cents) }}</td></tr>
    <tr><td style="padding:6px 0;font-weight:bold">{{ __('shop.total') }}</td><td style="text-align:right;font-weight:bold">{{ money($order->total_cents) }}</td></tr>
  </table>
  @if ($forAdmin)
    <p>{{ $order->name }}, {{ $order->phone }}, {{ $order->email }}</p>
    <p><a href="{{ url('/'.config('site.admin_path').'/orders/'.$order->id.'/edit') }}">Отвори в админ панела</a></p>
  @else
    <p>{{ __('shop.mail_contact', ['phone' => setting('contact.phone', '')]) }}</p>
  @endif
</div>
