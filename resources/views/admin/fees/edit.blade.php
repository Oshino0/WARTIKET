@extends('layouts.admin')
@section('title', 'Fee Platform')
@section('content')
  <h1 class="text-2xl font-bold">Fee Platform</h1>
  <p class="mt-1 text-sm text-gray-500">Persentase dari harga tiket. Perubahan hanya berlaku untuk transaksi baru. Upgrade tiket memakai fee OTS.</p>

  <form action="{{ route('admin.fees.update') }}" method="POST" class="mt-6 max-w-3xl">
    @csrf
    @method('PUT')
    <label class="mb-4 block rounded-2xl border border-violet-100 bg-white p-4 text-sm font-medium">Biaya layanan per pesanan online (Rp)
      <span class="block text-xs font-normal text-gray-500">Dibayar pembeli, berlaku untuk semua event.</span>
      <input type="number" name="admin_fee" value="{{ old('admin_fee', (int) $serviceFee) }}" min="0" max="1000000" step="1" required class="input mt-2 max-w-[14rem]">
    </label>
    <ul class="max-h-[65vh] overflow-y-auto divide-y divide-violet-100 rounded-2xl border border-violet-100 bg-white">
      @forelse ($eos as $eo)
        <li class="grid grid-cols-2 items-end gap-2 p-4 sm:grid-cols-[1fr_8rem_8rem]">
          <span class="col-span-2 self-center font-medium sm:col-span-1">{{ $eo->organization_name ?: $eo->name }}</span>
          @foreach (['online' => ['Online (%)', $eo->platform_fee_rate], 'ots' => ['OTS (%)', $eo->platform_fee_rate_ots]] as $key => [$label, $value])
            <label class="text-xs text-gray-500">{{ $label }}
              <input type="number" name="fees[{{ $eo->id }}][{{ $key }}]" value="{{ old("fees.$eo->id.$key", (float) $value) }}" min="0" max="100" step="0.01" required class="input">
            </label>
          @endforeach
        </li>
      @empty
        <li class="p-4 text-sm text-gray-500">Belum ada akun EO.</li>
      @endforelse
    </ul>
    <button class="btn btn-primary mt-4">Simpan fee</button>
  </form>
  <div class="max-w-3xl">@include('partials.table-footer', ['paginator' => $eos])</div>
@endsection
