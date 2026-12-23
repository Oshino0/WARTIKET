<!DOCTYPE html>
<html lang="id">
<head>@include('layouts.head')</head>
<body class="night flex min-h-screen flex-col font-sans text-brand-ink antialiased">
  <a href="#main" class="sr-only rounded bg-white px-3 py-2 focus:not-sr-only focus:absolute focus:left-3 focus:top-3 focus:z-50">Lewati ke konten</a>

  <header class="sticky top-0 z-40 border-b border-violet-100/60 bg-white/85 backdrop-blur-md supports-[backdrop-filter]:bg-white/75">
    <div class="mx-auto flex max-w-7xl flex-wrap items-center justify-between gap-x-4 gap-y-3 px-5 py-3.5 sm:px-6 md:grid md:grid-cols-[minmax(0,1fr)_minmax(0,1.4fr)_minmax(0,1fr)] md:gap-x-6 lg:px-8">

      <!-- Left: Brand & Navigation -->
      <div class="flex items-center gap-5 justify-self-start">
        <a href="{{ route('home') }}" class="flex shrink-0 items-center gap-2.5 text-xl font-extrabold tracking-tight text-brand">
          <span class="flex h-9 w-9 items-center justify-center rounded-xl bg-brand-surface ring-1 ring-violet-100">
            <img src="{{ asset('images/logo.png') }}" alt="JualTiket" class="h-6 w-6 object-contain" width="24" height="24">
          </span>
          <span>JualTiket</span>
        </a>
        <nav class="hidden items-center gap-1 text-sm font-semibold lg:flex" aria-label="Utama">
          <a href="{{ route('explore') }}" class="rounded-lg px-3 py-1.5 text-gray-600 transition hover:bg-brand-surface hover:text-brand">Jelajahi</a>
          <a href="{{ route('pages.faq') }}" class="rounded-lg px-3 py-1.5 text-gray-600 transition hover:bg-brand-surface hover:text-brand">FAQ</a>
        </nav>
      </div>

      <!-- Center: Search Bar -->
      <form action="{{ route('explore') }}" method="GET" role="search"
        class="order-last flex h-10 w-full min-w-0 items-center gap-2 rounded-full border border-violet-200/70 bg-white px-1 shadow-sm transition focus-within:border-brand focus-within:ring-4 focus-within:ring-violet-100/80 md:order-none md:w-full md:max-w-md md:justify-self-center lg:max-w-lg">
        <label for="header-q" class="sr-only">Cari tiket</label>
        <svg aria-hidden="true" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" width="20" height="20" class="ml-2.5 h-5 w-5 shrink-0 text-brand">
          <circle cx="11" cy="11" r="7" />
          <path stroke-linecap="round" d="m16 16 4 4" />
        </svg>
        <input id="header-q" type="search" name="q" value="{{ request('q') }}" placeholder="Cari acara, konser, tiket..." class="h-full min-w-0 flex-1 border-0 bg-transparent text-sm outline-none placeholder:text-gray-400 focus:ring-0">
        <button type="submit" class="btn btn-primary !h-8 !rounded-full !px-4 !text-sm">Cari</button>
      </form>

      <!-- Right: Mobile nav links / future actions -->
      <div class="flex items-center gap-2 justify-self-end">
        <nav class="flex items-center gap-1 text-sm font-semibold lg:hidden" aria-label="Utama Mobile">
          <a href="{{ route('explore') }}" class="rounded-lg px-2.5 py-1.5 text-gray-600 transition hover:bg-brand-surface hover:text-brand">Jelajahi</a>
          <a href="{{ route('pages.faq') }}" class="rounded-lg px-2.5 py-1.5 text-gray-600 transition hover:bg-brand-surface hover:text-brand">FAQ</a>
        </nav>
        <a href="{{ route('pages.support') }}" class="btn btn-primary !rounded-full !px-4 !py-2">
          <svg aria-hidden="true" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" class="h-4 w-4">
            <path stroke-linecap="round" stroke-linejoin="round" d="M4.5 13.5v-2a7.5 7.5 0 0 1 15 0v2M4.5 13.5H6a2 2 0 0 1 2 2v2a2 2 0 0 1-2 2h-.5a3 3 0 0 1-3-3v-1a2 2 0 0 1 2-2Zm15 0H18a2 2 0 0 0-2 2v2a2 2 0 0 0 2 2h.5a3 3 0 0 0 3-3v-1a2 2 0 0 0-2-2ZM19.5 17.5c0 2-2 3.5-5 3.5" />
          </svg>
          <span>Support</span>
        </a>
        @auth
          @if (auth()->user()->isCustomer())
            <a href="{{ route('orders.index') }}" class="text-sm font-semibold text-gray-600 hover:text-brand">Pesanan</a>
            <a href="{{ route('profile.edit') }}" class="text-sm font-semibold text-gray-600 hover:text-brand">Profil</a>
          @elseif (auth()->user()->isOfficer())
            <a href="{{ route('officer.scan.index') }}" class="text-sm font-semibold text-gray-600 hover:text-brand">Scan</a>
          @endif
          <form action="{{ route('logout') }}" method="POST">@csrf
            <button class="text-sm font-semibold text-gray-600 hover:text-brand">Keluar</button>
          </form>
        @endauth
      </div>

    </div>
  </header>

  <main id="main" class="mx-auto w-full max-w-7xl flex-1 px-5 pb-16 pt-6 sm:px-6 lg:px-8">
    @include('layouts.messages')
    @yield('content')
  </main>

  <footer class="mt-auto border-t border-violet-100/70 bg-white/70">
    <div class="mx-auto max-w-7xl px-5 py-12 sm:px-6 lg:px-8">
      <div class="grid gap-10 sm:grid-cols-2 lg:grid-cols-4">
        <div class="sm:col-span-2 lg:col-span-1">
          <a href="{{ route('home') }}" class="flex items-center gap-2.5 text-lg font-extrabold text-brand">
            <span class="flex h-8 w-8 items-center justify-center rounded-lg bg-brand-surface ring-1 ring-violet-100">
              <img src="{{ asset('images/logo.png') }}" alt="" class="h-5 w-5 object-contain" width="20" height="20">
            </span>
            JualTiket
          </a>
          <p class="mt-3 max-w-sm text-sm leading-relaxed text-gray-600">Platform tiket konser, olahraga, bioskop, kuliner, seminar, dan wisata.</p>
        </div>
        <div>
          <h3 class="text-xs font-bold uppercase tracking-wider text-violet-400">Jelajahi</h3>
          <ul class="mt-3 space-y-2.5 text-sm text-gray-600">
            <li><a href="{{ route('explore') }}" class="transition hover:text-brand">Semua tiket</a></li>
            <li><a href="{{ route('home') }}" class="transition hover:text-brand">Beranda</a></li>
          </ul>
        </div>
        <div>
          <h3 class="text-xs font-bold uppercase tracking-wider text-violet-400">Bantuan</h3>
          <ul class="mt-3 space-y-2.5 text-sm text-gray-600">
            <li><a href="{{ route('pages.support') }}" class="transition hover:text-brand">Support</a></li>
            <li><a href="{{ route('pages.faq') }}" class="transition hover:text-brand">FAQ</a></li>
            <li><a href="{{ route('pages.refund') }}" class="transition hover:text-brand">Kebijakan Refund</a></li>
            <li><a href="{{ route('pages.terms') }}" class="transition hover:text-brand">Syarat & Ketentuan</a></li>
          </ul>
        </div>
        <div>
          <h3 class="text-xs font-bold uppercase tracking-wider text-violet-400">Kontak</h3>
          <ul class="mt-3 space-y-2.5 text-sm text-gray-600">
            <li class="flex items-start gap-2.5">
              <svg aria-hidden="true" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" class="mt-0.5 h-4 w-4 shrink-0 text-brand">
                <rect x="3" y="5" width="18" height="14" rx="2" />
                <path stroke-linecap="round" stroke-linejoin="round" d="m4 7 8 6 8-6" />
              </svg>
              <a href="mailto:tiket@JUALTIKET.mapantekno.com" class="break-all transition hover:text-brand">tiket@JUALTIKET.mapantekno.com</a>
            </li>
            <li class="flex items-start gap-2.5">
              <svg aria-hidden="true" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" class="mt-0.5 h-4 w-4 shrink-0 text-brand">
                <path stroke-linecap="round" stroke-linejoin="round" d="M5 4h3l2 5-2 1.5a15 15 0 0 0 5.5 5.5L15 14l5 2v3a2 2 0 0 1-2 2A16 16 0 0 1 3 6a2 2 0 0 1 2-2Z" />
              </svg>
              <a href="tel:+6285884123626" class="transition hover:text-brand">+62 858-8412-3626</a>
            </li>
            <li class="flex items-start gap-2.5">
              <svg aria-hidden="true" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" class="mt-0.5 h-4 w-4 shrink-0 text-brand">
                <path stroke-linecap="round" stroke-linejoin="round" d="M20 10c0 5-8 12-8 12S4 15 4 10a8 8 0 1 1 16 0Z" />
                <circle cx="12" cy="10" r="2.5" />
              </svg>
              <a href="https://www.google.com/maps/search/?api=1&amp;query=Cluster%20Atmosphere%20No%207%2C%20Banteran%2C%20Kec.%20Sumbang%2C%20Kabupaten%20Banyumas%2C%20Jawa%20Tengah%2053183"
                 target="_blank" rel="noopener noreferrer" class="leading-relaxed transition hover:text-brand">
                Cluster Atmosphere No 7, Banteran, Kec. Sumbang, Kabupaten Banyumas, Jawa Tengah 53183
              </a>
            </li>
          </ul>
        </div>
      </div>
      <div class="mt-10 flex flex-col items-start justify-between gap-3 border-t border-violet-100/80 pt-6 text-sm text-gray-500 sm:flex-row sm:items-center">
        <p>&copy; {{ date('Y') }} JualTiket. Semua hak dilindungi.</p>
        <p class="text-xs text-gray-400">Tiket konser · olahraga · bioskop · kuliner · seminar · wisata</p>
      </div>
    </div>
  </footer>
</body>
</html>