@extends('layouts.eo')
@section('title', 'Pesanan ' . $order->order_number)
@section('content')
  <div class="mx-auto max-w-4xl">
    <a href="{{ route('eo.orders.index') }}" class="text-sm font-semibold text-brand">← Kembali ke pesanan</a>

    <div class="mt-4 flex flex-wrap items-start justify-between gap-4">
      <div>
        <h1 class="text-2xl font-bold">{{ $order->order_number }}</h1>
        <p class="mt-1 text-sm text-gray-500">Dibuat {{ $order->created_at->translatedFormat('d F Y, H:i') }} • {{ $order->source === 'ots' ? 'On The Spot' : 'Online' }}</p>
      </div>
      <x-status-badge :order="$order" />
    </div>

    <section class="mt-6 rounded-2xl border border-violet-100 bg-white p-6">
      <h2 class="font-bold">Data pembeli</h2>
      <dl class="mt-4 grid gap-4 text-sm sm:grid-cols-2">
        <div><dt class="text-gray-500">Nama</dt><dd class="font-medium">{{ $order->buyer_name ?? $order->user?->name }}</dd></div>
        <div><dt class="text-gray-500">Email</dt><dd class="font-medium">{{ $order->buyer_email ?? $order->user?->email }}</dd></div>
        <div><dt class="text-gray-500">WhatsApp</dt><dd class="font-medium">{{ $order->buyer_phone ?? $order->user?->phone ?? '—' }}</dd></div>
      </dl>
    </section>

    <section class="mt-6 overflow-hidden rounded-2xl border border-violet-100 bg-white">
      <h2 class="px-6 pt-6 font-bold">Detail tiket</h2>
      <div class="mt-4 divide-y divide-violet-100">
        @foreach ($order->items as $item)
          <div class="flex flex-wrap justify-between gap-4 px-6 py-4">
            <div>
              <p class="font-semibold">{{ $item->product_name_snapshot }}</p>
              <p class="text-sm text-gray-500">{{ $item->ticket_type_name_snapshot }} × {{ $item->quantity }}</p>
              <p class="mt-1 text-xs text-gray-500">Harga satuan {{ \App\Support\Money::rp($item->unit_price) }}</p>
            </div>
            <p class="font-semibold">{{ \App\Support\Money::rp($item->line_total) }}</p>
          </div>
        @endforeach
      </div>
      <div class="flex justify-between border-t border-violet-100 px-6 py-4 font-bold">
        <span>Total</span>
        <span>{{ \App\Support\Money::rp($order->total) }}</span>
      </div>
    </section>

    @php $hasTickets = $order->items->flatMap->tickets->isNotEmpty(); @endphp
    @if ($hasTickets)
      <section class="mt-6 overflow-hidden rounded-2xl border border-violet-100 bg-white">
        <h2 class="px-6 pt-6 font-bold">Barcode &amp; status check-in</h2>
        <div class="mt-4 divide-y divide-violet-100 text-sm">
          @foreach ($order->items as $item)
            @foreach ($item->tickets as $ticket)
              <div class="flex flex-wrap items-center justify-between gap-2 px-6 py-4">
                <div>
                  <p class="font-mono font-medium">{{ $ticket->ticket_code }} · {{ $ticket->quantity }} orang</p>
                  @if ($ticket->upgradedFrom)<p class="text-xs text-violet-700">Hasil upgrade dari {{ $ticket->upgradedFrom->ticket_code }}</p>@endif
                  @foreach ($ticket->upgradedTo as $next)<p class="text-xs text-violet-700">{{ $next->quantity }} orang dipindah ke {{ $next->ticket_code }}</p>@endforeach
                  <p class="text-xs text-gray-500">{{ $item->ticket_type_name_snapshot }}@if ($item->ticketType?->pass_type === 'daily') • {{ $item->ticketType->valid_date?->translatedFormat('d M Y') }}@elseif ($item->ticketType?->pass_type === 'full') • semua hari @endif</p>
                </div>
                <div class="flex flex-wrap justify-end gap-1">
                  @forelse ($ticket->checkins->sortBy('checkin_date') as $c)
                    <span class="rounded-full bg-emerald-50 px-2 py-1 text-xs text-emerald-800">Check-in {{ $c->checkin_date->translatedFormat('d M') }}, {{ $c->checked_in_at->format('H:i') }}</span>
                  @empty
                    <span class="rounded-full bg-gray-100 px-2 py-1 text-xs text-gray-600">{{ $ticket->status === 'valid' ? 'Belum check-in' : ucfirst($ticket->status) }}</span>
                  @endforelse
                </div>
              </div>
            @endforeach
          @endforeach
        </div>
      </section>
    @endif
  </div>
@endsection
