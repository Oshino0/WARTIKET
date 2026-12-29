<!DOCTYPE html>
<html lang="id">
<head>@include('layouts.head')</head>
<body class="flex min-h-screen items-center justify-center bg-brand-surface px-4 font-sans text-brand-ink antialiased">
  <main class="w-full max-w-md rounded-2xl border border-violet-100 bg-white p-6 shadow-sm sm:p-8">
    <h1 class="text-2xl font-bold">Kata sandi baru</h1>
    @if (session('status'))<p class="mt-4 text-sm text-green-700" role="status">{{ session('status') }}</p>@endif
    <form action="{{ route('password.update') }}" method="POST" class="mt-6 space-y-4">
      @csrf
      <input type="hidden" name="token" value="{{ $token }}">
      <x-field label="Email" name="email" type="email" :value="$email" required />
      <x-field label="Kata sandi baru" name="password" type="password" hint="Minimal 8 karakter." autocomplete="new-password" required />
      <x-field label="Ulangi kata sandi" name="password_confirmation" type="password" autocomplete="new-password" required />
      <button class="btn btn-primary w-full">Simpan</button>
    </form>
  </main>
</body>
</html>
