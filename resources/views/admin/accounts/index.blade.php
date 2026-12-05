@extends('layouts.admin')
@section('title', 'Akun Admin')
@section('content')
  <div class="flex items-center justify-between">
    <h1 class="text-2xl font-bold">Akun Admin &amp; Petugas</h1>
    <a href="{{ route('admin.accounts.create') }}" class="btn btn-primary">Tambah akun</a>
  </div>
  <p class="mt-2 text-sm text-gray-600">Akun Event Organizer dikelola di menu <a href="{{ route('admin.eo-accounts.index') }}" class="text-brand hover:underline">Akun EO</a>.</p>
  <div class="mt-6 overflow-x-auto rounded-2xl border border-violet-100 bg-white">
    <table class="w-full min-w-[34rem]">
      <thead class="bg-brand-surface"><tr><th class="th">Nama</th><th class="th">Email</th><th class="th">Peran</th><th class="th">Status</th><th class="th"></th></tr></thead>
      <tbody class="divide-y divide-violet-100">
        @foreach ($accounts as $a)
          <tr>
            <td class="td font-medium">{{ $a->name }}@if ($a->is(auth()->user())) <span class="text-xs font-normal text-gray-400">(Anda)</span>@endif</td>
            <td class="td text-gray-600">{{ $a->email }}</td>
            <td class="td">{{ $roles[$a->role] ?? $a->role }}</td>
            <td class="td">{{ $a->is_active ? 'Aktif' : 'Nonaktif' }}</td>
            <td class="td text-right"><a href="{{ route('admin.accounts.edit', $a) }}" class="btn btn-ghost !py-1">Ubah</a></td>
          </tr>
        @endforeach
      </tbody>
    </table>
  </div>
  <div class="mt-4">{{ $accounts->links() }}</div>
@endsection
