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
    <x-phone-field label="Nomor telepon" name="phone" :value="$eo->phone" />
    <x-field label="Kata sandi" name="password" type="password" :required="! $eo->exists" :hint="$eo->exists ? 'Kosongkan jika tidak diubah.' : 'Minimal 8 karakter.'" />
    <x-field label="Fee platform online (%)" name="platform_fee_rate" type="number" step="0.01" min="0" max="100" :value="$eo->platform_fee_rate" required />
    <x-field label="Fee platform OTS (%)" name="platform_fee_rate_ots" type="number" step="0.01" min="0" max="100" :value="$eo->platform_fee_rate_ots" required />
    <label class="flex items-center gap-2 text-sm">
      <input type="hidden" name="is_active" value="0">
      <input type="checkbox" name="is_active" value="1" class="rounded border-gray-300 text-brand focus:ring-brand" @checked(old('is_active', $eo->is_active))>
      Akun aktif
    </label>
    <div class="flex gap-4">
      <button class="btn btn-primary">Simpan</button>
      <a href="{{ route('admin.eo-accounts.index') }}" class="btn btn-ghost">Batal</a>
    </div>
  </form>
@endsection
