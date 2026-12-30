@extends('layouts.app')
@section('title', 'Jelajahi tiket')
@section('content')
  <div class="filter-bar rounded-2xl bg-white/80 px-6 py-6 ring-1 ring-violet-100/80 sm:px-8">
    <h1 class="text-2xl font-extrabold tracking-tight sm:text-3xl">Jelajahi tiket</h1>
    <p class="mt-1 text-sm text-gray-500">{{ $products->total() }} acara ditemukan.</p>

    <form action="{{ route('explore') }}" method="GET" aria-label="Filter tiket" class="mt-6">
      @if ($search !== '') <input type="hidden" name="q" value="{{ $search }}"> @endif
      <div class="grid gap-4 sm:grid-cols-2 lg:grid-cols-4">
        <x-glass-menu label="Kategori" name="category" :selected="$activeCategory"
                      :options="['' => 'Semua kategori'] + $categories->pluck('name', 'slug')->all()" />

        <x-glass-menu label="Waktu" name="time" :selected="$filter->time" :options="$filter::TIMES"
                      :custom="$filter->customDate() ? 'Atur sendiri' : null">
          <label>Dari tanggal<input type="date" name="from" class="input" value="{{ $filter->from?->toDateString() }}"></label>
          <label>Sampai tanggal<input type="date" name="to" class="input" value="{{ $filter->to?->toDateString() }}"></label>
        </x-glass-menu>

        <x-glass-menu label="Harga" name="price" :selected="$filter->price"
                      :options="array_map(fn ($p) => $p[0], $filter::PRICES)"
                      :custom="$filter->customPrice() ? 'Atur sendiri' : null">
          <label>Minimum (Rp)<input type="text" name="min" inputmode="numeric" maxlength="11" class="input" placeholder="50000" value="{{ $filter->min }}"></label>
          <label>Maksimum (Rp)<input type="text" name="max" inputmode="numeric" maxlength="11" class="input" placeholder="500000" value="{{ $filter->max }}"></label>
        </x-glass-menu>

        <x-glass-menu label="Urutkan" name="sort" :selected="$filter->sort" :options="$filter::SORTS" />
      </div>
      <div class="mt-4 flex flex-wrap gap-4">
        <button class="btn btn-primary">Terapkan filter</button>
        @if ($activeCategory !== '' || $filter->active())
          <a href="{{ route('explore', $search !== '' ? ['q' => $search] : []) }}" class="btn btn-ghost">Hapus filter</a>
        @endif
      </div>
    </form>
  </div>
  <script src="{{ asset('js/glass-menu.js') }}" defer></script>

  @if ($products->isEmpty())
    <p class="mt-8 rounded-2xl border border-dashed border-violet-200 bg-white/50 p-10 text-center text-gray-500">
      Tidak ada tiket yang cocok. Ubah filter atau coba kata kunci lain.
    </p>
  @else
    <div class="mt-8 grid gap-6 sm:grid-cols-2 lg:grid-cols-4">
      @foreach ($products as $product) <x-product-card :product="$product" /> @endforeach
    </div>
    <div class="mt-8">{{ $products->links() }}</div>
  @endif
@endsection
