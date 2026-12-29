@extends('layouts.eo')
@section('title', 'Tampilan Cetak')
@section('content')
  <h1 class="text-2xl font-bold">Struk tiket OTS</h1>
  <p class="mt-1 text-sm text-gray-500">Dibuat ringkas agar cetak cepat. Event, tiket, kode, nomor pesanan, waktu, pembayaran, dan kasir selalu tercetak.</p>
  <div class="mt-6 grid gap-6 lg:grid-cols-[1fr_18rem]">
    <form id="tpl" action="{{ route('eo.print-template.update') }}" method="POST" class="max-w-md space-y-4">
      @csrf @method('PUT')
      <label class="block text-sm font-medium">Kertas
        <select name="paper" class="input mt-1">@foreach (\App\Services\PrintTemplate::PAPERS as $value => $label)<option value="{{ $value }}" @selected(old('paper', $template['paper']) === $value)>{{ $label }}</option>@endforeach</select></label>
      <label class="block text-sm font-medium">Ukuran QR
        <input type="range" name="qr_size" min="120" max="220" step="10" value="{{ old('qr_size', $template['qr_size']) }}" class="mt-1 w-full"></label>
      <label class="flex items-center gap-2 text-sm"><input type="checkbox" name="show_buyer" value="1" @checked($template['show_buyer'])> Cetak nama &amp; nomor pembeli</label>
      <x-field label="Catatan singkat (opsional)" name="footer" :value="$template['footer']" maxlength="80" />
      <button class="btn btn-primary w-full">Simpan</button>
    </form>

    <div aria-label="Contoh struk" class="h-fit rounded-xl border border-dashed border-violet-300 bg-white p-2 text-center text-xs leading-tight">
      <p class="font-extrabold">Nama Event</p>
      <p class="text-sm font-bold">Reguler · 2 orang · 12/01/27</p>
      <div data-p="qr" class="mx-auto my-1 flex items-center justify-center border-4 border-black text-xl font-bold">QR</div>
      <p class="font-mono font-bold">TKT-CONTOH</p>
      <p>JT-CONTOH · 12/01 19:05</p>
      <p>CASH Rp 300.000</p>
      <p data-p="buyer">Budi · 0812xxxx</p>
      <p>Kasir: Sari</p>
      <p data-p="footer" class="whitespace-pre-line"></p>
    </div>
  </div>
  <script>
    (() => {
      const f = document.getElementById('tpl'), el = (n) => document.querySelector(`[data-p="${n}"]`);
      const draw = () => {
        el('footer').textContent = f.elements.footer.value;
        el('qr').style.width = el('qr').style.height = f.elements.qr_size.value + 'px';
        el('buyer').hidden = !f.elements.show_buyer.checked;
      };
      f.addEventListener('input', draw); draw();
    })();
  </script>
@endsection
