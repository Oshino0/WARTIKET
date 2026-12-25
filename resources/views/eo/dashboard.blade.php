@extends('layouts.eo')
@section('title', 'Dashboard EO')
@section('content')
  <h1 class="text-2xl font-bold">Halo, {{ auth()->user()->name }}</h1>

  @if ($stats)
    @php $rp = fn ($v) => \App\Support\Money::rp($v); @endphp
  <div class="mt-6 rounded-2xl border border-violet-100 bg-white p-4">
    @if (floor($available) >= 1)
      <details @if ($errors->has('amount')) open @endif>
        <summary class="btn btn-primary inline-flex cursor-pointer">Ajukan withdraw · maksimal {{ $rp($available) }}</summary>
        <p class="mt-4 text-sm text-gray-500">Nominal dapat diatur sampai saldo tersedia. Permintaan menunggu persetujuan admin.</p>
        <form action="{{ route('eo.withdrawals.store') }}" method="POST" class="mt-4 grid max-w-xl gap-4 sm:grid-cols-2">
          @csrf
          <label class="sm:col-span-2">
            <span class="mb-1 block text-sm font-medium">Nominal withdraw (Rp)</span>
            <input class="input" type="number" name="amount" value="{{ old('amount') }}" min="1" max="{{ (int) floor($available) }}" step="1" inputmode="numeric" placeholder="Masukkan nominal withdraw" required>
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

  <p class="mt-2 text-xs text-gray-500">Saldo withdraw hanya dari penjualan online. Uang OTS sudah Anda terima langsung.</p>
  @if ($unpaidFee > 0)
    <p class="mt-4 rounded-2xl border border-amber-300 bg-amber-50 p-4 text-sm text-amber-900">Fee platform OTS yang belum Anda bayar ke admin: <strong>{{ $rp($unpaidFee) }}</strong></p>
  @endif
  @include('partials.revenue', ['admin' => false])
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

  @else
    <p class="mt-4 text-gray-600">Pilih menu operasional di samping untuk mulai bertugas.</p>
  @endif
@endsection
