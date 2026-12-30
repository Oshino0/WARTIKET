@extends('layouts.eo')
@section('title', $staff->exists ? 'Ubah staf' : 'Tambah staf')
@section('content')
  <h1 class="text-2xl font-bold">{{ $staff->exists ? 'Ubah staf' : 'Tambah staf' }}</h1>
  <form action="{{ $staff->exists ? route('eo.staff.update', $staff) : route('eo.staff.store') }}" method="POST"
        class="mt-6 max-w-xl space-y-4 rounded-2xl border border-violet-100 bg-white p-6">
    @csrf
    @if ($staff->exists) @method('PUT') @endif
    <x-field label="Nama" name="name" :value="$staff->name" required />
    <x-field label="Email (untuk login)" name="email" type="email" :value="$staff->email" required />
    <x-phone-field label="Nomor telepon" name="phone" :value="$staff->phone" />
    <x-field label="Kata sandi" name="password" type="password" :required="! $staff->exists" :hint="$staff->exists ? 'Kosongkan jika tidak diubah.' : 'Minimal 8 karakter.'" />
    <label class="flex items-center gap-2 text-sm">
      <input type="hidden" name="is_active" value="0">
      <input type="checkbox" name="is_active" value="1" class="rounded border-gray-300 text-brand focus:ring-brand" @checked(old('is_active', $staff->is_active))>
      Akun aktif
    </label>
    <div class="flex gap-4"><button class="btn btn-primary">Simpan</button><a href="{{ route('eo.staff.index') }}" class="btn btn-ghost">Batal</a></div>
  </form>
@endsection
