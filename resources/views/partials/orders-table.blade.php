@php $rp = fn ($v) => \App\Support\Money::rp($v); @endphp
<div class="mt-4 overflow-x-auto rounded-2xl border border-violet-100 bg-white">
  <table class="w-full min-w-[64rem]">
    <thead class="bg-brand-surface"><tr><th class="th">Pembeli</th><th class="th">Tiket</th><th class="th text-right">Gross</th><th class="th text-right">Fee</th><th class="th text-right">Bersih</th><th class="th">Sumber</th><th class="th">Dibuat</th><th class="th">Status</th><th class="th"></th></tr></thead>
    <tbody class="divide-y divide-violet-100">
      @forelse ($orders as $order)
        @php
          $m = $order->money($admin);
          $payment = $order->payments->firstWhere('status', \App\Models\Payment::PAID) ?? $order->payments->sortByDesc('id')->first();
          $url = route($admin ? 'admin.orders.show' : 'eo.orders.show', $order);
        @endphp
        <tr>
          <td class="td">{{ $order->buyer_name ?? $order->user?->name }}<br><span class="text-xs text-gray-500">{{ $order->buyer_email ?? $order->user?->email }}</span>
            @if ($admin)<br><span class="text-xs text-gray-500">{{ $order->buyer_phone ?? $order->user?->phone }}</span>@endif</td>
          <td class="td">
            @foreach ($order->items as $item)
              <div><span class="font-medium">{{ $item->ticket_type_name_snapshot }}</span><span class="text-gray-500"> × {{ $item->quantity }}</span></div>
            @endforeach
          </td>
          <td class="td text-right">{{ $rp($m['gross']) }}<br><span class="text-xs text-gray-500">{{ $payment?->payment_method ? ucwords(str_replace(['_', '/'], [' ', ' · '], $payment->payment_method)) : 'Belum ada metode' }}</span></td>
          <td class="td text-right">
            @if ($m['counted'])
              {{ $rp($m['platform'] + $m['midtrans']) }}<br><span class="whitespace-nowrap text-xs text-gray-500">Platform {{ $rp($m['platform']) }}</span><br><span class="whitespace-nowrap text-xs text-gray-500">Midtrans {{ $rp($m['midtrans']) }}</span>
            @else – @endif
          </td>
          <td class="td text-right font-semibold">{{ $m['counted'] ? $rp($m['net']) : '–' }}</td>
          <td class="td">{{ ['ots' => 'OTS', 'upgrade' => 'Upgrade'][$order->source] ?? 'Online' }}</td>
          <td class="td text-gray-500">{{ $order->created_at->translatedFormat('d M Y, H:i') }}</td>
          <td class="td"><x-status-badge :order="$order" />
            @if ($admin && $payment)
              <div class="mt-1 text-xs text-gray-500">Bayar: {{ $payment->label() }}<br>{{ $payment->reference_id }}
                @if ($w = $payment->withdrawals->sortByDesc('id')->first())<br>Withdraw: {{ $w->label() }}@endif</div>
              @if ($payment->needs_review)<div class="text-xs font-medium text-red-700">Perlu ditinjau: {{ $payment->review_note }}</div>@endif
            @endif
          </td>
          <td class="td text-right"><a href="{{ $url }}" class="btn btn-ghost !py-1">Detail</a></td>
        </tr>
      @empty
        <tr><td class="td text-center text-gray-500" colspan="9">{{ $admin ? 'Tidak ada pesanan.' : 'Belum ada transaksi berhasil.' }}</td></tr>
      @endforelse
    </tbody>
  </table>
</div>
<div class="mt-4">{{ $orders->links() }}</div>
