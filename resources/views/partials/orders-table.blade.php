@php $rp = fn ($v) => \App\Support\Money::rp($v); @endphp
@include('partials.result-count', ['paginator' => $orders])
<div class="table-scroll" tabindex="0" role="region" aria-label="Daftar pesanan">
  <table class="data-table">
    <thead><tr><th class="th">Tanggal &amp; waktu</th><th class="th">Order ID</th><th class="th">Jenis transaksi</th><th class="th">Channel</th><th class="th">Status</th><th class="th text-right">Jumlah</th><th class="th">Email pelanggan</th><th class="th">Nama pembeli</th>@if ($admin)<th class="th">Telepon</th>@endif<th class="th">Tiket</th></tr></thead>
    <tbody class="divide-y divide-violet-100">
      @forelse ($orders as $order)
        @php
          $payment = $order->payments->firstWhere('status', \App\Models\Payment::PAID) ?? $order->payments->sortByDesc('id')->first();
          $email = $order->buyer_email ?? $order->user?->email;
        @endphp
        <tr class="hover:bg-gray-50">
          <td class="td">{{ $order->created_at->translatedFormat('d M Y, H:i') }}</td>
          <td class="td"><a href="{{ route($admin ? 'admin.orders.show' : 'eo.orders.show', $order) }}" class="font-semibold text-brand hover:underline">{{ $order->order_number }}</a></td>
          <td class="td">{{ ['ots' => 'OTS', 'upgrade' => 'Upgrade'][$order->source] ?? 'Online' }}</td>
          <td class="td">{{ $payment?->channel() ?? '–' }}</td>
          <td class="td"><x-status-badge :order="$order" />
            @if ($admin && $payment?->needs_review)<span class="ml-2 text-xs font-medium text-red-700" title="{{ $payment->review_note }}">Perlu ditinjau</span>@endif</td>
          <td class="td text-right">{{ $rp($admin ? $order->total : $order->subtotal) }}</td>
          <td class="td">{{ $email ?? '–' }}</td>
          <td class="td">{{ $order->buyer_name ?? $order->user?->name ?? '–' }}</td>
          @if ($admin)<td class="td">{{ $order->buyer_phone ?? $order->user?->phone ?? '–' }}</td>@endif
          <td class="td">
            @foreach ($order->items as $item)
              <span class="font-medium">{{ $item->ticket_type_name_snapshot }}</span><span class="text-gray-500"> × {{ $item->quantity }}</span>@if (! $loop->last), @endif
            @endforeach
          </td>
        </tr>
      @empty
        <tr><td class="td text-center text-gray-500" colspan="{{ $admin ? 10 : 9 }}">{{ $admin ? 'Tidak ada pesanan.' : 'Belum ada transaksi berhasil.' }}</td></tr>
      @endforelse
    </tbody>
  </table>
</div>
@include('partials.table-footer', ['paginator' => $orders])
