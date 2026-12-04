<!DOCTYPE html>
<html lang="id">
<head>@include('layouts.head')
  <style>@media print { .no-print { display: none !important; } body { background: #fff; } .receipt { box-shadow: none; border: 0; } }</style>
</head>
<body class="min-h-screen bg-gray-50 p-4 font-sans text-brand-ink">
  <div class="no-print mx-auto mb-4 max-w-md">@include('layouts.messages')</div>

  <article class="receipt mx-auto max-w-[80mm] rounded-2xl border border-violet-100 bg-white p-4 text-sm sm:max-w-sm">
    <header class="text-center">
      <p class="text-base font-extrabold">{{ $order->items->first()?->product_name_snapshot }}</p>
      <p class="text-xs text-gray-500">{{ $order->order_number }} • {{ $order->created_at->translatedFormat('d M Y, H:i') }}</p>
      <p class="text-xs text-gray-500">{{ $order->buyer_name }}</p>
    </header>

    <ul class="mt-3 space-y-1 border-y border-dashed border-gray-300 py-3">
      @foreach ($order->items as $item)
        <li class="flex justify-between gap-2"><span>{{ $order->source === 'upgrade' ? 'Upgrade ke ' : '' }}{{ $item->ticket_type_name_snapshot }} ×{{ $item->quantity }}</span><span>{{ \App\Support\Money::rp($item->line_total) }}</span></li>
      @endforeach
      <li class="flex justify-between pt-1 font-bold"><span>Total ({{ $order->payments->first()?->payment_method }})</span><span>{{ \App\Support\Money::rp($order->total) }}</span></li>
      @php $cash = $order->payments->first()?->callback_payload; @endphp
      @if (! empty($cash['cash_received']))
        <li class="flex justify-between text-xs text-gray-500"><span>Tunai {{ \App\Support\Money::rp($cash['cash_received']) }}</span><span>Kembali {{ \App\Support\Money::rp($cash['change']) }}</span></li>
      @endif
    </ul>

    <div class="mt-3 space-y-4">
      @foreach ($order->items as $item)
        @foreach ($item->tickets as $ticket)
          <div class="text-center" style="break-inside: avoid">
            <img src="{{ \App\Support\Qr::svgDataUri($ticket->qr_token, 160) }}" alt="Barcode {{ $ticket->ticket_code }}" width="160" height="160" class="mx-auto">
            <p class="mt-1 font-mono text-xs">{{ $ticket->ticket_code }}</p>
            <p class="text-xs text-gray-500">{{ $item->ticket_type_name_snapshot }}
              @if ($item->ticketType?->pass_type === 'daily') • {{ $item->ticketType->valid_date?->translatedFormat('d M Y') }}
              @elseif ($item->ticketType?->pass_type === 'full') • semua hari @endif</p>
            @if ($ticket->checked_in_at)<p class="text-xs font-semibold text-emerald-700">Sudah check-in</p>@endif
          </div>
        @endforeach
      @endforeach
    </div>
  </article>

  <div class="no-print mx-auto mt-4 flex max-w-md flex-wrap justify-center gap-2">
    <button type="button" class="btn btn-primary" onclick="window.print()">Cetak struk</button>
    @if ($order->buyer_email)
      <form action="{{ route('eo.ots.email', $order) }}" method="POST">@csrf<button class="btn btn-ghost">Kirim ulang email</button></form>
    @endif
    <a href="{{ route($order->source === 'upgrade' ? 'eo.upgrade.index' : 'eo.ots.index') }}" class="btn btn-ghost">{{ $order->source === 'upgrade' ? 'Upgrade lain' : 'Penjualan baru' }}</a>
  </div>
</body>
</html>
