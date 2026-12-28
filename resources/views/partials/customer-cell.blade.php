<td class="td">
  <span class="font-medium">{{ $order->buyer_name ?? $order->user?->name ?? '–' }}</span>
  <span class="sub break-all">{{ $order->buyer_email ?? $order->user?->email }}</span>
  @if ($phone)<span class="sub">{{ $order->buyer_phone ?? $order->user?->phone }}</span>@endif
</td>
