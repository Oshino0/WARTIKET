@extends('layouts.admin')
@section('title', 'Pesanan')
@section('content')
  <h1 class="text-2xl font-bold">Pesanan</h1>

  <form method="GET" class="mt-6 flex flex-wrap gap-4" role="search">
    <label for="q" class="sr-only">Cari pesanan</label>
    <input id="q" name="q" value="{{ $search }}" placeholder="Nomor pesanan, nama, atau email" class="input max-w-xs">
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
    <label class="flex items-center gap-2"><input type="checkbox" name="review" value="1" @checked(request()->boolean('review'))> Perlu ditinjau</label>
    <button class="btn btn-ghost">Filter</button>
  </form>

  @include('partials.orders-table', ['admin' => true])
@endsection
