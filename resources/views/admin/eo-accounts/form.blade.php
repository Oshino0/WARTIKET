@extends('layouts.admin')
@section('title', $eo->exists ? 'Ubah EO' : 'Tambah EO')
@section('content')
  <h1 class="text-2xl font-bold">{{ $eo->exists ? 'Ubah akun EO' : 'Tambah akun EO' }}</h1>
  <form action="{{ $eo->exists ? route('admin.eo-accounts.update', $eo) : route('admin.eo-accounts.store') }}" method="POST"
        class="mt-6 max-w-xl space-y-4 rounded-2xl border border-violet-100 bg-white p-6">
    @csrf
    @if ($eo->exists) @method('PUT') @endif
    <x-field label="Nama organisasi / EO" name="organization_name" :value="$eo->organization_name" required />
    <x-field label="Nama penanggung jawab" name="name" :value="$eo->name" required />
    <x-field label="Email (untuk login)" name="email" type="email" :value="$eo->email" required />
    <x-field label="Nomor telepon" name="phone" :value="$eo->phone" />
    <x-field label="Kata sandi" name="password" type="password" :required="! $eo->exists" :hint="$eo->exists ? 'Kosongkan jika tidak diubah.' : 'Minimal 8 karakter.'" />
    <x-field label="Komisi platform (%)" name="commission_rate" type="number" step="0.01" min="0" max="100" :value="$eo->commission_rate" required />
    <label class="flex items-center gap-2 text-sm">
      <input type="hidden" name="is_active" value="0">
      <input type="checkbox" name="is_active" value="1" class="rounded border-gray-300 text-brand focus:ring-brand" @checked(old('is_active', $eo->is_active))>
      Akun aktif
    </label>
    <div class="flex gap-3">
      <button class="btn btn-primary">Simpan</button>
      <a href="{{ route('admin.eo-accounts.index') }}" class="btn btn-ghost">Batal</a>
    </div>
  </form>

  @if ($eo->exists)
    <section class="mt-8 max-w-xl">
      <h2 class="text-lg font-bold">Catat pencairan dana</h2>
      <form action="{{ route('admin.eo-accounts.payouts.store', $eo) }}" method="POST" class="mt-3 space-y-4 rounded-2xl border border-violet-100 bg-white p-6">
        @csrf
        <x-field label="Jumlah (Rp)" name="amount" type="number" step="1" min="1" required />
        <x-field label="Tanggal transfer" name="paid_at" type="date" :value="now()->format('Y-m-d')" required />
        <x-field label="Catatan" name="note" />
        <button class="btn btn-primary">Simpan pencairan</button>
      </form>
      @if ($eo->payouts()->exists())
        <ul class="mt-4 divide-y divide-violet-100 rounded-2xl border border-violet-100 bg-white text-sm">
          @foreach ($eo->payouts()->latest('paid_at')->limit(10)->get() as $pay)
            <li class="flex justify-between px-4 py-2"><span>{{ $pay->paid_at->translatedFormat('d M Y') }} {{ $pay->note ? '• '.$pay->note : '' }}</span><span class="font-medium">{{ \App\Support\Money::rp($pay->amount) }}</span></li>
          @endforeach
        </ul>
      @endif
    </section>
  @endif
@endsection
