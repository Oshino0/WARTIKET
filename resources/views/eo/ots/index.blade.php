@extends('layouts.eo')
@section('title', 'Penjualan OTS')
@section('content')
  <h1 class="text-2xl font-bold">Penjualan On The Spot</h1>

  @if ($products->isEmpty())
    <p class="mt-4 rounded-xl bg-gray-100 px-4 py-3 text-sm text-gray-600">Belum ada event aktif yang bisa dijual. Publikasikan event di menu Produk.</p>
  @else
    <form method="GET" class="mt-4 flex flex-wrap gap-3">
      <select name="product_id" class="input max-w-sm" aria-label="Event" onchange="this.form.submit()">
        @foreach ($products as $p)
          <option value="{{ $p->id }}" @selected($product?->id === $p->id)>{{ $p->name }}</option>
        @endforeach
      </select>
      @if ($product?->is_multi_day && $days->isNotEmpty())
        <select name="day" class="input max-w-[14rem]" aria-label="Hari" onchange="this.form.submit()">
          @foreach ($days as $d)
            <option value="{{ $d }}" @selected($day === $d)>{{ \Illuminate\Support\Carbon::parse($d)->translatedFormat('l, d M Y') }}</option>
          @endforeach
        </select>
      @endif
    </form>

    <form action="{{ route('eo.ots.store') }}" method="POST" id="pos" class="mt-6 grid gap-6 lg:grid-cols-5">
      @csrf
      <section class="rounded-2xl border border-violet-100 bg-white p-5 lg:col-span-3">
        <h2 class="font-bold">Pilih tiket</h2>
        @error('items')<p class="mt-2 rounded-lg bg-red-50 px-3 py-2 text-sm text-red-700">{{ $message }}</p>@enderror
        <ul class="mt-3 divide-y divide-violet-100">
          @forelse ($types as $t)
            @php $left = $t->available(); @endphp
            <li class="flex items-center justify-between gap-3 py-3">
              <div>
                <p class="font-semibold">{{ $t->name }} @if ($t->pass_type === 'full')<span class="text-xs font-normal text-gray-500">(terusan)</span>@endif</p>
                <p class="text-sm font-bold text-brand">{{ \App\Support\Money::rp($t->price) }}</p>
                <p class="text-xs {{ $left === 0 ? 'font-semibold text-red-600' : 'text-gray-500' }}">{{ $left === 0 ? 'Habis' : 'Sisa '.$left }}@if ($t->is_sold_out && $left > 0) • ditutup di online @endif</p>
              </div>
              @if ($left > 0)
                <div class="flex items-center gap-1" data-row data-price="{{ (float) $t->price }}">
                  <button type="button" class="btn btn-ghost !px-3 !py-1" data-dec aria-label="Kurangi {{ $t->name }}">−</button>
                  <input type="number" name="items[{{ $t->id }}]" value="{{ old('items.'.$t->id, 0) }}" min="0" max="{{ $left }}" class="w-14 rounded-lg border border-gray-300 py-1 text-center text-sm" aria-label="Jumlah {{ $t->name }}">
                  <button type="button" class="btn btn-ghost !px-3 !py-1" data-inc aria-label="Tambah {{ $t->name }}">+</button>
                </div>
              @endif
            </li>
          @empty
            <li class="py-4 text-sm text-gray-500">Tidak ada tiket aktif untuk event/hari ini.</li>
          @endforelse
        </ul>
      </section>

      <section class="space-y-4 rounded-2xl border border-violet-100 bg-white p-5 lg:col-span-2">
        <h2 class="font-bold">Data pengunjung</h2>
        <x-field label="Nama lengkap" name="buyer_name" required />
        <x-field label="WhatsApp" name="buyer_phone" type="tel" inputmode="tel" />
        <x-field label="Email" name="buyer_email" type="email" hint="Isi salah satu: WhatsApp atau email." />

        <fieldset>
          <legend class="mb-1 text-sm font-medium">Pembayaran</legend>
          <div class="flex flex-wrap gap-3 text-sm">
            @foreach ($methods as $k => $l)
              <label class="flex items-center gap-1"><input type="radio" name="payment_method" value="{{ $k }}" @checked(old('payment_method', 'cash') === $k) class="text-brand focus:ring-brand"> {{ $l }}</label>
            @endforeach
          </div>
          @error('payment_method')<p class="mt-1 text-sm text-red-600">{{ $message }}</p>@enderror
        </fieldset>

        <div id="cash-box">
          <x-field label="Uang diterima (Rp)" name="cash_received" type="number" min="0" step="1000" />
          <p class="mt-1 text-sm text-gray-600">Kembalian: <strong id="change">Rp 0</strong></p>
        </div>

        <label class="flex items-center gap-2 text-sm">
          <input type="checkbox" name="auto_checkin" value="1" class="rounded border-gray-300 text-brand focus:ring-brand" @checked(old('auto_checkin'))>
          Langsung check-in (hari ini)
        </label>

        <div class="flex items-center justify-between border-t border-violet-100 pt-4">
          <span class="text-gray-500">Total</span><span id="total" class="text-2xl font-bold">Rp 0</span>
        </div>
        <button id="pay-btn" class="btn btn-primary w-full" disabled>Bayar &amp; terbitkan tiket</button>
      </section>
    </form>

    <script>
      (function () {
        var form = document.getElementById('pos'), fmt = new Intl.NumberFormat('id-ID');
        var total = document.getElementById('total'), btn = document.getElementById('pay-btn');
        var cash = document.getElementById('cash_received'), change = document.getElementById('change'), box = document.getElementById('cash-box');
        var sum = 0;
        function refresh() {
          sum = 0; var count = 0;
          form.querySelectorAll('[data-row]').forEach(function (r) {
            var q = parseInt(r.querySelector('input').value, 10) || 0;
            sum += q * parseFloat(r.dataset.price); count += q;
          });
          total.textContent = 'Rp ' + fmt.format(sum);
          btn.disabled = count === 0;
          var rec = parseFloat(cash.value) || 0;
          change.textContent = 'Rp ' + fmt.format(Math.max(0, rec - sum));
          var method = form.querySelector('[name=payment_method]:checked');
          box.hidden = !method || method.value !== 'cash';
        }
        form.querySelectorAll('[data-row]').forEach(function (r) {
          var i = r.querySelector('input'), max = parseInt(i.max, 10);
          r.querySelector('[data-inc]').addEventListener('click', function () { i.value = Math.min(max, (parseInt(i.value, 10) || 0) + 1); refresh(); });
          r.querySelector('[data-dec]').addEventListener('click', function () { i.value = Math.max(0, (parseInt(i.value, 10) || 0) - 1); refresh(); });
          i.addEventListener('input', refresh);
        });
        form.addEventListener('input', refresh);
        form.addEventListener('submit', function () { btn.disabled = true; });
        refresh();
      })();
    </script>

    <h2 class="mt-10 text-lg font-bold">Penjualan terakhir</h2>
    <div class="mt-3 overflow-x-auto rounded-2xl border border-violet-100 bg-white">
      <table class="w-full min-w-[28rem]">
        <tbody class="divide-y divide-violet-100">
          @forelse ($recent as $o)
            <tr>
              <td class="td font-medium"><a href="{{ route('eo.ots.receipt', $o) }}" class="hover:text-brand">{{ $o->order_number }}</a></td>
              <td class="td">{{ $o->buyer_name }}</td>
              <td class="td">{{ $o->items->sum('quantity') }} tiket</td>
              <td class="td text-right">{{ \App\Support\Money::rp($o->total) }}</td>
              <td class="td text-gray-500">{{ $o->created_at->format('H:i') }}</td>
            </tr>
          @empty
            <tr><td class="td text-center text-gray-500">Belum ada penjualan.</td></tr>
          @endforelse
        </tbody>
      </table>
    </div>
  @endif
@endsection
