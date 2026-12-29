@extends('layouts.eo')
@section('title', 'Staf Lapangan')
@section('content')
  <div class="flex items-center justify-between">
    <h1 class="text-2xl font-bold">Staf Lapangan</h1>
    <a href="{{ route('eo.staff.create') }}" class="btn btn-primary">Tambah staf</a>
  </div>
  <p class="mt-2 max-w-xl text-sm text-gray-600">Staf hanya dapat memakai Penjualan OTS, Scan Barcode, dan Upgrade Tiket. Mereka tidak melihat laporan, harga, atau data event.</p>
  <div class="table-scroll mt-4">
    <table class="w-full min-w-[32rem]">
      <thead class="bg-brand-surface"><tr><th class="th">Nama</th><th class="th">Email</th><th class="th">Status</th><th class="th"></th></tr></thead>
      <tbody class="divide-y divide-violet-100">
        @forelse ($staff as $s)
          <tr>
            <td class="td font-medium">{{ $s->name }}<div class="text-xs font-normal text-gray-500">{{ $s->phone }}</div></td>
            <td class="td text-gray-600">{{ $s->email }}</td>
            <td class="td">{{ $s->is_active ? 'Aktif' : 'Nonaktif' }}</td>
            <td class="td text-right"><a href="{{ route('eo.staff.edit', $s) }}" class="btn btn-ghost !py-1">Ubah</a></td>
          </tr>
        @empty
          <tr><td class="td text-center text-gray-500" colspan="4">Belum ada staf. Tambahkan petugas gate atau kasir.</td></tr>
        @endforelse
      </tbody>
    </table>
  </div>
  @include('partials.table-footer', ['paginator' => $staff])
@endsection
