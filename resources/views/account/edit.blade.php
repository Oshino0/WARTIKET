@extends($layout)
@section('title', 'Akun saya')
@section('content')
  <h1 class="text-2xl font-bold">Akun saya</h1>
  <p class="mt-1 text-sm text-gray-600">Peran: {{ ['admin' => 'Super Admin', 'officer' => 'Petugas', 'eo' => 'Admin EO', 'eo_staff' => 'Staf EO'][$user->role] ?? $user->role }}</p>

  <form action="{{ $action }}" method="POST" class="mt-6 max-w-xl space-y-4 rounded-2xl border border-violet-100 bg-white p-6">
    @csrf @method('PUT')
    <x-field label="Nama" name="name" :value="$user->name" required />
    <x-field label="Email (untuk login)" name="email" type="email" :value="$user->email" autocomplete="username" required />
    <x-phone-field label="Nomor telepon" name="phone" :value="$user->phone" />

    <div class="space-y-4 border-t border-violet-100 pt-4">
      <h2 class="font-semibold">Ganti kata sandi</h2>
      <x-field label="Kata sandi baru" name="password" type="password" autocomplete="new-password" hint="Kosongkan jika tidak diganti. Minimal 8 karakter." />
      <x-field label="Ulangi kata sandi baru" name="password_confirmation" type="password" autocomplete="new-password" />
    </div>

    <div class="border-t border-violet-100 pt-4">
      <x-field label="Kata sandi saat ini" name="current_password" type="password" autocomplete="current-password" hint="Wajib diisi hanya jika mengubah email atau kata sandi." />
    </div>

    <button class="btn btn-primary">Simpan</button>
  </form>
@endsection
