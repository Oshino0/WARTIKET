@extends('layouts.eo')
@section('title', 'Pembayaran')
@section('content')
  @php $rp = fn ($v) => \App\Support\Money::rp($v); @endphp
  <h1 class="text-2xl font-bold">Pembayaran &amp; Laporan Keuangan</h1>

  <form method="GET" class="mt-6 flex flex-wrap items-center gap-3">
    <input type="date" name="from" value="{{ request('from') }}" class="input max-w-[11rem]" aria-label="Dari tanggal">
    <input type="date" name="to" value="{{ request('to') }}" class="input max-w-[11rem]" aria-label="Sampai tanggal">
    <select name="source" class="input max-w-[11rem]" aria-label="Sumber">
      <option value="">Semua sumber</option>
      @foreach (['online' => 'Online', 'ots' => 'On The Spot', 'upgrade' => 'Upgrade'] as $v => $l)
        <option value="{{ $v }}" @selected(request('source') === $v)>{{ $l }}</option>
      @endforeach
    </select>
    <select name="status" class="input max-w-[11rem]" aria-label="Status">
      <option value="">Semua status</option>
      @foreach (\App\Models\Payment::LABELS as $v => $l)
        <option value="{{ $v }}" @selected(request('status') === $v)>{{ $l }}</option>
      @endforeach
    </select>
    <button class="btn btn-primary">Filter</button>
  </form>

  <dl class="mt-6 grid gap-px overflow-hidden rounded-2xl border border-violet-100 bg-violet-100 sm:grid-cols-4">
    @foreach ([
      ['Pendapatan kotor', $rp($summary['gross']), 'Harga tiket pesanan lunas'],
      ['Komisi platform', '− '.$rp($summary['commission']), 'Sesuai persentase tiap pesanan'],
      ['Pendapatan bersih', $rp($summary['net']), $summary['orders'].' pesanan lunas'],
      ['Belum dicairkan', $rp($outstanding), 'Total bersih − dana yang sudah ditransfer'],
    ] as [$label, $value, $hint])
      <div class="bg-white p-4"><dt class="text-xs text-gray-500">{{ $label }}</dt><dd class="mt-1 text-xl font-bold">{{ $value }}</dd><p class="mt-1 text-xs text-gray-400">{{ $hint }}</p></div>
    @endforeach
  </dl>
  <p class="mt-2 text-xs text-gray-500">Ringkasan mengikuti filter tanggal dan sumber. "Belum dicairkan" selalu dihitung dari seluruh transaksi.</p>

  <div class="mt-6 overflow-x-auto rounded-2xl border border-violet-100 bg-white">
    <table class="w-full min-w-[48rem]">
      <thead class="bg-brand-surface"><tr><th class="th">Referensi</th><th class="th">Pesanan</th><th class="th">Sumber</th><th class="th text-right">Jumlah</th><th class="th">Metode</th><th class="th">Status</th><th class="th">Dibayar</th></tr></thead>
      <tbody class="divide-y divide-violet-100">
        @forelse ($payments as $payment)
          <tr>
            <td class="td font-medium">{{ $payment->reference_id ?? '–' }}</td>
            <td class="td"><a href="{{ route('eo.orders.show', $payment->order_id) }}" class="hover:text-brand">{{ $payment->order->order_number }}</a></td>
            <td class="td">{{ ['online' => 'Online', 'ots' => 'OTS', 'upgrade' => 'Upgrade'][$payment->order->source] ?? $payment->order->source }}</td>
            <td class="td text-right">{{ $rp($payment->amount) }}</td>
            <td class="td">{{ $payment->payment_method ?? '–' }}</td>
            <td class="td">{{ $payment->label() }}</td>
            <td class="td text-gray-500">{{ $payment->paid_at?->translatedFormat('d M Y, H:i') ?? '–' }}</td>
          </tr>
        @empty
          <tr><td class="td text-center text-gray-500" colspan="7">Belum ada pembayaran.</td></tr>
        @endforelse
      </tbody>
    </table>
  </div>
  <div class="mt-4">{{ $payments->links() }}</div>

  <h2 class="mt-10 text-lg font-bold">Riwayat pencairan dana</h2>
  <div class="mt-3 overflow-x-auto rounded-2xl border border-violet-100 bg-white">
    <table class="w-full min-w-[28rem]">
      <thead class="bg-brand-surface"><tr><th class="th">Tanggal</th><th class="th text-right">Jumlah</th><th class="th">Catatan</th></tr></thead>
      <tbody class="divide-y divide-violet-100">
        @forelse ($payouts as $p)
          <tr><td class="td">{{ $p->paid_at->translatedFormat('d M Y') }}</td><td class="td text-right">{{ $rp($p->amount) }}</td><td class="td text-gray-500">{{ $p->note }}</td></tr>
        @empty
          <tr><td class="td text-center text-gray-500" colspan="3">Belum ada pencairan.</td></tr>
        @endforelse
      </tbody>
    </table>
  </div>
@endsection
