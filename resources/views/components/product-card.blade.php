@props(['product'])
@php
  $active = $product->ticketTypes->where('status', 'active');
  $soldOut = $active->isNotEmpty() && $active->sum(fn ($t) => $t->available()) === 0;
  $closed = $product->status !== \App\Models\Product::PUBLISHED;
@endphp
<a href="{{ route('products.show', $product) }}"
   class="group block overflow-hidden rounded-2xl border border-violet-100/80 bg-white shadow-card transition duration-300 hover:-translate-y-1 hover:border-brand/40 hover:shadow-card-hover focus-visible:outline focus-visible:outline-2 focus-visible:outline-brand">
  <div class="cover-zoom overflow-hidden">
    <x-cover :item="$product" />
  </div>
  <div class="perf"></div>
  <div class="p-4 pt-3">
    <p class="text-[11px] font-semibold uppercase tracking-wide text-brand">{{ $product->category->name }}</p>
    <h3 class="mt-1 line-clamp-2 text-[15px] font-bold leading-snug text-brand-ink group-hover:text-brand">{{ $product->name }}</h3>
    <p class="mt-2 text-sm text-gray-500">
      {{ $product->start_at?->translatedFormat('d M Y') ?? 'Jadwal menyusul' }}
      @if ($product->location) · {{ $product->location }} @endif
    </p>
    <p class="mt-3 text-sm">
      @if ($closed)
        <span class="inline-flex rounded-full bg-gray-100 px-2.5 py-0.5 text-xs font-semibold text-gray-500">Penjualan ditutup</span>
      @elseif ($soldOut)
        <span class="inline-flex rounded-full bg-red-50 px-2.5 py-0.5 text-xs font-semibold text-red-700">Habis</span>
      @elseif ($product->starting_price !== null)
        <span class="text-gray-400">Mulai</span>
        <span class="font-extrabold text-brand-ink">{{ \App\Support\Money::rp($product->starting_price) }}</span>
      @endif
    </p>
  </div>
</a>
