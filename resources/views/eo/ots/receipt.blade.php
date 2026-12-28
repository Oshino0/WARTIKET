<!DOCTYPE html>
<html lang="id">
<head>@include('layouts.head')
  <style>
    @media print {
      .no-print { display: none !important; }
      body { background: #fff; padding: 0; color: #000; }
      .slip { border: 0; margin: 0 auto; width: 100%; break-inside: avoid; }
      .slip + .slip { break-before: page; }
    }
  </style>
  <style id="receipt-print-size">
    @page { size: 80mm auto; margin: 3mm; }
    @media print {
      .slip { max-width: 74mm; }
      .slip img { width: 50mm; height: 50mm; }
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
    <label class="flex items-center gap-2 text-sm font-semibold" for="print-size">
      Ukuran kertas
      <select id="print-size" class="input w-auto">
        <option value="58mm">Thermal 58 mm</option>
        <option value="80mm">Thermal 80 mm</option>
        <option value="a4">A4</option>
      </select>
    </label>
    <button id="print-tickets" type="button" class="btn btn-primary">Cetak tiket</button>
    @if ($order->source === 'upgrade' && $order->buyer_email)
      <form action="{{ route('eo.ots.email', $order) }}" method="POST">@csrf<button class="btn btn-ghost">Kirim ulang email</button></form>
    @endif
    <a href="{{ route($order->source === 'upgrade' ? 'eo.upgrade.index' : 'eo.ots.index') }}" class="btn btn-ghost">{{ $order->source === 'upgrade' ? 'Upgrade lain' : 'Penjualan baru' }}</a>
  </div>
  <script>
    (() => {
      const sizes = {
        '58mm': { page: '58mm auto', margin: '2mm', width: '54mm', qr: '42mm' },
        '80mm': { page: '80mm auto', margin: '3mm', width: '74mm', qr: '50mm' },
        a4: { page: 'A4 portrait', margin: '12mm', width: '80mm', qr: '50mm' },
      };
      const storageKey = 'eo.ots.receipt-print-size';
      const select = document.getElementById('print-size');
      const printStyle = document.getElementById('receipt-print-size');
      const savedSize = localStorage.getItem(storageKey);

      function applySize(size) {
        const layout = sizes[size];
        printStyle.textContent = `
          @page { size: ${layout.page}; margin: ${layout.margin}; }
          @media print {
            .slip { max-width: ${layout.width}; }
            .slip img { width: ${layout.qr}; height: ${layout.qr}; }
          }
        `;
      }

      select.value = Object.prototype.hasOwnProperty.call(sizes, savedSize) ? savedSize : '80mm';
      applySize(select.value);
      select.addEventListener('change', () => {
        localStorage.setItem(storageKey, select.value);
        applySize(select.value);
      });
      document.getElementById('print-tickets').addEventListener('click', () => window.print());
      @if (request()->boolean('print'))
        window.addEventListener('load', () => window.print());
      @endif
    })();
  </script>
</body>
</html>
