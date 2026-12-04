@extends('layouts.app')
@section('title', 'Pesanan diterima')
@section('content')
  <div class="mx-auto max-w-2xl">
    <div class="rounded-2xl border border-violet-100 bg-white p-6 sm:p-8">
      <p class="text-sm font-semibold uppercase tracking-wide text-brand">Pesanan diterima</p>
      @if (session('status'))
        <p role="status" class="mt-4 rounded-lg bg-violet-50 p-3 text-sm text-brand">{{ session('status') }}</p>
      @endif
      @if ($errors->has('order'))
        <p role="alert" class="mt-4 rounded-lg bg-red-50 p-3 text-sm text-red-700">{{ $errors->first('order') }}</p>
      @endif
      <h1 class="mt-2 text-2xl font-extrabold">
        @if ($order->status === \App\Models\Order::SENT) E-tiket sudah dikirim
        @elseif ($order->status === \App\Models\Order::PAID) Pembayaran diterima
        @elseif ($order->status === \App\Models\Order::PENDING) Menunggu pembayaran
        @elseif ($order->status === \App\Models\Order::REJECTED) Pesanan tidak dikonfirmasi
        @elseif ($order->status === \App\Models\Order::PENDING_VERIFICATION) Menunggu verifikasi admin
        @elseif ($order->status === \App\Models\Order::EXPIRED) Batas pembayaran terlewati
        @elseif ($order->status === \App\Models\Order::CANCELLED) Pesanan dibatalkan
        @else Status pesanan diperbarui
        @endif
      </h1>
      @if ($order->status === \App\Models\Order::SENT)
        <p class="mt-3 text-gray-600">
          Pesananmu sudah dikonfirmasi. E-tiket telah dikirim ke <strong>{{ $order->buyer_email }}</strong>.
        </p>
      @elseif ($order->status === \App\Models\Order::REJECTED)
        <p class="mt-3 text-gray-600">Pesanan ini tidak dapat dikonfirmasi. Hubungi panitia acara jika membutuhkan bantuan.</p>
      @elseif ($order->status === \App\Models\Order::PAID)
        <p class="mt-3 text-gray-600">
          Pembayaran terverifikasi. E-tiket sedang disiapkan untuk dikirim ke <strong>{{ $order->buyer_email }}</strong>.
        </p>
      @elseif ($order->status === \App\Models\Order::PENDING)
        <p class="mt-3 text-gray-600">
          Selesaikan pembayaran sebelum {{ $order->expires_at?->translatedFormat('d M Y, H:i') }} agar tiket tetap dipesan.
          E-tiket akan dikirim ke <strong>{{ $order->buyer_email }}</strong> setelah pembayaran terverifikasi.
        </p>
      @elseif ($order->status === \App\Models\Order::PENDING_VERIFICATION)
        <p class="mt-3 text-gray-600">
          Kami akan mengirim e-tiket ke <strong>{{ $order->buyer_email }}</strong> setelah pesanan dikonfirmasi.
        </p>
      @else
        <p class="mt-3 text-gray-600">Pesanan ini sudah tidak dapat dibayar. Hubungi Support jika pembayaran sudah dilakukan.</p>
      @endif
      <p class="mt-2 text-sm text-gray-500">Simpan nomor pesanan ini untuk referensi.</p>
      <p class="mt-4 rounded-xl bg-brand-surface p-4 text-lg font-bold text-brand">{{ $order->order_number }}</p>

      <div class="mt-6 divide-y divide-violet-100 rounded-xl border border-violet-100">
        @foreach ($order->items as $item)
          <div class="flex justify-between gap-4 p-4 text-sm">
            <div>
              <p class="font-semibold">{{ $item->product_name_snapshot }}</p>
              <p class="text-gray-500">{{ $item->ticket_type_name_snapshot }} × {{ $item->quantity }}</p>
            </div>
            <p class="whitespace-nowrap font-semibold">{{ \App\Support\Money::rp($item->line_total) }}</p>
          </div>
        @endforeach
        <div class="flex justify-between gap-4 p-4 font-bold">
          <span>Total</span>
          <span>{{ \App\Support\Money::rp($order->total) }}</span>
        </div>
      </div>

      @if ($order->status === \App\Models\Order::PENDING && $order->expires_at?->isFuture())
        <form method="POST" action="{{ route('checkout.pay', $order->order_number) }}" class="mt-6" data-snap-pay>
          @csrf
          <button type="submit" class="btn btn-primary w-full">
            {{ $order->payments->first()?->payment_url ? 'Lanjutkan pembayaran' : 'Bayar sekarang' }}
          </button>
        </form>
      @endif

      <a href="{{ route('explore') }}" class="btn btn-primary mt-6">Kembali jelajahi acara</a>
    </div>
  </div>
  @include('customer.partials.snap-pay')
@endsection
