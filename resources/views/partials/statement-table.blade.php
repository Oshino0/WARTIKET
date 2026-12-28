@php $rp = fn ($v) => \App\Support\Money::rp($v); @endphp
@include('partials.result-count', ['paginator' => $payments])
<div class="table-scroll" tabindex="0" role="region" aria-label="Mutasi pembayaran">
  <table class="data-table">
    <thead><tr><th class="th">Tanggal &amp; waktu</th><th class="th">Order ID</th><th class="th">Jenis transaksi</th><th class="th">Channel</th><th class="th">Status</th><th class="th text-right">Jumlah</th><th class="th text-right">Fee</th><th class="th text-right">Bersih</th><th class="th">Withdraw</th></tr></thead>
    <tbody class="divide-y divide-violet-100">
      @forelse ($payments as $payment)
        @php
          $order = $payment->order;
          // Admin: saldo gateway (potongan Midtrans). EO: bagian penjual (potongan platform + Midtrans).
          if ($admin) {
              $amount = (float) $payment->amount;
              $fee = $payment->gatewayFee();
              $net = $amount - $fee;
          } else {
              $m = $order->money(false);
              [$amount, $fee, $net] = [$m['gross'], $m['platform'] + $m['midtrans'], $m['counted'] ? $m['net'] : null];
          }
          $withdrawal = $payment->withdrawals->sortByDesc('id')->first();
        @endphp
        <tr class="{{ $payment->needs_review ? 'bg-amber-50' : 'hover:bg-gray-50' }}">
          <td class="td">{{ ($payment->paid_at ?? $payment->created_at)->translatedFormat('d M Y, H:i') }}</td>
          <td class="td"><a href="{{ route($admin ? 'admin.orders.show' : 'eo.orders.show', $order) }}" class="font-semibold text-brand hover:underline">{{ $order->order_number }}</a></td>
          <td class="td">{{ ['ots' => 'OTS', 'upgrade' => 'Upgrade'][$order->source] ?? 'Online' }}</td>
          <td class="td">{{ $payment->channel() }}</td>
          <td class="td">{{ $payment->label() }}
            @if ($payment->needs_review)<span class="ml-2 text-xs font-medium text-red-700" title="{{ $payment->review_note }}">Perlu ditinjau</span>@endif</td>
          <td class="td text-right text-emerald-700">+{{ $rp($amount) }}</td>
          <td class="td text-right">{{ $fee > 0 ? '−'.$rp($fee) : $rp(0) }}</td>
          <td class="td text-right font-semibold">{{ $net === null ? '–' : $rp($net) }}</td>
          <td class="td text-gray-500">{{ $withdrawal?->label() ?? (in_array($order->source, ['ots', 'upgrade'], true) ? 'Diterima di lokasi' : 'Belum diajukan') }}</td>
        </tr>
      @empty
        <tr><td class="td text-center text-gray-500" colspan="9">Belum ada pembayaran berhasil.</td></tr>
      @endforelse
    </tbody>
  </table>
</div>
@include('partials.table-footer', ['paginator' => $payments])
