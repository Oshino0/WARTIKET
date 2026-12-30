<div data-live="payments">
@php $rp = fn ($v) => \App\Support\Money::rp($v); $money = fn ($v) => \App\Support\Money::signed($v); @endphp
@include('partials.result-count', ['paginator' => $payments])
<div class="table-scroll" tabindex="0" role="region" aria-label="Mutasi pembayaran">
  <table class="data-table">
    <colgroup><col style="width:10%"><col style="width:14%"><col style="width:7%"><col style="width:9%"><col style="width:8%"><col style="width:10%"><col style="width:11%"><col style="width:9%"><col style="width:12%"><col style="width:10%"></colgroup>
    <thead><tr><th class="th">Tanggal</th><th class="th">Order ID</th><th class="th">Sumber</th><th class="th">Channel</th><th class="th">Status</th><th class="th text-right">Gross</th><th class="th text-right">Fee</th><th class="th text-right">Bersih</th><th class="th">Pembeli</th><th class="th">Withdraw</th></tr></thead>
    <tbody class="divide-y divide-violet-100">
      @forelse ($payments as $payment)
        @php
          $order = $payment->order;
          $row = \App\Services\Statement::row($payment, false);
        @endphp
        <tr class="{{ $payment->needs_review ? 'bg-amber-50' : '' }}">
          <td class="td">{{ ($payment->paid_at ?? $payment->created_at)->translatedFormat('d M Y') }}<span class="sub">{{ ($payment->paid_at ?? $payment->created_at)->format('H:i') }}</span></td>
          <td class="td"><a href="{{ route('eo.orders.show', $order) }}" class="break-all font-semibold text-brand hover:underline">{{ $payment->reference_id ?? $order->order_number }}</a></td>
          <td class="td">{{ \App\Services\Statement::SOURCES[$order->source] ?? $order->source }}</td>
          <td class="td">{{ $payment->channel() }}</td>
          <td class="td"><span class="inline-flex rounded-full border border-emerald-200 bg-emerald-50 px-2 py-1 text-xs font-semibold text-emerald-800">{{ $payment->label() }}</span>@if ($payment->needs_review)<span class="block text-xs font-medium text-red-700" title="{{ $payment->review_note }}">Perlu ditinjau</span>@endif</td>
          <td class="td text-right">{{ $rp($row['amount']) }}</td>
          <td class="td text-right">
            @if ($row['counted'])
              {{ $money(-($row['platform'] + $row['midtrans'])) }}
              <span class="sub">{{ $order->source === 'online' ? 'Online' : 'OTS' }} {{ $money(-$row['platform']) }}</span><span class="sub">Midtrans {{ $money(-$row['midtrans']) }}</span>
            @else – @endif
          </td>
          <td class="td text-right font-semibold">{{ $row['counted'] ? $money($row['net']) : '–' }}</td>
          @include('partials.customer-cell', ['phone' => false])
          <td class="td">{{ \App\Services\Statement::withdrawLabel($payment) }}</td>
        </tr>
      @empty
        <tr><td class="td text-center text-gray-500" colspan="10">Tidak ada pembayaran yang cocok.</td></tr>
      @endforelse
    </tbody>
  </table>
</div>
@include('partials.table-footer', ['paginator' => $payments])
</div>
