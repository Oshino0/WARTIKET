@php
  $rp = fn ($v) => \App\Support\Money::rp($v);
  $money = fn ($v) => \App\Support\Money::signed($v);
  $final = $admin ? $totals['platform_net'] : $totals['net'];
  // [label, nilai bertanda]
  $parts = $admin
    ? [['Fee platform', $totals['platform']], ['Fee Midtrans event platform', -$totals['admin_midtrans']], ['Tiket event platform', $final - $totals['platform'] + $totals['admin_midtrans']]]
    : [['Gross', null], ['Fee platform', -$totals['platform']], ['Fee Midtrans', -$totals['midtrans']]];
@endphp
<form method="GET" class="mt-6 flex flex-wrap gap-2">
  <input type="date" name="from" value="{{ request('from') }}" class="input max-w-[11rem]" aria-label="Dari tanggal">
  <input type="date" name="to" value="{{ request('to') }}" class="input max-w-[11rem]" aria-label="Sampai tanggal">
  <button class="btn btn-ghost">Terapkan</button>
</form>

<div data-live="revenue">
@include('partials.chart', ['bars' => $chart])
<section class="mt-4 rounded-2xl border border-violet-100 bg-white p-6">
  <p class="text-sm text-gray-500">{{ $admin ? 'Pendapatan bersih platform' : 'Omset bersih' }}</p>
  <p class="mt-1 text-3xl font-bold">{{ $money($final) }}</p>
  <ul class="mt-3 flex flex-wrap gap-4 text-sm">
    @foreach ($parts as [$label, $value])
      <li>{{ $label }} <strong>{{ $value === null ? $rp($totals['gross']) : $money($value) }}</strong></li>
    @endforeach
  </ul>
</section>

<dl class="mt-4 grid gap-4 sm:grid-cols-2 lg:grid-cols-3">
  @foreach ([
    ['Omset online', $rp($totals['online']), 'Dibayar lewat Midtrans'],
    ['Omset OTS', $rp($totals['offline']), 'Penjualan di lokasi, termasuk upgrade'],
    ['Gross', $rp($totals['gross']), 'Online + OTS'],
    [$admin ? 'Fee platform terkumpul' : 'Fee', $money($admin ? $totals['platform'] : -($totals['platform'] + $totals['midtrans'])), $admin ? 'Fee dari EO + biaya layanan' : 'Platform + Midtrans'],
    [$admin ? 'Fee OTS' : 'Fee platform OTS', $money($admin ? $totals['fee_offline'] : -$totals['fee_offline']), 'Termasuk upgrade'],
    ['Sudah diwithdraw', $rp($withdrawn), 'Termasuk pengajuan yang masih diproses'],
    ...($admin ? [['Bagian EO', $rp($totals['eo_share']), 'Hak EO dari penjualan']] : []),
    ['Tiket terjual', number_format($sold, 0, ',', '.'), 'Sepanjang waktu'],
  ] as [$label, $value, $hint])
    <div class="rounded-2xl border border-violet-100 bg-white p-4"><dt class="text-sm text-gray-500">{{ $label }}</dt><dd class="mt-1 text-2xl font-bold">{{ $value }}</dd><p class="mt-1 text-xs text-gray-500">{{ $hint }}</p></div>
  @endforeach
</dl>
</div>
<p class="mt-2 text-xs text-gray-500">Fee Midtrans berupa estimasi per metode pembayaran. Filter tanggal tidak berlaku untuk withdraw dan tiket terjual.</p>
