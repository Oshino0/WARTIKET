<!DOCTYPE html>
<html lang="id">
<head>@include('layouts.head')</head>
<body class="flex min-h-screen items-center justify-center bg-brand-surface px-4 font-sans text-brand-ink antialiased">
  <main class="w-full max-w-md rounded-2xl border border-violet-100 bg-white p-6 shadow-sm sm:p-8">
    <a href="{{ route('home') }}" class="inline-flex items-center gap-2 text-xl font-extrabold tracking-tight text-brand">
      <img src="{{ asset('images/logo.png') }}" alt="JualTiket" class="h-10 w-10 object-contain" width="36" height="36">
      <span>JualTiket</span>
    </a>
    <h1 class="mt-6 text-2xl font-bold">Masuk pengelola</h1>
    <p class="mt-1 text-sm text-gray-500">Untuk admin platform dan Event Organizer (termasuk staf lapangan).</p>

    <form action="{{ route('admin.authenticate') }}" method="POST" class="mt-6 space-y-4">
      @csrf
      <x-field label="Email" name="email" type="email" autocomplete="username" required autofocus />
      <x-field label="Kata sandi" name="password" type="password" autocomplete="current-password" required />
      <button class="btn btn-primary w-full">Masuk</button>
    </form>
    <p class="mt-4 text-center text-sm"><a href="{{ route('password.request') }}" class="font-medium text-brand hover:underline">Lupa kata sandi?</a></p>
  </main>
</body>
</html>
