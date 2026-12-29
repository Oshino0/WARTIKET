@extends('layouts.app')
@section('title', 'Masuk')
@section('content')
  <div class="mx-auto max-w-md">
    <h1 class="text-2xl font-bold">Masuk ke JualTiket</h1>
    <p class="mt-1 text-sm text-gray-500">Masuk dengan akun yang sudah terdaftar. Belum punya? <a href="{{ route('register') }}" class="font-semibold text-brand">Daftar</a></p>

    <form action="{{ route('login') }}" method="POST" class="mt-6 space-y-4">
      @csrf
      <x-field label="Email" name="email" type="email" autocomplete="email" required autofocus />
      <x-field label="Kata sandi" name="password" type="password" autocomplete="current-password" required />
      <label class="flex items-center gap-2 text-sm"><input type="checkbox" name="remember" value="1" class="rounded border-gray-300 text-brand focus:ring-brand"> Ingat saya</label>
      <button class="btn btn-primary w-full">Masuk</button>
    </form>
    <p class="mt-4 text-center text-sm"><a href="{{ route('password.request') }}" class="font-medium text-brand hover:underline">Lupa kata sandi?</a></p>
    <p class="mt-4 text-center text-sm text-gray-500">Admin atau Event Organizer? <a href="{{ route('admin.login') }}" class="font-medium text-brand hover:underline">Masuk di sini</a></p>
  </div>
@endsection
