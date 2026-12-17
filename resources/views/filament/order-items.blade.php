@php($order = $getRecord())
@if ($order)
<table style="width:100%;border-collapse:collapse;font-size:.9rem">
    @foreach ($order->items as $item)
        <tr style="border-bottom:1px solid rgba(127,127,127,.2)">
            <td style="padding:.45rem 0">{{ $item->name }}@foreach ($item->detailLines('bg') as $d)<br><span style="opacity:.75;font-size:.85em">{{ $d['slot'] }}: <b>{{ $d['product'] }}</b>@if (! empty($d['note'])) ({{ $d['note'] }})@endif</span>@endforeach</td>
            <td style="padding:.45rem .5rem;text-align:right;white-space:nowrap;vertical-align:top">{{ $item->qty }}{{ $item->details ? ' души' : '' }} × {{ \App\Support\Money::format($item->unit_price_cents, 'bg') }}</td>
            <td style="padding:.45rem 0;text-align:right;white-space:nowrap;font-weight:600">{{ \App\Support\Money::format($item->total_cents, 'bg') }}</td>
        </tr>
    @endforeach
    <tr><td colspan="2" style="padding:.45rem 0;text-align:right;opacity:.7">Продукти</td><td style="text-align:right">{{ \App\Support\Money::format($order->subtotal_cents, 'bg') }}</td></tr>
    @if ($order->discount_cents)
        <tr><td colspan="2" style="padding:.25rem 0;text-align:right;opacity:.7">Отстъпка {{ $order->coupon_code }}</td><td style="text-align:right">-{{ \App\Support\Money::format($order->discount_cents, 'bg') }}</td></tr>
    @endif
    <tr><td colspan="2" style="padding:.25rem 0;text-align:right;opacity:.7">Доставка</td><td style="text-align:right">{{ \App\Support\Money::format($order->delivery_cents, 'bg') }}</td></tr>
    <tr><td colspan="2" style="padding:.45rem 0;text-align:right;font-weight:700">Общо</td><td style="text-align:right;font-weight:700">{{ \App\Support\Money::format($order->total_cents, 'bg') }}</td></tr>
</table>
@if ($order->deposit_cents)
    <p style="margin-top:.75rem;font-size:.9rem;font-weight:600">Капаро: {{ \App\Support\Money::format($order->deposit_cents, 'bg') }}, остатък при доставка: {{ \App\Support\Money::format($order->total_cents - $order->deposit_cents, 'bg') }}</p>
@endif
@if ($order->address_details)
    <p style="margin-top:.75rem;font-size:.9rem">За куриера: {{ $order->address_details }}</p>
@endif
@if ($order->wants_invoice && $order->invoice)
    <p style="margin-top:.75rem;font-size:.85rem">Фактура: {{ collect($order->invoice)->filter()->implode(', ') }}</p>
@endif
@endif
