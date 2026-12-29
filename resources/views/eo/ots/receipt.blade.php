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
    @page { margin: 2mm; }
    @media print {
      .slip { max-width: 74mm; padding: 0; }
      .slip .qr { width: 50mm; height: 50mm; }
    }
  </style>
</head>
<body class="min-h-screen bg-gray-50 p-4 font-sans text-brand-ink">
  <div class="no-print mx-auto mb-4 max-w-md">@include('layouts.messages')</div>

  @php $tpl = \App\Services\PrintTemplate::for((int) $order->eo_id); $payment = $order->payments->first(); $cash = $payment?->callback_payload; @endphp
  <div class="no-print mx-auto max-w-sm rounded-2xl border border-violet-100 bg-white p-4 text-sm">
    <p class="flex justify-between font-bold"><span>Total ({{ $payment?->payment_method }})</span><span>{{ \App\Support\Money::rp($order->total) }}</span></p>
    @if (! empty($cash['cash_received']))
      <p class="flex justify-between text-gray-500"><span>Tunai {{ \App\Support\Money::rp($cash['cash_received']) }}</span><span>Kembali {{ \App\Support\Money::rp($cash['change']) }}</span></p>
    @endif
  </div>

  @php
    $cashier = \App\Models\User::find($order->sold_by)?->name;
    $method = strtoupper((string) $payment?->payment_method);
  @endphp
  @foreach ($order->items as $item)
    @foreach ($item->tickets->where('status', '!=', 'upgraded') as $ticket)
      @php
        $type = $item->ticketType;
        $date = match ($type?->pass_type) {
            'daily' => $type->valid_date?->format('d/m/y'),
            'full' => 'Semua hari',
            default => $type?->product?->start_at?->format('d/m/y'),
        };
        // Sudah check-in dan tidak dipakai lagi besok: QR tidak perlu dicetak.
        $done = $ticket->checkins->isNotEmpty() && ! $type?->isValidOn(today()->addDay());
      @endphp
      <article class="slip mx-auto mt-4 max-w-[18rem] rounded-xl border border-violet-100 bg-white p-2 text-center text-xs leading-tight">
        <p class="font-extrabold">{{ $item->product_name_snapshot }}</p>
        <p class="text-sm font-bold">{{ $item->ticket_type_name_snapshot }} · {{ $ticket->quantity }} orang · {{ $date }}</p>
        @if ($done)
          <p class="my-1 border-y border-dashed border-current font-bold">SUDAH CHECK-IN</p>
        @else
          <img src="{{ \App\Support\Qr::svgDataUri($ticket->qr_token, 200) }}" alt="QR {{ $ticket->ticket_code }}" width="{{ $tpl['qr_size'] }}" height="{{ $tpl['qr_size'] }}" class="qr mx-auto my-1">
        @endif
        <p class="font-mono font-bold">{{ $ticket->ticket_code }}</p>
        <p>{{ $order->order_number }} · {{ $order->created_at->format('d/m H:i') }}</p>
        <p>{{ $method }} {{ \App\Support\Money::rp($item->line_total) }}@if ($order->items->count() > 1) (total {{ \App\Support\Money::rp($order->total) }})@endif</p>
        @if ($tpl['show_buyer'])<p>{{ $order->buyer_name }} · {{ $order->buyer_phone }}</p>@endif
        @if ($cashier)<p>Kasir: {{ $cashier }}</p>@endif
        @if ($tpl['footer'] !== '')<p class="whitespace-pre-line">{{ $tpl['footer'] }}</p>@endif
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
        '58mm': { page: '', margin: '1mm', width: '54mm', qr: '42mm' },
        '80mm': { page: '', margin: '2mm', width: '74mm', qr: '50mm' },
        a4: { page: 'size: A4 portrait;', margin: '12mm', width: '80mm', qr: '50mm' },
      };
      const qrScale = {{ $tpl['qr_size'] / 200 }};
      const storageKey = 'eo.ots.receipt-print-size';
      const select = document.getElementById('print-size');
      const printStyle = document.getElementById('receipt-print-size');
      const savedSize = localStorage.getItem(storageKey);

      function applySize(size) {
        const layout = sizes[size];
        printStyle.textContent = `
          @page { ${layout.page} margin: ${layout.margin}; }
          @media print {
            .slip { max-width: ${layout.width}; padding: 0; }
            .slip .qr { width: calc(${layout.qr} * ${qrScale}); height: calc(${layout.qr} * ${qrScale}); }
          }
        `;
      }

      select.value = Object.prototype.hasOwnProperty.call(sizes, savedSize) ? savedSize : @json($tpl['paper']);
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
