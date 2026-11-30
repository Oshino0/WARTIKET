@extends('layouts.app')
@section('title', 'Jelajahi tiket')
@section('content')
  <div class="rounded-2xl bg-white/80 px-5 py-6 ring-1 ring-violet-100/80 sm:px-7">
    <h1 class="text-2xl font-extrabold tracking-tight sm:text-3xl">Jelajahi tiket</h1>
    <p class="mt-1 text-sm text-gray-500">Temukan acara yang cocok buat kamu.</p>

    <form action="{{ route('explore') }}" method="GET" aria-label="Filter tiket" class="mt-5 flex flex-col items-start gap-3 sm:flex-row sm:items-end">
      @if ($search !== '') <input type="hidden" name="q" value="{{ $search }}"> @endif
      <div class="w-full sm:max-w-xs">
        <label for="category" class="mb-1 block text-sm font-medium text-gray-700">Kategori acara</label>
        <select id="category" name="category" class="input">
          <option value="">Semua kategori</option>
          @foreach ($categories as $category)
            <option value="{{ $category->slug }}" @selected($activeCategory === $category->slug)>{{ $category->name }}</option>
          @endforeach
        </select>
      </div>
      <button class="btn btn-primary">Filter</button>
      @if ($activeCategory)
        <a href="{{ route('explore', $search !== '' ? ['q' => $search] : []) }}" class="btn btn-ghost">Hapus filter</a>
      @endif
    </form>
  </div>

  @if ($products->isEmpty())
    <p class="mt-8 rounded-2xl border border-dashed border-violet-200 bg-white/50 p-10 text-center text-gray-500">
      Tidak ada tiket yang cocok. Coba kata kunci lain di pencarian atas atau pilih kategori lain.
    </p>
  @else
    <div class="mt-7 grid gap-5 sm:grid-cols-2 lg:grid-cols-4">
      @foreach ($products as $product) <x-product-card :product="$product" /> @endforeach
    </div>
    <div class="mt-8">{{ $products->links() }}</div>
  @endif
@endsection
