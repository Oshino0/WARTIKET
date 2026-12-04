@extends('layouts.eo')
@section('title', 'Dashboard EO')
@section('content')
  <h1 class="text-2xl font-bold">Halo, {{ auth()->user()->name }}</h1>

  @if ($stats)
    <dl class="mt-6 grid gap-px overflow-hidden rounded-2xl border border-violet-100 bg-violet-100 sm:grid-cols-5">
      @foreach ([
        ['Omzet (dibayar)', \App\Support\Money::rp($stats['revenue'])],
        ['Total pesanan', number_format($stats['orders'], 0, ',', '.')],
        ['Menunggu bayar', number_format($stats['pending'], 0, ',', '.')],
        ['Tiket terjual', number_format($stats['tickets_sold'], 0, ',', '.')],
        ['Event aktif', number_format($stats['products'], 0, ',', '.')],
      ] as [$label, $value])
        <div class="bg-white p-4"><dt class="text-xs text-gray-500">{{ $label }}</dt><dd class="mt-1 text-xl font-bold">{{ $value }}</dd></div>
      @endforeach
    </dl>

    <h2 class="mt-10 text-lg font-bold">Pesanan terbaru</h2>
    <div class="mt-3 overflow-x-auto rounded-2xl border border-violet-100 bg-white">
      <table class="w-full min-w-[32rem]">
        <thead class="bg-brand-surface"><tr><th class="th">Pesanan</th><th class="th">Pembeli</th><th class="th text-right">Total</th><th class="th">Status</th></tr></thead>
        <tbody class="divide-y divide-violet-100">
          @forelse ($recent as $order)
            <tr>
              <td class="td font-medium">{{ $order->order_number }}</td>
              <td class="td">{{ $order->buyer_name ?? $order->user?->name }}</td>
              <td class="td text-right">{{ \App\Support\Money::rp($order->total) }}</td>
              <td class="td"><x-status-badge :order="$order" /></td>
            </tr>
          @empty
            <tr><td class="td text-center text-gray-500" colspan="4">Belum ada pesanan.</td></tr>
          @endforelse
        </tbody>
      </table>
    </div>
  @else
    <p class="mt-3 text-gray-600">Pilih menu operasional di samping untuk mulai bertugas.</p>
  @endif
@endsection
