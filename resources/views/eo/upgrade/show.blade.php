@extends('layouts.eo')
@section('title', 'Upgrade Tiket')
@section('content')
  @php $item = $ticket->orderItem; @endphp
  <div class="mx-auto max-w-xl">
    <a href="{{ route('eo.upgrade.index') }}" class="text-sm text-gray-500 hover:text-brand">← Cari tiket lain</a>
    <h1 class="mt-2 text-2xl font-bold">Upgrade Tiket</h1>

    <section class="mt-4 rounded-2xl border border-violet-100 bg-white p-6 text-sm">
      <p class="text-xs uppercase tracking-wide text-gray-400">Tiket saat ini</p>
      <p class="mt-1 text-lg font-bold">{{ $item->ticket_type_name_snapshot }} • {{ \App\Support\Money::rp($paid) }}</p>
      <p class="text-gray-600">{{ $item->product_name_snapshot }} • {{ $item->order->buyer_name ?? $item->order->user?->name }}</p>
      <p class="font-mono text-xs text-gray-500">{{ $ticket->ticket_code }}</p>
      @if ($ticket->checkins->first(fn ($c) => $c->checkin_date->isToday()))
        <p class="mt-2 text-xs font-semibold text-emerald-700">Sudah check-in hari ini. Tiket baru otomatis ikut ter-check-in.</p>
      @endif
    </section>

    @error('target')<p class="mt-4 rounded-lg bg-red-50 px-4 py-2 text-sm text-red-700">{{ $message }}</p>@enderror

    @if ($blocker)
      <p class="mt-4 rounded-xl bg-red-50 px-4 py-4 text-sm text-red-700">{{ $blocker }}</p>
    @elseif ($targets->isEmpty())
      <p class="mt-4 rounded-xl bg-gray-100 px-4 py-4 text-sm text-gray-600">Tidak ada tiket yang lebih tinggi dan masih tersedia untuk hari ini.</p>
    @else
      <form action="{{ route('eo.upgrade.store', $ticket) }}" method="POST" id="up" class="mt-4 space-y-4">
        @csrf
        <label class="block">
          <span class="mb-1 block text-sm font-medium">Jumlah orang yang di-upgrade (maks. {{ $ticket->quantity }})</span>
          <input type="number" name="quantity" id="qty" class="input max-w-[10rem]" min="1" max="{{ $ticket->quantity }}" value="{{ old('quantity', $ticket->quantity) }}" required>
          <span class="mt-1 block text-xs text-gray-500">Selisih di bawah dihitung per orang.</span>
          @error('quantity')<span class="block text-sm text-red-600">{{ $message }}</span>@enderror
        </label>
        <fieldset class="space-y-2">
          <legend class="mb-1 font-semibold">Upgrade ke</legend>
          @foreach ($targets as $t)
            @php $diff = (float) $t->price - $paid; @endphp
            <label class="flex cursor-pointer items-center justify-between gap-4 rounded-2xl border border-violet-100 bg-white p-4 has-[:checked]:border-brand has-[:checked]:bg-brand-surface">
              <span>
                <span class="block font-semibold">{{ $t->name }}</span>
                <span class="block text-xs text-gray-500">{{ \App\Support\Money::rp($t->price) }} • sisa {{ $t->available() }}</span>
              </span>
              <span class="flex items-center gap-4">
                <span class="text-right text-sm font-bold text-brand">+ {{ \App\Support\Money::rp($diff) }}</span>
                <input type="radio" name="target_type_id" value="{{ $t->id }}" data-diff="{{ $diff }}" class="text-brand focus:ring-brand" @checked((int) old('target_type_id') === $t->id) required>
              </span>
            </label>
          @endforeach
          @error('target_type_id')<p class="text-sm text-red-600">{{ $message }}</p>@enderror
        </fieldset>

        <fieldset>
          <legend class="mb-1 text-sm font-medium">Pembayaran selisih</legend>
          <div class="flex flex-wrap gap-4 text-sm">
            @foreach ($methods as $k => $l)
              <label class="flex items-center gap-1"><input type="radio" name="payment_method" value="{{ $k }}" @checked(old('payment_method', 'cash') === $k) class="text-brand focus:ring-brand"> {{ $l }}</label>
            @endforeach
          </div>
        </fieldset>

        <div id="cash-box">
          <x-field label="Uang diterima (Rp)" name="cash_received" type="number" min="0" step="1000" />
          <p class="mt-1 text-sm text-gray-600">Kembalian: <strong id="change">Rp 0</strong></p>
        </div>

        <div class="flex items-center justify-between border-t border-violet-100 pt-4">
          <span class="text-gray-500">Selisih dibayar</span><span id="due" class="text-2xl font-bold">Rp 0</span>
        </div>
        <button id="go" class="btn btn-primary w-full" disabled>Terima pembayaran &amp; upgrade</button>
      </form>

      <script>
        (function () {
          var f = document.getElementById('up'), fmt = new Intl.NumberFormat('id-ID');
          var due = document.getElementById('due'), go = document.getElementById('go'), cash = document.getElementById('cash_received');
          var change = document.getElementById('change'), box = document.getElementById('cash-box');
          function refresh() {
            var t = f.querySelector('[name=target_type_id]:checked'), d = t ? parseFloat(t.dataset.diff) * Math.max(1, parseInt(document.getElementById('qty').value, 10) || 1) : 0;
            due.textContent = 'Rp ' + fmt.format(d); go.disabled = !t;
            change.textContent = 'Rp ' + fmt.format(Math.max(0, (parseFloat(cash.value) || 0) - d));
            var m = f.querySelector('[name=payment_method]:checked'); box.hidden = !m || m.value !== 'cash';
          }
          f.addEventListener('input', refresh); f.addEventListener('change', refresh);
          f.addEventListener('submit', function () { go.disabled = true; });
          refresh();
        })();
      </script>
    @endif
  </div>
@endsection
