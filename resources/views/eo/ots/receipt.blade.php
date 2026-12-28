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
    @page { size: 80mm 120mm; margin: 3mm; }
    @media print {
      .slip { width: 100%; max-width: 74mm; height: auto; }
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
      Lebar kertas thermal
      <select id="print-size" class="input w-auto">
        <option value="58mm">Thermal 58 mm</option>
        <option value="80mm">Thermal 80 mm</option>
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
        '58mm': { pageWidth: 58, margin: 2, width: 54, qr: 42 },
        '80mm': { pageWidth: 80, margin: 3, width: 74, qr: 50 },
      };
      const storageKey = 'eo.ots.receipt-print-size';
      const select = document.getElementById('print-size');
      const printStyle = document.getElementById('receipt-print-size');
      const savedSize = localStorage.getItem(storageKey);
      const slips = [...document.querySelectorAll('.slip')];
      const originalWidths = new Map();

      function applySize(size, pageHeightMm = 120) {
        const layout = sizes[size];
        printStyle.textContent = `
          @page { size: ${layout.pageWidth}mm ${pageHeightMm}mm; margin: ${layout.margin}mm; }
          @media print {
            .slip { width: 100%; max-width: ${layout.width}mm; height: auto; }
            .slip img { width: ${layout.qr}mm; height: ${layout.qr}mm; }
          }
        `;
      }

      function preparePrint() {
        const layout = sizes[select.value];
        slips.forEach((slip) => {
          if (!originalWidths.has(slip)) {
            originalWidths.set(slip, [slip.style.width, slip.style.maxWidth]);
          }
          slip.style.width = `${layout.width}mm`;
          slip.style.maxWidth = `${layout.width}mm`;
        });

        const contentHeightMm = slips.reduce(
          (maxHeightMm, slip) => Math.max(maxHeightMm, slip.getBoundingClientRect().height * 25.4 / 96),
          0,
        );
        const pageHeightMm = Math.ceil(contentHeightMm + layout.margin * 2 + 2);
        applySize(select.value, pageHeightMm);
      }

      function restoreWidths() {
        originalWidths.forEach(([width, maxWidth], slip) => {
          slip.style.width = width;
          slip.style.maxWidth = maxWidth;
        });
        originalWidths.clear();
      }

      select.value = Object.prototype.hasOwnProperty.call(sizes, savedSize) ? savedSize : '80mm';
      applySize(select.value);
      select.addEventListener('change', () => {
        localStorage.setItem(storageKey, select.value);
        applySize(select.value);
      });
      window.addEventListener('beforeprint', preparePrint);
      window.addEventListener('afterprint', restoreWidths);
      document.getElementById('print-tickets').addEventListener('click', () => window.print());
      @if (request()->boolean('print'))
        window.addEventListener('load', () => window.print());
      @endif
    })();
  </script>
</body>
</html>
