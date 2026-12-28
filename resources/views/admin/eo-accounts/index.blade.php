@extends('layouts.admin')
@section('title', 'Akun EO')
@section('content')
  <div class="flex items-center justify-between">
    <h1 class="text-2xl font-bold">Akun Event Organizer</h1>
    <a href="{{ route('admin.eo-accounts.create') }}" class="btn btn-primary">Tambah EO</a>
  </div>
  <div class="mt-6 overflow-x-auto rounded-2xl border border-violet-100 bg-white">
    <table class="w-full min-w-[36rem]">
      <thead class="bg-brand-surface"><tr><th class="th">Organisasi</th><th class="th">Kontak</th><th class="th text-right">Fee platform</th><th class="th text-right">Staf</th><th class="th">Status</th><th class="th"></th></tr></thead>
      <tbody class="divide-y divide-violet-100">
        @forelse ($accounts as $eo)
          <tr>
            <td class="td font-medium">{{ $eo->organization_name }}<div class="text-xs font-normal text-gray-500">{{ $eo->name }}</div></td>
            <td class="td text-gray-600">{{ $eo->email }}</td>
            <td class="td text-right">Online {{ (float) $eo->platform_fee_rate }}%<span class="block text-xs text-gray-500">OTS {{ (float) $eo->platform_fee_rate_ots }}%</span></td>
            <td class="td text-right">{{ $eo->staff_count }}</td>
            <td class="td">{{ $eo->is_active ? 'Aktif' : 'Nonaktif' }}</td>
            <td class="td text-right"><a href="{{ route('admin.eo-accounts.edit', $eo) }}" class="btn btn-ghost !py-1">Ubah</a></td>
          </tr>
        @empty
          <tr><td class="td text-center text-gray-500" colspan="6">Belum ada akun EO.</td></tr>
        @endforelse
      </tbody>
    </table>
  </div>
  <div class="mt-4">{{ $accounts->links() }}</div>
@endsection
