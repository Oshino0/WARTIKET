<!DOCTYPE html>
<html lang="id">
<head>@include('layouts.head')
  <style>
    @page { size: 80mm auto; margin: 3mm; }
    @media print {
      .no-print { display: none !important; }
      body { background: #fff; padding: 0; color: #000; }
      .slip { border: 0; margin: 0; max-width: 100%; break-inside: avoid; }
      .slip + .slip { break-before: page; }
    }
  </style>
</head>
<body class="min-h-screen bg-gray-50 p-4 font-sans text-brand-ink">
  <div class="no-print mx-auto mb-4 max-w-md">@include('layouts.messages')</div>

  @php $payment = $order->payments->first(); $cash = $payment?->callback_payload; @endphp
  <div class="no-print mx-auto max-w-sm rounded-2xl border border-violet-100 bg-white p-4 text-sm">
    <p class="flex justify-between font-bold"><span>Total ({{ $payment?->payment_method }})</span><span>{{ \App\Support\Money::rp($order->total) }}</span></p>
    @if (! empty($cash['cash_received']))
      <p class="flex justify-between text-gray-500"><span>Tunai {{ \App\Support\Money::rp($cash['cash_received']) }}</span><span>Kembali {{ \App\Support\Money::rp($cash['change']) }}</span></p>
    @endif
  </div>

  @foreach ($order->items as $item)
    @foreach ($item->tickets->where('status', '!=', 'upgraded') as $ticket)
      <article class="slip mx-auto mt-4 max-w-sm rounded-2xl border border-violet-100 bg-white p-4 text-center">
        <p class="text-base font-extrabold">{{ $item->product_name_snapshot }}</p>
        <p class="text-lg font-bold">{{ $item->ticket_type_name_snapshot }}</p>
        <p class="text-xs">@if ($item->ticketType?->pass_type === 'daily'){{ $item->ticketType->valid_date?->translatedFormat('d M Y') }}@elseif ($item->ticketType?->pass_type === 'full')Semua hari @else{{ $item->ticketType?->product?->start_at?->translatedFormat('d M Y') }}@endif</p>
        <img src="{{ \App\Support\Qr::svgDataUri($ticket->qr_token, 200) }}" alt="QR {{ $ticket->ticket_code }}" width="200" height="200" class="mx-auto mt-2">
        <p class="text-base font-extrabold">Berlaku {{ $ticket->quantity }} orang</p>
        <p class="font-mono text-xs">{{ $ticket->ticket_code }}</p>
        <p class="mt-2 text-xs">{{ $order->buyer_name }} · {{ $order->buyer_phone }}</p>
        <p class="text-xs">{{ $order->order_number }} · {{ $order->created_at->translatedFormat('d M Y, H:i') }}</p>
      </article>
    @endforeach
  @endforeach

  <div class="no-print mx-auto mt-4 flex max-w-md flex-wrap justify-center gap-2">
    <button type="button" class="btn btn-primary" onclick="window.print()">Cetak tiket</button>
    @if ($order->source === 'upgrade' && $order->buyer_email)
      <form action="{{ route('eo.ots.email', $order) }}" method="POST">@csrf<button class="btn btn-ghost">Kirim ulang email</button></form>
    @endif
    <a href="{{ route($order->source === 'upgrade' ? 'eo.upgrade.index' : 'eo.ots.index') }}" class="btn btn-ghost">{{ $order->source === 'upgrade' ? 'Upgrade lain' : 'Penjualan baru' }}</a>
  </div>
  @if (request()->boolean('print'))
    <script>window.addEventListener('load', function () { window.print(); });</script>
  @endif
</body>
</html>
