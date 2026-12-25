@extends('layouts.eo')
@section('title', 'Upgrade Tiket')
@section('content')
  <div class="mx-auto max-w-xl">
    <h1 class="text-2xl font-bold">Upgrade Tiket</h1>
    <p class="mt-1 text-sm text-gray-600">Scan barcode tiket asal (scanner eksternal) atau ketik kode tiket / nomor pesanan.</p>

    <form method="GET" class="mt-4 flex gap-2" role="search" autocomplete="off">
      <input name="code" value="{{ $code }}" class="input" placeholder="Kode tiket atau nomor pesanan" aria-label="Kode tiket atau nomor pesanan" autofocus autocapitalize="off" spellcheck="false">
      <button class="btn btn-primary">Cari</button>
    </form>

    @if ($code !== '')
      <ul class="mt-6 divide-y divide-violet-100 rounded-2xl border border-violet-100 bg-white">
        @forelse ($tickets as $t)
          @php $item = $t->orderItem; $blocker = $blockers[$t->id]; @endphp
          <li class="flex items-center justify-between gap-4 p-4">
            <div class="min-w-0">
              <p class="font-mono text-sm font-medium">{{ $t->ticket_code }} · {{ $t->quantity }} orang</p>
              <p class="text-sm">{{ $item->ticket_type_name_snapshot }} • {{ \App\Support\Money::rp($paidValues[$t->id]) }}</p>
              <p class="truncate text-xs text-gray-500">{{ $item->order->buyer_name ?? $item->order->user?->name }}
                @if ($item->ticketType?->pass_type === 'daily') • {{ $item->ticketType->valid_date?->translatedFormat('d M Y') }}@endif</p>
              @if ($blocker)<p class="mt-1 text-xs text-red-600">{{ $blocker }}</p>@endif
            </div>
            @unless ($blocker)
              <a href="{{ route('eo.upgrade.show', $t) }}" class="btn btn-primary shrink-0 !py-1">Pilih</a>
            @endunless
          </li>
        @empty
          <li class="p-4 text-sm text-gray-500">Tiket tidak ditemukan.</li>
        @endforelse
      </ul>
    @endif
  </div>
@endsection
