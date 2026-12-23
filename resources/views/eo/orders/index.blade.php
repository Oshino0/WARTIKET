@extends('layouts.eo')
@section('title', 'Pesanan')
@section('content')
  <div class="flex flex-wrap items-center justify-between gap-3">
    <h1 class="text-2xl font-bold">Pesanan</h1>
    <a href="{{ route('eo.orders.export', request()->query()) }}" class="btn btn-ghost">Ekspor CSV</a>
  </div>

  <form method="GET" class="mt-6 grid gap-3 sm:grid-cols-2 lg:grid-cols-6" role="search">
    <input name="q" value="{{ request('q') }}" placeholder="Nomor, nama, email, telepon" aria-label="Cari pesanan" class="input lg:col-span-2">
    <select name="product_id" class="input" aria-label="Event">
      <option value="">Semua event</option>
      @foreach ($products as $p)
        <option value="{{ $p->id }}" @selected((string) request('product_id') === (string) $p->id)>{{ $p->name }}</option>
      @endforeach
    </select>
    <input type="date" name="day" value="{{ request('day') }}" class="input" aria-label="Tanggal berlaku tiket" title="Tanggal berlaku tiket">
    <select name="status" class="input" aria-label="Status">
      <option value="">Semua status</option>
      @foreach (\App\Models\Order::filterLabels() as $value => $label)
        <option value="{{ $value }}" @selected(request('status') === $value)>{{ $label }}</option>
      @endforeach
    </select>
    <select name="source" class="input" aria-label="Sumber">
      <option value="">Semua sumber</option>
      <option value="online" @selected(request('source') === 'online')>Online</option>
      <option value="ots" @selected(request('source') === 'ots')>On The Spot</option>
      <option value="upgrade" @selected(request('source') === 'upgrade')>Upgrade</option>
    </select>
    <div class="flex gap-2 sm:col-span-2 lg:col-span-6">
      <button class="btn btn-primary">Terapkan filter</button>
      <a href="{{ route('eo.orders.index') }}" class="btn btn-ghost">Reset</a>
    </div>
  </form>

  <div class="mt-4 overflow-x-auto rounded-2xl border border-violet-100 bg-white">
    <table class="w-full min-w-[48rem]">
      <thead class="bg-brand-surface"><tr><th class="th">Pesanan</th><th class="th">Pembeli</th><th class="th">Tiket</th><th class="th text-right">Total</th><th class="th">Sumber</th><th class="th">Dibuat</th><th class="th">Status</th><th class="th"></th></tr></thead>
      <tbody class="divide-y divide-violet-100">
        @forelse ($orders as $order)
          <tr>
            <td class="td font-medium"><a href="{{ route('eo.orders.show', $order) }}" class="hover:text-brand">{{ $order->order_number }}</a></td>
            <td class="td">{{ $order->buyer_name ?? $order->user?->name }}<br><span class="text-xs text-gray-500">{{ $order->buyer_email ?? $order->user?->email }}</span></td>
            <td class="td">
              <div class="space-y-1">
                @forelse ($order->items as $item)
                  <div><span class="font-medium">{{ $item->ticket_type_name_snapshot }}</span><span class="text-gray-500"> × {{ $item->quantity }}</span></div>
                @empty
                  <span class="text-gray-400">–</span>
                @endforelse
              </div>
            </td>
            <td class="td text-right">{{ \App\Support\Money::rp($order->total) }}</td>
            <td class="td"><span class="rounded-full px-2 py-0.5 text-xs {{ $order->source === 'ots' ? 'bg-amber-50 text-amber-800' : 'bg-brand-surface text-brand' }}">{{ ['ots' => 'OTS', 'upgrade' => 'Upgrade'][$order->source] ?? 'Online' }}</span></td>
            <td class="td text-gray-500">{{ $order->created_at->translatedFormat('d M Y, H:i') }}</td>
            <td class="td"><x-status-badge :order="$order" /></td>
            <td class="td text-right"><a href="{{ route('eo.orders.show', $order) }}" class="btn btn-ghost !py-1">Detail</a></td>
          </tr>
        @empty
          <tr><td class="td text-center text-gray-500" colspan="8">Tidak ada pesanan.</td></tr>
        @endforelse
      </tbody>
    </table>
  </div>
  <div class="mt-4">{{ $orders->links() }}</div>
@endsection
