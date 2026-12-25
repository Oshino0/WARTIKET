@php
  $rp = fn ($v) => \App\Support\Money::rp($v);
  $final = $admin ? $totals['platform_net'] : $totals['net'];
  $parts = $admin
    ? [['Bersih platform', $final, 'bg-emerald-500'], ['Bagian EO', $totals['eo_share'], 'bg-violet-400'], ['Fee Midtrans', $totals['midtrans'], 'bg-amber-400']]
    : [['Omset bersih', $final, 'bg-emerald-500'], ['Fee platform', $totals['platform'], 'bg-violet-400'], ['Fee Midtrans', $totals['midtrans'], 'bg-amber-400']];
@endphp
<form method="GET" class="mt-6 flex flex-wrap gap-2">
  <input type="date" name="from" value="{{ request('from') }}" class="input max-w-[11rem]" aria-label="Dari tanggal">
  <input type="date" name="to" value="{{ request('to') }}" class="input max-w-[11rem]" aria-label="Sampai tanggal">
  <button class="btn btn-ghost">Terapkan</button>
</form>

<section class="mt-4 rounded-2xl border border-violet-100 bg-white p-6">
  <p class="text-sm text-gray-500">{{ $admin ? 'Pendapatan bersih platform' : 'Omset bersih' }}</p>
  <p class="mt-1 text-3xl font-bold">{{ $rp($final) }}</p>
  <div class="mt-4 flex h-3 overflow-hidden rounded-full bg-gray-100" aria-hidden="true">
    @foreach ($parts as [$label, $value, $color])
      <span class="{{ $color }}" style="width: {{ $totals['gross'] > 0 ? max(0, $value) / $totals['gross'] * 100 : 0 }}%"></span>
    @endforeach
  </div>
  <ul class="mt-3 flex flex-wrap gap-4 text-sm">
    @foreach ($parts as [$label, $value, $color])
      <li class="flex items-center gap-2"><span class="h-3 w-3 rounded-full {{ $color }}"></span>{{ $label }} <strong>{{ $rp($value) }}</strong></li>
    @endforeach
  </ul>
</section>

<dl class="mt-4 grid gap-4 sm:grid-cols-2 lg:grid-cols-3">
  @foreach ([
    ['Omset online', $rp($totals['online']), 'Dibayar lewat Midtrans'],
    ['Omset OTS', $rp($totals['offline']), 'Penjualan di lokasi, termasuk upgrade'],
    ['Gross', $rp($totals['gross']), 'Online + OTS'],
    [$admin ? 'Fee platform terkumpul' : 'Fee', $rp($admin ? $totals['platform'] : $totals['platform'] + $totals['midtrans']), $admin ? 'Fee dari EO + biaya layanan' : 'Platform '.$rp($totals['platform']).' + Midtrans '.$rp($totals['midtrans'])],
    [$admin ? 'Fee OTS' : 'Fee platform OTS', $rp($totals['fee_offline']), 'Termasuk upgrade'],
    ['Sudah diwithdraw', $rp($withdrawn), 'Termasuk pengajuan yang masih diproses'],
    ['Tiket terjual', number_format($sold, 0, ',', '.'), 'Sepanjang waktu'],
  ] as [$label, $value, $hint])
    <div class="rounded-2xl border border-violet-100 bg-white p-4"><dt class="text-sm text-gray-500">{{ $label }}</dt><dd class="mt-1 text-2xl font-bold">{{ $value }}</dd><p class="mt-1 text-xs text-gray-500">{{ $hint }}</p></div>
  @endforeach
</dl>
<p class="mt-2 text-xs text-gray-500">Fee Midtrans berupa estimasi per metode pembayaran. Filter tanggal tidak berlaku untuk withdraw dan tiket terjual.</p>
