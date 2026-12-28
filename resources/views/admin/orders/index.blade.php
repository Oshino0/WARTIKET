@extends('layouts.admin')
@section('title', 'Pesanan')
@section('content')
  <div class="flex flex-wrap items-center justify-between gap-4">
    <h1 class="text-2xl font-bold">Pesanan</h1>
    <a href="{{ route('admin.orders.export', request()->except(['page', 'per_page'])) }}" class="btn btn-ghost">Ekspor CSV</a>
  </div>

  <form method="GET" class="mt-6 flex flex-wrap items-end gap-2" role="search">
    <label for="q" class="sr-only">Cari pesanan</label>
    <input id="q" name="q" value="{{ $search }}" placeholder="Order ID, nama, email, telepon" class="input max-w-xs">
    <label for="status" class="sr-only">Status</label>
    <select id="status" name="status" class="input max-w-[14rem]">
      <option value="">Semua status</option>
      @foreach (\App\Models\Order::filterLabels() as $value => $label)
        <option value="{{ $value }}" @selected(request('status') === $value)>{{ $label }}</option>
      @endforeach
    </select>
    <select name="source" class="input max-w-[12rem]" aria-label="Sumber">
      <option value="">Semua sumber</option>
      @foreach (['online' => 'Online', 'ots' => 'OTS', 'upgrade' => 'Upgrade'] as $value => $label)
        <option value="{{ $value }}" @selected(request('source') === $value)>{{ $label }}</option>
      @endforeach
    </select>
    <label class="text-xs text-gray-500">Dibuat dari<input type="date" name="from" value="{{ request('from') }}" class="input"></label>
    <label class="text-xs text-gray-500">Dibuat sampai<input type="date" name="to" value="{{ request('to') }}" class="input"></label>
    <input type="hidden" name="per_page" value="{{ request('per_page', \App\Support\PerPage::DEFAULT) }}">
    <label class="flex items-center gap-2"><input type="checkbox" name="review" value="1" @checked(request()->boolean('review'))> Perlu ditinjau</label>
    <button class="btn btn-ghost">Filter</button>
  </form>

  @include('admin.orders._table')
@endsection
