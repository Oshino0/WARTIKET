@extends('layouts.eo')
@section('title', 'Dashboard EO')
@section('content')
  <h1 class="text-2xl font-bold">Halo, {{ auth()->user()->name }}</h1>

  @if ($stats)
    @php $rp = fn ($v) => \App\Support\Money::rp($v); @endphp
  @include('eo.partials.withdraw-form')

  <p class="mt-2 text-xs text-gray-500">Saldo withdraw hanya dari penjualan online. Uang OTS sudah Anda terima langsung.</p>
  <div data-live="unpaid-fee">
  @if ($unpaidFee > 0)
    <p class="mt-4 rounded-2xl border border-amber-300 bg-amber-50 p-4 text-sm text-amber-900">Fee platform OTS yang belum Anda bayar ke admin: <strong>{{ $rp($unpaidFee) }}</strong></p>
  @endif
  </div>
  @include('partials.revenue', ['admin' => false])
  <h2 class="mt-10 text-lg font-bold">Riwayat permintaan withdraw</h2>
  <p class="mt-1 text-sm text-gray-500">Permintaan menunggu persetujuan admin. Transfer ke rekening dilakukan secara manual setelah disetujui.</p>
  <div data-live="withdraw-history" class="mt-4 overflow-x-auto rounded-2xl border border-violet-100 bg-white">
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

  @else
    <p class="mt-4 text-gray-600">Pilih menu operasional di samping untuk mulai bertugas.</p>
  @endif
@endsection
