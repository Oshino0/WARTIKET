@extends('layouts.app')
@section('title', 'Tiket konser, olahraga, bioskop, dan lainnya')
@section('content')
  {{-- Hero: wider, less "floating card", more modern --}}
  <section class="glass-hero relative overflow-hidden rounded-3xl bg-gradient-to-br from-white via-violet-50/80 to-brand-surface/90 ring-1 ring-violet-100/80">

    {{-- Moving stage lights: the colour the glass refracts. Decorative only. --}}
    <div class="hero-lights" aria-hidden="true"><i></i><i></i><i></i></div>

    <div class="relative grid items-center gap-10 px-6 py-12 sm:px-8 sm:py-14 lg:grid-cols-2 lg:gap-12 lg:px-12 lg:py-16">
      <div class="min-w-0">
        <span class="inline-flex items-center gap-1.5 rounded-full bg-white/80 px-3 py-1 text-xs font-semibold text-brand ring-1 ring-violet-100">
          <span class="h-1.5 w-1.5 rounded-full bg-brand"></span>
          Platform tiket modern
        </span>
        <h1 class="mt-4 text-4xl font-extrabold leading-[1.1] tracking-tight text-brand-ink sm:text-5xl lg:text-[3.25rem]">
          Semua tiket,<br>satu tempat.
        </h1>
        <p class="mt-4 max-w-md text-base leading-relaxed text-gray-600 sm:text-lg">
          Cari acara, pilih tipe tiket, bayar, dan e-ticket langsung siap dipakai.
        </p>

        <div class="mt-8 flex flex-wrap gap-2">
          @foreach ($categories as $category)
            <a href="{{ route('explore', ['category' => $category->slug]) }}"
               class="rounded-full bg-white px-3.5 py-1.5 text-xs font-semibold text-gray-700 shadow-sm ring-1 ring-violet-100/80 transition hover:text-brand hover:ring-brand/30">
              {{ $category->name }}
              @if ($category->products_count)
                <span class="ml-1 text-[10px] font-bold text-brand">{{ $category->products_count }}</span>
              @endif
            </a>
          @endforeach
        </div>
      </div>

      {{-- Spotlight: a real event instead of placeholder artwork --}}
      @php $spot = $featured->first() ?? $latest->first(); @endphp
      @if ($spot)
        <a href="{{ route('products.show', $spot) }}" class="spot-card">
          <span class="spot-media">
            @if ($spot->image_url)
              <img src="{{ $spot->image_url }}" alt="" width="640" height="400">
            @endif
          </span>
          <span class="spot-info">
            <strong>{{ $spot->name }}</strong>
            <span>{{ collect([$spot->start_at?->translatedFormat('d M Y'), $spot->location])->filter()->join(', ') }}</span>
            <span class="spot-cta">Lihat tiket</span>
          </span>
        </a>
      @endif
    </div>
  </section>

  @if ($banners->isNotEmpty())
    <section class="relative mt-6 overflow-hidden rounded-2xl sm:mt-8 border border-violet-100/80 shadow-card" aria-label="Promosi" data-banner-carousel>
      <div class="flex transition-transform duration-500 ease-in-out" data-banner-track>
        @foreach ($banners as $banner)
          @php $tag = $banner->link_url ? 'a' : 'div'; @endphp
          <{{ $tag }} @if ($banner->link_url) href="{{ $banner->link_url }}" @endif
            class="w-full shrink-0" aria-label="{{ $banner->title }}">
            <img src="{{ $banner->image_url }}" alt="{{ $banner->title }}" class="aspect-[3/1] w-full object-cover" style="object-position: {{ $banner->image_position_x }}% {{ $banner->image_position_y }}%;" loading="{{ $loop->first ? 'eager' : 'lazy' }}">
          </{{ $tag }}>
        @endforeach
      </div>

      @if ($banners->count() > 1)
        <button type="button"
          class="absolute left-3 top-1/2 flex h-10 w-10 -translate-y-1/2 items-center justify-center rounded-full bg-white/90 text-xl text-brand shadow-md transition hover:bg-white"
          data-banner-prev aria-label="Banner sebelumnya">
          <span aria-hidden="true">‹</span>
        </button>
        <button type="button"
          class="absolute right-3 top-1/2 flex h-10 w-10 -translate-y-1/2 items-center justify-center rounded-full bg-white/90 text-xl text-brand shadow-md transition hover:bg-white"
          data-banner-next aria-label="Banner berikutnya">
          <span aria-hidden="true">›</span>
        </button>

        <div class="absolute bottom-3 left-1/2 flex -translate-x-1/2 gap-2 rounded-full bg-black/20 px-3 py-2" data-banner-dots>
          @foreach ($banners as $banner)
            <button type="button"
              class="h-2.5 w-2.5 rounded-full bg-white/60 transition-all {{ $loop->first ? '!w-6 !bg-white' : '' }}"
              data-banner-dot="{{ $loop->index }}"
              aria-label="Tampilkan banner {{ $loop->iteration }}"
              aria-current="{{ $loop->first ? 'true' : 'false' }}"></button>
          @endforeach
        </div>
      @endif
    </section>

    @if ($banners->count() > 1)
      <script>
        (() => {
          const carousel = document.querySelector('[data-banner-carousel]');
          if (!carousel) return;

          const track = carousel.querySelector('[data-banner-track]');
          const slides = Array.from(track.children);
          const dots = Array.from(carousel.querySelectorAll('[data-banner-dot]'));
          let current = 0;
          let timer;
          let touchStartX = 0;

          const show = (index) => {
            current = (index + slides.length) % slides.length;
            track.style.transform = `translateX(-${current * 100}%)`;

            dots.forEach((dot, dotIndex) => {
              dot.classList.toggle('!w-6', dotIndex === current);
              dot.classList.toggle('!bg-white', dotIndex === current);
              dot.classList.toggle('bg-white/60', dotIndex !== current);
              dot.setAttribute('aria-current', dotIndex === current ? 'true' : 'false');
            });
          };

          const stop = () => window.clearInterval(timer);
          const start = () => {
            stop();
            timer = window.setInterval(() => show(current + 1), 5000);
          };

          carousel.querySelector('[data-banner-prev]')?.addEventListener('click', () => {
            show(current - 1);
            start();
          });
          carousel.querySelector('[data-banner-next]')?.addEventListener('click', () => {
            show(current + 1);
            start();
          });
          dots.forEach((dot) => dot.addEventListener('click', () => {
            show(Number(dot.dataset.bannerDot));
            start();
          }));

          carousel.addEventListener('mouseenter', stop);
          carousel.addEventListener('mouseleave', start);
          carousel.addEventListener('focusin', stop);
          carousel.addEventListener('focusout', start);
          carousel.addEventListener('touchstart', (event) => {
            touchStartX = event.changedTouches[0].clientX;
          }, { passive: true });
          carousel.addEventListener('touchend', (event) => {
            const distance = event.changedTouches[0].clientX - touchStartX;
            if (Math.abs(distance) > 50) show(current + (distance < 0 ? 1 : -1));
            start();
          }, { passive: true });

          show(0);
          start();
        })();
      </script>
    @endif
  @endif

  @if ($featured->isNotEmpty())
    <section class="mt-10 sm:mt-12">
      <h2 class="section-title">Tiket populer</h2>
      <div class="mt-5 grid gap-5 sm:grid-cols-2 lg:grid-cols-3 xl:grid-cols-4">
        @foreach ($featured as $product) <x-product-card :product="$product" /> @endforeach
      </div>
    </section>
  @endif

  <section class="mt-10 sm:mt-12">
    <div class="flex items-end justify-between gap-4">
      <h2 class="section-title">Baru ditambahkan</h2>
      <a href="{{ route('explore') }}" class="shrink-0 text-sm font-semibold text-brand transition hover:opacity-80">Lihat semua</a>
    </div>

    @if ($latest->isEmpty())
      <p class="mt-5 rounded-2xl border border-dashed border-violet-200 p-8 text-center text-gray-500">Belum ada tiket yang dijual. Coba lagi nanti.</p>
    @else
      <div class="mt-5 grid gap-5 sm:grid-cols-2 lg:grid-cols-3 xl:grid-cols-4">
        @foreach ($latest as $product) <x-product-card :product="$product" /> @endforeach
      </div>
    @endif
  </section>
@endsection