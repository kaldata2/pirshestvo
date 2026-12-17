<dl class="totals">
  <div><dt>{{ __('shop.subtotal') }}</dt><dd>{{ money($totals['subtotal']) }}</dd></div>
  @if ($totals['discount'])<div class="good"><dt>{{ __('shop.discount') }} {{ $totals['coupon']?->code }}</dt><dd>-{{ money($totals['discount']) }}</dd></div>@endif
  <div><dt>{{ __('shop.delivery_fee') }}</dt><dd>{{ $showDelivery ?? false ? money($totals['delivery']) : __('shop.delivery_calc') }}</dd></div>
  <div class="grand"><dt>{{ __('shop.total') }}</dt><dd>{{ money($totals['total']) }}</dd></div>
</dl>
