@extends('layouts.eo')
@section('title', 'Pembayaran')
@section('content')
  @php $rp = fn ($v) => \App\Support\Money::rp($v); @endphp
  <h1 class="text-2xl font-bold">Pembayaran &amp; Laporan Keuangan</h1>

  <form method="GET" class="mt-6 flex flex-wrap items-center gap-4">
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
      @foreach (\App\Models\Payment::filterLabels() as $v => $l)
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
      ['Belum dicairkan', $rp($outstanding), 'Bersih online − komisi penjualan di lokasi − dana dicairkan'],
    ] as [$label, $value, $hint])
      <div class="bg-white p-4"><dt class="text-xs text-gray-500">{{ $label }}</dt><dd class="mt-1 text-xl font-bold">{{ $value }}</dd><p class="mt-1 text-xs text-gray-400">{{ $hint }}</p></div>
    @endforeach
  </dl>
  <p class="mt-2 text-xs text-gray-500">Ringkasan mengikuti filter tanggal dan sumber. "Belum dicairkan" selalu dihitung dari seluruh transaksi.</p>

  <div class="mt-6 rounded-2xl border border-violet-100 bg-white p-4">
    @if (floor($withdrawalQuote['amount']) >= 1)
      <details @if ($errors->has('amount')) open @endif>
        <summary class="btn btn-primary inline-flex cursor-pointer">Ajukan withdraw · maksimal {{ $rp($withdrawalQuote['amount']) }}</summary>
        <p class="mt-4 text-sm text-gray-500">Nominal dapat diatur sampai saldo tersedia. Permintaan menunggu persetujuan admin.</p>
        <form action="{{ route('eo.withdrawals.store') }}" method="POST" class="mt-4 grid max-w-xl gap-4 sm:grid-cols-2">
          @csrf
          <label class="sm:col-span-2">
            <span class="mb-1 block text-sm font-medium">Nominal withdraw (Rp)</span>
            <input class="input" type="number" name="amount" value="{{ old('amount') }}" min="1" max="{{ (int) floor($withdrawalQuote['amount']) }}" step="1" inputmode="numeric" placeholder="Masukkan nominal withdraw" required>
            @error('amount')<span class="mt-1 block text-sm text-red-600">{{ $message }}</span>@enderror
          </label>
          <input class="input sm:col-span-2" name="beneficiary_name" value="{{ auth()->user()->organization_name ?: auth()->user()->name }}" maxlength="255" placeholder="Nama pemilik rekening" required>
          <input class="input" name="beneficiary_account" inputmode="numeric" pattern="[0-9]{4,32}" maxlength="32" placeholder="Nomor rekening / e-wallet" required>
          <input class="input" name="beneficiary_bank" pattern="[A-Za-z0-9_]{2,30}" maxlength="30" placeholder="Kode bank, mis. bca" required>
          <button class="btn btn-primary sm:col-span-2" type="submit">Ajukan withdraw</button>
        </form>
      </details>
    @else
      <p class="text-sm text-gray-500">Belum ada saldo tersedia untuk withdraw.</p>
    @endif
  </div>

  <div class="mt-6 overflow-x-auto rounded-2xl border border-violet-100 bg-white">
    <table class="w-full min-w-[62rem]">
      <thead class="bg-brand-surface"><tr><th class="th">Referensi</th><th class="th">Pesanan</th><th class="th">Sumber</th><th class="th text-right">Jumlah</th><th class="th">Metode</th><th class="th">Status</th><th class="th">Dibayar</th><th class="th">Withdraw</th></tr></thead>
      <tbody class="divide-y divide-violet-100">
        @forelse ($payments as $payment)
          @php
            $withdrawal = $payment->withdrawals->first();
          @endphp
          <tr>
            <td class="td font-medium">{{ $payment->reference_id ?? '–' }}</td>
            <td class="td"><a href="{{ route('eo.orders.show', $payment->order_id) }}" class="hover:text-brand">{{ $payment->order->order_number }}</a></td>
            <td class="td">{{ ['online' => 'Online', 'ots' => 'OTS', 'upgrade' => 'Upgrade'][$payment->order->source] ?? $payment->order->source }}</td>
            <td class="td text-right">{{ $rp($payment->amount) }}</td>
            <td class="td">{{ $payment->payment_method ?? '–' }}</td>
            <td class="td">{{ $payment->label() }}</td>
            <td class="td text-gray-500">{{ $payment->paid_at?->translatedFormat('d M Y, H:i') ?? '–' }}</td>
            <td class="td">
              @if ($withdrawal)
                <span class="{{ $withdrawal->status === \App\Models\Withdrawal::REJECTED ? 'text-red-700' : '' }}">{{ $withdrawal->label() }}</span>
              @else
                <span class="text-gray-500">Belum diajukan</span>
              @endif
            </td>
          </tr>
        @empty
          <tr><td class="td text-center text-gray-500" colspan="8">Belum ada pembayaran.</td></tr>
        @endforelse
      </tbody>
    </table>
  </div>
  <div class="mt-4">{{ $payments->links() }}</div>

  <h2 class="mt-10 text-lg font-bold">Riwayat permintaan withdraw</h2>
  <p class="mt-1 text-sm text-gray-500">Permintaan menunggu persetujuan admin. Transfer ke rekening dilakukan secara manual setelah disetujui.</p>
  <div class="mt-4 overflow-x-auto rounded-2xl border border-violet-100 bg-white">
    <table class="w-full min-w-[42rem]">
      <thead class="bg-brand-surface"><tr><th class="th">Tanggal</th><th class="th text-right">Jumlah</th><th class="th">Status</th><th class="th">Catatan admin</th></tr></thead>
      <tbody class="divide-y divide-violet-100">
        @forelse ($withdrawals as $withdrawal)
          <tr>
            <td class="td">{{ $withdrawal->created_at->translatedFormat('d M Y, H:i') }}</td>
            <td class="td text-right">{{ $rp($withdrawal->amount) }}</td>
            <td class="td">{{ $withdrawal->label() }}</td>
            <td class="td text-gray-500">{{ $withdrawal->admin_note ?? '–' }}</td>
          </tr>
        @empty
          <tr><td class="td text-center text-gray-500" colspan="4">Belum ada permintaan withdraw.</td></tr>
        @endforelse
      </tbody>
    </table>
  </div>

  <h2 class="mt-10 text-lg font-bold">Riwayat pencairan dana admin</h2>
  <div class="mt-4 overflow-x-auto rounded-2xl border border-violet-100 bg-white">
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
