@extends('layouts.eo')
@section('title', 'Pesanan')
@section('content')
  <div class="flex flex-wrap items-center justify-between gap-4">
    <h1 class="text-2xl font-bold">Pesanan</h1>
    <a href="{{ route('eo.orders.export', request()->query()) }}" class="btn btn-ghost">Ekspor CSV</a>
  </div>

  <form method="GET" class="mt-6 grid gap-4 sm:grid-cols-2 lg:grid-cols-6" role="search">
    <input name="q" value="{{ request('q') }}" placeholder="Nomor, nama, email, telepon" aria-label="Cari pesanan" class="input lg:col-span-2">
    <select name="product_id" class="input" aria-label="Event">
      <option value="">Semua event</option>
      @foreach ($products as $p)
        <option value="{{ $p->id }}" @selected((string) request('product_id') === (string) $p->id)>{{ $p->name }}</option>
      @endforeach
    </select>
    <label class="text-xs text-gray-500">Tanggal berlaku tiket<input type="date" name="day" value="{{ request('day') }}" class="input"></label>
    <select name="source" class="input" aria-label="Sumber">
      <option value="">Semua sumber</option>
      <option value="online" @selected(request('source') === 'online')>Online</option>
      <option value="ots" @selected(request('source') === 'ots')>On The Spot</option>
      <option value="upgrade" @selected(request('source') === 'upgrade')>Upgrade</option>
    </select>
    <label class="text-xs text-gray-500">Dibuat dari<input type="date" name="from" value="{{ request('from') }}" class="input"></label>
    <label class="text-xs text-gray-500">Dibuat sampai<input type="date" name="to" value="{{ request('to') }}" class="input"></label>
    <input type="hidden" name="per_page" value="{{ request('per_page', \App\Support\PerPage::DEFAULT) }}">
    <div class="flex gap-2 sm:col-span-2 lg:col-span-6">
      <button class="btn btn-primary">Terapkan filter</button>
      <a href="{{ route('eo.orders.index') }}" class="btn btn-ghost">Reset</a>
    </div>
  </form>

  @include('eo.orders._table')
@endsection
