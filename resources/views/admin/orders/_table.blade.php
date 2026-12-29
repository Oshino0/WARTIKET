<div data-live="orders">
@php $rp = fn ($v) => \App\Support\Money::rp($v); $money = fn ($v) => \App\Support\Money::signed($v); @endphp
@include('partials.result-count', ['paginator' => $orders])
<div class="table-scroll" tabindex="0" role="region" aria-label="Daftar pesanan">
  <table class="data-table">
    <colgroup><col style="width:10%"><col style="width:12%"><col style="width:7%"><col style="width:11%"><col style="width:10%"><col style="width:14%"><col style="width:11%"><col style="width:13%"><col style="width:12%"></colgroup>
    <thead><tr><th class="th">Tanggal</th><th class="th">Order ID</th><th class="th">Sumber</th><th class="th">Status</th><th class="th text-right">Gross</th><th class="th text-right">Fee</th><th class="th text-right">Bersih</th><th class="th">Pembeli</th><th class="th">Tiket</th></tr></thead>
    <tbody class="divide-y divide-violet-100">
      @forelse ($orders as $order)
        @php
          $m = $order->money(true);
          $payment = $order->payments->firstWhere('status', \App\Models\Payment::PAID) ?? $order->payments->sortByDesc('id')->first();
        @endphp
        <tr>
          <td class="td">{{ $order->created_at->translatedFormat('d M Y') }}<span class="sub">{{ $order->created_at->format('H:i') }}</span></td>
          <td class="td"><a href="{{ route('admin.orders.show', $order) }}" class="break-all font-semibold text-brand hover:underline">{{ $order->order_number }}</a></td>
          <td class="td">{{ \App\Services\Statement::SOURCES[$order->source] ?? 'Online' }}</td>
          <td class="td"><x-status-badge :order="$order" />
            @if ($payment?->needs_review)<span class="block text-xs font-medium text-red-700" title="{{ $payment->review_note }}">Perlu ditinjau</span>@endif
          </td>
          <td class="td text-right"><span class="{{ $m['counted'] ? '' : 'text-gray-500' }}">{{ $rp($m['gross']) }}</span><span class="sub">{{ $payment?->payment_method ? $payment->channel() : 'Belum ada metode' }}</span></td>
          <td class="td text-right">
            @if ($m['counted'])
              {{ $money($m['platform'] - $m['admin_midtrans']) }}
              <span class="sub">Platform {{ $money($m['platform']) }}</span>@if ($m['admin_midtrans'] > 0)<span class="sub">Midtrans {{ $money(-$m['admin_midtrans']) }}</span>@elseif ($m['midtrans'] > 0)<span class="sub">Midtrans ditanggung EO</span>@endif
            @else – @endif
          </td>
          <td class="td text-right font-semibold">{{ $m['counted'] ? $money($m['admin_net']) : '–' }}</td>
          @include('partials.customer-cell', ['phone' => true])
          @include('partials.ticket-cell')
        </tr>
      @empty
        <tr><td class="td text-center text-gray-500" colspan="9">Tidak ada pesanan.</td></tr>
      @endforelse
    </tbody>
  </table>
</div>
@include('partials.table-footer', ['paginator' => $orders])
</div>
