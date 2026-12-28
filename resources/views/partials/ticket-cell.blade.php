<td class="td">
  @foreach ($order->items as $item)
    <div><span class="font-medium">{{ $item->ticket_type_name_snapshot }}</span><span class="text-gray-500"> × {{ $item->quantity }}</span></div>
    @foreach ($item->tickets->take(2) as $ticket)
      <span class="sub break-all">ID tiket {{ $ticket->ticket_code }}</span>
    @endforeach
    @if ($item->tickets->count() > 2)<span class="sub">+{{ $item->tickets->count() - 2 }} tiket lainnya</span>@endif
  @endforeach
</td>
