@extends('layouts.admin')
@section('title', $account->exists ? 'Ubah akun' : 'Tambah akun')
@section('content')
  @php $self = $account->exists && $account->is(auth()->user()); @endphp
  <h1 class="text-2xl font-bold">{{ $account->exists ? 'Ubah akun' : 'Tambah akun' }}</h1>
  <form action="{{ $account->exists ? route('admin.accounts.update', $account) : route('admin.accounts.store') }}" method="POST"
        class="mt-6 max-w-xl space-y-4 rounded-2xl border border-violet-100 bg-white p-6">
    @csrf
    @if ($account->exists) @method('PUT') @endif
    <x-field label="Nama" name="name" :value="$account->name" required />
    <x-field label="Email (untuk login)" name="email" type="email" :value="$account->email" required />
    <x-phone-field label="Nomor telepon" name="phone" :value="$account->phone" />
    <div>
      <label for="role" class="mb-1 block text-sm font-medium">Peran</label>
      <select id="role" name="role" class="input" @disabled($self)>
        @foreach ($roles as $value => $label)
          <option value="{{ $value }}" @selected(old('role', $account->role) === $value)>{{ $label }}</option>
        @endforeach
      </select>
      @if ($self)<p class="mt-1 text-xs text-gray-500">Peran akun Anda sendiri tidak dapat diubah.</p>@endif
    </div>
    <x-field label="Kata sandi" name="password" type="password" :required="! $account->exists" :hint="$account->exists ? 'Kosongkan jika tidak diubah.' : 'Minimal 8 karakter.'" />
    @unless ($self)
      <label class="flex items-center gap-2 text-sm">
        <input type="hidden" name="is_active" value="0">
        <input type="checkbox" name="is_active" value="1" class="rounded border-gray-300 text-brand focus:ring-brand" @checked(old('is_active', $account->is_active))>
        Akun aktif
      </label>
      @error('is_active')<p class="text-sm text-red-600">{{ $message }}</p>@enderror
    @endunless
    <div class="flex gap-4"><button class="btn btn-primary">Simpan</button><a href="{{ route('admin.accounts.index') }}" class="btn btn-ghost">Batal</a></div>
  </form>
@endsection
