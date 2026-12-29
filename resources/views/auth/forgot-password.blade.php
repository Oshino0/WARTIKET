<!DOCTYPE html>
<html lang="id">
<head>@include('layouts.head')</head>
<body class="flex min-h-screen items-center justify-center bg-brand-surface px-4 font-sans text-brand-ink antialiased">
  <main class="w-full max-w-md rounded-2xl border border-violet-100 bg-white p-6 shadow-sm sm:p-8">
    <h1 class="text-2xl font-bold">Lupa kata sandi</h1>
    @if (session('status'))<p class="mt-4 text-sm text-green-700" role="status">{{ session('status') }}</p>@endif
    <form action="{{ route('password.email') }}" method="POST" class="mt-6 space-y-4">
      @csrf
      <x-field label="Email" name="email" type="email" autocomplete="email" required autofocus />
      <button class="btn btn-primary w-full">Kirim tautan reset</button>
    </form>
  </main>
</body>
</html>
